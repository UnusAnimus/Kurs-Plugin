<?php
/**
 * Admin-Menü-Klasse
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Admin-Menü-Klasse
 */
class TCP_Admin_Menu {

    /**
     * Plugin-Name
     *
     * @var string
     */
    private $plugin_name;

    /**
     * Plugin-Version
     *
     * @var string
     */
    private $version;

    /**
     * Konstruktor
     *
     * @param string $plugin_name Plugin-Name
     * @param string $version     Plugin-Version
     */
    public function __construct( $plugin_name, $version ) {
        $this->plugin_name = $plugin_name;
        $this->version     = $version;
    }

    /**
     * Registriere Admin-Menü
     */
    public function register_menu() {
        // Haupt-Menü
        add_menu_page(
            __( 'Theme Course Pro', 'theme-course-pro' ),
            __( 'Theme Course Pro', 'theme-course-pro' ),
            'manage_options',
            'theme-course-pro',
            array( $this, 'render_dashboard_page' ),
            'dashicons-welcome-learn-more',
            25
        );

        // Dashboard
        add_submenu_page(
            'theme-course-pro',
            __( 'Dashboard', 'theme-course-pro' ),
            __( 'Dashboard', 'theme-course-pro' ),
            'manage_options',
            'theme-course-pro',
            array( $this, 'render_dashboard_page' )
        );

        // Kurse
        add_submenu_page(
            'theme-course-pro',
            __( 'Kurse', 'theme-course-pro' ),
            __( 'Kurse', 'theme-course-pro' ),
            'edit_posts',
            'edit.php?post_type=tcp_course'
        );

        // Neuer Kurs
        add_submenu_page(
            'theme-course-pro',
            __( 'Neuer Kurs', 'theme-course-pro' ),
            __( '   ↳ Neuer Kurs', 'theme-course-pro' ),
            'edit_posts',
            'post-new.php?post_type=tcp_course'
        );

        // Kategorien
        add_submenu_page(
            'theme-course-pro',
            __( 'Kategorien', 'theme-course-pro' ),
            __( '   ↳ Kategorien', 'theme-course-pro' ),
            'manage_categories',
            'edit-tags.php?taxonomy=tcp_course_category&post_type=tcp_course'
        );

        // Sektionen
        add_submenu_page(
            'theme-course-pro',
            __( 'Sektionen', 'theme-course-pro' ),
            __( 'Sektionen', 'theme-course-pro' ),
            'edit_posts',
            'edit.php?post_type=tcp_section'
        );

        // Lektionen
        add_submenu_page(
            'theme-course-pro',
            __( 'Lektionen', 'theme-course-pro' ),
            __( 'Lektionen', 'theme-course-pro' ),
            'edit_posts',
            'edit.php?post_type=tcp_lesson'
        );

        // Neue Lektion
        add_submenu_page(
            'theme-course-pro',
            __( 'Neue Lektion', 'theme-course-pro' ),
            __( '   ↳ Neue Lektion', 'theme-course-pro' ),
            'edit_posts',
            'post-new.php?post_type=tcp_lesson'
        );

        // Quiz
        add_submenu_page(
            'theme-course-pro',
            __( 'Quiz', 'theme-course-pro' ),
            __( 'Quiz', 'theme-course-pro' ),
            'edit_posts',
            'edit.php?post_type=tcp_quiz'
        );

        // Neues Quiz
        add_submenu_page(
            'theme-course-pro',
            __( 'Neues Quiz', 'theme-course-pro' ),
            __( '   ↳ Neues Quiz', 'theme-course-pro' ),
            'edit_posts',
            'post-new.php?post_type=tcp_quiz'
        );

        // Essay-Bewertungen - Zähle ausstehende
        $pending_essays_count = $this->get_pending_essays_count();
        $essays_badge = '';
        if ( $pending_essays_count > 0 ) {
            $essays_badge = sprintf(
                ' <span class="awaiting-mod count-%d"><span class="pending-count">%d</span></span>',
                $pending_essays_count,
                $pending_essays_count
            );
        }
        
        add_submenu_page(
            'theme-course-pro',
            __( 'Essay-Bewertungen', 'theme-course-pro' ),
            __( '   ↳ Essay-Bewertungen', 'theme-course-pro' ) . $essays_badge,
            'edit_posts',
            'tcp-essay-reviews',
            array( $this, 'render_essay_reviews_page' )
        );

        // Schüler
        add_submenu_page(
            'theme-course-pro',
            __( 'Schüler', 'theme-course-pro' ),
            __( 'Schüler', 'theme-course-pro' ),
            'manage_options',
            'tcp-students',
            array( $this, 'render_students_page' )
        );

        // Zertifikate
        add_submenu_page(
            'theme-course-pro',
            __( 'Zertifikate', 'theme-course-pro' ),
            __( 'Zertifikate', 'theme-course-pro' ),
            'manage_options',
            'tcp-certificates',
            array( $this, 'render_certificates_page' )
        );

        // Zertifikat-Editor (hidden - nur via Link erreichbar)
        add_submenu_page(
            null, // Kein Parent = versteckte Seite
            __( 'Template-Editor', 'theme-course-pro' ),
            __( 'Template-Editor', 'theme-course-pro' ),
            'manage_options',
            'tcp-certificate-editor',
            array( $this, 'render_certificate_editor_page' )
        );

        // Einnahmen
        add_submenu_page(
            'theme-course-pro',
            __( 'Einnahmen', 'theme-course-pro' ),
            __( 'Einnahmen', 'theme-course-pro' ),
            'manage_options',
            'tcp-earnings',
            array( $this, 'render_earnings_page' )
        );

        // Gamification
        add_submenu_page(
            'theme-course-pro',
            __( 'Gamification', 'theme-course-pro' ),
            __( 'Gamification', 'theme-course-pro' ),
            'manage_options',
            'tcp-gamification',
            array( $this, 'render_gamification_page' )
        );

        // Analytics
        add_submenu_page(
            'theme-course-pro',
            __( 'Analytics', 'theme-course-pro' ),
            __( 'Analytics', 'theme-course-pro' ),
            'manage_options',
            'tcp-analytics',
            array( $this, 'render_analytics_page' )
        );

        // Live Sessions
        add_submenu_page(
            'theme-course-pro',
            __( 'Live Sessions', 'theme-course-pro' ),
            __( 'Live Sessions', 'theme-course-pro' ),
            'edit_posts',
            'edit.php?post_type=tcp_session'
        );

        // Neue Session
        add_submenu_page(
            'theme-course-pro',
            __( 'Neue Session', 'theme-course-pro' ),
            __( '   ↳ Neue Session', 'theme-course-pro' ),
            'edit_posts',
            'post-new.php?post_type=tcp_session'
        );

        // Einstellungen - delegiert zu TCP_Settings
        add_submenu_page(
            'theme-course-pro',
            __( 'Einstellungen', 'theme-course-pro' ),
            __( 'Einstellungen', 'theme-course-pro' ),
            'manage_options',
            'tcp-settings',
            array( TCP_Settings::get_instance(), 'render_settings_page' )
        );
    }

