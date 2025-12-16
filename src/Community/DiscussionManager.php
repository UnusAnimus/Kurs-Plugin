<?php
/**
 * Discussion Manager
 *
 * Handles course discussions and forum functionality.
 *
 * @package    ThemeCoursePro
 * @subpackage ThemeCoursePro/Community
 * @since      1.3.0
 */

namespace ThemeCoursePro\Community;

use WP_Error;
use WP_User;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Discussion Manager class.
 *
 * Manages course discussions, threads, and related functionality.
 *
 * @since 1.3.0
 */
class DiscussionManager {

    /**
     * Singleton instance.
     *
     * @var DiscussionManager|null
     */
    private static ?DiscussionManager $instance = null;

    /**
     * Discussion statuses.
     */
    public const STATUS_OPEN     = 'open';
    public const STATUS_CLOSED   = 'closed';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_PINNED   = 'pinned';

    /**
     * Discussion types.
     */
    public const TYPE_QUESTION   = 'question';
    public const TYPE_DISCUSSION = 'discussion';
    public const TYPE_ANNOUNCEMENT = 'announcement';

    /**
     * Get singleton instance.
     *
     * @since 1.3.0
     *
     * @return DiscussionManager
     */
    public static function get_instance(): DiscussionManager {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor.
     *
     * @since 1.3.0
     */
    private function __construct() {
        $this->init_hooks();
    }

    /**
     * Initialize hooks.
     *
     * @since 1.3.0
     *
     * @return void
     */
    private function init_hooks(): void {
        // Create tables on plugin activation.
        add_action( 'tcp_plugin_activated', array( $this, 'create_tables' ) );
        
        // AJAX handlers.
        add_action( 'wp_ajax_tcp_create_discussion', array( $this, 'ajax_create_discussion' ) );
        add_action( 'wp_ajax_tcp_get_discussions', array( $this, 'ajax_get_discussions' ) );
        add_action( 'wp_ajax_tcp_get_discussion', array( $this, 'ajax_get_discussion' ) );
        add_action( 'wp_ajax_tcp_update_discussion', array( $this, 'ajax_update_discussion' ) );
        add_action( 'wp_ajax_tcp_delete_discussion', array( $this, 'ajax_delete_discussion' ) );
        add_action( 'wp_ajax_tcp_toggle_discussion_like', array( $this, 'ajax_toggle_like' ) );
        add_action( 'wp_ajax_tcp_toggle_discussion_follow', array( $this, 'ajax_toggle_follow' ) );
        add_action( 'wp_ajax_tcp_mark_best_answer', array( $this, 'ajax_mark_best_answer' ) );
        add_action( 'wp_ajax_tcp_get_discussion_count', array( $this, 'ajax_get_discussion_count' ) );
        
        // Gamification hooks.
        add_action( 'tcp_discussion_created', array( $this, 'award_discussion_points' ), 10, 2 );
        add_action( 'tcp_reply_marked_best', array( $this, 'award_best_answer_points' ), 10, 2 );
    }

    /**
     * Create database tables.
     *
     * @since 1.3.0
     *
     * @return void
     */
    public function create_tables(): void {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        // Discussions table.
        $table_discussions = $wpdb->prefix . 'tcp_discussions';
        $sql_discussions = "CREATE TABLE IF NOT EXISTS $table_discussions (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            course_id bigint(20) unsigned NOT NULL,
            lesson_id bigint(20) unsigned DEFAULT NULL,
            user_id bigint(20) unsigned NOT NULL,
            title varchar(255) NOT NULL,
            content longtext NOT NULL,
            type varchar(20) NOT NULL DEFAULT 'discussion',
            status varchar(20) NOT NULL DEFAULT 'open',
            is_pinned tinyint(1) NOT NULL DEFAULT 0,
            views_count int(11) NOT NULL DEFAULT 0,
            replies_count int(11) NOT NULL DEFAULT 0,
            likes_count int(11) NOT NULL DEFAULT 0,
            best_reply_id bigint(20) unsigned DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            last_reply_at datetime DEFAULT NULL,
            last_reply_user_id bigint(20) unsigned DEFAULT NULL,
            PRIMARY KEY (id),
            KEY course_id (course_id),
            KEY lesson_id (lesson_id),
            KEY user_id (user_id),
            KEY status (status),
            KEY type (type),
            KEY is_pinned (is_pinned),
            KEY created_at (created_at),
            KEY last_reply_at (last_reply_at)
        ) $charset_collate;";

        // Discussion replies table.
        $table_replies = $wpdb->prefix . 'tcp_discussion_replies';
        $sql_replies = "CREATE TABLE IF NOT EXISTS $table_replies (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            discussion_id bigint(20) unsigned NOT NULL,
            parent_id bigint(20) unsigned DEFAULT NULL,
            user_id bigint(20) unsigned NOT NULL,
            content longtext NOT NULL,
            is_best_answer tinyint(1) NOT NULL DEFAULT 0,
            likes_count int(11) NOT NULL DEFAULT 0,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY discussion_id (discussion_id),
            KEY parent_id (parent_id),
            KEY user_id (user_id),
            KEY is_best_answer (is_best_answer),
            KEY created_at (created_at)
        ) $charset_collate;";

