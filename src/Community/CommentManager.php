<?php
/**
 * Comment Manager (Reply Manager)
 *
 * Handles discussion replies and nested comments.
 *
 * @package    ThemeCoursePro
 * @subpackage ThemeCoursePro/Community
 * @since      1.3.0
 */

namespace ThemeCoursePro\Community;

use WP_Error;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Comment Manager class.
 *
 * Manages replies to discussions including nested replies.
 *
 * @since 1.3.0
 */
class CommentManager {

    /**
     * Singleton instance.
     *
     * @var CommentManager|null
     */
    private static ?CommentManager $instance = null;

    /**
     * Maximum nesting depth for replies.
     */
    public const MAX_DEPTH = 3;

    /**
     * Get singleton instance.
     *
     * @since 1.3.0
     *
     * @return CommentManager
     */
    public static function get_instance(): CommentManager {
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
        // AJAX handlers.
        add_action( 'wp_ajax_tcp_create_reply', array( $this, 'ajax_create_reply' ) );
        add_action( 'wp_ajax_tcp_get_replies', array( $this, 'ajax_get_replies' ) );
        add_action( 'wp_ajax_tcp_update_reply', array( $this, 'ajax_update_reply' ) );
        add_action( 'wp_ajax_tcp_delete_reply', array( $this, 'ajax_delete_reply' ) );
        
        // Gamification hooks.
        add_action( 'tcp_reply_created', array( $this, 'award_reply_points' ), 10, 2 );
    }

    /**
     * Create a new reply.
     *
     * @since 1.3.0
     *
     * @param array $data Reply data.
     *
     * @return int|WP_Error Reply ID on success, WP_Error on failure.
     */
    public function create_reply( array $data ) {
        global $wpdb;

        // Validate required fields.
        if ( empty( $data['discussion_id'] ) || empty( $data['user_id'] ) || empty( $data['content'] ) ) {
            return new WP_Error( 'missing_fields', __( 'Erforderliche Felder fehlen.', 'theme-course-pro' ) );
        }

        // Get discussion.
        $discussion_manager = DiscussionManager::get_instance();
        $discussion = $discussion_manager->get_discussion( $data['discussion_id'] );

        if ( ! $discussion ) {
            return new WP_Error( 'not_found', __( 'Diskussion nicht gefunden.', 'theme-course-pro' ) );
        }

        // Check if discussion is closed.
        if ( $discussion->status === DiscussionManager::STATUS_CLOSED ) {
            return new WP_Error( 'closed', __( 'Diese Diskussion ist geschlossen.', 'theme-course-pro' ) );
        }

        // Check if user can participate.
        if ( ! $discussion_manager->user_can_discuss( $data['user_id'], $discussion->course_id ) ) {
            return new WP_Error( 'not_enrolled', __( 'Du musst in diesem Kurs eingeschrieben sein.', 'theme-course-pro' ) );
        }

        // Validate parent reply (for nested comments).
        $parent_id = ! empty( $data['parent_id'] ) ? absint( $data['parent_id'] ) : null;
        
        if ( $parent_id ) {
            $parent_depth = $this->get_reply_depth( $parent_id );
            if ( $parent_depth >= self::MAX_DEPTH ) {
                return new WP_Error( 'max_depth', __( 'Maximale Verschachtelungstiefe erreicht.', 'theme-course-pro' ) );
            }
        }

        // Sanitize content.
        $content = wp_kses_post( $data['content'] );

        // Insert reply.
        $insert_data = array(
            'discussion_id' => absint( $data['discussion_id'] ),
            'parent_id'     => $parent_id,
            'user_id'       => absint( $data['user_id'] ),
            'content'       => $content,
            'created_at'    => current_time( 'mysql' ),
            'updated_at'    => current_time( 'mysql' ),
        );

        $result = $wpdb->insert(
            $wpdb->prefix . 'tcp_discussion_replies',
            $insert_data,
            array( '%d', '%d', '%d', '%s', '%s', '%s' )
        );

        if ( ! $result ) {
            return new WP_Error( 'db_error', __( 'Fehler beim Erstellen der Antwort.', 'theme-course-pro' ) );
        }

        $reply_id = $wpdb->insert_id;

        // Update discussion counters.
        $this->update_discussion_counters( $data['discussion_id'], $data['user_id'] );

        // Auto-follow discussion.
        $discussion_manager->follow_discussion( $data['user_id'], $data['discussion_id'] );

        // Process @mentions.
        $discussion_manager->process_mentions( $content, $data['user_id'], $reply_id, 'reply' );

        // Notify followers.
        $this->notify_followers( $data['discussion_id'], $reply_id, $data['user_id'] );

        /**
         * Fires after a reply is created.
         *
         * @since 1.3.0
         *
         * @param int   $reply_id Reply ID.
         * @param array $data     Reply data.
         */
        do_action( 'tcp_reply_created', $reply_id, $data );

        return $reply_id;
    }

