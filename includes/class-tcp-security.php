<?php
/**
 * Security-Klasse für Theme Course Pro.
 *
 * Stellt Sicherheitsfunktionen bereit: Verschlüsselung, Validierung,
 * Sanitization und Nonce-Handling.
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

// Verhindere direkten Zugriff.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Klasse TCP_Security.
 *
 * Zentralisiert alle Sicherheitsfunktionen des Plugins.
 *
 * @since 1.0.0
 */
class TCP_Security {

    /**
     * Verschlüsselungsalgorithmus.
     *
     * @since 1.0.0
     * @var string
     */
    private const CIPHER = 'aes-256-gcm';

    /**
     * Tag-Länge für GCM.
     *
     * @since 1.0.0
     * @var int
     */
    private const TAG_LENGTH = 16;

    /**
     * Holt den Verschlüsselungsschlüssel.
     *
     * @since 1.0.0
     *
     * @return string Der Schlüssel.
     */
    private static function get_encryption_key(): string {
        // Prüfe ob ein benutzerdefinierter Schlüssel definiert ist.
        if ( defined( 'TCP_ENCRYPTION_KEY' ) && TCP_ENCRYPTION_KEY ) {
            return TCP_ENCRYPTION_KEY;
        }

        // Fallback auf AUTH_KEY oder SECURE_AUTH_KEY.
        if ( defined( 'AUTH_KEY' ) && AUTH_KEY ) {
            return hash( 'sha256', AUTH_KEY . 'tcp_encryption', true );
        }

        // Letzter Fallback (nicht empfohlen).
        return hash( 'sha256', 'tcp_default_key_change_me', true );
    }

    /**
     * Verschlüsselt Daten.
     *
     * @since 1.0.0
     *
     * @param string $data Die zu verschlüsselnden Daten.
     *
     * @return string|false Die verschlüsselten Daten (base64) oder false bei Fehler.
     */
    public static function encrypt( string $data ) {
        if ( empty( $data ) ) {
            return false;
        }

        if ( ! function_exists( 'openssl_encrypt' ) ) {
            TCP_Logger::error( 'OpenSSL extension not available for encryption', 'security' );
            return false;
        }

        try {
            $key = self::get_encryption_key();
            $iv  = openssl_random_pseudo_bytes( openssl_cipher_iv_length( self::CIPHER ) );
            $tag = '';

            $encrypted = openssl_encrypt(
                $data,
                self::CIPHER,
                $key,
                OPENSSL_RAW_DATA,
                $iv,
                $tag,
                '',
                self::TAG_LENGTH
            );

            if ( false === $encrypted ) {
                TCP_Logger::error( 'Encryption failed: ' . openssl_error_string(), 'security' );
                return false;
            }

            // IV + Tag + verschlüsselte Daten zusammenfügen und base64-kodieren.
            return base64_encode( $iv . $tag . $encrypted );

        } catch ( Exception $e ) {
            TCP_Logger::exception( $e, 'security' );
            return false;
        }
    }

    /**
     * Entschlüsselt Daten.
     *
     * @since 1.0.0
     *
     * @param string $encrypted_data Die verschlüsselten Daten (base64).
     *
     * @return string|false Die entschlüsselten Daten oder false bei Fehler.
     */
    public static function decrypt( string $encrypted_data ) {
        if ( empty( $encrypted_data ) ) {
            return false;
        }

        if ( ! function_exists( 'openssl_decrypt' ) ) {
            TCP_Logger::error( 'OpenSSL extension not available for decryption', 'security' );
            return false;
        }

        try {
            $data     = base64_decode( $encrypted_data, true );
            $iv_length = openssl_cipher_iv_length( self::CIPHER );

            if ( false === $data || strlen( $data ) < $iv_length + self::TAG_LENGTH ) {
                return false;
            }

            $key       = self::get_encryption_key();
            $iv        = substr( $data, 0, $iv_length );
            $tag       = substr( $data, $iv_length, self::TAG_LENGTH );
            $encrypted = substr( $data, $iv_length + self::TAG_LENGTH );

            $decrypted = openssl_decrypt(
                $encrypted,
                self::CIPHER,
                $key,
                OPENSSL_RAW_DATA,
                $iv,
                $tag
            );

            if ( false === $decrypted ) {
                TCP_Logger::error( 'Decryption failed: ' . openssl_error_string(), 'security' );
                return false;
            }

            return $decrypted;

        } catch ( Exception $e ) {
            TCP_Logger::exception( $e, 'security' );
            return false;
        }
    }

