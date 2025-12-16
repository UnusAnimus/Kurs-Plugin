<?php
/**
 * Globale Hilfsfunktionen für Theme Course Pro.
 *
 * Diese Datei enthält globale Funktionen, die im gesamten Plugin verwendet werden.
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

// Verhindere direkten Zugriff.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Gibt die Plugin-Instanz zurück.
 *
 * @since 1.0.0
 *
 * @return TCP Die Plugin-Hauptklasse.
 */
function tcp(): TCP {
    static $instance = null;
    
    if ( null === $instance ) {
        $instance = new TCP();
    }
    
    return $instance;
}

/**
 * Loggt eine Nachricht.
 *
 * @since 1.0.0
 *
 * @param string $message Die zu loggende Nachricht.
 * @param string $level   Der Log-Level (debug, info, warning, error).
 * @param string $context Der Kontext (z.B. 'ai', 'quiz', 'course').
 *
 * @return void
 */
function tcp_log( string $message, string $level = 'info', string $context = 'general' ): void {
    TCP_Logger::log( $message, $level, $context );
}

/**
 * Loggt eine Debug-Nachricht (nur wenn Debug aktiv).
 *
 * @since 1.0.0
 *
 * @param string $message Die zu loggende Nachricht.
 * @param string $context Der Kontext.
 *
 * @return void
 */
function tcp_debug( string $message, string $context = 'general' ): void {
    TCP_Logger::debug( $message, $context );
}

/**
 * Prüft, ob der aktuelle Benutzer eine Capability hat.
 *
 * @since 1.0.0
 *
 * @param string $capability Die zu prüfende Capability.
 *
 * @return bool True wenn der Benutzer die Capability hat.
 */
function tcp_user_can( string $capability ): bool {
    return current_user_can( $capability );
}

/**
 * Prüft, ob der Benutzer Admin ist.
 *
 * @since 1.0.0
 *
 * @return bool True wenn Admin.
 */
function tcp_is_admin(): bool {
    return current_user_can( 'manage_options' );
}

/**
 * Prüft, ob der Benutzer Instructor ist.
 *
 * @since 1.0.0
 *
 * @return bool True wenn Instructor oder höher.
 */
function tcp_is_instructor(): bool {
    return current_user_can( 'tcp_manage_courses' ) || tcp_is_admin();
}

/**
 * Holt eine Plugin-Option.
 *
 * @since 1.0.0
 *
 * @param string $key     Der Options-Schlüssel.
 * @param mixed  $default Der Standardwert.
 *
 * @return mixed Der Optionswert.
 */
function tcp_get_option( string $key, $default = null ) {
    $options = get_option( 'tcp_settings', array() );
    return $options[ $key ] ?? $default;
}

/**
 * Setzt eine Plugin-Option.
 *
 * @since 1.0.0
 *
 * @param string $key   Der Options-Schlüssel.
 * @param mixed  $value Der zu speichernde Wert.
 *
 * @return bool True bei Erfolg.
 */
function tcp_update_option( string $key, $value ): bool {
    $options         = get_option( 'tcp_settings', array() );
    $options[ $key ] = $value;
    return update_option( 'tcp_settings', $options );
}

/**
 * Prüft, ob Debug-Modus aktiv ist.
 *
 * @since 1.0.0
 *
 * @return bool True wenn Debug aktiv.
 */
function tcp_is_debug(): bool {
    return (bool) tcp_get_option( 'debug_mode', false );
}

/**
 * Generiert einen sicheren Nonce.
 *
 * @since 1.0.0
 *
 * @param string $action Die Aktion für den Nonce.
 *
 * @return string Der generierte Nonce.
 */
function tcp_create_nonce( string $action ): string {
    return wp_create_nonce( 'tcp_' . $action );
}

/**
 * Verifiziert einen Nonce.
 *
 * @since 1.0.0
 *
 * @param string $nonce  Der zu prüfende Nonce.
 * @param string $action Die erwartete Aktion.
 *
 * @return bool True wenn gültig.
 */
function tcp_verify_nonce( string $nonce, string $action ): bool {
    return (bool) wp_verify_nonce( $nonce, 'tcp_' . $action );
}