    /**
     * Get a single reply.
     *
     * @since 1.3.0
     *
     * @param int $reply_id Reply ID.
     * @param int $user_id  Current user ID (for like status).
     *
     * @return object|null Reply object or null.
     */
    public function get_reply( int $reply_id, int $user_id = 0 ): ?object {
        global $wpdb;

        $reply = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT r.*, u.display_name as author_name
                 FROM {$wpdb->prefix}tcp_discussion_replies r
                 LEFT JOIN {$wpdb->users} u ON r.user_id = u.ID
                 WHERE r.id = %d",
                $reply_id
            )
        );

        if ( ! $reply ) {
            return null;
        }

        // Add avatar.
        $reply->author_avatar = get_avatar_url( $reply->user_id, array( 'size' => 48 ) );

        // Add user interaction status.
        if ( $user_id > 0 ) {
            $discussion_manager = DiscussionManager::get_instance();
            $reply->user_liked = $discussion_manager->user_has_liked( $user_id, $reply_id, 'reply' );
        }

        return $reply;
    }

    /**
     * Get replies for a discussion.
     *
     * @since 1.3.0
     *
     * @param int   $discussion_id Discussion ID.
     * @param array $args          Query arguments.
     *
     * @return array Array with replies and pagination info.
     */
    public function get_replies( int $discussion_id, array $args = array() ): array {
        global $wpdb;

        $defaults = array(
            'parent_id' => null,
            'orderby'   => 'created_at',
            'order'     => 'ASC',
            'limit'     => 50,
            'offset'    => 0,
            'user_id'   => 0,
        );

        $args = wp_parse_args( $args, $defaults );

        $where = array( 'r.discussion_id = %d' );
        $values = array( $discussion_id );

        if ( $args['parent_id'] === null ) {
            $where[] = 'r.parent_id IS NULL';
        } elseif ( $args['parent_id'] === 0 ) {
            // Get top-level only
            $where[] = 'r.parent_id IS NULL';
        } else {
            $where[] = 'r.parent_id = %d';
            $values[] = $args['parent_id'];
        }

        $where_clause = implode( ' AND ', $where );

        // Allowed orderby columns.
        $allowed_orderby = array( 'created_at', 'likes_count' );
        $orderby = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'created_at';
        $order = strtoupper( $args['order'] ) === 'DESC' ? 'DESC' : 'ASC';

        // Best answer first.
        $order_clause = "r.is_best_answer DESC, r.{$orderby} {$order}";

        // Get total count.
        $count_sql = $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_discussion_replies r WHERE {$where_clause}",
            ...$values
        );
        $total = (int) $wpdb->get_var( $count_sql );

        // Get replies.
        $values[] = $args['limit'];
        $values[] = $args['offset'];

        $sql = $wpdb->prepare(
            "SELECT r.*, u.display_name as author_name
             FROM {$wpdb->prefix}tcp_discussion_replies r
             LEFT JOIN {$wpdb->users} u ON r.user_id = u.ID
             WHERE {$where_clause}
             ORDER BY {$order_clause}
             LIMIT %d OFFSET %d",
            ...$values
        );

        $replies = $wpdb->get_results( $sql );

        // Add avatars and like status.
        $discussion_manager = DiscussionManager::get_instance();
        
        foreach ( $replies as &$reply ) {
            $reply->author_avatar = get_avatar_url( $reply->user_id, array( 'size' => 48 ) );
            
            if ( $args['user_id'] > 0 ) {
                $reply->user_liked = $discussion_manager->user_has_liked( $args['user_id'], $reply->id, 'reply' );
            }

            // Get nested replies count.
            $reply->nested_count = $this->get_nested_count( $reply->id );

            // For top-level replies, also fetch immediate children.
            if ( $args['parent_id'] === null || $args['parent_id'] === 0 ) {
                $reply->children = $this->get_children( $reply->id, $args['user_id'] );
            }
        }

        return array(
            'replies' => $replies,
            'total'   => $total,
            'pages'   => ceil( $total / $args['limit'] ),
        );
    }

    /**
     * Get nested replies (children) for a reply.
     *
     * @since 1.3.0
     *
     * @param int $parent_id Parent reply ID.
     * @param int $user_id   Current user ID.
     * @param int $depth     Current depth level.
     *
     * @return array Array of child replies.
     */
    public function get_children( int $parent_id, int $user_id = 0, int $depth = 1 ): array {
        if ( $depth >= self::MAX_DEPTH ) {
            return array();
        }

        global $wpdb;

        $replies = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT r.*, u.display_name as author_name
                 FROM {$wpdb->prefix}tcp_discussion_replies r
                 LEFT JOIN {$wpdb->users} u ON r.user_id = u.ID
                 WHERE r.parent_id = %d
                 ORDER BY r.created_at ASC",
                $parent_id
            )
        );

        $discussion_manager = DiscussionManager::get_instance();

        foreach ( $replies as &$reply ) {
            $reply->author_avatar = get_avatar_url( $reply->user_id, array( 'size' => 40 ) );
            $reply->depth = $depth;
            
            if ( $user_id > 0 ) {
                $reply->user_liked = $discussion_manager->user_has_liked( $user_id, $reply->id, 'reply' );
            }

            // Recursively get children.
            $reply->children = $this->get_children( $reply->id, $user_id, $depth + 1 );
        }

        return $replies;
    }

    /**
     * Update a reply.
     *
     * @since 1.3.0
     *
     * @param int   $reply_id Reply ID.
     * @param array $data     Data to update.
     * @param int   $user_id  User performing the update.
     *
     * @return bool|WP_Error True on success, WP_Error on failure.
     */
    public function update_reply( int $reply_id, array $data, int $user_id ) {
        global $wpdb;

        $reply = $this->get_reply( $reply_id );
        if ( ! $reply ) {
            return new WP_Error( 'not_found', __( 'Antwort nicht gefunden.', 'theme-course-pro' ) );
        }

        // Check permissions.
        if ( ! $this->user_can_edit_reply( $user_id, $reply ) ) {
            return new WP_Error( 'forbidden', __( 'Keine Berechtigung zum Bearbeiten.', 'theme-course-pro' ) );
        }

        $update_data = array();
        $format = array();

        if ( isset( $data['content'] ) ) {
            $update_data['content'] = wp_kses_post( $data['content'] );
            $format[] = '%s';
            
            // Process new @mentions.
            $discussion_manager = DiscussionManager::get_instance();
            $discussion_manager->process_mentions( $data['content'], $user_id, $reply_id, 'reply' );
        }

        if ( empty( $update_data ) ) {
            return new WP_Error( 'no_changes', __( 'Keine Änderungen angegeben.', 'theme-course-pro' ) );
        }

        $update_data['updated_at'] = current_time( 'mysql' );
        $format[] = '%s';

        $result = $wpdb->update(
            $wpdb->prefix . 'tcp_discussion_replies',
            $update_data,
            array( 'id' => $reply_id ),
            $format,
            array( '%d' )
        );

        if ( $result === false ) {
            return new WP_Error( 'db_error', __( 'Fehler beim Aktualisieren.', 'theme-course-pro' ) );
        }

        /**
         * Fires after a reply is updated.
         *
         * @since 1.3.0
         *
         * @param int   $reply_id Reply ID.
         * @param array $data     Updated data.
         */
        do_action( 'tcp_reply_updated', $reply_id, $data );

        return true;
    }

    /**
     * Delete a reply.
     *
     * @since 1.3.0
     *
     * @param int $reply_id Reply ID.
     * @param int $user_id  User performing the deletion.
     *
     * @return bool|WP_Error True on success, WP_Error on failure.
     */
    public function delete_reply( int $reply_id, int $user_id ) {
        global $wpdb;

        $reply = $this->get_reply( $reply_id );
        if ( ! $reply ) {
            return new WP_Error( 'not_found', __( 'Antwort nicht gefunden.', 'theme-course-pro' ) );
        }

        // Check permissions.
        if ( ! $this->user_can_delete_reply( $user_id, $reply ) ) {
            return new WP_Error( 'forbidden', __( 'Keine Berechtigung zum Löschen.', 'theme-course-pro' ) );
        }

        // Delete nested replies first.
        $this->delete_nested_replies( $reply_id );

        // Delete likes for this reply.
        $wpdb->delete( 
            $wpdb->prefix . 'tcp_discussion_likes', 
            array( 'object_id' => $reply_id, 'object_type' => 'reply' ), 
            array( '%d', '%s' ) 
        );

        // Delete mentions.
        $wpdb->delete(
            $wpdb->prefix . 'tcp_discussion_mentions',
            array( 'object_id' => $reply_id, 'object_type' => 'reply' ),
            array( '%d', '%s' )
        );

        // Delete reply.
        $result = $wpdb->delete(
            $wpdb->prefix . 'tcp_discussion_replies',
            array( 'id' => $reply_id ),
            array( '%d' )
        );

        if ( ! $result ) {
            return new WP_Error( 'db_error', __( 'Fehler beim Löschen.', 'theme-course-pro' ) );
        }

        // Update discussion counter.
        $this->recalculate_discussion_counter( $reply->discussion_id );

        // If this was the best answer, clear it.
        $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$wpdb->prefix}tcp_discussions 
                 SET best_reply_id = NULL, status = 'open' 
                 WHERE best_reply_id = %d",
                $reply_id
            )
        );

        /**
         * Fires after a reply is deleted.
         *
         * @since 1.3.0
         *
         * @param int    $reply_id Reply ID.
         * @param object $reply    Reply object before deletion.
         */
        do_action( 'tcp_reply_deleted', $reply_id, $reply );

        return true;
    }

    /**
     * Delete nested replies recursively.
     *
     * @since 1.3.0
     *
     * @param int $parent_id Parent reply ID.
     *
     * @return void
     */
    private function delete_nested_replies( int $parent_id ): void {
        global $wpdb;

        // Get child reply IDs.
        $child_ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}tcp_discussion_replies WHERE parent_id = %d",
                $parent_id
            )
        );

        foreach ( $child_ids as $child_id ) {
            // Recursively delete grandchildren.
            $this->delete_nested_replies( (int) $child_id );

            // Delete likes.
            $wpdb->delete(
                $wpdb->prefix . 'tcp_discussion_likes',
                array( 'object_id' => $child_id, 'object_type' => 'reply' ),
                array( '%d', '%s' )
            );

            // Delete mentions.
            $wpdb->delete(
                $wpdb->prefix . 'tcp_discussion_mentions',
                array( 'object_id' => $child_id, 'object_type' => 'reply' ),
                array( '%d', '%s' )
            );

            // Delete reply.
            $wpdb->delete(
                $wpdb->prefix . 'tcp_discussion_replies',
                array( 'id' => $child_id ),
                array( '%d' )
            );
        }
    }

    /**
     * Update discussion counters after new reply.
     *
     * @since 1.3.0
     *
     * @param int $discussion_id Discussion ID.
     * @param int $user_id       Reply author ID.
     *
     * @return void
     */
    private function update_discussion_counters( int $discussion_id, int $user_id ): void {
        global $wpdb;

        $count = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_discussion_replies WHERE discussion_id = %d",
                $discussion_id
            )
        );

        $wpdb->update(
            $wpdb->prefix . 'tcp_discussions',
            array(
                'replies_count'       => $count,
                'last_reply_at'       => current_time( 'mysql' ),
                'last_reply_user_id'  => $user_id,
                'updated_at'          => current_time( 'mysql' ),
            ),
            array( 'id' => $discussion_id ),
            array( '%d', '%s', '%d', '%s' ),
            array( '%d' )
        );
    }

    /**
     * Recalculate discussion reply counter.
     *
     * @since 1.3.0
     *
     * @param int $discussion_id Discussion ID.
     *
     * @return void
     */
    private function recalculate_discussion_counter( int $discussion_id ): void {
        global $wpdb;

        $count = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_discussion_replies WHERE discussion_id = %d",
                $discussion_id
            )
        );

        // Get last reply info.
        $last_reply = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT user_id, created_at FROM {$wpdb->prefix}tcp_discussion_replies 
                 WHERE discussion_id = %d ORDER BY created_at DESC LIMIT 1",
                $discussion_id
            )
        );

        $wpdb->update(
            $wpdb->prefix . 'tcp_discussions',
            array(
                'replies_count'      => $count,
                'last_reply_at'      => $last_reply ? $last_reply->created_at : null,
                'last_reply_user_id' => $last_reply ? $last_reply->user_id : null,
            ),
            array( 'id' => $discussion_id ),
            array( '%d', '%s', '%d' ),
            array( '%d' )
        );
    }

    /**
     * Get reply depth.
     *
     * @since 1.3.0
     *
     * @param int $reply_id Reply ID.
     *
     * @return int Depth level.
     */
    private function get_reply_depth( int $reply_id ): int {
        global $wpdb;

        $depth = 0;
        $current_id = $reply_id;

        while ( $current_id ) {
            $parent_id = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT parent_id FROM {$wpdb->prefix}tcp_discussion_replies WHERE id = %d",
                    $current_id
                )
            );

            if ( $parent_id ) {
                $depth++;
                $current_id = (int) $parent_id;
            } else {
                break;
            }
        }

        return $depth;
    }

    /**
     * Get count of nested replies.
     *
     * @since 1.3.0
     *
     * @param int $parent_id Parent reply ID.
     *
     * @return int Count of nested replies.
     */
    private function get_nested_count( int $parent_id ): int {
        global $wpdb;

        return (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_discussion_replies WHERE parent_id = %d",
                $parent_id
            )
        );
    }

    /**
     * Notify followers about new reply.
     *
     * @since 1.3.0
     *
     * @param int $discussion_id Discussion ID.
     * @param int $reply_id      Reply ID.
     * @param int $author_id     Reply author ID.
     *
     * @return void
     */
    private function notify_followers( int $discussion_id, int $reply_id, int $author_id ): void {
        $discussion_manager = DiscussionManager::get_instance();
        $followers = $discussion_manager->get_followers( $discussion_id );
        $discussion = $discussion_manager->get_discussion( $discussion_id );

        if ( ! $discussion ) {
            return;
        }

        // Use notification system if available.
        if ( class_exists( '\ThemeCoursePro\Notifications\NotificationManager' ) ) {
            $notification_manager = \ThemeCoursePro\Notifications\NotificationManager::get_instance();
            $author = get_user_by( 'ID', $author_id );

            foreach ( $followers as $follower_id ) {
                // Don't notify the author.
                if ( (int) $follower_id === $author_id ) {
                    continue;
                }

                $notification_manager->send( (int) $follower_id, 'discussion_reply', array(
                    'discussion_id'    => $discussion_id,
                    'discussion_title' => $discussion->title,
                    'reply_id'         => $reply_id,
                    'author_name'      => $author->display_name ?? '',
                    'course_id'        => $discussion->course_id,
                ) );
            }
        }
    }

    /**
     * Check if user can edit a reply.
     *
     * @since 1.3.0
     *
     * @param int    $user_id User ID.
     * @param object $reply   Reply object.
     *
     * @return bool True if user can edit.
     */
    public function user_can_edit_reply( int $user_id, object $reply ): bool {
        // Author can edit within 30 minutes.
        if ( (int) $reply->user_id === $user_id ) {
            $created_time = strtotime( $reply->created_at );
            $edit_window = 30 * MINUTE_IN_SECONDS;
            
            if ( ( time() - $created_time ) <= $edit_window ) {
                return true;
            }
        }

        // Get discussion for instructor check.
        global $wpdb;
        $course_id = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT course_id FROM {$wpdb->prefix}tcp_discussions WHERE id = %d",
                $reply->discussion_id
            )
        );

        $discussion_manager = DiscussionManager::get_instance();
        return $discussion_manager->user_is_instructor( $user_id, (int) $course_id );
    }

    /**
     * Check if user can delete a reply.
     *
     * @since 1.3.0
     *
     * @param int    $user_id User ID.
     * @param object $reply   Reply object.
     *
     * @return bool True if user can delete.
     */
    public function user_can_delete_reply( int $user_id, object $reply ): bool {
        // Get discussion.
        global $wpdb;
        $discussion = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}tcp_discussions WHERE id = %d",
                $reply->discussion_id
            )
        );

        if ( ! $discussion ) {
            return false;
        }

        // Author can delete if no nested replies.
        if ( (int) $reply->user_id === $user_id ) {
            $nested_count = $this->get_nested_count( $reply->id );
            if ( $nested_count === 0 ) {
                return true;
            }
        }

        // Instructor can always delete.
        $discussion_manager = DiscussionManager::get_instance();
        return $discussion_manager->user_is_instructor( $user_id, (int) $discussion->course_id );
    }

    /**
     * Award points for creating a reply.
     *
     * @since 1.3.0
     *
     * @param int   $reply_id Reply ID.
     * @param array $data     Reply data.
     *
     * @return void
     */
    public function award_reply_points( int $reply_id, array $data ): void {
        if ( function_exists( 'tcp_gamification' ) ) {
            tcp_gamification()->award_points(
                $data['user_id'],
                'discussion_reply',
                $reply_id,
                3
            );
        }
    }

    // AJAX Handlers.

    /**
     * AJAX: Create reply.
     *
     * @since 1.3.0
     *
     * @return void
     */
    public function ajax_create_reply(): void {
        check_ajax_referer( 'tcp_community_nonce', 'nonce' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'Nicht angemeldet.', 'theme-course-pro' ) ) );
        }

        $data = array(
            'discussion_id' => isset( $_POST['discussion_id'] ) ? absint( $_POST['discussion_id'] ) : 0,
            'parent_id'     => isset( $_POST['parent_id'] ) ? absint( $_POST['parent_id'] ) : null,
            'user_id'       => get_current_user_id(),
            'content'       => isset( $_POST['content'] ) ? wp_kses_post( wp_unslash( $_POST['content'] ) ) : '',
        );

        $result = $this->create_reply( $data );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        $reply = $this->get_reply( $result, get_current_user_id() );
        wp_send_json_success( array( 'reply' => $reply ) );
    }

    /**
     * AJAX: Get replies.
     *
     * @since 1.3.0
     *
     * @return void
     */
    public function ajax_get_replies(): void {
        $discussion_id = isset( $_GET['discussion_id'] ) ? absint( $_GET['discussion_id'] ) : 0;

        if ( ! $discussion_id ) {
            wp_send_json_error( array( 'message' => __( 'Ungültige Diskussions-ID.', 'theme-course-pro' ) ) );
        }

        $args = array(
            'parent_id' => isset( $_GET['parent_id'] ) ? absint( $_GET['parent_id'] ) : null,
            'orderby'   => isset( $_GET['orderby'] ) ? sanitize_text_field( $_GET['orderby'] ) : 'created_at',
            'order'     => isset( $_GET['order'] ) ? sanitize_text_field( $_GET['order'] ) : 'ASC',
            'limit'     => isset( $_GET['limit'] ) ? absint( $_GET['limit'] ) : 50,
            'offset'    => isset( $_GET['offset'] ) ? absint( $_GET['offset'] ) : 0,
            'user_id'   => get_current_user_id(),
        );

        $result = $this->get_replies( $discussion_id, $args );
        wp_send_json_success( $result );
    }

    /**
     * AJAX: Update reply.
     *
     * @since 1.3.0
     *
     * @return void
     */
    public function ajax_update_reply(): void {
        check_ajax_referer( 'tcp_community_nonce', 'nonce' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'Nicht angemeldet.', 'theme-course-pro' ) ) );
        }

        $reply_id = isset( $_POST['reply_id'] ) ? absint( $_POST['reply_id'] ) : 0;
        
        $data = array();
        if ( isset( $_POST['content'] ) ) {
            $data['content'] = wp_kses_post( wp_unslash( $_POST['content'] ) );
        }

        $result = $this->update_reply( $reply_id, $data, get_current_user_id() );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        $reply = $this->get_reply( $reply_id, get_current_user_id() );
        wp_send_json_success( array( 'reply' => $reply ) );
    }

    /**
     * AJAX: Delete reply.
     *
     * @since 1.3.0
     *
     * @return void
     */
    public function ajax_delete_reply(): void {
        check_ajax_referer( 'tcp_community_nonce', 'nonce' );

        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'Nicht angemeldet.', 'theme-course-pro' ) ) );
        }

        $reply_id = isset( $_POST['reply_id'] ) ? absint( $_POST['reply_id'] ) : 0;

        $result = $this->delete_reply( $reply_id, get_current_user_id() );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        wp_send_json_success( array( 'message' => __( 'Antwort gelöscht.', 'theme-course-pro' ) ) );
    }
}

/**
 * Get comment manager instance.
 *
 * @since 1.3.0
 *
 * @return CommentManager
 */
function tcp_replies(): CommentManager {
    return CommentManager::get_instance();
}
