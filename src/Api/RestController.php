<?php
/**
 * REST API Controller Basis-Klasse.
 *
 * Stellt eine Basis für alle REST-Endpunkte bereit.
 *
 * @package ThemeCoursePro
 * @subpackage Api
 * @since 1.1.0
 */

namespace ThemeCoursePro\Api;

use WP_REST_Controller;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
use WP_Error;
use ThemeCoursePro\Auth\JWTHandler;

// Verhindere direkten Zugriff.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Abstrakte Basis-Klasse für REST-Controller.
 *
 * @since 1.1.0
 */
abstract class RestController extends WP_REST_Controller {

    /**
     * API-Namespace.
     *
     * @since 1.1.0
     * @var string
     */
    protected $namespace = 'theme-course-pro/v1';

    /**
     * Konstruktor.
     *
     * @since 1.1.0
     */
    public function __construct() {
        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
    }

    /**
     * Registriert die Routen - muss von Unterklassen implementiert werden.
     *
     * @since 1.1.0
     *
     * @return void
     */
    abstract public function register_routes(): void;

    /**
     * Prüft ob der Benutzer eingeloggt ist (Session oder JWT).
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Der Request.
     *
     * @return bool|WP_Error True wenn berechtigt.
     */
    public function check_logged_in( WP_REST_Request $request ) {
        // Check session authentication first.
        if ( is_user_logged_in() ) {
            return true;
        }

        // Check JWT authentication via middleware (sets user via determine_current_user filter).
        // If still not logged in after middleware, return error.
        if ( ! is_user_logged_in() ) {
            return new WP_Error(
                'rest_not_logged_in',
                __( 'Du musst eingeloggt sein.', 'theme-course-pro' ),
                array( 'status' => 401 )
            );
        }
        return true;
    }

    /**
     * Prüft ob der Request einen gültigen JWT Token hat.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Der Request.
     *
     * @return bool|WP_Error True wenn gültiger JWT Token.
     */
    public function check_jwt_auth( WP_REST_Request $request ) {
        $token = $this->get_token_from_request( $request );
        
        if ( ! $token ) {
            return new WP_Error(
                'rest_no_token',
                __( 'Kein Authentifizierungs-Token gefunden.', 'theme-course-pro' ),
                array( 'status' => 401 )
            );
        }

        $jwt     = JWTHandler::get_instance();
        $decoded = $jwt->validate_token( $token );

        if ( is_wp_error( $decoded ) ) {
            return $decoded;
        }

        return true;
    }

    /**
     * Prüft ob der Request entweder Session oder JWT Authentifizierung hat.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Der Request.
     *
     * @return bool|WP_Error True wenn authentifiziert.
     */
    public function check_any_auth( WP_REST_Request $request ) {
        // Check session auth first.
        if ( is_user_logged_in() ) {
            return true;
        }

        // Check JWT auth.
        $token = $this->get_token_from_request( $request );
        if ( $token ) {
            $jwt     = JWTHandler::get_instance();
            $decoded = $jwt->validate_token( $token );

            if ( ! is_wp_error( $decoded ) ) {
                // Set the user for this request.
                $user_id = $decoded->sub ?? ( $decoded->data->user_id ?? 0 );
                if ( $user_id ) {
                    wp_set_current_user( $user_id );
                    return true;
                }
            }
        }

        return new WP_Error(
            'rest_not_authenticated',
            __( 'Authentifizierung erforderlich.', 'theme-course-pro' ),
            array( 'status' => 401 )
        );
    }

    /**
     * Alias für check_any_auth - prüft ob authentifiziert (Session oder JWT).
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Der Request.
     *
     * @return bool|WP_Error True wenn authentifiziert.
     */
    public function check_authenticated( WP_REST_Request $request ) {
        return $this->check_any_auth( $request );
    }

