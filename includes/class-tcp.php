<?php
/**
 * Haupt-Plugin-Klasse
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Haupt-Plugin-Klasse
 */
class TCP {

    /**
     * Loader für Hooks
     *
     * @var TCP_Loader
     */
    protected $loader;

    /**
     * Plugin-Version
     *
     * @var string
     */
    protected $version;

    /**
     * Plugin Text-Domain
     *
     * @var string
     */
    protected $plugin_name;

    /**
     * Konstruktor
     */
    public function __construct() {
        $this->version     = TCP_VERSION;
        $this->plugin_name = 'theme-course-pro';
        
        $this->load_dependencies();
        $this->check_for_updates();
        $this->set_locale();
        $this->define_admin_hooks();
        $this->define_public_hooks();
        $this->register_post_types();
        $this->init_core_features();
    }

    /**
     * Prüfe auf Plugin-Updates und führe DB-Upgrades durch
     * 
     * @since 1.1.0
     */
    private function check_for_updates() {
        $installed_version = get_option( 'tcp_version', '1.0.0' );
        
        if ( version_compare( $installed_version, TCP_VERSION, '<' ) ) {
            // Führe Datenbank-Upgrades durch (inkl. neue Tabellen)
            require_once TCP_PLUGIN_DIR . 'includes/class-tcp-activator.php';
            TCP_Activator::activate(); // Ruft create_tables() und upgrade_database() auf
            
            // Aktualisiere gespeicherte Version
            update_option( 'tcp_version', TCP_VERSION );
            
            // Flush rewrite rules nach Update
            flush_rewrite_rules();
        }
    }

    /**
     * Lade erforderliche Abhängigkeiten
     */
    private function load_dependencies() {
        // Core-Klassen
        require_once TCP_PLUGIN_DIR . 'includes/class-tcp-loader.php';
        require_once TCP_PLUGIN_DIR . 'includes/class-tcp-i18n.php';
        require_once TCP_PLUGIN_DIR . 'includes/class-tcp-icons.php';
        
        // Post Types
        require_once TCP_PLUGIN_DIR . 'includes/post-types/class-tcp-course.php';
        require_once TCP_PLUGIN_DIR . 'includes/post-types/class-tcp-lesson.php';
        require_once TCP_PLUGIN_DIR . 'includes/post-types/class-tcp-quiz.php';
        require_once TCP_PLUGIN_DIR . 'includes/post-types/class-tcp-session.php';
        require_once TCP_PLUGIN_DIR . 'includes/post-types/class-tcp-section.php';
        
        // Admin
        if ( is_admin() ) {
            require_once TCP_PLUGIN_DIR . 'admin/class-tcp-admin.php';
            require_once TCP_PLUGIN_DIR . 'admin/class-tcp-admin-menu.php';
        }
        
        // Public
        require_once TCP_PLUGIN_DIR . 'public/class-tcp-public.php';
        
        // Core-Funktionalitäten (Phase 1)
        require_once TCP_PLUGIN_DIR . 'includes/core/class-tcp-progress.php';
        require_once TCP_PLUGIN_DIR . 'includes/core/class-tcp-enrollment.php';
        
        // Phase 2: Erweiterte Funktionen
        require_once TCP_PLUGIN_DIR . 'includes/core/class-tcp-quiz-engine.php';
        require_once TCP_PLUGIN_DIR . 'includes/core/class-tcp-ai-assistant.php';
        require_once TCP_PLUGIN_DIR . 'includes/core/class-tcp-notes.php';
        require_once TCP_PLUGIN_DIR . 'includes/core/class-tcp-reviews.php';
        require_once TCP_PLUGIN_DIR . 'includes/core/class-tcp-emails.php';
        
        // Phase 3: Gamification, Zertifikate, Analytics
        require_once TCP_PLUGIN_DIR . 'includes/core/class-tcp-gamification.php';
        require_once TCP_PLUGIN_DIR . 'includes/core/class-tcp-certificates.php';
        require_once TCP_PLUGIN_DIR . 'includes/core/class-tcp-certificate-templates.php';
        require_once TCP_PLUGIN_DIR . 'includes/core/class-tcp-analytics.php';
        require_once TCP_PLUGIN_DIR . 'includes/core/class-tcp-live-sessions.php';
        
        // Phase 4: Community Module (v1.3.0)
        require_once TCP_PLUGIN_DIR . 'src/Community/DiscussionManager.php';
        require_once TCP_PLUGIN_DIR . 'src/Community/CommentManager.php';
        require_once TCP_PLUGIN_DIR . 'src/Community/CommunityController.php';
        
        // Phase 4: Frontend / Schüler-Dashboard
        require_once TCP_PLUGIN_DIR . 'includes/frontend/class-tcp-student-dashboard.php';
        require_once TCP_PLUGIN_DIR . 'includes/frontend/class-tcp-course-player.php';
        
        // Integrationen
        if ( class_exists( 'WooCommerce' ) ) {
            require_once TCP_PLUGIN_DIR . 'includes/integrations/class-tcp-woocommerce.php';
        }
        
        $this->loader = new TCP_Loader();
    }

    /**
     * Setze Lokalisierung
     */
    private function set_locale() {
        $plugin_i18n = new TCP_i18n();
        $this->loader->add_action( 'plugins_loaded', $plugin_i18n, 'load_plugin_textdomain' );
    }

