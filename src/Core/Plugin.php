<?php
/**
 * Plugin Bootstrap-Klasse.
 *
 * Initialisiert das Plugin und registriert alle Services.
 *
 * @package ThemeCoursePro
 * @subpackage Core
 * @since 1.1.0
 */

namespace ThemeCoursePro\Core;

// Verhindere direkten Zugriff.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Plugin Bootstrap Klasse.
 *
 * Zentrale Klasse zur Plugin-Initialisierung.
 *
 * @since 1.1.0
 */
class Plugin {

    /**
     * Plugin-Version.
     *
     * @since 1.1.0
     * @var string
     */
    public const VERSION = '1.1.0';

    /**
     * Minimum WordPress-Version.
     *
     * @since 1.1.0
     * @var string
     */
    public const MIN_WP_VERSION = '6.0';

    /**
     * Minimum PHP-Version.
     *
     * @since 1.1.0
     * @var string
     */
    public const MIN_PHP_VERSION = '8.0';

    /**
     * Service Container.
     *
     * @since 1.1.0
     * @var Container
     */
    private Container $container;

    /**
     * Singleton-Instanz.
     *
     * @since 1.1.0
     * @var Plugin|null
     */
    private static ?Plugin $instance = null;

    /**
     * Gibt die Singleton-Instanz zurück.
     *
     * @since 1.1.0
     *
     * @return Plugin Die Plugin-Instanz.
     */
    public static function get_instance(): Plugin {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Konstruktor.
     *
     * @since 1.1.0
     */
    private function __construct() {
        $this->container = new Container();
    }

    /**
     * Initialisiert das Plugin.
     *
     * @since 1.1.0
     *
     * @return void
     */
    public function init(): void {
        // Prüfe Systemanforderungen.
        if ( ! $this->check_requirements() ) {
            return;
        }

        // Services registrieren.
        $this->register_services();

        // Hooks registrieren.
        $this->register_hooks();

        /**
         * Fires after the plugin has been initialized.
         *
         * @since 1.1.0
         *
         * @param Plugin $plugin The plugin instance.
         */
        do_action( 'tcp_plugin_initialized', $this );
    }

    /**
     * Prüft die Systemanforderungen.
     *
     * @since 1.1.0
     *
     * @return bool True wenn alle Anforderungen erfüllt sind.
     */
    private function check_requirements(): bool {
        // PHP-Version prüfen.
        if ( version_compare( PHP_VERSION, self::MIN_PHP_VERSION, '<' ) ) {
            add_action( 'admin_notices', array( $this, 'php_version_notice' ) );
            return false;
        }

        // WordPress-Version prüfen.
        global $wp_version;
        if ( version_compare( $wp_version, self::MIN_WP_VERSION, '<' ) ) {
            add_action( 'admin_notices', array( $this, 'wp_version_notice' ) );
            return false;
        }

        return true;
    }

    /**
     * Zeigt eine Warnung bei zu alter PHP-Version.
     *
     * @since 1.1.0
     *
     * @return void
     */
    public function php_version_notice(): void {
        $message = sprintf(
            /* translators: 1: Required PHP version, 2: Current PHP version */
            __( 'Theme Course Pro benötigt PHP %1$s oder höher. Du verwendest PHP %2$s.', 'theme-course-pro' ),
            self::MIN_PHP_VERSION,
            PHP_VERSION
        );

        printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( $message ) );
    }