    /**
     * Render Dashboard-Seite
     */
    public function render_dashboard_page() {
        // Statistiken sammeln
        $stats = $this->get_dashboard_stats();
        ?>
        <div class="wrap tcp-admin-wrap">
            <h1 class="tcp-admin-title">
                <span class="dashicons dashicons-welcome-learn-more"></span>
                <?php esc_html_e( 'Theme Course Pro - Dashboard', 'theme-course-pro' ); ?>
            </h1>
            
            <div class="tcp-dashboard">
                <!-- Statistik-Karten -->
                <div class="tcp-stats-grid">
                    <div class="tcp-stat-card tcp-stat-courses">
                        <div class="tcp-stat-icon"><?php echo TCP_Icons::get( 'book', 32 ); ?></div>
                        <div class="tcp-stat-content">
                            <div class="tcp-stat-number"><?php echo esc_html( $stats['courses'] ); ?></div>
                            <div class="tcp-stat-label"><?php esc_html_e( 'Kurse', 'theme-course-pro' ); ?></div>
                        </div>
                    </div>
                    
                    <div class="tcp-stat-card tcp-stat-students">
                        <div class="tcp-stat-icon"><?php echo TCP_Icons::get( 'users', 32 ); ?></div>
                        <div class="tcp-stat-content">
                            <div class="tcp-stat-number"><?php echo esc_html( $stats['students'] ); ?></div>
                            <div class="tcp-stat-label"><?php esc_html_e( 'Schüler', 'theme-course-pro' ); ?></div>
                        </div>
                    </div>
                    
                    <div class="tcp-stat-card tcp-stat-earnings">
                        <div class="tcp-stat-icon"><?php echo TCP_Icons::get( 'dollar-sign', 32 ); ?></div>
                        <div class="tcp-stat-content">
                            <div class="tcp-stat-number"><?php echo esc_html( $stats['earnings'] ); ?> €</div>
                            <div class="tcp-stat-label"><?php esc_html_e( 'Einnahmen', 'theme-course-pro' ); ?></div>
                        </div>
                    </div>
                    
                    <div class="tcp-stat-card tcp-stat-completion">
                        <div class="tcp-stat-icon"><?php echo TCP_Icons::get( 'trending-up', 32 ); ?></div>
                        <div class="tcp-stat-content">
                            <div class="tcp-stat-number"><?php echo esc_html( $stats['completion_rate'] ); ?>%</div>
                            <div class="tcp-stat-label"><?php esc_html_e( 'Abschlussrate', 'theme-course-pro' ); ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="tcp-dashboard-grid">
                    <!-- Einnahmen Chart -->
                    <div class="tcp-dashboard-card tcp-chart-card">
                        <h2><?php echo TCP_Icons::get( 'trending-up', 20 ); ?> <?php esc_html_e( 'Einnahmen (letzte 30 Tage)', 'theme-course-pro' ); ?></h2>
                        <div class="tcp-chart-placeholder">
                            <canvas id="tcp-earnings-chart"></canvas>
                            <p class="tcp-no-data"><?php esc_html_e( 'Noch keine Daten verfügbar', 'theme-course-pro' ); ?></p>
                        </div>
                    </div>
                    
                    <!-- Aktivste Kurse -->
                    <div class="tcp-dashboard-card">
                        <h2><?php echo TCP_Icons::get( 'zap', 20 ); ?> <?php esc_html_e( 'Aktivste Kurse', 'theme-course-pro' ); ?></h2>
                        <?php $popular_courses = $this->get_popular_courses(); ?>
                        <?php if ( ! empty( $popular_courses ) ) : ?>
                            <ul class="tcp-course-list">
                                <?php foreach ( $popular_courses as $course ) : ?>
                                    <li>
                                        <a href="<?php echo esc_url( get_edit_post_link( $course->ID ) ); ?>">
                                            <?php echo esc_html( $course->post_title ); ?>
                                        </a>
                                        <span class="tcp-course-students"><?php echo esc_html( $course->student_count ); ?> <?php esc_html_e( 'Schüler', 'theme-course-pro' ); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else : ?>
                            <p class="tcp-no-data"><?php esc_html_e( 'Noch keine Kurse erstellt', 'theme-course-pro' ); ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Letzte Aktivitäten -->
                    <div class="tcp-dashboard-card">
                        <h2><?php echo TCP_Icons::get( 'clock', 20 ); ?> <?php esc_html_e( 'Letzte Aktivitäten', 'theme-course-pro' ); ?></h2>
                        <?php $activities = $this->get_recent_activities(); ?>
                        <?php if ( ! empty( $activities ) ) : ?>
                            <ul class="tcp-activity-list">
                                <?php foreach ( $activities as $activity ) : ?>
                                    <li>
                                        <span class="tcp-activity-icon"><?php echo TCP_Icons::get( $activity['icon'], 18 ); ?></span>
                                        <span class="tcp-activity-text"><?php echo esc_html( $activity['text'] ); ?></span>
                                        <span class="tcp-activity-time"><?php echo esc_html( $activity['time'] ); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else : ?>
                            <p class="tcp-no-data"><?php esc_html_e( 'Noch keine Aktivitäten', 'theme-course-pro' ); ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Schnellaktionen -->
                    <div class="tcp-dashboard-card tcp-quick-actions">
                        <h2><?php echo TCP_Icons::get( 'list', 20 ); ?> <?php esc_html_e( 'Schnellaktionen', 'theme-course-pro' ); ?></h2>
                        <div class="tcp-action-buttons">
                            <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=tcp_course' ) ); ?>" class="button button-primary">
                                <?php esc_html_e( '+ Neuer Kurs', 'theme-course-pro' ); ?>
                            </a>
                            <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=tcp_lesson' ) ); ?>" class="button">
                                <?php esc_html_e( '+ Neue Lektion', 'theme-course-pro' ); ?>
                            </a>
                            <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=tcp_quiz' ) ); ?>" class="button">
                                <?php esc_html_e( '+ Neues Quiz', 'theme-course-pro' ); ?>
                            </a>
                            <a href="<?php echo esc_url( admin_url( 'admin.php?page=tcp-analytics' ) ); ?>" class="button">
                                <?php echo TCP_Icons::get( 'bar-chart-2', 18 ); ?> <?php esc_html_e( 'Analytics', 'theme-course-pro' ); ?>
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Willkommens-Bereich für neue Nutzer -->
                <?php if ( $stats['courses'] === 0 ) : ?>
                    <div class="tcp-welcome-card">
                        <h2><?php esc_html_e( 'Willkommen bei Theme Course Pro!', 'theme-course-pro' ); ?></h2>
                        <p><?php esc_html_e( 'Starte jetzt mit dem Erstellen deines ersten Online-Kurses.', 'theme-course-pro' ); ?></p>
                        <ol class="tcp-getting-started">
                            <li><?php esc_html_e( 'Erstelle deinen ersten Kurs', 'theme-course-pro' ); ?></li>
                            <li><?php esc_html_e( 'Füge Lektionen hinzu (Videos, Texte, PDFs)', 'theme-course-pro' ); ?></li>
                            <li><?php esc_html_e( 'Erstelle Quiz für Wissensüberprüfung', 'theme-course-pro' ); ?></li>
                            <li><?php esc_html_e( 'Konfiguriere Zahlungen und Preise', 'theme-course-pro' ); ?></li>
                            <li><?php esc_html_e( 'Veröffentliche und teile deinen Kurs!', 'theme-course-pro' ); ?></li>
                        </ol>
                        <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=tcp_course' ) ); ?>" class="button button-primary button-hero">
                            <?php echo TCP_Icons::get( 'plus', 18 ); ?> <?php esc_html_e( 'Ersten Kurs erstellen', 'theme-course-pro' ); ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Hole Dashboard-Statistiken
     *
     * @return array
     */
    private function get_dashboard_stats() {
        global $wpdb;
        
        // Anzahl Kurse
        $courses = wp_count_posts( 'tcp_course' );
        $course_count = isset( $courses->publish ) ? $courses->publish : 0;
        
        // Anzahl Schüler (eingeschriebene Nutzer) - keine User-Eingabe, sichere Query
        $students = (int) $wpdb->get_var(
            "SELECT COUNT(DISTINCT user_id) FROM {$wpdb->prefix}tcp_enrollments"
        );
        
        // Einnahmen (Platzhalter - würde mit WooCommerce verbunden werden)
        $earnings = 0;
        
        // Abschlussrate
        $completion_rate = 0;
        $total_enrollments = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_enrollments"
        );
        if ( $total_enrollments > 0 ) {
            $completed = (int) $wpdb->get_var(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_enrollments WHERE completed_at IS NOT NULL"
            );
            $completion_rate = round( ( $completed / $total_enrollments ) * 100 );
        }
        
        return array(
            'courses'         => $course_count,
            'students'        => $students ?: 0,
            'earnings'        => number_format( $earnings, 2, ',', '.' ),
            'completion_rate' => $completion_rate,
        );
    }

