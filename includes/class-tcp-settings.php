<?php
/**
 * Settings-Klasse für Theme Course Pro.
 *
 * Verwaltet alle Plugin-Einstellungen zentral.
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

// Verhindere direkten Zugriff.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Klasse TCP_Settings.
 *
 * Zentralisiert alle Plugin-Einstellungen.
 *
 * @since 1.0.0
 */
class TCP_Settings {

    /**
     * Option-Name in der Datenbank.
     *
     * @since 1.0.0
     * @var string
     */
    private const OPTION_NAME = 'tcp_settings';

    /**
     * Die Settings-Tabs.
     *
     * @since 1.0.0
     * @var array
     */
    private array $tabs = array();

    /**
     * Die aktuellen Einstellungen.
     *
     * @since 1.0.0
     * @var array
     */
    private array $settings = array();

    /**
     * Singleton-Instanz.
     *
     * @since 1.0.0
     * @var TCP_Settings|null
     */
    private static ?TCP_Settings $instance = null;

    /**
     * Gibt die Singleton-Instanz zurück.
     *
     * @since 1.0.0
     *
     * @return TCP_Settings Die Instanz.
     */
    public static function get_instance(): TCP_Settings {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Konstruktor.
     *
     * @since 1.0.0
     */
    private function __construct() {
        $this->settings = $this->get_all();
        $this->define_tabs();
    }

    /**
     * Definiert die Settings-Tabs.
     *
     * @since 1.0.0
     *
     * @return void
     */
    private function define_tabs(): void {
        $this->tabs = array(
            'general'      => array(
                'title' => __( 'Allgemein', 'theme-course-pro' ),
                'icon'  => 'settings',
            ),
            'courses'      => array(
                'title' => __( 'Kurse', 'theme-course-pro' ),
                'icon'  => 'book',
            ),
            'quiz'         => array(
                'title' => __( 'Quiz', 'theme-course-pro' ),
                'icon'  => 'help-circle',
            ),
            'gamification' => array(
                'title' => __( 'Gamification', 'theme-course-pro' ),
                'icon'  => 'award',
            ),
            'certificates' => array(
                'title' => __( 'Zertifikate', 'theme-course-pro' ),
                'icon'  => 'file-text',
            ),
            'payments'     => array(
                'title' => __( 'Zahlungen', 'theme-course-pro' ),
                'icon'  => 'credit-card',
            ),
            'ai'           => array(
                'title' => __( 'KI-Integration', 'theme-course-pro' ),
                'icon'  => 'cpu',
            ),
            'emails'       => array(
                'title' => __( 'E-Mails', 'theme-course-pro' ),
                'icon'  => 'mail',
            ),
            'design'       => array(
                'title' => __( 'Design', 'theme-course-pro' ),
                'icon'  => 'palette',
            ),
            'advanced'     => array(
                'title' => __( 'Erweitert', 'theme-course-pro' ),
                'icon'  => 'sliders',
            ),
        );
    }

    /**
     * Initialisiert die Settings.
     *
     * @since 1.0.0
     *
     * @return void
     */
    public function init(): void {
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        // Menu-Registrierung erfolgt über TCP_Admin_Menu
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
    }

    /**
     * Registriert die Settings.
     *
     * @since 1.0.0
     *
     * @return void
     */
    public function register_settings(): void {
        register_setting(
            'tcp_settings_group',
            self::OPTION_NAME,
            array(
                'type'              => 'array',
                'sanitize_callback' => array( $this, 'sanitize_settings' ),
                'default'           => $this->get_defaults(),
            )
        );

        // Allgemeine Einstellungen.
        $this->add_settings_section( 'general', __( 'Allgemeine Einstellungen', 'theme-course-pro' ) );
        $this->add_settings_field( 'general', 'course_slug', __( 'Kurs-URL-Slug', 'theme-course-pro' ), 'text', 'kurse' );
        $this->add_settings_field( 'general', 'lessons_per_page', __( 'Lektionen pro Seite', 'theme-course-pro' ), 'number', 10 );
        $this->add_settings_field( 'general', 'enable_comments', __( 'Kommentare aktivieren', 'theme-course-pro' ), 'checkbox', true );
        $this->add_settings_field( 'general', 'enable_reviews', __( 'Bewertungen aktivieren', 'theme-course-pro' ), 'checkbox', true );

        // Kurs-Einstellungen.
        $this->add_settings_section( 'courses', __( 'Kurs-Einstellungen', 'theme-course-pro' ) );
        $this->add_settings_field( 'courses', 'auto_complete_lessons', __( 'Lektionen automatisch abschließen', 'theme-course-pro' ), 'checkbox', false );
        $this->add_settings_field( 'courses', 'require_lesson_order', __( 'Lektionsreihenfolge erzwingen', 'theme-course-pro' ), 'checkbox', false );
        $this->add_settings_field( 'courses', 'show_course_duration', __( 'Kursdauer anzeigen', 'theme-course-pro' ), 'checkbox', true );
        $this->add_settings_field( 'courses', 'show_enrolled_count', __( 'Eingeschriebene anzeigen', 'theme-course-pro' ), 'checkbox', true );

        // Quiz-Einstellungen.
        $this->add_settings_section( 'quiz', __( 'Quiz-Einstellungen', 'theme-course-pro' ) );
        $this->add_settings_field( 'quiz', 'default_passing_score', __( 'Standard-Bestehensgrenze (%)', 'theme-course-pro' ), 'number', 70 );
        $this->add_settings_field( 'quiz', 'default_max_attempts', __( 'Standard Max. Versuche', 'theme-course-pro' ), 'number', 3 );
        $this->add_settings_field( 'quiz', 'show_correct_answers', __( 'Richtige Antworten zeigen', 'theme-course-pro' ), 'checkbox', true );
        $this->add_settings_field( 'quiz', 'randomize_questions', __( 'Fragen zufällig sortieren', 'theme-course-pro' ), 'checkbox', false );

        // Gamification-Einstellungen.
        $this->add_settings_section( 'gamification', __( 'Gamification-Einstellungen', 'theme-course-pro' ) );
        $this->add_settings_field( 'gamification', 'enable_points', __( 'Punkte-System aktivieren', 'theme-course-pro' ), 'checkbox', true );
        $this->add_settings_field( 'gamification', 'enable_badges', __( 'Badges aktivieren', 'theme-course-pro' ), 'checkbox', true );
        $this->add_settings_field( 'gamification', 'enable_leaderboard', __( 'Leaderboard aktivieren', 'theme-course-pro' ), 'checkbox', true );
        $this->add_settings_field( 'gamification', 'enable_streaks', __( 'Streak-System aktivieren', 'theme-course-pro' ), 'checkbox', true );
        $this->add_settings_field( 'gamification', 'points_lesson_complete', __( 'Punkte pro Lektion', 'theme-course-pro' ), 'number', 10 );
        $this->add_settings_field( 'gamification', 'points_course_complete', __( 'Punkte pro Kurs', 'theme-course-pro' ), 'number', 100 );
        $this->add_settings_field( 'gamification', 'points_quiz_pass', __( 'Punkte pro Quiz', 'theme-course-pro' ), 'number', 25 );

        // Zertifikat-Einstellungen.
        $this->add_settings_section( 'certificates', __( 'Zertifikat-Einstellungen', 'theme-course-pro' ) );
        $this->add_settings_field( 'certificates', 'enable_certificates', __( 'Zertifikate aktivieren', 'theme-course-pro' ), 'checkbox', true );
        $this->add_settings_field( 'certificates', 'certificate_prefix', __( 'Zertifikatsnummer-Präfix', 'theme-course-pro' ), 'text', 'TCP' );
        $this->add_settings_field( 'certificates', 'certificate_validity', __( 'Gültigkeit (Monate, 0=unbegrenzt)', 'theme-course-pro' ), 'number', 0 );

        // KI-Einstellungen.
        $this->add_settings_section( 'ai', __( 'KI-Integration', 'theme-course-pro' ) );
        $this->add_settings_field( 'ai', 'enable_ai', __( 'KI-Funktionen aktivieren', 'theme-course-pro' ), 'checkbox', false );
        $this->add_settings_field( 'ai', 'ai_provider', __( 'KI-Anbieter', 'theme-course-pro' ), 'select', 'openai', array(
            'options' => array(
                'openai'    => 'OpenAI (GPT)',
                'anthropic' => 'Anthropic (Claude)',
                'google'    => 'Google (Gemini)',
            ),
        ) );
        $this->add_settings_field( 'ai', 'ai_model', __( 'Modell', 'theme-course-pro' ), 'text', 'gpt-4o-mini' );
        $this->add_settings_field( 'ai', 'ai_api_key', __( 'API-Schlüssel', 'theme-course-pro' ), 'password', '' );

        // Zahlungs-Einstellungen.
        $this->add_settings_section( 'payments', __( 'Zahlungs-Einstellungen', 'theme-course-pro' ) );
        $this->add_settings_field( 'payments', 'currency', __( 'Währung', 'theme-course-pro' ), 'select', 'EUR', array(
            'options' => array(
                'EUR' => 'Euro (€)',
                'USD' => 'US Dollar ($)',
                'GBP' => 'Britisches Pfund (£)',
                'CHF' => 'Schweizer Franken (CHF)',
            ),
        ) );
        $this->add_settings_field( 'payments', 'enable_woocommerce', __( 'WooCommerce Integration', 'theme-course-pro' ), 'checkbox', false );
        $this->add_settings_field( 'payments', 'enable_stripe', __( 'Stripe Direktzahlung', 'theme-course-pro' ), 'checkbox', false );
        $this->add_settings_field( 'payments', 'stripe_publishable_key', __( 'Stripe Publishable Key', 'theme-course-pro' ), 'text', '' );
        $this->add_settings_field( 'payments', 'stripe_secret_key', __( 'Stripe Secret Key', 'theme-course-pro' ), 'password', '' );

        // E-Mail-Einstellungen.
        $this->add_settings_section( 'emails', __( 'E-Mail-Einstellungen', 'theme-course-pro' ) );
        $this->add_settings_field( 'emails', 'email_from_name', __( 'Absender-Name', 'theme-course-pro' ), 'text', get_bloginfo( 'name' ) );
        $this->add_settings_field( 'emails', 'email_from_address', __( 'Absender-E-Mail', 'theme-course-pro' ), 'email', get_option( 'admin_email' ) );
        $this->add_settings_field( 'emails', 'enable_welcome_email', __( 'Willkommens-E-Mail senden', 'theme-course-pro' ), 'checkbox', true );
        $this->add_settings_field( 'emails', 'enable_completion_email', __( 'Abschluss-E-Mail senden', 'theme-course-pro' ), 'checkbox', true );
        $this->add_settings_field( 'emails', 'enable_certificate_email', __( 'Zertifikat-E-Mail senden', 'theme-course-pro' ), 'checkbox', true );
        $this->add_settings_field( 'emails', 'enable_reminder_email', __( 'Erinnerungs-E-Mails senden', 'theme-course-pro' ), 'checkbox', false );

        // Design-Einstellungen.
        $this->add_settings_section( 'design', __( 'Design-Einstellungen', 'theme-course-pro' ) );
        $this->add_settings_field( 'design', 'primary_color', __( 'Primärfarbe', 'theme-course-pro' ), 'color', '#0073aa' );
        $this->add_settings_field( 'design', 'course_layout', __( 'Kurs-Layout', 'theme-course-pro' ), 'select', 'sidebar', array(
            'options' => array(
                'sidebar' => __( 'Mit Seitenleiste', 'theme-course-pro' ),
                'full'    => __( 'Volle Breite', 'theme-course-pro' ),
                'focused' => __( 'Fokussiert (Netflix-Style)', 'theme-course-pro' ),
            ),
        ) );
        $this->add_settings_field( 'design', 'course_card_style', __( 'Kurs-Karten Stil', 'theme-course-pro' ), 'select', 'card', array(
            'options' => array(
                'card'    => __( 'Karten', 'theme-course-pro' ),
                'list'    => __( 'Liste', 'theme-course-pro' ),
                'grid'    => __( 'Grid', 'theme-course-pro' ),
            ),
        ) );

        // Erweiterte Einstellungen.
        $this->add_settings_section( 'advanced', __( 'Erweiterte Einstellungen', 'theme-course-pro' ) );
        $this->add_settings_field( 'advanced', 'debug_mode', __( 'Debug-Modus', 'theme-course-pro' ), 'checkbox', false );
        $this->add_settings_field( 'advanced', 'delete_data_on_uninstall', __( 'Daten bei Deinstallation löschen', 'theme-course-pro' ), 'checkbox', false );
        $this->add_settings_field( 'advanced', 'cache_duration', __( 'Cache-Dauer (Minuten)', 'theme-course-pro' ), 'number', 60 );
        $this->add_settings_field( 'advanced', 'api_rate_limit', __( 'API Rate Limit (Requests/Minute)', 'theme-course-pro' ), 'number', 60 );
    }

    /**
     * Fügt eine Settings-Section hinzu.
     *
     * @since 1.0.0
     *
     * @param string $id    Die Section-ID.
     * @param string $title Der Titel.
     *
     * @return void
     */
    private function add_settings_section( string $id, string $title ): void {
        add_settings_section(
            'tcp_section_' . $id,
            $title,
            array( $this, 'render_section_description' ),
            'tcp_settings_' . $id
        );
    }

    /**
     * Fügt ein Settings-Feld hinzu.
     *
     * @since 1.0.0
     *
     * @param string $section Der Section-Name.
     * @param string $id      Die Feld-ID.
     * @param string $title   Der Titel.
     * @param string $type    Der Feld-Typ.
     * @param mixed  $default Der Standardwert.
     * @param array  $args    Zusätzliche Argumente.
     *
     * @return void
     */
    private function add_settings_field( string $section, string $id, string $title, string $type, $default, array $args = array() ): void {
        $field_args = array_merge(
            array(
                'id'      => $id,
                'type'    => $type,
                'default' => $default,
                'section' => $section,
            ),
            $args
        );

        add_settings_field(
            'tcp_' . $id,
            $title,
            array( $this, 'render_field' ),
            'tcp_settings_' . $section,
            'tcp_section_' . $section,
            $field_args
        );
    }

    /**
     * Rendert die Section-Beschreibung.
     *
     * @since 1.0.0
     *
     * @param array $args Die Section-Argumente.
     *
     * @return void
     */
    public function render_section_description( array $args ): void {
        // Kann für Beschreibungen erweitert werden.
    }

    /**
     * Rendert ein Settings-Feld.
     *
     * @since 1.0.0
     *
     * @param array $args Die Feld-Argumente.
     *
     * @return void
     */
    public function render_field( array $args ): void {
        $id      = $args['id'];
        $type    = $args['type'];
        $default = $args['default'];
        $value   = $this->get( $id, $default );
        $name    = self::OPTION_NAME . '[' . $id . ']';

        switch ( $type ) {
            case 'checkbox':
                printf(
                    '<label><input type="checkbox" name="%s" value="1" %s /> %s</label>',
                    esc_attr( $name ),
                    checked( $value, true, false ),
                    esc_html__( 'Aktiviert', 'theme-course-pro' )
                );
                break;

            case 'number':
                printf(
                    '<input type="number" name="%s" value="%s" class="small-text" min="0" />',
                    esc_attr( $name ),
                    esc_attr( $value )
                );
                break;

            case 'email':
                printf(
                    '<input type="email" name="%s" value="%s" class="regular-text" />',
                    esc_attr( $name ),
                    esc_attr( $value )
                );
                break;

            case 'password':
                $display_value = ! empty( $value ) ? '••••••••••••' : '';
                printf(
                    '<input type="password" name="%s" value="" class="regular-text" placeholder="%s" autocomplete="new-password" />',
                    esc_attr( $name ),
                    esc_attr( $display_value )
                );
                if ( ! empty( $value ) ) {
                    echo '<p class="description">' . esc_html__( 'Leer lassen um den aktuellen Wert beizubehalten.', 'theme-course-pro' ) . '</p>';
                }
                break;

            case 'textarea':
                printf(
                    '<textarea name="%s" rows="5" class="large-text">%s</textarea>',
                    esc_attr( $name ),
                    esc_textarea( $value )
                );
                break;

            case 'select':
                $options = $args['options'] ?? array();
                echo '<select name="' . esc_attr( $name ) . '">';
                foreach ( $options as $option_value => $option_label ) {
                    printf(
                        '<option value="%s" %s>%s</option>',
                        esc_attr( $option_value ),
                        selected( $value, $option_value, false ),
                        esc_html( $option_label )
                    );
                }
                echo '</select>';
                break;

            case 'text':
            default:
                printf(
                    '<input type="text" name="%s" value="%s" class="regular-text" />',
                    esc_attr( $name ),
                    esc_attr( $value )
                );
                break;
        }

        if ( ! empty( $args['description'] ) ) {
            echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
        }
    }

    /**
     * Rendert die Settings-Seite.
     * Menu-Registrierung erfolgt über TCP_Admin_Menu::register_menu()
     *
     * @since 1.0.0
     *
     * @return void
     */
    public function render_settings_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Keine Berechtigung.', 'theme-course-pro' ) );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $active_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'general';
        ?>
        <div class="wrap tcp-settings-page">
            <h1><?php echo TCP_Icons::get( 'settings', 24 ); ?> <?php esc_html_e( 'Theme Course Pro Einstellungen', 'theme-course-pro' ); ?></h1>
            
            <nav class="nav-tab-wrapper tcp-settings-tabs">
                <?php foreach ( $this->tabs as $tab_id => $tab ) : ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=tcp-settings&tab=' . $tab_id ) ); ?>" 
                       class="nav-tab <?php echo $active_tab === $tab_id ? 'nav-tab-active' : ''; ?>">
                        <?php echo TCP_Icons::get( $tab['icon'], 18 ); ?>
                        <?php echo esc_html( $tab['title'] ); ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <form method="post" action="options.php" class="tcp-settings-form">
                <?php
                settings_fields( 'tcp_settings_group' );
                do_settings_sections( 'tcp_settings_' . $active_tab );
                submit_button( __( 'Einstellungen speichern', 'theme-course-pro' ) );
                ?>
            </form>

            <?php if ( 'advanced' === $active_tab ) : ?>
                <div class="tcp-settings-tools">
                    <h2><?php echo TCP_Icons::get( 'tool', 20 ); ?> <?php esc_html_e( 'Werkzeuge', 'theme-course-pro' ); ?></h2>
                    
                    <div class="tcp-tool-buttons">
                        <button type="button" class="button" id="tcp-clear-cache">
                            <?php echo TCP_Icons::get( 'refresh-cw', 18 ); ?>
                            <?php esc_html_e( 'Cache leeren', 'theme-course-pro' ); ?>
                        </button>
                        
                        <button type="button" class="button" id="tcp-clear-logs">
                            <?php echo TCP_Icons::get( 'trash-2', 18 ); ?>
                            <?php esc_html_e( 'Alte Logs löschen', 'theme-course-pro' ); ?>
                        </button>
                        
                        <button type="button" class="button" id="tcp-export-settings">
                            <?php echo TCP_Icons::get( 'download', 18 ); ?>
                            <?php esc_html_e( 'Einstellungen exportieren', 'theme-course-pro' ); ?>
                        </button>
                        
                        <button type="button" class="button" id="tcp-import-settings">
                            <?php echo TCP_Icons::get( 'upload', 18 ); ?>
                            <?php esc_html_e( 'Einstellungen importieren', 'theme-course-pro' ); ?>
                        </button>
                    </div>

                    <?php if ( $this->get( 'debug_mode', false ) ) : ?>
                        <div class="tcp-debug-info">
                            <h3><?php echo TCP_Icons::get( 'info', 18 ); ?> <?php esc_html_e( 'Debug-Informationen', 'theme-course-pro' ); ?></h3>
                            <table class="widefat">
                                <tr>
                                    <th><?php esc_html_e( 'Plugin-Version', 'theme-course-pro' ); ?></th>
                                    <td><?php echo esc_html( TCP_VERSION ); ?></td>
                                </tr>
                                <tr>
                                    <th><?php esc_html_e( 'WordPress-Version', 'theme-course-pro' ); ?></th>
                                    <td><?php echo esc_html( get_bloginfo( 'version' ) ); ?></td>
                                </tr>
                                <tr>
                                    <th><?php esc_html_e( 'PHP-Version', 'theme-course-pro' ); ?></th>
                                    <td><?php echo esc_html( phpversion() ); ?></td>
                                </tr>
                                <tr>
                                    <th><?php esc_html_e( 'WooCommerce', 'theme-course-pro' ); ?></th>
                                    <td><?php echo class_exists( 'WooCommerce' ) ? esc_html( WC()->version ) : esc_html__( 'Nicht aktiv', 'theme-course-pro' ); ?></td>
                                </tr>
                                <?php
                                $log_stats = TCP_Logger::get_statistics();
                                ?>
                                <tr>
                                    <th><?php esc_html_e( 'Log-Dateien', 'theme-course-pro' ); ?></th>
                                    <td><?php echo esc_html( $log_stats['total_files'] . ' (' . $log_stats['total_size_formatted'] . ')' ); ?></td>
                                </tr>
                                <tr>
                                    <th><?php esc_html_e( 'Fehler heute', 'theme-course-pro' ); ?></th>
                                    <td><?php echo esc_html( $log_stats['errors_today'] ); ?></td>
                                </tr>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <style>
            .tcp-settings-page .nav-tab {
                display: inline-flex;
                align-items: center;
                gap: 6px;
            }
            .tcp-settings-page .nav-tab svg {
                width: 18px;
                height: 18px;
            }
            .tcp-settings-tools {
                margin-top: 30px;
                padding: 20px;
                background: #fff;
                border: 1px solid #ccd0d4;
            }
            .tcp-tool-buttons {
                display: flex;
                gap: 10px;
                flex-wrap: wrap;
                margin-top: 15px;
            }
            .tcp-tool-buttons .button {
                display: inline-flex;
                align-items: center;
                gap: 6px;
            }
            .tcp-debug-info {
                margin-top: 20px;
            }
            .tcp-debug-info table {
                margin-top: 10px;
            }
        </style>
        <?php
    }

