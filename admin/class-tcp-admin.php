<?php
/**
 * Admin-Hauptklasse
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Admin-Klasse
 */
class TCP_Admin {

    /**
     * Plugin-Name
     *
     * @var string
     */
    private $plugin_name;

    /**
     * Plugin-Version
     *
     * @var string
     */
    private $version;

    /**
     * Konstruktor
     *
     * @param string $plugin_name Plugin-Name
     * @param string $version     Plugin-Version
     */
    public function __construct( $plugin_name, $version ) {
        $this->plugin_name = $plugin_name;
        $this->version     = $version;
    }

    /**
     * Registriere Admin-Styles
     *
     * @param string $hook Aktueller Admin-Hook
     */
    public function enqueue_styles( $hook ) {
        // Prüfe ob wir auf einer Plugin-Seite sind
        if ( strpos( $hook, 'theme-course-pro' ) !== false || strpos( $hook, 'tcp-' ) !== false || $this->is_tcp_post_type() ) {
            // CSS Variables (Design System)
            wp_enqueue_style(
                $this->plugin_name . '-variables',
                TCP_PLUGIN_URL . 'admin/css/tcp-admin-variables.css',
                array(),
                $this->version,
                'all'
            );
            
            wp_enqueue_style(
                $this->plugin_name,
                TCP_PLUGIN_URL . 'admin/css/tcp-admin.css',
                array( $this->plugin_name . '-variables' ),
                $this->version,
                'all'
            );
            
            // Tooltips CSS
            wp_enqueue_style(
                $this->plugin_name . '-tooltips',
                TCP_PLUGIN_URL . 'admin/css/tcp-tooltips.css',
                array( $this->plugin_name ),
                $this->version,
                'all'
            );
            
            // Accessibility CSS
            wp_enqueue_style(
                $this->plugin_name . '-accessibility',
                TCP_PLUGIN_URL . 'admin/css/tcp-accessibility.css',
                array( $this->plugin_name ),
                $this->version,
                'all'
            );
            
            // Certificate Editor CSS auf Zertifikate-Seiten
            if ( strpos( $hook, 'tcp-certificates' ) !== false ) {
                wp_enqueue_style(
                    $this->plugin_name . '-certificate-editor',
                    TCP_PLUGIN_URL . 'admin/css/tcp-certificate-editor.css',
                    array( $this->plugin_name . '-variables' ),
                    $this->version,
                    'all'
                );
            }
        }
    }

    /**
     * Registriere Admin-Scripts
     *
     * @param string $hook Aktueller Admin-Hook
     */
    public function enqueue_scripts( $hook ) {
        // Prüfe ob wir auf einer Plugin-Seite sind
        if ( strpos( $hook, 'theme-course-pro' ) !== false || $this->is_tcp_post_type() ) {
            wp_enqueue_media();
            
            wp_enqueue_script(
                $this->plugin_name,
                TCP_PLUGIN_URL . 'admin/js/tcp-admin.js',
                array( 'jquery', 'jquery-ui-sortable' ),
                $this->version,
                true
            );
            
            wp_localize_script( $this->plugin_name, 'tcpAdmin', array(
                'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
                'nonce'      => wp_create_nonce( 'tcp_admin_nonce' ),
                'strings'    => array(
                    'confirmDelete' => __( 'Bist du sicher, dass du dies löschen möchtest?', 'theme-course-pro' ),
                    'saving'        => __( 'Speichere...', 'theme-course-pro' ),
                    'saved'         => __( 'Gespeichert!', 'theme-course-pro' ),
                    'error'         => __( 'Ein Fehler ist aufgetreten.', 'theme-course-pro' ),
                    'copied'        => __( 'Kopiert!', 'theme-course-pro' ),
                    'loading'       => __( 'Wird geladen...', 'theme-course-pro' ),
                ),
            ) );
        }
    }

    /**
     * Prüfe ob wir auf einer Plugin Post Type Seite sind
     *
     * @return bool
     */
    private function is_tcp_post_type() {
        global $post_type;
        $tcp_post_types = array( 'tcp_course', 'tcp_lesson', 'tcp_quiz' );
        return in_array( $post_type, $tcp_post_types, true );
    }
}
