<?php
/**
 * Notification System
 *
 * Handles email and in-app notifications for course events.
 *
 * @package    ThemeCoursePro
 * @subpackage ThemeCoursePro/Notifications
 * @since      1.1.0
 */

namespace ThemeCoursePro\Notifications;

use WP_User;
use WP_Error;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Notification Manager class.
 *
 * @since 1.1.0
 */
class NotificationManager {

    /**
     * Singleton instance.
     *
     * @var NotificationManager|null
     */
    private static ?NotificationManager $instance = null;

    /**
     * Notification types.
     *
     * @var array
     */
    public const TYPES = array(
        'course_enrolled'      => 'course_enrolled',
        'course_completed'     => 'course_completed',
        'lesson_completed'     => 'lesson_completed',
        'quiz_passed'          => 'quiz_passed',
        'quiz_failed'          => 'quiz_failed',
        'certificate_earned'   => 'certificate_earned',
        'badge_earned'         => 'badge_earned',
        'level_up'             => 'level_up',
        'streak_milestone'     => 'streak_milestone',
        'course_reminder'      => 'course_reminder',
        'new_lesson_available' => 'new_lesson_available',
        'instructor_message'   => 'instructor_message',
        'review_received'      => 'review_received',
        // Community notifications (v1.3.0)
        'discussion_reply'     => 'discussion_reply',
        'discussion_mention'   => 'discussion_mention',
        'discussion_best_answer' => 'discussion_best_answer',
        'discussion_like'      => 'discussion_like',
    );

