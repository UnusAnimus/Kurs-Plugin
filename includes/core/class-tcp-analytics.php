<?php
/**
 * Analytics & Reporting System
 *
 * @package Theme_Course_Pro
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class TCP_Analytics {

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
        // Track user activity
        add_action('tcp_lesson_viewed', array($this, 'track_lesson_view'), 10, 3);
        add_action('tcp_course_started', array($this, 'track_course_start'), 10, 2);
        add_action('tcp_quiz_completed', array($this, 'track_quiz_completion'), 10, 4);
        add_action('tcp_course_completed', array($this, 'track_course_completion'), 10, 2);
        
        // Daily stats aggregation
        add_action('tcp_daily_stats_aggregation', array($this, 'aggregate_daily_stats'));
        
        // Schedule cron
        add_action('init', array($this, 'schedule_cron'));
        
        // AJAX handlers
        add_action('wp_ajax_tcp_get_dashboard_stats', array($this, 'ajax_get_dashboard_stats'));
        add_action('wp_ajax_tcp_get_course_analytics', array($this, 'ajax_get_course_analytics'));
        add_action('wp_ajax_tcp_get_student_analytics', array($this, 'ajax_get_student_analytics'));
        add_action('wp_ajax_tcp_export_analytics', array($this, 'ajax_export_analytics'));
    }

    /**
     * Schedule cron job
     */
    public function schedule_cron() {
        if (!wp_next_scheduled('tcp_daily_stats_aggregation')) {
            wp_schedule_event(strtotime('tomorrow 2:00'), 'daily', 'tcp_daily_stats_aggregation');
        }
    }

    /**
     * Track lesson view
     */
    public function track_lesson_view($user_id, $lesson_id, $course_id) {
        global $wpdb;
        
        $wpdb->insert(
            $wpdb->prefix . 'tcp_activity_log',
            array(
                'user_id' => $user_id,
                'activity_type' => 'lesson_view',
                'object_id' => $lesson_id,
                'object_type' => 'lesson',
                'course_id' => $course_id,
                'created_at' => current_time('mysql'),
            ),
            array('%d', '%s', '%d', '%s', '%d', '%s')
        );
    }

    /**
     * Track course start
     */
    public function track_course_start($user_id, $course_id) {
        global $wpdb;
        
        $wpdb->insert(
            $wpdb->prefix . 'tcp_activity_log',
            array(
                'user_id' => $user_id,
                'activity_type' => 'course_start',
                'object_id' => $course_id,
                'object_type' => 'course',
                'course_id' => $course_id,
                'created_at' => current_time('mysql'),
            ),
            array('%d', '%s', '%d', '%s', '%d', '%s')
        );
    }

    /**
     * Track quiz completion
     */
    public function track_quiz_completion($user_id, $quiz_id, $score, $passed) {
        global $wpdb;
        
        // Unterstütze beide Meta-Keys für Kompatibilität
        $course_id = get_post_meta($quiz_id, '_tcp_quiz_course_id', true);
        if ( ! $course_id ) {
            $course_id = get_post_meta($quiz_id, '_tcp_course_id', true);
        }
        
        $wpdb->insert(
            $wpdb->prefix . 'tcp_activity_log',
            array(
                'user_id' => $user_id,
                'activity_type' => 'quiz_complete',
                'object_id' => $quiz_id,
                'object_type' => 'quiz',
                'course_id' => $course_id,
                'meta_data' => wp_json_encode(array('score' => $score, 'passed' => $passed)),
                'created_at' => current_time('mysql'),
            ),
            array('%d', '%s', '%d', '%s', '%d', '%s', '%s')
        );
    }

    /**
     * Track course completion
     */
    public function track_course_completion($user_id, $course_id) {
        global $wpdb;
        
        $wpdb->insert(
            $wpdb->prefix . 'tcp_activity_log',
            array(
                'user_id' => $user_id,
                'activity_type' => 'course_complete',
                'object_id' => $course_id,
                'object_type' => 'course',
                'course_id' => $course_id,
                'created_at' => current_time('mysql'),
            ),
            array('%d', '%s', '%d', '%s', '%d', '%s')
        );
    }

    /**
     * Aggregate daily stats
     */
    public function aggregate_daily_stats() {
        global $wpdb;
        
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        
        // Count activities by type
        $stats = $wpdb->get_results($wpdb->prepare(
            "SELECT activity_type, COUNT(*) as count
             FROM {$wpdb->prefix}tcp_activity_log
             WHERE DATE(created_at) = %s
             GROUP BY activity_type",
            $yesterday
        ));
        
        $daily_stats = array(
            'date' => $yesterday,
            'lesson_views' => 0,
            'course_starts' => 0,
            'course_completions' => 0,
            'quiz_completions' => 0,
            'new_enrollments' => 0,
            'revenue' => 0,
        );
        
        foreach ($stats as $stat) {
            switch ($stat->activity_type) {
                case 'lesson_view':
                    $daily_stats['lesson_views'] = $stat->count;
                    break;
                case 'course_start':
                    $daily_stats['course_starts'] = $stat->count;
                    break;
                case 'course_complete':
                    $daily_stats['course_completions'] = $stat->count;
                    break;
                case 'quiz_complete':
                    $daily_stats['quiz_completions'] = $stat->count;
                    break;
            }
        }
        
        // New enrollments
        $daily_stats['new_enrollments'] = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_enrollments WHERE DATE(enrolled_at) = %s",
            $yesterday
        ));
        
        // Revenue (if WooCommerce)
        if (class_exists('WooCommerce')) {
            $daily_stats['revenue'] = $this->get_daily_revenue($yesterday);
        }
        
        // Save aggregated stats
        $wpdb->replace(
            $wpdb->prefix . 'tcp_daily_stats',
            array(
                'stat_date' => $yesterday,
                'lesson_views' => $daily_stats['lesson_views'],
                'course_starts' => $daily_stats['course_starts'],
                'course_completions' => $daily_stats['course_completions'],
                'quiz_completions' => $daily_stats['quiz_completions'],
                'new_enrollments' => $daily_stats['new_enrollments'],
                'revenue' => $daily_stats['revenue'],
            ),
            array('%s', '%d', '%d', '%d', '%d', '%d', '%f')
        );
    }

    /**
     * Get daily revenue
     */
    private function get_daily_revenue($date) {
        global $wpdb;
        
        if (!class_exists('WooCommerce')) {
            return 0;
        }
        
        $revenue = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(pm.meta_value)
             FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
             WHERE p.post_type = 'shop_order'
             AND p.post_status IN ('wc-completed', 'wc-processing')
             AND pm.meta_key = '_order_total'
             AND DATE(p.post_date) = %s",
            $date
        ));
        
        return floatval($revenue);
    }

    /**
     * Get overview stats
     */
    public function get_overview_stats($period = '30days') {
        global $wpdb;
        
        $date_from = $this->get_date_from_period($period);
        
        $stats = array(
            'total_students' => $this->get_total_students(),
            'active_students' => $this->get_active_students($date_from),
            'total_courses' => $this->get_total_courses(),
            'total_enrollments' => $this->get_total_enrollments(),
            'new_enrollments' => $this->get_new_enrollments($date_from),
            'completion_rate' => $this->get_completion_rate(),
            'total_revenue' => $this->get_total_revenue($date_from),
            'avg_course_rating' => $this->get_avg_course_rating(),
            'total_certificates' => $this->get_total_certificates(),
            'avg_quiz_score' => $this->get_avg_quiz_score($date_from),
        );
        
        return $stats;
    }

    /**
     * Get date from period
     */
    private function get_date_from_period($period) {
        switch ($period) {
            case '7days':
                return date('Y-m-d', strtotime('-7 days'));
            case '30days':
                return date('Y-m-d', strtotime('-30 days'));
            case '90days':
                return date('Y-m-d', strtotime('-90 days'));
            case '12months':
                return date('Y-m-d', strtotime('-12 months'));
            case 'all':
                return '2000-01-01';
            default:
                return date('Y-m-d', strtotime('-30 days'));
        }
    }

    /**
     * Get total students
     */
    private function get_total_students() {
        global $wpdb;
        
        return $wpdb->get_var(
            "SELECT COUNT(DISTINCT user_id) FROM {$wpdb->prefix}tcp_enrollments"
        );
    }

    /**
     * Get active students (with activity in period)
     */
    private function get_active_students($date_from) {
        global $wpdb;
        
        return $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT user_id) 
             FROM {$wpdb->prefix}tcp_activity_log 
             WHERE created_at >= %s",
            $date_from
        ));
    }

    /**
     * Get total courses
     */
    private function get_total_courses() {
        return wp_count_posts('tcp_course')->publish;
    }

    /**
     * Get total enrollments
     */
    private function get_total_enrollments() {
        global $wpdb;
        
        return $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_enrollments WHERE status = 'active'"
        );
    }

    /**
     * Get new enrollments in period
     */
    private function get_new_enrollments($date_from) {
        global $wpdb;
        
        return $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_enrollments WHERE enrolled_at >= %s",
            $date_from
        ));
    }

    /**
     * Get completion rate
     */
    private function get_completion_rate() {
        global $wpdb;
        
        $total = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_enrollments WHERE status = 'active'"
        );
        
        $completed = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_progress WHERE status = 'completed'"
        );
        
        if ($total == 0) {
            return 0;
        }
        
        return round(($completed / $total) * 100, 1);
    }

    /**
     * Get total revenue
     */
    private function get_total_revenue($date_from) {
        global $wpdb;
        
        if (!class_exists('WooCommerce')) {
            return 0;
        }
        
        return $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(revenue) FROM {$wpdb->prefix}tcp_daily_stats WHERE stat_date >= %s",
            $date_from
        )) ?: 0;
    }

    /**
     * Get average course rating
     */
    private function get_avg_course_rating() {
        global $wpdb;
        
        return $wpdb->get_var(
            "SELECT AVG(rating) FROM {$wpdb->prefix}tcp_reviews WHERE status = 'approved'"
        ) ?: 0;
    }

    /**
     * Get total certificates
     */
    private function get_total_certificates() {
        global $wpdb;
        
        return $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_certificates"
        );
    }

    /**
     * Get average quiz score
     */
    private function get_avg_quiz_score($date_from) {
        global $wpdb;
        
        return $wpdb->get_var($wpdb->prepare(
            "SELECT AVG(percentage) FROM {$wpdb->prefix}tcp_quiz_attempts WHERE started_at >= %s",
            $date_from
        )) ?: 0;
    }

    /**
     * Get chart data
     */
    public function get_chart_data($metric, $period = '30days') {
        global $wpdb;
        
        $date_from = $this->get_date_from_period($period);
        
        $data = $wpdb->get_results($wpdb->prepare(
            "SELECT stat_date, {$metric} as value
             FROM {$wpdb->prefix}tcp_daily_stats
             WHERE stat_date >= %s
             ORDER BY stat_date ASC",
            $date_from
        ));
        
        $labels = array();
        $values = array();
        
        foreach ($data as $row) {
            $labels[] = date_i18n('d.m.', strtotime($row->stat_date));
            $values[] = floatval($row->value);
        }
        
        return array(
            'labels' => $labels,
            'values' => $values,
        );
    }

    /**
     * Get top courses
     */
    public function get_top_courses($limit = 10, $order_by = 'enrollments') {
        global $wpdb;
        
        $order_column = $order_by === 'revenue' ? 'revenue' : 'enrollment_count';
        
        $courses = $wpdb->get_results($wpdb->prepare(
            "SELECT 
                c.ID,
                c.post_title,
                COUNT(DISTINCT e.user_id) as enrollment_count,
                AVG(p.progress_percent) as avg_progress,
                COUNT(DISTINCT CASE WHEN p.status = 'completed' THEN p.user_id END) as completions,
                AVG(r.rating) as avg_rating
             FROM {$wpdb->posts} c
             LEFT JOIN {$wpdb->prefix}tcp_enrollments e ON c.ID = e.course_id
             LEFT JOIN {$wpdb->prefix}tcp_progress p ON c.ID = p.course_id
             LEFT JOIN {$wpdb->prefix}tcp_reviews r ON c.ID = r.course_id AND r.status = 'approved'
             WHERE c.post_type = 'tcp_course' AND c.post_status = 'publish'
             GROUP BY c.ID
             ORDER BY {$order_column} DESC
             LIMIT %d",
            $limit
        ));
        
        return $courses;
    }

    /**
     * Get top students
     */
    public function get_top_students($limit = 10) {
        global $wpdb;
        
        $students = $wpdb->get_results($wpdb->prepare(
            "SELECT 
                u.ID,
                u.display_name,
                u.user_email,
                COUNT(DISTINCT e.course_id) as courses_enrolled,
                COUNT(DISTINCT CASE WHEN p.status = 'completed' THEN p.course_id END) as courses_completed,
                COALESCE(SUM(pt.points), 0) as total_points,
                COUNT(DISTINCT c.id) as certificates
             FROM {$wpdb->users} u
             INNER JOIN {$wpdb->prefix}tcp_enrollments e ON u.ID = e.user_id
             LEFT JOIN {$wpdb->prefix}tcp_progress p ON u.ID = p.user_id
             LEFT JOIN {$wpdb->prefix}tcp_points pt ON u.ID = pt.user_id
             LEFT JOIN {$wpdb->prefix}tcp_certificates c ON u.ID = c.user_id
             GROUP BY u.ID
             ORDER BY total_points DESC
             LIMIT %d",
            $limit
        ));
        
        return $students;
    }

    /**
     * Get course analytics
     */
    public function get_course_analytics($course_id) {
        global $wpdb;
        
        $course = get_post($course_id);
        
        if (!$course || $course->post_type !== 'tcp_course') {
            return null;
        }
        
        $analytics = array(
            'course_id' => $course_id,
            'title' => $course->post_title,
            'total_enrollments' => $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_enrollments WHERE course_id = %d",
                $course_id
            )),
            'active_enrollments' => $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_enrollments WHERE course_id = %d AND status = 'active'",
                $course_id
            )),
            'completions' => $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_progress WHERE course_id = %d AND status = 'completed'",
                $course_id
            )),
            'avg_progress' => $wpdb->get_var($wpdb->prepare(
                "SELECT AVG(progress_percent) FROM {$wpdb->prefix}tcp_progress WHERE course_id = %d",
                $course_id
            )) ?: 0,
            'avg_rating' => $wpdb->get_var($wpdb->prepare(
                "SELECT AVG(rating) FROM {$wpdb->prefix}tcp_reviews WHERE course_id = %d AND status = 'approved'",
                $course_id
            )) ?: 0,
            'review_count' => $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_reviews WHERE course_id = %d AND status = 'approved'",
                $course_id
            )),
            'certificates_issued' => $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_certificates WHERE course_id = %d",
                $course_id
            )),
        );
        
        // Lesson stats
        $analytics['lessons'] = $this->get_lesson_stats($course_id);
        
        // Quiz stats
        $analytics['quizzes'] = $this->get_quiz_stats($course_id);
        
        // Enrollment trend
        $analytics['enrollment_trend'] = $this->get_enrollment_trend($course_id);
        
        return $analytics;
    }

    /**
     * Get lesson stats for course
     */
    private function get_lesson_stats($course_id) {
        global $wpdb;
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT 
                l.ID,
                l.post_title,
                COUNT(DISTINCT p.user_id) as views,
                COUNT(DISTINCT CASE WHEN p.status = 'completed' THEN p.user_id END) as completions,
                AVG(TIMESTAMPDIFF(SECOND, p.started_at, p.last_activity)) as avg_time_spent
             FROM {$wpdb->posts} l
             LEFT JOIN {$wpdb->prefix}tcp_progress p ON p.course_id = %d AND p.user_id > 0
             WHERE l.post_type = 'tcp_lesson'
             AND l.post_status = 'publish'
             AND l.ID IN (
                 SELECT post_id FROM {$wpdb->postmeta} 
                 WHERE meta_key IN ('_tcp_lesson_course_id', '_tcp_course_id') AND meta_value = %d
             )
             GROUP BY l.ID
             ORDER BY l.menu_order ASC",
            $course_id,
            $course_id
        ));
    }

    /**
     * Get quiz stats for course
     */
    private function get_quiz_stats($course_id) {
        global $wpdb;
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT 
                q.ID,
                q.post_title,
                COUNT(DISTINCT a.user_id) as attempts,
                AVG(a.percentage) as avg_score,
                SUM(a.passed) / COUNT(*) * 100 as pass_rate
             FROM {$wpdb->posts} q
             LEFT JOIN {$wpdb->prefix}tcp_quiz_attempts a ON q.ID = a.quiz_id
             WHERE q.post_type = 'tcp_quiz'
             AND q.post_status = 'publish'
             AND q.ID IN (
                 SELECT post_id FROM {$wpdb->postmeta} 
                 WHERE meta_key IN ('_tcp_quiz_course_id', '_tcp_course_id') AND meta_value = %d
             )
             GROUP BY q.ID",
            $course_id
        ));
    }

    /**
     * Get enrollment trend for course
     */
    private function get_enrollment_trend($course_id, $days = 30) {
        global $wpdb;
        
        $date_from = date('Y-m-d', strtotime("-{$days} days"));
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(enrolled_at) as date, COUNT(*) as count
             FROM {$wpdb->prefix}tcp_enrollments
             WHERE course_id = %d AND enrolled_at >= %s
             GROUP BY DATE(enrolled_at)
             ORDER BY date ASC",
            $course_id,
            $date_from
        ));
    }

    /**
     * Get student analytics
     */
    public function get_student_analytics($user_id) {
        global $wpdb;
        
        $user = get_userdata($user_id);
        
        if (!$user) {
            return null;
        }
        
        $analytics = array(
            'user_id' => $user_id,
            'display_name' => $user->display_name,
            'email' => $user->user_email,
            'registered' => $user->user_registered,
            'courses_enrolled' => $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_enrollments WHERE user_id = %d",
                $user_id
            )),
            'courses_completed' => $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_progress WHERE user_id = %d AND status = 'completed'",
                $user_id
            )),
            'avg_progress' => $wpdb->get_var($wpdb->prepare(
                "SELECT AVG(progress_percent) FROM {$wpdb->prefix}tcp_progress WHERE user_id = %d",
                $user_id
            )) ?: 0,
            'total_points' => $wpdb->get_var($wpdb->prepare(
                "SELECT SUM(points) FROM {$wpdb->prefix}tcp_points WHERE user_id = %d",
                $user_id
            )) ?: 0,
            'badges_earned' => $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_user_badges WHERE user_id = %d",
                $user_id
            )),
            'certificates' => $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_certificates WHERE user_id = %d",
                $user_id
            )),
            'quizzes_taken' => $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_quiz_attempts WHERE user_id = %d",
                $user_id
            )),
            'avg_quiz_score' => $wpdb->get_var($wpdb->prepare(
                "SELECT AVG(percentage) FROM {$wpdb->prefix}tcp_quiz_attempts WHERE user_id = %d",
                $user_id
            )) ?: 0,
            'total_time_spent' => $wpdb->get_var($wpdb->prepare(
                "SELECT COALESCE(SUM(TIMESTAMPDIFF(SECOND, started_at, COALESCE(completed_at, last_activity))), 0)
                 FROM {$wpdb->prefix}tcp_progress 
                 WHERE user_id = %d AND started_at IS NOT NULL",
                $user_id
            )) ?: 0,
        );
        
        // Get enrolled courses with progress
        $analytics['courses'] = $wpdb->get_results($wpdb->prepare(
            "SELECT 
                c.ID,
                c.post_title,
                e.enrolled_at,
                e.status as enrollment_status,
                p.progress_percent,
                p.status as progress_status,
                p.completed_at
             FROM {$wpdb->prefix}tcp_enrollments e
             INNER JOIN {$wpdb->posts} c ON e.course_id = c.ID
             LEFT JOIN {$wpdb->prefix}tcp_progress p ON e.user_id = p.user_id AND e.course_id = p.course_id
             WHERE e.user_id = %d
             ORDER BY e.enrolled_at DESC",
            $user_id
        ));
        
        // Activity timeline
        $analytics['recent_activity'] = $wpdb->get_results($wpdb->prepare(
            "SELECT activity_type, object_id, object_type, course_id, created_at
             FROM {$wpdb->prefix}tcp_activity_log
             WHERE user_id = %d
             ORDER BY created_at DESC
             LIMIT 20",
            $user_id
        ));
        
        return $analytics;
    }

    /**
     * Export analytics as CSV
     */
    public function export_analytics($type, $params = array()) {
        $data = array();
        $headers = array();
        
        switch ($type) {
            case 'enrollments':
                $headers = array('Benutzer', 'E-Mail', 'Kurs', 'Eingeschrieben am', 'Status', 'Fortschritt');
                $data = $this->get_enrollments_export_data($params);
                break;
                
            case 'completions':
                $headers = array('Benutzer', 'E-Mail', 'Kurs', 'Abgeschlossen am', 'Zertifikat');
                $data = $this->get_completions_export_data($params);
                break;
                
            case 'quiz_results':
                $headers = array('Benutzer', 'Quiz', 'Kurs', 'Punktzahl', 'Bestanden', 'Datum');
                $data = $this->get_quiz_export_data($params);
                break;
                
            case 'revenue':
                $headers = array('Datum', 'Einnahmen', 'Bestellungen', 'Neue Einschreibungen');
                $data = $this->get_revenue_export_data($params);
                break;
        }
        
        return array(
            'headers' => $headers,
            'data' => $data,
        );
    }

    /**
     * Get enrollments export data
     */
    private function get_enrollments_export_data($params) {
        global $wpdb;
        
        $date_from = isset($params['date_from']) ? $params['date_from'] : date('Y-m-d', strtotime('-30 days'));
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT 
                u.display_name,
                u.user_email,
                c.post_title,
                e.enrolled_at,
                e.status,
                COALESCE(p.progress_percent, 0) as progress
             FROM {$wpdb->prefix}tcp_enrollments e
             INNER JOIN {$wpdb->users} u ON e.user_id = u.ID
             INNER JOIN {$wpdb->posts} c ON e.course_id = c.ID
             LEFT JOIN {$wpdb->prefix}tcp_progress p ON e.user_id = p.user_id AND e.course_id = p.course_id
             WHERE e.enrolled_at >= %s
             ORDER BY e.enrolled_at DESC",
            $date_from
        ), ARRAY_A);
    }

    /**
     * Get completions export data
     */
    private function get_completions_export_data($params) {
        global $wpdb;
        
        $date_from = isset($params['date_from']) ? $params['date_from'] : date('Y-m-d', strtotime('-30 days'));
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT 
                u.display_name,
                u.user_email,
                c.post_title,
                p.completed_at,
                CASE WHEN cert.id IS NOT NULL THEN 'Ja' ELSE 'Nein' END as has_certificate
             FROM {$wpdb->prefix}tcp_progress p
             INNER JOIN {$wpdb->users} u ON p.user_id = u.ID
             INNER JOIN {$wpdb->posts} c ON p.course_id = c.ID
             LEFT JOIN {$wpdb->prefix}tcp_certificates cert ON p.user_id = cert.user_id AND p.course_id = cert.course_id
             WHERE p.status = 'completed' AND p.completed_at >= %s
             ORDER BY p.completed_at DESC",
            $date_from
        ), ARRAY_A);
    }

    /**
     * Get quiz export data
     */
    private function get_quiz_export_data($params) {
        global $wpdb;
        
        $date_from = isset($params['date_from']) ? $params['date_from'] : date('Y-m-d', strtotime('-30 days'));
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT 
                u.display_name,
                q.post_title as quiz_title,
                c.post_title as course_title,
                a.percentage,
                CASE WHEN a.passed = 1 THEN 'Ja' ELSE 'Nein' END as passed,
                a.started_at
             FROM {$wpdb->prefix}tcp_quiz_attempts a
             INNER JOIN {$wpdb->users} u ON a.user_id = u.ID
             INNER JOIN {$wpdb->posts} q ON a.quiz_id = q.ID
             INNER JOIN {$wpdb->posts} c ON a.course_id = c.ID
             WHERE a.started_at >= %s
             ORDER BY a.started_at DESC",
            $date_from
        ), ARRAY_A);
    }

    /**
     * Get revenue export data
     */
    private function get_revenue_export_data($params) {
        global $wpdb;
        
        $date_from = isset($params['date_from']) ? $params['date_from'] : date('Y-m-d', strtotime('-30 days'));
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT 
                stat_date,
                revenue,
                new_enrollments
             FROM {$wpdb->prefix}tcp_daily_stats
             WHERE stat_date >= %s
             ORDER BY stat_date DESC",
            $date_from
        ), ARRAY_A);
    }

    /**
     * AJAX: Get dashboard stats
     */
    public function ajax_get_dashboard_stats() {
        check_ajax_referer('tcp_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Keine Berechtigung.', 'theme-course-pro')));
        }
        
        $period = isset($_POST['period']) ? sanitize_text_field($_POST['period']) : '30days';
        
        $stats = $this->get_overview_stats($period);
        $chart_data = $this->get_chart_data('new_enrollments', $period);
        $top_courses = $this->get_top_courses(5);
        $top_students = $this->get_top_students(5);
        
        wp_send_json_success(array(
            'stats' => $stats,
            'chart' => $chart_data,
            'top_courses' => $top_courses,
            'top_students' => $top_students,
        ));
    }

    /**
     * AJAX: Get course analytics
     */
    public function ajax_get_course_analytics() {
        check_ajax_referer('tcp_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Keine Berechtigung.', 'theme-course-pro')));
        }
        
        $course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : 0;
        
        if (!$course_id) {
            wp_send_json_error(array('message' => __('Ungültiger Kurs.', 'theme-course-pro')));
        }
        
        $analytics = $this->get_course_analytics($course_id);
        
        if ($analytics) {
            wp_send_json_success($analytics);
        } else {
            wp_send_json_error(array('message' => __('Kurs nicht gefunden.', 'theme-course-pro')));
        }
    }

    /**
     * AJAX: Get student analytics
     */
    public function ajax_get_student_analytics() {
        check_ajax_referer('tcp_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Keine Berechtigung.', 'theme-course-pro')));
        }
        
        $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
        
        if (!$user_id) {
            wp_send_json_error(array('message' => __('Ungültiger Benutzer.', 'theme-course-pro')));
        }
        
        $analytics = $this->get_student_analytics($user_id);
        
        if ($analytics) {
            wp_send_json_success($analytics);
        } else {
            wp_send_json_error(array('message' => __('Benutzer nicht gefunden.', 'theme-course-pro')));
        }
    }

    /**
     * AJAX: Export analytics
     */
    public function ajax_export_analytics() {
        check_ajax_referer('tcp_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Keine Berechtigung.', 'theme-course-pro')));
        }
        
        $type = isset($_POST['export_type']) ? sanitize_text_field($_POST['export_type']) : '';
        $date_from = isset($_POST['date_from']) ? sanitize_text_field($_POST['date_from']) : '';
        
        if (!$type) {
            wp_send_json_error(array('message' => __('Export-Typ fehlt.', 'theme-course-pro')));
        }
        
        $export = $this->export_analytics($type, array('date_from' => $date_from));
        
        wp_send_json_success($export);
    }

    /**
     * Render analytics page
     */
    public function render_analytics_page() {
        $period = isset($_GET['period']) ? sanitize_text_field($_GET['period']) : '30days';
        $stats = $this->get_overview_stats($period);
        $top_courses = $this->get_top_courses(10);
        $top_students = $this->get_top_students(10);
        ?>
        <div class="wrap tcp-analytics-page">
            <h1><?php _e('Analytics Dashboard', 'theme-course-pro'); ?></h1>
            
            <div class="tcp-analytics-filters">
                <select id="tcp-period-filter">
                    <option value="7days" <?php selected($period, '7days'); ?>><?php _e('Letzte 7 Tage', 'theme-course-pro'); ?></option>
                    <option value="30days" <?php selected($period, '30days'); ?>><?php _e('Letzte 30 Tage', 'theme-course-pro'); ?></option>
                    <option value="90days" <?php selected($period, '90days'); ?>><?php _e('Letzte 90 Tage', 'theme-course-pro'); ?></option>
                    <option value="12months" <?php selected($period, '12months'); ?>><?php _e('Letzte 12 Monate', 'theme-course-pro'); ?></option>
                    <option value="all" <?php selected($period, 'all'); ?>><?php _e('Gesamt', 'theme-course-pro'); ?></option>
                </select>
                
                <button type="button" class="button" id="tcp-export-btn">
                    <span class="dashicons dashicons-download"></span>
                    <?php _e('Exportieren', 'theme-course-pro'); ?>
                </button>
            </div>
            
            <!-- Overview Stats -->
            <div class="tcp-stats-grid">
                <div class="tcp-stat-card">
                    <div class="tcp-stat-icon"><span class="dashicons dashicons-groups"></span></div>
                    <div class="tcp-stat-content">
                        <div class="tcp-stat-value"><?php echo number_format_i18n($stats['total_students']); ?></div>
                        <div class="tcp-stat-label"><?php _e('Studenten gesamt', 'theme-course-pro'); ?></div>
                    </div>
                </div>
                
                <div class="tcp-stat-card">
                    <div class="tcp-stat-icon"><span class="dashicons dashicons-welcome-learn-more"></span></div>
                    <div class="tcp-stat-content">
                        <div class="tcp-stat-value"><?php echo number_format_i18n($stats['total_enrollments']); ?></div>
                        <div class="tcp-stat-label"><?php _e('Einschreibungen', 'theme-course-pro'); ?></div>
                    </div>
                </div>
                
                <div class="tcp-stat-card">
                    <div class="tcp-stat-icon"><span class="dashicons dashicons-yes-alt"></span></div>
                    <div class="tcp-stat-content">
                        <div class="tcp-stat-value"><?php echo $stats['completion_rate']; ?>%</div>
                        <div class="tcp-stat-label"><?php _e('Abschlussrate', 'theme-course-pro'); ?></div>
                    </div>
                </div>
                
                <div class="tcp-stat-card">
                    <div class="tcp-stat-icon"><span class="dashicons dashicons-star-filled"></span></div>
                    <div class="tcp-stat-content">
                        <div class="tcp-stat-value"><?php echo number_format($stats['avg_course_rating'], 1); ?></div>
                        <div class="tcp-stat-label"><?php _e('Ø Bewertung', 'theme-course-pro'); ?></div>
                    </div>
                </div>
                
                <div class="tcp-stat-card">
                    <div class="tcp-stat-icon"><span class="dashicons dashicons-awards"></span></div>
                    <div class="tcp-stat-content">
                        <div class="tcp-stat-value"><?php echo number_format_i18n($stats['total_certificates']); ?></div>
                        <div class="tcp-stat-label"><?php _e('Zertifikate', 'theme-course-pro'); ?></div>
                    </div>
                </div>
                
                <div class="tcp-stat-card">
                    <div class="tcp-stat-icon"><span class="dashicons dashicons-chart-bar"></span></div>
                    <div class="tcp-stat-content">
                        <div class="tcp-stat-value"><?php echo number_format($stats['avg_quiz_score'], 1); ?>%</div>
                        <div class="tcp-stat-label"><?php _e('Ø Quiz-Ergebnis', 'theme-course-pro'); ?></div>
                    </div>
                </div>
            </div>
            
            <!-- Charts -->
            <div class="tcp-analytics-charts">
                <div class="tcp-chart-container">
                    <h3><?php _e('Einschreibungen', 'theme-course-pro'); ?></h3>
                    <canvas id="tcp-enrollments-chart"></canvas>
                </div>
            </div>
            
            <!-- Tables -->
            <div class="tcp-analytics-tables">
                <div class="tcp-table-container">
                    <h3><?php _e('Top Kurse', 'theme-course-pro'); ?></h3>
                    <table class="widefat striped">
                        <thead>
                            <tr>
                                <th><?php _e('Kurs', 'theme-course-pro'); ?></th>
                                <th><?php _e('Einschreibungen', 'theme-course-pro'); ?></th>
                                <th><?php _e('Abschlüsse', 'theme-course-pro'); ?></th>
                                <th><?php _e('Ø Fortschritt', 'theme-course-pro'); ?></th>
                                <th><?php _e('Bewertung', 'theme-course-pro'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_courses as $course): ?>
                            <tr>
                                <td>
                                    <a href="<?php echo admin_url('admin.php?page=tcp-analytics&course_id=' . $course->ID); ?>">
                                        <?php echo esc_html($course->post_title); ?>
                                    </a>
                                </td>
                                <td><?php echo intval($course->enrollment_count); ?></td>
                                <td><?php echo intval($course->completions); ?></td>
                                <td><?php echo number_format($course->avg_progress, 0); ?>%</td>
                                <td><?php echo $course->avg_rating ? number_format($course->avg_rating, 1) . ' ★' : '-'; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="tcp-table-container">
                    <h3><?php _e('Top Studenten', 'theme-course-pro'); ?></h3>
                    <table class="widefat striped">
                        <thead>
                            <tr>
                                <th><?php _e('Student', 'theme-course-pro'); ?></th>
                                <th><?php _e('Kurse', 'theme-course-pro'); ?></th>
                                <th><?php _e('Abgeschlossen', 'theme-course-pro'); ?></th>
                                <th><?php _e('Punkte', 'theme-course-pro'); ?></th>
                                <th><?php _e('Zertifikate', 'theme-course-pro'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_students as $student): ?>
                            <tr>
                                <td>
                                    <a href="<?php echo admin_url('admin.php?page=tcp-analytics&user_id=' . $student->ID); ?>">
                                        <?php echo esc_html($student->display_name); ?>
                                    </a>
                                </td>
                                <td><?php echo intval($student->courses_enrolled); ?></td>
                                <td><?php echo intval($student->courses_completed); ?></td>
                                <td><?php echo number_format_i18n($student->total_points); ?></td>
                                <td><?php echo intval($student->certificates); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <style>
            .tcp-analytics-page { max-width: 1400px; }
            .tcp-analytics-filters { margin: 20px 0; display: flex; gap: 10px; align-items: center; }
            .tcp-stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 20px 0; }
            .tcp-stat-card { background: #fff; border: 1px solid #ddd; border-radius: 8px; padding: 20px; display: flex; align-items: center; gap: 15px; }
            .tcp-stat-icon { width: 50px; height: 50px; background: #f0f6fc; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
            .tcp-stat-icon .dashicons { font-size: 24px; width: 24px; height: 24px; color: #2271b1; }
            .tcp-stat-value { font-size: 28px; font-weight: 600; color: #1d2327; }
            .tcp-stat-label { color: #646970; font-size: 13px; }
            .tcp-analytics-charts { margin: 30px 0; }
            .tcp-chart-container { background: #fff; border: 1px solid #ddd; border-radius: 8px; padding: 20px; }
            .tcp-chart-container h3 { margin-top: 0; }
            .tcp-analytics-tables { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 30px 0; }
            .tcp-table-container { background: #fff; border: 1px solid #ddd; border-radius: 8px; padding: 20px; }
            .tcp-table-container h3 { margin-top: 0; }
            @media (max-width: 1200px) { .tcp-analytics-tables { grid-template-columns: 1fr; } }
        </style>
        
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            jQuery(document).ready(function($) {
                // Period filter
                $('#tcp-period-filter').on('change', function() {
                    window.location.href = '<?php echo admin_url('admin.php?page=tcp-analytics'); ?>&period=' + $(this).val();
                });
                
                // Initialize chart
                var ctx = document.getElementById('tcp-enrollments-chart');
                if (ctx) {
                    var chartData = <?php echo wp_json_encode($this->get_chart_data('new_enrollments', $period)); ?>;
                    new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: chartData.labels,
                            datasets: [{
                                label: '<?php _e('Neue Einschreibungen', 'theme-course-pro'); ?>',
                                data: chartData.values,
                                borderColor: '#2271b1',
                                backgroundColor: 'rgba(34, 113, 177, 0.1)',
                                fill: true,
                                tension: 0.4
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: { display: false }
                            },
                            scales: {
                                y: { beginAtZero: true }
                            }
                        }
                    });
                }
            });
        </script>
        <?php
    }
}

// Global function
function tcp_analytics() {
    return TCP_Analytics::instance();
}
