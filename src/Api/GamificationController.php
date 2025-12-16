<?php
/**
 * Gamification REST API Controller
 *
 * Provides REST endpoints for gamification features.
 *
 * @package    ThemeCoursePro
 * @subpackage ThemeCoursePro/Api
 * @since      1.1.0
 */

namespace ThemeCoursePro\Api;

use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Gamification REST Controller class.
 *
 * @since 1.1.0
 */
class GamificationController extends RestController {

    /**
     * Route base.
     *
     * @var string
     */
    protected $rest_base = 'gamification';

    /**
     * Register routes.
     *
     * @since 1.1.0
     */
    public function register_routes() {
        // GET /gamification/points - Get user's points
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/points',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_user_points' ),
                    'permission_callback' => array( $this, 'check_authenticated' ),
                ),
            )
        );

        // GET /gamification/points/history - Get points history
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/points/history',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_points_history' ),
                    'permission_callback' => array( $this, 'check_authenticated' ),
                    'args'                => array(
                        'per_page' => array(
                            'description' => __( 'Items per page', 'theme-course-pro' ),
                            'type'        => 'integer',
                            'default'     => 20,
                            'maximum'     => 100,
                        ),
                        'page'     => array(
                            'description' => __( 'Page number', 'theme-course-pro' ),
                            'type'        => 'integer',
                            'default'     => 1,
                        ),
                    ),
                ),
            )
        );

        // GET /gamification/badges - Get all badges
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/badges',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_badges' ),
                    'permission_callback' => '__return_true',
                ),
            )
        );

        // GET /gamification/badges/user - Get user's badges
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/badges/user',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_user_badges' ),
                    'permission_callback' => array( $this, 'check_authenticated' ),
                ),
            )
        );

        // GET /gamification/leaderboard - Get leaderboard
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/leaderboard',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_leaderboard' ),
                    'permission_callback' => '__return_true',
                    'args'                => array(
                        'period'   => array(
                            'description' => __( 'Time period', 'theme-course-pro' ),
                            'type'        => 'string',
                            'enum'        => array( 'all', 'week', 'month', 'year' ),
                            'default'     => 'all',
                        ),
                        'limit'    => array(
                            'description' => __( 'Number of entries', 'theme-course-pro' ),
                            'type'        => 'integer',
                            'default'     => 10,
                            'maximum'     => 100,
                        ),
                    ),
                ),
            )
        );

        // GET /gamification/rank - Get user's rank
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/rank',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_user_rank' ),
                    'permission_callback' => array( $this, 'check_authenticated' ),
                ),
            )
        );

        // GET /gamification/level - Get user's level
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/level',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_user_level' ),
                    'permission_callback' => array( $this, 'check_authenticated' ),
                ),
            )
        );

        // GET /gamification/streak - Get user's streak
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/streak',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_user_streak' ),
                    'permission_callback' => array( $this, 'check_authenticated' ),
                ),
            )
        );

        // GET /gamification/stats - Get user's complete stats
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/stats',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_user_stats' ),
                    'permission_callback' => array( $this, 'check_authenticated' ),
                ),
            )
        );

        // GET /gamification/achievements - Get user's achievements
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/achievements',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_achievements' ),
                    'permission_callback' => array( $this, 'check_authenticated' ),
                ),
            )
        );
    }

    /**
     * Get user's total points.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function get_user_points( WP_REST_Request $request ) {
        global $wpdb;
        
        $user_id = get_current_user_id();

        $total = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COALESCE(SUM(points), 0) FROM {$wpdb->prefix}tcp_points WHERE user_id = %d",
            $user_id
        ) );

        // Get points breakdown by action type
        $breakdown = $wpdb->get_results( $wpdb->prepare(
            "SELECT action_type, SUM(points) as total, COUNT(*) as count
             FROM {$wpdb->prefix}tcp_points 
             WHERE user_id = %d
             GROUP BY action_type
             ORDER BY total DESC",
            $user_id
        ) );

        $response = array(
            'total_points' => $total,
            'breakdown'    => array(),
        );

        foreach ( $breakdown as $item ) {
            $response['breakdown'][] = array(
                'action' => $item->action_type,
                'points' => (int) $item->total,
                'count'  => (int) $item->count,
                'label'  => $this->get_action_label( $item->action_type ),
            );
        }

        $this->log_request( 'GET', $this->rest_base . '/points' );

        return rest_ensure_response( $response );
    }

    /**
     * Get points history.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function get_points_history( WP_REST_Request $request ) {
        global $wpdb;
        
        $user_id  = get_current_user_id();
        $per_page = min( absint( $request->get_param( 'per_page' ) ) ?: 20, 100 );
        $page     = max( absint( $request->get_param( 'page' ) ) ?: 1, 1 );
        $offset   = ( $page - 1 ) * $per_page;

        // Get total count
        $total = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_points WHERE user_id = %d",
            $user_id
        ) );

        // Get history entries
        $entries = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tcp_points 
             WHERE user_id = %d
             ORDER BY earned_at DESC
             LIMIT %d OFFSET %d",
            $user_id,
            $per_page,
            $offset
        ) );

        $history = array();
        foreach ( $entries as $entry ) {
            $history[] = array(
                'id'          => (int) $entry->id,
                'points'      => (int) $entry->points,
                'action'      => $entry->action_type,
                'action_label'=> $this->get_action_label( $entry->action_type ),
                'description' => $entry->description ?? '',
                'reference_id'=> (int) $entry->reference_id,
                'earned_at'   => $entry->earned_at,
            );
        }

        $response = rest_ensure_response( $history );
        $response = $this->add_pagination_headers( $response, $total, $per_page );

        $this->log_request( 'GET', $this->rest_base . '/points/history' );

        return $response;
    }

    /**
     * Get all badges.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function get_badges( WP_REST_Request $request ) {
        global $wpdb;

        // Query ohne User-Input - sicher
        $badges = $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}tcp_badges ORDER BY category, points ASC"
        );

        $response = array();
        $categories = array();

        foreach ( $badges as $badge ) {
            $badge_data = array(
                'id'          => (int) $badge->id,
                'slug'        => $badge->slug,
                'name'        => $badge->name,
                'description' => $badge->description,
                'icon'        => $badge->icon,
                'image_url'   => $badge->image_url,
                'category'    => $badge->category,
                'points'      => (int) $badge->points,
            );

            $response[] = $badge_data;

            if ( ! in_array( $badge->category, $categories, true ) ) {
                $categories[] = $badge->category;
            }
        }

        $this->log_request( 'GET', $this->rest_base . '/badges' );

        return rest_ensure_response( array(
            'badges'     => $response,
            'categories' => $categories,
            'total'      => count( $response ),
        ) );
    }

    /**
     * Get user's earned badges.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function get_user_badges( WP_REST_Request $request ) {
        global $wpdb;
        
        $user_id = get_current_user_id();

        $earned = $wpdb->get_results( $wpdb->prepare(
            "SELECT b.*, ub.earned_at
             FROM {$wpdb->prefix}tcp_badges b
             INNER JOIN {$wpdb->prefix}tcp_user_badges ub ON b.id = ub.badge_id
             WHERE ub.user_id = %d
             ORDER BY ub.earned_at DESC",
            $user_id
        ) );

        $all_badges = $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}tcp_badges ORDER BY category, points ASC"
        );

        $earned_ids = wp_list_pluck( $earned, 'id' );

        $response = array(
            'earned'   => array(),
            'locked'   => array(),
            'progress' => array(),
        );

        foreach ( $earned as $badge ) {
            $response['earned'][] = array(
                'id'          => (int) $badge->id,
                'slug'        => $badge->slug,
                'name'        => $badge->name,
                'description' => $badge->description,
                'icon'        => $badge->icon,
                'image_url'   => $badge->image_url,
                'category'    => $badge->category,
                'points'      => (int) $badge->points,
                'earned_at'   => $badge->earned_at,
            );
        }

        foreach ( $all_badges as $badge ) {
            if ( ! in_array( (int) $badge->id, array_map( 'intval', $earned_ids ), true ) ) {
                $badge_data = array(
                    'id'          => (int) $badge->id,
                    'slug'        => $badge->slug,
                    'name'        => $badge->name,
                    'description' => $badge->description,
                    'icon'        => $badge->icon,
                    'category'    => $badge->category,
                    'points'      => (int) $badge->points,
                );

                // Get progress for this badge
                $progress = $this->get_badge_progress( $user_id, $badge );
                if ( $progress !== null ) {
                    $badge_data['progress'] = $progress;
                }

                $response['locked'][] = $badge_data;
            }
        }

        $response['total_earned'] = count( $response['earned'] );
        $response['total_badges'] = count( $all_badges );

        $this->log_request( 'GET', $this->rest_base . '/badges/user' );

        return rest_ensure_response( $response );
    }

    /**
     * Get leaderboard.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function get_leaderboard( WP_REST_Request $request ) {
        global $wpdb;
        
        $period = $request->get_param( 'period' ) ?: 'all';
        $limit  = min( absint( $request->get_param( 'limit' ) ) ?: 10, 100 );

        $where = '';
        switch ( $period ) {
            case 'week':
                $where = "AND earned_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                break;
            case 'month':
                $where = "AND earned_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
                break;
            case 'year':
                $where = "AND earned_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
                break;
        }

        $leaders = $wpdb->get_results( $wpdb->prepare(
            "SELECT 
                user_id,
                SUM(points) as total_points,
                COUNT(*) as actions_count
             FROM {$wpdb->prefix}tcp_points
             WHERE 1=1 {$where}
             GROUP BY user_id
             ORDER BY total_points DESC
             LIMIT %d",
            $limit
        ) );

        $response = array();
        $rank = 1;

        foreach ( $leaders as $leader ) {
            $user = get_user_by( 'ID', $leader->user_id );
            if ( ! $user ) {
                continue;
            }

            $response[] = array(
                'rank'          => $rank,
                'user_id'       => (int) $leader->user_id,
                'display_name'  => $user->display_name,
                'avatar_url'    => get_avatar_url( $leader->user_id, array( 'size' => 96 ) ),
                'total_points'  => (int) $leader->total_points,
                'actions_count' => (int) $leader->actions_count,
                'level'         => $this->calculate_level( (int) $leader->total_points ),
            );

            $rank++;
        }

        // Add current user's position if authenticated
        $current_user_data = null;
        if ( is_user_logged_in() ) {
            $current_user_id = get_current_user_id();
            $user_in_list = wp_list_filter( $response, array( 'user_id' => $current_user_id ) );
            
            if ( empty( $user_in_list ) ) {
                $current_user_data = $this->get_user_leaderboard_position( $current_user_id, $where );
            }
        }

        $this->log_request( 'GET', $this->rest_base . '/leaderboard' );

        return rest_ensure_response( array(
            'leaderboard'  => $response,
            'period'       => $period,
            'current_user' => $current_user_data,
        ) );
    }

    /**
     * Get user's rank.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function get_user_rank( WP_REST_Request $request ) {
        global $wpdb;
        
        $user_id = get_current_user_id();

        $user_points = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COALESCE(SUM(points), 0) FROM {$wpdb->prefix}tcp_points WHERE user_id = %d",
            $user_id
        ) );

        $rank = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(DISTINCT user_id) + 1
             FROM {$wpdb->prefix}tcp_points
             GROUP BY user_id
             HAVING SUM(points) > %d",
            $user_points
        ) );

        $total_users = (int) $wpdb->get_var(
            "SELECT COUNT(DISTINCT user_id) FROM {$wpdb->prefix}tcp_points"
        );

        $response = array(
            'rank'         => max( 1, $rank ),
            'total_users'  => $total_users,
            'total_points' => $user_points,
            'percentile'   => $total_users > 0 
                ? round( ( ( $total_users - $rank + 1 ) / $total_users ) * 100, 1 )
                : 0,
        );

        $this->log_request( 'GET', $this->rest_base . '/rank' );

        return rest_ensure_response( $response );
    }

    /**
     * Get user's level.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function get_user_level( WP_REST_Request $request ) {
        global $wpdb;
        
        $user_id = get_current_user_id();

        $total_points = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COALESCE(SUM(points), 0) FROM {$wpdb->prefix}tcp_points WHERE user_id = %d",
            $user_id
        ) );

        $level_data = $this->calculate_level_details( $total_points );

        $response = array(
            'level'             => $level_data['level'],
            'level_name'        => $level_data['name'],
            'total_points'      => $total_points,
            'points_in_level'   => $level_data['points_in_level'],
            'points_for_next'   => $level_data['points_for_next'],
            'progress_percent'  => $level_data['progress'],
            'next_level'        => $level_data['next_level'],
            'next_level_name'   => $level_data['next_level_name'],
        );

        $this->log_request( 'GET', $this->rest_base . '/level' );

        return rest_ensure_response( $response );
    }

    /**
     * Get user's streak.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function get_user_streak( WP_REST_Request $request ) {
        global $wpdb;
        
        $user_id = get_current_user_id();

        $streak = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tcp_streaks WHERE user_id = %d",
            $user_id
        ) );

        if ( ! $streak ) {
            $response = array(
                'current_streak'  => 0,
                'longest_streak'  => 0,
                'last_activity'   => null,
                'streak_active'   => false,
            );
        } else {
            // Check if streak is still active (activity within last 24h)
            $is_active = $streak->last_activity_date >= gmdate( 'Y-m-d', strtotime( '-1 day' ) );

            $response = array(
                'current_streak'  => (int) $streak->current_streak,
                'longest_streak'  => (int) $streak->longest_streak,
                'last_activity'   => $streak->last_activity_date,
                'streak_active'   => $is_active,
                'days_until_lost' => $is_active 
                    ? max( 0, 1 - ( strtotime( 'today' ) - strtotime( $streak->last_activity_date ) ) / 86400 )
                    : 0,
            );
        }

        $this->log_request( 'GET', $this->rest_base . '/streak' );

        return rest_ensure_response( $response );
    }

    /**
     * Get user's complete stats.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function get_user_stats( WP_REST_Request $request ) {
        global $wpdb;
        
        $user_id = get_current_user_id();

        // Get points
        $total_points = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COALESCE(SUM(points), 0) FROM {$wpdb->prefix}tcp_points WHERE user_id = %d",
            $user_id
        ) );

        // Get badges
        $badges_earned = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_user_badges WHERE user_id = %d",
            $user_id
        ) );
        $badges_total = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_badges"
        );

        // Get courses
        $courses_enrolled = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_enrollments WHERE user_id = %d",
            $user_id
        ) );
        $courses_completed = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_progress 
             WHERE user_id = %d AND status = 'completed'",
            $user_id
        ) );

        // Get quizzes
        $quizzes_passed = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_quiz_attempts 
             WHERE user_id = %d AND status = 'passed'",
            $user_id
        ) );

        // Get certificates
        $certificates = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_certificates WHERE user_id = %d",
            $user_id
        ) );

        // Get streak
        $streak = $wpdb->get_row( $wpdb->prepare(
            "SELECT current_streak, longest_streak FROM {$wpdb->prefix}tcp_streaks WHERE user_id = %d",
            $user_id
        ) );

        // Get rank
        $rank = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(DISTINCT user_id) + 1
             FROM {$wpdb->prefix}tcp_points
             GROUP BY user_id
             HAVING SUM(points) > %d",
            $total_points
        ) ) ?: 1;

        $level_data = $this->calculate_level_details( $total_points );

        $response = array(
            'points'            => array(
                'total'   => $total_points,
                'level'   => $level_data['level'],
                'name'    => $level_data['name'],
                'progress'=> $level_data['progress'],
            ),
            'rank'              => array(
                'position'   => max( 1, $rank ),
                'percentile' => 0, // Calculate if needed
            ),
            'badges'            => array(
                'earned' => $badges_earned,
                'total'  => $badges_total,
            ),
            'courses'           => array(
                'enrolled'  => $courses_enrolled,
                'completed' => $courses_completed,
            ),
            'quizzes'           => array(
                'passed' => $quizzes_passed,
            ),
            'certificates'      => $certificates,
            'streak'            => array(
                'current' => (int) ( $streak->current_streak ?? 0 ),
                'longest' => (int) ( $streak->longest_streak ?? 0 ),
            ),
        );

        $this->log_request( 'GET', $this->rest_base . '/stats' );

        return rest_ensure_response( $response );
    }

    /**
     * Get user achievements (recent milestones).
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function get_achievements( WP_REST_Request $request ) {
        global $wpdb;
        
        $user_id = get_current_user_id();

        $achievements = array();

        // Recent badges
        $recent_badges = $wpdb->get_results( $wpdb->prepare(
            "SELECT b.*, ub.earned_at
             FROM {$wpdb->prefix}tcp_badges b
             INNER JOIN {$wpdb->prefix}tcp_user_badges ub ON b.id = ub.badge_id
             WHERE ub.user_id = %d
             ORDER BY ub.earned_at DESC
             LIMIT %d",
            $user_id,
            5
        ) );

        foreach ( $recent_badges as $badge ) {
            $achievements[] = array(
                'type'        => 'badge',
                'title'       => $badge->name,
                'description' => $badge->description,
                'icon'        => $badge->icon,
                'points'      => (int) $badge->points,
                'achieved_at' => $badge->earned_at,
            );
        }

        // Recent course completions
        $recent_completions = $wpdb->get_results( $wpdb->prepare(
            "SELECT p.course_id, p.completed_at, po.post_title
             FROM {$wpdb->prefix}tcp_progress p
             INNER JOIN {$wpdb->posts} po ON p.course_id = po.ID
             WHERE p.user_id = %d AND p.status = 'completed'
             ORDER BY p.completed_at DESC
             LIMIT %d",
            $user_id,
            5
        ) );

        foreach ( $recent_completions as $completion ) {
            $achievements[] = array(
                'type'        => 'course_completion',
                'title'       => sprintf( __( 'Completed: %s', 'theme-course-pro' ), $completion->post_title ),
                'description' => __( 'Course completed', 'theme-course-pro' ),
                'icon'        => 'check-circle',
                'achieved_at' => $completion->completed_at,
            );
        }

        // Sort by date
        usort( $achievements, function( $a, $b ) {
            return strtotime( $b['achieved_at'] ) - strtotime( $a['achieved_at'] );
        } );

        $this->log_request( 'GET', $this->rest_base . '/achievements' );

        return rest_ensure_response( array_slice( $achievements, 0, 10 ) );
    }

    /**
     * Get action type label.
     *
     * @since 1.1.0
     *
     * @param string $action_type Action type slug.
     * @return string
     */
    protected function get_action_label( $action_type ) {
        $labels = array(
            'lesson_complete'    => __( 'Lektion abgeschlossen', 'theme-course-pro' ),
            'course_complete'    => __( 'Kurs abgeschlossen', 'theme-course-pro' ),
            'quiz_pass'          => __( 'Quiz bestanden', 'theme-course-pro' ),
            'quiz_perfect'       => __( 'Quiz mit 100%', 'theme-course-pro' ),
            'daily_login'        => __( 'Täglicher Login', 'theme-course-pro' ),
            'first_lesson'       => __( 'Erste Lektion', 'theme-course-pro' ),
            'review_written'     => __( 'Bewertung geschrieben', 'theme-course-pro' ),
            'note_created'       => __( 'Notiz erstellt', 'theme-course-pro' ),
            'certificate_earned' => __( 'Zertifikat erhalten', 'theme-course-pro' ),
            'course_enrolled'    => __( 'Kurs-Einschreibung', 'theme-course-pro' ),
            'badge_earned'       => __( 'Badge erhalten', 'theme-course-pro' ),
        );

        return $labels[ $action_type ] ?? $action_type;
    }

    /**
     * Calculate level from points.
     *
     * @since 1.1.0
     *
     * @param int $points Total points.
     * @return int
     */
    protected function calculate_level( $points ) {
        $levels = $this->get_level_thresholds();
        $level  = 1;

        foreach ( $levels as $lvl => $threshold ) {
            if ( $points >= $threshold ) {
                $level = $lvl;
            }
        }

        return $level;
    }

    /**
     * Calculate detailed level information.
     *
     * @since 1.1.0
     *
     * @param int $points Total points.
     * @return array
     */
    protected function calculate_level_details( $points ) {
        $levels     = $this->get_level_thresholds();
        $level_names = $this->get_level_names();
        $level      = 1;
        $prev_threshold = 0;

        foreach ( $levels as $lvl => $threshold ) {
            if ( $points >= $threshold ) {
                $level = $lvl;
                $prev_threshold = $threshold;
            } else {
                break;
            }
        }

        $next_level     = $level + 1;
        $next_threshold = $levels[ $next_level ] ?? $prev_threshold;
        $points_in_level = $points - $prev_threshold;
        $points_for_next = $next_threshold - $prev_threshold;
        $progress        = $points_for_next > 0 
            ? min( 100, round( ( $points_in_level / $points_for_next ) * 100 ) )
            : 100;

        return array(
            'level'           => $level,
            'name'            => $level_names[ $level ] ?? sprintf( __( 'Level %d', 'theme-course-pro' ), $level ),
            'points_in_level' => $points_in_level,
            'points_for_next' => $points_for_next,
            'progress'        => $progress,
            'next_level'      => $next_level,
            'next_level_name' => $level_names[ $next_level ] ?? sprintf( __( 'Level %d', 'theme-course-pro' ), $next_level ),
        );
    }

    /**
     * Get level thresholds.
     *
     * @since 1.1.0
     *
     * @return array
     */
    protected function get_level_thresholds() {
        return apply_filters( 'tcp_gamification_level_thresholds', array(
            1 => 0,
            2 => 100,
            3 => 300,
            4 => 600,
            5 => 1000,
            6 => 1500,
            7 => 2500,
            8 => 4000,
            9 => 6000,
            10 => 10000,
        ) );
    }

    /**
     * Get level names.
     *
     * @since 1.1.0
     *
     * @return array
     */
    protected function get_level_names() {
        return apply_filters( 'tcp_gamification_level_names', array(
            1  => __( 'Anfänger', 'theme-course-pro' ),
            2  => __( 'Lernender', 'theme-course-pro' ),
            3  => __( 'Fortgeschritten', 'theme-course-pro' ),
            4  => __( 'Experte', 'theme-course-pro' ),
            5  => __( 'Meister', 'theme-course-pro' ),
            6  => __( 'Gelehrter', 'theme-course-pro' ),
            7  => __( 'Guru', 'theme-course-pro' ),
            8  => __( 'Virtuose', 'theme-course-pro' ),
            9  => __( 'Legende', 'theme-course-pro' ),
            10 => __( 'Grandmaster', 'theme-course-pro' ),
        ) );
    }

    /**
     * Get badge progress for a specific badge.
     *
     * @since 1.1.0
     *
     * @param int    $user_id User ID.
     * @param object $badge   Badge object.
     * @return array|null
     */
    protected function get_badge_progress( $user_id, $badge ) {
        global $wpdb;

        // Parse badge slug for progress tracking
        $slug = $badge->slug;

        // Lesson badges
        if ( strpos( $slug, 'lessons_' ) === 0 ) {
            $target = (int) str_replace( 'lessons_', '', $slug );
            $current = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_points 
                 WHERE user_id = %d AND action_type = 'lesson_complete'",
                $user_id
            ) );
            return array(
                'current' => $current,
                'target'  => $target,
                'percent' => min( 100, round( ( $current / $target ) * 100 ) ),
            );
        }

        // Course badges
        if ( strpos( $slug, 'courses_' ) === 0 ) {
            $target = (int) str_replace( 'courses_', '', $slug );
            $current = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_progress 
                 WHERE user_id = %d AND status = 'completed'",
                $user_id
            ) );
            return array(
                'current' => $current,
                'target'  => $target,
                'percent' => min( 100, round( ( $current / $target ) * 100 ) ),
            );
        }

        // Streak badges
        if ( strpos( $slug, 'streak_' ) === 0 ) {
            $target = (int) str_replace( 'streak_', '', $slug );
            $current = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT longest_streak FROM {$wpdb->prefix}tcp_streaks WHERE user_id = %d",
                $user_id
            ) ) ?: 0;
            return array(
                'current' => $current,
                'target'  => $target,
                'percent' => min( 100, round( ( $current / $target ) * 100 ) ),
            );
        }

        // Points badges
        if ( strpos( $slug, 'points_' ) === 0 ) {
            $target = (int) str_replace( 'points_', '', $slug );
            $current = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COALESCE(SUM(points), 0) FROM {$wpdb->prefix}tcp_points WHERE user_id = %d",
                $user_id
            ) );
            return array(
                'current' => $current,
                'target'  => $target,
                'percent' => min( 100, round( ( $current / $target ) * 100 ) ),
            );
        }

        return null;
    }

    /**
     * Get user's leaderboard position.
     *
     * @since 1.1.0
     *
     * @param int    $user_id User ID.
     * @param string $where   WHERE clause for period filter.
     * @return array|null
     */
    protected function get_user_leaderboard_position( $user_id, $where = '' ) {
        global $wpdb;

        $user_points = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COALESCE(SUM(points), 0) FROM {$wpdb->prefix}tcp_points WHERE user_id = %d {$where}",
            $user_id
        ) );

        if ( $user_points <= 0 ) {
            return null;
        }

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- WHERE is from internal source
        $rank = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) + 1
             FROM (
                SELECT user_id, SUM(points) as total
                FROM {$wpdb->prefix}tcp_points
                WHERE 1=1 {$where}
                GROUP BY user_id
                HAVING total > %d
             ) as ranked",
            $user_points
        ) );

        $user = get_user_by( 'ID', $user_id );

        return array(
            'rank'         => $rank,
            'user_id'      => $user_id,
            'display_name' => $user->display_name,
            'avatar_url'   => get_avatar_url( $user_id, array( 'size' => 96 ) ),
            'total_points' => $user_points,
            'level'        => $this->calculate_level( $user_points ),
        );
    }
}