/**
 * Verschlüsselt einen String.
 *
 * @since 1.0.0
 *
 * @param string $data Die zu verschlüsselnden Daten.
 *
 * @return string|false Die verschlüsselten Daten oder false bei Fehler.
 */
function tcp_encrypt( string $data ) {
    return TCP_Security::encrypt( $data );
}

/**
 * Entschlüsselt einen String.
 *
 * @since 1.0.0
 *
 * @param string $encrypted_data Die verschlüsselten Daten.
 *
 * @return string|false Die entschlüsselten Daten oder false bei Fehler.
 */
function tcp_decrypt( string $encrypted_data ) {
    return TCP_Security::decrypt( $encrypted_data );
}

/**
 * Sanitisiert einen Text-Input.
 *
 * @since 1.0.0
 *
 * @param string $input Der Input.
 *
 * @return string Der bereinigte String.
 */
function tcp_sanitize_text( string $input ): string {
    return sanitize_text_field( wp_unslash( $input ) );
}

/**
 * Sanitisiert einen Integer-Input.
 *
 * @since 1.0.0
 *
 * @param mixed $input Der Input.
 *
 * @return int Der bereinigte Integer.
 */
function tcp_sanitize_int( $input ): int {
    return absint( $input );
}

/**
 * Sanitisiert einen Float-Input.
 *
 * @since 1.0.0
 *
 * @param mixed $input Der Input.
 *
 * @return float Der bereinigte Float.
 */
function tcp_sanitize_float( $input ): float {
    return (float) filter_var( $input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION );
}

/**
 * Sanitisiert ein Array.
 *
 * @since 1.0.0
 *
 * @param array $input Das zu sanitisierende Array.
 *
 * @return array Das bereinigte Array.
 */
function tcp_sanitize_array( array $input ): array {
    return array_map( 'tcp_sanitize_text', $input );
}

/**
 * Formatiert eine Zahl für die Anzeige.
 *
 * @since 1.0.0
 *
 * @param float $number   Die Zahl.
 * @param int   $decimals Anzahl Dezimalstellen.
 *
 * @return string Die formatierte Zahl.
 */
function tcp_format_number( float $number, int $decimals = 0 ): string {
    return number_format( $number, $decimals, ',', '.' );
}

/**
 * Formatiert eine Währung.
 *
 * @since 1.0.0
 *
 * @param float  $amount   Der Betrag.
 * @param string $currency Der Währungscode (Standard: EUR).
 *
 * @return string Der formatierte Betrag.
 */
function tcp_format_currency( float $amount, string $currency = 'EUR' ): string {
    $symbols = array(
        'EUR' => '€',
        'USD' => '$',
        'GBP' => '£',
        'CHF' => 'CHF',
    );
    
    $symbol = $symbols[ $currency ] ?? $currency;
    
    return tcp_format_number( $amount, 2 ) . ' ' . $symbol;
}

/**
 * Formatiert eine Zeitdauer.
 *
 * @since 1.0.0
 *
 * @param int $minutes Die Dauer in Minuten.
 *
 * @return string Die formatierte Dauer.
 */
function tcp_format_duration( int $minutes ): string {
    if ( $minutes < 60 ) {
        return sprintf( _n( '%d Minute', '%d Minuten', $minutes, 'theme-course-pro' ), $minutes );
    }
    
    $hours   = floor( $minutes / 60 );
    $mins    = $minutes % 60;
    $hours_text = sprintf( _n( '%d Stunde', '%d Stunden', $hours, 'theme-course-pro' ), $hours );
    
    if ( $mins > 0 ) {
        return $hours_text . ' ' . sprintf( _n( '%d Minute', '%d Minuten', $mins, 'theme-course-pro' ), $mins );
    }
    
    return $hours_text;
}

/**
 * Gibt einen relativen Zeitstempel zurück.
 *
 * @since 1.0.0
 *
 * @param string $datetime Der Datetime-String.
 *
 * @return string Die relative Zeit (z.B. "vor 5 Minuten").
 */