    /**
     * Zeigt eine Warnung bei zu alter WordPress-Version.
     *
     * @since 1.1.0
     *
     * @return void
     */
    public function wp_version_notice(): void {
        global $wp_version;
        
        $message = sprintf(
            /* translators: 1: Required WordPress version, 2: Current WordPress version */
            __( 'Theme Course Pro benötigt WordPress %1$s oder höher. Du verwendest WordPress %2$s.', 'theme-course-pro' ),
            self::MIN_WP_VERSION,
            $wp_version
        );

        printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( $message ) );
    }

    /**
     * Registriert die Services im Container.
     *
     * @since 1.1.0
     *
     * @return void
     */
    private function register_services(): void {
        // Logger.
        $this->container->register( 'logger', function() {
            return new class {
                public function log( string $message, string $level = 'info', string $context = 'general' ): void {
                    \TCP_Logger::log( $message, $level, $context );
                }
            };
        });

        // Security.
        $this->container->register( 'security', function() {
            return new class {
                public function encrypt( string $data ): string {
                    return \TCP_Security::encrypt( $data );
                }
                public function decrypt( string $data ): string {
                    return \TCP_Security::decrypt( $data );
                }
            };
        });

        // Settings.
        $this->container->register( 'settings', function() {
            return \TCP_Settings::get_instance();
        });

        /**
         * Allows registration of additional services.
         *
         * @since 1.1.0
         *
         * @param Container $container The service container.
         */
        do_action( 'tcp_register_services', $this->container );
    }

    /**
     * Registriert WordPress Hooks.
     *
     * @since 1.1.0
     *
     * @return void
     */
    private function register_hooks(): void {
        // Initialisierung.
        add_action( 'init', array( $this, 'on_init' ), 0 );
        
        // REST API Controller registrieren.
        add_action( 'rest_api_init', array( $this, 'register_rest_controllers' ) );
        
        // Admin.
        if ( is_admin() ) {
            add_action( 'admin_init', array( $this, 'on_admin_init' ) );
        }

        // Cron-Jobs.
        add_action( 'tcp_daily_cleanup', array( $this, 'daily_cleanup' ) );
        
        if ( ! wp_next_scheduled( 'tcp_daily_cleanup' ) ) {
            wp_schedule_event( time(), 'daily', 'tcp_daily_cleanup' );
        }
    }

    /**
     * Registriert REST API Controller.
     *
     * @since 1.1.0
     *
     * @return void
     */
    public function register_rest_controllers(): void {
        // Auth Controller (must be first for JWT).
        $auth_controller = new \ThemeCoursePro\Api\AuthController();
        $auth_controller->register_routes();

        // Courses Controller.
        $courses_controller = new \ThemeCoursePro\Api\CoursesController();
        $courses_controller->register_routes();

        // Quiz Controller.
        $quiz_controller = new \ThemeCoursePro\Api\QuizController();
        $quiz_controller->register_routes();

        // Gamification Controller.
        $gamification_controller = new \ThemeCoursePro\Api\GamificationController();
        $gamification_controller->register_routes();

        // Notifications Controller.
        $notifications_controller = new \ThemeCoursePro\Api\NotificationsController();
        $notifications_controller->register_routes();

        /**
         * Fires after REST controllers are registered.
         *
         * @since 1.1.0
         */
        do_action( 'tcp_rest_controllers_registered' );
    }

    /**
     * Wird bei WordPress init ausgeführt.
     *
     * @since 1.1.0
     *
     * @return void
     */
    public function on_init(): void {
        // Textdomain laden.
        load_plugin_textdomain(
            'theme-course-pro',
            false,
            dirname( plugin_basename( TCP_PLUGIN_FILE ) ) . '/languages'
        );

        /**
         * Fires during plugin init.
         *
         * @since 1.1.0
         */
        do_action( 'tcp_init' );
    }

    /**
     * Wird bei Admin init ausgeführt.
     *
     * @since 1.1.0
     *
     * @return void
     */
    public function on_admin_init(): void {
        /**
         * Fires during admin init.
         *
         * @since 1.1.0
         */
        do_action( 'tcp_admin_init' );
    }

    /**
     * Tägliche Aufräumarbeiten.
     *
     * @since 1.1.0
     *
     * @return void
     */
    public function daily_cleanup(): void {
        // Alte Logs löschen.
        \TCP_Logger::cleanup_old_logs( 30 );

        // Abgelaufene Transients löschen.
        tcp_flush_transients();

        /**
         * Fires during daily cleanup.
         *
         * @since 1.1.0
         */
        do_action( 'tcp_daily_cleanup_complete' );
    }

    /**
     * Gibt den Service Container zurück.
     *
     * @since 1.1.0
     *
     * @return Container Der Container.
     */
    public function container(): Container {
        return $this->container;
    }

    /**
     * Holt einen Service aus dem Container.
     *
     * @since 1.1.0
     *
     * @param string $id Die Service-ID.
     *
     * @return mixed Der Service.
     */
    public function service( string $id ) {
        return $this->container->get( $id );
    }

    /**
     * Gibt die Plugin-Version zurück.
     *
     * @since 1.1.0
     *
     * @return string Die Version.
     */
    public function version(): string {
        return self::VERSION;
    }

    /**
     * Gibt das Plugin-Verzeichnis zurück.
     *
     * @since 1.1.0
     *
     * @return string Der Pfad.
     */
    public function path(): string {
        return TCP_PLUGIN_DIR;
    }

    /**
     * Gibt die Plugin-URL zurück.
     *
     * @since 1.1.0
     *
     * @return string Die URL.
     */
    public function url(): string {
        return TCP_PLUGIN_URL;
    }
}
