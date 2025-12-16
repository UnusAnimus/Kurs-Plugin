<?php
/**
 * WooCommerce Integration Klasse
 * 
 * Verwaltet die Kurs-Verkäufe über WooCommerce
 *
 * @package ThemeCoursePro
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TCP_WooCommerce {

    /**
     * Instanz
     *
     * @var TCP_WooCommerce
     */
    private static $instance = null;

    /**
     * Singleton Instanz
     *
     * @return TCP_WooCommerce
     */
    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Konstruktor
     */
    private function __construct() {
        if ( ! $this->is_woocommerce_active() ) {
            return;
        }
        
        $this->init_hooks();
    }

    /**
     * Prüfen ob WooCommerce aktiv ist
     *
     * @return bool
     */
    public function is_woocommerce_active() {
        return class_exists( 'WooCommerce' );
    }

    /**
     * Hooks initialisieren
     */
    private function init_hooks() {
        // Produkt-Typ registrieren
        add_filter( 'product_type_selector', array( $this, 'add_course_product_type' ) );
        add_filter( 'woocommerce_product_class', array( $this, 'product_class' ), 10, 2 );
        
        // Produkt-Tabs
        add_filter( 'woocommerce_product_data_tabs', array( $this, 'product_data_tabs' ) );
        add_action( 'woocommerce_product_data_panels', array( $this, 'product_data_panels' ) );
        add_action( 'woocommerce_process_product_meta', array( $this, 'save_product_meta' ) );
        
        // Bestellung abgeschlossen
        add_action( 'woocommerce_order_status_completed', array( $this, 'order_completed' ) );
        add_action( 'woocommerce_order_status_processing', array( $this, 'order_completed' ) );
        
        // Erstattung
        add_action( 'woocommerce_order_status_refunded', array( $this, 'order_refunded' ) );
        add_action( 'woocommerce_order_status_cancelled', array( $this, 'order_cancelled' ) );
        
        // Kurs-Seite Button
        add_action( 'tcp_course_purchase_button', array( $this, 'render_purchase_button' ) );
        
        // Mein Konto
        add_filter( 'woocommerce_account_menu_items', array( $this, 'account_menu_items' ) );
        add_action( 'woocommerce_account_courses_endpoint', array( $this, 'account_courses_content' ) );
        add_action( 'init', array( $this, 'add_endpoints' ) );
        
        // Warenkorb
        add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_add_to_cart' ), 10, 3 );
        
        // Admin-Spalte
        add_filter( 'manage_edit-product_columns', array( $this, 'product_columns' ) );
        add_action( 'manage_product_posts_custom_column', array( $this, 'product_column_content' ), 10, 2 );
    }

    /**
     * Kurs-Produkttyp hinzufügen
     *
     * @param array $types Produkttypen
     * @return array
     */
    public function add_course_product_type( $types ) {
        $types['tcp_course'] = __( 'Kurs', 'theme-course-pro' );
        return $types;
    }

    /**
     * Produktklasse für Kurse
     *
     * @param string $classname Klassenname
     * @param string $product_type Produkttyp
     * @return string
     */
    public function product_class( $classname, $product_type ) {
        if ( $product_type === 'tcp_course' ) {
            return 'WC_Product_TCP_Course';
        }
        return $classname;
    }

    /**
     * Produkt-Daten-Tabs
     *
     * @param array $tabs Tabs
     * @return array
     */
    public function product_data_tabs( $tabs ) {
        $tabs['tcp_course'] = array(
            'label'    => __( 'Kurs-Einstellungen', 'theme-course-pro' ),
            'target'   => 'tcp_course_data',
            'class'    => array( 'show_if_tcp_course', 'show_if_simple' ),
            'priority' => 21,
        );
        return $tabs;
    }

    /**
     * Produkt-Daten-Panels
     */
    public function product_data_panels() {
        global $post;
        
        // Hole alle Kurse
        $courses = get_posts( array(
            'post_type'      => 'tcp_course',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'title',
            'order'          => 'ASC',
        ) );
        
        $linked_course = get_post_meta( $post->ID, '_tcp_linked_course', true );
        $access_duration = get_post_meta( $post->ID, '_tcp_access_duration', true );
        $access_duration_unit = get_post_meta( $post->ID, '_tcp_access_duration_unit', true );
        ?>
        <div id="tcp_course_data" class="panel woocommerce_options_panel">
            <div class="options_group">
                <p class="form-field">
                    <label for="_tcp_linked_course"><?php esc_html_e( 'Verknüpfter Kurs', 'theme-course-pro' ); ?></label>
                    <select id="_tcp_linked_course" name="_tcp_linked_course" class="wc-enhanced-select" style="width: 50%;">
                        <option value=""><?php esc_html_e( '— Kurs auswählen —', 'theme-course-pro' ); ?></option>
                        <?php foreach ( $courses as $course ) : ?>
                            <option value="<?php echo esc_attr( $course->ID ); ?>" <?php selected( $linked_course, $course->ID ); ?>>
                                <?php echo esc_html( $course->post_title ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php echo wc_help_tip( __( 'Der Kurs, zu dem der Käufer Zugang erhält.', 'theme-course-pro' ) ); ?>
                </p>
                
                <p class="form-field">
                    <label for="_tcp_access_duration"><?php esc_html_e( 'Zugriffsdauer', 'theme-course-pro' ); ?></label>
                    <input type="number" id="_tcp_access_duration" name="_tcp_access_duration" 
                           value="<?php echo esc_attr( $access_duration ); ?>" 
                           min="0" step="1" style="width: 80px;">
                    <select id="_tcp_access_duration_unit" name="_tcp_access_duration_unit">
                        <option value="days" <?php selected( $access_duration_unit, 'days' ); ?>>
                            <?php esc_html_e( 'Tage', 'theme-course-pro' ); ?>
                        </option>
                        <option value="months" <?php selected( $access_duration_unit, 'months' ); ?>>
                            <?php esc_html_e( 'Monate', 'theme-course-pro' ); ?>
                        </option>
                        <option value="years" <?php selected( $access_duration_unit, 'years' ); ?>>
                            <?php esc_html_e( 'Jahre', 'theme-course-pro' ); ?>
                        </option>
                        <option value="lifetime" <?php selected( $access_duration_unit, 'lifetime' ); ?>>
                            <?php esc_html_e( 'Lebenslang', 'theme-course-pro' ); ?>
                        </option>
                    </select>
                    <?php echo wc_help_tip( __( 'Wie lange der Käufer Zugriff auf den Kurs hat. 0 oder leer = unbegrenzt.', 'theme-course-pro' ) ); ?>
                </p>
            </div>
            
            <div class="options_group">
                <p class="form-field">
                    <label><?php esc_html_e( 'Einschreibungen', 'theme-course-pro' ); ?></label>
                    <?php
                    if ( $linked_course ) {
                        $enrollment_count = TCP_Enrollment::instance()->get_course_enrollment_count( $linked_course );
                        printf(
                            '<span class="description">%d %s</span>',
                            $enrollment_count,
                            _n( 'Schüler eingeschrieben', 'Schüler eingeschrieben', $enrollment_count, 'theme-course-pro' )
                        );
                    } else {
                        echo '<span class="description">' . esc_html__( 'Kein Kurs verknüpft', 'theme-course-pro' ) . '</span>';
                    }
                    ?>
                </p>
            </div>
        </div>
        <?php
    }

    /**
     * Produkt-Meta speichern
     *
     * @param int $post_id Produkt-ID
     */
    public function save_product_meta( $post_id ) {
        if ( isset( $_POST['_tcp_linked_course'] ) ) {
            update_post_meta( $post_id, '_tcp_linked_course', intval( $_POST['_tcp_linked_course'] ) );
        }
        
        if ( isset( $_POST['_tcp_access_duration'] ) ) {
            update_post_meta( $post_id, '_tcp_access_duration', intval( $_POST['_tcp_access_duration'] ) );
        }
        
        if ( isset( $_POST['_tcp_access_duration_unit'] ) ) {
            update_post_meta( $post_id, '_tcp_access_duration_unit', sanitize_text_field( $_POST['_tcp_access_duration_unit'] ) );
        }
        
        // Kurs auch zurück verknüpfen
        $linked_course = intval( $_POST['_tcp_linked_course'] ?? 0 );
        if ( $linked_course ) {
            update_post_meta( $linked_course, '_tcp_wc_product_id', $post_id );
        }
    }

    /**
     * Bestellung abgeschlossen
     *
     * @param int $order_id Bestell-ID
     */
    public function order_completed( $order_id ) {
        $order = wc_get_order( $order_id );
        
        if ( ! $order ) {
            return;
        }
        
        $user_id = $order->get_user_id();
        
        if ( ! $user_id ) {
            // Gast-Bestellung - User erstellen oder vorhandenen finden
            $user_id = $this->get_or_create_user_from_order( $order );
        }
        
        if ( ! $user_id ) {
            return;
        }
        
        foreach ( $order->get_items() as $item ) {
            $product_id = $item->get_product_id();
            $course_id = get_post_meta( $product_id, '_tcp_linked_course', true );
            
            if ( ! $course_id ) {
                continue;
            }
            
            // Bereits eingeschrieben?
            if ( TCP_Enrollment::instance()->is_enrolled( $user_id, $course_id ) ) {
                continue;
            }
            
            // Ablaufdatum berechnen
            $expires_at = $this->calculate_expiry_date( $product_id );
            
            // Einschreiben
            TCP_Enrollment::instance()->enroll( $user_id, $course_id, array(
                'enrolled_by' => 'woocommerce',
                'order_id'    => $order_id,
                'expires_at'  => $expires_at,
            ) );
            
            // Order Note
            $order->add_order_note(
                sprintf(
                    __( 'Kunde in Kurs "%s" eingeschrieben.', 'theme-course-pro' ),
                    get_the_title( $course_id )
                )
            );
        }
    }

    /**
     * Bestellung erstattet
     *
     * @param int $order_id Bestell-ID
     */
    public function order_refunded( $order_id ) {
        $this->revoke_course_access( $order_id, 'refunded' );
    }

    /**
     * Bestellung storniert
     *
     * @param int $order_id Bestell-ID
     */
    public function order_cancelled( $order_id ) {
        $this->revoke_course_access( $order_id, 'cancelled' );
    }

    /**
     * Kurszugang entziehen
     *
     * @param int    $order_id Bestell-ID
     * @param string $reason Grund
     */
    private function revoke_course_access( $order_id, $reason = 'revoked' ) {
        $order = wc_get_order( $order_id );
        
        if ( ! $order ) {
            return;
        }
        
        $user_id = $order->get_user_id();
        
        if ( ! $user_id ) {
            return;
        }
        
        foreach ( $order->get_items() as $item ) {
            $product_id = $item->get_product_id();
            $course_id = get_post_meta( $product_id, '_tcp_linked_course', true );
            
            if ( ! $course_id ) {
                continue;
            }
            
            // Prüfe ob User andere gültige Bestellungen für diesen Kurs hat
            if ( $this->has_other_valid_orders( $user_id, $course_id, $order_id ) ) {
                continue;
            }
            
            // Zugang entziehen
            global $wpdb;
            $wpdb->update(
                $wpdb->prefix . 'tcp_enrollments',
                array( 'status' => $reason ),
                array( 
                    'user_id'   => $user_id, 
                    'course_id' => $course_id,
                    'order_id'  => $order_id,
                ),
                array( '%s' ),
                array( '%d', '%d', '%d' )
            );
            
            $order->add_order_note(
                sprintf(
                    __( 'Kurszugang für "%s" entzogen (%s).', 'theme-course-pro' ),
                    get_the_title( $course_id ),
                    $reason
                )
            );
        }
    }

    /**
     * Ablaufdatum berechnen
     *
     * @param int $product_id Produkt-ID
     * @return string|null Ablaufdatum
     */
    private function calculate_expiry_date( $product_id ) {
        $duration = get_post_meta( $product_id, '_tcp_access_duration', true );
        $unit = get_post_meta( $product_id, '_tcp_access_duration_unit', true );
        
        if ( ! $duration || $unit === 'lifetime' ) {
            return null; // Unbegrenzt
        }
        
        $now = current_time( 'timestamp' );
        
        switch ( $unit ) {
            case 'days':
                $expires = strtotime( "+{$duration} days", $now );
                break;
            case 'months':
                $expires = strtotime( "+{$duration} months", $now );
                break;
            case 'years':
                $expires = strtotime( "+{$duration} years", $now );
                break;
            default:
                return null;
        }
        
        return date( 'Y-m-d H:i:s', $expires );
    }

    /**
     * Prüfen ob User andere gültige Bestellungen hat
     *
     * @param int $user_id User-ID
     * @param int $course_id Kurs-ID
     * @param int $exclude_order_id Auszuschließende Bestell-ID
     * @return bool
     */
    private function has_other_valid_orders( $user_id, $course_id, $exclude_order_id ) {
        global $wpdb;
        
        $count = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_enrollments 
             WHERE user_id = %d 
             AND course_id = %d 
             AND order_id != %d 
             AND status = 'active'",
            $user_id,
            $course_id,
            $exclude_order_id
        ) );
        
        return $count > 0;
    }

    /**
     * User aus Gast-Bestellung erstellen
     *
     * @param WC_Order $order Bestellung
     * @return int|false User-ID
     */
    private function get_or_create_user_from_order( $order ) {
        $email = $order->get_billing_email();
        
        if ( ! $email ) {
            return false;
        }
        
        // Existierender User?
        $user = get_user_by( 'email', $email );
        if ( $user ) {
            return $user->ID;
        }
        
        // Neuen User erstellen
        $username = sanitize_user( current( explode( '@', $email ) ), true );
        $username = $this->generate_unique_username( $username );
        $password = wp_generate_password();
        
        $user_id = wp_create_user( $username, $password, $email );
        
        if ( is_wp_error( $user_id ) ) {
            return false;
        }
        
        // User-Daten aktualisieren
        wp_update_user( array(
            'ID'           => $user_id,
            'first_name'   => $order->get_billing_first_name(),
            'last_name'    => $order->get_billing_last_name(),
            'display_name' => $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
        ) );
        
        // Bestellung mit User verknüpfen
        $order->set_customer_id( $user_id );
        $order->save();
        
        // Willkommens-E-Mail senden
        wp_new_user_notification( $user_id, null, 'user' );
        
        return $user_id;
    }

    /**
     * Eindeutigen Benutzernamen generieren
     *
     * @param string $username Basis-Benutzername
     * @return string
     */
    private function generate_unique_username( $username ) {
        $original = $username;
        $counter = 1;
        
        while ( username_exists( $username ) ) {
            $username = $original . $counter;
            $counter++;
        }
        
        return $username;
    }

    /**
     * Kauf-Button auf Kursseite
     *
     * @param int $course_id Kurs-ID
     */
    public function render_purchase_button( $course_id ) {
        $product_id = get_post_meta( $course_id, '_tcp_wc_product_id', true );
        
        if ( ! $product_id ) {
            return;
        }
        
        $product = wc_get_product( $product_id );
        
        if ( ! $product || ! $product->is_purchasable() ) {
            return;
        }
        
        // User bereits eingeschrieben?
        if ( is_user_logged_in() && TCP_Enrollment::instance()->is_enrolled( get_current_user_id(), $course_id ) ) {
            ?>
            <div class="tcp-enrolled-notice">
                <span class="tcp-enrolled-badge"><?php echo TCP_Icons::get( 'check-circle', 18 ); ?> <?php esc_html_e( 'Eingeschrieben', 'theme-course-pro' ); ?></span>
                <a href="<?php echo esc_url( get_permalink( $course_id ) ); ?>" class="tcp-btn tcp-btn-primary">
                    <?php esc_html_e( 'Zum Kurs', 'theme-course-pro' ); ?>
                </a>
            </div>
            <?php
            return;
        }
        
        ?>
        <div class="tcp-purchase-box">
            <div class="tcp-price-display">
                <?php if ( $product->is_on_sale() ) : ?>
                    <span class="tcp-price-original"><?php echo $product->get_regular_price() ? wc_price( $product->get_regular_price() ) : ''; ?></span>
                <?php endif; ?>
                <span class="tcp-price-current"><?php echo $product->get_price_html(); ?></span>
            </div>
            
            <form class="cart" action="<?php echo esc_url( $product->add_to_cart_url() ); ?>" method="post">
                <button type="submit" class="tcp-btn tcp-btn-purchase single_add_to_cart_button button alt">
                    <?php echo TCP_Icons::get( 'shopping-cart', 18 ); ?> <?php echo esc_html( $product->single_add_to_cart_text() ); ?>
                </button>
            </form>
            
            <?php
            // Zugriffsdauer anzeigen
            $duration = get_post_meta( $product_id, '_tcp_access_duration', true );
            $unit = get_post_meta( $product_id, '_tcp_access_duration_unit', true );
            
            if ( $duration && $unit !== 'lifetime' ) {
                $unit_labels = array(
                    'days'   => _n( 'Tag', 'Tage', $duration, 'theme-course-pro' ),
                    'months' => _n( 'Monat', 'Monate', $duration, 'theme-course-pro' ),
                    'years'  => _n( 'Jahr', 'Jahre', $duration, 'theme-course-pro' ),
                );
                ?>
                <p class="tcp-access-duration">
                    <?php echo TCP_Icons::get( 'clock', 18 ); ?> <?php printf( __( '%d %s Zugriff', 'theme-course-pro' ), $duration, $unit_labels[ $unit ] ); ?>
                </p>
                <?php
            } elseif ( $unit === 'lifetime' ) {
                ?>
                <p class="tcp-access-duration">
                    <?php echo TCP_Icons::get( 'infinity', 18 ); ?> <?php esc_html_e( 'Lebenslanger Zugriff', 'theme-course-pro' ); ?>
                </p>
                <?php
            }
            ?>
        </div>
        <?php
    }

    /**
     * Warenkorb-Validierung
     *
     * @param bool $valid Gültig
     * @param int  $product_id Produkt-ID
     * @param int  $quantity Menge
     * @return bool
     */
    public function validate_add_to_cart( $valid, $product_id, $quantity ) {
        if ( ! $valid ) {
            return $valid;
        }
        
        $course_id = get_post_meta( $product_id, '_tcp_linked_course', true );
        
        if ( ! $course_id ) {
            return $valid;
        }
        
        // Bereits eingeschrieben?
        if ( is_user_logged_in() && TCP_Enrollment::instance()->is_enrolled( get_current_user_id(), $course_id ) ) {
            wc_add_notice(
                __( 'Sie sind bereits in diesem Kurs eingeschrieben.', 'theme-course-pro' ),
                'error'
            );
            return false;
        }
        
        // Bereits im Warenkorb?
        foreach ( WC()->cart->get_cart() as $cart_item ) {
            if ( $cart_item['product_id'] === $product_id ) {
                wc_add_notice(
                    __( 'Dieser Kurs befindet sich bereits in Ihrem Warenkorb.', 'theme-course-pro' ),
                    'error'
                );
                return false;
            }
        }
        
        return $valid;
    }

    /**
     * Mein Konto Menü erweitern
     *
     * @param array $items Menüpunkte
     * @return array
     */
    public function account_menu_items( $items ) {
        $new_items = array();
        
        foreach ( $items as $key => $label ) {
            $new_items[ $key ] = $label;
            
            // Nach Dashboard einfügen
            if ( $key === 'dashboard' ) {
                $new_items['courses'] = __( 'Meine Kurse', 'theme-course-pro' );
            }
        }
        
        return $new_items;
    }

    /**
     * Endpoints registrieren
     */
    public function add_endpoints() {
        add_rewrite_endpoint( 'courses', EP_ROOT | EP_PAGES );
    }

    /**
     * Meine Kurse Inhalt
     */
    public function account_courses_content() {
        $user_id = get_current_user_id();
        $enrollments = TCP_Enrollment::instance()->get_user_enrollments( $user_id, 'active' );
        ?>
        <h2><?php esc_html_e( 'Meine Kurse', 'theme-course-pro' ); ?></h2>
        
        <?php if ( empty( $enrollments ) ) : ?>
            <p class="woocommerce-message woocommerce-message--info">
                <?php esc_html_e( 'Sie haben noch keine Kurse gekauft.', 'theme-course-pro' ); ?>
                <a href="<?php echo esc_url( get_post_type_archive_link( 'tcp_course' ) ); ?>" class="button">
                    <?php esc_html_e( 'Kurse durchsuchen', 'theme-course-pro' ); ?>
                </a>
            </p>
        <?php else : ?>
            <table class="woocommerce-orders-table shop_table">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Kurs', 'theme-course-pro' ); ?></th>
                        <th><?php esc_html_e( 'Fortschritt', 'theme-course-pro' ); ?></th>
                        <th><?php esc_html_e( 'Zugriff bis', 'theme-course-pro' ); ?></th>
                        <th><?php esc_html_e( 'Aktion', 'theme-course-pro' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $enrollments as $enrollment ) : ?>
                        <tr>
                            <td>
                                <a href="<?php echo esc_url( get_permalink( $enrollment->course_id ) ); ?>">
                                    <?php echo esc_html( $enrollment->course_title ); ?>
                                </a>
                            </td>
                            <td>
                                <div class="tcp-mini-progress">
                                    <div class="tcp-mini-progress-bar" style="width: <?php echo round( $enrollment->progress_percent ?: 0 ); ?>%"></div>
                                </div>
                                <span><?php echo round( $enrollment->progress_percent ?: 0 ); ?>%</span>
                            </td>
                            <td>
                                <?php
                                if ( $enrollment->expires_at ) {
                                    echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $enrollment->expires_at ) ) );
                                } else {
                                    esc_html_e( 'Unbegrenzt', 'theme-course-pro' );
                                }
                                ?>
                            </td>
                            <td>
                                <a href="<?php echo esc_url( get_permalink( $enrollment->course_id ) ); ?>" class="button">
                                    <?php esc_html_e( 'Weiterlernen', 'theme-course-pro' ); ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif;
    }

    /**
     * Admin-Spalte für verknüpften Kurs
     *
     * @param array $columns Spalten
     * @return array
     */
    public function product_columns( $columns ) {
        $new_columns = array();
        
        foreach ( $columns as $key => $label ) {
            $new_columns[ $key ] = $label;
            
            if ( $key === 'name' ) {
                $new_columns['tcp_course'] = __( 'Verknüpfter Kurs', 'theme-course-pro' );
            }
        }
        
        return $new_columns;
    }

    /**
     * Admin-Spalte Inhalt
     *
     * @param string $column Spalte
     * @param int    $post_id Post-ID
     */
    public function product_column_content( $column, $post_id ) {
        if ( $column !== 'tcp_course' ) {
            return;
        }
        
        $course_id = get_post_meta( $post_id, '_tcp_linked_course', true );
        
        if ( $course_id ) {
            $course = get_post( $course_id );
            if ( $course ) {
                echo '<a href="' . esc_url( get_edit_post_link( $course_id ) ) . '">' . 
                     esc_html( $course->post_title ) . '</a>';
            } else {
                echo '—';
            }
        } else {
            echo '—';
        }
    }

    /**
     * WooCommerce Produkt für Kurs erstellen
     *
     * @param int   $course_id Kurs-ID
     * @param array $args Argumente
     * @return int|WP_Error Produkt-ID
     */
    public function create_product_for_course( $course_id, $args = array() ) {
        $course = get_post( $course_id );
        
        if ( ! $course || $course->post_type !== 'tcp_course' ) {
            return new WP_Error( 'invalid_course', __( 'Ungültiger Kurs.', 'theme-course-pro' ) );
        }
        
        $defaults = array(
            'price'         => 0,
            'sale_price'    => '',
            'duration'      => 0,
            'duration_unit' => 'lifetime',
        );
        
        $args = wp_parse_args( $args, $defaults );
        
        // Produkt erstellen
        $product = new WC_Product_Simple();
        $product->set_name( $course->post_title );
        $product->set_status( 'publish' );
        $product->set_catalog_visibility( 'visible' );
        $product->set_description( $course->post_excerpt ?: wp_trim_words( $course->post_content, 50 ) );
        $product->set_regular_price( $args['price'] );
        
        if ( $args['sale_price'] ) {
            $product->set_sale_price( $args['sale_price'] );
        }
        
        $product->set_virtual( true );
        $product->set_sold_individually( true );
        
        // Thumbnail kopieren
        $thumbnail_id = get_post_thumbnail_id( $course_id );
        if ( $thumbnail_id ) {
            $product->set_image_id( $thumbnail_id );
        }
        
        $product_id = $product->save();
        
        // Meta-Daten
        update_post_meta( $product_id, '_tcp_linked_course', $course_id );
        update_post_meta( $product_id, '_tcp_access_duration', $args['duration'] );
        update_post_meta( $product_id, '_tcp_access_duration_unit', $args['duration_unit'] );
        
        // Kurs zurück verknüpfen
        update_post_meta( $course_id, '_tcp_wc_product_id', $product_id );
        
        return $product_id;
    }
}

/**
 * WooCommerce Kurs-Produkttyp Klasse
 */
class WC_Product_TCP_Course extends WC_Product_Simple {
    
    public function __construct( $product = 0 ) {
        $this->product_type = 'tcp_course';
        parent::__construct( $product );
    }
    
    public function get_type() {
        return 'tcp_course';
    }
    
    public function is_virtual() {
        return true;
    }
    
    public function is_sold_individually() {
        return true;
    }
}

// Globale Funktion
function tcp_woocommerce() {
    return TCP_WooCommerce::instance();
}