function tcp_time_ago( string $datetime ): string {
    return human_time_diff( strtotime( $datetime ), current_time( 'timestamp' ) ) . ' ' . __( 'her', 'theme-course-pro' );
}

/**
 * Holt den Transient oder generiert ihn neu.
 *
 * @since 1.0.0
 *
 * @param string   $key        Der Transient-Schlüssel.
 * @param callable $callback   Die Callback-Funktion zum Generieren.
 * @param int      $expiration Die Ablaufzeit in Sekunden.
 *
 * @return mixed Der Transient-Wert.
 */
function tcp_get_transient( string $key, callable $callback, int $expiration = HOUR_IN_SECONDS ) {
    $transient_key = 'tcp_' . $key;
    $value         = get_transient( $transient_key );
    
    if ( false === $value ) {
        $value = $callback();
        set_transient( $transient_key, $value, $expiration );
    }
    
    return $value;
}

/**
 * Löscht einen Transient.
 *
 * @since 1.0.0
 *
 * @param string $key Der Transient-Schlüssel.
 *
 * @return bool True bei Erfolg.
 */
function tcp_delete_transient( string $key ): bool {
    return delete_transient( 'tcp_' . $key );
}

/**
 * Löscht alle Plugin-Transients.
 *
 * @since 1.0.0
 *
 * @return int Anzahl gelöschter Transients.
 */
function tcp_flush_transients(): int {
    global $wpdb;
    
    $count = $wpdb->query(
        $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
            '_transient_tcp_%',
            '_transient_timeout_tcp_%'
        )
    );
    
    return (int) $count;
}

/**
 * Prüft, ob WooCommerce aktiv ist.
 *
 * @since 1.0.0
 *
 * @return bool True wenn WooCommerce aktiv.
 */
function tcp_is_woocommerce_active(): bool {
    return class_exists( 'WooCommerce' );
}

/**
 * Prüft, ob der aktuelle Request ein AJAX-Request ist.
 *
 * @since 1.0.0
 *
 * @return bool True wenn AJAX.
 */
function tcp_is_ajax(): bool {
    return wp_doing_ajax();
}

/**
 * Prüft, ob der aktuelle Request ein REST-Request ist.
 *
 * @since 1.0.0
 *
 * @return bool True wenn REST.
 */
function tcp_is_rest(): bool {
    return defined( 'REST_REQUEST' ) && REST_REQUEST;
}

/**
 * Gibt ein Icon zurück.
 *
 * @since 1.0.0
 *
 * @param string $name  Der Icon-Name.
 * @param int    $size  Die Größe in Pixel.
 * @param string $style Zusätzliche Inline-Styles.
 *
 * @return string Das SVG-Icon.
 */
function tcp_icon( string $name, int $size = 18, string $style = '' ): string {
    return TCP_Icons::get( $name, $size, $style );
}

/**
 * Sendet eine JSON-Response und beendet die Ausführung.
 *
 * @since 1.0.0
 *
 * @param mixed $data    Die zu sendenden Daten.
 * @param int   $status  Der HTTP-Statuscode.
 *
 * @return void
 */
function tcp_send_json( $data, int $status = 200 ): void {
    wp_send_json( $data, $status );
}

/**
 * Sendet eine Erfolgs-JSON-Response.
 *
 * @since 1.0.0
 *
 * @param mixed  $data    Die zu sendenden Daten.
 * @param string $message Die Erfolgsmeldung.
 *
 * @return void
 */
function tcp_send_json_success( $data = null, string $message = '' ): void {
    wp_send_json_success(
        array(
            'message' => $message,
            'data'    => $data,
        )
    );
}

/**
 * Sendet eine Fehler-JSON-Response.
 *
 * @since 1.0.0
 *
 * @param string $message Der Fehlertext.
 * @param string $code    Der Fehlercode.
 * @param int    $status  Der HTTP-Statuscode.
 *
 * @return void
 */
function tcp_send_json_error( string $message, string $code = 'error', int $status = 400 ): void {
    wp_send_json_error(
        array(
            'code'    => $code,
            'message' => $message,
        ),
        $status
    );
}
