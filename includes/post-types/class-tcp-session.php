<?php
/**
 * Live Session Custom Post Type
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Live Session Post Type Klasse
 */
class TCP_Session {

    /**
     * Post Type Name
     *
     * @var string
     */
    public static $post_type = 'tcp_session';

    /**
     * Konstruktor
     */
    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        add_action( 'save_post_' . self::$post_type, array( $this, 'save_meta_boxes' ), 10, 2 );
    }

    /**
     * Registriere den Post Type
     */
    public function register() {
        $labels = array(
            'name'                  => _x( 'Live Sessions', 'Post Type General Name', 'theme-course-pro' ),
            'singular_name'         => _x( 'Live Session', 'Post Type Singular Name', 'theme-course-pro' ),
            'menu_name'             => __( 'Live Sessions', 'theme-course-pro' ),
            'name_admin_bar'        => __( 'Live Session', 'theme-course-pro' ),
            'archives'              => __( 'Live Session Archiv', 'theme-course-pro' ),
            'attributes'            => __( 'Session-Attribute', 'theme-course-pro' ),
            'parent_item_colon'     => __( 'Übergeordnete Session:', 'theme-course-pro' ),
            'all_items'             => __( 'Alle Sessions', 'theme-course-pro' ),
            'add_new_item'          => __( 'Neue Session hinzufügen', 'theme-course-pro' ),
            'add_new'               => __( 'Neue Session', 'theme-course-pro' ),
            'new_item'              => __( 'Neue Session', 'theme-course-pro' ),
            'edit_item'             => __( 'Session bearbeiten', 'theme-course-pro' ),
            'update_item'           => __( 'Session aktualisieren', 'theme-course-pro' ),
            'view_item'             => __( 'Session ansehen', 'theme-course-pro' ),
            'view_items'            => __( 'Sessions ansehen', 'theme-course-pro' ),
            'search_items'          => __( 'Sessions durchsuchen', 'theme-course-pro' ),
            'not_found'             => __( 'Keine Sessions gefunden', 'theme-course-pro' ),
            'not_found_in_trash'    => __( 'Keine Sessions im Papierkorb gefunden', 'theme-course-pro' ),
            'featured_image'        => __( 'Session-Bild', 'theme-course-pro' ),
            'set_featured_image'    => __( 'Session-Bild festlegen', 'theme-course-pro' ),
            'remove_featured_image' => __( 'Session-Bild entfernen', 'theme-course-pro' ),
            'use_featured_image'    => __( 'Als Session-Bild verwenden', 'theme-course-pro' ),
            'insert_into_item'      => __( 'In Session einfügen', 'theme-course-pro' ),
            'uploaded_to_this_item' => __( 'Zu dieser Session hochgeladen', 'theme-course-pro' ),
            'items_list'            => __( 'Session-Liste', 'theme-course-pro' ),
            'items_list_navigation' => __( 'Session-Listen-Navigation', 'theme-course-pro' ),
            'filter_items_list'     => __( 'Session-Liste filtern', 'theme-course-pro' ),
        );
        
        $args = array(
            'label'               => __( 'Live Session', 'theme-course-pro' ),
            'description'         => __( 'Live-Webinare und Meetings', 'theme-course-pro' ),
            'labels'              => $labels,
            'supports'            => array( 'title', 'editor', 'thumbnail', 'excerpt', 'author', 'revisions' ),
            'hierarchical'        => false,
            'public'              => true,
            'show_ui'             => true,
            'show_in_menu'        => false,
            'menu_position'       => 27,
            'menu_icon'           => 'dashicons-video-alt2',
            'show_in_admin_bar'   => true,
            'show_in_nav_menus'   => true,
            'can_export'          => true,
            'has_archive'         => 'live-sessions',
            'exclude_from_search' => false,
            'publicly_queryable'  => true,
            'capability_type'     => 'post',
            'show_in_rest'        => true,
            'rewrite'             => array(
                'slug'       => 'live-session',
                'with_front' => false,
            ),
        );
        
        register_post_type( self::$post_type, $args );
    }

    /**
     * Füge Meta Boxes hinzu
     */
    public function add_meta_boxes() {
        // Session-Einstellungen
        add_meta_box(
            'tcp_session_settings',
            __( 'Session-Einstellungen', 'theme-course-pro' ),
            array( $this, 'render_settings_meta_box' ),
            self::$post_type,
            'normal',
            'high'
        );
        
        // Zugehöriger Kurs
        add_meta_box(
            'tcp_session_course',
            __( 'Zugehöriger Kurs', 'theme-course-pro' ),
            array( $this, 'render_course_meta_box' ),
            self::$post_type,
            'side',
            'high'
        );
        
        // Meeting-Details
        add_meta_box(
            'tcp_session_meeting',
            __( 'Meeting-Details', 'theme-course-pro' ),
            array( $this, 'render_meeting_meta_box' ),
            self::$post_type,
            'normal',
            'default'
        );
    }

    /**
     * Render Session-Einstellungen Meta Box
     *
     * @param WP_Post $post Post-Objekt
     */
    public function render_settings_meta_box( $post ) {
        wp_nonce_field( 'tcp_session_settings_nonce', 'tcp_session_settings_nonce' );
        
        $session_date     = get_post_meta( $post->ID, '_tcp_session_date', true );
        $session_time     = get_post_meta( $post->ID, '_tcp_session_time', true );
        $duration         = get_post_meta( $post->ID, '_tcp_session_duration', true );
        $timezone         = get_post_meta( $post->ID, '_tcp_session_timezone', true ) ?: wp_timezone_string();
        $max_participants = get_post_meta( $post->ID, '_tcp_session_max_participants', true );
        $status           = get_post_meta( $post->ID, '_tcp_session_status', true ) ?: 'scheduled';
        ?>
        <div class="tcp-meta-box-content">
            <div class="tcp-meta-row">
                <div class="tcp-meta-col">
                    <p>
                        <label for="tcp_session_date"><strong><?php esc_html_e( 'Datum', 'theme-course-pro' ); ?></strong></label><br>
                        <input type="date" id="tcp_session_date" name="tcp_session_date" value="<?php echo esc_attr( $session_date ); ?>" class="regular-text" required>
                    </p>
                </div>
                <div class="tcp-meta-col">
                    <p>
                        <label for="tcp_session_time"><strong><?php esc_html_e( 'Uhrzeit', 'theme-course-pro' ); ?></strong></label><br>
                        <input type="time" id="tcp_session_time" name="tcp_session_time" value="<?php echo esc_attr( $session_time ); ?>" class="regular-text" required>
                    </p>
                </div>
            </div>
            
            <div class="tcp-meta-row">
                <div class="tcp-meta-col">
                    <p>
                        <label for="tcp_session_duration"><strong><?php esc_html_e( 'Dauer (Minuten)', 'theme-course-pro' ); ?></strong></label><br>
                        <input type="number" id="tcp_session_duration" name="tcp_session_duration" value="<?php echo esc_attr( $duration ); ?>" class="small-text" min="15" step="15" placeholder="60">
                    </p>
                </div>
                <div class="tcp-meta-col">
                    <p>
                        <label for="tcp_session_timezone"><strong><?php esc_html_e( 'Zeitzone', 'theme-course-pro' ); ?></strong></label><br>
                        <select id="tcp_session_timezone" name="tcp_session_timezone">
                            <?php echo wp_timezone_choice( $timezone ); ?>
                        </select>
                    </p>
                </div>
            </div>
            
            <p>
                <label for="tcp_session_max_participants"><strong><?php esc_html_e( 'Maximale Teilnehmer', 'theme-course-pro' ); ?></strong></label><br>
                <input type="number" id="tcp_session_max_participants" name="tcp_session_max_participants" value="<?php echo esc_attr( $max_participants ); ?>" class="small-text" min="0">
                <span class="description"><?php esc_html_e( '0 = Unbegrenzt', 'theme-course-pro' ); ?></span>
            </p>
            
            <p>
                <label for="tcp_session_status"><strong><?php esc_html_e( 'Status', 'theme-course-pro' ); ?></strong></label><br>
                <select id="tcp_session_status" name="tcp_session_status">
                    <option value="scheduled" <?php selected( $status, 'scheduled' ); ?>><?php esc_html_e( 'Geplant', 'theme-course-pro' ); ?></option>
                    <option value="live" <?php selected( $status, 'live' ); ?>><?php esc_html_e( 'Live', 'theme-course-pro' ); ?></option>
                    <option value="ended" <?php selected( $status, 'ended' ); ?>><?php esc_html_e( 'Beendet', 'theme-course-pro' ); ?></option>
                    <option value="cancelled" <?php selected( $status, 'cancelled' ); ?>><?php esc_html_e( 'Abgesagt', 'theme-course-pro' ); ?></option>
                </select>
            </p>
        </div>
        
        <style>
            .tcp-meta-row { display: flex; gap: 20px; flex-wrap: wrap; }
            .tcp-meta-col { flex: 1; min-width: 200px; }
        </style>
        <?php
    }

    /**
     * Render Kurs Meta Box
     *
     * @param WP_Post $post Post-Objekt
     */
    public function render_course_meta_box( $post ) {
        $course_id = get_post_meta( $post->ID, '_tcp_session_course_id', true );
        
        $courses = get_posts( array(
            'post_type'      => 'tcp_course',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
            'post_status'    => 'publish',
        ) );
        ?>
        <p>
            <select name="tcp_session_course_id" id="tcp_session_course_id" style="width: 100%;">
                <option value=""><?php esc_html_e( '— Keinem Kurs zugeordnet —', 'theme-course-pro' ); ?></option>
                <?php foreach ( $courses as $course ) : ?>
                    <option value="<?php echo esc_attr( $course->ID ); ?>" <?php selected( $course_id, $course->ID ); ?>>
                        <?php echo esc_html( $course->post_title ); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p class="description"><?php esc_html_e( 'Optional: Session einem Kurs zuordnen.', 'theme-course-pro' ); ?></p>
        <?php
    }

    /**
     * Render Meeting Meta Box
     *
     * @param WP_Post $post Post-Objekt
     */
    public function render_meeting_meta_box( $post ) {
        $platform     = get_post_meta( $post->ID, '_tcp_session_platform', true ) ?: 'zoom';
        $meeting_url  = get_post_meta( $post->ID, '_tcp_session_meeting_url', true );
        $meeting_id   = get_post_meta( $post->ID, '_tcp_session_meeting_id', true );
        $password     = get_post_meta( $post->ID, '_tcp_session_password', true );
        $recording_url = get_post_meta( $post->ID, '_tcp_session_recording_url', true );
        ?>
        <div class="tcp-meta-box-content">
            <p>
                <label for="tcp_session_platform"><strong><?php esc_html_e( 'Plattform', 'theme-course-pro' ); ?></strong></label><br>
                <select id="tcp_session_platform" name="tcp_session_platform">
                    <option value="zoom" <?php selected( $platform, 'zoom' ); ?>>Zoom</option>
                    <option value="google_meet" <?php selected( $platform, 'google_meet' ); ?>>Google Meet</option>
                    <option value="teams" <?php selected( $platform, 'teams' ); ?>>Microsoft Teams</option>
                    <option value="webex" <?php selected( $platform, 'webex' ); ?>>Webex</option>
                    <option value="jitsi" <?php selected( $platform, 'jitsi' ); ?>>Jitsi Meet</option>
                    <option value="custom" <?php selected( $platform, 'custom' ); ?>><?php esc_html_e( 'Andere', 'theme-course-pro' ); ?></option>
                </select>
            </p>
            
            <p>
                <label for="tcp_session_meeting_url"><strong><?php esc_html_e( 'Meeting-Link', 'theme-course-pro' ); ?></strong></label><br>
                <input type="url" id="tcp_session_meeting_url" name="tcp_session_meeting_url" value="<?php echo esc_url( $meeting_url ); ?>" class="large-text" placeholder="https://zoom.us/j/...">
            </p>
            
            <p>
                <label for="tcp_session_meeting_id"><strong><?php esc_html_e( 'Meeting-ID', 'theme-course-pro' ); ?></strong></label><br>
                <input type="text" id="tcp_session_meeting_id" name="tcp_session_meeting_id" value="<?php echo esc_attr( $meeting_id ); ?>" class="regular-text" placeholder="123 456 7890">
            </p>
            
            <p>
                <label for="tcp_session_password"><strong><?php esc_html_e( 'Meeting-Passwort', 'theme-course-pro' ); ?></strong></label><br>
                <input type="text" id="tcp_session_password" name="tcp_session_password" value="<?php echo esc_attr( $password ); ?>" class="regular-text">
            </p>
            
            <hr>
            
            <p>
                <label for="tcp_session_recording_url"><strong><?php esc_html_e( 'Aufzeichnung-URL', 'theme-course-pro' ); ?></strong></label><br>
                <input type="url" id="tcp_session_recording_url" name="tcp_session_recording_url" value="<?php echo esc_url( $recording_url ); ?>" class="large-text" placeholder="https://...">
                <span class="description"><?php esc_html_e( 'Link zur Aufzeichnung (nach der Session)', 'theme-course-pro' ); ?></span>
            </p>
        </div>
        <?php
    }

    /**
     * Speichere Meta Box Daten
     *
     * @param int     $post_id Post ID
     * @param WP_Post $post    Post-Objekt
     */
    public function save_meta_boxes( $post_id, $post ) {
        // Prüfe Nonce
        if ( ! isset( $_POST['tcp_session_settings_nonce'] ) || ! wp_verify_nonce( $_POST['tcp_session_settings_nonce'], 'tcp_session_settings_nonce' ) ) {
            return;
        }
        
        // Prüfe Autosave
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        
        // Prüfe Berechtigung
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        
        // Felder zum Speichern
        $fields = array(
            'tcp_session_date'             => '_tcp_session_date',
            'tcp_session_time'             => '_tcp_session_time',
            'tcp_session_duration'         => '_tcp_session_duration',
            'tcp_session_timezone'         => '_tcp_session_timezone',
            'tcp_session_max_participants' => '_tcp_session_max_participants',
            'tcp_session_status'           => '_tcp_session_status',
            'tcp_session_course_id'        => '_tcp_session_course_id',
            'tcp_session_platform'         => '_tcp_session_platform',
            'tcp_session_meeting_url'      => '_tcp_session_meeting_url',
            'tcp_session_meeting_id'       => '_tcp_session_meeting_id',
            'tcp_session_password'         => '_tcp_session_password',
            'tcp_session_recording_url'    => '_tcp_session_recording_url',
        );
        
        foreach ( $fields as $post_key => $meta_key ) {
            if ( isset( $_POST[ $post_key ] ) ) {
                $value = $_POST[ $post_key ];
                
                // URLs speziell behandeln
                if ( strpos( $meta_key, '_url' ) !== false ) {
                    $value = esc_url_raw( $value );
                } else {
                    $value = sanitize_text_field( $value );
                }
                
                update_post_meta( $post_id, $meta_key, $value );
            } else {
                delete_post_meta( $post_id, $meta_key );
            }
        }
    }

    /**
     * Hole Session-Daten
     *
     * @param int $session_id Session-ID
     * @return array
     */
    public static function get_session_data( $session_id ) {
        return array(
            'date'             => get_post_meta( $session_id, '_tcp_session_date', true ),
            'time'             => get_post_meta( $session_id, '_tcp_session_time', true ),
            'duration'         => get_post_meta( $session_id, '_tcp_session_duration', true ),
            'timezone'         => get_post_meta( $session_id, '_tcp_session_timezone', true ) ?: wp_timezone_string(),
            'max_participants' => get_post_meta( $session_id, '_tcp_session_max_participants', true ),
            'status'           => get_post_meta( $session_id, '_tcp_session_status', true ) ?: 'scheduled',
            'course_id'        => get_post_meta( $session_id, '_tcp_session_course_id', true ),
            'platform'         => get_post_meta( $session_id, '_tcp_session_platform', true ) ?: 'zoom',
            'meeting_url'      => get_post_meta( $session_id, '_tcp_session_meeting_url', true ),
            'meeting_id'       => get_post_meta( $session_id, '_tcp_session_meeting_id', true ),
            'password'         => get_post_meta( $session_id, '_tcp_session_password', true ),
            'recording_url'    => get_post_meta( $session_id, '_tcp_session_recording_url', true ),
        );
    }

    /**
     * Hole bevorstehende Sessions
     *
     * @param int $limit Anzahl
     * @param int $course_id Optional: Nur für bestimmten Kurs
     * @return array
     */
    public static function get_upcoming_sessions( $limit = 10, $course_id = null ) {
        $today = date( 'Y-m-d' );
        
        $args = array(
            'post_type'      => self::$post_type,
            'posts_per_page' => $limit,
            'post_status'    => 'publish',
            'meta_query'     => array(
                'relation' => 'AND',
                array(
                    'key'     => '_tcp_session_date',
                    'value'   => $today,
                    'compare' => '>=',
                    'type'    => 'DATE',
                ),
                array(
                    'key'     => '_tcp_session_status',
                    'value'   => array( 'scheduled', 'live' ),
                    'compare' => 'IN',
                ),
            ),
            'meta_key'       => '_tcp_session_date',
            'orderby'        => 'meta_value',
            'order'          => 'ASC',
        );
        
        if ( $course_id ) {
            $args['meta_query'][] = array(
                'key'   => '_tcp_session_course_id',
                'value' => $course_id,
            );
        }
        
        return get_posts( $args );
    }

    /**
     * Prüfe ob Session live ist
     *
     * @param int $session_id Session-ID
     * @return bool
     */
    public static function is_session_live( $session_id ) {
        $data = self::get_session_data( $session_id );
        
        if ( $data['status'] !== 'scheduled' && $data['status'] !== 'live' ) {
            return false;
        }
        
        $session_datetime = $data['date'] . ' ' . $data['time'];
        $session_timestamp = strtotime( $session_datetime );
        $duration_seconds = intval( $data['duration'] ) * 60;
        $end_timestamp = $session_timestamp + $duration_seconds;
        $now = time();
        
        return $now >= $session_timestamp && $now <= $end_timestamp;
    }

    /**
     * Hole Registrierungen für eine Session
     *
     * @param int $session_id Session-ID
     * @return array
     */
    public static function get_registrations( $session_id ) {
        global $wpdb;
        
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT r.*, u.display_name, u.user_email
             FROM {$wpdb->prefix}tcp_session_registrations r
             LEFT JOIN {$wpdb->users} u ON r.user_id = u.ID
             WHERE r.session_id = %d
             ORDER BY r.registered_at DESC",
            $session_id
        ) );
    }

    /**
     * Anzahl der Registrierungen
     *
     * @param int $session_id Session-ID
     * @return int
     */
    public static function get_registration_count( $session_id ) {
        global $wpdb;
        
        return (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_session_registrations WHERE session_id = %d",
            $session_id
        ) );
    }

    /**
     * Prüfe ob User registriert ist
     *
     * @param int $user_id User-ID
     * @param int $session_id Session-ID
     * @return bool
     */
    public static function is_user_registered( $user_id, $session_id ) {
        global $wpdb;
        
        return (bool) $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}tcp_session_registrations 
             WHERE user_id = %d AND session_id = %d",
            $user_id,
            $session_id
        ) );
    }
}
