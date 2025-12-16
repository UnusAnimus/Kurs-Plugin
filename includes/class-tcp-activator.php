<?php
/**
 * Plugin-Aktivierung
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Aktivierungs-Klasse
 */
class TCP_Activator {

    /**
     * Aktivierungs-Routine
     */
    public static function activate() {
        // Erstelle Datenbank-Tabellen
        self::create_tables();
        
        // Führe Datenbank-Upgrades durch
        self::upgrade_database();
        
        // Erstelle Standard-Seiten
        self::create_pages();
        
        // Setze Standard-Optionen
        self::set_default_options();
        
        // Registriere Post Types und flush rewrite rules
        self::register_post_types_and_flush();
        
        // Setze Aktivierungs-Flag
        update_option( 'tcp_activated', true );
        update_option( 'tcp_version', TCP_VERSION );
    }

    /**
     * Datenbank-Upgrade-Routine
     * 
     * Führt notwendige Schema-Änderungen für bestehende Installationen durch.
     * Wird bei Plugin-Aktivierung und Updates ausgeführt.
     * 
     * @since 1.1.0
     */
    public static function upgrade_database() {
        global $wpdb;
        
        $current_db_version = get_option( 'tcp_db_version', '1.0.0' );
        
        // Upgrade zu 1.1.0: enrolled_by Spalte hinzufügen
        if ( version_compare( $current_db_version, '1.1.0', '<' ) ) {
            $table_enrollments = $wpdb->prefix . 'tcp_enrollments';
            
            // Prüfe ob Spalte existiert
            $column_exists = $wpdb->get_results( $wpdb->prepare(
                "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
                 WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND COLUMN_NAME = 'enrolled_by'",
                DB_NAME,
                $table_enrollments
            ) );
            
            if ( empty( $column_exists ) ) {
                $wpdb->query( "ALTER TABLE {$table_enrollments} ADD COLUMN enrolled_by VARCHAR(50) NOT NULL DEFAULT 'self' AFTER status" );
                $wpdb->query( "ALTER TABLE {$table_enrollments} ADD INDEX enrolled_by (enrolled_by)" );
            }
            
            // Status-Default von 'enrolled' zu 'active' ändern (Konsistenz)
            $wpdb->query( "ALTER TABLE {$table_enrollments} ALTER COLUMN status SET DEFAULT 'active'" );
        }
        
        // Upgrade zu 1.2.0: tcp_progress Tabelle Schema korrigieren
        if ( version_compare( $current_db_version, '1.2.0', '<' ) ) {
            self::migrate_progress_table();
        }
        
        // Upgrade zu 1.3.0: tcp_certificates Tabelle um quiz_id und score erweitern
        if ( version_compare( $current_db_version, '1.3.0', '<' ) ) {
            self::migrate_certificates_table();
        }
        
        // Aktualisiere DB-Version
        update_option( 'tcp_db_version', TCP_VERSION );
    }
    
    /**
     * Migriert die tcp_certificates Tabelle für Quiz-Zertifikate
     * 
     * @since 1.3.0
     */
    private static function migrate_certificates_table() {
        global $wpdb;
        
        $table_certificates = $wpdb->prefix . 'tcp_certificates';
        
        // Prüfe ob Spalte quiz_id existiert
        $quiz_id_exists = $wpdb->get_results( $wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
             WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND COLUMN_NAME = 'quiz_id'",
            DB_NAME,
            $table_certificates
        ) );
        
        if ( empty( $quiz_id_exists ) ) {
            // quiz_id Spalte hinzufügen
            $wpdb->query( "ALTER TABLE {$table_certificates} ADD COLUMN quiz_id BIGINT(20) UNSIGNED DEFAULT NULL AFTER course_id" );
            $wpdb->query( "ALTER TABLE {$table_certificates} ADD INDEX quiz_id (quiz_id)" );
        }
        
