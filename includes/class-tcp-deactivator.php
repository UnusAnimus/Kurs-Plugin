<?php
/**
 * Plugin-Deaktivierung
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Deaktivierungs-Klasse
 */
class TCP_Deactivator {

    /**
     * Deaktivierungs-Routine
     */
    public static function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Optional: Scheduled Events entfernen
        wp_clear_scheduled_hook( 'tcp_daily_cleanup' );
        wp_clear_scheduled_hook( 'tcp_send_reminder_emails' );
    }
}