    /**
     * Lädt Scripts und Styles für die Settings-Seite.
     *
     * @since 1.0.0
     *
     * @param string $hook Der aktuelle Admin-Hook.
     *
     * @return void
     */
    public function enqueue_scripts( string $hook ): void {
        if ( 'theme-course-pro_page_tcp-settings' !== $hook ) {
            return;
        }

        wp_enqueue_script(
            'tcp-settings',
            TCP_PLUGIN_URL . 'admin/js/tcp-settings.js',
            array( 'jquery' ),
            TCP_VERSION,
            true
        );

        wp_localize_script( 'tcp-settings', 'tcpSettings', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'tcp_settings' ),
            'strings' => array(
                'confirmClearCache' => __( 'Cache wirklich leeren?', 'theme-course-pro' ),
                'confirmClearLogs'  => __( 'Alte Log-Dateien wirklich löschen?', 'theme-course-pro' ),
                'cacheCleared'      => __( 'Cache wurde geleert.', 'theme-course-pro' ),
                'logsCleared'       => __( 'Logs wurden gelöscht.', 'theme-course-pro' ),
                'error'             => __( 'Ein Fehler ist aufgetreten.', 'theme-course-pro' ),
            ),
        ) );
    }

    /**
     * Sanitisiert die Settings.
     *
     * @since 1.0.0
     *
     * @param array $input Die zu sanitisierenden Daten.
     *
     * @return array Die sanitisierten Daten.
     */
    public function sanitize_settings( array $input ): array {
        $sanitized = array();
        $current   = $this->get_all();

        // Text-Felder.
        $text_fields = array( 'course_slug', 'certificate_prefix', 'ai_model', 'email_from_name', 'stripe_publishable_key' );
        foreach ( $text_fields as $field ) {
            if ( isset( $input[ $field ] ) ) {
                $sanitized[ $field ] = sanitize_text_field( $input[ $field ] );
            }
        }

        // Numerische Felder.
        $number_fields = array(
            'lessons_per_page',
            'default_passing_score',
            'default_max_attempts',
            'points_lesson_complete',
            'points_course_complete',
            'points_quiz_pass',
            'certificate_validity',
            'cache_duration',
            'api_rate_limit',
        );
        foreach ( $number_fields as $field ) {
            if ( isset( $input[ $field ] ) ) {
                $sanitized[ $field ] = absint( $input[ $field ] );
            }
        }

        // Checkbox-Felder.
        $checkbox_fields = array(
            'enable_comments',
            'enable_reviews',
            'auto_complete_lessons',
            'require_lesson_order',
            'show_course_duration',
            'show_enrolled_count',
            'show_correct_answers',
            'randomize_questions',
            'enable_points',
            'enable_badges',
            'enable_leaderboard',
            'enable_streaks',
            'enable_certificates',
            'enable_ai',
            'enable_woocommerce',
            'enable_stripe',
            'enable_welcome_email',
            'enable_completion_email',
            'enable_certificate_email',
            'enable_reminder_email',
            'debug_mode',
            'delete_data_on_uninstall',
        );
        foreach ( $checkbox_fields as $field ) {
            $sanitized[ $field ] = ! empty( $input[ $field ] );
        }

        // E-Mail-Feld.
        if ( isset( $input['email_from_address'] ) ) {
            $sanitized['email_from_address'] = sanitize_email( $input['email_from_address'] );
        }

        // Select-Felder.
        if ( isset( $input['ai_provider'] ) ) {
            $allowed = array( 'openai', 'anthropic', 'google' );
            $sanitized['ai_provider'] = in_array( $input['ai_provider'], $allowed, true )
                ? $input['ai_provider']
                : 'openai';
        }

        // Währung.
        if ( isset( $input['currency'] ) ) {
            $allowed = array( 'EUR', 'USD', 'GBP', 'CHF' );
            $sanitized['currency'] = in_array( $input['currency'], $allowed, true )
                ? $input['currency']
                : 'EUR';
        }

        // Kurs-Layout.
        if ( isset( $input['course_layout'] ) ) {
            $allowed = array( 'sidebar', 'full', 'focused' );
            $sanitized['course_layout'] = in_array( $input['course_layout'], $allowed, true )
                ? $input['course_layout']
                : 'sidebar';
        }

        // Kurs-Karten Stil.
        if ( isset( $input['course_card_style'] ) ) {
            $allowed = array( 'card', 'list', 'grid' );
            $sanitized['course_card_style'] = in_array( $input['course_card_style'], $allowed, true )
                ? $input['course_card_style']
                : 'card';
        }

        // Farbe.
        if ( isset( $input['primary_color'] ) ) {
            $sanitized['primary_color'] = sanitize_hex_color( $input['primary_color'] ) ?: '#0073aa';
        }

        // API-Key (verschlüsselt speichern).
        if ( ! empty( $input['ai_api_key'] ) ) {
            TCP_Security::store_api_key( 'ai', $input['ai_api_key'] );
            $sanitized['ai_api_key'] = '**encrypted**';
        } elseif ( isset( $current['ai_api_key'] ) ) {
            $sanitized['ai_api_key'] = $current['ai_api_key'];
        }

        // Stripe Secret Key (verschlüsselt speichern).
        if ( ! empty( $input['stripe_secret_key'] ) ) {
            TCP_Security::store_api_key( 'stripe', $input['stripe_secret_key'] );
            $sanitized['stripe_secret_key'] = '**encrypted**';
        } elseif ( isset( $current['stripe_secret_key'] ) ) {
            $sanitized['stripe_secret_key'] = $current['stripe_secret_key'];
        }

        TCP_Logger::info( 'Settings updated', 'settings' );

        return array_merge( $current, $sanitized );
    }

    /**
     * Holt alle Einstellungen.
     *
     * @since 1.0.0
     *
     * @return array Die Einstellungen.
     */
    public function get_all(): array {
        $settings = get_option( self::OPTION_NAME, array() );
        return array_merge( $this->get_defaults(), $settings );
    }

    /**
     * Holt eine einzelne Einstellung.
     *
     * @since 1.0.0
     *
     * @param string $key     Der Schlüssel.
     * @param mixed  $default Der Standardwert.
     *
     * @return mixed Der Wert.
     */
    public function get( string $key, $default = null ) {
        if ( empty( $this->settings ) ) {
            $this->settings = $this->get_all();
        }

        return $this->settings[ $key ] ?? $default ?? $this->get_defaults()[ $key ] ?? null;
    }

    /**
     * Setzt eine Einstellung.
     *
     * @since 1.0.0
     *
     * @param string $key   Der Schlüssel.
     * @param mixed  $value Der Wert.
     *
     * @return bool True bei Erfolg.
     */
    public function set( string $key, $value ): bool {
        $this->settings[ $key ] = $value;
        return update_option( self::OPTION_NAME, $this->settings );
    }

    /**
     * Gibt die Standard-Einstellungen zurück.
     *
     * @since 1.0.0
     *
     * @return array Die Standardwerte.
     */
    public function get_defaults(): array {
        return array(
            // Allgemein.
            'course_slug'              => 'kurse',
            'lessons_per_page'         => 10,
            'enable_comments'          => true,
            'enable_reviews'           => true,
            
            // Kurse.
            'auto_complete_lessons'    => false,
            'require_lesson_order'     => false,
            'show_course_duration'     => true,
            'show_enrolled_count'      => true,
            
            // Quiz.
            'default_passing_score'    => 70,
            'default_max_attempts'     => 3,
            'show_correct_answers'     => true,
            'randomize_questions'      => false,
            
            // Gamification.
            'enable_points'            => true,
            'enable_badges'            => true,
            'enable_leaderboard'       => true,
            'enable_streaks'           => true,
            'points_lesson_complete'   => 10,
            'points_course_complete'   => 100,
            'points_quiz_pass'         => 25,
            
            // Zertifikate.
            'enable_certificates'      => true,
            'certificate_prefix'       => 'TCP',
            'certificate_validity'     => 0,
            
            // Zahlungen.
            'currency'                 => 'EUR',
            'enable_woocommerce'       => false,
            'enable_stripe'            => false,
            'stripe_publishable_key'   => '',
            'stripe_secret_key'        => '',
            
            // KI.
            'enable_ai'                => false,
            'ai_provider'              => 'openai',
            'ai_model'                 => 'gpt-4o-mini',
            'ai_api_key'               => '',
            
            // E-Mails.
            'email_from_name'          => get_bloginfo( 'name' ),
            'email_from_address'       => get_option( 'admin_email' ),
            'enable_welcome_email'     => true,
            'enable_completion_email'  => true,
            'enable_certificate_email' => true,
            'enable_reminder_email'    => false,
            
            // Design.
            'primary_color'            => '#0073aa',
            'course_layout'            => 'sidebar',
            'course_card_style'        => 'card',
            
            // Erweitert.
            'debug_mode'               => false,
            'delete_data_on_uninstall' => false,
            'cache_duration'           => 60,
            'api_rate_limit'           => 60,
        );
    }

    /**
     * Exportiert die Einstellungen als JSON.
     *
     * @since 1.0.0
     *
     * @return string Die JSON-Daten.
     */
    public function export(): string {
        $settings = $this->get_all();
        
        // Sensible Daten entfernen.
        unset( $settings['ai_api_key'] );
        
        return wp_json_encode( $settings, JSON_PRETTY_PRINT );
    }

    /**
     * Importiert Einstellungen aus JSON.
     *
     * @since 1.0.0
     *
     * @param string $json Die JSON-Daten.
     *
     * @return bool True bei Erfolg.
     */
    public function import( string $json ): bool {
        $data = json_decode( $json, true );
        
        if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $data ) ) {
            return false;
        }

        // Validiere und sanitisiere die Daten.
        $sanitized = $this->sanitize_settings( $data );
        
        $this->settings = $sanitized;
        return update_option( self::OPTION_NAME, $sanitized );
    }
}
