<?php
/**
 * Logger-Klasse für Theme Course Pro.
 *
 * Verwaltet das Logging von Ereignissen, Fehlern und Debug-Informationen.
 * Unterstützt verschiedene Log-Level und kann mit WooCommerce Logger integriert werden.
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

// Verhindere direkten Zugriff.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Klasse TCP_Logger.
 *
 * Stellt Logging-Funktionalität für das Plugin bereit.
 *
 * @since 1.0.0
 */
class TCP_Logger {

    /**
     * Log-Level Konstanten.
     *
     * @since 1.0.0
     */
    const LEVEL_DEBUG   = 'debug';
    const LEVEL_INFO    = 'info';
    const LEVEL_WARNING = 'warning';
    const LEVEL_ERROR   = 'error';

    /**
     * Pfad zur Log-Datei.
     *
     * @since 1.0.0
     * @var string
     */
    private static string $log_file = '';

    /**
     * WooCommerce Logger Instanz.
     *
     * @since 1.0.0
     * @var WC_Logger|null
     */
    private static $wc_logger = null;

    /**
     * Initialisiert den Logger.
     *
     * @since 1.0.0
     *
     * @return void
     */
    public static function init(): void {
        $upload_dir     = wp_upload_dir();
        self::$log_file = $upload_dir['basedir'] . '/theme-course-pro/logs/tcp-' . gmdate( 'Y-m-d' ) . '.log';

        // Verzeichnis erstellen falls nicht vorhanden.
        $log_dir = dirname( self::$log_file );
        if ( ! file_exists( $log_dir ) ) {
            wp_mkdir_p( $log_dir );
            
            // .htaccess zum Schutz der Logs.
            $htaccess = $log_dir . '/.htaccess';
            if ( ! file_exists( $htaccess ) ) {
                file_put_contents( $htaccess, 'deny from all' );
            }
            
            // index.php zum Schutz.
            $index = $log_dir . '/index.php';
            if ( ! file_exists( $index ) ) {
                file_put_contents( $index, '<?php // Silence is golden.' );
            }
        }

        // WooCommerce Logger initialisieren falls verfügbar.
        if ( class_exists( 'WC_Logger' ) ) {
            self::$wc_logger = new WC_Logger();
        }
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
    public static function log( string $message, string $level = self::LEVEL_INFO, string $context = 'general' ): void {
        // Debug-Nachrichten nur loggen wenn Debug-Modus aktiv.
        if ( self::LEVEL_DEBUG === $level && ! self::is_debug_enabled() ) {
            return;
        }

        $timestamp = current_time( 'Y-m-d H:i:s' );
        $level_upper = strtoupper( $level );
        $user_id = get_current_user_id();
        
        $log_entry = sprintf(
            "[%s] [%s] [%s] [User: %d] %s\n",
            $timestamp,
            $level_upper,
            $context,
            $user_id,
            $message
        );

        // In Datei loggen.
        self::write_to_file( $log_entry );

        // In WooCommerce Logger loggen falls verfügbar.
        if ( null !== self::$wc_logger ) {
            self::$wc_logger->log( $level, $message, array( 'source' => 'theme-course-pro-' . $context ) );
        }

        // Bei Fehlern auch in error_log schreiben.
        if ( self::LEVEL_ERROR === $level ) {
            error_log( '[Theme Course Pro] ' . $message );
        }
    }

    /**
     * Loggt eine Debug-Nachricht.
     *
     * @since 1.0.0
     *
     * @param string $message Die Nachricht.
     * @param string $context Der Kontext.
     *
     * @return void
     */
    public static function debug( string $message, string $context = 'general' ): void {
        self::log( $message, self::LEVEL_DEBUG, $context );
    }

    /**
     * Loggt eine Info-Nachricht.
     *
     * @since 1.0.0
     *
     * @param string $message Die Nachricht.
     * @param string $context Der Kontext.
     *
     * @return void
     */
    public static function info( string $message, string $context = 'general' ): void {
        self::log( $message, self::LEVEL_INFO, $context );
    }

    /**
     * Loggt eine Warnung.
     *
     * @since 1.0.0
     *
     * @param string $message Die Nachricht.
     * @param string $context Der Kontext.
     *
     * @return void
     */
    public static function warning( string $message, string $context = 'general' ): void {
        self::log( $message, self::LEVEL_WARNING, $context );
    }

    /**
     * Loggt einen Fehler.
     *
     * @since 1.0.0
     *
     * @param string $message Die Nachricht.
     * @param string $context Der Kontext.
     *
     * @return void
     */
    public static function error( string $message, string $context = 'general' ): void {
        self::log( $message, self::LEVEL_ERROR, $context );
    }

    /**
     * Loggt eine Exception.
     *
     * @since 1.0.0
     *
     * @param Throwable $exception Die Exception.
     * @param string    $context   Der Kontext.
     *
     * @return void
     */
    public static function exception( Throwable $exception, string $context = 'general' ): void {
        $message = sprintf(
            'Exception: %s in %s:%d | Stack: %s',
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
            $exception->getTraceAsString()
        );
        
        self::error( $message, $context );
    }

    /**
     * Loggt einen API-Aufruf.
     *
     * @since 1.0.0
     *
     * @param string $endpoint     Der API-Endpoint.
     * @param array  $request_data Die Anfragedaten (ohne sensible Daten).
     * @param mixed  $response     Die Antwort.
     * @param float  $duration     Die Dauer in Sekunden.
     *
     * @return void
     */
    public static function api_call( string $endpoint, array $request_data, $response, float $duration ): void {
        $message = sprintf(
            'API Call to %s | Duration: %.3fs | Request: %s | Response: %s',
            $endpoint,
            $duration,
            wp_json_encode( self::sanitize_log_data( $request_data ) ),
            is_wp_error( $response ) ? $response->get_error_message() : 'Success'
        );
        
        self::debug( $message, 'api' );
    }

    /**
     * Loggt eine Benutzeraktion.
     *
     * @since 1.0.0
     *
     * @param string $action  Die Aktion.
     * @param array  $details Zusätzliche Details.
     *
     * @return void
     */
    public static function user_action( string $action, array $details = array() ): void {
        $message = sprintf(
            'User Action: %s | Details: %s',
            $action,
            wp_json_encode( $details )
        );
        
        self::info( $message, 'user' );
    }

    /**
     * Schreibt in die Log-Datei.
     *
     * @since 1.0.0
     *
     * @param string $entry Der Log-Eintrag.
     *
     * @return void
     */
    private static function write_to_file( string $entry ): void {
        if ( empty( self::$log_file ) ) {
            self::init();
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
        file_put_contents( self::$log_file, $entry, FILE_APPEND | LOCK_EX );
    }

    /**
     * Prüft ob Debug-Modus aktiviert ist.
     *
     * @since 1.0.0
     *
     * @return bool True wenn Debug aktiv.
     */
    private static function is_debug_enabled(): bool {
        // Prüfe Plugin-Option.
        $options = get_option( 'tcp_settings', array() );
        if ( ! empty( $options['debug_mode'] ) ) {
            return true;
        }

        // Prüfe WordPress Debug-Konstante.
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            return true;
        }

        // Prüfe Plugin-spezifische Debug-Konstante.
        if ( defined( 'TCP_DEBUG' ) && TCP_DEBUG ) {
            return true;
        }

        return false;
    }

    /**
     * Entfernt sensible Daten aus Log-Daten.
     *
     * @since 1.0.0
     *
     * @param array $data Die zu bereinigenden Daten.
     *
     * @return array Die bereinigten Daten.
     */
    private static function sanitize_log_data( array $data ): array {
        $sensitive_keys = array(
            'password',
            'api_key',
            'secret',
            'token',
            'authorization',
            'credit_card',
            'cvv',
            'card_number',
        );

        foreach ( $data as $key => $value ) {
            $lower_key = strtolower( $key );
            
            foreach ( $sensitive_keys as $sensitive ) {
                if ( str_contains( $lower_key, $sensitive ) ) {
                    $data[ $key ] = '[REDACTED]';
                    break;
                }
            }

            if ( is_array( $value ) ) {
                $data[ $key ] = self::sanitize_log_data( $value );
            }
        }

        return $data;
    }

    /**
     * Holt die letzten Log-Einträge.
     *
     * @since 1.0.0
     *
     * @param int    $lines  Anzahl der Zeilen.
     * @param string $level  Filter nach Level (optional).
     *
     * @return array Die Log-Einträge.
     */
    public static function get_recent_logs( int $lines = 100, string $level = '' ): array {
        if ( empty( self::$log_file ) ) {
            self::init();
        }

        if ( ! file_exists( self::$log_file ) ) {
            return array();
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
        $content = file_get_contents( self::$log_file );
        $all_lines = explode( "\n", trim( $content ) );
        $all_lines = array_filter( $all_lines );
        $all_lines = array_reverse( $all_lines );

        // Nach Level filtern.
        if ( $level ) {
            $level_upper = strtoupper( $level );
            $all_lines = array_filter( $all_lines, function( $line ) use ( $level_upper ) {
                return str_contains( $line, '[' . $level_upper . ']' );
            });
        }

        return array_slice( $all_lines, 0, $lines );
    }

    /**
     * Löscht alte Log-Dateien.
     *
     * @since 1.0.0
     *
     * @param int $days_to_keep Anzahl der Tage, die behalten werden sollen.
     *
     * @return int Anzahl gelöschter Dateien.
     */
    public static function cleanup_old_logs( int $days_to_keep = 30 ): int {
        $upload_dir = wp_upload_dir();
        $log_dir    = $upload_dir['basedir'] . '/theme-course-pro/logs/';
        
        if ( ! is_dir( $log_dir ) ) {
            return 0;
        }

        $deleted = 0;
        $cutoff  = strtotime( "-{$days_to_keep} days" );

        $files = glob( $log_dir . 'tcp-*.log' );
        foreach ( $files as $file ) {
            if ( filemtime( $file ) < $cutoff ) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
                if ( unlink( $file ) ) {
                    $deleted++;
                }
            }
        }

        return $deleted;
    }

    /**
     * Gibt Statistiken über die Logs zurück.
     *
     * @since 1.0.0
     *
     * @return array Die Log-Statistiken.
     */
    public static function get_statistics(): array {
        $upload_dir = wp_upload_dir();
        $log_dir    = $upload_dir['basedir'] . '/theme-course-pro/logs/';

        $stats = array(
            'total_files'  => 0,
            'total_size'   => 0,
            'errors_today' => 0,
            'warnings_today' => 0,
        );

        if ( ! is_dir( $log_dir ) ) {
            return $stats;
        }

        $files = glob( $log_dir . 'tcp-*.log' );
        $stats['total_files'] = count( $files );

        foreach ( $files as $file ) {
            $stats['total_size'] += filesize( $file );
        }

        // Heutige Fehler und Warnungen zählen.
        if ( file_exists( self::$log_file ) ) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
            $content = file_get_contents( self::$log_file );
            $stats['errors_today']   = substr_count( $content, '[ERROR]' );
            $stats['warnings_today'] = substr_count( $content, '[WARNING]' );
        }

        $stats['total_size_formatted'] = size_format( $stats['total_size'] );

        return $stats;
    }
}

// Logger initialisieren.
TCP_Logger::init();
