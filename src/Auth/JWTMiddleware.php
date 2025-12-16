<?php
/**
 * JWT Authentication Middleware
 *
 * Handles JWT token validation for REST API requests.
 *
 * @package    ThemeCoursePro
 * @subpackage ThemeCoursePro/Auth
 * @since      1.1.0
 */

namespace ThemeCoursePro\Auth;

use WP_Error;
use WP_REST_Request;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * JWT Middleware class.
 *
 * @since 1.1.0
 */
class JWTMiddleware {

    /**
     * Singleton instance.
     *
     * @var JWTMiddleware|null
     */
    private static ?JWTMiddleware $instance = null;

    /**
     * Get singleton instance.
     *
     * @since 1.1.0
     *
     * @return JWTMiddleware
     */
    public static function get_instance(): JWTMiddleware {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor.
     *
     * @since 1.1.0
     */
    private function __construct() {
        // Hook into REST API authentication.
        add_filter( 'determine_current_user', array( $this, 'authenticate' ), 20 );
        add_filter( 'rest_authentication_errors', array( $this, 'check_authentication_error' ), 20 );
        
        // Add CORS headers for API.
        add_action( 'rest_api_init', array( $this, 'add_cors_headers' ), 15 );
    }

    /**
     * Authenticate user via JWT token.
     *
     * @since 1.1.0
     *
     * @param int|bool $user_id Current user ID or false.
     * @return int|bool User ID if authenticated, original value otherwise.
     */
    public function authenticate( $user_id ) {
        // Don't override if user is already authenticated.
        if ( $user_id ) {
            return $user_id;
        }

        // Only process for REST API requests.
        if ( ! $this->is_rest_request() ) {
            return $user_id;
        }

        // Get token from request.
        $token = $this->get_token_from_request();
        
        if ( ! $token ) {
            return $user_id;
        }

        // Validate token.
        $jwt     = JWTHandler::get_instance();
        $decoded = $jwt->validate_token( $token );

        if ( is_wp_error( $decoded ) ) {
            // Store error for later.
            $this->set_authentication_error( $decoded );
            return $user_id;
        }

        // Return user ID from token.
        if ( isset( $decoded->sub ) ) {
            return (int) $decoded->sub;
        }

        if ( isset( $decoded->data->user_id ) ) {
            return (int) $decoded->data->user_id;
        }

        return $user_id;
    }

    /**
     * Check for authentication errors.
     *
     * @since 1.1.0
     *
     * @param WP_Error|null $error Current error.
     * @return WP_Error|null
     */
    public function check_authentication_error( $error ) {
        // Pass through existing errors.
        if ( ! empty( $error ) ) {
            return $error;
        }

        // Return any stored authentication error.
        return $this->get_authentication_error();
    }

    /**
     * Add CORS headers for API requests.
     *
     * @since 1.1.0
     *
     * @return void
     */
    public function add_cors_headers(): void {
        // Only add headers for our namespace.
        if ( ! $this->is_tcp_api_request() ) {
            return;
        }

        // Get allowed origins.
        $allowed_origins = apply_filters( 'tcp_cors_allowed_origins', array(
            get_bloginfo( 'url' ),
        ) );

        $origin = isset( $_SERVER['HTTP_ORIGIN'] ) 
            ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) )
            : '';

        // Check if origin is allowed.
        if ( in_array( $origin, $allowed_origins, true ) || in_array( '*', $allowed_origins, true ) ) {
            header( 'Access-Control-Allow-Origin: ' . ( $origin ?: '*' ) );
        }

        header( 'Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS' );
        header( 'Access-Control-Allow-Credentials: true' );
        header( 'Access-Control-Allow-Headers: Authorization, Content-Type, X-Requested-With, X-WP-Nonce' );
        header( 'Access-Control-Max-Age: 86400' );

        // Handle preflight requests.
        if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'OPTIONS' === $_SERVER['REQUEST_METHOD'] ) {
            status_header( 200 );
            exit;
        }
    }

    /**
     * Get JWT token from request.
     *
     * @since 1.1.0
     *
     * @return string|null Token or null.
     */
    private function get_token_from_request(): ?string {
        // Check Authorization header first.
        $auth_header = $this->get_authorization_header();
        
        if ( $auth_header ) {
            // Check for Bearer token.
            if ( preg_match( '/^Bearer\s+(.+)$/i', $auth_header, $matches ) ) {
                return $matches[1];
            }
        }

        // Check query parameter (not recommended for production).
        if ( isset( $_GET['token'] ) && defined( 'TCP_ALLOW_TOKEN_QUERY' ) && TCP_ALLOW_TOKEN_QUERY ) {
            return sanitize_text_field( wp_unslash( $_GET['token'] ) );
        }

        return null;
    }

    /**
     * Get Authorization header.
     *
     * @since 1.1.0
     *
     * @return string|null
     */
    private function get_authorization_header(): ?string {
        // Check for Apache/nginx.
        if ( isset( $_SERVER['HTTP_AUTHORIZATION'] ) ) {
            return sanitize_text_field( wp_unslash( $_SERVER['HTTP_AUTHORIZATION'] ) );
        }

        // Check for redirect (Apache workaround).
        if ( isset( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) ) {
            return sanitize_text_field( wp_unslash( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) );
        }

        // Try Apache function.
        if ( function_exists( 'apache_request_headers' ) ) {
            $headers = apache_request_headers();
            if ( isset( $headers['Authorization'] ) ) {
                return $headers['Authorization'];
            }
            // Check case-insensitive.
            foreach ( $headers as $key => $value ) {
                if ( strtolower( $key ) === 'authorization' ) {
                    return $value;
                }
            }
        }

        // Try getallheaders.
        if ( function_exists( 'getallheaders' ) ) {
            $headers = getallheaders();
            if ( isset( $headers['Authorization'] ) ) {
                return $headers['Authorization'];
            }
        }

        return null;
    }

    /**
     * Check if current request is a REST API request.
     *
     * @since 1.1.0
     *
     * @return bool
     */
    private function is_rest_request(): bool {
        if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
            return true;
        }

        // Check URL.
        $rest_prefix = rest_get_url_prefix();
        $request_uri = isset( $_SERVER['REQUEST_URI'] ) 
            ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) )
            : '';

        return strpos( $request_uri, '/' . $rest_prefix . '/' ) !== false;
    }

    /**
     * Check if request is for our API namespace.
     *
     * @since 1.1.0
     *
     * @return bool
     */
    private function is_tcp_api_request(): bool {
        $request_uri = isset( $_SERVER['REQUEST_URI'] ) 
            ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) )
            : '';

        return strpos( $request_uri, '/theme-course-pro/v1/' ) !== false;
    }

    /**
     * Store authentication error.
     *
     * @since 1.1.0
     *
     * @param WP_Error $error The error.
     * @return void
     */
    private function set_authentication_error( WP_Error $error ): void {
        global $tcp_jwt_auth_error;
        $tcp_jwt_auth_error = $error;
    }

    /**
     * Get stored authentication error.
     *
     * @since 1.1.0
     *
     * @return WP_Error|null
     */
    private function get_authentication_error(): ?WP_Error {
        global $tcp_jwt_auth_error;
        return $tcp_jwt_auth_error ?? null;
    }
}

/**
 * Initialize JWT Middleware.
 *
 * @since 1.1.0
 *
 * @return JWTMiddleware
 */
function tcp_jwt_middleware(): JWTMiddleware {
    return JWTMiddleware::get_instance();
}

// Auto-initialize when file is loaded.
add_action( 'plugins_loaded', 'ThemeCoursePro\\Auth\\tcp_jwt_middleware', 5 );