    /**
     * Registriere Admin-Hooks
     */
    private function define_admin_hooks() {
        if ( ! is_admin() ) {
            return;
        }
        
        $plugin_admin = new TCP_Admin( $this->get_plugin_name(), $this->get_version() );
        
        // Admin Styles und Scripts
        $this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
        $this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );
        
        // Admin Menü
        $admin_menu = new TCP_Admin_Menu( $this->get_plugin_name(), $this->get_version() );
        $this->loader->add_action( 'admin_menu', $admin_menu, 'register_menu' );
    }

    /**
     * Registriere Public-Hooks
     */
    private function define_public_hooks() {
        $plugin_public = new TCP_Public( $this->get_plugin_name(), $this->get_version() );
        
        // Public Styles und Scripts
        $this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_styles' );
        $this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_scripts' );
        
        // Template Loading
        $this->loader->add_filter( 'single_template', $this, 'load_single_template' );
        $this->loader->add_filter( 'archive_template', $this, 'load_archive_template' );
        $this->loader->add_filter( 'page_template', $this, 'load_page_template' );
        $this->loader->add_filter( 'template_include', $this, 'load_learn_template' );
    }
    
    /**
     * Lade Single-Templates für Custom Post Types
     */
    public function load_single_template( $template ) {
        global $post;
        
        if ( $post->post_type === 'tcp_course' ) {
            $plugin_template = TCP_PLUGIN_DIR . 'templates/single-tcp_course.php';
            if ( file_exists( $plugin_template ) ) {
                return $plugin_template;
            }
        }
        
        return $template;
    }
    
    /**
     * Lade Archive-Templates für Custom Post Types
     */
    public function load_archive_template( $template ) {
        if ( is_post_type_archive( 'tcp_course' ) ) {
            $plugin_template = TCP_PLUGIN_DIR . 'templates/archive-tcp_course.php';
            if ( file_exists( $plugin_template ) ) {
                return $plugin_template;
            }
        }
        
        return $template;
    }

    /**
     * Lade Page-Template für Learn-Seite
     */
    public function load_page_template( $template ) {
        global $post;
        
        if ( $post && $post->post_name === 'learn' ) {
            $plugin_template = TCP_PLUGIN_DIR . 'templates/learn-template.php';
            if ( file_exists( $plugin_template ) ) {
                return $plugin_template;
            }
        }
        
        return $template;
    }

    /**
     * Lade Learn-Template basierend auf URL Parameter
     */
    public function load_learn_template( $template ) {
        // Prüfe ob wir auf der Learn-Seite sind
        if ( is_page( 'learn' ) || ( isset( $_GET['course_id'] ) && strpos( $_SERVER['REQUEST_URI'], '/learn' ) !== false ) ) {
            $plugin_template = TCP_PLUGIN_DIR . 'templates/learn-template.php';
            if ( file_exists( $plugin_template ) ) {
                return $plugin_template;
            }
        }
        
        return $template;
    }

    /**
     * Registriere Custom Post Types
     */
    private function register_post_types() {
        $course_post_type = new TCP_Course();
        $this->loader->add_action( 'init', $course_post_type, 'register' );
        
        $lesson_post_type = new TCP_Lesson();
        $this->loader->add_action( 'init', $lesson_post_type, 'register' );
        
        $quiz_post_type = new TCP_Quiz();
        $this->loader->add_action( 'init', $quiz_post_type, 'register' );
        
        $session_post_type = new TCP_Session();
        $this->loader->add_action( 'init', $session_post_type, 'register' );
        
        $section_post_type = new TCP_Section();
        $this->loader->add_action( 'init', $section_post_type, 'register' );
    }

    /**
     * Initialisiere Core-Features (Phase 2 + 3)
     */
    private function init_core_features() {
        // Phase 1 & 2: Singleton-Instanzen initialisieren
        TCP_Progress::instance();
        TCP_Enrollment::instance();
        TCP_Quiz_Engine::instance();
        TCP_AI_Assistant::instance();
        TCP_Notes::instance();
        TCP_Reviews::get_instance();
        TCP_Emails::get_instance();
        
        // Phase 3: Gamification, Zertifikate, Analytics, Live-Sessions
        TCP_Gamification::instance();
        TCP_Certificates::instance();
        TCP_Certificate_Templates::instance(); // Template Editor
        TCP_Analytics::instance();
        TCP_Live_Sessions::instance();
        
        // Phase 4: Community Module (v1.3.0)
        \ThemeCoursePro\Community\DiscussionManager::get_instance();
        \ThemeCoursePro\Community\CommentManager::get_instance();
        \ThemeCoursePro\Community\CommunityController::get_instance();
        
        // Phase 4: Frontend / Schüler-Dashboard
        TCP_Student_Dashboard::instance();
        TCP_Course_Player::instance();
        
        // WooCommerce Integration (nur wenn WooCommerce aktiv ist)
        if ( class_exists( 'WooCommerce' ) ) {
            TCP_WooCommerce::instance();
        }
    }

    /**
     * Starte das Plugin
     */
    public function run() {
        $this->loader->run();
    }

    /**
     * Plugin-Name abrufen
     *
     * @return string
     */
    public function get_plugin_name() {
        return $this->plugin_name;
    }

    /**
     * Loader abrufen
     *
     * @return TCP_Loader
     */
    public function get_loader() {
        return $this->loader;
    }

    /**
     * Version abrufen
     *
     * @return string
     */
    public function get_version() {
        return $this->version;
    }
}