    /**
     * Hole populäre Kurse
     *
     * @return array
     */
    private function get_popular_courses() {
        global $wpdb;
        
        $courses = get_posts( array(
            'post_type'      => 'tcp_course',
            'posts_per_page' => 5,
            'post_status'    => 'publish',
        ) );
        
        foreach ( $courses as &$course ) {
            $course->student_count = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_enrollments WHERE course_id = %d",
                $course->ID
            ) ) ?: 0;
        }
        
        // Sortiere nach Schüleranzahl
        usort( $courses, function( $a, $b ) {
            return $b->student_count - $a->student_count;
        } );
        
        return $courses;
    }

    /**
     * Hole letzte Aktivitäten
     *
     * @return array
     */
    private function get_recent_activities() {
        global $wpdb;
        
        $activities = array();
        
        // Letzte Einschreibungen - Prepared Statement
        $enrollments = $wpdb->get_results( $wpdb->prepare(
            "SELECT e.*, u.display_name, p.post_title
            FROM {$wpdb->prefix}tcp_enrollments e
            LEFT JOIN {$wpdb->users} u ON e.user_id = u.ID
            LEFT JOIN {$wpdb->posts} p ON e.course_id = p.ID
            ORDER BY e.enrolled_at DESC
            LIMIT %d",
            5
        ) );
        
        foreach ( $enrollments as $enrollment ) {
            $activities[] = array(
                'icon' => 'user',
                'text' => sprintf(
                    __( '%s hat sich für "%s" eingeschrieben', 'theme-course-pro' ),
                    $enrollment->display_name,
                    $enrollment->post_title
                ),
                'time' => human_time_diff( strtotime( $enrollment->enrolled_at ) ) . ' ' . __( 'her', 'theme-course-pro' ),
            );
        }
        
        return $activities;
    }

    /**
     * Zähle ausstehende Essay-Bewertungen
     *
     * @return int
     */
    private function get_pending_essays_count() {
        global $wpdb;
        
        // Zähle alle Versuche mit pending_review Status
        $count = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_quiz_attempts WHERE status = 'pending_review'"
        );
        
        return intval( $count );
    }

    /**
     * Render Essay-Bewertungen-Seite
     */
    public function render_essay_reviews_page() {
        ?>
        <div class="wrap tcp-admin-wrap">
            <h1><?php echo TCP_Icons::get( 'file-text', 24 ); ?> <?php esc_html_e( 'Essay-Bewertungen', 'theme-course-pro' ); ?></h1>
            <p><?php esc_html_e( 'Manuelle Bewertung von Essay-Antworten in Quiz-Versuchen.', 'theme-course-pro' ); ?></p>
            
            <?php
            require_once TCP_PLUGIN_DIR . 'admin/views/essay-reviews.php';
            ?>
        </div>
        <?php
    }

    /**
     * Render Schüler-Seite
     */
    public function render_students_page() {
        ?>
        <div class="wrap tcp-admin-wrap">
            <h1><?php echo TCP_Icons::get( 'users', 24 ); ?> <?php esc_html_e( 'Schüler', 'theme-course-pro' ); ?></h1>
            <p><?php esc_html_e( 'Übersicht aller eingeschriebenen Schüler.', 'theme-course-pro' ); ?></p>
            
            <?php
            // Schüler-Tabelle laden
            require_once TCP_PLUGIN_DIR . 'admin/views/students.php';
            ?>
        </div>
        <?php
    }

    /**
     * Render Zertifikate-Seite
     */
    public function render_certificates_page() {
        ?>
        <div class="wrap tcp-admin-wrap">
            <h1><?php echo TCP_Icons::get( 'award', 24 ); ?> <?php esc_html_e( 'Zertifikate', 'theme-course-pro' ); ?></h1>
            <p><?php esc_html_e( 'Verwalte ausgestellte Zertifikate und Templates.', 'theme-course-pro' ); ?></p>
            
            <?php
            require_once TCP_PLUGIN_DIR . 'admin/views/certificates.php';
            ?>
        </div>
        <?php
    }

    /**
     * Render Certificate Editor Page
     */
    public function render_certificate_editor_page() {
        // Enqueue editor assets
        $this->enqueue_certificate_editor_assets();
        
        ?>
        <div class="wrap tcp-editor-wrap">
            <?php
            require_once TCP_PLUGIN_DIR . 'admin/views/certificate-editor.php';
            ?>
        </div>
        <?php
    }

    /**
     * Enqueue Certificate Editor Assets
     */
    private function enqueue_certificate_editor_assets() {
        // WordPress Media Library
        wp_enqueue_media();
        
        // jQuery UI for drag/drop
        wp_enqueue_script( 'jquery-ui-draggable' );
        wp_enqueue_script( 'jquery-ui-droppable' );
        wp_enqueue_script( 'jquery-ui-sortable' );
        
        // CSS Variables (Design System) - muss zuerst geladen werden
        wp_enqueue_style(
            'tcp-admin-variables',
            TCP_PLUGIN_URL . 'admin/css/tcp-admin-variables.css',
            array(),
            $this->version
        );
        
        // Editor CSS
        wp_enqueue_style(
            'tcp-certificate-editor',
            TCP_PLUGIN_URL . 'admin/css/tcp-certificate-editor.css',
            array( 'tcp-admin-variables' ),
            $this->version
        );
        
        // Editor JavaScript
        wp_enqueue_script(
            'tcp-certificate-editor',
            TCP_PLUGIN_URL . 'admin/js/tcp-certificate-editor.js',
            array( 'jquery', 'jquery-ui-draggable', 'jquery-ui-droppable', 'jquery-ui-sortable' ),
            $this->version,
            true
        );
        
        wp_enqueue_script(
            'tcp-certificate-editor-part2',
            TCP_PLUGIN_URL . 'admin/js/tcp-certificate-editor-part2.js',
            array( 'tcp-certificate-editor' ),
            $this->version,
            true
        );
    }

    /**
     * Render Einnahmen-Seite
     */
    public function render_earnings_page() {
        ?>
        <div class="wrap tcp-admin-wrap">
            <h1><?php echo TCP_Icons::get( 'dollar-sign', 24 ); ?> <?php esc_html_e( 'Einnahmen', 'theme-course-pro' ); ?></h1>
            <p><?php esc_html_e( 'Übersicht deiner Kurs-Einnahmen.', 'theme-course-pro' ); ?></p>
            
            <?php
            require_once TCP_PLUGIN_DIR . 'admin/views/earnings.php';
            ?>
        </div>
        <?php
    }

    /**
     * Render Gamification-Seite
     */
    public function render_gamification_page() {
        ?>
        <div class="wrap tcp-admin-wrap">
            <h1><?php echo TCP_Icons::get( 'target', 24 ); ?> <?php esc_html_e( 'Gamification', 'theme-course-pro' ); ?></h1>
            <p><?php esc_html_e( 'Verwalte Badges, Punkte und Leaderboards.', 'theme-course-pro' ); ?></p>
            
            <?php
            require_once TCP_PLUGIN_DIR . 'admin/views/gamification.php';
            ?>
        </div>
        <?php
    }

    /**
     * Render Analytics-Seite
     */
    public function render_analytics_page() {
        ?>
        <div class="wrap tcp-admin-wrap">
            <h1><?php echo TCP_Icons::get( 'trending-up', 24 ); ?> <?php esc_html_e( 'Analytics', 'theme-course-pro' ); ?></h1>
            <p><?php esc_html_e( 'Detaillierte Statistiken und Berichte.', 'theme-course-pro' ); ?></p>
            
            <?php
            require_once TCP_PLUGIN_DIR . 'admin/views/analytics.php';
            ?>
        </div>
        <?php
    }
}
