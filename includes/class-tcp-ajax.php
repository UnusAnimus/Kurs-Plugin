<?php
/**
 * AJAX-Handler für Theme Course Pro.
 *
 * Verarbeitet alle AJAX-Anfragen zentral.
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

// Verhindere direkten Zugriff.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Klasse TCP_Ajax.
 *
 * Registriert und verarbeitet AJAX-Handler.
 *
 * @since 1.0.0
 */
class TCP_Ajax {

    /**
     * Initialisiert die AJAX-Handler.
     *
     * @since 1.0.0
     *
     * @return void
     */
    public static function init(): void {
        // Admin-only Aktionen.
        add_action( 'wp_ajax_tcp_clear_cache', array( self::class, 'clear_cache' ) );
        add_action( 'wp_ajax_tcp_clear_logs', array( self::class, 'clear_logs' ) );
        add_action( 'wp_ajax_tcp_export_settings', array( self::class, 'export_settings' ) );
        add_action( 'wp_ajax_tcp_import_settings', array( self::class, 'import_settings' ) );
        add_action( 'wp_ajax_tcp_get_system_info', array( self::class, 'get_system_info' ) );
        add_action( 'wp_ajax_tcp_get_course_lessons', array( self::class, 'get_course_lessons' ) );
    }

    /**
     * Holt Lektionen für einen Kurs (für Quiz/Lektion Dropdowns).
     *
     * @since 1.0.0
     *
     * @return void
     */
    public static function get_course_lessons(): void {
        // Nonce prüfen
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'tcp_admin_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Sicherheitsüberprüfung fehlgeschlagen.', 'theme-course-pro' ) ) );
        }
        
        // Capability prüfen
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => __( 'Keine Berechtigung.', 'theme-course-pro' ) ) );
        }
        
        $course_id = isset( $_POST['course_id'] ) ? intval( $_POST['course_id'] ) : 0;
        
        if ( ! $course_id ) {
            wp_send_json_success( array() );
        }
        
        $lessons = get_posts( array(
            'post_type'      => 'tcp_lesson',
            'posts_per_page' => -1,
            'meta_key'       => '_tcp_lesson_course_id',
            'meta_value'     => $course_id,
            'orderby'        => 'menu_order',
            'order'          => 'ASC',
        ) );
        
        $data = array();
        foreach ( $lessons as $lesson ) {
            $data[] = array(
                'id'    => $lesson->ID,
                'title' => $lesson->post_title,
            );
        }
        
        wp_send_json_success( $data );
    }

    /**
     * Verifiziert den AJAX-Request.
     *
     * @since 1.0.0
     *
     * @param string $action      Die Aktion für den Nonce.
     * @param string $capability  Die erforderliche Capability.
     *
     * @return bool True wenn gültig.
     */
    private static function verify_request( string $action = 'settings', string $capability = 'manage_options' ): bool {
        // Nonce prüfen.
        if ( ! TCP_Security::verify_ajax_nonce( $action ) ) {
            wp_send_json_error(
                array( 'message' => __( 'Sicherheitsüberprüfung fehlgeschlagen.', 'theme-course-pro' ) ),
                403
            );
            return false;
        }

        // Capability prüfen.
        if ( ! current_user_can( $capability ) ) {
            wp_send_json_error(
                array( 'message' => __( 'Keine Berechtigung.', 'theme-course-pro' ) ),
                403
            );
            return false;
        }

        return true;
    }

    /**
     * Leert den Cache.
     *
     * @since 1.0.0
     *
     * @return void
     */
    public static function clear_cache(): void {
        if ( ! self::verify_request() ) {
            return;
        }

        $count = tcp_flush_transients();

        // Object Cache auch leeren wenn verfügbar.
        if ( function_exists( 'wp_cache_flush' ) ) {
            wp_cache_flush();
        }

        TCP_Logger::info( "Cache cleared: {$count} transients deleted", 'settings' );

        wp_send_json_success(
            array(
                'message' => sprintf(
                    /* translators: %d: Number of cache entries cleared. */
                    __( 'Cache geleert. %d Einträge entfernt.', 'theme-course-pro' ),
                    $count
                ),
            )
        );
    }

    /**
     * Löscht alte Log-Dateien.
     *
     * @since 1.0.0
     *
     * @return void
     */
    public static function clear_logs(): void {
        if ( ! self::verify_request() ) {
            return;
        }

        $deleted = TCP_Logger::cleanup_old_logs( 7 ); // Nur die letzten 7 Tage behalten.

        TCP_Logger::info( "Old logs cleaned up: {$deleted} files deleted", 'settings' );

        wp_send_json_success(
            array(
                'message' => sprintf(
                    /* translators: %d: Number of log files deleted. */
                    __( '%d Log-Dateien gelöscht.', 'theme-course-pro' ),
                    $deleted
                ),
            )
        );
    }

    /**
     * Exportiert die Einstellungen.
     *
     * @since 1.0.0
     *
     * @return void
     */
    public static function export_settings(): void {
        if ( ! self::verify_request() ) {
            return;
        }

        $settings = TCP_Settings::get_instance();
        $json     = $settings->export();

        TCP_Logger::info( 'Settings exported', 'settings' );

        wp_send_json_success(
            array(
                'json' => $json,
            )
        );
    }

    /**
     * Importiert Einstellungen.
     *
     * @since 1.0.0
     *
     * @return void
     */
    public static function import_settings(): void {
        if ( ! self::verify_request() ) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $json = isset( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : '';

        if ( empty( $json ) ) {
            wp_send_json_error(
                array( 'message' => __( 'Keine Daten zum Importieren.', 'theme-course-pro' ) )
            );
            return;
        }

        $settings = TCP_Settings::get_instance();
        $result   = $settings->import( $json );

        if ( $result ) {
            TCP_Logger::info( 'Settings imported', 'settings' );
            wp_send_json_success(
                array( 'message' => __( 'Einstellungen erfolgreich importiert.', 'theme-course-pro' ) )
            );
        } else {
            TCP_Logger::warning( 'Settings import failed', 'settings' );
            wp_send_json_error(
                array( 'message' => __( 'Import fehlgeschlagen. Ungültige JSON-Daten.', 'theme-course-pro' ) )
            );
        }
    }

    /**
     * Holt System-Informationen.
     *
     * @since 1.0.0
     *
     * @return void
     */
    public static function get_system_info(): void {
        if ( ! self::verify_request() ) {
            return;
        }

        global $wpdb;

        $info = array(
            'wordpress' => array(
                'version'     => get_bloginfo( 'version' ),
                'multisite'   => is_multisite(),
                'memory_limit' => WP_MEMORY_LIMIT,
                'debug_mode'  => WP_DEBUG,
            ),
            'php' => array(
                'version'          => phpversion(),
                'memory_limit'     => ini_get( 'memory_limit' ),
                'max_execution_time' => ini_get( 'max_execution_time' ),
                'upload_max_filesize' => ini_get( 'upload_max_filesize' ),
                'post_max_size'    => ini_get( 'post_max_size' ),
            ),
            'database' => array(
                'version' => $wpdb->db_version(),
                'prefix'  => $wpdb->prefix,
            ),
            'server' => array(
                'software' => isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : 'Unknown',
            ),
            'plugin' => array(
                'version' => TCP_VERSION,
                'debug'   => tcp_is_debug(),
            ),
            'integrations' => array(
                'woocommerce' => class_exists( 'WooCommerce' ) ? WC()->version : false,
            ),
        );

        wp_send_json_success( $info );
    }
}

// AJAX-Handler initialisieren.
TCP_Ajax::init();