        // Prüfe ob Spalte score existiert
        $score_exists = $wpdb->get_results( $wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
             WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND COLUMN_NAME = 'score'",
            DB_NAME,
            $table_certificates
        ) );
        
        if ( empty( $score_exists ) ) {
            // score Spalte hinzufügen
            $wpdb->query( "ALTER TABLE {$table_certificates} ADD COLUMN score DECIMAL(5,2) DEFAULT NULL AFTER template_id" );
        }
        
        // course_id auf nullable setzen (für reine Quiz-Zertifikate)
        $wpdb->query( "ALTER TABLE {$table_certificates} MODIFY COLUMN course_id BIGINT(20) UNSIGNED DEFAULT NULL" );
    }

    /**
     * Migriert die tcp_progress Tabelle zum neuen Schema
     * 
     * @since 1.2.0
     */
    private static function migrate_progress_table() {
        global $wpdb;
        
        $table_progress = $wpdb->prefix . 'tcp_progress';
        
        // Prüfe ob alte Spalte 'lesson_id' existiert (altes Schema)
        $old_column = $wpdb->get_results( $wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
             WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND COLUMN_NAME = 'lesson_id'",
            DB_NAME,
            $table_progress
        ) );
        
        // Prüfe ob neue Spalte 'current_lesson_id' bereits existiert
        $new_column = $wpdb->get_results( $wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
             WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND COLUMN_NAME = 'current_lesson_id'",
            DB_NAME,
            $table_progress
        ) );
        
        if ( ! empty( $old_column ) && empty( $new_column ) ) {
            // Altes Schema gefunden - Migration durchführen
            
            // 1. Spalte lesson_id umbenennen zu current_lesson_id
            $wpdb->query( "ALTER TABLE {$table_progress} CHANGE COLUMN lesson_id current_lesson_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0" );
            
            // 2. Neue Spalte completed_lessons hinzufügen
            $wpdb->query( "ALTER TABLE {$table_progress} ADD COLUMN completed_lessons LONGTEXT NOT NULL AFTER current_lesson_id" );
            
            // 3. Neue Spalte last_activity hinzufügen
            $wpdb->query( "ALTER TABLE {$table_progress} ADD COLUMN last_activity DATETIME DEFAULT NULL AFTER status" );
            
            // 4. Alte Spalten entfernen (falls vorhanden)
            $time_spent_exists = $wpdb->get_results( $wpdb->prepare(
                "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
                 WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND COLUMN_NAME = 'time_spent'",
                DB_NAME,
                $table_progress
            ) );
            if ( ! empty( $time_spent_exists ) ) {
                $wpdb->query( "ALTER TABLE {$table_progress} DROP COLUMN time_spent" );
            }
            
            // 5. progress_percent zu decimal ändern
            $wpdb->query( "ALTER TABLE {$table_progress} MODIFY COLUMN progress_percent DECIMAL(5,2) NOT NULL DEFAULT 0" );
            
            // 6. Index ändern: user_lesson entfernen, user_course hinzufügen
            $wpdb->query( "ALTER TABLE {$table_progress} DROP INDEX IF EXISTS user_lesson" );
            
            // Prüfe ob user_course Index existiert
            $index_exists = $wpdb->get_results( $wpdb->prepare(
                "SELECT INDEX_NAME FROM INFORMATION_SCHEMA.STATISTICS 
                 WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND INDEX_NAME = 'user_course'",
                DB_NAME,
                $table_progress
            ) );
            if ( empty( $index_exists ) ) {
                $wpdb->query( "ALTER TABLE {$table_progress} ADD UNIQUE KEY user_course (user_id, course_id)" );
            }
            
            // 7. Bestehende Einträge aktualisieren
            $wpdb->query( "UPDATE {$table_progress} SET completed_lessons = '[]' WHERE completed_lessons = '' OR completed_lessons IS NULL" );
            $wpdb->query( "UPDATE {$table_progress} SET last_activity = started_at WHERE last_activity IS NULL AND started_at IS NOT NULL" );
            $wpdb->query( "UPDATE {$table_progress} SET last_activity = NOW() WHERE last_activity IS NULL" );
            
        } elseif ( empty( $new_column ) ) {
            // Tabelle existiert aber ohne beide Spalten - füge neue Spalten hinzu
            $wpdb->query( "ALTER TABLE {$table_progress} ADD COLUMN current_lesson_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0 AFTER course_id" );
            $wpdb->query( "ALTER TABLE {$table_progress} ADD COLUMN completed_lessons LONGTEXT NOT NULL AFTER current_lesson_id" );
            $wpdb->query( "ALTER TABLE {$table_progress} ADD COLUMN last_activity DATETIME DEFAULT NULL AFTER status" );
            $wpdb->query( "UPDATE {$table_progress} SET completed_lessons = '[]'" );
        }
        
        // Prüfe ob completed_lessons Spalte existiert (für alle Fälle)
        $completed_lessons_exists = $wpdb->get_results( $wpdb->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
             WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND COLUMN_NAME = 'completed_lessons'",
            DB_NAME,
            $table_progress
        ) );
        
        if ( empty( $completed_lessons_exists ) ) {
            $wpdb->query( "ALTER TABLE {$table_progress} ADD COLUMN completed_lessons LONGTEXT NOT NULL AFTER current_lesson_id" );
            $wpdb->query( "UPDATE {$table_progress} SET completed_lessons = '[]'" );
        }
    }

    /**
     * Erstelle Datenbank-Tabellen
     */
    private static function create_tables() {
        global $wpdb;
        
        $charset_collate = $wpdb->get_charset_collate();
        
        // Fortschritts-Tabelle - KORRIGIERT für TCP_Progress Klasse
        $table_progress = $wpdb->prefix . 'tcp_progress';
        $sql_progress = "CREATE TABLE IF NOT EXISTS $table_progress (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            course_id bigint(20) unsigned NOT NULL,
            current_lesson_id bigint(20) unsigned NOT NULL DEFAULT 0,
            completed_lessons longtext NOT NULL,
            progress_percent decimal(5,2) NOT NULL DEFAULT 0,
            status varchar(20) NOT NULL DEFAULT 'not_started',
            started_at datetime DEFAULT NULL,
            last_activity datetime DEFAULT NULL,
            completed_at datetime DEFAULT NULL,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY course_id (course_id),
            UNIQUE KEY user_course (user_id, course_id)
        ) $charset_collate;";
        
        // Einschreibungen-Tabelle
        $table_enrollments = $wpdb->prefix . 'tcp_enrollments';
        $sql_enrollments = "CREATE TABLE IF NOT EXISTS $table_enrollments (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            course_id bigint(20) unsigned NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'active',
            enrolled_by varchar(50) NOT NULL DEFAULT 'self',
            enrolled_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            expires_at datetime DEFAULT NULL,
            completed_at datetime DEFAULT NULL,
            progress_percent int(3) NOT NULL DEFAULT 0,
            order_id bigint(20) unsigned DEFAULT NULL,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY course_id (course_id),
            KEY enrolled_by (enrolled_by),
            UNIQUE KEY user_course (user_id, course_id)
        ) $charset_collate;";
        
        // Quiz-Versuche-Tabelle
        $table_quiz_attempts = $wpdb->prefix . 'tcp_quiz_attempts';
        $sql_quiz_attempts = "CREATE TABLE IF NOT EXISTS $table_quiz_attempts (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            quiz_id bigint(20) unsigned NOT NULL,
            course_id bigint(20) unsigned NOT NULL,
            score decimal(5,2) NOT NULL DEFAULT 0,
            max_score decimal(5,2) NOT NULL DEFAULT 0,
            percentage decimal(5,2) NOT NULL DEFAULT 0,
            passed tinyint(1) NOT NULL DEFAULT 0,
            answers longtext DEFAULT NULL,
            started_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            completed_at datetime DEFAULT NULL,
            time_spent int(11) NOT NULL DEFAULT 0,
            attempt_number int(11) NOT NULL DEFAULT 1,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY quiz_id (quiz_id),
            KEY course_id (course_id)
        ) $charset_collate;";
        
        // Zertifikate-Tabelle
        $table_certificates = $wpdb->prefix . 'tcp_certificates';
        $sql_certificates = "CREATE TABLE IF NOT EXISTS $table_certificates (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            course_id bigint(20) unsigned DEFAULT NULL,
            quiz_id bigint(20) unsigned DEFAULT NULL,
            certificate_number varchar(50) NOT NULL,
            issued_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            pdf_url varchar(255) DEFAULT NULL,
            template_id bigint(20) unsigned DEFAULT NULL,
            score decimal(5,2) DEFAULT NULL,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY course_id (course_id),
            KEY quiz_id (quiz_id),
            UNIQUE KEY certificate_number (certificate_number)
        ) $charset_collate;";
        
        // Badges-Tabelle
        $table_badges = $wpdb->prefix . 'tcp_badges';
        $sql_badges = "CREATE TABLE IF NOT EXISTS $table_badges (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            slug varchar(100) NOT NULL DEFAULT '',
            description text DEFAULT NULL,
            image_url varchar(255) DEFAULT NULL,
            badge_type varchar(50) NOT NULL DEFAULT 'achievement',
            requirements longtext DEFAULT NULL,
            points int(11) NOT NULL DEFAULT 0,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY slug (slug)
        ) $charset_collate;";
        
        // User-Badges-Tabelle
        $table_user_badges = $wpdb->prefix . 'tcp_user_badges';
        $sql_user_badges = "CREATE TABLE IF NOT EXISTS $table_user_badges (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            badge_id bigint(20) unsigned NOT NULL,
            earned_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY badge_id (badge_id),
            UNIQUE KEY user_badge (user_id, badge_id)
        ) $charset_collate;";
        
        // Punkte-Tabelle
        $table_points = $wpdb->prefix . 'tcp_points';
        $sql_points = "CREATE TABLE IF NOT EXISTS $table_points (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            points int(11) NOT NULL,
            action varchar(50) NOT NULL,
            reference_id bigint(20) unsigned DEFAULT NULL,
            reference_type varchar(50) DEFAULT NULL,
            description varchar(255) DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id)
        ) $charset_collate;";
        
        // Notizen-Tabelle
        $table_notes = $wpdb->prefix . 'tcp_notes';
        $sql_notes = "CREATE TABLE IF NOT EXISTS $table_notes (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            lesson_id bigint(20) unsigned NOT NULL,
            course_id bigint(20) unsigned NOT NULL,
            note_content longtext NOT NULL,
            timestamp_seconds int(11) DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY lesson_id (lesson_id)
        ) $charset_collate;";
        
        // Bewertungen-Tabelle
        $table_reviews = $wpdb->prefix . 'tcp_reviews';
        $sql_reviews = "CREATE TABLE IF NOT EXISTS $table_reviews (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            course_id bigint(20) unsigned NOT NULL,
            rating tinyint(1) NOT NULL,
            title varchar(255) DEFAULT NULL,
            content text DEFAULT NULL,
            status varchar(20) NOT NULL DEFAULT 'pending',
            helpful_votes int(11) NOT NULL DEFAULT 0,
            reports int(11) NOT NULL DEFAULT 0,
            rejection_reason text DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY course_id (course_id),
            KEY status (status),
            UNIQUE KEY user_course_review (user_id, course_id)
        ) $charset_collate;";
        
        // Review-Votes-Tabelle
        $table_review_votes = $wpdb->prefix . 'tcp_review_votes';
        $sql_review_votes = "CREATE TABLE IF NOT EXISTS $table_review_votes (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            review_id bigint(20) unsigned NOT NULL,
            user_id bigint(20) unsigned NOT NULL,
            vote_type varchar(20) NOT NULL DEFAULT 'helpful',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY review_id (review_id),
            KEY user_id (user_id),
            UNIQUE KEY user_review_vote (user_id, review_id)
        ) $charset_collate;";
        
        // Review-Reports-Tabelle
        $table_review_reports = $wpdb->prefix . 'tcp_review_reports';
        $sql_review_reports = "CREATE TABLE IF NOT EXISTS $table_review_reports (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            review_id bigint(20) unsigned NOT NULL,
            user_id bigint(20) unsigned NOT NULL,
            reason text DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY review_id (review_id),
            KEY user_id (user_id)
        ) $charset_collate;";
        
        // Lesezeichen-Tabelle
        $table_bookmarks = $wpdb->prefix . 'tcp_bookmarks';
        $sql_bookmarks = "CREATE TABLE IF NOT EXISTS $table_bookmarks (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            lesson_id bigint(20) unsigned NOT NULL,
            course_id bigint(20) unsigned NOT NULL,
            timestamp_seconds int(11) DEFAULT NULL,
            title varchar(255) DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY lesson_id (lesson_id),
            KEY course_id (course_id)
        ) $charset_collate;";
        
        // E-Mail-Log-Tabelle
        $table_email_logs = $wpdb->prefix . 'tcp_email_logs';
        $sql_email_logs = "CREATE TABLE IF NOT EXISTS $table_email_logs (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            recipient varchar(255) NOT NULL,
            template varchar(50) NOT NULL,
            user_id bigint(20) unsigned DEFAULT NULL,
            course_id bigint(20) unsigned DEFAULT NULL,
            status varchar(20) NOT NULL DEFAULT 'sent',
            sent_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY template (template),
            KEY sent_at (sent_at)
        ) $charset_collate;";
        
        // KI-Nutzung-Tabelle
        $table_ai_usage = $wpdb->prefix . 'tcp_ai_usage';
        $sql_ai_usage = "CREATE TABLE IF NOT EXISTS $table_ai_usage (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned DEFAULT NULL,
            feature varchar(50) NOT NULL,
            tokens_used int(11) NOT NULL DEFAULT 0,
            model varchar(50) DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY feature (feature),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        // Activity Log Tabelle (Analytics)
        $table_activity_log = $wpdb->prefix . 'tcp_activity_log';
        $sql_activity_log = "CREATE TABLE IF NOT EXISTS $table_activity_log (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            activity_type varchar(50) NOT NULL,
            object_id bigint(20) unsigned DEFAULT NULL,
            object_type varchar(50) DEFAULT NULL,
            course_id bigint(20) unsigned DEFAULT NULL,
            meta_data longtext DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY activity_type (activity_type),
            KEY course_id (course_id),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        // Daily Stats Tabelle (Analytics)
        $table_daily_stats = $wpdb->prefix . 'tcp_daily_stats';
        $sql_daily_stats = "CREATE TABLE IF NOT EXISTS $table_daily_stats (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            stat_date date NOT NULL,
            lesson_views int(11) NOT NULL DEFAULT 0,
            course_starts int(11) NOT NULL DEFAULT 0,
            course_completions int(11) NOT NULL DEFAULT 0,
            quiz_completions int(11) NOT NULL DEFAULT 0,
            new_enrollments int(11) NOT NULL DEFAULT 0,
            revenue decimal(10,2) NOT NULL DEFAULT 0.00,
            active_users int(11) NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            UNIQUE KEY stat_date (stat_date)
        ) $charset_collate;";
        
        // Certificate Templates Tabelle
        $table_cert_templates = $wpdb->prefix . 'tcp_certificate_templates';
        $sql_cert_templates = "CREATE TABLE IF NOT EXISTS $table_cert_templates (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            description text DEFAULT NULL,
            orientation varchar(20) DEFAULT 'landscape',
            width int(11) DEFAULT 842,
            height int(11) DEFAULT 595,
            background_color varchar(20) DEFAULT '#ffffff',
            background_image varchar(500) DEFAULT NULL,
            elements longtext DEFAULT NULL,
            settings longtext DEFAULT NULL,
            is_default tinyint(1) NOT NULL DEFAULT 0,
            status varchar(20) DEFAULT 'active',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            created_by bigint(20) unsigned DEFAULT NULL,
            PRIMARY KEY (id),
            KEY status (status),
            KEY is_default (is_default)
        ) $charset_collate;";
        
        // Achievements Tabelle (Gamification)
        $table_achievements = $wpdb->prefix . 'tcp_achievements';
        $sql_achievements = "CREATE TABLE IF NOT EXISTS $table_achievements (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            description text DEFAULT NULL,
            icon varchar(255) DEFAULT NULL,
            achievement_type varchar(50) NOT NULL,
            requirement_type varchar(50) NOT NULL,
            requirement_value int(11) NOT NULL DEFAULT 0,
            points_reward int(11) NOT NULL DEFAULT 0,
            is_active tinyint(1) NOT NULL DEFAULT 1,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY achievement_type (achievement_type)
        ) $charset_collate;";
        
        // User Achievements Tabelle
        $table_user_achievements = $wpdb->prefix . 'tcp_user_achievements';
        $sql_user_achievements = "CREATE TABLE IF NOT EXISTS $table_user_achievements (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            achievement_id bigint(20) unsigned NOT NULL,
            progress int(11) NOT NULL DEFAULT 0,
            completed tinyint(1) NOT NULL DEFAULT 0,
            completed_at datetime DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY achievement_id (achievement_id),
            UNIQUE KEY user_achievement (user_id, achievement_id)
        ) $charset_collate;";
        
        // Streaks Tabelle (Gamification)
        $table_streaks = $wpdb->prefix . 'tcp_streaks';
        $sql_streaks = "CREATE TABLE IF NOT EXISTS $table_streaks (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            current_streak int(11) NOT NULL DEFAULT 0,
            longest_streak int(11) NOT NULL DEFAULT 0,
            last_activity_date date DEFAULT NULL,
            streak_start_date date DEFAULT NULL,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY user_id (user_id)
        ) $charset_collate;";
        
        // Levels Tabelle (Gamification)
        $table_levels = $wpdb->prefix . 'tcp_levels';
        $sql_levels = "CREATE TABLE IF NOT EXISTS $table_levels (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            level_number int(11) NOT NULL,
            name varchar(100) NOT NULL,
            points_required int(11) NOT NULL DEFAULT 0,
            icon varchar(255) DEFAULT NULL,
            benefits text DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY level_number (level_number)
        ) $charset_collate;";
        
        // Leaderboard Cache Tabelle
        $table_leaderboard = $wpdb->prefix . 'tcp_leaderboard';
        $sql_leaderboard = "CREATE TABLE IF NOT EXISTS $table_leaderboard (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            period varchar(20) NOT NULL DEFAULT 'all',
            total_points int(11) NOT NULL DEFAULT 0,
            courses_completed int(11) NOT NULL DEFAULT 0,
            badges_earned int(11) NOT NULL DEFAULT 0,
            rank_position int(11) DEFAULT NULL,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY period (period),
            UNIQUE KEY user_period (user_id, period)
        ) $charset_collate;";
        
        // Session Registrations Tabelle (Live Sessions)
        $table_session_regs = $wpdb->prefix . 'tcp_session_registrations';
        $sql_session_regs = "CREATE TABLE IF NOT EXISTS $table_session_regs (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            session_id bigint(20) unsigned NOT NULL,
            user_id bigint(20) unsigned NOT NULL,
            registered_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            attended tinyint(1) NOT NULL DEFAULT 0,
            attended_at datetime DEFAULT NULL,
            PRIMARY KEY (id),
            KEY session_id (session_id),
            KEY user_id (user_id),
            UNIQUE KEY session_user (session_id, user_id)
        ) $charset_collate;";
        
        // Session Chat Tabelle (Live Sessions)
        $table_session_chat = $wpdb->prefix . 'tcp_session_chat';
        $sql_session_chat = "CREATE TABLE IF NOT EXISTS $table_session_chat (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            session_id bigint(20) unsigned NOT NULL,
            user_id bigint(20) unsigned NOT NULL,
            message text NOT NULL,
            message_type varchar(20) NOT NULL DEFAULT 'message',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY session_id (session_id),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        // Assignment Submissions Tabelle
        $table_assignments = $wpdb->prefix . 'tcp_assignment_submissions';
        $sql_assignments = "CREATE TABLE IF NOT EXISTS $table_assignments (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            lesson_id bigint(20) unsigned NOT NULL,
            course_id bigint(20) unsigned NOT NULL,
            content longtext DEFAULT NULL,
            file_url varchar(500) DEFAULT NULL,
            file_name varchar(255) DEFAULT NULL,
            status varchar(20) NOT NULL DEFAULT 'submitted',
            grade decimal(5,2) DEFAULT NULL,
            feedback longtext DEFAULT NULL,
            graded_by bigint(20) unsigned DEFAULT NULL,
            graded_at datetime DEFAULT NULL,
            submitted_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY lesson_id (lesson_id),
            KEY course_id (course_id),
            KEY status (status)
        ) $charset_collate;";
        
        // ============================================
        // Community / Diskussionen Tabellen (v1.3.0)
        // ============================================
        
        // Diskussionen Tabelle
        $table_discussions = $wpdb->prefix . 'tcp_discussions';
        $sql_discussions = "CREATE TABLE IF NOT EXISTS $table_discussions (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            course_id bigint(20) unsigned NOT NULL,
            lesson_id bigint(20) unsigned DEFAULT NULL,
            user_id bigint(20) unsigned NOT NULL,
            title varchar(255) NOT NULL,
            content longtext NOT NULL,
            type enum('question','discussion','announcement') NOT NULL DEFAULT 'question',
            status enum('open','resolved','closed') NOT NULL DEFAULT 'open',
            is_pinned tinyint(1) NOT NULL DEFAULT 0,
            views_count int(11) NOT NULL DEFAULT 0,
            replies_count int(11) NOT NULL DEFAULT 0,
            likes_count int(11) NOT NULL DEFAULT 0,
            best_answer_id bigint(20) unsigned DEFAULT NULL,
            last_reply_at datetime DEFAULT NULL,
            last_reply_user_id bigint(20) unsigned DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY course_id (course_id),
            KEY lesson_id (lesson_id),
            KEY user_id (user_id),
            KEY type (type),
            KEY status (status),
            KEY is_pinned (is_pinned),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        // Diskussions-Antworten Tabelle
        $table_discussion_replies = $wpdb->prefix . 'tcp_discussion_replies';
        $sql_discussion_replies = "CREATE TABLE IF NOT EXISTS $table_discussion_replies (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            discussion_id bigint(20) unsigned NOT NULL,
            parent_id bigint(20) unsigned DEFAULT NULL,
            user_id bigint(20) unsigned NOT NULL,
            content longtext NOT NULL,
            is_best_answer tinyint(1) NOT NULL DEFAULT 0,
            likes_count int(11) NOT NULL DEFAULT 0,
            depth tinyint(1) NOT NULL DEFAULT 0,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY discussion_id (discussion_id),
            KEY parent_id (parent_id),
            KEY user_id (user_id),
            KEY is_best_answer (is_best_answer),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        // Diskussions-Likes Tabelle
        $table_discussion_likes = $wpdb->prefix . 'tcp_discussion_likes';
        $sql_discussion_likes = "CREATE TABLE IF NOT EXISTS $table_discussion_likes (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            object_id bigint(20) unsigned NOT NULL,
            object_type enum('discussion','reply') NOT NULL DEFAULT 'discussion',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY object_id (object_id),
            KEY object_type (object_type),
            UNIQUE KEY user_object (user_id, object_id, object_type)
        ) $charset_collate;";
        
        // Diskussions-Follower Tabelle
        $table_discussion_followers = $wpdb->prefix . 'tcp_discussion_followers';
        $sql_discussion_followers = "CREATE TABLE IF NOT EXISTS $table_discussion_followers (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            discussion_id bigint(20) unsigned NOT NULL,
            user_id bigint(20) unsigned NOT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY discussion_id (discussion_id),
            KEY user_id (user_id),
            UNIQUE KEY user_discussion (user_id, discussion_id)
        ) $charset_collate;";
        
        // Diskussions-Erwähnungen Tabelle
        $table_discussion_mentions = $wpdb->prefix . 'tcp_discussion_mentions';
        $sql_discussion_mentions = "CREATE TABLE IF NOT EXISTS $table_discussion_mentions (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            mentioned_by bigint(20) unsigned NOT NULL,
            object_id bigint(20) unsigned NOT NULL,
            object_type enum('discussion','reply') NOT NULL DEFAULT 'discussion',
            is_read tinyint(1) NOT NULL DEFAULT 0,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY object_id (object_id),
            KEY is_read (is_read)
        ) $charset_collate;";
        
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        
        dbDelta( $sql_progress );
        dbDelta( $sql_enrollments );
        dbDelta( $sql_quiz_attempts );
        dbDelta( $sql_certificates );
        dbDelta( $sql_badges );
        dbDelta( $sql_user_badges );
        dbDelta( $sql_points );
        dbDelta( $sql_notes );
        dbDelta( $sql_reviews );
        dbDelta( $sql_review_votes );
        dbDelta( $sql_review_reports );
        dbDelta( $sql_bookmarks );
        dbDelta( $sql_email_logs );
        dbDelta( $sql_ai_usage );
        dbDelta( $sql_activity_log );
        dbDelta( $sql_daily_stats );
        dbDelta( $sql_cert_templates );
        dbDelta( $sql_achievements );
        dbDelta( $sql_user_achievements );
        dbDelta( $sql_streaks );
        dbDelta( $sql_levels );
        dbDelta( $sql_leaderboard );
        dbDelta( $sql_session_regs );
        dbDelta( $sql_session_chat );
        dbDelta( $sql_assignments );
        
        // Community / Diskussionen (v1.3.0)
        dbDelta( $sql_discussions );
        dbDelta( $sql_discussion_replies );
        dbDelta( $sql_discussion_likes );
        dbDelta( $sql_discussion_followers );
        dbDelta( $sql_discussion_mentions );
    }

    /**
     * Erstelle Standard-Seiten
     */
    private static function create_pages() {
        $pages = array(
            'tcp_dashboard_page' => array(
                'title'   => __( 'Mein Lernbereich', 'theme-course-pro' ),
                'content' => '[tcp_student_dashboard]',
                'slug'    => 'lernbereich',
            ),
            'tcp_courses_page' => array(
                'title'   => __( 'Kurse', 'theme-course-pro' ),
                'content' => '[tcp_courses]',
                'slug'    => 'kurse',
            ),
            'tcp_checkout_page' => array(
                'title'   => __( 'Kasse', 'theme-course-pro' ),
                'content' => '[tcp_checkout]',
                'slug'    => 'kurs-kasse',
            ),
            'tcp_learn_page' => array(
                'title'   => __( 'Lernen', 'theme-course-pro' ),
                'content' => '', // Wird durch Template gesteuert
                'slug'    => 'learn',
            ),
            'tcp_my_courses_page' => array(
                'title'   => __( 'Meine Kurse', 'theme-course-pro' ),
                'content' => '[tcp_my_courses]',
                'slug'    => 'my-courses',
            ),
        );
        
        foreach ( $pages as $option_name => $page_data ) {
            $page_id = get_option( $option_name );
            
            // Prüfe ob Seite existiert
            if ( $page_id && get_post( $page_id ) ) {
                continue;
            }
            
            // Erstelle neue Seite
            $new_page_id = wp_insert_post( array(
                'post_title'     => $page_data['title'],
                'post_content'   => $page_data['content'],
                'post_status'    => 'publish',
                'post_type'      => 'page',
                'post_name'      => $page_data['slug'],
                'comment_status' => 'closed',
            ) );
            
            if ( $new_page_id && ! is_wp_error( $new_page_id ) ) {
                update_option( $option_name, $new_page_id );
            }
        }
    }

    /**
     * Setze Standard-Optionen
     */
    private static function set_default_options() {
        $default_options = array(
            'tcp_general' => array(
                'currency'          => 'EUR',
                'currency_position' => 'right_space',
                'date_format'       => 'd.m.Y',
                'enable_reviews'    => true,
                'enable_gamification' => true,
            ),
            'tcp_course' => array(
                'default_access'    => 'lifetime',
                'enable_drip'       => false,
                'enable_prerequisites' => true,
                'show_progress'     => true,
            ),
            'tcp_email' => array(
                'enable_emails'     => true,
                'from_name'         => get_bloginfo( 'name' ),
                'from_email'        => get_bloginfo( 'admin_email' ),
            ),
            'tcp_ai' => array(
                'enable_ai'         => false,
                'api_key'           => '',
                'model'             => 'gpt-4o-mini',
                'enable_tutor'      => false,
                'enable_quiz_gen'   => false,
                'monthly_limit'     => 100000,
            ),
        );
        
        foreach ( $default_options as $option_name => $option_value ) {
            if ( ! get_option( $option_name ) ) {
                update_option( $option_name, $option_value );
            }
        }
    }

    /**
     * Registriere Post Types und flush rewrite rules
     */
    private static function register_post_types_and_flush() {
        // Lade Post Type Klassen
        require_once TCP_PLUGIN_DIR . 'includes/post-types/class-tcp-course.php';
        require_once TCP_PLUGIN_DIR . 'includes/post-types/class-tcp-lesson.php';
        require_once TCP_PLUGIN_DIR . 'includes/post-types/class-tcp-quiz.php';
        
        // Registriere Post Types
        $course = new TCP_Course();
        $course->register();
        
        $lesson = new TCP_Lesson();
        $lesson->register();
        
        $quiz = new TCP_Quiz();
        $quiz->register();
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
}