    /**
     * Extrahiert JWT Token aus dem Request.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Der Request.
     *
     * @return string|null Der Token oder null.
     */
    protected function get_token_from_request( WP_REST_Request $request ): ?string {
        // Check Authorization header.
        $auth_header = $request->get_header( 'Authorization' );
        
        if ( $auth_header && preg_match( '/^Bearer\s+(.+)$/i', $auth_header, $matches ) ) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Holt User ID aus JWT Token.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Der Request.
     *
     * @return int|WP_Error User ID oder Error.
     */
    protected function get_user_id_from_jwt( WP_REST_Request $request ) {
        $token = $this->get_token_from_request( $request );
        
        if ( ! $token ) {
            return new WP_Error(
                'rest_no_token',
                __( 'Kein Token gefunden.', 'theme-course-pro' ),
                array( 'status' => 401 )
            );
        }

        $jwt     = JWTHandler::get_instance();
        $decoded = $jwt->validate_token( $token );

        if ( is_wp_error( $decoded ) ) {
            return $decoded;
        }

        return (int) ( $decoded->sub ?? ( $decoded->data->user_id ?? 0 ) );
    }

    /**
     * Prüft ob der Benutzer Admin ist.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Der Request.
     *
     * @return bool|WP_Error True wenn berechtigt.
     */
    public function check_admin( WP_REST_Request $request ) {
        if ( ! current_user_can( 'manage_options' ) ) {
            return new WP_Error(
                'rest_forbidden',
                __( 'Keine Berechtigung.', 'theme-course-pro' ),
                array( 'status' => 403 )
            );
        }
        return true;
    }

    /**
     * Prüft ob der Benutzer Instructor ist.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Der Request.
     *
     * @return bool|WP_Error True wenn berechtigt.
     */
    public function check_instructor( WP_REST_Request $request ) {
        if ( ! current_user_can( 'tcp_manage_courses' ) && ! current_user_can( 'manage_options' ) ) {
            return new WP_Error(
                'rest_forbidden',
                __( 'Du musst Instructor sein.', 'theme-course-pro' ),
                array( 'status' => 403 )
            );
        }
        return true;
    }

    /**
     * Erstellt eine erfolgreiche Response.
     *
     * @since 1.1.0
     *
     * @param mixed  $data    Die Daten.
     * @param int    $status  Der HTTP-Status.
     * @param string $message Die Nachricht.
     *
     * @return WP_REST_Response Die Response.
     */
    protected function success( $data = null, int $status = 200, string $message = '' ): WP_REST_Response {
        $response = array(
            'success' => true,
        );

        if ( $message ) {
            $response['message'] = $message;
        }

        if ( null !== $data ) {
            $response['data'] = $data;
        }

        return new WP_REST_Response( $response, $status );
    }

    /**
     * Erstellt eine Fehler-Response.
     *
     * @since 1.1.0
     *
     * @param string $code    Der Fehlercode.
     * @param string $message Die Fehlermeldung.
     * @param int    $status  Der HTTP-Status.
     * @param array  $data    Zusätzliche Daten.
     *
     * @return WP_Error Der Fehler.
     */
    protected function error( string $code, string $message, int $status = 400, array $data = array() ): WP_Error {
        return new WP_Error( $code, $message, array_merge( array( 'status' => $status ), $data ) );
    }

    /**
     * Validiert und sanitisiert einen Parameter.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Der Request.
     * @param string          $param   Der Parameter-Name.
     * @param string          $type    Der erwartete Typ.
     * @param mixed           $default Der Standardwert.
     *
     * @return mixed Der sanitisierte Wert.
     */
    protected function get_param( WP_REST_Request $request, string $param, string $type = 'string', $default = null ) {
        $value = $request->get_param( $param );

        if ( null === $value ) {
            return $default;
        }

        switch ( $type ) {
            case 'int':
            case 'integer':
                return absint( $value );

            case 'float':
                return (float) $value;

            case 'bool':
            case 'boolean':
                return filter_var( $value, FILTER_VALIDATE_BOOLEAN );

            case 'array':
                return is_array( $value ) ? $value : array();

            case 'email':
                return sanitize_email( $value );

            case 'url':
                return esc_url_raw( $value );

            case 'string':
            default:
                return sanitize_text_field( $value );
        }
    }

    /**
     * Holt Pagination-Parameter.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Der Request.
     *
     * @return array Die Pagination-Parameter.
     */
    protected function get_pagination( WP_REST_Request $request ): array {
        return array(
            'page'     => max( 1, $this->get_param( $request, 'page', 'int', 1 ) ),
            'per_page' => min( 100, max( 1, $this->get_param( $request, 'per_page', 'int', 10 ) ) ),
        );
    }

    /**
     * Fügt Pagination-Headers zur Response hinzu.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Response $response   Die Response.
     * @param int              $total      Die Gesamtanzahl.
     * @param int              $per_page   Items pro Seite.
     * @param int              $page       Aktuelle Seite.
     *
     * @return WP_REST_Response Die modifizierte Response.
     */
    protected function add_pagination_headers( WP_REST_Response $response, int $total, int $per_page, int $page ): WP_REST_Response {
        $total_pages = ceil( $total / $per_page );

        $response->header( 'X-WP-Total', $total );
        $response->header( 'X-WP-TotalPages', $total_pages );

        return $response;
    }

    /**
     * Gibt die Standard-Schema-Eigenschaften zurück.
     *
     * @since 1.1.0
     *
     * @return array Die Schema-Eigenschaften.
     */
    protected function get_default_schema_properties(): array {
        return array(
            'id' => array(
                'description' => __( 'Eindeutige ID.', 'theme-course-pro' ),
                'type'        => 'integer',
                'readonly'    => true,
            ),
            'date_created' => array(
                'description' => __( 'Erstellungsdatum (ISO 8601).', 'theme-course-pro' ),
                'type'        => 'string',
                'format'      => 'date-time',
                'readonly'    => true,
            ),
            'date_modified' => array(
                'description' => __( 'Änderungsdatum (ISO 8601).', 'theme-course-pro' ),
                'type'        => 'string',
                'format'      => 'date-time',
                'readonly'    => true,
            ),
        );
    }

    /**
     * Loggt einen API-Aufruf.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request  Der Request.
     * @param string          $endpoint Der Endpunkt.
     *
     * @return void
     */
    protected function log_request( WP_REST_Request $request, string $endpoint ): void {
        if ( ! tcp_is_debug() ) {
            return;
        }

        $message = sprintf(
            'API Request: %s %s | User: %d | IP: %s',
            $request->get_method(),
            $endpoint,
            get_current_user_id(),
            \TCP_Security::get_client_ip()
        );

        tcp_log( $message, 'debug', 'api' );
    }
}
