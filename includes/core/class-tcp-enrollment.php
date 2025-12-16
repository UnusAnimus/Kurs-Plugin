<?php
/**
 * Enrollment (Einschreibung) Klasse
 * 
 * Verwaltet Kurs-Einschreibungen der Schüler
 *
 * @package ThemeCoursePro
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TCP_Enrollment {

    /**
     * Instanz
     *
     * @var TCP_Enrollment
     */
    private static $instance = null;

    /**
     * Singleton Instanz
     *
     * @return TCP_Enrollment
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
        // AJAX Hooks
        add_action( 'wp_ajax_tcp_enroll', array( $this, 'ajax_enroll' ) );
        add_action( 'wp_ajax_tcp_unenroll', array( $this, 'ajax_unenroll' ) );
        
        // POST Handler für Formular-Einschreibung
        add_action( 'init', array( $this, 'handle_enrollment_form' ) );
        
        // WooCommerce Integration
        add_action( 'woocommerce_order_status_completed', array( $this, 'process_woocommerce_order' ) );
    }

    /**
     * Verarbeite POST-Formular-Einschreibung
     */
    public function handle_enrollment_form() {
        // Prüfe ob Einschreibe-Formular abgeschickt wurde
        if ( ! isset( $_POST['tcp_enroll'] ) || ! isset( $_POST['tcp_enroll_nonce'] ) ) {
            return;
        }
        
        // Verifiziere Nonce
        if ( ! wp_verify_nonce( $_POST['tcp_enroll_nonce'], 'tcp_enroll' ) ) {
            wp_die( __( 'Sicherheitsprüfung fehlgeschlagen.', 'theme-course-pro' ) );
        }
        
        // Prüfe Login
        if ( ! is_user_logged_in() ) {
            // Speichere Ziel-URL und leite zum Login
            $course_id = isset( $_POST['course_id'] ) ? intval( $_POST['course_id'] ) : 0;
            if ( $course_id ) {
                $redirect = add_query_arg( 'tcp_enroll_after_login', $course_id, wp_login_url( get_permalink( $course_id ) ) );
                wp_redirect( $redirect );
                exit;
            }
            return;
        }
        
        $course_id = isset( $_POST['course_id'] ) ? intval( $_POST['course_id'] ) : 0;
        
        if ( ! $course_id ) {
            return;
        }
        
        $user_id = get_current_user_id();
        
        // Prüfe ob kostenpflichtig
        if ( $this->is_course_paid( $course_id ) ) {
            // Hole WooCommerce Produkt
            $wc_product_id = get_post_meta( $course_id, '_tcp_wc_product_id', true );
            
            if ( $wc_product_id && function_exists( 'wc_get_product' ) ) {
                $product = wc_get_product( $wc_product_id );
                if ( $product ) {
                    // Zum Warenkorb weiterleiten
                    wp_redirect( $product->add_to_cart_url() );
                    exit;
                }
            }
            
            // Fehler - kostenpflichtig aber kein Produkt
            wp_redirect( add_query_arg( 'tcp_error', 'paid_course', get_permalink( $course_id ) ) );
            exit;
        }
        
        // Kostenlos einschreiben
        $result = $this->enroll( $user_id, $course_id );
        
        if ( $result ) {
            // Erfolgreich - zur Kursseite mit Erfolgsmeldung
            wp_redirect( add_query_arg( 'tcp_enrolled', '1', get_permalink( $course_id ) ) );
            exit;
        } else {
            // Fehler
            wp_redirect( add_query_arg( 'tcp_error', 'enrollment_failed', get_permalink( $course_id ) ) );
            exit;
        }
    }

    /**
     * Einschreibung abrufen
     *
     * @param int $user_id User ID
     * @param int $course_id Kurs ID
     * @return object|null Einschreibungs-Objekt
     */
    public function get_enrollment( $user_id, $course_id ) {
        global $wpdb;
        
        $enrollment = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tcp_enrollments 
             WHERE user_id = %d AND course_id = %d",
            $user_id,
            $course_id
        ) );
        
        return $enrollment;
    }

    /**
     * Prüfen ob User eingeschrieben ist
     *
     * @param int $user_id User ID
     * @param int $course_id Kurs ID
     * @return bool
     */
    public function is_enrolled( $user_id, $course_id ) {
        $enrollment = $this->get_enrollment( $user_id, $course_id );
        return $enrollment && $enrollment->status === 'active';
    }

    /**
     * User in Kurs einschreiben
     *
     * @param int    $user_id User ID
     * @param int    $course_id Kurs ID
     * @param array  $args Zusätzliche Argumente
     * @return int|false Enrollment ID oder false
     */
    public function enroll( $user_id, $course_id, $args = array() ) {
        global $wpdb;
        
        // Prüfe ob bereits eingeschrieben
        $existing = $this->get_enrollment( $user_id, $course_id );
        
        if ( $existing ) {
            // Reaktiviere wenn inaktiv
            if ( $existing->status !== 'active' ) {
                $wpdb->update(
                    $wpdb->prefix . 'tcp_enrollments',
                    array(
                        'status'      => 'active',
                        'enrolled_at' => current_time( 'mysql' ),
                    ),
                    array( 'id' => $existing->id ),
                    array( '%s', '%s' ),
                    array( '%d' )
                );
                
                do_action( 'tcp_user_enrolled', $user_id, $course_id, $existing->id );
                return $existing->id;
            }
            
            return $existing->id;
        }
        
        // Standardwerte
        $defaults = array(
            'enrolled_by' => 'self',
            'order_id'    => 0,
            'expires_at'  => null,
        );
        
        $args = wp_parse_args( $args, $defaults );
        
        // Neue Einschreibung erstellen
        $result = $wpdb->insert(
            $wpdb->prefix . 'tcp_enrollments',
            array(
                'user_id'     => $user_id,
                'course_id'   => $course_id,
                'status'      => 'active',
                'enrolled_by' => $args['enrolled_by'],
                'order_id'    => $args['order_id'],
                'enrolled_at' => current_time( 'mysql' ),
                'expires_at'  => $args['expires_at'],
            ),
            array( '%d', '%d', '%s', '%s', '%d', '%s', '%s' )
        );
        
        if ( $result ) {
            $enrollment_id = $wpdb->insert_id;
            
            // Fortschritt initialisieren
            TCP_Progress::instance()->update_progress( $user_id, $course_id, array(
                'status' => 'in_progress',
            ) );
            
            // Aktion auslösen
            do_action( 'tcp_user_enrolled', $user_id, $course_id, $enrollment_id );
            
            // E-Mail senden
            $this->send_enrollment_email( $user_id, $course_id );
            
            return $enrollment_id;
        }
        
        return false;
    }

    /**
     * User aus Kurs abmelden
     *
     * @param int  $user_id User ID
     * @param int  $course_id Kurs ID
     * @param bool $hard_delete Komplett löschen statt nur Status ändern
     * @return bool
     */
    public function unenroll( $user_id, $course_id, $hard_delete = false ) {
        global $wpdb;
        
        $enrollment = $this->get_enrollment( $user_id, $course_id );
        
        if ( ! $enrollment ) {
            return false;
        }
        
        if ( $hard_delete ) {
            // Komplett löschen
            $result = $wpdb->delete(
                $wpdb->prefix . 'tcp_enrollments',
                array( 'id' => $enrollment->id ),
                array( '%d' )
            );
            
            // Auch Fortschritt löschen
            $wpdb->delete(
                $wpdb->prefix . 'tcp_progress',
                array( 'user_id' => $user_id, 'course_id' => $course_id ),
                array( '%d', '%d' )
            );
        } else {
            // Nur Status ändern
            $result = $wpdb->update(
                $wpdb->prefix . 'tcp_enrollments',
                array( 'status' => 'cancelled' ),
                array( 'id' => $enrollment->id ),
                array( '%s' ),
                array( '%d' )
            );
        }
        
        if ( $result !== false ) {
            do_action( 'tcp_user_unenrolled', $user_id, $course_id );
            return true;
        }
        
        return false;
    }

    /**
     * Alle Einschreibungen eines Users
     *
     * @param int    $user_id User ID
     * @param string $status Status-Filter (all, active, completed, cancelled)
     * @return array
     */
    public function get_user_enrollments( $user_id, $status = 'all' ) {
        global $wpdb;
        
        $where = $wpdb->prepare( "WHERE e.user_id = %d", $user_id );
        
        if ( $status !== 'all' ) {
            $where .= $wpdb->prepare( " AND e.status = %s", $status );
        }
        
        $enrollments = $wpdb->get_results( "
            SELECT 
                e.*,
                p.post_title as course_title,
                pr.progress_percent,
                pr.status as progress_status
            FROM {$wpdb->prefix}tcp_enrollments e
            INNER JOIN {$wpdb->posts} p ON e.course_id = p.ID
            LEFT JOIN {$wpdb->prefix}tcp_progress pr ON e.user_id = pr.user_id AND e.course_id = pr.course_id
            {$where}
            ORDER BY e.enrolled_at DESC
        " );
        
        return $enrollments;
    }

    /**
     * Alle Einschreibungen für einen Kurs
     *
     * @param int    $course_id Kurs ID
     * @param string $status Status-Filter
     * @return array
     */
    public function get_course_enrollments( $course_id, $status = 'all' ) {
        global $wpdb;
        
        $where = $wpdb->prepare( "WHERE e.course_id = %d", $course_id );
        
        if ( $status !== 'all' ) {
            $where .= $wpdb->prepare( " AND e.status = %s", $status );
        }
        
        $enrollments = $wpdb->get_results( "
            SELECT 
                e.*,
                u.display_name,
                u.user_email,
                pr.progress_percent,
                pr.status as progress_status
            FROM {$wpdb->prefix}tcp_enrollments e
            INNER JOIN {$wpdb->users} u ON e.user_id = u.ID
            LEFT JOIN {$wpdb->prefix}tcp_progress pr ON e.user_id = pr.user_id AND e.course_id = pr.course_id
            {$where}
            ORDER BY e.enrolled_at DESC
        " );
        
        return $enrollments;
    }

    /**
     * Anzahl der Einschreibungen für einen Kurs
     *
     * @param int $course_id Kurs ID
     * @return int
     */
    public function get_course_enrollment_count( $course_id ) {
        global $wpdb;
        
        $count = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_enrollments 
             WHERE course_id = %d AND status = 'active'",
            $course_id
        ) );
        
        return intval( $count );
    }

    /**
     * Kurs als kostenpflichtig prüfen
     *
     * @param int $course_id Kurs ID
     * @return bool
     */
    public function is_course_paid( $course_id ) {
        $pricing_type = get_post_meta( $course_id, '_tcp_pricing_type', true );
        return in_array( $pricing_type, array( 'paid', 'subscription' ) );
    }

    /**
     * Prüfen ob User Zugriff auf Kurs hat
     *
     * @param int $user_id User ID
     * @param int $course_id Kurs ID
     * @return bool
     */
    public function has_access( $user_id, $course_id ) {
        // Admins haben immer Zugriff
        if ( user_can( $user_id, 'manage_options' ) ) {
            return true;
        }
        
        // Kostenlose Kurse
        if ( ! $this->is_course_paid( $course_id ) ) {
            return true;
        }
        
        // Prüfe Einschreibung
        $enrollment = $this->get_enrollment( $user_id, $course_id );
        
        if ( ! $enrollment || $enrollment->status !== 'active' ) {
            return false;
        }
        
        // Prüfe Ablaufdatum
        if ( $enrollment->expires_at && strtotime( $enrollment->expires_at ) < time() ) {
            // Einschreibung abgelaufen
            $this->expire_enrollment( $enrollment->id );
            return false;
        }
        
        return true;
    }

    /**
     * Einschreibung als abgelaufen markieren
     *
     * @param int $enrollment_id Enrollment ID
     */
    private function expire_enrollment( $enrollment_id ) {
        global $wpdb;
        
        $wpdb->update(
            $wpdb->prefix . 'tcp_enrollments',
            array( 'status' => 'expired' ),
            array( 'id' => $enrollment_id ),
            array( '%s' ),
            array( '%d' )
        );
    }

    /**
     * Einschreibungs-E-Mail senden
     *
     * @param int $user_id User ID
     * @param int $course_id Kurs ID
     */
    private function send_enrollment_email( $user_id, $course_id ) {
        $user = get_user_by( 'ID', $user_id );
        $course = get_post( $course_id );
        
        if ( ! $user || ! $course ) {
            return;
        }
        
        $to = $user->user_email;
        $subject = sprintf(
            __( 'Willkommen im Kurs: %s', 'theme-course-pro' ),
            $course->post_title
        );
        
        $message = sprintf(
            __( "Hallo %s,\n\nSie wurden erfolgreich in den Kurs \"%s\" eingeschrieben.\n\nKlicken Sie hier um zu beginnen:\n%s\n\nViel Erfolg beim Lernen!", 'theme-course-pro' ),
            $user->display_name,
            $course->post_title,
            get_permalink( $course_id )
        );
        
        // E-Mail senden (wenn aktiviert)
        $email_enabled = get_option( 'tcp_email_enrollment', true );
        
        if ( $email_enabled ) {
            wp_mail( $to, $subject, $message );
        }
    }

    /**
     * WooCommerce Bestellung verarbeiten
     *
     * @param int $order_id Order ID
     */
    public function process_woocommerce_order( $order_id ) {
        if ( ! function_exists( 'wc_get_order' ) ) {
            return;
        }
        
        $order = wc_get_order( $order_id );
        $user_id = $order->get_user_id();
        
        if ( ! $user_id ) {
            return;
        }
        
        foreach ( $order->get_items() as $item ) {
            $product_id = $item->get_product_id();
            
            // Prüfe ob Produkt einem Kurs zugeordnet ist
            $course_id = get_post_meta( $product_id, '_tcp_linked_course', true );
            
            if ( $course_id ) {
                $this->enroll( $user_id, $course_id, array(
                    'enrolled_by' => 'woocommerce',
                    'order_id'    => $order_id,
                ) );
            }
        }
    }

    /**
     * AJAX: Einschreiben
     */
    public function ajax_enroll() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        $course_id = isset( $_POST['course_id'] ) ? intval( $_POST['course_id'] ) : 0;
        
        if ( ! $course_id || ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'Ungültige Anfrage.', 'theme-course-pro' ) ) );
        }
        
        $user_id = get_current_user_id();
        
        // Prüfe ob kostenpflichtig
        if ( $this->is_course_paid( $course_id ) ) {
            // Hole WooCommerce Produkt
            $wc_product_id = get_post_meta( $course_id, '_tcp_wc_product_id', true );
            
            if ( $wc_product_id && function_exists( 'wc_get_product' ) ) {
                $product = wc_get_product( $wc_product_id );
                if ( $product ) {
                    wp_send_json_error( array(
                        'message'     => __( 'Dieser Kurs ist kostenpflichtig.', 'theme-course-pro' ),
                        'redirect'    => $product->add_to_cart_url(),
                        'needs_purchase' => true,
                    ) );
                }
            }
            
            wp_send_json_error( array( 'message' => __( 'Dieser Kurs ist kostenpflichtig.', 'theme-course-pro' ) ) );
        }
        
        // Kostenlos einschreiben
        $result = $this->enroll( $user_id, $course_id );
        
        if ( $result ) {
            wp_send_json_success( array(
                'message'  => __( 'Erfolgreich eingeschrieben!', 'theme-course-pro' ),
                'redirect' => get_permalink( $course_id ),
            ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Fehler bei der Einschreibung.', 'theme-course-pro' ) ) );
        }
    }

    /**
     * AJAX: Abmelden
     */
    public function ajax_unenroll() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        $course_id = isset( $_POST['course_id'] ) ? intval( $_POST['course_id'] ) : 0;
        
        if ( ! $course_id || ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'Ungültige Anfrage.', 'theme-course-pro' ) ) );
        }
        
        $result = $this->unenroll( get_current_user_id(), $course_id );
        
        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Erfolgreich abgemeldet.', 'theme-course-pro' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Fehler bei der Abmeldung.', 'theme-course-pro' ) ) );
        }
    }
}

// Globale Funktion für einfachen Zugriff
function tcp_enrollment() {
    return TCP_Enrollment::instance();
}