        // Discussion likes table.
        $table_likes = $wpdb->prefix . 'tcp_discussion_likes';
        $sql_likes = "CREATE TABLE IF NOT EXISTS $table_likes (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            object_id bigint(20) unsigned NOT NULL,
            object_type varchar(20) NOT NULL DEFAULT 'discussion',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY user_object (user_id, object_id, object_type),
            KEY object_id (object_id),
            KEY object_type (object_type)
        ) $charset_collate;";

        // Discussion followers table.
        $table_followers = $wpdb->prefix . 'tcp_discussion_followers';
        $sql_followers = "CREATE TABLE IF NOT EXISTS $table_followers (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            discussion_id bigint(20) unsigned NOT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY user_discussion (user_id, discussion_id),
            KEY discussion_id (discussion_id)
        ) $charset_collate;";

        // Discussion mentions table.
        $table_mentions = $wpdb->prefix . 'tcp_discussion_mentions';
        $sql_mentions = "CREATE TABLE IF NOT EXISTS $table_mentions (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            mentioned_by bigint(20) unsigned NOT NULL,
            object_id bigint(20) unsigned NOT NULL,
            object_type varchar(20) NOT NULL DEFAULT 'reply',
            is_read tinyint(1) NOT NULL DEFAULT 0,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY is_read (is_read),
            KEY created_at (created_at)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        
        dbDelta( $sql_discussions );
        dbDelta( $sql_replies );
        dbDelta( $sql_likes );
        dbDelta( $sql_followers );
        dbDelta( $sql_mentions );
    }

    /**
     * Create a new discussion.
     *
     * @since 1.3.0
     *
     * @param array $data Discussion data.
     *
     * @return int|WP_Error Discussion ID on success, WP_Error on failure.
     */
    public function create_discussion( array $data ) {
        global $wpdb;

        // Validate required fields.
        if ( empty( $data['course_id'] ) || empty( $data['user_id'] ) || empty( $data['title'] ) || empty( $data['content'] ) ) {
            return new WP_Error( 'missing_fields', __( 'Erforderliche Felder fehlen.', 'theme-course-pro' ) );
        }

        // Check if user is enrolled in course.
        if ( ! $this->user_can_discuss( $data['user_id'], $data['course_id'] ) ) {
            return new WP_Error( 'not_enrolled', __( 'Du musst in diesem Kurs eingeschrieben sein, um zu diskutieren.', 'theme-course-pro' ) );
        }

        // Sanitize data.
        $insert_data = array(
            'course_id'  => absint( $data['course_id'] ),
            'lesson_id'  => ! empty( $data['lesson_id'] ) ? absint( $data['lesson_id'] ) : null,
            'user_id'    => absint( $data['user_id'] ),
            'title'      => sanitize_text_field( $data['title'] ),
            'content'    => wp_kses_post( $data['content'] ),
            'type'       => in_array( $data['type'] ?? '', array( self::TYPE_QUESTION, self::TYPE_DISCUSSION, self::TYPE_ANNOUNCEMENT ), true ) 
                           ? $data['type'] 
                           : self::TYPE_DISCUSSION,
            'status'     => self::STATUS_OPEN,
            'created_at' => current_time( 'mysql' ),
            'updated_at' => current_time( 'mysql' ),
        );

        // Only instructors/admins can create announcements.
        if ( $insert_data['type'] === self::TYPE_ANNOUNCEMENT && ! $this->user_is_instructor( $data['user_id'], $data['course_id'] ) ) {
            $insert_data['type'] = self::TYPE_DISCUSSION;
        }

        $result = $wpdb->insert(
            $wpdb->prefix . 'tcp_discussions',
            $insert_data,
            array( '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
        );

        if ( ! $result ) {
            return new WP_Error( 'db_error', __( 'Fehler beim Erstellen der Diskussion.', 'theme-course-pro' ) );
        }

        $discussion_id = $wpdb->insert_id;

        // Auto-follow own discussion.
        $this->follow_discussion( $data['user_id'], $discussion_id );

        // Process @mentions in content.
        $this->process_mentions( $data['content'], $data['user_id'], $discussion_id, 'discussion' );

        /**
         * Fires after a discussion is created.
         *
         * @since 1.3.0
         *
         * @param int   $discussion_id Discussion ID.
         * @param array $data          Discussion data.
         */
        do_action( 'tcp_discussion_created', $discussion_id, $data );

        return $discussion_id;
    }

    /**
     * Get a single discussion with details.
     *
     * @since 1.3.0
     *
     * @param int $discussion_id Discussion ID.
     * @param int $user_id       Current user ID (for like/follow status).
     *
     * @return object|null Discussion object or null.
     */
    public function get_discussion( int $discussion_id, int $user_id = 0 ): ?object {
        global $wpdb;

        $discussion = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT d.*, u.display_name as author_name
                 FROM {$wpdb->prefix}tcp_discussions d
                 LEFT JOIN {$wpdb->users} u ON d.user_id = u.ID
                 WHERE d.id = %d",
                $discussion_id
            )
        );

        if ( ! $discussion ) {
            return null;
        }

        // Increment view count.
        $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$wpdb->prefix}tcp_discussions SET views_count = views_count + 1 WHERE id = %d",
                $discussion_id
            )
        );

        // Add author avatar.
        $discussion->author_avatar = get_avatar_url( $discussion->user_id, array( 'size' => 64 ) );

        // Add user interaction status.
        if ( $user_id > 0 ) {
            $discussion->user_liked = $this->user_has_liked( $user_id, $discussion_id, 'discussion' );
            $discussion->user_following = $this->user_is_following( $user_id, $discussion_id );
        }

        // Add course and lesson info.
        $discussion->course_title = get_the_title( $discussion->course_id );
        if ( $discussion->lesson_id ) {
            $discussion->lesson_title = get_the_title( $discussion->lesson_id );
        }

        return $discussion;
    }

    /**
     * Get discussions for a course.
     *
     * @since 1.3.0
     *
     * @param array $args Query arguments.
     *
     * @return array Array with discussions and pagination info.
     */
    public function get_discussions( array $args = array() ): array {
        global $wpdb;

        $defaults = array(
            'course_id' => 0,
            'lesson_id' => null,
            'user_id'   => 0,
            'type'      => null,
            'status'    => null,
            'search'    => '',
            'orderby'   => 'created_at',
            'order'     => 'DESC',
            'limit'     => 20,
            'offset'    => 0,
        );

        $args = wp_parse_args( $args, $defaults );

        $where = array( '1=1' );
        $values = array();

        if ( $args['course_id'] > 0 ) {
            $where[] = 'd.course_id = %d';
            $values[] = $args['course_id'];
        }

        if ( $args['lesson_id'] !== null ) {
            if ( $args['lesson_id'] > 0 ) {
                $where[] = 'd.lesson_id = %d';
                $values[] = $args['lesson_id'];
            } else {
                $where[] = 'd.lesson_id IS NULL';
            }
        }

        if ( $args['user_id'] > 0 ) {
            $where[] = 'd.user_id = %d';
            $values[] = $args['user_id'];
        }

        if ( $args['type'] !== null ) {
            $where[] = 'd.type = %s';
            $values[] = $args['type'];
        }

        if ( $args['status'] !== null ) {
            $where[] = 'd.status = %s';
            $values[] = $args['status'];
        }

        if ( ! empty( $args['search'] ) ) {
            $where[] = '(d.title LIKE %s OR d.content LIKE %s)';
            $search = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $values[] = $search;
            $values[] = $search;
        }

        $where_clause = implode( ' AND ', $where );

        // Allowed orderby columns.
        $allowed_orderby = array( 'created_at', 'updated_at', 'last_reply_at', 'replies_count', 'likes_count', 'views_count' );
        $orderby = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'created_at';
        $order = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';

        // Get total count.
        $count_sql = "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_discussions d WHERE {$where_clause}";
        if ( ! empty( $values ) ) {
            $count_sql = $wpdb->prepare( $count_sql, ...$values );
        }
        $total = (int) $wpdb->get_var( $count_sql );

        // Get discussions.
        $sql = "SELECT d.*, u.display_name as author_name
                FROM {$wpdb->prefix}tcp_discussions d
                LEFT JOIN {$wpdb->users} u ON d.user_id = u.ID
                WHERE {$where_clause}
                ORDER BY d.is_pinned DESC, d.{$orderby} {$order}
                LIMIT %d OFFSET %d";

        $values[] = $args['limit'];
        $values[] = $args['offset'];

        $discussions = $wpdb->get_results( $wpdb->prepare( $sql, ...$values ) );

        // Add avatars.
        foreach ( $discussions as &$discussion ) {
            $discussion->author_avatar = get_avatar_url( $discussion->user_id, array( 'size' => 48 ) );
            
            // Add last reply author info if exists.
            if ( $discussion->last_reply_user_id ) {
                $last_user = get_user_by( 'ID', $discussion->last_reply_user_id );
                $discussion->last_reply_author_name = $last_user ? $last_user->display_name : '';
                $discussion->last_reply_author_avatar = get_avatar_url( $discussion->last_reply_user_id, array( 'size' => 24 ) );
            }
        }

        return array(
            'discussions' => $discussions,
            'total'       => $total,
            'pages'       => ceil( $total / $args['limit'] ),
            'current'     => floor( $args['offset'] / $args['limit'] ) + 1,
        );
    }

    /**
     * Update a discussion.
     *
     * @since 1.3.0
     *
     * @param int   $discussion_id Discussion ID.
     * @param array $data          Data to update.
     * @param int   $user_id       User performing the update.
     *
     * @return bool|WP_Error True on success, WP_Error on failure.
     */
    public function update_discussion( int $discussion_id, array $data, int $user_id ) {
        global $wpdb;

        $discussion = $this->get_discussion( $discussion_id );
        if ( ! $discussion ) {
            return new WP_Error( 'not_found', __( 'Diskussion nicht gefunden.', 'theme-course-pro' ) );
        }

        // Check permissions.
        if ( ! $this->user_can_edit_discussion( $user_id, $discussion ) ) {
            return new WP_Error( 'forbidden', __( 'Keine Berechtigung zum Bearbeiten.', 'theme-course-pro' ) );
        }

        $update_data = array();
        $format = array();

        // Allowed fields for update.
        if ( isset( $data['title'] ) ) {
            $update_data['title'] = sanitize_text_field( $data['title'] );
            $format[] = '%s';
        }

        if ( isset( $data['content'] ) ) {
            $update_data['content'] = wp_kses_post( $data['content'] );
            $format[] = '%s';
            
            // Process new @mentions.
            $this->process_mentions( $data['content'], $user_id, $discussion_id, 'discussion' );
        }

        // Status changes (only for author or instructor).
        if ( isset( $data['status'] ) && in_array( $data['status'], array( self::STATUS_OPEN, self::STATUS_CLOSED, self::STATUS_RESOLVED ), true ) ) {
            $update_data['status'] = $data['status'];
            $format[] = '%s';
        }

        // Pin/unpin (only for instructors).
        if ( isset( $data['is_pinned'] ) && $this->user_is_instructor( $user_id, $discussion->course_id ) ) {
            $update_data['is_pinned'] = (int) $data['is_pinned'];
            $format[] = '%d';
        }

        if ( empty( $update_data ) ) {
            return new WP_Error( 'no_changes', __( 'Keine Änderungen angegeben.', 'theme-course-pro' ) );
        }

        $update_data['updated_at'] = current_time( 'mysql' );
        $format[] = '%s';

        $result = $wpdb->update(
            $wpdb->prefix . 'tcp_discussions',
            $update_data,
            array( 'id' => $discussion_id ),
            $format,
            array( '%d' )
        );

        if ( $result === false ) {
            return new WP_Error( 'db_error', __( 'Fehler beim Aktualisieren.', 'theme-course-pro' ) );
        }

        /**
         * Fires after a discussion is updated.
         *
         * @since 1.3.0
         *
         * @param int   $discussion_id Discussion ID.
         * @param array $data          Updated data.
         */
        do_action( 'tcp_discussion_updated', $discussion_id, $data );

        return true;
    }

    /**
     * Delete a discussion.
     *
     * @since 1.3.0
     *
     * @param int $discussion_id Discussion ID.
     * @param int $user_id       User performing the deletion.
     *
     * @return bool|WP_Error True on success, WP_Error on failure.
     */
    public function delete_discussion( int $discussion_id, int $user_id ) {
        global $wpdb;

        $discussion = $this->get_discussion( $discussion_id );
        if ( ! $discussion ) {
            return new WP_Error( 'not_found', __( 'Diskussion nicht gefunden.', 'theme-course-pro' ) );
        }

        // Check permissions.
        if ( ! $this->user_can_delete_discussion( $user_id, $discussion ) ) {
            return new WP_Error( 'forbidden', __( 'Keine Berechtigung zum Löschen.', 'theme-course-pro' ) );
        }

        // Delete all related data.
        $wpdb->delete( $wpdb->prefix . 'tcp_discussion_replies', array( 'discussion_id' => $discussion_id ), array( '%d' ) );
        $wpdb->delete( $wpdb->prefix . 'tcp_discussion_likes', array( 'object_id' => $discussion_id, 'object_type' => 'discussion' ), array( '%d', '%s' ) );
        $wpdb->delete( $wpdb->prefix . 'tcp_discussion_followers', array( 'discussion_id' => $discussion_id ), array( '%d' ) );
        $wpdb->delete( $wpdb->prefix . 'tcp_discussion_mentions', array( 'object_id' => $discussion_id, 'object_type' => 'discussion' ), array( '%d', '%s' ) );

        // Delete discussion.
        $result = $wpdb->delete( $wpdb->prefix . 'tcp_discussions', array( 'id' => $discussion_id ), array( '%d' ) );

        if ( ! $result ) {
            return new WP_Error( 'db_error', __( 'Fehler beim Löschen.', 'theme-course-pro' ) );
        }

        /**
         * Fires after a discussion is deleted.
         *
         * @since 1.3.0
         *
         * @param int    $discussion_id Discussion ID.
         * @param object $discussion    Discussion object before deletion.
         */
        do_action( 'tcp_discussion_deleted', $discussion_id, $discussion );

        return true;
    }

    /**
     * Toggle like on a discussion or reply.
     *
     * @since 1.3.0
     *
     * @param int    $user_id     User ID.
     * @param int    $object_id   Discussion or reply ID.
     * @param string $object_type 'discussion' or 'reply'.
     *
     * @return array Result with 'liked' status and new 'count'.
     */
    public function toggle_like( int $user_id, int $object_id, string $object_type = 'discussion' ): array {
        global $wpdb;

        $table = $wpdb->prefix . 'tcp_discussion_likes';
        
        $existing = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM {$table} WHERE user_id = %d AND object_id = %d AND object_type = %s",
                $user_id,
                $object_id,
                $object_type
            )
        );

        if ( $existing ) {
            // Unlike.
            $wpdb->delete( $table, array( 'id' => $existing ), array( '%d' ) );
            $liked = false;
        } else {
            // Like.
            $wpdb->insert(
                $table,
                array(
                    'user_id'     => $user_id,
                    'object_id'   => $object_id,
                    'object_type' => $object_type,
                    'created_at'  => current_time( 'mysql' ),
                ),
                array( '%d', '%d', '%s', '%s' )
            );
            $liked = true;
        }

        // Update count on parent object.
        $count_table = $object_type === 'discussion' 
            ? $wpdb->prefix . 'tcp_discussions' 
            : $wpdb->prefix . 'tcp_discussion_replies';
        
        $new_count = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE object_id = %d AND object_type = %s",
                $object_id,
                $object_type
            )
        );

        $wpdb->update(
            $count_table,
            array( 'likes_count' => $new_count ),
            array( 'id' => $object_id ),
            array( '%d' ),
            array( '%d' )
        );

        return array(
            'liked' => $liked,
            'count' => $new_count,
        );
    }

    /**
     * Follow a discussion.
     *
     * @since 1.3.0
     *
     * @param int $user_id       User ID.
     * @param int $discussion_id Discussion ID.
     *
     * @return bool True on success.
     */
    public function follow_discussion( int $user_id, int $discussion_id ): bool {
        global $wpdb;

        // Check if already following.
        if ( $this->user_is_following( $user_id, $discussion_id ) ) {
            return true;
        }

        return (bool) $wpdb->insert(
            $wpdb->prefix . 'tcp_discussion_followers',
            array(
                'user_id'       => $user_id,
                'discussion_id' => $discussion_id,
                'created_at'    => current_time( 'mysql' ),
            ),
            array( '%d', '%d', '%s' )
        );
    }

    /**
     * Unfollow a discussion.
     *
     * @since 1.3.0
     *
     * @param int $user_id       User ID.
     * @param int $discussion_id Discussion ID.
     *
     * @return bool True on success.
     */
    public function unfollow_discussion( int $user_id, int $discussion_id ): bool {
        global $wpdb;

        return (bool) $wpdb->delete(
            $wpdb->prefix . 'tcp_discussion_followers',
            array(
                'user_id'       => $user_id,
                'discussion_id' => $discussion_id,
            ),
            array( '%d', '%d' )
        );
    }

    /**
     * Toggle follow status.
     *
     * @since 1.3.0
     *
     * @param int $user_id       User ID.
     * @param int $discussion_id Discussion ID.
     *
     * @return bool New following status.
     */
    public function toggle_follow( int $user_id, int $discussion_id ): bool {
        if ( $this->user_is_following( $user_id, $discussion_id ) ) {
            $this->unfollow_discussion( $user_id, $discussion_id );
            return false;
        }
        
        $this->follow_discussion( $user_id, $discussion_id );
        return true;
    }

    /**
     * Get discussion followers.
     *
     * @since 1.3.0
     *
     * @param int $discussion_id Discussion ID.
     *
     * @return array Array of user IDs.
     */
    public function get_followers( int $discussion_id ): array {
        global $wpdb;

        return $wpdb->get_col(
            $wpdb->prepare(
                "SELECT user_id FROM {$wpdb->prefix}tcp_discussion_followers WHERE discussion_id = %d",
                $discussion_id
            )
        );
    }

    /**
     * Process @mentions in content.
     *
     * @since 1.3.0
     *
     * @param string $content     Content to process.
     * @param int    $author_id   Author user ID.
     * @param int    $object_id   Discussion or reply ID.
     * @param string $object_type 'discussion' or 'reply'.
     *
     * @return void
     */
    public function process_mentions( string $content, int $author_id, int $object_id, string $object_type ): void {
        global $wpdb;

        // Find @mentions.
        preg_match_all( '/@([a-zA-Z0-9_]+)/', $content, $matches );

        if ( empty( $matches[1] ) ) {
            return;
        }

        $usernames = array_unique( $matches[1] );
        
        foreach ( $usernames as $username ) {
            $user = get_user_by( 'login', $username );
            
            if ( ! $user || $user->ID === $author_id ) {
                continue;
            }

            // Save mention.
            $wpdb->insert(
                $wpdb->prefix . 'tcp_discussion_mentions',
                array(
                    'user_id'      => $user->ID,
                    'mentioned_by' => $author_id,
                    'object_id'    => $object_id,
                    'object_type'  => $object_type,
                    'is_read'      => 0,
                    'created_at'   => current_time( 'mysql' ),
                ),
                array( '%d', '%d', '%d', '%s', '%d', '%s' )
            );

            // Send notification.
            $this->notify_mention( $user->ID, $author_id, $object_id, $object_type );
        }
    }

    /**
     * Notify user about mention.
     *
     * @since 1.3.0
     *
     * @param int    $user_id     Mentioned user ID.
     * @param int    $author_id   Author user ID.
     * @param int    $object_id   Discussion or reply ID.
     * @param string $object_type 'discussion' or 'reply'.
     *
     * @return void
     */
    private function notify_mention( int $user_id, int $author_id, int $object_id, string $object_type ): void {
        // Use existing notification system if available.
        if ( class_exists( '\ThemeCoursePro\Notifications\NotificationManager' ) ) {
            $notification_manager = \ThemeCoursePro\Notifications\NotificationManager::get_instance();
            
            $author = get_user_by( 'ID', $author_id );
            $discussion_id = $object_type === 'discussion' ? $object_id : $this->get_reply_discussion_id( $object_id );
            $discussion = $this->get_discussion( $discussion_id );
            
            $notification_manager->send( $user_id, 'discussion_mention', array(
                'author_name'   => $author->display_name ?? '',
                'discussion_id' => $discussion_id,
                'discussion_title' => $discussion->title ?? '',
                'object_type'   => $object_type,
            ) );
        }
    }

    /**
     * Get discussion ID for a reply.
     *
     * @since 1.3.0
     *
     * @param int $reply_id Reply ID.
     *
     * @return int Discussion ID.
     */
    private function get_reply_discussion_id( int $reply_id ): int {
        global $wpdb;

        return (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT discussion_id FROM {$wpdb->prefix}tcp_discussion_replies WHERE id = %d",
                $reply_id
            )
        );
    }

    /**
     * Mark a reply as best answer.
     *
     * @since 1.3.0
     *
     * @param int $reply_id Reply ID.
     * @param int $user_id  User marking the answer.
     *
     * @return bool|WP_Error True on success, WP_Error on failure.
     */
    public function mark_best_answer( int $reply_id, int $user_id ) {
        global $wpdb;

        $reply = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}tcp_discussion_replies WHERE id = %d",
                $reply_id
            )
        );

        if ( ! $reply ) {
            return new WP_Error( 'not_found', __( 'Antwort nicht gefunden.', 'theme-course-pro' ) );
        }

        $discussion = $this->get_discussion( $reply->discussion_id );

        // Only discussion author or instructor can mark best answer.
        if ( $discussion->user_id !== $user_id && ! $this->user_is_instructor( $user_id, $discussion->course_id ) ) {
            return new WP_Error( 'forbidden', __( 'Keine Berechtigung.', 'theme-course-pro' ) );
        }

        // Remove current best answer if exists.
        $wpdb->update(
            $wpdb->prefix . 'tcp_discussion_replies',
            array( 'is_best_answer' => 0 ),
            array( 'discussion_id' => $reply->discussion_id ),
            array( '%d' ),
            array( '%d' )
        );

        // Mark new best answer.
        $wpdb->update(
            $wpdb->prefix . 'tcp_discussion_replies',
            array( 'is_best_answer' => 1 ),
            array( 'id' => $reply_id ),
            array( '%d' ),
            array( '%d' )
        );

        // Update discussion.
        $wpdb->update(
            $wpdb->prefix . 'tcp_discussions',
            array(
                'best_reply_id' => $reply_id,
                'status'        => self::STATUS_RESOLVED,
            ),
            array( 'id' => $reply->discussion_id ),
            array( '%d', '%s' ),
            array( '%d' )
        );

        /**
         * Fires after a reply is marked as best answer.
         *
         * @since 1.3.0
         *
         * @param int    $reply_id      Reply ID.
         * @param object $reply         Reply object.
         * @param object $discussion    Discussion object.
         */
        do_action( 'tcp_reply_marked_best', $reply_id, $reply, $discussion );

        return true;
    }

    /**
     * Check if user can participate in discussions.
     *
     * @since 1.3.0
     *
     * @param int $user_id   User ID.
     * @param int $course_id Course ID.
     *
     * @return bool True if user can discuss.
     */
    public function user_can_discuss( int $user_id, int $course_id ): bool {
        // Admins and instructors can always participate.
        if ( user_can( $user_id, 'manage_options' ) ) {
            return true;
        }

        if ( $this->user_is_instructor( $user_id, $course_id ) ) {
            return true;
        }

        // Check enrollment.
        $enrollment = \TCP_Enrollment::instance();
        return $enrollment->is_enrolled( $user_id, $course_id );
    }

    /**
     * Check if user is course instructor.
     *
     * @since 1.3.0
     *
     * @param int $user_id   User ID.
     * @param int $course_id Course ID.
     *
     * @return bool True if user is instructor.
     */
    public function user_is_instructor( int $user_id, int $course_id ): bool {
        $course = get_post( $course_id );
        
        if ( ! $course ) {
            return false;
        }

        // Course author is instructor.
        if ( (int) $course->post_author === $user_id ) {
            return true;
        }

        // Check additional instructors meta.
        $instructors = get_post_meta( $course_id, '_tcp_instructors', true );
        if ( is_array( $instructors ) && in_array( $user_id, array_map( 'intval', $instructors ), true ) ) {
            return true;
        }

        return user_can( $user_id, 'manage_options' );
    }

    /**
     * Check if user can edit a discussion.
     *
     * @since 1.3.0
     *
     * @param int    $user_id    User ID.
     * @param object $discussion Discussion object.
     *
     * @return bool True if user can edit.
     */
    public function user_can_edit_discussion( int $user_id, object $discussion ): bool {
        // Author can edit.
        if ( (int) $discussion->user_id === $user_id ) {
            return true;
        }

        // Instructor can edit.
        return $this->user_is_instructor( $user_id, $discussion->course_id );
    }

    /**
     * Check if user can delete a discussion.
     *
     * @since 1.3.0
     *
     * @param int    $user_id    User ID.
     * @param object $discussion Discussion object.
     *
     * @return bool True if user can delete.
     */
    public function user_can_delete_discussion( int $user_id, object $discussion ): bool {
        // Only author (if no replies) or instructor can delete.
        if ( (int) $discussion->user_id === $user_id && (int) $discussion->replies_count === 0 ) {
            return true;
        }

        return $this->user_is_instructor( $user_id, $discussion->course_id );
    }

    /**
     * Check if user has liked an object.
     *
     * @since 1.3.0
     *
     * @param int    $user_id     User ID.
     * @param int    $object_id   Object ID.
     * @param string $object_type Object type.
     *
     * @return bool True if liked.
     */
    public function user_has_liked( int $user_id, int $object_id, string $object_type = 'discussion' ): bool {
        global $wpdb;

        return (bool) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}tcp_discussion_likes 
                 WHERE user_id = %d AND object_id = %d AND object_type = %s",
                $user_id,
                $object_id,
                $object_type
            )
        );
    }

    /**
     * Check if user is following a discussion.
     *
     * @since 1.3.0
     *
     * @param int $user_id       User ID.
     * @param int $discussion_id Discussion ID.
     *
     * @return bool True if following.
     */
    public function user_is_following( int $user_id, int $discussion_id ): bool {
        global $wpdb;

        return (bool) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}tcp_discussion_followers 
                 WHERE user_id = %d AND discussion_id = %d",
                $user_id,
                $discussion_id
            )
        );
    }

    /**
     * Award points for creating a discussion.
     *
     * @since 1.3.0
     *
     * @param int   $discussion_id Discussion ID.
     * @param array $data          Discussion data.
     *
     * @return void
     */
    public function award_discussion_points( int $discussion_id, array $data ): void {
        if ( function_exists( 'tcp_gamification' ) ) {
            tcp_gamification()->award_points(
                $data['user_id'],
                'discussion_created',
                $discussion_id,
                5
            );
        }
    }

    /**
     * Award points for best answer.
     *
     * @since 1.3.0
     *
     * @param int    $reply_id Reply ID.
     * @param object $reply    Reply object.
     *
     * @return void
     */
    public function award_best_answer_points( int $reply_id, object $reply ): void {
        if ( function_exists( 'tcp_gamification' ) ) {
            tcp_gamification()->award_points(
                $reply->user_id,
                'best_answer',
                $reply_id,
                25
            );
        }
    }

    /**
     * Get course discussion statistics.
     *
     * @since 1.3.0
     *
     * @param int $course_id Course ID.
     *
     * @return array Statistics array.
     */
    public function get_course_stats( int $course_id ): array {
        global $wpdb;

        // Check if table exists first
        $table_name = $wpdb->prefix . 'tcp_discussions';
        $table_exists = $wpdb->get_var( $wpdb->prepare(
            "SHOW TABLES LIKE %s",
            $table_name
        ) );

        if ( ! $table_exists ) {
            return array(
                'total_discussions'    => 0,
                'resolved_discussions' => 0,
                'total_replies'        => 0,
                'active_participants'  => 0,
                'resolution_rate'      => 0,
            );
        }

        $stats = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT 
                    COUNT(*) as total_discussions,
                    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_discussions,
                    SUM(replies_count) as total_replies,
                    COUNT(DISTINCT user_id) as active_participants
                 FROM {$wpdb->prefix}tcp_discussions
                 WHERE course_id = %d",
                $course_id
            ),
            ARRAY_A
        );

        // Handle null result
        if ( ! is_array( $stats ) ) {
            return array(
                'total_discussions'    => 0,
                'resolved_discussions' => 0,
                'total_replies'        => 0,
                'active_participants'  => 0,
                'resolution_rate'      => 0,
            );
        }

        $total = (int) ( $stats['total_discussions'] ?? 0 );
        $resolved = (int) ( $stats['resolved_discussions'] ?? 0 );

        return array(
            'total_discussions'    => $total,
            'resolved_discussions' => $resolved,
            'total_replies'        => (int) ( $stats['total_replies'] ?? 0 ),
            'active_participants'  => (int) ( $stats['active_participants'] ?? 0 ),
            'resolution_rate'      => $total > 0 
                ? round( ( $resolved / $total ) * 100, 1 ) 
                : 0,
        );
    }

    // AJAX Handlers.

    /**
     * AJAX: Create discussion.
     *
     * @since 1.3.0
     *
     * @return void
     */
    public function ajax_create_discussion(): void {
        check_ajax_referer( 'tcp_community_nonce', 'nonce' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'Nicht angemeldet.', 'theme-course-pro' ) ) );
        }

        $data = array(
            'course_id' => isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0,
            'lesson_id' => isset( $_POST['lesson_id'] ) ? absint( $_POST['lesson_id'] ) : null,
            'user_id'   => get_current_user_id(),
            'title'     => isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '',
            'content'   => isset( $_POST['content'] ) ? wp_kses_post( wp_unslash( $_POST['content'] ) ) : '',
            'type'      => isset( $_POST['type'] ) ? sanitize_text_field( $_POST['type'] ) : 'discussion',
        );

        $result = $this->create_discussion( $data );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        $discussion = $this->get_discussion( $result, get_current_user_id() );
        wp_send_json_success( array( 'discussion' => $discussion ) );
    }

    /**
     * AJAX: Get discussions.
     *
     * @since 1.3.0
     *
     * @return void
     */
    public function ajax_get_discussions(): void {
        $args = array(
            'course_id' => isset( $_GET['course_id'] ) ? absint( $_GET['course_id'] ) : 0,
            'lesson_id' => isset( $_GET['lesson_id'] ) ? absint( $_GET['lesson_id'] ) : null,
            'type'      => isset( $_GET['type'] ) ? sanitize_text_field( $_GET['type'] ) : null,
            'status'    => isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : null,
            'search'    => isset( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '',
            'orderby'   => isset( $_GET['orderby'] ) ? sanitize_text_field( $_GET['orderby'] ) : 'created_at',
            'order'     => isset( $_GET['order'] ) ? sanitize_text_field( $_GET['order'] ) : 'DESC',
            'limit'     => isset( $_GET['limit'] ) ? absint( $_GET['limit'] ) : 20,
            'offset'    => isset( $_GET['offset'] ) ? absint( $_GET['offset'] ) : 0,
        );

        $result = $this->get_discussions( $args );
        wp_send_json_success( $result );
    }

    /**
     * AJAX: Get single discussion.
     *
     * @since 1.3.0
     *
     * @return void
     */
    public function ajax_get_discussion(): void {
        $discussion_id = isset( $_GET['discussion_id'] ) ? absint( $_GET['discussion_id'] ) : 0;

        if ( ! $discussion_id ) {
            wp_send_json_error( array( 'message' => __( 'Ungültige Diskussions-ID.', 'theme-course-pro' ) ) );
        }

        $discussion = $this->get_discussion( $discussion_id, get_current_user_id() );

        if ( ! $discussion ) {
            wp_send_json_error( array( 'message' => __( 'Diskussion nicht gefunden.', 'theme-course-pro' ) ) );
        }

        wp_send_json_success( array( 'discussion' => $discussion ) );
    }

    /**
     * AJAX: Update discussion.
     *
     * @since 1.3.0
     *
     * @return void
     */
    public function ajax_update_discussion(): void {
        check_ajax_referer( 'tcp_community_nonce', 'nonce' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'Nicht angemeldet.', 'theme-course-pro' ) ) );
        }

        $discussion_id = isset( $_POST['discussion_id'] ) ? absint( $_POST['discussion_id'] ) : 0;
        
        $data = array();
        if ( isset( $_POST['title'] ) ) {
            $data['title'] = sanitize_text_field( wp_unslash( $_POST['title'] ) );
        }
        if ( isset( $_POST['content'] ) ) {
            $data['content'] = wp_kses_post( wp_unslash( $_POST['content'] ) );
        }
        if ( isset( $_POST['status'] ) ) {
            $data['status'] = sanitize_text_field( $_POST['status'] );
        }
        if ( isset( $_POST['is_pinned'] ) ) {
            $data['is_pinned'] = (int) $_POST['is_pinned'];
        }

        $result = $this->update_discussion( $discussion_id, $data, get_current_user_id() );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        wp_send_json_success( array( 'message' => __( 'Diskussion aktualisiert.', 'theme-course-pro' ) ) );
    }

    /**
     * AJAX: Delete discussion.
     *
     * @since 1.3.0
     *
     * @return void
     */
    public function ajax_delete_discussion(): void {
        check_ajax_referer( 'tcp_community_nonce', 'nonce' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'Nicht angemeldet.', 'theme-course-pro' ) ) );
        }

        $discussion_id = isset( $_POST['discussion_id'] ) ? absint( $_POST['discussion_id'] ) : 0;

        $result = $this->delete_discussion( $discussion_id, get_current_user_id() );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        wp_send_json_success( array( 'message' => __( 'Diskussion gelöscht.', 'theme-course-pro' ) ) );
    }

    /**
     * AJAX: Toggle like.
     *
     * @since 1.3.0
     *
     * @return void
     */
    public function ajax_toggle_like(): void {
        check_ajax_referer( 'tcp_community_nonce', 'nonce' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'Nicht angemeldet.', 'theme-course-pro' ) ) );
        }

        $object_id = isset( $_POST['object_id'] ) ? absint( $_POST['object_id'] ) : 0;
        $object_type = isset( $_POST['object_type'] ) ? sanitize_text_field( $_POST['object_type'] ) : 'discussion';

        $result = $this->toggle_like( get_current_user_id(), $object_id, $object_type );

        wp_send_json_success( $result );
    }

    /**
     * AJAX: Toggle follow.
     *
     * @since 1.3.0
     *
     * @return void
     */
    public function ajax_toggle_follow(): void {
        check_ajax_referer( 'tcp_community_nonce', 'nonce' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'Nicht angemeldet.', 'theme-course-pro' ) ) );
        }

        $discussion_id = isset( $_POST['discussion_id'] ) ? absint( $_POST['discussion_id'] ) : 0;

        $following = $this->toggle_follow( get_current_user_id(), $discussion_id );

        wp_send_json_success( array( 'following' => $following ) );
    }

    /**
     * AJAX: Mark best answer.
     *
     * @since 1.3.0
     *
     * @return void
     */
    public function ajax_mark_best_answer(): void {
        check_ajax_referer( 'tcp_community_nonce', 'nonce' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'Nicht angemeldet.', 'theme-course-pro' ) ) );
        }

        $reply_id = isset( $_POST['reply_id'] ) ? absint( $_POST['reply_id'] ) : 0;

        $result = $this->mark_best_answer( $reply_id, get_current_user_id() );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        wp_send_json_success( array( 'message' => __( 'Beste Antwort markiert.', 'theme-course-pro' ) ) );
    }

    /**
     * AJAX: Get discussion count for a course.
     *
     * @since 1.3.0
     *
     * @return void
     */
    public function ajax_get_discussion_count(): void {
        check_ajax_referer( 'tcp_nonce', 'nonce' );

        $course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;

        if ( ! $course_id ) {
            wp_send_json_error( array( 'message' => __( 'Kein Kurs angegeben.', 'theme-course-pro' ) ) );
        }

        $stats = $this->get_course_stats( $course_id );

        wp_send_json_success( array( 
            'count' => $stats['total_discussions'],
            'stats' => $stats 
        ) );
    }
}

/**
 * Get discussion manager instance.
 *
 * @since 1.3.0
 *
 * @return DiscussionManager
 */
function tcp_discussions(): DiscussionManager {
    return DiscussionManager::get_instance();
}
