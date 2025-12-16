<?php
/**
 * Live Sessions System
 * 
 * Webinare, Live-Unterricht und Video-Konferenzen
 *
 * @package Theme_Course_Pro
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class TCP_Live_Sessions {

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
        // Register post type
        add_action('init', array($this, 'register_post_type'));
        
        // Meta boxes
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post', array($this, 'save_meta_boxes'), 10, 2);
        
        // Admin columns
        add_filter('manage_tcp_session_posts_columns', array($this, 'admin_columns'));
        add_action('manage_tcp_session_posts_custom_column', array($this, 'admin_column_content'), 10, 2);
        
        // Shortcodes
        add_shortcode('tcp_live_sessions', array($this, 'shortcode_sessions_list'));
        add_shortcode('tcp_session', array($this, 'shortcode_single_session'));
        add_shortcode('tcp_upcoming_sessions', array($this, 'shortcode_upcoming'));
        
        // AJAX handlers
        add_action('wp_ajax_tcp_register_session', array($this, 'ajax_register_session'));
        add_action('wp_ajax_tcp_cancel_registration', array($this, 'ajax_cancel_registration'));
        add_action('wp_ajax_tcp_start_session', array($this, 'ajax_start_session'));
        add_action('wp_ajax_tcp_end_session', array($this, 'ajax_end_session'));
        add_action('wp_ajax_tcp_get_session_chat', array($this, 'ajax_get_chat'));
        add_action('wp_ajax_tcp_send_chat_message', array($this, 'ajax_send_message'));
        add_action('wp_ajax_tcp_session_attendance', array($this, 'ajax_mark_attendance'));
        
        // Cron for reminders
        add_action('tcp_session_reminder', array($this, 'send_session_reminders'));
        add_action('init', array($this, 'schedule_reminders'));
        
        // Admin menu wird über TCP_Admin_Menu registriert
        
        // Enqueue scripts
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    /**
     * Register Live Session post type
     */
    public function register_post_type() {
        $labels = array(
            'name'               => __('Live Sessions', 'theme-course-pro'),
            'singular_name'      => __('Live Session', 'theme-course-pro'),
            'menu_name'          => __('Live Sessions', 'theme-course-pro'),
            'add_new'            => __('Neue Session', 'theme-course-pro'),
            'add_new_item'       => __('Neue Live Session erstellen', 'theme-course-pro'),
            'edit_item'          => __('Session bearbeiten', 'theme-course-pro'),
            'view_item'          => __('Session ansehen', 'theme-course-pro'),
            'all_items'          => __('Alle Sessions', 'theme-course-pro'),
            'search_items'       => __('Sessions suchen', 'theme-course-pro'),
            'not_found'          => __('Keine Sessions gefunden', 'theme-course-pro'),
        );
        
        $args = array(
            'labels'             => $labels,
            'public'             => true,
            'show_in_menu'       => false,
            'has_archive'        => true,
            'hierarchical'       => false,
            'supports'           => array('title', 'editor', 'thumbnail', 'excerpt'),
            'rewrite'            => array('slug' => 'live-session'),
            'show_in_rest'       => true,
        );
        
        register_post_type('tcp_session', $args);
    }

    /**
     * Add meta boxes
     */
    public function add_meta_boxes() {
        add_meta_box(
            'tcp_session_details',
            __('Session Details', 'theme-course-pro'),
            array($this, 'render_details_meta_box'),
            'tcp_session',
            'normal',
            'high'
        );
        
        add_meta_box(
            'tcp_session_registrations',
            __('Anmeldungen', 'theme-course-pro'),
            array($this, 'render_registrations_meta_box'),
            'tcp_session',
            'side',
            'default'
        );
    }

    /**
     * Render details meta box
     */
    public function render_details_meta_box($post) {
        wp_nonce_field('tcp_session_meta', 'tcp_session_nonce');
        
        $session_date = get_post_meta($post->ID, '_tcp_session_date', true);
        $session_time = get_post_meta($post->ID, '_tcp_session_time', true);
        $duration = get_post_meta($post->ID, '_tcp_session_duration', true) ?: 60;
        $timezone = get_post_meta($post->ID, '_tcp_session_timezone', true) ?: wp_timezone_string();
        $max_participants = get_post_meta($post->ID, '_tcp_max_participants', true) ?: 100;
        $session_type = get_post_meta($post->ID, '_tcp_session_type', true) ?: 'webinar';
        $meeting_url = get_post_meta($post->ID, '_tcp_meeting_url', true);
        // Unterstütze beide Meta-Keys für Kompatibilität
        $course_id = get_post_meta($post->ID, '_tcp_session_course_id', true);
        if ( ! $course_id ) {
            $course_id = get_post_meta($post->ID, '_tcp_course_id', true);
        }
        $instructor_id = get_post_meta($post->ID, '_tcp_instructor_id', true) ?: get_current_user_id();
        $recording_url = get_post_meta($post->ID, '_tcp_recording_url', true);
        $status = get_post_meta($post->ID, '_tcp_session_status', true) ?: 'scheduled';
        $enable_chat = get_post_meta($post->ID, '_tcp_enable_chat', true);
        $enable_qa = get_post_meta($post->ID, '_tcp_enable_qa', true);
        
        // Get courses for dropdown
        $courses = get_posts(array(
            'post_type' => 'tcp_course',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ));
        
        // Get instructors
        $instructors = get_users(array('role__in' => array('administrator', 'tcp_instructor')));
        ?>
        <table class="form-table">
            <tr>
                <th><label for="tcp_session_type"><?php _e('Session-Typ', 'theme-course-pro'); ?></label></th>
                <td>
                    <select name="tcp_session_type" id="tcp_session_type">
                        <option value="webinar" <?php selected($session_type, 'webinar'); ?>><?php _e('Webinar', 'theme-course-pro'); ?></option>
                        <option value="live_class" <?php selected($session_type, 'live_class'); ?>><?php _e('Live-Unterricht', 'theme-course-pro'); ?></option>
                        <option value="workshop" <?php selected($session_type, 'workshop'); ?>><?php _e('Workshop', 'theme-course-pro'); ?></option>
                        <option value="qa_session" <?php selected($session_type, 'qa_session'); ?>><?php _e('Q&A Session', 'theme-course-pro'); ?></option>
                        <option value="office_hours" <?php selected($session_type, 'office_hours'); ?>><?php _e('Sprechstunde', 'theme-course-pro'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="tcp_session_date"><?php _e('Datum', 'theme-course-pro'); ?></label></th>
                <td>
                    <input type="date" name="tcp_session_date" id="tcp_session_date" value="<?php echo esc_attr($session_date); ?>" required>
                </td>
            </tr>
            <tr>
                <th><label for="tcp_session_time"><?php _e('Uhrzeit', 'theme-course-pro'); ?></label></th>
                <td>
                    <input type="time" name="tcp_session_time" id="tcp_session_time" value="<?php echo esc_attr($session_time); ?>" required>
                </td>
            </tr>
            <tr>
                <th><label for="tcp_session_duration"><?php _e('Dauer (Minuten)', 'theme-course-pro'); ?></label></th>
                <td>
                    <input type="number" name="tcp_session_duration" id="tcp_session_duration" value="<?php echo esc_attr($duration); ?>" min="15" max="480">
                </td>
            </tr>
            <tr>
                <th><label for="tcp_session_timezone"><?php _e('Zeitzone', 'theme-course-pro'); ?></label></th>
                <td>
                    <select name="tcp_session_timezone" id="tcp_session_timezone">
                        <?php echo wp_timezone_choice($timezone); ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="tcp_max_participants"><?php _e('Max. Teilnehmer', 'theme-course-pro'); ?></label></th>
                <td>
                    <input type="number" name="tcp_max_participants" id="tcp_max_participants" value="<?php echo esc_attr($max_participants); ?>" min="1">
                    <p class="description"><?php _e('0 = unbegrenzt', 'theme-course-pro'); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="tcp_meeting_url"><?php _e('Meeting-URL', 'theme-course-pro'); ?></label></th>
                <td>
                    <input type="url" name="tcp_meeting_url" id="tcp_meeting_url" value="<?php echo esc_url($meeting_url); ?>" class="regular-text">
                    <p class="description"><?php _e('Zoom, Google Meet, Teams oder andere Plattform', 'theme-course-pro'); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="tcp_course_id"><?php _e('Zugehöriger Kurs', 'theme-course-pro'); ?></label></th>
                <td>
                    <select name="tcp_course_id" id="tcp_course_id">
                        <option value=""><?php _e('– Kein Kurs –', 'theme-course-pro'); ?></option>
                        <?php foreach ($courses as $course): ?>
                        <option value="<?php echo $course->ID; ?>" <?php selected($course_id, $course->ID); ?>>
                            <?php echo esc_html($course->post_title); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description"><?php _e('Nur eingeschriebene Studenten können teilnehmen', 'theme-course-pro'); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="tcp_instructor_id"><?php _e('Dozent', 'theme-course-pro'); ?></label></th>
                <td>
                    <select name="tcp_instructor_id" id="tcp_instructor_id">
                        <?php foreach ($instructors as $instructor): ?>
                        <option value="<?php echo $instructor->ID; ?>" <?php selected($instructor_id, $instructor->ID); ?>>
                            <?php echo esc_html($instructor->display_name); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="tcp_session_status"><?php _e('Status', 'theme-course-pro'); ?></label></th>
                <td>
                    <select name="tcp_session_status" id="tcp_session_status">
                        <option value="scheduled" <?php selected($status, 'scheduled'); ?>><?php _e('Geplant', 'theme-course-pro'); ?></option>
                        <option value="live" <?php selected($status, 'live'); ?>><?php _e('Live', 'theme-course-pro'); ?></option>
                        <option value="ended" <?php selected($status, 'ended'); ?>><?php _e('Beendet', 'theme-course-pro'); ?></option>
                        <option value="cancelled" <?php selected($status, 'cancelled'); ?>><?php _e('Abgesagt', 'theme-course-pro'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="tcp_recording_url"><?php _e('Aufzeichnung-URL', 'theme-course-pro'); ?></label></th>
                <td>
                    <input type="url" name="tcp_recording_url" id="tcp_recording_url" value="<?php echo esc_url($recording_url); ?>" class="regular-text">
                    <p class="description"><?php _e('URL zur Aufzeichnung nach der Session', 'theme-course-pro'); ?></p>
                </td>
            </tr>
            <tr>
                <th><?php _e('Funktionen', 'theme-course-pro'); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="tcp_enable_chat" value="1" <?php checked($enable_chat, '1'); ?>>
                        <?php _e('Live-Chat aktivieren', 'theme-course-pro'); ?>
                    </label><br>
                    <label>
                        <input type="checkbox" name="tcp_enable_qa" value="1" <?php checked($enable_qa, '1'); ?>>
                        <?php _e('Q&A aktivieren', 'theme-course-pro'); ?>
                    </label>
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Render registrations meta box
     */
    public function render_registrations_meta_box($post) {
        $registrations = $this->get_registrations($post->ID);
        $max = get_post_meta($post->ID, '_tcp_max_participants', true);
        ?>
        <p>
            <strong><?php _e('Angemeldet:', 'theme-course-pro'); ?></strong>
            <?php echo count($registrations); ?>
            <?php if ($max > 0): ?>
            / <?php echo $max; ?>
            <?php endif; ?>
        </p>
        
        <?php if (!empty($registrations)): ?>
        <ul style="max-height: 200px; overflow-y: auto;">
            <?php foreach ($registrations as $reg): 
                $user = get_userdata($reg->user_id);
                if (!$user) continue;
            ?>
            <li>
                <?php echo esc_html($user->display_name); ?>
                <small>(<?php echo $reg->attended ? 'anwesend' : '–'; ?>)</small>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php else: ?>
        <p><em><?php _e('Noch keine Anmeldungen', 'theme-course-pro'); ?></em></p>
        <?php endif; ?>
        
        <p>
            <a href="<?php echo admin_url('admin.php?page=tcp-session-registrations&session_id=' . $post->ID); ?>" class="button">
                <?php _e('Alle anzeigen', 'theme-course-pro'); ?>
            </a>
        </p>
        <?php
    }

    /**
     * Save meta boxes
     */
    public function save_meta_boxes($post_id, $post) {
        if (!isset($_POST['tcp_session_nonce']) || !wp_verify_nonce($_POST['tcp_session_nonce'], 'tcp_session_meta')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if ($post->post_type !== 'tcp_session') {
            return;
        }
        
        $fields = array(
            'tcp_session_date',
            'tcp_session_time',
            'tcp_session_duration',
            'tcp_session_timezone',
            'tcp_max_participants',
            'tcp_session_type',
            'tcp_meeting_url',
            'tcp_course_id',
            'tcp_instructor_id',
            'tcp_session_status',
            'tcp_recording_url',
        );
        
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                update_post_meta($post_id, '_' . $field, sanitize_text_field($_POST[$field]));
            }
        }
        
        // Checkboxes
        update_post_meta($post_id, '_tcp_enable_chat', isset($_POST['tcp_enable_chat']) ? '1' : '0');
        update_post_meta($post_id, '_tcp_enable_qa', isset($_POST['tcp_enable_qa']) ? '1' : '0');
    }

    /**
     * Admin columns
     */
    public function admin_columns($columns) {
        $new_columns = array();
        $new_columns['cb'] = $columns['cb'];
        $new_columns['title'] = $columns['title'];
        $new_columns['session_type'] = __('Typ', 'theme-course-pro');
        $new_columns['session_date'] = __('Datum/Zeit', 'theme-course-pro');
        $new_columns['registrations'] = __('Anmeldungen', 'theme-course-pro');
        $new_columns['status'] = __('Status', 'theme-course-pro');
        $new_columns['date'] = $columns['date'];
        
        return $new_columns;
    }

    /**
     * Admin column content
     */
    public function admin_column_content($column, $post_id) {
        switch ($column) {
            case 'session_type':
                $types = array(
                    'webinar' => __('Webinar', 'theme-course-pro'),
                    'live_class' => __('Live-Unterricht', 'theme-course-pro'),
                    'workshop' => __('Workshop', 'theme-course-pro'),
                    'qa_session' => __('Q&A', 'theme-course-pro'),
                    'office_hours' => __('Sprechstunde', 'theme-course-pro'),
                );
                $type = get_post_meta($post_id, '_tcp_session_type', true);
                echo isset($types[$type]) ? $types[$type] : $type;
                break;
                
            case 'session_date':
                $date = get_post_meta($post_id, '_tcp_session_date', true);
                $time = get_post_meta($post_id, '_tcp_session_time', true);
                if ($date) {
                    echo date_i18n('d.m.Y', strtotime($date));
                    if ($time) {
                        echo ' ' . $time . ' Uhr';
                    }
                }
                break;
                
            case 'registrations':
                $count = count($this->get_registrations($post_id));
                $max = get_post_meta($post_id, '_tcp_max_participants', true);
                echo $count;
                if ($max > 0) {
                    echo ' / ' . $max;
                }
                break;
                
            case 'status':
                $statuses = array(
                    'scheduled' => '<span style="color:#0073aa;">●</span> ' . __('Geplant', 'theme-course-pro'),
                    'live' => '<span style="color:#00a32a;">●</span> ' . __('Live', 'theme-course-pro'),
                    'ended' => '<span style="color:#666;">●</span> ' . __('Beendet', 'theme-course-pro'),
                    'cancelled' => '<span style="color:#d63638;">●</span> ' . __('Abgesagt', 'theme-course-pro'),
                );
                $status = get_post_meta($post_id, '_tcp_session_status', true) ?: 'scheduled';
                echo isset($statuses[$status]) ? $statuses[$status] : $status;
                break;
        }
    }

    /**
     * Get registrations for session
     */
    public function get_registrations($session_id) {
        global $wpdb;
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tcp_session_registrations WHERE session_id = %d ORDER BY registered_at ASC",
            $session_id
        ));
    }

    /**
     * Register user for session
     */
    public function register_user($session_id, $user_id) {
        global $wpdb;
        
        // Check if already registered
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}tcp_session_registrations WHERE session_id = %d AND user_id = %d",
            $session_id,
            $user_id
        ));
        
        if ($existing) {
            return new WP_Error('already_registered', __('Du bist bereits angemeldet.', 'theme-course-pro'));
        }
        
        // Check capacity
        $max = get_post_meta($session_id, '_tcp_max_participants', true);
        $current = count($this->get_registrations($session_id));
        
        if ($max > 0 && $current >= $max) {
            return new WP_Error('session_full', __('Diese Session ist bereits voll.', 'theme-course-pro'));
        }
        
        // Check course enrollment - unterstütze beide Meta-Keys
        $course_id = get_post_meta($session_id, '_tcp_session_course_id', true);
        if ( ! $course_id ) {
            $course_id = get_post_meta($session_id, '_tcp_course_id', true);
        }
        if ($course_id) {
            $enrolled = TCP_Enrollment::instance()->is_enrolled($user_id, $course_id);
            if (!$enrolled) {
                return new WP_Error('not_enrolled', __('Du musst im zugehörigen Kurs eingeschrieben sein.', 'theme-course-pro'));
            }
        }
        
        $result = $wpdb->insert(
            $wpdb->prefix . 'tcp_session_registrations',
            array(
                'session_id' => $session_id,
                'user_id' => $user_id,
                'registered_at' => current_time('mysql'),
            ),
            array('%d', '%d', '%s')
        );
        
        if ($result) {
            // Send confirmation email
            $this->send_registration_email($session_id, $user_id);
            
            do_action('tcp_session_registration', $session_id, $user_id);
            
            return $wpdb->insert_id;
        }
        
        return new WP_Error('db_error', __('Anmeldung fehlgeschlagen.', 'theme-course-pro'));
    }

    /**
     * Cancel registration
     */
    public function cancel_registration($session_id, $user_id) {
        global $wpdb;
        
        $result = $wpdb->delete(
            $wpdb->prefix . 'tcp_session_registrations',
            array('session_id' => $session_id, 'user_id' => $user_id),
            array('%d', '%d')
        );
        
        if ($result) {
            do_action('tcp_session_cancellation', $session_id, $user_id);
            return true;
        }
        
        return false;
    }

    /**
     * Check if user is registered
     */
    public function is_registered($session_id, $user_id) {
        global $wpdb;
        
        return (bool) $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}tcp_session_registrations WHERE session_id = %d AND user_id = %d",
            $session_id,
            $user_id
        ));
    }

    /**
     * Mark attendance
     */
    public function mark_attendance($session_id, $user_id, $attended = true) {
        global $wpdb;
        
        return $wpdb->update(
            $wpdb->prefix . 'tcp_session_registrations',
            array(
                'attended' => $attended ? 1 : 0,
                'attended_at' => $attended ? current_time('mysql') : null,
            ),
            array('session_id' => $session_id, 'user_id' => $user_id),
            array('%d', '%s'),
            array('%d', '%d')
        );
    }

    /**
     * Get upcoming sessions
     */
    public function get_upcoming_sessions($limit = 10, $course_id = null) {
        $args = array(
            'post_type' => 'tcp_session',
            'posts_per_page' => $limit,
            'post_status' => 'publish',
            'meta_query' => array(
                'relation' => 'AND',
                array(
                    'key' => '_tcp_session_date',
                    'value' => date('Y-m-d'),
                    'compare' => '>=',
                    'type' => 'DATE',
                ),
                array(
                    'key' => '_tcp_session_status',
                    'value' => array('scheduled', 'live'),
                    'compare' => 'IN',
                ),
            ),
            'orderby' => 'meta_value',
            'meta_key' => '_tcp_session_date',
            'order' => 'ASC',
        );
        
        if ($course_id) {
            $args['meta_query'][] = array(
                'relation' => 'OR',
                array(
                    'key' => '_tcp_session_course_id',
                    'value' => $course_id,
                ),
                array(
                    'key' => '_tcp_course_id',
                    'value' => $course_id,
                ),
            );
        }
        
        return get_posts($args);
    }

    /**
     * Get user's sessions
     */
    public function get_user_sessions($user_id, $type = 'upcoming') {
        global $wpdb;
        
        $where_date = $type === 'upcoming' 
            ? "AND pm.meta_value >= '" . date('Y-m-d') . "'"
            : "AND pm.meta_value < '" . date('Y-m-d') . "'";
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT p.*, r.attended, r.registered_at
             FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->prefix}tcp_session_registrations r ON p.ID = r.session_id
             INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_tcp_session_date'
             WHERE r.user_id = %d AND p.post_status = 'publish' {$where_date}
             ORDER BY pm.meta_value " . ($type === 'upcoming' ? 'ASC' : 'DESC'),
            $user_id
        ));
    }

    /**
     * Send registration confirmation email
     */
    private function send_registration_email($session_id, $user_id) {
        $session = get_post($session_id);
        $user = get_userdata($user_id);
        
        if (!$session || !$user) {
            return;
        }
        
        $date = get_post_meta($session_id, '_tcp_session_date', true);
        $time = get_post_meta($session_id, '_tcp_session_time', true);
        $meeting_url = get_post_meta($session_id, '_tcp_meeting_url', true);
        
        $subject = sprintf(__('Anmeldebestätigung: %s', 'theme-course-pro'), $session->post_title);
        
        $message = sprintf(__('Hallo %s,', 'theme-course-pro'), $user->display_name) . "\n\n";
        $message .= sprintf(__('Du hast dich erfolgreich für folgende Session angemeldet:', 'theme-course-pro')) . "\n\n";
        $message .= sprintf(__('Session: %s', 'theme-course-pro'), $session->post_title) . "\n";
        $message .= sprintf(__('Datum: %s', 'theme-course-pro'), date_i18n('d.m.Y', strtotime($date))) . "\n";
        $message .= sprintf(__('Uhrzeit: %s Uhr', 'theme-course-pro'), $time) . "\n\n";
        
        if ($meeting_url) {
            $message .= sprintf(__('Meeting-Link: %s', 'theme-course-pro'), $meeting_url) . "\n\n";
        }
        
        $message .= __('Wir freuen uns auf deine Teilnahme!', 'theme-course-pro');
        
        wp_mail($user->user_email, $subject, $message);
    }

    /**
     * Schedule reminder cron
     */
    public function schedule_reminders() {
        if (!wp_next_scheduled('tcp_session_reminder')) {
            wp_schedule_event(time(), 'hourly', 'tcp_session_reminder');
        }
    }

    /**
     * Send session reminders (1 hour before)
     */
    public function send_session_reminders() {
        global $wpdb;
        
        $now = current_time('timestamp');
        $one_hour_later = date('Y-m-d H:i', $now + 3600);
        
        // Get sessions starting in ~1 hour that haven't sent reminders
        $sessions = $wpdb->get_results($wpdb->prepare(
            "SELECT p.ID, pm1.meta_value as session_date, pm2.meta_value as session_time
             FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_tcp_session_date'
             INNER JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_tcp_session_time'
             LEFT JOIN {$wpdb->postmeta} pm3 ON p.ID = pm3.post_id AND pm3.meta_key = '_tcp_reminder_sent'
             WHERE p.post_type = 'tcp_session'
             AND p.post_status = 'publish'
             AND CONCAT(pm1.meta_value, ' ', pm2.meta_value) <= %s
             AND CONCAT(pm1.meta_value, ' ', pm2.meta_value) > %s
             AND pm3.meta_value IS NULL",
            $one_hour_later,
            date('Y-m-d H:i', $now)
        ));
        
        foreach ($sessions as $session) {
            $this->send_reminder_emails($session->ID);
            update_post_meta($session->ID, '_tcp_reminder_sent', current_time('mysql'));
        }
    }

    /**
     * Send reminder emails to all registrants
     */
    private function send_reminder_emails($session_id) {
        $registrations = $this->get_registrations($session_id);
        $session = get_post($session_id);
        
        if (!$session) return;
        
        $date = get_post_meta($session_id, '_tcp_session_date', true);
        $time = get_post_meta($session_id, '_tcp_session_time', true);
        $meeting_url = get_post_meta($session_id, '_tcp_meeting_url', true);
        
        foreach ($registrations as $reg) {
            $user = get_userdata($reg->user_id);
            if (!$user) continue;
            
            $subject = sprintf(__('Erinnerung: %s startet in Kürze!', 'theme-course-pro'), $session->post_title);
            
            $message = sprintf(__('Hallo %s,', 'theme-course-pro'), $user->display_name) . "\n\n";
            $message .= sprintf(__('Die Session "%s" startet in etwa einer Stunde!', 'theme-course-pro'), $session->post_title) . "\n\n";
            $message .= sprintf(__('Startzeit: %s um %s Uhr', 'theme-course-pro'), date_i18n('d.m.Y', strtotime($date)), $time) . "\n\n";
            
            if ($meeting_url) {
                $message .= sprintf(__('Hier ist dein Zugangslink: %s', 'theme-course-pro'), $meeting_url) . "\n\n";
            }
            
            $message .= __('Bis gleich!', 'theme-course-pro');
            
            wp_mail($user->user_email, $subject, $message);
        }
    }

    /**
     * Enqueue scripts
     */
    public function enqueue_scripts() {
        if (is_singular('tcp_session') || has_shortcode(get_post()->post_content ?? '', 'tcp_live_sessions')) {
            wp_enqueue_style('tcp-live-sessions', TCP_PLUGIN_DIR . 'assets/css/live-sessions.css', array(), TCP_VERSION);
            wp_enqueue_script('tcp-live-sessions', TCP_PLUGIN_DIR . 'assets/js/live-sessions.js', array('jquery'), TCP_VERSION, true);
            wp_localize_script('tcp-live-sessions', 'tcpSession', array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('tcp_session_nonce'),
            ));
        }
    }

    /**
     * AJAX: Register for session
     */
    public function ajax_register_session() {
        check_ajax_referer('tcp_session_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Bitte melde dich an.', 'theme-course-pro')));
        }
        
        $session_id = intval($_POST['session_id']);
        $user_id = get_current_user_id();
        
        $result = $this->register_user($session_id, $user_id);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        wp_send_json_success(array('message' => __('Erfolgreich angemeldet!', 'theme-course-pro')));
    }

    /**
     * AJAX: Cancel registration
     */
    public function ajax_cancel_registration() {
        check_ajax_referer('tcp_session_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Bitte melde dich an.', 'theme-course-pro')));
        }
        
        $session_id = intval($_POST['session_id']);
        $user_id = get_current_user_id();
        
        if ($this->cancel_registration($session_id, $user_id)) {
            wp_send_json_success(array('message' => __('Anmeldung storniert.', 'theme-course-pro')));
        }
        
        wp_send_json_error(array('message' => __('Fehler beim Stornieren.', 'theme-course-pro')));
    }

    /**
     * AJAX: Start session (instructor)
     */
    public function ajax_start_session() {
        check_ajax_referer('tcp_session_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => __('Keine Berechtigung.', 'theme-course-pro')));
        }
        
        $session_id = intval($_POST['session_id']);
        update_post_meta($session_id, '_tcp_session_status', 'live');
        update_post_meta($session_id, '_tcp_session_started_at', current_time('mysql'));
        
        wp_send_json_success(array('message' => __('Session gestartet!', 'theme-course-pro')));
    }

    /**
     * AJAX: End session (instructor)
     */
    public function ajax_end_session() {
        check_ajax_referer('tcp_session_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => __('Keine Berechtigung.', 'theme-course-pro')));
        }
        
        $session_id = intval($_POST['session_id']);
        update_post_meta($session_id, '_tcp_session_status', 'ended');
        update_post_meta($session_id, '_tcp_session_ended_at', current_time('mysql'));
        
        wp_send_json_success(array('message' => __('Session beendet.', 'theme-course-pro')));
    }

    /**
     * AJAX: Get chat messages
     */
    public function ajax_get_chat() {
        check_ajax_referer('tcp_session_nonce', 'nonce');
        
        $session_id = intval($_POST['session_id']);
        $last_id = intval($_POST['last_id'] ?? 0);
        
        global $wpdb;
        $messages = $wpdb->get_results($wpdb->prepare(
            "SELECT c.*, u.display_name
             FROM {$wpdb->prefix}tcp_session_chat c
             INNER JOIN {$wpdb->users} u ON c.user_id = u.ID
             WHERE c.session_id = %d AND c.id > %d
             ORDER BY c.created_at ASC",
            $session_id,
            $last_id
        ));
        
        wp_send_json_success(array('messages' => $messages));
    }

    /**
     * AJAX: Send chat message
     */
    public function ajax_send_message() {
        check_ajax_referer('tcp_session_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Bitte melde dich an.', 'theme-course-pro')));
        }
        
        $session_id = intval($_POST['session_id']);
        $message = sanitize_textarea_field($_POST['message']);
        $user_id = get_current_user_id();
        
        if (empty($message)) {
            wp_send_json_error(array('message' => __('Nachricht ist leer.', 'theme-course-pro')));
        }
        
        global $wpdb;
        $result = $wpdb->insert(
            $wpdb->prefix . 'tcp_session_chat',
            array(
                'session_id' => $session_id,
                'user_id' => $user_id,
                'message' => $message,
                'created_at' => current_time('mysql'),
            ),
            array('%d', '%d', '%s', '%s')
        );
        
        if ($result) {
            $user = get_userdata($user_id);
            wp_send_json_success(array(
                'id' => $wpdb->insert_id,
                'display_name' => $user->display_name,
                'message' => $message,
                'created_at' => current_time('mysql'),
            ));
        }
        
        wp_send_json_error(array('message' => __('Fehler beim Senden.', 'theme-course-pro')));
    }

    /**
     * AJAX: Mark attendance
     */
    public function ajax_mark_attendance() {
        check_ajax_referer('tcp_session_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => __('Keine Berechtigung.', 'theme-course-pro')));
        }
        
        $session_id = intval($_POST['session_id']);
        $user_id = intval($_POST['user_id']);
        $attended = (bool) $_POST['attended'];
        
        $this->mark_attendance($session_id, $user_id, $attended);
        
        wp_send_json_success();
    }

    /**
     * Shortcode: Sessions list
     */
    public function shortcode_sessions_list($atts) {
        $atts = shortcode_atts(array(
            'limit' => 10,
            'course_id' => '',
            'type' => '', // upcoming, past, all
        ), $atts);
        
        $args = array(
            'post_type' => 'tcp_session',
            'posts_per_page' => intval($atts['limit']),
            'post_status' => 'publish',
            'meta_key' => '_tcp_session_date',
            'orderby' => 'meta_value',
            'order' => 'ASC',
        );
        
        if ($atts['course_id']) {
            $args['meta_query'][] = array(
                'relation' => 'OR',
                array(
                    'key' => '_tcp_session_course_id',
                    'value' => intval($atts['course_id']),
                ),
                array(
                    'key' => '_tcp_course_id',
                    'value' => intval($atts['course_id']),
                ),
            );
        }
        
        if ($atts['type'] === 'upcoming') {
            $args['meta_query'][] = array(
                'key' => '_tcp_session_date',
                'value' => date('Y-m-d'),
                'compare' => '>=',
                'type' => 'DATE',
            );
        } elseif ($atts['type'] === 'past') {
            $args['meta_query'][] = array(
                'key' => '_tcp_session_date',
                'value' => date('Y-m-d'),
                'compare' => '<',
                'type' => 'DATE',
            );
            $args['order'] = 'DESC';
        }
        
        $sessions = get_posts($args);
        
        ob_start();
        ?>
        <div class="tcp-sessions-list">
            <?php if (empty($sessions)): ?>
                <p class="tcp-no-sessions"><?php _e('Keine Sessions verfügbar.', 'theme-course-pro'); ?></p>
            <?php else: ?>
                <?php foreach ($sessions as $session): ?>
                    <?php echo $this->render_session_card($session); ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode: Single session
     */
    public function shortcode_single_session($atts) {
        $atts = shortcode_atts(array(
            'id' => 0,
        ), $atts);
        
        $session_id = intval($atts['id']) ?: get_the_ID();
        $session = get_post($session_id);
        
        if (!$session || $session->post_type !== 'tcp_session') {
            return '<p>' . __('Session nicht gefunden.', 'theme-course-pro') . '</p>';
        }
        
        return $this->render_session_detail($session);
    }

    /**
     * Shortcode: Upcoming sessions widget
     */
    public function shortcode_upcoming($atts) {
        $atts = shortcode_atts(array(
            'limit' => 5,
        ), $atts);
        
        $sessions = $this->get_upcoming_sessions(intval($atts['limit']));
        
        ob_start();
        ?>
        <div class="tcp-upcoming-sessions-widget">
            <h4><?php _e('Kommende Sessions', 'theme-course-pro'); ?></h4>
            <?php if (empty($sessions)): ?>
                <p><?php _e('Keine anstehenden Sessions.', 'theme-course-pro'); ?></p>
            <?php else: ?>
                <ul>
                <?php foreach ($sessions as $session): 
                    $date = get_post_meta($session->ID, '_tcp_session_date', true);
                    $time = get_post_meta($session->ID, '_tcp_session_time', true);
                ?>
                    <li>
                        <a href="<?php echo get_permalink($session->ID); ?>">
                            <strong><?php echo esc_html($session->post_title); ?></strong>
                            <span class="tcp-session-datetime">
                                <?php echo date_i18n('d.m.', strtotime($date)); ?> – <?php echo $time; ?> Uhr
                            </span>
                        </a>
                    </li>
                <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render session card
     */
    private function render_session_card($session) {
        $date = get_post_meta($session->ID, '_tcp_session_date', true);
        $time = get_post_meta($session->ID, '_tcp_session_time', true);
        $duration = get_post_meta($session->ID, '_tcp_session_duration', true);
        $type = get_post_meta($session->ID, '_tcp_session_type', true);
        $status = get_post_meta($session->ID, '_tcp_session_status', true);
        $max = get_post_meta($session->ID, '_tcp_max_participants', true);
        $current = count($this->get_registrations($session->ID));
        
        $is_registered = is_user_logged_in() ? $this->is_registered($session->ID, get_current_user_id()) : false;
        
        $type_labels = array(
            'webinar' => __('Webinar', 'theme-course-pro'),
            'live_class' => __('Live-Unterricht', 'theme-course-pro'),
            'workshop' => __('Workshop', 'theme-course-pro'),
            'qa_session' => __('Q&A', 'theme-course-pro'),
            'office_hours' => __('Sprechstunde', 'theme-course-pro'),
        );
        
        ob_start();
        ?>
        <div class="tcp-session-card" data-status="<?php echo esc_attr($status); ?>">
            <?php if (has_post_thumbnail($session->ID)): ?>
                <div class="tcp-session-image">
                    <?php echo get_the_post_thumbnail($session->ID, 'medium'); ?>
                </div>
            <?php endif; ?>
            
            <div class="tcp-session-content">
                <span class="tcp-session-type"><?php echo isset($type_labels[$type]) ? $type_labels[$type] : $type; ?></span>
                
                <h3 class="tcp-session-title">
                    <a href="<?php echo get_permalink($session->ID); ?>"><?php echo esc_html($session->post_title); ?></a>
                </h3>
                
                <div class="tcp-session-meta">
                    <span class="tcp-session-date">
                        <span class="dashicons dashicons-calendar-alt"></span>
                        <?php echo date_i18n('d.m.Y', strtotime($date)); ?>
                    </span>
                    <span class="tcp-session-time">
                        <span class="dashicons dashicons-clock"></span>
                        <?php echo $time; ?> Uhr
                    </span>
                    <span class="tcp-session-duration">
                        <span class="dashicons dashicons-backup"></span>
                        <?php echo $duration; ?> Min.
                    </span>
                </div>
                
                <?php if ($max > 0): ?>
                <div class="tcp-session-capacity">
                    <div class="tcp-capacity-bar">
                        <div class="tcp-capacity-fill" style="width: <?php echo min(100, ($current / $max) * 100); ?>%"></div>
                    </div>
                    <span><?php echo $current; ?> / <?php echo $max; ?> <?php _e('Plätze', 'theme-course-pro'); ?></span>
                </div>
                <?php endif; ?>
                
                <div class="tcp-session-actions">
                    <?php if ($status === 'live'): ?>
                        <span class="tcp-live-badge"><?php _e('LIVE', 'theme-course-pro'); ?></span>
                    <?php elseif ($status === 'ended'): ?>
                        <span class="tcp-ended-badge"><?php _e('Beendet', 'theme-course-pro'); ?></span>
                    <?php elseif ($is_registered): ?>
                        <span class="tcp-registered-badge"><?php _e('Angemeldet', 'theme-course-pro'); ?></span>
                    <?php endif; ?>
                    
                    <a href="<?php echo get_permalink($session->ID); ?>" class="tcp-btn tcp-btn-primary">
                        <?php _e('Details', 'theme-course-pro'); ?>
                    </a>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render session detail page
     */
    private function render_session_detail($session) {
        $date = get_post_meta($session->ID, '_tcp_session_date', true);
        $time = get_post_meta($session->ID, '_tcp_session_time', true);
        $duration = get_post_meta($session->ID, '_tcp_session_duration', true);
        $type = get_post_meta($session->ID, '_tcp_session_type', true);
        $status = get_post_meta($session->ID, '_tcp_session_status', true);
        $meeting_url = get_post_meta($session->ID, '_tcp_meeting_url', true);
        $instructor_id = get_post_meta($session->ID, '_tcp_instructor_id', true);
        $recording_url = get_post_meta($session->ID, '_tcp_recording_url', true);
        $enable_chat = get_post_meta($session->ID, '_tcp_enable_chat', true);
        
        $instructor = get_userdata($instructor_id);
        $is_registered = is_user_logged_in() ? $this->is_registered($session->ID, get_current_user_id()) : false;
        $is_instructor = is_user_logged_in() && get_current_user_id() == $instructor_id;
        
        ob_start();
        ?>
        <div class="tcp-session-detail" data-session-id="<?php echo $session->ID; ?>">
            <div class="tcp-session-header">
                <?php if ($status === 'live'): ?>
                    <div class="tcp-live-indicator">
                        <span class="tcp-live-dot"></span>
                        <?php _e('LIVE', 'theme-course-pro'); ?>
                    </div>
                <?php endif; ?>
                
                <h1><?php echo esc_html($session->post_title); ?></h1>
                
                <div class="tcp-session-info">
                    <div class="tcp-info-item">
                        <span class="dashicons dashicons-calendar-alt"></span>
                        <?php echo date_i18n('l, d. F Y', strtotime($date)); ?>
                    </div>
                    <div class="tcp-info-item">
                        <span class="dashicons dashicons-clock"></span>
                        <?php echo $time; ?> Uhr (<?php echo $duration; ?> Minuten)
                    </div>
                    <?php if ($instructor): ?>
                    <div class="tcp-info-item">
                        <span class="dashicons dashicons-admin-users"></span>
                        <?php echo esc_html($instructor->display_name); ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="tcp-session-body">
                <div class="tcp-session-description">
                    <?php echo wpautop($session->post_content); ?>
                </div>
                
                <?php if ($status === 'live' && $is_registered && $meeting_url): ?>
                <div class="tcp-join-section">
                    <a href="<?php echo esc_url($meeting_url); ?>" target="_blank" class="tcp-btn tcp-btn-large tcp-btn-success">
                        <span class="dashicons dashicons-video-alt3"></span>
                        <?php _e('Jetzt teilnehmen', 'theme-course-pro'); ?>
                    </a>
                </div>
                <?php endif; ?>
                
                <?php if ($status === 'ended' && $recording_url): ?>
                <div class="tcp-recording-section">
                    <h3><?php _e('Aufzeichnung', 'theme-course-pro'); ?></h3>
                    <a href="<?php echo esc_url($recording_url); ?>" target="_blank" class="tcp-btn tcp-btn-secondary">
                        <span class="dashicons dashicons-video-alt"></span>
                        <?php _e('Aufzeichnung ansehen', 'theme-course-pro'); ?>
                    </a>
                </div>
                <?php endif; ?>
                
                <?php if ($status === 'scheduled'): ?>
                <div class="tcp-registration-section">
                    <?php if (!is_user_logged_in()): ?>
                        <p><?php _e('Bitte melde dich an, um dich für diese Session zu registrieren.', 'theme-course-pro'); ?></p>
                        <a href="<?php echo wp_login_url(get_permalink()); ?>" class="tcp-btn tcp-btn-primary">
                            <?php _e('Anmelden', 'theme-course-pro'); ?>
                        </a>
                    <?php elseif ($is_registered): ?>
                        <p class="tcp-registered-message">
                            <span class="dashicons dashicons-yes-alt"></span>
                            <?php _e('Du bist für diese Session angemeldet!', 'theme-course-pro'); ?>
                        </p>
                        <button type="button" class="tcp-btn tcp-btn-link tcp-cancel-registration">
                            <?php _e('Anmeldung stornieren', 'theme-course-pro'); ?>
                        </button>
                    <?php else: ?>
                        <button type="button" class="tcp-btn tcp-btn-primary tcp-btn-large tcp-register-session">
                            <?php _e('Jetzt anmelden', 'theme-course-pro'); ?>
                        </button>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <?php if ($is_instructor && $status === 'scheduled'): ?>
                <div class="tcp-instructor-controls">
                    <h3><?php _e('Dozenten-Steuerung', 'theme-course-pro'); ?></h3>
                    <button type="button" class="tcp-btn tcp-btn-success tcp-start-session">
                        <?php _e('Session starten', 'theme-course-pro'); ?>
                    </button>
                </div>
                <?php elseif ($is_instructor && $status === 'live'): ?>
                <div class="tcp-instructor-controls">
                    <button type="button" class="tcp-btn tcp-btn-danger tcp-end-session">
                        <?php _e('Session beenden', 'theme-course-pro'); ?>
                    </button>
                </div>
                <?php endif; ?>
                
                <?php if ($enable_chat && $status === 'live' && $is_registered): ?>
                <div class="tcp-chat-section">
                    <h3><?php _e('Live-Chat', 'theme-course-pro'); ?></h3>
                    <div class="tcp-chat-messages" id="tcp-chat-messages"></div>
                    <div class="tcp-chat-input">
                        <input type="text" id="tcp-chat-message" placeholder="<?php _e('Nachricht schreiben...', 'theme-course-pro'); ?>">
                        <button type="button" class="tcp-btn tcp-btn-primary tcp-send-message">
                            <?php _e('Senden', 'theme-course-pro'); ?>
                        </button>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

// Global function
function tcp_live_sessions() {
    return TCP_Live_Sessions::instance();
}
