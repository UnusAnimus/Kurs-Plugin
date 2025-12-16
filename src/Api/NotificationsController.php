<?php
/**
 * Notifications REST API Controller
 *
 * Handles REST API endpoints for notifications.
 *
 * @package    ThemeCoursePro
 * @subpackage ThemeCoursePro/Api
 * @since      1.1.0
 */

namespace ThemeCoursePro\Api;

use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
use WP_Error;
use ThemeCoursePro\Notifications\NotificationManager;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Notifications Controller class.
 *
 * @since 1.1.0
 */
class NotificationsController extends RestController {

    /**
     * Resource name.
     *
     * @since 1.1.0
     * @var string
     */
    protected $rest_base = 'notifications';

    /**
     * Register routes.
     *
     * @since 1.1.0
     *
     * @return void
     */
    public function register_routes(): void {
        // List notifications.
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base,
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_notifications' ),
                    'permission_callback' => array( $this, 'check_any_auth' ),
                    'args'                => $this->get_collection_params(),
                ),
            )
        );

        // Get unread count.
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/unread-count',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_unread_count' ),
                    'permission_callback' => array( $this, 'check_any_auth' ),
                ),
            )
        );

        // Get single notification.
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/(?P<id>[\d]+)',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_notification' ),
                    'permission_callback' => array( $this, 'check_any_auth' ),
                    'args'                => array(
                        'id' => array(
                            'type'              => 'integer',
                            'required'          => true,
                            'sanitize_callback' => 'absint',
                        ),
                    ),
                ),
                array(
                    'methods'             => WP_REST_Server::DELETABLE,
                    'callback'            => array( $this, 'delete_notification' ),
                    'permission_callback' => array( $this, 'check_any_auth' ),
                    'args'                => array(
                        'id' => array(
                            'type'              => 'integer',
                            'required'          => true,
                            'sanitize_callback' => 'absint',
                        ),
                    ),
                ),
            )
        );

        // Mark notification as read.
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/(?P<id>[\d]+)/read',
            array(
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'mark_as_read' ),
                    'permission_callback' => array( $this, 'check_any_auth' ),
                    'args'                => array(
                        'id' => array(
                            'type'              => 'integer',
                            'required'          => true,
                            'sanitize_callback' => 'absint',
                        ),
                    ),
                ),
            )
        );

        // Mark all as read.
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/read-all',
            array(
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'mark_all_as_read' ),
                    'permission_callback' => array( $this, 'check_any_auth' ),
                ),
            )
        );

        // Get/Update preferences.
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/preferences',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_preferences' ),
                    'permission_callback' => array( $this, 'check_any_auth' ),
                ),
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'update_preferences' ),
                    'permission_callback' => array( $this, 'check_any_auth' ),
                    'args'                => array(
                        'email'  => array(
                            'type'              => 'object',
                            'description'       => __( 'E-Mail-Benachrichtigungseinstellungen.', 'theme-course-pro' ),
                            'sanitize_callback' => array( $this, 'sanitize_preferences_object' ),
                        ),
                        'in_app' => array(
                            'type'              => 'object',
                            'description'       => __( 'In-App-Benachrichtigungseinstellungen.', 'theme-course-pro' ),
                            'sanitize_callback' => array( $this, 'sanitize_preferences_object' ),
                        ),
                    ),
                ),
            )
        );

        // Get notification types.
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/types',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_notification_types' ),
                    'permission_callback' => '__return_true',
                ),
            )
        );
    }

    /**
     * Get notifications for current user.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response|WP_Error Response or error.
     */
    public function get_notifications( WP_REST_Request $request ) {
        $user_id    = get_current_user_id();
        $pagination = $this->get_pagination( $request );
        $unread     = $request->get_param( 'unread' );
        $type       = $request->get_param( 'type' );

        $manager = NotificationManager::get_instance();

        $args = array(
            'limit'  => $pagination['per_page'],
            'offset' => ( $pagination['page'] - 1 ) * $pagination['per_page'],
            'unread' => null !== $unread ? filter_var( $unread, FILTER_VALIDATE_BOOLEAN ) : null,
            'type'   => $type,
        );

        $notifications = $manager->get_user_notifications( $user_id, $args );

        // Format notifications.
        $formatted = array_map( array( $this, 'format_notification' ), $notifications );

        // Get total count for pagination.
        $total = $this->get_total_count( $user_id, $args );

        $response = $this->success( $formatted );
        $response = $this->add_pagination_headers( $response, $total, $pagination['per_page'], $pagination['page'] );

        return $response;
    }

    /**
     * Get unread notification count.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response Response.
     */
    public function get_unread_count( WP_REST_Request $request ) {
        $user_id = get_current_user_id();
        $manager = NotificationManager::get_instance();

        return $this->success( array(
            'count' => $manager->get_unread_count( $user_id ),
        ) );
    }

    /**
     * Get single notification.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response|WP_Error Response or error.
     */
    public function get_notification( WP_REST_Request $request ) {
        global $wpdb;

        $user_id         = get_current_user_id();
        $notification_id = $request->get_param( 'id' );

        $table = $wpdb->prefix . 'tcp_notifications';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $notification = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$table} WHERE id = %d AND user_id = %d",
                $notification_id,
                $user_id
            ),
            ARRAY_A
        );

        if ( ! $notification ) {
            return $this->error(
                'notification_not_found',
                __( 'Benachrichtigung nicht gefunden.', 'theme-course-pro' ),
                404
            );
        }

        $notification['data'] = json_decode( $notification['data'], true );

        return $this->success( $this->format_notification( $notification ) );
    }

    /**
     * Mark notification as read.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response|WP_Error Response or error.
     */
    public function mark_as_read( WP_REST_Request $request ) {
        $user_id         = get_current_user_id();
        $notification_id = $request->get_param( 'id' );
        $manager         = NotificationManager::get_instance();

        $result = $manager->mark_as_read( $notification_id, $user_id );

        if ( ! $result ) {
            return $this->error(
                'mark_read_failed',
                __( 'Konnte Benachrichtigung nicht als gelesen markieren.', 'theme-course-pro' ),
                400
            );
        }

        return $this->success( null, 200, __( 'Als gelesen markiert.', 'theme-course-pro' ) );
    }

    /**
     * Mark all notifications as read.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response Response.
     */
    public function mark_all_as_read( WP_REST_Request $request ) {
        $user_id = get_current_user_id();
        $manager = NotificationManager::get_instance();

        $count = $manager->mark_all_as_read( $user_id );

        return $this->success(
            array( 'updated' => $count ),
            200,
            sprintf(
                /* translators: %d: Number of notifications marked as read */
                __( '%d Benachrichtigungen als gelesen markiert.', 'theme-course-pro' ),
                $count
            )
        );
    }

    /**
     * Delete notification.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response|WP_Error Response or error.
     */
    public function delete_notification( WP_REST_Request $request ) {
        $user_id         = get_current_user_id();
        $notification_id = $request->get_param( 'id' );
        $manager         = NotificationManager::get_instance();

        $result = $manager->delete_notification( $notification_id, $user_id );

        if ( ! $result ) {
            return $this->error(
                'delete_failed',
                __( 'Konnte Benachrichtigung nicht löschen.', 'theme-course-pro' ),
                400
            );
        }

        return $this->success( null, 200, __( 'Benachrichtigung gelöscht.', 'theme-course-pro' ) );
    }

    /**
     * Get notification preferences.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response Response.
     */
    public function get_preferences( WP_REST_Request $request ) {
        $user_id = get_current_user_id();
        $manager = NotificationManager::get_instance();

        $preferences = $manager->get_user_preferences( $user_id );

        // Add labels for types.
        $types = $this->get_type_labels();
        
        return $this->success( array(
            'preferences' => $preferences,
            'types'       => $types,
        ) );
    }

    /**
     * Update notification preferences.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response|WP_Error Response or error.
     */
    public function update_preferences( WP_REST_Request $request ) {
        $user_id = get_current_user_id();
        $manager = NotificationManager::get_instance();

        $preferences = array();

        if ( $request->has_param( 'email' ) ) {
            $preferences['email'] = $request->get_param( 'email' );
        }

        if ( $request->has_param( 'in_app' ) ) {
            $preferences['in_app'] = $request->get_param( 'in_app' );
        }

        if ( empty( $preferences ) ) {
            return $this->error(
                'no_preferences',
                __( 'Keine Einstellungen angegeben.', 'theme-course-pro' ),
                400
            );
        }

        $result = $manager->update_user_preferences( $user_id, $preferences );

        if ( ! $result ) {
            return $this->error(
                'update_failed',
                __( 'Konnte Einstellungen nicht aktualisieren.', 'theme-course-pro' ),
                400
            );
        }

        return $this->success(
            $manager->get_user_preferences( $user_id ),
            200,
            __( 'Einstellungen aktualisiert.', 'theme-course-pro' )
        );
    }

    /**
     * Get notification types.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response Response.
     */
    public function get_notification_types( WP_REST_Request $request ) {
        return $this->success( $this->get_type_labels() );
    }

    /**
     * Format notification for response.
     *
     * @since 1.1.0
     *
     * @param array $notification Raw notification.
     *
     * @return array Formatted notification.
     */
    private function format_notification( array $notification ): array {
        $types = $this->get_type_labels();

        return array(
            'id'          => (int) $notification['id'],
            'type'        => $notification['type'],
            'type_label'  => $types[ $notification['type'] ]['label'] ?? $notification['type'],
            'icon'        => $types[ $notification['type'] ]['icon'] ?? 'bell',
            'data'        => $notification['data'],
            'message'     => $this->get_notification_message( $notification ),
            'created_at'  => $notification['created_at'],
            'created_ago' => human_time_diff( strtotime( $notification['created_at'] ), current_time( 'timestamp' ) ),
            'read'        => ! empty( $notification['read_at'] ),
            'read_at'     => $notification['read_at'],
        );
    }

    /**
     * Get notification message.
     *
     * @since 1.1.0
     *
     * @param array $notification Notification data.
     *
     * @return string Message.
     */
    private function get_notification_message( array $notification ): string {
        $data = $notification['data'] ?? array();
        $type = $notification['type'];

        $messages = array(
            'course_enrolled' => sprintf(
                /* translators: %s: Course name */
                __( 'Du bist im Kurs "%s" eingeschrieben.', 'theme-course-pro' ),
                $data['course_name'] ?? ''
            ),
            'course_completed' => sprintf(
                /* translators: %s: Course name */
                __( 'Du hast den Kurs "%s" abgeschlossen!', 'theme-course-pro' ),
                $data['course_name'] ?? ''
            ),
            'lesson_completed' => sprintf(
                /* translators: %s: Lesson name */
                __( 'Lektion "%s" abgeschlossen.', 'theme-course-pro' ),
                $data['lesson_name'] ?? ''
            ),
            'quiz_passed' => sprintf(
                /* translators: 1: Quiz name, 2: Score */
                __( 'Quiz "%1$s" bestanden mit %2$d%%!', 'theme-course-pro' ),
                $data['quiz_name'] ?? '',
                $data['score'] ?? 0
            ),
            'quiz_failed' => sprintf(
                /* translators: 1: Quiz name, 2: Score */
                __( 'Quiz "%1$s" nicht bestanden (%2$d%%). Versuch es erneut!', 'theme-course-pro' ),
                $data['quiz_name'] ?? '',
                $data['score'] ?? 0
            ),
            'badge_earned' => sprintf(
                /* translators: %s: Badge name */
                __( 'Neues Abzeichen verdient: %s', 'theme-course-pro' ),
                $data['badge_name'] ?? ''
            ),
            'level_up' => sprintf(
                /* translators: %d: Level number */
                __( 'Level Up! Du bist jetzt Level %d.', 'theme-course-pro' ),
                $data['new_level'] ?? 1
            ),
            'certificate_earned' => sprintf(
                /* translators: %s: Course name */
                __( 'Zertifikat für "%s" erhalten!', 'theme-course-pro' ),
                $data['course_name'] ?? ''
            ),
            'course_reminder' => sprintf(
                /* translators: %s: Course name */
                __( 'Setze deinen Kurs "%s" fort!', 'theme-course-pro' ),
                $data['course_name'] ?? ''
            ),
        );

        return $messages[ $type ] ?? __( 'Neue Benachrichtigung', 'theme-course-pro' );
    }

    /**
     * Get type labels.
     *
     * @since 1.1.0
     *
     * @return array Type labels with icons.
     */
    private function get_type_labels(): array {
        return array(
            'course_enrolled' => array(
                'label' => __( 'Kurseinschreibung', 'theme-course-pro' ),
                'icon'  => 'book-open',
            ),
            'course_completed' => array(
                'label' => __( 'Kurs abgeschlossen', 'theme-course-pro' ),
                'icon'  => 'check-circle',
            ),
            'lesson_completed' => array(
                'label' => __( 'Lektion abgeschlossen', 'theme-course-pro' ),
                'icon'  => 'check',
            ),
            'quiz_passed' => array(
                'label' => __( 'Quiz bestanden', 'theme-course-pro' ),
                'icon'  => 'award',
            ),
            'quiz_failed' => array(
                'label' => __( 'Quiz nicht bestanden', 'theme-course-pro' ),
                'icon'  => 'x-circle',
            ),
            'certificate_earned' => array(
                'label' => __( 'Zertifikat erhalten', 'theme-course-pro' ),
                'icon'  => 'file-text',
            ),
            'badge_earned' => array(
                'label' => __( 'Abzeichen verdient', 'theme-course-pro' ),
                'icon'  => 'star',
            ),
            'level_up' => array(
                'label' => __( 'Level Up', 'theme-course-pro' ),
                'icon'  => 'trending-up',
            ),
            'streak_milestone' => array(
                'label' => __( 'Streak-Meilenstein', 'theme-course-pro' ),
                'icon'  => 'zap',
            ),
            'course_reminder' => array(
                'label' => __( 'Kurserinnerung', 'theme-course-pro' ),
                'icon'  => 'clock',
            ),
            'new_lesson_available' => array(
                'label' => __( 'Neue Lektion verfügbar', 'theme-course-pro' ),
                'icon'  => 'plus-circle',
            ),
            'instructor_message' => array(
                'label' => __( 'Nachricht vom Instructor', 'theme-course-pro' ),
                'icon'  => 'message-circle',
            ),
            'review_received' => array(
                'label' => __( 'Neue Bewertung', 'theme-course-pro' ),
                'icon'  => 'message-square',
            ),
        );
    }

    /**
     * Get total notification count.
     *
     * @since 1.1.0
     *
     * @param int   $user_id User ID.
     * @param array $args    Query args.
     *
     * @return int Total count.
     */
    private function get_total_count( int $user_id, array $args ): int {
        global $wpdb;

        $table = $wpdb->prefix . 'tcp_notifications';

        $sql = $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE user_id = %d",
            $user_id
        );

        if ( null !== $args['unread'] ) {
            if ( $args['unread'] ) {
                $sql .= ' AND read_at IS NULL';
            } else {
                $sql .= ' AND read_at IS NOT NULL';
            }
        }

        if ( null !== $args['type'] ) {
            $sql .= $wpdb->prepare( ' AND type = %s', $args['type'] );
        }

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        return (int) $wpdb->get_var( $sql );
    }

    /**
     * Sanitize preferences object.
     *
     * @since 1.1.0
     *
     * @param mixed $value Value to sanitize.
     *
     * @return array Sanitized array.
     */
    public function sanitize_preferences_object( $value ): array {
        if ( ! is_array( $value ) ) {
            return array();
        }

        $sanitized = array();
        $valid_types = array_keys( NotificationManager::TYPES );

        foreach ( $value as $type => $enabled ) {
            if ( in_array( $type, $valid_types, true ) ) {
                $sanitized[ $type ] = filter_var( $enabled, FILTER_VALIDATE_BOOLEAN );
            }
        }

        return $sanitized;
    }

    /**
     * Get collection parameters.
     *
     * @since 1.1.0
     *
     * @return array Parameters.
     */
    protected function get_collection_params(): array {
        return array(
            'page'     => array(
                'description'       => __( 'Aktuelle Seite.', 'theme-course-pro' ),
                'type'              => 'integer',
                'default'           => 1,
                'minimum'           => 1,
                'sanitize_callback' => 'absint',
            ),
            'per_page' => array(
                'description'       => __( 'Einträge pro Seite.', 'theme-course-pro' ),
                'type'              => 'integer',
                'default'           => 20,
                'minimum'           => 1,
                'maximum'           => 100,
                'sanitize_callback' => 'absint',
            ),
            'unread'   => array(
                'description'       => __( 'Nur ungelesene anzeigen.', 'theme-course-pro' ),
                'type'              => 'boolean',
                'default'           => null,
                'sanitize_callback' => 'rest_sanitize_boolean',
            ),
            'type'     => array(
                'description'       => __( 'Nach Typ filtern.', 'theme-course-pro' ),
                'type'              => 'string',
                'enum'              => array_keys( NotificationManager::TYPES ),
                'sanitize_callback' => 'sanitize_text_field',
            ),
        );
    }
}
