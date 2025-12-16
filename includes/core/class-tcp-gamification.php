<?php
/**
 * Gamification System
 * 
 * Punkte, Badges, Ranglisten und Achievements
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class TCP_Gamification {

    /**
     * Instance
     */
    private static $instance = null;

    /**
     * Point values for actions
     */
    private $point_values = array();

    /**
     * Get instance
     */
    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->init_point_values();
        $this->init_hooks();
    }

    /**
     * Initialize point values from saved settings
     */
    private function init_point_values() {
        // Get saved gamification settings
        $options = get_option( 'tcp_gamification', array() );
        
        // Build point values from saved settings with defaults
        // Uses tcp_gamification option or TCP_Settings for consolidated settings
        $defaults = array(
            'lesson_complete'     => isset( $options['points_lesson_complete'] ) ? absint( $options['points_lesson_complete'] ) : 10,
            'course_complete'     => isset( $options['points_course_complete'] ) ? absint( $options['points_course_complete'] ) : 100,
            'quiz_pass'           => isset( $options['points_quiz_pass'] ) ? absint( $options['points_quiz_pass'] ) : 25,
            'quiz_perfect'        => isset( $options['points_quiz_perfect'] ) ? absint( $options['points_quiz_perfect'] ) : 50,
            'first_lesson'        => isset( $options['points_first_lesson'] ) ? absint( $options['points_first_lesson'] ) : 15,
            'daily_login'         => isset( $options['points_daily_login'] ) ? absint( $options['points_daily_login'] ) : 5,
            'streak_7_days'       => 50, // Not configurable via UI
            'streak_30_days'      => 200, // Not configurable via UI
            'review_written'      => isset( $options['points_review_written'] ) ? absint( $options['points_review_written'] ) : 20,
            'note_created'        => isset( $options['points_note_created'] ) ? absint( $options['points_note_created'] ) : 5,
            'certificate_earned'  => isset( $options['points_certificate_earned'] ) ? absint( $options['points_certificate_earned'] ) : 75,
            'course_enrolled'     => isset( $options['points_course_enrolled'] ) ? absint( $options['points_course_enrolled'] ) : 10,
            'profile_complete'    => 25, // Not configurable via UI
            'first_course'        => 50, // Not configurable via UI
            'helped_others'       => 15, // Not configurable via UI
            // Community / Discussions (v1.3.0)
            'discussion_created'  => isset( $options['points_discussion_created'] ) ? absint( $options['points_discussion_created'] ) : 5,
            'discussion_reply'    => isset( $options['points_discussion_reply'] ) ? absint( $options['points_discussion_reply'] ) : 3,
            'best_answer'         => isset( $options['points_best_answer'] ) ? absint( $options['points_best_answer'] ) : 25,
            'discussion_liked'    => 1, // Not configurable, small reward
            'discussion_helpful'  => 10, // When your answer is marked helpful
        );
        
        $this->point_values = apply_filters( 'tcp_point_values', $defaults );
    }
    
    /**
     * Check if gamification is enabled
     * 
     * @return bool
     */
    public function is_enabled() {
        $options = get_option( 'tcp_gamification', array() );
        return ! empty( $options['enabled'] );
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Point awarding hooks
        add_action('tcp_lesson_completed', array($this, 'on_lesson_complete'), 10, 3);
        add_action('tcp_course_completed', array($this, 'on_course_complete'), 10, 2);
        add_action('tcp_quiz_completed', array($this, 'on_quiz_complete'), 10, 5);
        add_action('tcp_enrollment_created', array($this, 'on_enrollment'), 10, 3);
        add_action('tcp_review_submitted', array($this, 'on_review_submit'), 10, 2);
        add_action('tcp_note_created', array($this, 'on_note_create'), 10, 2);
        add_action('tcp_certificate_generated', array($this, 'on_certificate'), 10, 3);
        add_action('wp_login', array($this, 'on_daily_login'), 10, 2);
        
        // Badge checking
        add_action('tcp_points_awarded', array($this, 'check_badges'), 10, 4);
        add_action('tcp_course_completed', array($this, 'check_course_badges'), 10, 2);
        
        // AJAX handlers
        add_action('wp_ajax_tcp_get_leaderboard', array($this, 'ajax_get_leaderboard'));
        add_action('wp_ajax_nopriv_tcp_get_leaderboard', array($this, 'ajax_get_leaderboard'));
        add_action('wp_ajax_tcp_get_user_stats', array($this, 'ajax_get_user_stats'));
        add_action('wp_ajax_tcp_claim_reward', array($this, 'ajax_claim_reward'));
        add_action('wp_ajax_tcp_repair_badge_encoding', array($this, 'ajax_repair_badge_encoding'));
        
        // Admin notice for encoding issues
        add_action('admin_notices', array($this, 'check_badge_encoding_notice'));
        
        // Shortcodes
        add_shortcode('tcp_leaderboard', array($this, 'shortcode_leaderboard'));
        add_shortcode('tcp_user_points', array($this, 'shortcode_user_points'));
        add_shortcode('tcp_user_badges', array($this, 'shortcode_user_badges'));
        add_shortcode('tcp_user_level', array($this, 'shortcode_user_level'));
        add_shortcode('tcp_achievements', array($this, 'shortcode_achievements'));
        
        // Create default badges on activation
        add_action('tcp_plugin_activated', array($this, 'create_default_badges'));
    }

    /**
     * Award points to user
     */
    public function award_points($user_id, $action, $reference_id = 0, $custom_points = null) {
        global $wpdb;
        
        // Check if gamification is enabled
        if ( ! $this->is_enabled() ) {
            return false;
        }
        
        // Get point value
        $points = $custom_points !== null ? $custom_points : ($this->point_values[$action] ?? 0);
        
        if ($points <= 0) {
            return false;
        }
        
        // Check for duplicate awards (prevent gaming)
        if ($reference_id > 0) {
            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}tcp_points 
                 WHERE user_id = %d AND action = %s AND reference_id = %d",
                $user_id, $action, $reference_id
            ));
            
            if ($existing) {
                return false;
            }
        }
        
        // Insert points record
        $result = $wpdb->insert(
            $wpdb->prefix . 'tcp_points',
            array(
                'user_id'        => $user_id,
                'points'         => $points,
                'action'         => $action,
                'reference_id'   => $reference_id,
                'reference_type' => $this->get_reference_type($action),
                'description'    => $this->get_action_description($action),
                'created_at'     => current_time('mysql'),
            ),
            array('%d', '%d', '%s', '%d', '%s', '%s', '%s')
        );
        
        if ($result) {
            // Update user's total points cache
            $this->update_user_points_cache($user_id);
            
            // Check for level up
            $this->check_level_up($user_id);
            
            // Fire action for extensions
            do_action('tcp_points_awarded', $user_id, $points, $action, $reference_id);
            
            return $wpdb->insert_id;
        }
        
        return false;
    }

    /**
     * Get reference type for action
     */
    private function get_reference_type($action) {
        $types = array(
            'lesson_complete'    => 'lesson',
            'course_complete'    => 'course',
            'quiz_pass'          => 'quiz',
            'quiz_perfect'       => 'quiz',
            'review_written'     => 'review',
            'note_created'       => 'note',
            'certificate_earned' => 'certificate',
            'course_enrolled'    => 'enrollment',
        );
        
        return $types[$action] ?? 'other';
    }

    /**
     * Get action description
     */
    private function get_action_description($action) {
        $descriptions = array(
            'lesson_complete'    => __('Lektion abgeschlossen', 'theme-course-pro'),
            'course_complete'    => __('Kurs abgeschlossen', 'theme-course-pro'),
            'quiz_pass'          => __('Quiz bestanden', 'theme-course-pro'),
            'quiz_perfect'       => __('Quiz mit 100% bestanden', 'theme-course-pro'),
            'first_lesson'       => __('Erste Lektion abgeschlossen', 'theme-course-pro'),
            'daily_login'        => __('Täglicher Login', 'theme-course-pro'),
            'streak_7_days'      => __('7-Tage Lernserie', 'theme-course-pro'),
            'streak_30_days'     => __('30-Tage Lernserie', 'theme-course-pro'),
            'review_written'     => __('Bewertung geschrieben', 'theme-course-pro'),
            'note_created'       => __('Notiz erstellt', 'theme-course-pro'),
            'certificate_earned' => __('Zertifikat erhalten', 'theme-course-pro'),
            'course_enrolled'    => __('In Kurs eingeschrieben', 'theme-course-pro'),
            'profile_complete'   => __('Profil vervollständigt', 'theme-course-pro'),
            'first_course'       => __('Ersten Kurs abgeschlossen', 'theme-course-pro'),
            'helped_others'      => __('Anderen geholfen', 'theme-course-pro'),
        );
        
        return $descriptions[$action] ?? $action;
    }

    /**
     * Get user's total points
     */
    public function get_user_points($user_id) {
        $cached = get_user_meta($user_id, '_tcp_total_points', true);
        
        if ($cached !== '') {
            return intval($cached);
        }
        
        return $this->calculate_user_points($user_id);
    }

    /**
     * Calculate user's total points from database
     */
    private function calculate_user_points($user_id) {
        global $wpdb;
        
        $total = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(points) FROM {$wpdb->prefix}tcp_points WHERE user_id = %d",
            $user_id
        ));
        
        $total = intval($total);
        update_user_meta($user_id, '_tcp_total_points', $total);
        
        return $total;
    }

    /**
     * Update user points cache
     */
    private function update_user_points_cache($user_id) {
        $this->calculate_user_points($user_id);
    }

    /**
     * Get user's level based on points
     */
    public function get_user_level($user_id) {
        $points = $this->get_user_points($user_id);
        $levels = $this->get_levels();
        
        $current_level = $levels[0];
        
        foreach ($levels as $level) {
            if ($points >= $level['min_points']) {
                $current_level = $level;
            } else {
                break;
            }
        }
        
        return $current_level;
    }

    /**
     * Get all levels
     */
    public function get_levels() {
        return apply_filters('tcp_gamification_levels', array(
            array(
                'level'      => 1,
                'name'       => __('Anfänger', 'theme-course-pro'),
                'min_points' => 0,
                'icon'       => 'user',
                'color'      => '#9ca3af',
            ),
            array(
                'level'      => 2,
                'name'       => __('Lernender', 'theme-course-pro'),
                'min_points' => 100,
                'icon'       => 'book',
                'color'      => '#22c55e',
            ),
            array(
                'level'      => 3,
                'name'       => __('Fortgeschritten', 'theme-course-pro'),
                'min_points' => 500,
                'icon'       => 'star',
                'color'      => '#3b82f6',
            ),
            array(
                'level'      => 4,
                'name'       => __('Experte', 'theme-course-pro'),
                'min_points' => 1500,
                'icon'       => 'trophy',
                'color'      => '#a855f7',
            ),
            array(
                'level'      => 5,
                'name'       => __('Meister', 'theme-course-pro'),
                'min_points' => 5000,
                'icon'       => 'award',
                'color'      => '#f59e0b',
            ),
            array(
                'level'      => 6,
                'name'       => __('Legende', 'theme-course-pro'),
                'min_points' => 15000,
                'icon'       => 'zap',
                'color'      => '#ef4444',
            ),
        ));
    }

    /**
     * Check for level up
     */
    private function check_level_up($user_id) {
        $current_level = get_user_meta($user_id, '_tcp_current_level', true) ?: 1;
        $new_level = $this->get_user_level($user_id);
        
        if ($new_level['level'] > $current_level) {
            update_user_meta($user_id, '_tcp_current_level', $new_level['level']);
            
            // Fire level up action
            do_action('tcp_user_level_up', $user_id, $new_level, $current_level);
            
            // Award badge for level up
            $this->maybe_award_level_badge($user_id, $new_level['level']);
        }
    }

    /**
     * Award badge to user
     */
    public function award_badge($user_id, $badge_id) {
        global $wpdb;
        
        // Check if already has badge
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}tcp_user_badges 
             WHERE user_id = %d AND badge_id = %d",
            $user_id, $badge_id
        ));
        
        if ($existing) {
            return false;
        }
        
        $result = $wpdb->insert(
            $wpdb->prefix . 'tcp_user_badges',
            array(
                'user_id'    => $user_id,
                'badge_id'   => $badge_id,
                'earned_at'  => current_time('mysql'),
            ),
            array('%d', '%d', '%s')
        );
        
        if ($result) {
            // Get badge details for notification
            $badge = $this->get_badge($badge_id);
            
            // Fire action
            do_action('tcp_badge_awarded', $user_id, $badge_id, $badge);
            
            // Award bonus points for badge
            if ($badge && $badge->points > 0) {
                $this->award_points($user_id, 'badge_earned', $badge_id, $badge->points);
            }
            
            return true;
        }
        
        return false;
    }

    /**
     * Get badge by ID
     */
    public function get_badge($badge_id) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tcp_badges WHERE id = %d",
            $badge_id
        ));
    }

    /**
     * Get badge by slug
     */
    public function get_badge_by_slug($slug) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tcp_badges WHERE slug = %s",
            $slug
        ));
    }

    /**
     * Get user's badges
     */
    public function get_user_badges($user_id) {
        global $wpdb;
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT b.*, ub.earned_at 
             FROM {$wpdb->prefix}tcp_user_badges ub
             INNER JOIN {$wpdb->prefix}tcp_badges b ON ub.badge_id = b.id
             WHERE ub.user_id = %d
             ORDER BY ub.earned_at DESC",
            $user_id
        ));
    }

    /**
     * Get all badges
     */
    public function get_all_badges() {
        global $wpdb;

        // Query ohne User-Input - sicher, aber für Konsistenz dokumentiert
        return $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}tcp_badges ORDER BY category, points ASC"
        );
    }

    /**
     * Check badges after points award
     */
    public function check_badges($user_id, $points, $action, $reference_id) {
        // Points-based badges
        $total_points = $this->get_user_points($user_id);
        
        $point_badges = array(
            'points_100'   => 100,
            'points_500'   => 500,
            'points_1000'  => 1000,
            'points_5000'  => 5000,
            'points_10000' => 10000,
        );
        
        foreach ($point_badges as $slug => $required) {
            if ($total_points >= $required) {
                $badge = $this->get_badge_by_slug($slug);
                if ($badge) {
                    $this->award_badge($user_id, $badge->id);
                }
            }
        }
        
        // Action-specific badges
        $this->check_action_badges($user_id, $action);
    }

    /**
     * Check action-specific badges
     */
    private function check_action_badges($user_id, $action) {
        global $wpdb;
        
        switch ($action) {
            case 'lesson_complete':
                $count = $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_points 
                     WHERE user_id = %d AND action = 'lesson_complete'",
                    $user_id
                ));
                
                $milestones = array(1 => 'first_lesson', 10 => 'lessons_10', 50 => 'lessons_50', 100 => 'lessons_100');
                
                foreach ($milestones as $required => $slug) {
                    if ($count >= $required) {
                        $badge = $this->get_badge_by_slug($slug);
                        if ($badge) {
                            $this->award_badge($user_id, $badge->id);
                        }
                    }
                }
                break;
                
            case 'quiz_perfect':
                $count = $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_points 
                     WHERE user_id = %d AND action = 'quiz_perfect'",
                    $user_id
                ));
                
                if ($count >= 1) {
                    $badge = $this->get_badge_by_slug('perfectionist');
                    if ($badge) {
                        $this->award_badge($user_id, $badge->id);
                    }
                }
                
                if ($count >= 10) {
                    $badge = $this->get_badge_by_slug('quiz_master');
                    if ($badge) {
                        $this->award_badge($user_id, $badge->id);
                    }
                }
                break;
                
            case 'daily_login':
                $this->check_streak_badges($user_id);
                break;
        }
    }

    /**
     * Check course completion badges
     */
    public function check_course_badges($user_id, $course_id) {
        global $wpdb;
        
        $completed_courses = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT course_id) FROM {$wpdb->prefix}tcp_progress 
             WHERE user_id = %d AND status = 'completed'",
            $user_id
        ));
        
        $milestones = array(
            1  => 'first_course',
            5  => 'courses_5',
            10 => 'courses_10',
            25 => 'courses_25',
        );
        
        foreach ($milestones as $required => $slug) {
            if ($completed_courses >= $required) {
                $badge = $this->get_badge_by_slug($slug);
                if ($badge) {
                    $this->award_badge($user_id, $badge->id);
                }
            }
        }
    }

    /**
     * Check streak badges
     */
    private function check_streak_badges($user_id) {
        $streak = $this->get_user_streak($user_id);
        
        $milestones = array(
            7  => 'streak_7',
            30 => 'streak_30',
            60 => 'streak_60',
            100 => 'streak_100',
        );
        
        foreach ($milestones as $required => $slug) {
            if ($streak >= $required) {
                $badge = $this->get_badge_by_slug($slug);
                if ($badge) {
                    $this->award_badge($user_id, $badge->id);
                }
            }
        }
    }

    /**
     * Get user's current streak
     */
    public function get_user_streak($user_id) {
        global $wpdb;
        
        // Get last 100 days of activity
        $activities = $wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT DATE(created_at) as activity_date
             FROM {$wpdb->prefix}tcp_points
             WHERE user_id = %d AND created_at > DATE_SUB(NOW(), INTERVAL 100 DAY)
             ORDER BY activity_date DESC",
            $user_id
        ));
        
        if (empty($activities)) {
            return 0;
        }
        
        $streak = 0;
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        
        // Check if user was active today or yesterday
        if (!in_array($today, $activities) && !in_array($yesterday, $activities)) {
            return 0;
        }
        
        // Count consecutive days
        $check_date = in_array($today, $activities) ? $today : $yesterday;
        
        while (in_array($check_date, $activities)) {
            $streak++;
            $check_date = date('Y-m-d', strtotime($check_date . ' -1 day'));
        }
        
        return $streak;
    }

    /**
     * Maybe award level badge
     */
    private function maybe_award_level_badge($user_id, $level) {
        $level_badges = array(
            2 => 'level_2',
            3 => 'level_3',
            4 => 'level_4',
            5 => 'level_5',
            6 => 'level_6',
        );
        
        if (isset($level_badges[$level])) {
            $badge = $this->get_badge_by_slug($level_badges[$level]);
            if ($badge) {
                $this->award_badge($user_id, $badge->id);
            }
        }
    }

    /**
     * On lesson complete
     */
    public function on_lesson_complete($user_id, $lesson_id, $course_id) {
        global $wpdb;
        
        // Check if first lesson ever
        $lesson_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_points 
             WHERE user_id = %d AND action = 'lesson_complete'",
            $user_id
        ));
        
        if ($lesson_count == 0) {
            $this->award_points($user_id, 'first_lesson', $lesson_id);
        }
        
        $this->award_points($user_id, 'lesson_complete', $lesson_id);
    }

    /**
     * On course complete
     */
    public function on_course_complete($user_id, $course_id) {
        $this->award_points($user_id, 'course_complete', $course_id);
    }

    /**
     * On quiz complete
     * 
     * @param int $attempt_id Attempt ID
     * @param int $user_id User ID
     * @param int $quiz_id Quiz ID
     * @param float $score Score percentage
     * @param bool $passed Whether passed
     */
    public function on_quiz_complete($attempt_id, $user_id, $quiz_id, $score, $passed) {
        if ( ! $this->is_enabled() ) {
            return;
        }
        
        // Prüfe ob für diesen Versuch bereits Punkte vergeben wurden
        global $wpdb;
        $already_awarded = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_points 
             WHERE user_id = %d AND action IN ('quiz_pass', 'quiz_perfect') AND reference_id = %d",
            $user_id, $attempt_id
        ));
        
        if ($already_awarded > 0) {
            return; // Verhindere doppelte Punkte
        }
        
        if ($passed) {
            $this->award_points($user_id, 'quiz_pass', $attempt_id);
            
            if ($score >= 100) {
                $this->award_points($user_id, 'quiz_perfect', $attempt_id);
            }
        }
    }

    /**
     * On enrollment
     */
    public function on_enrollment($enrollment_id, $user_id, $course_id) {
        $this->award_points($user_id, 'course_enrolled', $course_id);
    }

    /**
     * On review submit
     */
    public function on_review_submit($review_id, $course_id) {
        $review = TCP_Reviews::get_instance()->get_review($review_id);
        if ($review) {
            $this->award_points($review->user_id, 'review_written', $review_id);
        }
    }

    /**
     * On note create
     */
    public function on_note_create($note_id, $user_id) {
        // Limit to 5 notes per day for points
        global $wpdb;
        
        $today_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_points 
             WHERE user_id = %d AND action = 'note_created' 
             AND DATE(created_at) = CURDATE()",
            $user_id
        ));
        
        if ($today_count < 5) {
            $this->award_points($user_id, 'note_created', $note_id);
        }
    }

    /**
     * On certificate earned
     */
    public function on_certificate($certificate_id, $user_id, $course_id) {
        $this->award_points($user_id, 'certificate_earned', $certificate_id);
    }

    /**
     * On daily login
     */
    public function on_daily_login($user_login, $user) {
        $user_id = $user->ID;
        
        // Check if already got points today
        global $wpdb;
        
        $today_login = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}tcp_points 
             WHERE user_id = %d AND action = 'daily_login' 
             AND DATE(created_at) = CURDATE()",
            $user_id
        ));
        
        if (!$today_login) {
            $this->award_points($user_id, 'daily_login', 0);
            
            // Check for streak bonuses
            $streak = $this->get_user_streak($user_id);
            
            if ($streak == 7) {
                $this->award_points($user_id, 'streak_7_days', 0);
            } elseif ($streak == 30) {
                $this->award_points($user_id, 'streak_30_days', 0);
            }
        }
        
        // Update last active
        update_user_meta($user_id, '_tcp_last_active', current_time('mysql'));
    }

    /**
     * Get leaderboard
     */
    public function get_leaderboard($args = array()) {
        global $wpdb;
        
        $defaults = array(
            'limit'     => 10,
            'offset'    => 0,
            'timeframe' => 'all', // all, month, week
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $where = '';
        if ($args['timeframe'] === 'month') {
            $where = "AND p.created_at > DATE_SUB(NOW(), INTERVAL 1 MONTH)";
        } elseif ($args['timeframe'] === 'week') {
            $where = "AND p.created_at > DATE_SUB(NOW(), INTERVAL 1 WEEK)";
        }
        
        $query = $wpdb->prepare(
            "SELECT 
                u.ID as user_id,
                u.display_name,
                SUM(p.points) as total_points,
                COUNT(DISTINCT CASE WHEN p.action = 'course_complete' THEN p.reference_id END) as courses_completed
             FROM {$wpdb->users} u
             INNER JOIN {$wpdb->prefix}tcp_points p ON u.ID = p.user_id
             WHERE 1=1 {$where}
             GROUP BY u.ID
             ORDER BY total_points DESC
             LIMIT %d OFFSET %d",
            $args['limit'],
            $args['offset']
        );
        
        $results = $wpdb->get_results($query);
        
        // Add rank and level info
        $rank = $args['offset'] + 1;
        foreach ($results as &$user) {
            $user->rank = $rank++;
            $user->level = $this->get_user_level($user->user_id);
            $user->avatar = get_avatar_url($user->user_id, array('size' => 64));
            $user->badges_count = count($this->get_user_badges($user->user_id));
        }
        
        return $results;
    }

    /**
     * Get user's rank
     */
    public function get_user_rank($user_id) {
        global $wpdb;
        
        $user_points = $this->get_user_points($user_id);
        
        $rank = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT user_id) + 1
             FROM {$wpdb->prefix}tcp_points
             GROUP BY user_id
             HAVING SUM(points) > %d",
            $user_points
        ));
        
        return intval($rank) ?: 1;
    }

    /**
     * Get user stats
     */
    public function get_user_stats($user_id) {
        global $wpdb;
        
        $points = $this->get_user_points($user_id);
        $level = $this->get_user_level($user_id);
        $rank = $this->get_user_rank($user_id);
        $streak = $this->get_user_streak($user_id);
        $badges = $this->get_user_badges($user_id);
        
        // Progress to next level
        $levels = $this->get_levels();
        $next_level = null;
        foreach ($levels as $l) {
            if ($l['level'] > $level['level']) {
                $next_level = $l;
                break;
            }
        }
        
        $progress_to_next = 100;
        if ($next_level) {
            $points_needed = $next_level['min_points'] - $level['min_points'];
            $points_earned = $points - $level['min_points'];
            $progress_to_next = min(100, ($points_earned / $points_needed) * 100);
        }
        
        // Recent achievements
        $recent_points = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tcp_points 
             WHERE user_id = %d 
             ORDER BY created_at DESC 
             LIMIT 10",
            $user_id
        ));
        
        return array(
            'points'           => $points,
            'level'            => $level,
            'rank'             => $rank,
            'streak'           => $streak,
            'badges'           => $badges,
            'badges_count'     => count($badges),
            'next_level'       => $next_level,
            'progress_to_next' => round($progress_to_next),
            'recent_activity'  => $recent_points,
        );
    }

    /**
     * AJAX: Get leaderboard
     */
    public function ajax_get_leaderboard() {
        $timeframe = isset($_POST['timeframe']) ? sanitize_text_field($_POST['timeframe']) : 'all';
        $limit = isset($_POST['limit']) ? intval($_POST['limit']) : 10;
        $offset = isset($_POST['offset']) ? intval($_POST['offset']) : 0;
        
        $leaderboard = $this->get_leaderboard(array(
            'timeframe' => $timeframe,
            'limit'     => $limit,
            'offset'    => $offset,
        ));
        
        wp_send_json_success(array('leaderboard' => $leaderboard));
    }

    /**
     * AJAX: Get user stats
     */
    public function ajax_get_user_stats() {
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Nicht angemeldet.', 'theme-course-pro')));
        }
        
        $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : get_current_user_id();
        
        // Only allow viewing own stats or admin viewing others
        if ($user_id !== get_current_user_id() && !current_user_can('manage_options')) {
            $user_id = get_current_user_id();
        }
        
        $stats = $this->get_user_stats($user_id);
        
        wp_send_json_success(array('stats' => $stats));
    }

    /**
     * AJAX: Claim reward
     */
    public function ajax_claim_reward() {
        check_ajax_referer('tcp_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Nicht angemeldet.', 'theme-course-pro')));
        }
        
        // Rewards can be implemented here (e.g., redeem points for discounts)
        wp_send_json_success(array('message' => __('Belohnung eingelöst!', 'theme-course-pro')));
    }

    /**
     * Shortcode: Leaderboard
     */
    public function shortcode_leaderboard($atts) {
        $atts = shortcode_atts(array(
            'limit'     => 10,
            'timeframe' => 'all',
            'show_tabs' => true,
        ), $atts);
        
        $leaderboard = $this->get_leaderboard(array(
            'limit'     => $atts['limit'],
            'timeframe' => $atts['timeframe'],
        ));
        
        ob_start();
        ?>
        <div class="tcp-leaderboard" data-limit="<?php echo esc_attr($atts['limit']); ?>">
            <?php if ($atts['show_tabs']): ?>
            <div class="tcp-leaderboard-tabs">
                <button class="tcp-tab active" data-timeframe="all"><?php _e('Gesamt', 'theme-course-pro'); ?></button>
                <button class="tcp-tab" data-timeframe="month"><?php _e('Monat', 'theme-course-pro'); ?></button>
                <button class="tcp-tab" data-timeframe="week"><?php _e('Woche', 'theme-course-pro'); ?></button>
            </div>
            <?php endif; ?>
            
            <div class="tcp-leaderboard-list">
                <?php if (empty($leaderboard)): ?>
                    <p class="tcp-no-data"><?php _e('Noch keine Daten verfügbar.', 'theme-course-pro'); ?></p>
                <?php else: ?>
                    <?php foreach ($leaderboard as $entry): ?>
                    <div class="tcp-leaderboard-item <?php echo $entry->rank <= 3 ? 'tcp-top-' . $entry->rank : ''; ?>">
                        <span class="tcp-rank">
                            <?php if ($entry->rank === 1): ?><?php echo TCP_Icons::get( 'award', 20, 'color: #FFD700;' ); ?>
                            <?php elseif ($entry->rank === 2): ?><?php echo TCP_Icons::get( 'award', 20, 'color: #C0C0C0;' ); ?>
                            <?php elseif ($entry->rank === 3): ?><?php echo TCP_Icons::get( 'award', 20, 'color: #CD7F32;' ); ?>
                            <?php else: echo $entry->rank; endif; ?>
                        </span>
                        <img src="<?php echo esc_url($entry->avatar); ?>" alt="" class="tcp-avatar">
                        <div class="tcp-user-info">
                            <span class="tcp-username"><?php echo esc_html($entry->display_name); ?></span>
                            <span class="tcp-level"><?php echo $entry->level['icon']; ?> <?php echo esc_html($entry->level['name']); ?></span>
                        </div>
                        <div class="tcp-stats">
                            <span class="tcp-points"><?php echo number_format($entry->total_points); ?> <?php _e('Punkte', 'theme-course-pro'); ?></span>
                            <span class="tcp-badges"><?php echo $entry->badges_count; ?> <?php echo TCP_Icons::get( 'award', 18 ); ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <?php if (is_user_logged_in()): 
                $current_user_id = get_current_user_id();
                $user_rank = $this->get_user_rank($current_user_id);
                $user_points = $this->get_user_points($current_user_id);
            ?>
            <div class="tcp-your-position">
                <strong><?php _e('Deine Position:', 'theme-course-pro'); ?></strong>
                #<?php echo $user_rank; ?> mit <?php echo number_format($user_points); ?> <?php _e('Punkten', 'theme-course-pro'); ?>
            </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode: User points
     */
    public function shortcode_user_points($atts) {
        if (!is_user_logged_in()) {
            return '';
        }
        
        $atts = shortcode_atts(array(
            'show_icon' => true,
        ), $atts);
        
        $points = $this->get_user_points(get_current_user_id());
        
        ob_start();
        ?>
        <span class="tcp-user-points">
            <?php if ($atts['show_icon']): ?><?php echo TCP_Icons::get( 'star', 18 ); ?><?php endif; ?>
            <?php echo number_format($points); ?> <?php _e('Punkte', 'theme-course-pro'); ?>
        </span>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode: User badges
     */
    public function shortcode_user_badges($atts) {
        if (!is_user_logged_in()) {
            return '';
        }
        
        $atts = shortcode_atts(array(
            'limit' => 0,
        ), $atts);
        
        $badges = $this->get_user_badges(get_current_user_id());
        
        if ($atts['limit'] > 0) {
            $badges = array_slice($badges, 0, $atts['limit']);
        }
        
        ob_start();
        ?>
        <div class="tcp-user-badges">
            <?php if (empty($badges)): ?>
                <p class="tcp-no-badges"><?php _e('Noch keine Abzeichen verdient.', 'theme-course-pro'); ?></p>
            <?php else: ?>
                <?php foreach ($badges as $badge): ?>
                <div class="tcp-badge" title="<?php echo esc_attr($badge->description); ?>">
                    <span class="tcp-badge-icon"><?php echo $badge->icon ? TCP_Icons::get( $badge->icon, 24 ) : TCP_Icons::get( 'award', 24 ); ?></span>
                    <span class="tcp-badge-name"><?php echo esc_html($badge->name); ?></span>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode: User level
     */
    public function shortcode_user_level($atts) {
        if (!is_user_logged_in()) {
            return '';
        }
        
        $level = $this->get_user_level(get_current_user_id());
        
        ob_start();
        ?>
        <span class="tcp-user-level" style="color: <?php echo esc_attr($level['color']); ?>">
            <?php echo TCP_Icons::get( $level['icon'], 18 ); ?> <?php echo esc_html($level['name']); ?>
        </span>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode: Achievements
     */
    public function shortcode_achievements($atts) {
        if (!is_user_logged_in()) {
            return '<p>' . __('Bitte melden Sie sich an, um Ihre Erfolge zu sehen.', 'theme-course-pro') . '</p>';
        }
        
        $user_id = get_current_user_id();
        $stats = $this->get_user_stats($user_id);
        $all_badges = $this->get_all_badges();
        $earned_badge_ids = array_column($stats['badges'], 'id');
        
        ob_start();
        ?>
        <div class="tcp-achievements">
            <div class="tcp-achievements-header">
                <div class="tcp-level-display">
                    <span class="tcp-level-icon"><?php echo $stats['level']['icon']; ?></span>
                    <div class="tcp-level-info">
                        <span class="tcp-level-name"><?php echo esc_html($stats['level']['name']); ?></span>
                        <span class="tcp-level-number">Level <?php echo $stats['level']['level']; ?></span>
                    </div>
                </div>
                
                <div class="tcp-stats-grid">
                    <div class="tcp-stat">
                        <span class="tcp-stat-value"><?php echo number_format($stats['points']); ?></span>
                        <span class="tcp-stat-label"><?php _e('Punkte', 'theme-course-pro'); ?></span>
                    </div>
                    <div class="tcp-stat">
                        <span class="tcp-stat-value">#<?php echo $stats['rank']; ?></span>
                        <span class="tcp-stat-label"><?php _e('Rang', 'theme-course-pro'); ?></span>
                    </div>
                    <div class="tcp-stat">
                        <span class="tcp-stat-value"><?php echo $stats['streak']; ?></span>
                        <span class="tcp-stat-label"><?php _e('Tage Serie', 'theme-course-pro'); ?></span>
                    </div>
                    <div class="tcp-stat">
                        <span class="tcp-stat-value"><?php echo $stats['badges_count']; ?></span>
                        <span class="tcp-stat-label"><?php _e('Abzeichen', 'theme-course-pro'); ?></span>
                    </div>
                </div>
                
                <?php if ($stats['next_level']): ?>
                <div class="tcp-progress-to-next">
                    <span><?php printf(__('Noch %d Punkte bis %s', 'theme-course-pro'), 
                        $stats['next_level']['min_points'] - $stats['points'],
                        $stats['next_level']['name']
                    ); ?></span>
                    <div class="tcp-progress-bar">
                        <div class="tcp-progress-fill" style="width: <?php echo $stats['progress_to_next']; ?>%"></div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <h3><?php _e('Abzeichen', 'theme-course-pro'); ?></h3>
            <div class="tcp-badges-grid">
                <?php foreach ($all_badges as $badge): 
                    $earned = in_array($badge->id, $earned_badge_ids);
                ?>
                <div class="tcp-badge-item <?php echo $earned ? 'tcp-earned' : 'tcp-locked'; ?>">
                    <span class="tcp-badge-icon"><?php echo $badge->icon ? TCP_Icons::get( $badge->icon, 32 ) : TCP_Icons::get( 'award', 32 ); ?></span>
                    <span class="tcp-badge-name"><?php echo esc_html($badge->name); ?></span>
                    <span class="tcp-badge-desc"><?php echo esc_html($badge->description); ?></span>
                    <?php if (!$earned): ?>
                    <span class="tcp-badge-lock"><?php echo TCP_Icons::get( 'lock', 18 ); ?></span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            
            <h3><?php _e('Letzte Aktivitäten', 'theme-course-pro'); ?></h3>
            <div class="tcp-recent-activity">
                <?php foreach ($stats['recent_activity'] as $activity): ?>
                <div class="tcp-activity-item">
                    <span class="tcp-activity-points">+<?php echo $activity->points; ?></span>
                    <span class="tcp-activity-desc"><?php echo esc_html($activity->description); ?></span>
                    <span class="tcp-activity-date"><?php echo human_time_diff(strtotime($activity->created_at)); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Create default badges
     */
    public function create_default_badges() {
        global $wpdb;
        
        // Check if badges already exist - keine User-Eingabe, sicher
        $count = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_badges"
        );
        if ($count > 0) {
            return;
        }
        
        $badges = array(
            // Lesson badges
            array('slug' => 'first_lesson', 'name' => __('Erster Schritt', 'theme-course-pro'), 'description' => __('Erste Lektion abgeschlossen', 'theme-course-pro'), 'icon' => 'target', 'category' => 'lessons', 'points' => 10),
            array('slug' => 'lessons_10', 'name' => __('Fleissiger Lerner', 'theme-course-pro'), 'description' => __('10 Lektionen abgeschlossen', 'theme-course-pro'), 'icon' => 'book-open', 'category' => 'lessons', 'points' => 25),
            array('slug' => 'lessons_50', 'name' => __('Wissensdurstig', 'theme-course-pro'), 'description' => __('50 Lektionen abgeschlossen', 'theme-course-pro'), 'icon' => 'book', 'category' => 'lessons', 'points' => 50),
            array('slug' => 'lessons_100', 'name' => __('Bücherwurm', 'theme-course-pro'), 'description' => __('100 Lektionen abgeschlossen', 'theme-course-pro'), 'icon' => 'bookmark', 'category' => 'lessons', 'points' => 100),
            
            // Course badges
            array('slug' => 'first_course', 'name' => __('Absolvent', 'theme-course-pro'), 'description' => __('Ersten Kurs abgeschlossen', 'theme-course-pro'), 'icon' => 'award', 'category' => 'courses', 'points' => 50),
            array('slug' => 'courses_5', 'name' => __('Vielseitig', 'theme-course-pro'), 'description' => __('5 Kurse abgeschlossen', 'theme-course-pro'), 'icon' => 'star', 'category' => 'courses', 'points' => 100),
            array('slug' => 'courses_10', 'name' => __('Gelehrter', 'theme-course-pro'), 'description' => __('10 Kurse abgeschlossen', 'theme-course-pro'), 'icon' => 'award', 'category' => 'courses', 'points' => 200),
            array('slug' => 'courses_25', 'name' => __('Akademiker', 'theme-course-pro'), 'description' => __('25 Kurse abgeschlossen', 'theme-course-pro'), 'icon' => 'home', 'category' => 'courses', 'points' => 500),
            
            // Quiz badges
            array('slug' => 'perfectionist', 'name' => __('Perfektionist', 'theme-course-pro'), 'description' => __('Erstes Quiz mit 100%', 'theme-course-pro'), 'icon' => 'check-circle', 'category' => 'quizzes', 'points' => 25),
            array('slug' => 'quiz_master', 'name' => __('Quiz-Meister', 'theme-course-pro'), 'description' => __('10 Quizze mit 100%', 'theme-course-pro'), 'icon' => 'cpu', 'category' => 'quizzes', 'points' => 100),
            
            // Streak badges
            array('slug' => 'streak_7', 'name' => __('Beständig', 'theme-course-pro'), 'description' => __('7-Tage Lernserie', 'theme-course-pro'), 'icon' => 'zap', 'category' => 'streaks', 'points' => 50),
            array('slug' => 'streak_30', 'name' => __('Durchhaltevermögen', 'theme-course-pro'), 'description' => __('30-Tage Lernserie', 'theme-course-pro'), 'icon' => 'activity', 'category' => 'streaks', 'points' => 200),
            array('slug' => 'streak_60', 'name' => __('Unaufhaltsam', 'theme-course-pro'), 'description' => __('60-Tage Lernserie', 'theme-course-pro'), 'icon' => 'trending-up', 'category' => 'streaks', 'points' => 400),
            array('slug' => 'streak_100', 'name' => __('Legendär', 'theme-course-pro'), 'description' => __('100-Tage Lernserie', 'theme-course-pro'), 'icon' => 'trophy', 'category' => 'streaks', 'points' => 1000),
            
            // Points badges
            array('slug' => 'points_100', 'name' => __('Punktesammler', 'theme-course-pro'), 'description' => __('100 Punkte erreicht', 'theme-course-pro'), 'icon' => 'star', 'category' => 'points', 'points' => 10),
            array('slug' => 'points_500', 'name' => __('Aufsteiger', 'theme-course-pro'), 'description' => __('500 Punkte erreicht', 'theme-course-pro'), 'icon' => 'star', 'category' => 'points', 'points' => 25),
            array('slug' => 'points_1000', 'name' => __('Tausender', 'theme-course-pro'), 'description' => __('1.000 Punkte erreicht', 'theme-course-pro'), 'icon' => 'star', 'category' => 'points', 'points' => 50),
            array('slug' => 'points_5000', 'name' => __('Highscorer', 'theme-course-pro'), 'description' => __('5.000 Punkte erreicht', 'theme-course-pro'), 'icon' => 'target', 'category' => 'points', 'points' => 100),
            array('slug' => 'points_10000', 'name' => __('Punktekönig', 'theme-course-pro'), 'description' => __('10.000 Punkte erreicht', 'theme-course-pro'), 'icon' => 'award', 'category' => 'points', 'points' => 250),
            
            // Level badges
            array('slug' => 'level_2', 'name' => __('Lernender', 'theme-course-pro'), 'description' => __('Level 2 erreicht', 'theme-course-pro'), 'icon' => 'book', 'category' => 'levels', 'points' => 25),
            array('slug' => 'level_3', 'name' => __('Fortgeschritten', 'theme-course-pro'), 'description' => __('Level 3 erreicht', 'theme-course-pro'), 'icon' => 'star', 'category' => 'levels', 'points' => 50),
            array('slug' => 'level_4', 'name' => __('Experte', 'theme-course-pro'), 'description' => __('Level 4 erreicht', 'theme-course-pro'), 'icon' => 'trophy', 'category' => 'levels', 'points' => 100),
            array('slug' => 'level_5', 'name' => __('Meister', 'theme-course-pro'), 'description' => __('Level 5 erreicht', 'theme-course-pro'), 'icon' => 'award', 'category' => 'levels', 'points' => 200),
            array('slug' => 'level_6', 'name' => __('Legende', 'theme-course-pro'), 'description' => __('Level 6 erreicht', 'theme-course-pro'), 'icon' => 'zap', 'category' => 'levels', 'points' => 500),
        );
        
        foreach ($badges as $badge) {
            $wpdb->insert(
                $wpdb->prefix . 'tcp_badges',
                array(
                    'slug'        => $badge['slug'],
                    'name'        => $badge['name'],
                    'description' => $badge['description'],
                    'icon'        => $badge['icon'],
                    'category'    => $badge['category'],
                    'points'      => $badge['points'],
                    'created_at'  => current_time('mysql'),
                ),
                array('%s', '%s', '%s', '%s', '%s', '%d', '%s')
            );
        }
    }
    
    /**
     * Check for encoding issues and show admin notice
     */
    public function check_badge_encoding_notice() {
        // Only show on gamification page
        $screen = get_current_screen();
        if (!$screen || strpos($screen->id, 'tcp-gamification') === false) {
            return;
        }
        
        // Check if already dismissed
        if (get_transient('tcp_badge_encoding_fixed')) {
            return;
        }
        
        // Check for encoding issues in badge names
        global $wpdb;
        $badges = $wpdb->get_results(
            "SELECT name FROM {$wpdb->prefix}tcp_badges WHERE name LIKE '%³%' OR name LIKE '%¼%' OR name LIKE '%¶%' OR name LIKE '%Ã%'"
        );
        
        if (empty($badges)) {
            return;
        }
        
        ?>
        <div class="notice notice-warning is-dismissible" id="tcp-encoding-notice">
            <p>
                <strong><?php esc_html_e('Theme Course Pro: Zeichenkodierung-Problem erkannt', 'theme-course-pro'); ?></strong><br>
                <?php esc_html_e('Einige Badge-Namen enthalten fehlerhafte Zeichen (z.B. "B³cherwurm" statt "Bücherwurm"). Dies kann durch eine falsche Datenbankverbindung bei der Installation entstanden sein.', 'theme-course-pro'); ?>
            </p>
            <p>
                <button type="button" class="button button-primary" id="tcp-repair-encoding">
                    <?php esc_html_e('Jetzt reparieren', 'theme-course-pro'); ?>
                </button>
                <span class="spinner" style="float: none; margin-left: 10px;"></span>
            </p>
        </div>
        <script>
        jQuery(document).ready(function($) {
            $('#tcp-repair-encoding').on('click', function() {
                var $btn = $(this);
                var $spinner = $btn.siblings('.spinner');
                
                $btn.prop('disabled', true);
                $spinner.addClass('is-active');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'tcp_repair_badge_encoding',
                        nonce: '<?php echo wp_create_nonce('tcp_repair_encoding'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#tcp-encoding-notice').removeClass('notice-warning').addClass('notice-success');
                            $('#tcp-encoding-notice p:first').html('<strong>' + response.data.message + '</strong>');
                            $('#tcp-encoding-notice p:last').remove();
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        } else {
                            alert(response.data.message || 'Fehler bei der Reparatur');
                            $btn.prop('disabled', false);
                            $spinner.removeClass('is-active');
                        }
                    },
                    error: function() {
                        alert('Verbindungsfehler');
                        $btn.prop('disabled', false);
                        $spinner.removeClass('is-active');
                    }
                });
            });
        });
        </script>
        <?php
    }
    
    /**
     * AJAX handler to repair badge encoding
     */
    public function ajax_repair_badge_encoding() {
        check_ajax_referer('tcp_repair_encoding', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Keine Berechtigung', 'theme-course-pro')));
        }
        
        global $wpdb;
        
        // Universal UTF-8 encoding fix for ALL badges
        // This fixes double-encoded UTF-8 (Latin1 -> UTF-8 corruption)
        $encoding_map = array(
            // German Umlauts (UTF-8 bytes interpreted as Latin1)
            'Ã¼' => 'ü',  // ü
            'Ã¶' => 'ö',  // ö
            'Ã¤' => 'ä',  // ä
            'Ãœ' => 'Ü',  // Ü
            'Ã–' => 'Ö',  // Ö
            'Ã„' => 'Ä',  // Ä
            'ÃŸ' => 'ß',  // ß
            '³'  => 'ü',  // Common corruption for ü
            '¼'  => 'ü',  // Another corruption pattern
            '¶'  => 'ö',  // Common corruption for ö
            '¤'  => 'ä',  // Common corruption for ä
            'Â'  => '',   // Artifact byte
            // Additional ß (Eszett) corruptions
            '▀'  => 'ß',  // Block character corruption for ß
            'ß'  => 'ß',  // Already correct (keep)
            chr(223) => 'ß', // Latin1 ß byte
            chr(195).chr(159) => 'ß', // UTF-8 ß interpreted as Latin1
            'Ã'  => 'ß',  // Partial corruption
            // Additional Umlaut corruptions (CP1252/Latin1)
            chr(252) => 'ü', // Latin1 ü
            chr(246) => 'ö', // Latin1 ö  
            chr(228) => 'ä', // Latin1 ä
            chr(220) => 'Ü', // Latin1 Ü
            chr(214) => 'Ö', // Latin1 Ö
            chr(196) => 'Ä', // Latin1 Ä
        );
        
        $updated = 0;
        
        // Get all badges
        $badges = $wpdb->get_results("SELECT id, name, description FROM {$wpdb->prefix}tcp_badges");
        
        foreach ($badges as $badge) {
            $new_name = $badge->name;
            $new_desc = $badge->description;
            $changed = false;
            
            // Apply all encoding fixes
            foreach ($encoding_map as $corrupt => $correct) {
                if (strpos($new_name, $corrupt) !== false) {
                    $new_name = str_replace($corrupt, $correct, $new_name);
                    $changed = true;
                }
                if (strpos($new_desc, $corrupt) !== false) {
                    $new_desc = str_replace($corrupt, $correct, $new_desc);
                    $changed = true;
                }
            }
            
            // Update if changed
            if ($changed) {
                $result = $wpdb->update(
                    $wpdb->prefix . 'tcp_badges',
                    array(
                        'name'        => $new_name,
                        'description' => $new_desc,
                    ),
                    array('id' => $badge->id),
                    array('%s', '%s'),
                    array('%d')
                );
                
                if ($result !== false) {
                    $updated++;
                }
            }
        }
        
        // Mark as fixed for 30 days
        set_transient('tcp_badge_encoding_fixed', true, 30 * DAY_IN_SECONDS);
        
        wp_send_json_success(array(
            'message' => sprintf(
                __('%d Badges wurden repariert. Die Seite wird neu geladen...', 'theme-course-pro'),
                $updated
            )
        ));
    }
}

// Global function
function tcp_gamification() {
    return TCP_Gamification::instance();
}