    /**
     * Get singleton instance.
     *
     * @since 1.1.0
     *
     * @return NotificationManager
     */
    public static function get_instance(): NotificationManager {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor.
     *
     * @since 1.1.0
     */
    private function __construct() {
        $this->init_hooks();
    }

    /**
     * Initialize hooks.
     *
     * @since 1.1.0
     *
     * @return void
     */
    private function init_hooks(): void {
        // Course events.
        add_action( 'tcp_user_enrolled', array( $this, 'on_course_enrolled' ), 10, 2 );
        add_action( 'tcp_course_completed', array( $this, 'on_course_completed' ), 10, 2 );
        add_action( 'tcp_lesson_completed', array( $this, 'on_lesson_completed' ), 10, 3 );
        
        // Quiz events.
        add_action( 'tcp_quiz_passed', array( $this, 'on_quiz_passed' ), 10, 3 );
        add_action( 'tcp_quiz_failed', array( $this, 'on_quiz_failed' ), 10, 3 );
        
        // Gamification events.
        add_action( 'tcp_badge_earned', array( $this, 'on_badge_earned' ), 10, 2 );
        add_action( 'tcp_level_up', array( $this, 'on_level_up' ), 10, 2 );
        add_action( 'tcp_certificate_earned', array( $this, 'on_certificate_earned' ), 10, 2 );

        // Cron for reminders.
        add_action( 'tcp_send_course_reminders', array( $this, 'send_course_reminders' ) );
        
        // Schedule cron if not scheduled.
        if ( ! wp_next_scheduled( 'tcp_send_course_reminders' ) ) {
            wp_schedule_event( time(), 'daily', 'tcp_send_course_reminders' );
        }
    }

    /**
     * Send notification.
     *
     * @since 1.1.0
     *
     * @param int    $user_id User ID.
     * @param string $type    Notification type.
     * @param array  $data    Notification data.
     * @param array  $options Notification options.
     *
     * @return bool|WP_Error True on success, WP_Error on failure.
     */
    public function send( int $user_id, string $type, array $data = array(), array $options = array() ) {
        // Validate type.
        if ( ! isset( self::TYPES[ $type ] ) ) {
            return new WP_Error( 'invalid_type', __( 'Ungültiger Benachrichtigungstyp.', 'theme-course-pro' ) );
        }

        // Get user.
        $user = get_user_by( 'ID', $user_id );
        if ( ! $user ) {
            return new WP_Error( 'invalid_user', __( 'Benutzer nicht gefunden.', 'theme-course-pro' ) );
        }

        // Check user preferences.
        $preferences = $this->get_user_preferences( $user_id );
        
        // Prepare notification data.
        $notification = array(
            'user_id'    => $user_id,
            'type'       => $type,
            'data'       => $data,
            'created_at' => current_time( 'mysql' ),
            'read'       => false,
        );

        // Save in-app notification.
        if ( $preferences['in_app'][ $type ] ?? true ) {
            $this->save_notification( $notification );
        }

        // Send email notification.
        if ( ( $preferences['email'][ $type ] ?? true ) && ( $options['send_email'] ?? true ) ) {
            $this->send_email( $user, $type, $data );
        }

        /**
         * Fires after a notification is sent.
         *
         * @since 1.1.0
         *
         * @param int    $user_id      User ID.
         * @param string $type         Notification type.
         * @param array  $data         Notification data.
         * @param array  $notification The notification array.
         */
        do_action( 'tcp_notification_sent', $user_id, $type, $data, $notification );

        return true;
    }

    /**
     * Save in-app notification.
     *
     * @since 1.1.0
     *
     * @param array $notification Notification data.
     *
     * @return int|false Notification ID or false.
     */
    private function save_notification( array $notification ) {
        global $wpdb;

        $table = $wpdb->prefix . 'tcp_notifications';

        // Check if table exists, create if not.
        $this->maybe_create_table();

        $result = $wpdb->insert(
            $table,
            array(
                'user_id'    => $notification['user_id'],
                'type'       => $notification['type'],
                'data'       => wp_json_encode( $notification['data'] ),
                'created_at' => $notification['created_at'],
                'read_at'    => null,
            ),
            array( '%d', '%s', '%s', '%s', '%s' )
        );

        return $result ? $wpdb->insert_id : false;
    }

    /**
     * Send email notification.
     *
     * @since 1.1.0
     *
     * @param WP_User $user User object.
     * @param string  $type Notification type.
     * @param array   $data Notification data.
     *
     * @return bool Whether email was sent.
     */
    private function send_email( WP_User $user, string $type, array $data ): bool {
        $template = $this->get_email_template( $type, $data, $user );
        
        if ( ! $template ) {
            return false;
        }

        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_bloginfo( 'name' ) . ' <' . get_option( 'admin_email' ) . '>',
        );

        /**
         * Filter email headers.
         *
         * @since 1.1.0
         *
         * @param array   $headers Email headers.
         * @param string  $type    Notification type.
         * @param WP_User $user    User object.
         */
        $headers = apply_filters( 'tcp_notification_email_headers', $headers, $type, $user );

        return wp_mail(
            $user->user_email,
            $template['subject'],
            $template['body'],
            $headers
        );
    }

