<?php
/**
 * Internationalisierung (i18n)
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Klasse für Mehrsprachigkeit
 */
class TCP_i18n {

    /**
     * Lade die Text-Domain für Übersetzungen
     */
    public function load_plugin_textdomain() {
        load_plugin_textdomain(
            'theme-course-pro',
            false,
            dirname( TCP_PLUGIN_BASENAME ) . '/languages/'
        );
    }
}