    /**
     * Speichert einen API-Key sicher.
     *
     * @since 1.0.0
     *
     * @param string $key_name Der Name des Schlüssels.
     * @param string $api_key  Der API-Key.
     *
     * @return bool True bei Erfolg.
     */
    public static function store_api_key( string $key_name, string $api_key ): bool {
        $encrypted = self::encrypt( $api_key );
        
        if ( false === $encrypted ) {
            return false;
        }

        $options = get_option( 'tcp_api_keys', array() );
        $options[ $key_name ] = $encrypted;
        
        return update_option( 'tcp_api_keys', $options );
    }

    /**
     * Holt einen gespeicherten API-Key.
     *
     * @since 1.0.0
     *
     * @param string $key_name Der Name des Schlüssels.
     *
     * @return string|false Der API-Key oder false.
     */
    public static function get_api_key( string $key_name ) {
        $options = get_option( 'tcp_api_keys', array() );
        
        if ( empty( $options[ $key_name ] ) ) {
            return false;
        }

        return self::decrypt( $options[ $key_name ] );
    }

    /**
     * Löscht einen gespeicherten API-Key.
     *
     * @since 1.0.0
     *
     * @param string $key_name Der Name des Schlüssels.
     *
     * @return bool True bei Erfolg.
     */
    public static function delete_api_key( string $key_name ): bool {
        $options = get_option( 'tcp_api_keys', array() );
        
        if ( isset( $options[ $key_name ] ) ) {
            unset( $options[ $key_name ] );
            return update_option( 'tcp_api_keys', $options );
        }

        return true;
    }

    /**
     * Verifiziert einen AJAX-Nonce.
     *
     * @since 1.0.0
     *
     * @param string $action Die erwartete Aktion.
     * @param string $nonce_key Der Schlüssel im Request (default: 'nonce').
     *
     * @return bool True wenn gültig.
     */
    public static function verify_ajax_nonce( string $action, string $nonce_key = 'nonce' ): bool {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $nonce = isset( $_REQUEST[ $nonce_key ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ $nonce_key ] ) ) : '';

        if ( empty( $nonce ) ) {
            TCP_Logger::warning( "Missing nonce for action: {$action}", 'security' );
            return false;
        }

        if ( ! wp_verify_nonce( $nonce, 'tcp_' . $action ) ) {
            TCP_Logger::warning( "Invalid nonce for action: {$action}", 'security' );
            return false;
        }