    /**
     * Get email template.
     *
     * @since 1.1.0
     *
     * @param string  $type Notification type.
     * @param array   $data Notification data.
     * @param WP_User $user User object.
     *
     * @return array|null Template with subject and body.
     */
    private function get_email_template( string $type, array $data, WP_User $user ): ?array {
        $site_name   = get_bloginfo( 'name' );
        $user_name   = $user->display_name;
        $course_name = $data['course_name'] ?? '';
        
        $templates = array(
            'course_enrolled' => array(
                'subject' => sprintf(
                    /* translators: %s: Course name */
                    __( 'Willkommen zum Kurs: %s', 'theme-course-pro' ),
                    $course_name
                ),
                'body' => $this->render_template( 'emails/course-enrolled', array(
                    'user'        => $user,
                    'course_name' => $course_name,
                    'course_url'  => $data['course_url'] ?? '',
                    'site_name'   => $site_name,
                ) ),
            ),
            'course_completed' => array(
                'subject' => sprintf(
                    /* translators: %s: Course name */
                    __( '🎉 Gratulation! Du hast "%s" abgeschlossen!', 'theme-course-pro' ),
                    $course_name
                ),
                'body' => $this->render_template( 'emails/course-completed', array(
                    'user'            => $user,
                    'course_name'     => $course_name,
                    'completion_date' => $data['completion_date'] ?? current_time( 'mysql' ),
                    'certificate_url' => $data['certificate_url'] ?? '',
                    'site_name'       => $site_name,
                ) ),
            ),
            'quiz_passed' => array(
                'subject' => sprintf(
                    /* translators: %s: Quiz name */
                    __( '✅ Quiz bestanden: %s', 'theme-course-pro' ),
                    $data['quiz_name'] ?? ''
                ),
                'body' => $this->render_template( 'emails/quiz-passed', array(
                    'user'      => $user,
                    'quiz_name' => $data['quiz_name'] ?? '',
                    'score'     => $data['score'] ?? 0,
                    'max_score' => $data['max_score'] ?? 100,
                    'site_name' => $site_name,
                ) ),
            ),
            'quiz_failed' => array(
                'subject' => sprintf(
                    /* translators: %s: Quiz name */
                    __( 'Quiz nicht bestanden: %s - Versuch es erneut!', 'theme-course-pro' ),
                    $data['quiz_name'] ?? ''
                ),
                'body' => $this->render_template( 'emails/quiz-failed', array(
                    'user'       => $user,
                    'quiz_name'  => $data['quiz_name'] ?? '',
                    'score'      => $data['score'] ?? 0,
                    'pass_score' => $data['pass_score'] ?? 70,
                    'retry_url'  => $data['retry_url'] ?? '',
                    'site_name'  => $site_name,
                ) ),
            ),
            'badge_earned' => array(
                'subject' => sprintf(
                    /* translators: %s: Badge name */
                    __( '🏆 Neues Abzeichen verdient: %s', 'theme-course-pro' ),
                    $data['badge_name'] ?? ''
                ),
                'body' => $this->render_template( 'emails/badge-earned', array(
                    'user'        => $user,
                    'badge_name'  => $data['badge_name'] ?? '',
                    'badge_image' => $data['badge_image'] ?? '',
                    'site_name'   => $site_name,
                ) ),
            ),
            'level_up' => array(
                'subject' => sprintf(
                    /* translators: %d: Level number */
                    __( '⬆️ Level Up! Du bist jetzt Level %d', 'theme-course-pro' ),
                    $data['new_level'] ?? 1
                ),
                'body' => $this->render_template( 'emails/level-up', array(
                    'user'       => $user,
                    'new_level'  => $data['new_level'] ?? 1,
                    'old_level'  => $data['old_level'] ?? 0,
                    'points'     => $data['points'] ?? 0,
                    'site_name'  => $site_name,
                ) ),
            ),
            'certificate_earned' => array(
                'subject' => sprintf(
                    /* translators: %s: Course name */
                    __( '📜 Dein Zertifikat für "%s"', 'theme-course-pro' ),
                    $course_name
                ),
                'body' => $this->render_template( 'emails/certificate-earned', array(
                    'user'            => $user,
                    'course_name'     => $course_name,
                    'certificate_url' => $data['certificate_url'] ?? '',
                    'site_name'       => $site_name,
                ) ),
            ),
            'course_reminder' => array(
                'subject' => sprintf(
                    /* translators: %s: Course name */
                    __( 'Setze deinen Kurs fort: %s', 'theme-course-pro' ),
                    $course_name
                ),
                'body' => $this->render_template( 'emails/course-reminder', array(
                    'user'         => $user,
                    'course_name'  => $course_name,
                    'course_url'   => $data['course_url'] ?? '',
                    'progress'     => $data['progress'] ?? 0,
                    'last_access'  => $data['last_access'] ?? '',
                    'site_name'    => $site_name,
                ) ),
            ),
            // Community notifications (v1.3.0)
            'discussion_reply' => array(
                'subject' => sprintf(
                    /* translators: %s: Discussion title */
                    __( '💬 Neue Antwort in: %s', 'theme-course-pro' ),
                    $data['discussion_title'] ?? ''
                ),
                'body' => $this->render_template( 'emails/discussion-reply', array(
                    'user'             => $user,
                    'discussion_title' => $data['discussion_title'] ?? '',
                    'discussion_url'   => $data['discussion_url'] ?? '',
                    'reply_author'     => $data['reply_author'] ?? '',
                    'reply_preview'    => $data['reply_preview'] ?? '',
                    'site_name'        => $site_name,
                ) ),
            ),
            'discussion_mention' => array(
                'subject' => sprintf(
                    /* translators: %s: Author name */
                    __( '📣 %s hat dich erwähnt', 'theme-course-pro' ),
                    $data['author_name'] ?? ''
                ),
                'body' => $this->render_template( 'emails/discussion-mention', array(
                    'user'             => $user,
                    'author_name'      => $data['author_name'] ?? '',
                    'discussion_title' => $data['discussion_title'] ?? '',
                    'discussion_url'   => $data['discussion_url'] ?? '',
                    'content_preview'  => $data['content_preview'] ?? '',
                    'site_name'        => $site_name,
                ) ),
            ),
            'discussion_best_answer' => array(
                'subject' => sprintf(
                    /* translators: %s: Discussion title */
                    __( '✅ Deine Antwort wurde als beste Antwort markiert: %s', 'theme-course-pro' ),
                    $data['discussion_title'] ?? ''
                ),
                'body' => $this->render_template( 'emails/discussion-best-answer', array(
                    'user'             => $user,
                    'discussion_title' => $data['discussion_title'] ?? '',
                    'discussion_url'   => $data['discussion_url'] ?? '',
                    'points_earned'    => $data['points_earned'] ?? 25,
                    'site_name'        => $site_name,
                ) ),
            ),
            'discussion_like' => array(
                'subject' => sprintf(
                    /* translators: %s: Liker name */
                    __( '❤️ %s hat deinen Beitrag geliked', 'theme-course-pro' ),
                    $data['liker_name'] ?? ''
                ),
                'body' => $this->render_template( 'emails/discussion-like', array(
                    'user'           => $user,
                    'liker_name'     => $data['liker_name'] ?? '',
                    'content_type'   => $data['content_type'] ?? 'discussion',
                    'discussion_url' => $data['discussion_url'] ?? '',
                    'site_name'      => $site_name,
                ) ),
            ),
        );

        /**
         * Filter email templates.
         *
         * @since 1.1.0
         *
         * @param array   $templates All templates.
         * @param string  $type      Notification type.
         * @param array   $data      Notification data.
         * @param WP_User $user      User object.
         */
        $templates = apply_filters( 'tcp_notification_email_templates', $templates, $type, $data, $user );

        return $templates[ $type ] ?? null;
    }

