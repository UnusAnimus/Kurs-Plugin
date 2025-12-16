<?php
/**
 * Student Dashboard
 * 
 * Modernes Dashboard für eingeloggte Schüler
 *
 * @package Theme_Course_Pro
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class TCP_Student_Dashboard {

    /**
     * Instance
     */
    private static $instance = null;

    /**
     * Get instance
     */
    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        // Shortcodes
        add_shortcode('tcp_student_dashboard', array($this, 'render_dashboard'));
        add_shortcode('tcp_account', array($this, 'render_account_page'));
        
        // AJAX handlers
        add_action('wp_ajax_tcp_dashboard_get_data', array($this, 'ajax_get_dashboard_data'));
        add_action('wp_ajax_tcp_update_profile', array($this, 'ajax_update_profile'));
        add_action('wp_ajax_tcp_get_notifications', array($this, 'ajax_get_notifications'));
        add_action('wp_ajax_tcp_mark_notification_read', array($this, 'ajax_mark_notification_read'));
        
        // Enqueue
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
    }

    /**
     * Enqueue assets
     */
    public function enqueue_assets() {
        if ($this->is_dashboard_page()) {
            wp_enqueue_style(
                'tcp-dashboard',
                TCP_PLUGIN_URL . 'public/css/dashboard.css',
                array(),
                TCP_VERSION
            );
            
            wp_enqueue_script(
                'tcp-dashboard',
                TCP_PLUGIN_URL . 'public/js/dashboard.js',
                array('jquery'),
                TCP_VERSION,
                true
            );
            
            wp_localize_script('tcp-dashboard', 'tcpDashboard', array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('tcp_dashboard_nonce'),
                'strings' => array(
                    'loading' => __('Laden...', 'theme-course-pro'),
                    'error' => __('Ein Fehler ist aufgetreten', 'theme-course-pro'),
                    'saved' => __('Gespeichert!', 'theme-course-pro'),
                ),
            ));
        }
    }

    /**
     * Check if dashboard page
     */
    private function is_dashboard_page() {
        global $post;
        return $post && (
            has_shortcode($post->post_content, 'tcp_student_dashboard') ||
            has_shortcode($post->post_content, 'tcp_account')
        );
    }

    /**
     * Render dashboard
     */
    public function render_dashboard($atts) {
        if (!is_user_logged_in()) {
            return $this->render_login_required();
        }
        
        $atts = shortcode_atts(array(
            'tab' => '',
        ), $atts);
        
        $current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : ($atts['tab'] ?: 'overview');
        $user = wp_get_current_user();
        
        ob_start();
        ?>
        <div class="tcp-dashboard" data-user-id="<?php echo $user->ID; ?>">
            <!-- Sidebar -->
            <aside class="tcp-dashboard-sidebar">
                <div class="tcp-user-card">
                    <div class="tcp-user-avatar">
                        <?php echo get_avatar($user->ID, 80); ?>
                        <span class="tcp-user-level"><?php echo $this->get_user_level($user->ID); ?></span>
                    </div>
                    <div class="tcp-user-info">
                        <h3><?php echo esc_html($user->display_name); ?></h3>
                        <p class="tcp-user-points">
                            <span class="tcp-points-icon"><?php echo TCP_Icons::get( 'star', 20 ); ?></span>
                            <?php echo number_format_i18n($this->get_user_points($user->ID)); ?> <?php _e('Punkte', 'theme-course-pro'); ?>
                        </p>
                    </div>
                </div>
                
                <nav class="tcp-dashboard-nav">
                    <a href="?tab=overview" class="tcp-nav-item <?php echo $current_tab === 'overview' ? 'active' : ''; ?>">
                        <span class="tcp-nav-icon"><?php echo TCP_Icons::get( 'bar-chart-2', 20 ); ?></span>
                        <?php _e('Übersicht', 'theme-course-pro'); ?>
                    </a>
                    <a href="?tab=courses" class="tcp-nav-item <?php echo $current_tab === 'courses' ? 'active' : ''; ?>">
                        <span class="tcp-nav-icon"><?php echo TCP_Icons::get( 'book', 20 ); ?></span>
                        <?php _e('Meine Kurse', 'theme-course-pro'); ?>
                    </a>
                    <a href="?tab=progress" class="tcp-nav-item <?php echo $current_tab === 'progress' ? 'active' : ''; ?>">
                        <span class="tcp-nav-icon"><?php echo TCP_Icons::get( 'trending-up', 20 ); ?></span>
                        <?php _e('Fortschritt', 'theme-course-pro'); ?>
                    </a>
                    <a href="?tab=certificates" class="tcp-nav-item <?php echo $current_tab === 'certificates' ? 'active' : ''; ?>">
                        <span class="tcp-nav-icon"><?php echo TCP_Icons::get( 'award', 20 ); ?></span>
                        <?php _e('Zertifikate', 'theme-course-pro'); ?>
                    </a>
                    <a href="?tab=achievements" class="tcp-nav-item <?php echo $current_tab === 'achievements' ? 'active' : ''; ?>">
                        <span class="tcp-nav-icon"><?php echo TCP_Icons::get( 'target', 20 ); ?></span>
                        <?php _e('Erfolge', 'theme-course-pro'); ?>
                    </a>
                    <a href="?tab=sessions" class="tcp-nav-item <?php echo $current_tab === 'sessions' ? 'active' : ''; ?>">
                        <span class="tcp-nav-icon"><?php echo TCP_Icons::get( 'video', 20 ); ?></span>
                        <?php _e('Live Sessions', 'theme-course-pro'); ?>
                    </a>
                    <a href="?tab=notes" class="tcp-nav-item <?php echo $current_tab === 'notes' ? 'active' : ''; ?>">
                        <span class="tcp-nav-icon"><?php echo TCP_Icons::get( 'file-text', 20 ); ?></span>
                        <?php _e('Notizen', 'theme-course-pro'); ?>
                    </a>
                    <a href="?tab=settings" class="tcp-nav-item <?php echo $current_tab === 'settings' ? 'active' : ''; ?>">
                        <span class="tcp-nav-icon"><?php echo TCP_Icons::get( 'settings', 20 ); ?></span>
                        <?php _e('Einstellungen', 'theme-course-pro'); ?>
                    </a>
                </nav>
                
                <div class="tcp-streak-widget">
                    <?php $this->render_streak_widget($user->ID); ?>
                </div>
            </aside>
            
            <!-- Main Content -->
            <main class="tcp-dashboard-main">
                <?php
                switch ($current_tab) {
                    case 'courses':
                        $this->render_courses_tab($user->ID);
                        break;
                    case 'progress':
                        $this->render_progress_tab($user->ID);
                        break;
                    case 'certificates':
                        $this->render_certificates_tab($user->ID);
                        break;
                    case 'achievements':
                        $this->render_achievements_tab($user->ID);
                        break;
                    case 'sessions':
                        $this->render_sessions_tab($user->ID);
                        break;
                    case 'notes':
                        $this->render_notes_tab($user->ID);
                        break;
                    case 'settings':
                        $this->render_settings_tab($user->ID);
                        break;
                    default:
                        $this->render_overview_tab($user->ID);
                }
                ?>
            </main>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render login required
     */
    private function render_login_required() {
        ob_start();
        ?>
        <div class="tcp-login-required-box">
            <div class="tcp-login-icon"><?php echo TCP_Icons::get( 'lock', 48 ); ?></div>
            <h2><?php _e('Anmeldung erforderlich', 'theme-course-pro'); ?></h2>
            <p><?php _e('Bitte melde dich an, um auf dein Dashboard zuzugreifen.', 'theme-course-pro'); ?></p>
            <div class="tcp-login-buttons">
                <a href="<?php echo wp_login_url(get_permalink()); ?>" class="tcp-btn tcp-btn-primary">
                    <?php _e('Anmelden', 'theme-course-pro'); ?>
                </a>
                <?php if (get_option('users_can_register')): ?>
                <a href="<?php echo wp_registration_url(); ?>" class="tcp-btn tcp-btn-outline">
                    <?php _e('Registrieren', 'theme-course-pro'); ?>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render overview tab
     */
    private function render_overview_tab($user_id) {
        $stats = $this->get_user_stats($user_id);
        $recent_courses = $this->get_recent_courses($user_id, 3);
        $upcoming_sessions = $this->get_upcoming_sessions($user_id, 3);
        $recent_activity = $this->get_recent_activity($user_id, 5);
        ?>
        <div class="tcp-tab-content tcp-overview">
            <h2 class="tcp-tab-title">
                <?php _e('Willkommen zurück!', 'theme-course-pro'); ?>
            </h2>
            
            <!-- Stats Grid -->
            <div class="tcp-stats-grid">
                <div class="tcp-stat-card tcp-stat-courses">
                    <div class="tcp-stat-icon"><?php echo TCP_Icons::get( 'book', 24 ); ?></div>
                    <div class="tcp-stat-value"><?php echo intval($stats['enrolled_courses']); ?></div>
                    <div class="tcp-stat-label"><?php _e('Eingeschriebene Kurse', 'theme-course-pro'); ?></div>
                </div>
                <div class="tcp-stat-card tcp-stat-completed">
                    <div class="tcp-stat-icon"><?php echo TCP_Icons::get( 'check-circle', 24 ); ?></div>
                    <div class="tcp-stat-value"><?php echo intval($stats['completed_courses']); ?></div>
                    <div class="tcp-stat-label"><?php _e('Abgeschlossene Kurse', 'theme-course-pro'); ?></div>
                </div>
                <div class="tcp-stat-card tcp-stat-certificates">
                    <div class="tcp-stat-icon"><?php echo TCP_Icons::get( 'award', 24 ); ?></div>
                    <div class="tcp-stat-value"><?php echo intval($stats['certificates']); ?></div>
                    <div class="tcp-stat-label"><?php _e('Zertifikate', 'theme-course-pro'); ?></div>
                </div>
                <div class="tcp-stat-card tcp-stat-hours">
                    <div class="tcp-stat-icon"><?php echo TCP_Icons::get( 'clock', 24 ); ?></div>
                    <div class="tcp-stat-value"><?php echo intval($stats['learning_hours']); ?>h</div>
                    <div class="tcp-stat-label"><?php _e('Lernstunden', 'theme-course-pro'); ?></div>
                </div>
            </div>
            
            <!-- Continue Learning -->
            <?php if (!empty($recent_courses)): ?>
            <section class="tcp-section">
                <div class="tcp-section-header">
                    <h3><?php _e('Weiterlernen', 'theme-course-pro'); ?></h3>
                    <a href="?tab=courses" class="tcp-link"><?php _e('Alle Kurse →', 'theme-course-pro'); ?></a>
                </div>
                <div class="tcp-courses-row">
                    <?php foreach ($recent_courses as $course): ?>
                    <div class="tcp-course-card-mini">
                        <div class="tcp-course-thumb">
                            <?php if (has_post_thumbnail($course->course_id)): ?>
                                <?php echo get_the_post_thumbnail($course->course_id, 'medium'); ?>
                            <?php else: ?>
                                <div class="tcp-course-thumb-placeholder"><?php echo TCP_Icons::get( 'book', 32 ); ?></div>
                            <?php endif; ?>
                            <div class="tcp-progress-overlay">
                                <div class="tcp-progress-circle" data-progress="<?php echo intval($course->progress_percent); ?>">
                                    <span><?php echo intval($course->progress_percent); ?>%</span>
                                </div>
                            </div>
                        </div>
                        <div class="tcp-course-info">
                            <h4><?php echo esc_html($course->post_title); ?></h4>
                            <div class="tcp-course-meta">
                                <span><?php echo $this->get_remaining_lessons($course->course_id, $user_id); ?> <?php _e('Lektionen übrig', 'theme-course-pro'); ?></span>
                            </div>
                            <a href="<?php echo $this->get_continue_url($course->course_id, $user_id); ?>" class="tcp-btn tcp-btn-sm tcp-btn-primary">
                                <?php _e('Fortsetzen', 'theme-course-pro'); ?>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
            
            <!-- Upcoming Sessions -->
            <?php if (!empty($upcoming_sessions)): ?>
            <section class="tcp-section">
                <div class="tcp-section-header">
                    <h3><?php _e('Anstehende Live Sessions', 'theme-course-pro'); ?></h3>
                    <a href="?tab=sessions" class="tcp-link"><?php _e('Alle Sessions →', 'theme-course-pro'); ?></a>
                </div>
                <div class="tcp-sessions-list">
                    <?php foreach ($upcoming_sessions as $session): ?>
                    <div class="tcp-session-item">
                        <div class="tcp-session-date">
                            <span class="tcp-date-day"><?php echo date_i18n('d', strtotime($session->session_date)); ?></span>
                            <span class="tcp-date-month"><?php echo date_i18n('M', strtotime($session->session_date)); ?></span>
                        </div>
                        <div class="tcp-session-info">
                            <h4><?php echo esc_html($session->post_title); ?></h4>
                            <span class="tcp-session-time">
                                🕐 <?php echo esc_html($session->session_time); ?> Uhr
                            </span>
                        </div>
                        <a href="<?php echo get_permalink($session->ID); ?>" class="tcp-btn tcp-btn-sm tcp-btn-outline">
                            <?php _e('Details', 'theme-course-pro'); ?>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>
            
            <!-- Recent Activity -->
            <section class="tcp-section">
                <div class="tcp-section-header">
                    <h3><?php _e('Letzte Aktivitäten', 'theme-course-pro'); ?></h3>
                </div>
                <div class="tcp-activity-feed">
                    <?php if (empty($recent_activity)): ?>
                        <p class="tcp-empty-state"><?php _e('Noch keine Aktivitäten. Starte einen Kurs!', 'theme-course-pro'); ?></p>
                    <?php else: ?>
                        <?php foreach ($recent_activity as $activity): ?>
                        <div class="tcp-activity-item">
                            <span class="tcp-activity-icon"><?php echo $this->get_activity_icon($activity->activity_type); ?></span>
                            <div class="tcp-activity-content">
                                <p><?php echo $this->format_activity_text($activity); ?></p>
                                <span class="tcp-activity-time"><?php echo human_time_diff(strtotime($activity->created_at)); ?> <?php _e('her', 'theme-course-pro'); ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
            
            <!-- Recommendations -->
            <section class="tcp-section">
                <div class="tcp-section-header">
                    <h3><?php _e('Empfohlene Kurse', 'theme-course-pro'); ?></h3>
                </div>
                <?php $this->render_recommendations($user_id); ?>
            </section>
        </div>
        <?php
    }

    /**
     * Render courses tab
     */
    private function render_courses_tab($user_id) {
        $filter = isset($_GET['filter']) ? sanitize_text_field($_GET['filter']) : 'all';
        $courses = $this->get_user_courses($user_id, $filter);
        ?>
        <div class="tcp-tab-content tcp-courses-tab">
            <div class="tcp-tab-header">
                <h2 class="tcp-tab-title"><?php _e('Meine Kurse', 'theme-course-pro'); ?></h2>
                <div class="tcp-tab-filters">
                    <a href="?tab=courses&filter=all" class="tcp-filter-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">
                        <?php _e('Alle', 'theme-course-pro'); ?>
                    </a>
                    <a href="?tab=courses&filter=in-progress" class="tcp-filter-btn <?php echo $filter === 'in-progress' ? 'active' : ''; ?>">
                        <?php _e('In Bearbeitung', 'theme-course-pro'); ?>
                    </a>
                    <a href="?tab=courses&filter=completed" class="tcp-filter-btn <?php echo $filter === 'completed' ? 'active' : ''; ?>">
                        <?php _e('Abgeschlossen', 'theme-course-pro'); ?>
                    </a>
                </div>
            </div>
            
            <?php if (empty($courses)): ?>
            <div class="tcp-empty-state-box">
                <div class="tcp-empty-icon"><?php echo TCP_Icons::get( 'book', 48 ); ?></div>
                <h3><?php _e('Noch keine Kurse', 'theme-course-pro'); ?></h3>
                <p><?php _e('Du bist noch in keinem Kurs eingeschrieben.', 'theme-course-pro'); ?></p>
                <a href="<?php echo get_post_type_archive_link('tcp_course'); ?>" class="tcp-btn tcp-btn-primary">
                    <?php _e('Kurse entdecken', 'theme-course-pro'); ?>
                </a>
            </div>
            <?php else: ?>
            <div class="tcp-courses-grid">
                <?php foreach ($courses as $course): ?>
                <div class="tcp-course-card">
                    <div class="tcp-course-thumb">
                        <?php if (has_post_thumbnail($course->course_id)): ?>
                            <a href="<?php echo get_permalink($course->course_id); ?>">
                                <?php echo get_the_post_thumbnail($course->course_id, 'medium'); ?>
                            </a>
                        <?php else: ?>
                            <div class="tcp-course-thumb-placeholder"><?php echo TCP_Icons::get( 'book', 32 ); ?></div>
                        <?php endif; ?>
                        
                        <?php if ($course->progress_percent >= 100): ?>
                            <span class="tcp-badge tcp-badge-completed"><?php echo TCP_Icons::get( 'check-circle', 18 ); ?> <?php _e('Abgeschlossen', 'theme-course-pro'); ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="tcp-course-body">
                        <h3 class="tcp-course-title">
                            <a href="<?php echo get_permalink($course->course_id); ?>">
                                <?php echo esc_html($course->post_title); ?>
                            </a>
                        </h3>
                        
                        <div class="tcp-progress-bar-container">
                            <div class="tcp-progress-bar" style="width: <?php echo intval($course->progress_percent); ?>%"></div>
                        </div>
                        <div class="tcp-progress-info">
                            <span><?php echo intval($course->progress_percent); ?>% <?php _e('abgeschlossen', 'theme-course-pro'); ?></span>
                            <span><?php echo $this->get_completed_lessons_count($course->course_id, $user_id); ?>/<?php echo $this->get_total_lessons_count($course->course_id); ?> <?php _e('Lektionen', 'theme-course-pro'); ?></span>
                        </div>
                        
                        <div class="tcp-course-actions">
                            <?php if ($course->progress_percent >= 100): ?>
                                <a href="?tab=certificates" class="tcp-btn tcp-btn-outline">
                                    <?php _e('Zertifikat', 'theme-course-pro'); ?>
                                </a>
                                <a href="<?php echo get_permalink($course->course_id); ?>" class="tcp-btn tcp-btn-secondary">
                                    <?php _e('Wiederholen', 'theme-course-pro'); ?>
                                </a>
                            <?php else: ?>
                                <a href="<?php echo $this->get_continue_url($course->course_id, $user_id); ?>" class="tcp-btn tcp-btn-primary">
                                    <?php echo $course->progress_percent > 0 ? __('Fortsetzen', 'theme-course-pro') : __('Starten', 'theme-course-pro'); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Render progress tab
     */
    private function render_progress_tab($user_id) {
        $weekly_progress = $this->get_weekly_progress($user_id);
        $courses = $this->get_user_courses($user_id, 'all');
        ?>
        <div class="tcp-tab-content tcp-progress-tab">
            <h2 class="tcp-tab-title"><?php _e('Mein Fortschritt', 'theme-course-pro'); ?></h2>
            
            <!-- Weekly Chart -->
            <section class="tcp-section">
                <h3><?php _e('Diese Woche', 'theme-course-pro'); ?></h3>
                <div class="tcp-weekly-chart">
                    <?php foreach ($weekly_progress as $day): ?>
                    <div class="tcp-chart-bar">
                        <div class="tcp-bar-fill" style="height: <?php echo min(100, $day['minutes'] / 2); ?>%" title="<?php echo $day['minutes']; ?> Min."></div>
                        <span class="tcp-bar-label"><?php echo $day['label']; ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            
            <!-- Course Progress -->
            <section class="tcp-section">
                <h3><?php _e('Kurs-Fortschritt', 'theme-course-pro'); ?></h3>
                <div class="tcp-progress-list">
                    <?php foreach ($courses as $course): ?>
                    <div class="tcp-progress-item">
                        <div class="tcp-progress-course-info">
                            <h4><?php echo esc_html($course->post_title); ?></h4>
                            <span class="tcp-progress-detail">
                                <?php echo $this->get_completed_lessons_count($course->course_id, $user_id); ?>/<?php echo $this->get_total_lessons_count($course->course_id); ?> <?php _e('Lektionen', 'theme-course-pro'); ?>
                            </span>
                        </div>
                        <div class="tcp-progress-bar-wrapper">
                            <div class="tcp-progress-bar-container">
                                <div class="tcp-progress-bar" style="width: <?php echo intval($course->progress_percent); ?>%"></div>
                            </div>
                            <span class="tcp-progress-percent"><?php echo intval($course->progress_percent); ?>%</span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>
        <?php
    }

    /**
     * Render certificates tab
     */
    private function render_certificates_tab($user_id) {
        global $wpdb;
        $certificates = $wpdb->get_results($wpdb->prepare(
            "SELECT c.*, p.post_title as course_title
             FROM {$wpdb->prefix}tcp_certificates c
             INNER JOIN {$wpdb->posts} p ON c.course_id = p.ID
             WHERE c.user_id = %d
             ORDER BY c.issued_at DESC",
            $user_id
        ));
        ?>
        <div class="tcp-tab-content tcp-certificates-tab">
            <h2 class="tcp-tab-title"><?php _e('Meine Zertifikate', 'theme-course-pro'); ?></h2>
            
            <?php if (empty($certificates)): ?>
            <div class="tcp-empty-state-box">
                <div class="tcp-empty-icon"><?php echo TCP_Icons::get( 'award', 48 ); ?></div>
                <h3><?php _e('Noch keine Zertifikate', 'theme-course-pro'); ?></h3>
                <p><?php _e('Schließe einen Kurs ab, um dein erstes Zertifikat zu erhalten.', 'theme-course-pro'); ?></p>
            </div>
            <?php else: ?>
            <div class="tcp-certificates-grid">
                <?php foreach ($certificates as $cert): ?>
                <div class="tcp-certificate-card">
                    <div class="tcp-certificate-preview">
                        <div class="tcp-certificate-icon"><?php echo TCP_Icons::get( 'file', 32 ); ?></div>
                    </div>
                    <div class="tcp-certificate-info">
                        <h4><?php echo esc_html($cert->course_title); ?></h4>
                        <p class="tcp-certificate-number">#<?php echo esc_html($cert->certificate_number); ?></p>
                        <p class="tcp-certificate-date">
                            <?php _e('Ausgestellt am', 'theme-course-pro'); ?>: 
                            <?php echo date_i18n(get_option('date_format'), strtotime($cert->issued_at)); ?>
                        </p>
                        <div class="tcp-certificate-actions">
                            <a href="<?php echo add_query_arg('tcp_view_certificate', $cert->id, home_url()); ?>" class="tcp-btn tcp-btn-sm tcp-btn-primary" target="_blank">
                                <?php _e('Ansehen', 'theme-course-pro'); ?>
                            </a>
                            <a href="<?php echo add_query_arg('tcp_download_certificate', $cert->id, home_url()); ?>" class="tcp-btn tcp-btn-sm tcp-btn-outline">
                                <?php _e('Download', 'theme-course-pro'); ?>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Render achievements tab
     */
    private function render_achievements_tab($user_id) {
        $badges = $this->get_user_badges($user_id);
        $points = $this->get_user_points($user_id);
        $level = $this->get_user_level_data($user_id);
        ?>
        <div class="tcp-tab-content tcp-achievements-tab">
            <h2 class="tcp-tab-title"><?php _e('Meine Erfolge', 'theme-course-pro'); ?></h2>
            
            <!-- Level Progress -->
            <section class="tcp-section tcp-level-section">
                <div class="tcp-level-card">
                    <div class="tcp-level-badge">
                        <span class="tcp-level-number"><?php echo $level['level']; ?></span>
                    </div>
                    <div class="tcp-level-info">
                        <h3><?php echo esc_html($level['name']); ?></h3>
                        <div class="tcp-level-progress">
                            <div class="tcp-progress-bar-container">
                                <div class="tcp-progress-bar" style="width: <?php echo $level['progress']; ?>%"></div>
                            </div>
                            <span><?php echo number_format_i18n($points); ?> / <?php echo number_format_i18n($level['next_level_points']); ?> <?php _e('Punkte', 'theme-course-pro'); ?></span>
                        </div>
                    </div>
                </div>
            </section>
            
            <!-- Points History -->
            <section class="tcp-section">
                <h3><?php _e('Punkte-Übersicht', 'theme-course-pro'); ?></h3>
                <div class="tcp-points-summary">
                    <div class="tcp-points-total">
                        <span class="tcp-points-icon"><?php echo TCP_Icons::get( 'star', 24 ); ?></span>
                        <span class="tcp-points-value"><?php echo number_format_i18n($points); ?></span>
                        <span class="tcp-points-label"><?php _e('Gesamtpunkte', 'theme-course-pro'); ?></span>
                    </div>
                </div>
            </section>
            
            <!-- Badges -->
            <section class="tcp-section">
                <h3><?php _e('Badges', 'theme-course-pro'); ?></h3>
                <?php if (empty($badges)): ?>
                <p class="tcp-empty-state"><?php _e('Noch keine Badges verdient. Lerne weiter!', 'theme-course-pro'); ?></p>
                <?php else: ?>
                <div class="tcp-badges-grid">
                    <?php foreach ($badges as $badge): ?>
                    <div class="tcp-badge-card <?php echo $badge->earned ? 'earned' : 'locked'; ?>">
                        <div class="tcp-badge-icon">
                            <?php if ($badge->image_url): ?>
                                <img src="<?php echo esc_url($badge->image_url); ?>" alt="">
                            <?php else: ?>
                                <?php echo TCP_Icons::get( 'award', 32 ); ?>
                            <?php endif; ?>
                        </div>
                        <h4><?php echo esc_html($badge->name); ?></h4>
                        <p><?php echo esc_html($badge->description); ?></p>
                        <?php if ($badge->earned): ?>
                        <span class="tcp-badge-date"><?php echo date_i18n('d.m.Y', strtotime($badge->earned_at)); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </section>
        </div>
        <?php
    }

    /**
     * Render sessions tab
     */
    private function render_sessions_tab($user_id) {
        $upcoming = $this->get_upcoming_sessions($user_id, 10);
        $past = $this->get_past_sessions($user_id, 10);
        ?>
        <div class="tcp-tab-content tcp-sessions-tab">
            <h2 class="tcp-tab-title"><?php _e('Live Sessions', 'theme-course-pro'); ?></h2>
            
            <section class="tcp-section">
                <h3><?php _e('Anstehende Sessions', 'theme-course-pro'); ?></h3>
                <?php if (empty($upcoming)): ?>
                <p class="tcp-empty-state"><?php _e('Keine anstehenden Sessions.', 'theme-course-pro'); ?></p>
                <?php else: ?>
                <div class="tcp-sessions-grid">
                    <?php foreach ($upcoming as $session): ?>
                    <div class="tcp-session-card">
                        <div class="tcp-session-date-badge">
                            <span class="tcp-date-day"><?php echo date_i18n('d', strtotime($session->session_date)); ?></span>
                            <span class="tcp-date-month"><?php echo date_i18n('M', strtotime($session->session_date)); ?></span>
                        </div>
                        <div class="tcp-session-body">
                            <h4><?php echo esc_html($session->post_title); ?></h4>
                            <p class="tcp-session-time">🕐 <?php echo esc_html($session->session_time); ?> Uhr</p>
                            <a href="<?php echo get_permalink($session->ID); ?>" class="tcp-btn tcp-btn-sm tcp-btn-primary">
                                <?php _e('Teilnehmen', 'theme-course-pro'); ?>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </section>
            
            <section class="tcp-section">
                <h3><?php _e('Vergangene Sessions', 'theme-course-pro'); ?></h3>
                <?php if (empty($past)): ?>
                <p class="tcp-empty-state"><?php _e('Keine vergangenen Sessions.', 'theme-course-pro'); ?></p>
                <?php else: ?>
                <div class="tcp-sessions-list-compact">
                    <?php foreach ($past as $session): ?>
                    <div class="tcp-session-item-compact">
                        <span class="tcp-session-title"><?php echo esc_html($session->post_title); ?></span>
                        <span class="tcp-session-date"><?php echo date_i18n('d.m.Y', strtotime($session->session_date)); ?></span>
                        <?php if ($session->recording_url): ?>
                        <a href="<?php echo esc_url($session->recording_url); ?>" class="tcp-btn tcp-btn-xs tcp-btn-outline">
                            <?php _e('Aufzeichnung', 'theme-course-pro'); ?>
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </section>
        </div>
        <?php
    }

    /**
     * Render notes tab
     */
    private function render_notes_tab($user_id) {
        global $wpdb;
        $notes = $wpdb->get_results($wpdb->prepare(
            "SELECT n.*, l.post_title as lesson_title, c.post_title as course_title
             FROM {$wpdb->prefix}tcp_notes n
             INNER JOIN {$wpdb->posts} l ON n.lesson_id = l.ID
             INNER JOIN {$wpdb->posts} c ON n.course_id = c.ID
             WHERE n.user_id = %d
             ORDER BY n.updated_at DESC",
            $user_id
        ));
        ?>
        <div class="tcp-tab-content tcp-notes-tab">
            <h2 class="tcp-tab-title"><?php _e('Meine Notizen', 'theme-course-pro'); ?></h2>
            
            <?php if (empty($notes)): ?>
            <div class="tcp-empty-state-box">
                <div class="tcp-empty-icon"><?php echo TCP_Icons::get( 'file-text', 48 ); ?></div>
                <h3><?php _e('Noch keine Notizen', 'theme-course-pro'); ?></h3>
                <p><?php _e('Erstelle Notizen während du lernst.', 'theme-course-pro'); ?></p>
            </div>
            <?php else: ?>
            <div class="tcp-notes-list">
                <?php foreach ($notes as $note): ?>
                <div class="tcp-note-card">
                    <div class="tcp-note-header">
                        <span class="tcp-note-course"><?php echo esc_html($note->course_title); ?></span>
                        <span class="tcp-note-lesson"><?php echo esc_html($note->lesson_title); ?></span>
                    </div>
                    <div class="tcp-note-content">
                        <?php echo wp_kses_post(wpautop($note->note_content)); ?>
                    </div>
                    <div class="tcp-note-footer">
                        <span class="tcp-note-date"><?php echo human_time_diff(strtotime($note->updated_at)); ?> <?php _e('her', 'theme-course-pro'); ?></span>
                        <a href="<?php echo get_permalink($note->lesson_id); ?>" class="tcp-link">
                            <?php _e('Zur Lektion →', 'theme-course-pro'); ?>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Render settings tab
     */
    private function render_settings_tab($user_id) {
        $user = get_userdata($user_id);
        ?>
        <div class="tcp-tab-content tcp-settings-tab">
            <h2 class="tcp-tab-title"><?php _e('Einstellungen', 'theme-course-pro'); ?></h2>
            
            <form class="tcp-settings-form" id="tcp-profile-form">
                <section class="tcp-section">
                    <h3><?php _e('Profil', 'theme-course-pro'); ?></h3>
                    
                    <div class="tcp-form-row">
                        <label for="display_name"><?php _e('Anzeigename', 'theme-course-pro'); ?></label>
                        <input type="text" id="display_name" name="display_name" value="<?php echo esc_attr($user->display_name); ?>">
                    </div>
                    
                    <div class="tcp-form-row">
                        <label for="user_email"><?php _e('E-Mail', 'theme-course-pro'); ?></label>
                        <input type="email" id="user_email" name="user_email" value="<?php echo esc_attr($user->user_email); ?>">
                    </div>
                    
                    <div class="tcp-form-row">
                        <label for="description"><?php _e('Über mich', 'theme-course-pro'); ?></label>
                        <textarea id="description" name="description" rows="4"><?php echo esc_textarea($user->description); ?></textarea>
                    </div>
                </section>
                
                <section class="tcp-section">
                    <h3><?php _e('Benachrichtigungen', 'theme-course-pro'); ?></h3>
                    
                    <div class="tcp-form-row tcp-checkbox-row">
                        <label>
                            <input type="checkbox" name="notify_course_updates" value="1" <?php checked(get_user_meta($user_id, 'tcp_notify_course_updates', true), '1'); ?>>
                            <?php _e('Kurs-Updates per E-Mail erhalten', 'theme-course-pro'); ?>
                        </label>
                    </div>
                    
                    <div class="tcp-form-row tcp-checkbox-row">
                        <label>
                            <input type="checkbox" name="notify_session_reminders" value="1" <?php checked(get_user_meta($user_id, 'tcp_notify_session_reminders', true), '1'); ?>>
                            <?php _e('Erinnerungen für Live Sessions', 'theme-course-pro'); ?>
                        </label>
                    </div>
                    
                    <div class="tcp-form-row tcp-checkbox-row">
                        <label>
                            <input type="checkbox" name="notify_achievements" value="1" <?php checked(get_user_meta($user_id, 'tcp_notify_achievements', true), '1'); ?>>
                            <?php _e('Benachrichtigungen bei neuen Erfolgen', 'theme-course-pro'); ?>
                        </label>
                    </div>
                </section>
                
                <div class="tcp-form-actions">
                    <button type="submit" class="tcp-btn tcp-btn-primary">
                        <?php _e('Speichern', 'theme-course-pro'); ?>
                    </button>
                </div>
            </form>
            
            <section class="tcp-section tcp-danger-zone">
                <h3><?php _e('Passwort ändern', 'theme-course-pro'); ?></h3>
                <p><?php _e('Um dein Passwort zu ändern, nutze die WordPress Passwort-Funktion.', 'theme-course-pro'); ?></p>
                <a href="<?php echo admin_url('profile.php'); ?>" class="tcp-btn tcp-btn-outline">
                    <?php _e('Passwort ändern', 'theme-course-pro'); ?>
                </a>
            </section>
        </div>
        <?php
    }

    /**
     * Render streak widget
     */
    private function render_streak_widget($user_id) {
        global $wpdb;
        $streak = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tcp_streaks WHERE user_id = %d",
            $user_id
        ));
        
        $current_streak = $streak ? $streak->current_streak : 0;
        $longest_streak = $streak ? $streak->longest_streak : 0;
        ?>
        <div class="tcp-streak-card">
            <div class="tcp-streak-flame"><?php echo TCP_Icons::get( 'zap', 64 ); ?></div>
            <div class="tcp-streak-info">
                <span class="tcp-streak-count"><?php echo intval($current_streak); ?></span>
                <span class="tcp-streak-label"><?php _e('Tage Streak', 'theme-course-pro'); ?></span>
            </div>
            <div class="tcp-streak-best">
                <?php _e('Bester:', 'theme-course-pro'); ?> <?php echo intval($longest_streak); ?> <?php _e('Tage', 'theme-course-pro'); ?>
            </div>
        </div>
        <?php
    }

    /**
     * Render recommendations
     */
    private function render_recommendations($user_id) {
        $enrolled_ids = $this->get_enrolled_course_ids($user_id);
        
        $args = array(
            'post_type' => 'tcp_course',
            'posts_per_page' => 3,
            'post_status' => 'publish',
            'post__not_in' => $enrolled_ids,
            'orderby' => 'rand',
        );
        
        $courses = get_posts($args);
        
        if (empty($courses)) {
            echo '<p class="tcp-empty-state">' . __('Keine weiteren Kursempfehlungen verfügbar.', 'theme-course-pro') . '</p>';
            return;
        }
        ?>
        <div class="tcp-recommendations-grid">
            <?php foreach ($courses as $course): ?>
            <div class="tcp-recommendation-card">
                <?php if (has_post_thumbnail($course->ID)): ?>
                    <div class="tcp-rec-thumb">
                        <?php echo get_the_post_thumbnail($course->ID, 'thumbnail'); ?>
                    </div>
                <?php endif; ?>
                <div class="tcp-rec-info">
                    <h4><?php echo esc_html($course->post_title); ?></h4>
                    <a href="<?php echo get_permalink($course->ID); ?>" class="tcp-btn tcp-btn-sm tcp-btn-outline">
                        <?php _e('Mehr erfahren', 'theme-course-pro'); ?>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php
    }

    // ========================
    // Helper Methods
    // ========================

    private function get_user_stats($user_id) {
        global $wpdb;
        
        // Berechne Lernstunden aus der Differenz zwischen started_at und last_activity
        $learning_hours = $wpdb->get_var($wpdb->prepare(
            "SELECT COALESCE(SUM(TIMESTAMPDIFF(HOUR, started_at, COALESCE(completed_at, last_activity))), 0) 
             FROM {$wpdb->prefix}tcp_progress 
             WHERE user_id = %d AND started_at IS NOT NULL",
            $user_id
        )) ?: 0;
        
        return array(
            'enrolled_courses' => $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_enrollments WHERE user_id = %d",
                $user_id
            )),
            'completed_courses' => $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_progress WHERE user_id = %d AND status = 'completed'",
                $user_id
            )),
            'certificates' => $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_certificates WHERE user_id = %d",
                $user_id
            )),
            'learning_hours' => round($learning_hours),
        );
    }

    private function get_user_points($user_id) {
        global $wpdb;
        return $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(points) FROM {$wpdb->prefix}tcp_points WHERE user_id = %d",
            $user_id
        )) ?: 0;
    }

    private function get_user_level($user_id) {
        $points = $this->get_user_points($user_id);
        $level = floor($points / 1000) + 1;
        return min($level, 99);
    }

    private function get_user_level_data($user_id) {
        $points = $this->get_user_points($user_id);
        $level = $this->get_user_level($user_id);
        $current_level_points = ($level - 1) * 1000;
        $next_level_points = $level * 1000;
        $progress = (($points - $current_level_points) / 1000) * 100;
        
        $level_names = array(
            1 => 'Anfänger',
            2 => 'Lernender',
            3 => 'Fortgeschrittener',
            4 => 'Experte',
            5 => 'Meister',
        );
        
        return array(
            'level' => $level,
            'name' => isset($level_names[$level]) ? $level_names[$level] : 'Level ' . $level,
            'points' => $points,
            'next_level_points' => $next_level_points,
            'progress' => min(100, $progress),
        );
    }

    private function get_recent_courses($user_id, $limit = 3) {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            "SELECT e.*, p.post_title, COALESCE(pr.progress_percent, 0) as progress_percent
             FROM {$wpdb->prefix}tcp_enrollments e
             INNER JOIN {$wpdb->posts} p ON e.course_id = p.ID
             LEFT JOIN {$wpdb->prefix}tcp_progress pr ON e.user_id = pr.user_id AND e.course_id = pr.course_id
             WHERE e.user_id = %d AND e.status = 'active'
             ORDER BY e.enrolled_at DESC
             LIMIT %d",
            $user_id,
            $limit
        ));
    }

    private function get_user_courses($user_id, $filter = 'all') {
        global $wpdb;
        
        $where = "WHERE e.user_id = %d";
        
        if ($filter === 'in-progress') {
            $where .= " AND (pr.progress_percent IS NULL OR pr.progress_percent < 100)";
        } elseif ($filter === 'completed') {
            $where .= " AND pr.progress_percent >= 100";
        }
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT e.*, p.post_title, COALESCE(pr.progress_percent, 0) as progress_percent
             FROM {$wpdb->prefix}tcp_enrollments e
             INNER JOIN {$wpdb->posts} p ON e.course_id = p.ID
             LEFT JOIN {$wpdb->prefix}tcp_progress pr ON e.user_id = pr.user_id AND e.course_id = pr.course_id
             {$where}
             ORDER BY e.enrolled_at DESC",
            $user_id
        ));
    }

    private function get_enrolled_course_ids($user_id) {
        global $wpdb;
        $ids = $wpdb->get_col($wpdb->prepare(
            "SELECT course_id FROM {$wpdb->prefix}tcp_enrollments WHERE user_id = %d",
            $user_id
        ));
        return !empty($ids) ? $ids : array(0);
    }

    private function get_upcoming_sessions($user_id, $limit = 5) {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            "SELECT p.*, pm1.meta_value as session_date, pm2.meta_value as session_time
             FROM {$wpdb->prefix}tcp_session_registrations r
             INNER JOIN {$wpdb->posts} p ON r.session_id = p.ID
             INNER JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_tcp_session_date'
             INNER JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_tcp_session_time'
             WHERE r.user_id = %d AND pm1.meta_value >= %s
             ORDER BY pm1.meta_value ASC
             LIMIT %d",
            $user_id,
            date('Y-m-d'),
            $limit
        ));
    }

    private function get_past_sessions($user_id, $limit = 10) {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            "SELECT p.*, pm1.meta_value as session_date, pm3.meta_value as recording_url
             FROM {$wpdb->prefix}tcp_session_registrations r
             INNER JOIN {$wpdb->posts} p ON r.session_id = p.ID
             INNER JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_tcp_session_date'
             LEFT JOIN {$wpdb->postmeta} pm3 ON p.ID = pm3.post_id AND pm3.meta_key = '_tcp_recording_url'
             WHERE r.user_id = %d AND pm1.meta_value < %s
             ORDER BY pm1.meta_value DESC
             LIMIT %d",
            $user_id,
            date('Y-m-d'),
            $limit
        ));
    }

    private function get_recent_activity($user_id, $limit = 5) {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tcp_activity_log
             WHERE user_id = %d
             ORDER BY created_at DESC
             LIMIT %d",
            $user_id,
            $limit
        ));
    }

    private function get_weekly_progress($user_id) {
        global $wpdb;
        $days = array();
        $day_labels = array('Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So');
        
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $day_of_week = date('N', strtotime($date)) - 1;
            
            // Berechne Lernminuten aus last_activity Zeitstempeln an diesem Tag
            $minutes = $wpdb->get_var($wpdb->prepare(
                "SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE, 
                    GREATEST(started_at, %s),
                    LEAST(COALESCE(last_activity, NOW()), DATE_ADD(%s, INTERVAL 1 DAY))
                )), 0)
                 FROM {$wpdb->prefix}tcp_progress
                 WHERE user_id = %d AND DATE(last_activity) = %s",
                $date,
                $date,
                $user_id,
                $date
            )) ?: 0;
            
            $days[] = array(
                'date' => $date,
                'label' => $day_labels[$day_of_week],
                'minutes' => max(0, min(480, round($minutes))), // Cap at 8 hours per day
            );
        }
        
        return $days;
    }

    private function get_user_badges($user_id) {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            "SELECT b.*, ub.earned_at, IF(ub.id IS NOT NULL, 1, 0) as earned
             FROM {$wpdb->prefix}tcp_badges b
             LEFT JOIN {$wpdb->prefix}tcp_user_badges ub ON b.id = ub.badge_id AND ub.user_id = %d
             ORDER BY earned DESC, b.id ASC",
            $user_id
        ));
    }

    private function get_continue_url($course_id, $user_id) {
        global $wpdb;
        
        // Find last incomplete lesson - unterstütze beide Meta-Keys
        $lesson_id = $wpdb->get_var($wpdb->prepare(
            "SELECT l.ID FROM {$wpdb->posts} l
             INNER JOIN {$wpdb->postmeta} pm ON l.ID = pm.post_id 
             AND pm.meta_key IN ('_tcp_lesson_course_id', '_tcp_course_id') AND pm.meta_value = %d
             LEFT JOIN {$wpdb->prefix}tcp_progress p ON l.ID = p.current_lesson_id AND p.user_id = %d
             WHERE l.post_type = 'tcp_lesson' AND l.post_status = 'publish'
             AND (p.status IS NULL OR p.status != 'completed')
             ORDER BY l.menu_order ASC
             LIMIT 1",
            $course_id,
            $user_id
        ));
        
        if ($lesson_id) {
            return get_permalink($lesson_id);
        }
        
        return get_permalink($course_id);
    }

    private function get_remaining_lessons($course_id, $user_id) {
        $total = $this->get_total_lessons_count($course_id);
        $completed = $this->get_completed_lessons_count($course_id, $user_id);
        return max(0, $total - $completed);
    }

    private function get_total_lessons_count($course_id) {
        global $wpdb;
        return $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
             WHERE p.post_type = 'tcp_lesson' AND p.post_status = 'publish'
             AND pm.meta_key IN ('_tcp_lesson_course_id', '_tcp_course_id') AND pm.meta_value = %d",
            $course_id
        ));
    }

    private function get_completed_lessons_count($course_id, $user_id) {
        global $wpdb;
        
        // Neue Logik basierend auf der aktualisierten tcp_progress Tabelle
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT completed_lessons FROM {$wpdb->prefix}tcp_progress
             WHERE user_id = %d AND course_id = %d",
            $user_id,
            $course_id
        ));
        
        if ( $row && $row->completed_lessons ) {
            $completed = json_decode( $row->completed_lessons, true );
            return is_array( $completed ) ? count( $completed ) : 0;
        }
        
        return 0;
    }

    private function get_activity_icon($type) {
        $icons = array(
            'lesson_view' => TCP_Icons::get( 'book-open', 18 ),
            'lesson_complete' => TCP_Icons::get( 'check-circle', 18 ),
            'course_start' => TCP_Icons::get( 'play', 18 ),
            'course_complete' => TCP_Icons::get( 'award', 18 ),
            'quiz_complete' => TCP_Icons::get( 'file-text', 18 ),
            'badge_earned' => TCP_Icons::get( 'award', 18 ),
            'certificate_earned' => TCP_Icons::get( 'file', 18 ),
        );
        return isset($icons[$type]) ? $icons[$type] : TCP_Icons::get( 'activity', 18 );
    }

    private function format_activity_text($activity) {
        $texts = array(
            'lesson_view' => __('Lektion angesehen', 'theme-course-pro'),
            'lesson_complete' => __('Lektion abgeschlossen', 'theme-course-pro'),
            'course_start' => __('Kurs gestartet', 'theme-course-pro'),
            'course_complete' => __('Kurs abgeschlossen', 'theme-course-pro'),
            'quiz_complete' => __('Quiz absolviert', 'theme-course-pro'),
            'badge_earned' => __('Badge verdient', 'theme-course-pro'),
        );
        return isset($texts[$activity->activity_type]) ? $texts[$activity->activity_type] : $activity->activity_type;
    }

    // ========================
    // AJAX Handlers
    // ========================

    /**
     * AJAX: Get Dashboard Data
     */
    public function ajax_get_dashboard_data() {
        check_ajax_referer('tcp_dashboard_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Nicht angemeldet.', 'theme-course-pro')));
        }
        
        $user_id = get_current_user_id();
        
        wp_send_json_success(array(
            'stats' => $this->get_user_stats($user_id),
            'courses' => $this->get_enrolled_courses($user_id),
            'activities' => $this->get_recent_activities($user_id, 10),
        ));
    }

    /**
     * AJAX: Get Notifications
     */
    public function ajax_get_notifications() {
        check_ajax_referer('tcp_dashboard_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Nicht angemeldet.', 'theme-course-pro')));
        }
        
        $user_id = get_current_user_id();
        $notifications = get_user_meta($user_id, 'tcp_notifications', true) ?: array();
        
        // Sort by date descending
        usort($notifications, function($a, $b) {
            return strtotime($b['created_at'] ?? 0) - strtotime($a['created_at'] ?? 0);
        });
        
        wp_send_json_success(array('notifications' => array_slice($notifications, 0, 20)));
    }

    /**
     * AJAX: Mark Notification Read
     */
    public function ajax_mark_notification_read() {
        check_ajax_referer('tcp_dashboard_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Nicht angemeldet.', 'theme-course-pro')));
        }
        
        $user_id = get_current_user_id();
        $notification_id = isset($_POST['notification_id']) ? sanitize_text_field($_POST['notification_id']) : '';
        
        $notifications = get_user_meta($user_id, 'tcp_notifications', true) ?: array();
        
        foreach ($notifications as &$notification) {
            if (isset($notification['id']) && $notification['id'] === $notification_id) {
                $notification['read'] = true;
                break;
            }
        }
        
        update_user_meta($user_id, 'tcp_notifications', $notifications);
        
        wp_send_json_success(array('message' => __('Benachrichtigung gelesen.', 'theme-course-pro')));
    }

    public function ajax_update_profile() {
        check_ajax_referer('tcp_dashboard_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Nicht angemeldet.', 'theme-course-pro')));
        }
        
        $user_id = get_current_user_id();
        
        $data = array('ID' => $user_id);
        
        if (isset($_POST['display_name'])) {
            $data['display_name'] = sanitize_text_field($_POST['display_name']);
        }
        
        if (isset($_POST['user_email'])) {
            $data['user_email'] = sanitize_email($_POST['user_email']);
        }
        
        if (isset($_POST['description'])) {
            $data['description'] = sanitize_textarea_field($_POST['description']);
        }
        
        $result = wp_update_user($data);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        // Update notification settings
        update_user_meta($user_id, 'tcp_notify_course_updates', isset($_POST['notify_course_updates']) ? '1' : '0');
        update_user_meta($user_id, 'tcp_notify_session_reminders', isset($_POST['notify_session_reminders']) ? '1' : '0');
        update_user_meta($user_id, 'tcp_notify_achievements', isset($_POST['notify_achievements']) ? '1' : '0');
        
        wp_send_json_success(array('message' => __('Profil gespeichert!', 'theme-course-pro')));
    }
}

// Initialize
function tcp_student_dashboard() {
    return TCP_Student_Dashboard::instance();
}
