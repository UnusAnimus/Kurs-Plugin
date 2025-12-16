<?php
/**
 * Plugin Name: Theme Course Pro
 * Plugin URI: https://theme-course-pro.de
 * Description: Das ultimative LMS-Plugin für WordPress. Erstelle professionelle Online-Kurse mit Quiz, Zertifikaten, Gamification und KI-Integration.
 * Version: 1.1.0
 * Author: Theme Course Pro Team
 * Author URI: https://theme-course-pro.de
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: theme-course-pro
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 8.0
 *
 * @package ThemeCoursePro
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Plugin Konstanten.
 */
define( 'TCP_VERSION', '1.1.0' );
define( 'TCP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'TCP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'TCP_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'TCP_PLUGIN_FILE', __FILE__ );

/**
 * Debug-Konstante (in wp-config.php definieren für Produktionsumgebung).
 */
if ( ! defined( 'TCP_DEBUG' ) ) {
    define( 'TCP_DEBUG', false );
}

/**
 * Autoloader für Plugin-Klassen
 * 
 * PSR-4 Autoloader für ThemeCoursePro\ Namespace (src/)
 * Legacy-Autoloader für TCP_* Klassen (includes/)
 */
spl_autoload_register( function ( $class ) {
    // PSR-4: ThemeCoursePro\ Namespace → src/
    $psr4_prefix = 'ThemeCoursePro\\';
    $psr4_base   = TCP_PLUGIN_DIR . 'src/';
    
    $len = strlen( $psr4_prefix );
    if ( strncmp( $psr4_prefix, $class, $len ) === 0 ) {
        $relative_class = substr( $class, $len );
        $file = $psr4_base . str_replace( '\\', '/', $relative_class ) . '.php';
        
        if ( file_exists( $file ) ) {
            require $file;
            return;
        }
    }
    
    // Legacy: TCP_* Klassen → includes/
    if ( strpos( $class, 'TCP_' ) === 0 ) {
        // Konvertiere TCP_Some_Class zu class-tcp-some-class.php
        $file_name = 'class-' . strtolower( str_replace( '_', '-', $class ) ) . '.php';
        
        // Suche in includes/ und Unterordnern
        $search_paths = array(
            TCP_PLUGIN_DIR . 'includes/',
            TCP_PLUGIN_DIR . 'includes/core/',
            TCP_PLUGIN_DIR . 'includes/admin/',
            TCP_PLUGIN_DIR . 'includes/public/',
        );
        
        foreach ( $search_paths as $path ) {
            $file = $path . $file_name;
            if ( file_exists( $file ) ) {
                require $file;
                return;
            }
        }
    }
});

/**
 * Aktivierungs-Hook
 */
function tcp_activate() {
    require_once TCP_PLUGIN_DIR . 'includes/class-tcp-activator.php';
    TCP_Activator::activate();
}
register_activation_hook( __FILE__, 'tcp_activate' );

/**
 * Deaktivierungs-Hook
 */
function tcp_deactivate() {
    require_once TCP_PLUGIN_DIR . 'includes/class-tcp-deactivator.php';
    TCP_Deactivator::deactivate();
}
register_deactivation_hook( __FILE__, 'tcp_deactivate' );

/**
 * Composer Autoloader laden falls vorhanden.
 */
if ( file_exists( TCP_PLUGIN_DIR . 'vendor/autoload.php' ) ) {
    require_once TCP_PLUGIN_DIR . 'vendor/autoload.php';
}

/**
 * Lade die erforderlichen Core-Dateien.
 */
require_once TCP_PLUGIN_DIR . 'includes/functions.php';
require_once TCP_PLUGIN_DIR . 'includes/class-tcp-logger.php';
require_once TCP_PLUGIN_DIR . 'includes/class-tcp-security.php';
require_once TCP_PLUGIN_DIR . 'includes/class-tcp-settings.php';
require_once TCP_PLUGIN_DIR . 'includes/class-tcp-ajax.php';
require_once TCP_PLUGIN_DIR . 'includes/class-tcp-loader.php';
require_once TCP_PLUGIN_DIR . 'includes/class-tcp-i18n.php';
require_once TCP_PLUGIN_DIR . 'includes/class-tcp.php';

/**
 * Initialisiere Settings.
 */
add_action( 'plugins_loaded', function() {
    TCP_Settings::get_instance()->init();
}, 5 );

/**
 * Startet das Plugin
 *
 * @since 1.0.0
 * @return void
 */
function tcp_run() {
    $plugin = new TCP();
    $plugin->run();
}

// Plugin starten
tcp_run();