        return true;
    }

    /**
     * Verifiziert einen REST-API-Nonce.
     *
     * @since 1.0.0
     *
     * @param WP_REST_Request $request Der Request.
     *
     * @return bool True wenn gültig.
     */
    public static function verify_rest_nonce( WP_REST_Request $request ): bool {
        $nonce = $request->get_header( 'X-WP-Nonce' );
        
        if ( empty( $nonce ) ) {
            return false;
        }

        return wp_verify_nonce( $nonce, 'wp_rest' );
    }

    /**
     * Prüft ob der Benutzer eine Capability hat.
     *
     * @since 1.0.0
     *
     * @param string $capability Die erforderliche Capability.
     * @param int    $user_id    Die User-ID (optional, Standard: aktueller User).
     *
     * @return bool True wenn berechtigt.
     */
    public static function user_can( string $capability, int $user_id = 0 ): bool {
        if ( 0 === $user_id ) {
            return current_user_can( $capability );
        }

        return user_can( $user_id, $capability );
    }

    /**
     * Prüft ob der Benutzer Zugriff auf einen Kurs hat.
     *
     * @since 1.0.0
     *
     * @param int $course_id Die Kurs-ID.
     * @param int $user_id   Die User-ID (optional).
     *
     * @return bool True wenn Zugriff erlaubt.
     */
    public static function can_access_course( int $course_id, int $user_id = 0 ): bool {
        if ( 0 === $user_id ) {
            $user_id = get_current_user_id();
        }

        // Admins und Instruktoren haben immer Zugriff.
        if ( self::user_can( 'manage_options', $user_id ) || self::user_can( 'tcp_manage_courses', $user_id ) ) {
            return true;
        }

        // Kursautor hat Zugriff.
        $course = get_post( $course_id );
        if ( $course && (int) $course->post_author === $user_id ) {
            return true;
        }

        /**
         * Filter für Kurszugriff.
         *
         * @since 1.0.0
         *
         * @param bool $can_access Ob Zugriff erlaubt ist.
         * @param int  $user_id    Die User-ID.
         * @param int  $course_id  Die Kurs-ID.
         */
        return apply_filters( 'tcp_user_can_access_course', false, $user_id, $course_id );
    }

    /**
     * Sanitisiert Input-Daten.
     *
     * @since 1.0.0
     *
     * @param mixed  $input Der Input.
     * @param string $type  Der Typ (text, int, float, email, url, array, html).
     *
     * @return mixed Der sanitisierte Wert.
     */
    public static function sanitize( $input, string $type = 'text' ) {
        switch ( $type ) {
            case 'int':
            case 'integer':
                return absint( $input );

            case 'float':
            case 'decimal':
                return (float) filter_var( $input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION );

            case 'email':
                return sanitize_email( $input );

            case 'url':
                return esc_url_raw( $input );

            case 'array':
                if ( ! is_array( $input ) ) {
                    return array();
                }
                return array_map( array( self::class, 'sanitize_text_recursive' ), $input );

            case 'html':
                return wp_kses_post( $input );

            case 'textarea':
                return sanitize_textarea_field( wp_unslash( $input ) );

            case 'key':
                return sanitize_key( $input );

            case 'filename':
                return sanitize_file_name( $input );

            case 'text':
            default:
                return sanitize_text_field( wp_unslash( $input ) );
        }
    }

    /**
     * Rekursive Text-Sanitisierung für Arrays.
     *
     * @since 1.0.0
     *
     * @param mixed $value Der Wert.
     *
     * @return mixed Der sanitisierte Wert.
     */
    private static function sanitize_text_recursive( $value ) {
        if ( is_array( $value ) ) {
            return array_map( array( self::class, 'sanitize_text_recursive' ), $value );
        }
        return sanitize_text_field( wp_unslash( $value ) );
    }

    /**
     * Validiert eine E-Mail-Adresse.
     *
     * @since 1.0.0
     *
     * @param string $email Die E-Mail.
     *
     * @return bool True wenn gültig.
     */
    public static function is_valid_email( string $email ): bool {
        return is_email( $email ) !== false;
    }

    /**
     * Validiert eine URL.
     *
     * @since 1.0.0
     *
     * @param string $url Die URL.
     *
     * @return bool True wenn gültig.
     */
    public static function is_valid_url( string $url ): bool {
        return filter_var( $url, FILTER_VALIDATE_URL ) !== false;
    }

    /**
     * Validiert, ob ein Wert in einem erlaubten Bereich liegt.
     *
     * @since 1.0.0
     *
     * @param mixed $value   Der Wert.
     * @param array $allowed Die erlaubten Werte.
     *
     * @return bool True wenn erlaubt.
     */
    public static function is_allowed_value( $value, array $allowed ): bool {
        return in_array( $value, $allowed, true );
    }

    /**
     * Escaped einen Wert für die Ausgabe.
     *
     * @since 1.0.0
     *
     * @param string $value Der Wert.
     * @param string $type  Der Ausgabetyp (html, attr, url, js).
     *
     * @return string Der escapte Wert.
     */
    public static function escape( string $value, string $type = 'html' ): string {
        switch ( $type ) {
            case 'attr':
                return esc_attr( $value );

            case 'url':
                return esc_url( $value );

            case 'js':
                return esc_js( $value );

            case 'textarea':
                return esc_textarea( $value );

            case 'html':
            default:
                return esc_html( $value );
        }
    }

    /**
     * Generiert einen sicheren zufälligen String.
     *
     * @since 1.0.0
     *
     * @param int $length Die Länge.
     *
     * @return string Der zufällige String.
     */
    public static function generate_random_string( int $length = 32 ): string {
        return wp_generate_password( $length, false, false );
    }

    /**
     * Generiert eine sichere UUID.
     *
     * @since 1.0.0
     *
     * @return string Die UUID.
     */
    public static function generate_uuid(): string {
        return wp_generate_uuid4();
    }

    /**
     * Hasht ein Passwort.
     *
     * @since 1.0.0
     *
     * @param string $password Das Passwort.
     *
     * @return string Der Hash.
     */
    public static function hash_password( string $password ): string {
        return wp_hash_password( $password );
    }

    /**
     * Verifiziert ein Passwort gegen einen Hash.
     *
     * @since 1.0.0
     *
     * @param string $password Der Klartext.
     * @param string $hash     Der Hash.
     *
     * @return bool True wenn korrekt.
     */
    public static function verify_password( string $password, string $hash ): bool {
        return wp_check_password( $password, $hash );
    }

    /**
     * Rate-Limiting für Aktionen.
     *
     * @since 1.0.0
     *
     * @param string $action     Die Aktion.
     * @param int    $max_attempts Maximale Versuche.
     * @param int    $window     Zeitfenster in Sekunden.
     * @param string $identifier Identifier (IP oder User-ID).
     *
     * @return bool True wenn erlaubt, false wenn Rate-Limit erreicht.
     */
    public static function check_rate_limit( string $action, int $max_attempts = 5, int $window = 60, string $identifier = '' ): bool {
        if ( empty( $identifier ) ) {
            $identifier = self::get_client_ip();
        }

        $key      = 'tcp_rate_' . md5( $action . $identifier );
        $attempts = get_transient( $key );

        if ( false === $attempts ) {
            set_transient( $key, 1, $window );
            return true;
        }

        if ( $attempts >= $max_attempts ) {
            TCP_Logger::warning( "Rate limit exceeded for {$action} by {$identifier}", 'security' );
            return false;
        }

        set_transient( $key, $attempts + 1, $window );
        return true;
    }

    /**
     * Holt die Client-IP-Adresse.
     *
     * @since 1.0.0
     *
     * @return string Die IP-Adresse.
     */
    public static function get_client_ip(): string {
        $ip = '';

        // Prüfe verschiedene Header.
        $headers = array(
            'HTTP_CF_CONNECTING_IP',  // Cloudflare.
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
            'REMOTE_ADDR',
        );

        foreach ( $headers as $header ) {
            if ( ! empty( $_SERVER[ $header ] ) ) {
                $ip = sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) );
                
                // Bei X-Forwarded-For kann es mehrere IPs geben.
                if ( str_contains( $ip, ',' ) ) {
                    $ips = explode( ',', $ip );
                    $ip  = trim( $ips[0] );
                }
                
                break;
            }
        }

        // IP validieren.
        if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
            return $ip;
        }

        return '0.0.0.0';
    }

    /**
     * Prüft ob der Request von einem bekannten Bot kommt.
     *
     * @since 1.0.0
     *
     * @return bool True wenn Bot.
     */
    public static function is_bot(): bool {
        if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
            return false;
        }

        $user_agent = strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) );
        
        $bots = array(
            'googlebot',
            'bingbot',
            'slurp',
            'duckduckbot',
            'baiduspider',
            'yandexbot',
            'facebot',
            'ia_archiver',
        );

        foreach ( $bots as $bot ) {
            if ( str_contains( $user_agent, $bot ) ) {
                return true;
            }
        }

        return false;
    }
}