    /**
     * Render email template.
     *
     * @since 1.1.0
     *
     * @param string $template Template name.
     * @param array  $vars     Template variables.
     *
     * @return string Rendered template.
     */
    private function render_template( string $template, array $vars ): string {
        $template_path = TCP_PLUGIN_DIR . 'templates/' . $template . '.php';
        
        // Check for theme override.
        $theme_template = locate_template( 'theme-course-pro/' . $template . '.php' );
        if ( $theme_template ) {
            $template_path = $theme_template;
        }

        if ( ! file_exists( $template_path ) ) {
            // Fallback to generic template.
            return $this->render_generic_template( $vars );
        }

        // Extract variables.
        extract( $vars ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract

        // Start output buffering.
        ob_start();
        include $template_path;
        return ob_get_clean();
    }

    /**
     * Render generic email template.
     *
     * @since 1.1.0
     *
     * @param array $vars Template variables.
     *
     * @return string Rendered template.
     */
    private function render_generic_template( array $vars ): string {
        $user_name = $vars['user']->display_name ?? '';
        $site_name = $vars['site_name'] ?? get_bloginfo( 'name' );
        $site_url  = home_url();

        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
        </head>
        <body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 10px 10px 0 0; text-align: center;">
                <h1 style="color: #fff; margin: 0; font-size: 24px;"><?php echo esc_html( $site_name ); ?></h1>
            </div>
            <div style="background: #fff; padding: 30px; border: 1px solid #e0e0e0; border-top: none;">
                <p>Hallo <?php echo esc_html( $user_name ); ?>,</p>
                <?php if ( isset( $vars['course_name'] ) ) : ?>
                    <p><strong>Kurs:</strong> <?php echo esc_html( $vars['course_name'] ); ?></p>
                <?php endif; ?>
                <?php if ( isset( $vars['badge_name'] ) ) : ?>
                    <p><strong>Abzeichen:</strong> <?php echo esc_html( $vars['badge_name'] ); ?></p>
                <?php endif; ?>
                <?php if ( isset( $vars['quiz_name'] ) ) : ?>
                    <p><strong>Quiz:</strong> <?php echo esc_html( $vars['quiz_name'] ); ?></p>
                <?php endif; ?>
                <?php if ( isset( $vars['new_level'] ) ) : ?>
                    <p><strong>Neues Level:</strong> <?php echo esc_html( $vars['new_level'] ); ?></p>
                <?php endif; ?>
            </div>
            <div style="background: #f5f5f5; padding: 20px; border-radius: 0 0 10px 10px; text-align: center; font-size: 12px; color: #666;">
                <p>&copy; <?php echo esc_html( date( 'Y' ) ); ?> <?php echo esc_html( $site_name ); ?></p>
                <p><a href="<?php echo esc_url( $site_url ); ?>" style="color: #667eea;"><?php echo esc_html( $site_url ); ?></a></p>
            </div>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }

    /**
     * Get user notification preferences.
     *
     * @since 1.1.0
     *
     * @param int $user_id User ID.
     *
     * @return array User preferences.
     */
    public function get_user_preferences( int $user_id ): array {
        $defaults = array(
            'email'  => array_fill_keys( array_keys( self::TYPES ), true ),
            'in_app' => array_fill_keys( array_keys( self::TYPES ), true ),
        );

        $preferences = get_user_meta( $user_id, 'tcp_notification_preferences', true );
        
        if ( ! is_array( $preferences ) ) {
            return $defaults;
        }

        return wp_parse_args( $preferences, $defaults );
    }

    /**
     * Update user notification preferences.
     *
     * @since 1.1.0
     *
     * @param int   $user_id     User ID.
     * @param array $preferences New preferences.
     *
     * @return bool True on success.
     */
    public function update_user_preferences( int $user_id, array $preferences ): bool {
        $current = $this->get_user_preferences( $user_id );
        $updated = wp_parse_args( $preferences, $current );

        return (bool) update_user_meta( $user_id, 'tcp_notification_preferences', $updated );
    }

    /**
     * Get user notifications.
     *
     * @since 1.1.0
     *
     * @param int   $user_id User ID.
     * @param array $args    Query args.
     *
     * @return array Notifications.
     */
    public function get_user_notifications( int $user_id, array $args = array() ): array {
        global $wpdb;

        $defaults = array(
            'limit'  => 20,
            'offset' => 0,
            'unread' => null,
            'type'   => null,
        );

        $args  = wp_parse_args( $args, $defaults );
        $table = $wpdb->prefix . 'tcp_notifications';

        // Build query.
        $sql = $wpdb->prepare(
            "SELECT * FROM {$table} WHERE user_id = %d",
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

        $sql .= ' ORDER BY created_at DESC';
        $sql .= $wpdb->prepare( ' LIMIT %d OFFSET %d', $args['limit'], $args['offset'] );

        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        $results = $wpdb->get_results( $sql, ARRAY_A );

        // Decode JSON data.
        foreach ( $results as &$notification ) {
            $notification['data'] = json_decode( $notification['data'], true );
        }

        return $results;
    }

    /**
     * Get unread notification count.
     *
     * @since 1.1.0
     *
     * @param int $user_id User ID.
     *
     * @return int Unread count.
     */
    public function get_unread_count( int $user_id ): int {
        global $wpdb;

        $table = $wpdb->prefix . 'tcp_notifications';

        return (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE user_id = %d AND read_at IS NULL",
                $user_id
            )
        );
    }

    /**
     * Mark notification as read.
     *
     * @since 1.1.0
     *
     * @param int $notification_id Notification ID.
     * @param int $user_id         User ID.
     *
     * @return bool True on success.
     */
    public function mark_as_read( int $notification_id, int $user_id ): bool {
        global $wpdb;

        $table = $wpdb->prefix . 'tcp_notifications';

        return (bool) $wpdb->update(
            $table,
            array( 'read_at' => current_time( 'mysql' ) ),
            array(
                'id'      => $notification_id,
                'user_id' => $user_id,
            ),
            array( '%s' ),
            array( '%d', '%d' )
        );
    }

    /**
     * Mark all notifications as read.
     *
     * @since 1.1.0
     *
     * @param int $user_id User ID.
     *
     * @return int Number of updated rows.
     */
    public function mark_all_as_read( int $user_id ): int {
        global $wpdb;

        $table = $wpdb->prefix . 'tcp_notifications';

        return (int) $wpdb->update(
            $table,
            array( 'read_at' => current_time( 'mysql' ) ),
            array(
                'user_id' => $user_id,
                'read_at' => null,
            ),
            array( '%s' ),
            array( '%d', '%s' )
        );
    }

    /**
     * Delete notification.
     *
     * @since 1.1.0
     *
     * @param int $notification_id Notification ID.
     * @param int $user_id         User ID.
     *
     * @return bool True on success.
     */
    public function delete_notification( int $notification_id, int $user_id ): bool {
        global $wpdb;

        $table = $wpdb->prefix . 'tcp_notifications';

        return (bool) $wpdb->delete(
            $table,
            array(
                'id'      => $notification_id,
                'user_id' => $user_id,
            ),
            array( '%d', '%d' )
        );
    }

    /**
     * Maybe create notifications table.
     *
     * @since 1.1.0
     *
     * @return void
     */
    private function maybe_create_table(): void {
        global $wpdb;

        $table           = $wpdb->prefix . 'tcp_notifications';
        $charset_collate = $wpdb->get_charset_collate();

        // Check if table exists.
        if ( $wpdb->get_var( "SHOW TABLES LIKE '{$table}'" ) === $table ) {
            return;
        }

        $sql = "CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            type varchar(50) NOT NULL,
            data longtext,
            created_at datetime NOT NULL,
            read_at datetime DEFAULT NULL,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY type (type),
            KEY created_at (created_at),
            KEY read_status (user_id, read_at)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    // Event handlers.

    /**
     * Handle course enrollment.
     *
     * @since 1.1.0
     *
     * @param int $user_id   User ID.
     * @param int $course_id Course ID.
     */
    public function on_course_enrolled( int $user_id, int $course_id ): void {
        $this->send( $user_id, 'course_enrolled', array(
            'course_id'   => $course_id,
            'course_name' => get_the_title( $course_id ),
            'course_url'  => get_permalink( $course_id ),
        ) );
    }

    /**
     * Handle course completion.
     *
     * @since 1.1.0
     *
     * @param int $user_id   User ID.
     * @param int $course_id Course ID.
     */
    public function on_course_completed( int $user_id, int $course_id ): void {
        $this->send( $user_id, 'course_completed', array(
            'course_id'       => $course_id,
            'course_name'     => get_the_title( $course_id ),
            'completion_date' => current_time( 'mysql' ),
        ) );
    }

    /**
     * Handle lesson completion.
     *
     * @since 1.1.0
     *
     * @param int $user_id   User ID.
     * @param int $course_id Course ID.
     * @param int $lesson_id Lesson ID.
     */
    public function on_lesson_completed( int $user_id, int $course_id, int $lesson_id ): void {
        $this->send( $user_id, 'lesson_completed', array(
            'course_id'   => $course_id,
            'course_name' => get_the_title( $course_id ),
            'lesson_id'   => $lesson_id,
            'lesson_name' => get_the_title( $lesson_id ),
        ) );
    }

    /**
     * Handle quiz passed.
     *
     * @since 1.1.0
     *
     * @param int   $user_id User ID.
     * @param int   $quiz_id Quiz ID.
     * @param float $score   Score percentage.
     */
    public function on_quiz_passed( int $user_id, int $quiz_id, float $score ): void {
        $this->send( $user_id, 'quiz_passed', array(
            'quiz_id'   => $quiz_id,
            'quiz_name' => get_the_title( $quiz_id ),
            'score'     => $score,
            'max_score' => 100,
        ) );
    }

    /**
     * Handle quiz failed.
     *
     * @since 1.1.0
     *
     * @param int   $user_id User ID.
     * @param int   $quiz_id Quiz ID.
     * @param float $score   Score percentage.
     */
    public function on_quiz_failed( int $user_id, int $quiz_id, float $score ): void {
        $this->send( $user_id, 'quiz_failed', array(
            'quiz_id'    => $quiz_id,
            'quiz_name'  => get_the_title( $quiz_id ),
            'score'      => $score,
            'pass_score' => get_post_meta( $quiz_id, '_tcp_pass_percentage', true ) ?: 70,
            'retry_url'  => get_permalink( $quiz_id ),
        ) );
    }

    /**
     * Handle badge earned.
     *
     * @since 1.1.0
     *
     * @param int $user_id  User ID.
     * @param int $badge_id Badge ID.
     */
    public function on_badge_earned( int $user_id, int $badge_id ): void {
        $badge = get_post( $badge_id );
        
        $this->send( $user_id, 'badge_earned', array(
            'badge_id'    => $badge_id,
            'badge_name'  => $badge->post_title ?? __( 'Neues Abzeichen', 'theme-course-pro' ),
            'badge_image' => get_the_post_thumbnail_url( $badge_id, 'thumbnail' ),
        ) );
    }

    /**
     * Handle level up.
     *
     * @since 1.1.0
     *
     * @param int $user_id   User ID.
     * @param int $new_level New level.
     */
    public function on_level_up( int $user_id, int $new_level ): void {
        $this->send( $user_id, 'level_up', array(
            'new_level' => $new_level,
            'old_level' => $new_level - 1,
            'points'    => get_user_meta( $user_id, '_tcp_total_points', true ) ?: 0,
        ) );
    }

    /**
     * Handle certificate earned.
     *
     * @since 1.1.0
     *
     * @param int $user_id        User ID.
     * @param int $certificate_id Certificate ID.
     */
    public function on_certificate_earned( int $user_id, int $certificate_id ): void {
        $course_id = get_post_meta( $certificate_id, '_tcp_course_id', true );
        
        $this->send( $user_id, 'certificate_earned', array(
            'certificate_id'  => $certificate_id,
            'course_id'       => $course_id,
            'course_name'     => $course_id ? get_the_title( $course_id ) : '',
            'certificate_url' => get_permalink( $certificate_id ),
        ) );
    }

    /**
     * Send course reminders for inactive users.
     *
     * @since 1.1.0
     */
    public function send_course_reminders(): void {
        global $wpdb;

        // Get users with incomplete courses who haven't accessed in 7 days.
        $table = $wpdb->prefix . 'tcp_course_progress';
        
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $inactive = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT DISTINCT user_id, course_id, progress, last_access 
                 FROM {$table} 
                 WHERE progress < 100 
                 AND last_access < %s 
                 AND last_access > %s",
                date( 'Y-m-d H:i:s', strtotime( '-7 days' ) ),
                date( 'Y-m-d H:i:s', strtotime( '-30 days' ) )
            )
        );

        foreach ( $inactive as $row ) {
            $this->send( (int) $row->user_id, 'course_reminder', array(
                'course_id'   => (int) $row->course_id,
                'course_name' => get_the_title( $row->course_id ),
                'course_url'  => get_permalink( $row->course_id ),
                'progress'    => (float) $row->progress,
                'last_access' => $row->last_access,
            ) );
        }
    }
}

/**
 * Get notification manager instance.
 *
 * @since 1.1.0
 *
 * @return NotificationManager
 */
function tcp_notifications(): NotificationManager {
    return NotificationManager::get_instance();
}

// Auto-initialize.
add_action( 'plugins_loaded', 'ThemeCoursePro\\Notifications\\tcp_notifications', 10 );
