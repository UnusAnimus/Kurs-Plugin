<?php
/**
 * JWT Authentication Handler
 *
 * Handles JSON Web Token generation, validation and refresh.
 *
 * @package    ThemeCoursePro
 * @subpackage ThemeCoursePro/Auth
 * @since      1.1.0
 */

namespace ThemeCoursePro\Auth;

use WP_Error;
use WP_User;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * JWT Handler class.
 *
 * @since 1.1.0
 */
class JWTHandler {

    /**
     * JWT Algorithm.
     *
     * @var string
     */
    private const ALGORITHM = 'HS256';

    /**
     * Token expiration time in seconds (default: 1 hour).
     *
     * @var int
     */
    private int $token_expiration = 3600;

    /**
     * Refresh token expiration time in seconds (default: 7 days).
     *
     * @var int
     */
    private int $refresh_expiration = 604800;

    /**
     * Secret key for signing tokens.
     *
     * @var string
     */
    private string $secret_key;

    /**
     * Singleton instance.
     *
     * @var JWTHandler|null
     */
    private static ?JWTHandler $instance = null;

    /**
     * Get singleton instance.
     *
     * @since 1.1.0
     *
     * @return JWTHandler
     */
    public static function get_instance(): JWTHandler {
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
        $this->secret_key = $this->get_secret_key();
        
        // Allow customization of expiration times.
        $this->token_expiration   = apply_filters( 'tcp_jwt_token_expiration', $this->token_expiration );
        $this->refresh_expiration = apply_filters( 'tcp_jwt_refresh_expiration', $this->refresh_expiration );
    }

    /**
     * Get or generate the secret key.
     *
     * @since 1.1.0
     *
     * @return string
     */
    private function get_secret_key(): string {
        // First check for constant.
        if ( defined( 'TCP_JWT_SECRET_KEY' ) && TCP_JWT_SECRET_KEY ) {
            return TCP_JWT_SECRET_KEY;
        }

        // Then check for saved key.
        $saved_key = get_option( 'tcp_jwt_secret_key' );
        if ( $saved_key ) {
            return $saved_key;
        }

        // Generate a new key.
        $new_key = $this->generate_secret_key();
        update_option( 'tcp_jwt_secret_key', $new_key, false );
        
        return $new_key;
    }

    /**
     * Generate a cryptographically secure secret key.
     *
     * @since 1.1.0
     *
     * @return string
     */
    private function generate_secret_key(): string {
        return bin2hex( random_bytes( 32 ) );
    }

    /**
     * Generate a JWT token for a user.
     *
     * @since 1.1.0
     *
     * @param int   $user_id    User ID.
     * @param array $extra_data Additional data to include in token.
     * @return array|WP_Error Token data or error.
     */
    public function generate_token( int $user_id, array $extra_data = array() ) {
        $user = get_user_by( 'ID', $user_id );
        
        if ( ! $user ) {
            return new WP_Error(
                'tcp_jwt_user_not_found',
                __( 'User not found.', 'theme-course-pro' ),
                array( 'status' => 404 )
            );
        }

        $issued_at  = time();
        $expires_at = $issued_at + $this->token_expiration;

        // Build payload.
        $payload = array(
            'iss'  => get_bloginfo( 'url' ),           // Issuer
            'iat'  => $issued_at,                       // Issued at
            'exp'  => $expires_at,                      // Expiration
            'nbf'  => $issued_at,                       // Not before
            'sub'  => $user_id,                         // Subject (user ID)
            'data' => array(
                'user_id'      => $user_id,
                'user_email'   => $user->user_email,
                'display_name' => $user->display_name,
                'roles'        => $user->roles,
            ),
        );

        // Add extra data.
        if ( ! empty( $extra_data ) ) {
            $payload['data'] = array_merge( $payload['data'], $extra_data );
        }

        /**
         * Filter the JWT payload.
         *
         * @since 1.1.0
         *
         * @param array   $payload The token payload.
         * @param WP_User $user    The user object.
         */
        $payload = apply_filters( 'tcp_jwt_payload', $payload, $user );

        // Generate tokens.
        $access_token  = $this->encode( $payload );
        $refresh_token = $this->generate_refresh_token( $user_id );

        // Store refresh token hash.
        $this->store_refresh_token( $user_id, $refresh_token );

        return array(
            'access_token'  => $access_token,
            'refresh_token' => $refresh_token,
            'token_type'    => 'Bearer',
            'expires_in'    => $this->token_expiration,
            'expires_at'    => $expires_at,
            'user'          => array(
                'id'           => $user_id,
                'email'        => $user->user_email,
                'display_name' => $user->display_name,
                'avatar_url'   => get_avatar_url( $user_id, array( 'size' => 96 ) ),
            ),
        );
    }

    /**
     * Validate and decode a JWT token.
     *
     * @since 1.1.0
     *
     * @param string $token The JWT token.
     * @return object|WP_Error Decoded payload or error.
     */
    public function validate_token( string $token ) {
        try {
            $decoded = $this->decode( $token );
            
            if ( is_wp_error( $decoded ) ) {
                return $decoded;
            }

            // Check expiration.
            if ( isset( $decoded->exp ) && $decoded->exp < time() ) {
                return new WP_Error(
                    'tcp_jwt_expired',
                    __( 'Token has expired.', 'theme-course-pro' ),
                    array( 'status' => 401 )
                );
            }

            // Check not before.
            if ( isset( $decoded->nbf ) && $decoded->nbf > time() ) {
                return new WP_Error(
                    'tcp_jwt_not_valid_yet',
                    __( 'Token is not valid yet.', 'theme-course-pro' ),
                    array( 'status' => 401 )
                );
            }

            // Check issuer.
            if ( isset( $decoded->iss ) && $decoded->iss !== get_bloginfo( 'url' ) ) {
                return new WP_Error(
                    'tcp_jwt_invalid_issuer',
                    __( 'Token issuer is invalid.', 'theme-course-pro' ),
                    array( 'status' => 401 )
                );
            }

            // Verify user still exists.
            if ( isset( $decoded->sub ) ) {
                $user = get_user_by( 'ID', $decoded->sub );
                if ( ! $user ) {
                    return new WP_Error(
                        'tcp_jwt_user_not_found',
                        __( 'User no longer exists.', 'theme-course-pro' ),
                        array( 'status' => 401 )
                    );
                }
            }

            /**
             * Filter to add custom token validation.
             *
             * @since 1.1.0
             *
             * @param object $decoded The decoded token payload.
             */
            $decoded = apply_filters( 'tcp_jwt_validate_token', $decoded );

            return $decoded;

        } catch ( \Exception $e ) {
            return new WP_Error(
                'tcp_jwt_decode_error',
                $e->getMessage(),
                array( 'status' => 401 )
            );
        }
    }

    /**
     * Refresh an access token using a refresh token.
     *
     * @since 1.1.0
     *
     * @param string $refresh_token The refresh token.
     * @return array|WP_Error New token data or error.
     */
    public function refresh_token( string $refresh_token ) {
        // Validate refresh token.
        $validation = $this->validate_refresh_token( $refresh_token );
        
        if ( is_wp_error( $validation ) ) {
            return $validation;
        }

        $user_id = $validation['user_id'];

        // Revoke old refresh token.
        $this->revoke_refresh_token( $user_id, $refresh_token );

        // Generate new tokens.
        return $this->generate_token( $user_id );
    }

    /**
     * Revoke all tokens for a user.
     *
     * @since 1.1.0
     *
     * @param int $user_id User ID.
     * @return bool
     */
    public function revoke_all_tokens( int $user_id ): bool {
        delete_user_meta( $user_id, 'tcp_jwt_refresh_tokens' );
        
        /**
         * Fires after all tokens are revoked for a user.
         *
         * @since 1.1.0
         *
         * @param int $user_id The user ID.
         */
        do_action( 'tcp_jwt_tokens_revoked', $user_id );
        
        return true;
    }

    /**
     * Encode payload to JWT.
     *
     * @since 1.1.0
     *
     * @param array $payload The payload data.
     * @return string The JWT token.
     */
    private function encode( array $payload ): string {
        $header = array(
            'alg' => self::ALGORITHM,
            'typ' => 'JWT',
        );

        $segments = array(
            $this->base64url_encode( wp_json_encode( $header ) ),
            $this->base64url_encode( wp_json_encode( $payload ) ),
        );

        $signing_input = implode( '.', $segments );
        $signature     = $this->sign( $signing_input );
        $segments[]    = $this->base64url_encode( $signature );

        return implode( '.', $segments );
    }

    /**
     * Decode JWT to payload.
     *
     * @since 1.1.0
     *
     * @param string $token The JWT token.
     * @return object|WP_Error Decoded payload or error.
     */
    private function decode( string $token ) {
        $parts = explode( '.', $token );

        if ( count( $parts ) !== 3 ) {
            return new WP_Error(
                'tcp_jwt_invalid_format',
                __( 'Invalid token format.', 'theme-course-pro' ),
                array( 'status' => 401 )
            );
        }

        list( $header_b64, $payload_b64, $signature_b64 ) = $parts;

        $header = json_decode( $this->base64url_decode( $header_b64 ) );
        if ( ! $header || ! isset( $header->alg ) ) {
            return new WP_Error(
                'tcp_jwt_invalid_header',
                __( 'Invalid token header.', 'theme-course-pro' ),
                array( 'status' => 401 )
            );
        }

        if ( $header->alg !== self::ALGORITHM ) {
            return new WP_Error(
                'tcp_jwt_invalid_algorithm',
                __( 'Invalid token algorithm.', 'theme-course-pro' ),
                array( 'status' => 401 )
            );
        }

        // Verify signature.
        $signing_input    = $header_b64 . '.' . $payload_b64;
        $signature        = $this->base64url_decode( $signature_b64 );
        $expected_signature = $this->sign( $signing_input );

        if ( ! hash_equals( $expected_signature, $signature ) ) {
            return new WP_Error(
                'tcp_jwt_invalid_signature',
                __( 'Invalid token signature.', 'theme-course-pro' ),
                array( 'status' => 401 )
            );
        }

        $payload = json_decode( $this->base64url_decode( $payload_b64 ) );
        if ( ! $payload ) {
            return new WP_Error(
                'tcp_jwt_invalid_payload',
                __( 'Invalid token payload.', 'theme-course-pro' ),
                array( 'status' => 401 )
            );
        }

        return $payload;
    }

    /**
     * Sign data using HMAC-SHA256.
     *
     * @since 1.1.0
     *
     * @param string $data Data to sign.
     * @return string Signature.
     */
    private function sign( string $data ): string {
        return hash_hmac( 'sha256', $data, $this->secret_key, true );
    }

    /**
     * Generate a refresh token.
     *
     * @since 1.1.0
     *
     * @param int $user_id User ID.
     * @return string Refresh token.
     */
    private function generate_refresh_token( int $user_id ): string {
        $data = array(
            'user_id' => $user_id,
            'exp'     => time() + $this->refresh_expiration,
            'jti'     => bin2hex( random_bytes( 16 ) ), // Unique token ID
        );

        return $this->base64url_encode( wp_json_encode( $data ) ) . '.' . 
               $this->base64url_encode( $this->sign( wp_json_encode( $data ) ) );
    }

    /**
     * Store refresh token for a user.
     *
     * @since 1.1.0
     *
     * @param int    $user_id       User ID.
     * @param string $refresh_token Refresh token.
     * @return void
     */
    private function store_refresh_token( int $user_id, string $refresh_token ): void {
        $tokens = get_user_meta( $user_id, 'tcp_jwt_refresh_tokens', true ) ?: array();
        
        // Limit stored tokens (max 5 devices).
        if ( count( $tokens ) >= 5 ) {
            array_shift( $tokens );
        }

        $tokens[] = array(
            'hash'       => wp_hash( $refresh_token ),
            'created_at' => time(),
            'expires_at' => time() + $this->refresh_expiration,
            'user_agent' => isset( $_SERVER['HTTP_USER_AGENT'] ) 
                ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) 
                : 'Unknown',
            'ip'         => $this->get_client_ip(),
        );

        update_user_meta( $user_id, 'tcp_jwt_refresh_tokens', $tokens );
    }

    /**
     * Validate a refresh token.
     *
     * @since 1.1.0
     *
     * @param string $refresh_token Refresh token.
     * @return array|WP_Error Validation result or error.
     */
    private function validate_refresh_token( string $refresh_token ) {
        $parts = explode( '.', $refresh_token );
        
        if ( count( $parts ) !== 2 ) {
            return new WP_Error(
                'tcp_jwt_invalid_refresh',
                __( 'Invalid refresh token format.', 'theme-course-pro' ),
                array( 'status' => 401 )
            );
        }

        list( $data_b64, $signature_b64 ) = $parts;

        $data = json_decode( $this->base64url_decode( $data_b64 ), true );
        if ( ! $data || ! isset( $data['user_id'], $data['exp'], $data['jti'] ) ) {
            return new WP_Error(
                'tcp_jwt_invalid_refresh_data',
                __( 'Invalid refresh token data.', 'theme-course-pro' ),
                array( 'status' => 401 )
            );
        }

        // Verify signature.
        $expected_signature = $this->base64url_encode( $this->sign( wp_json_encode( $data ) ) );
        if ( ! hash_equals( $expected_signature, $signature_b64 ) ) {
            return new WP_Error(
                'tcp_jwt_invalid_refresh_signature',
                __( 'Invalid refresh token signature.', 'theme-course-pro' ),
                array( 'status' => 401 )
            );
        }

        // Check expiration.
        if ( $data['exp'] < time() ) {
            return new WP_Error(
                'tcp_jwt_refresh_expired',
                __( 'Refresh token has expired.', 'theme-course-pro' ),
                array( 'status' => 401 )
            );
        }

        // Verify token is stored.
        $user_id = $data['user_id'];
        $tokens  = get_user_meta( $user_id, 'tcp_jwt_refresh_tokens', true ) ?: array();
        $hash    = wp_hash( $refresh_token );
        $found   = false;

        foreach ( $tokens as $stored ) {
            if ( hash_equals( $stored['hash'], $hash ) ) {
                $found = true;
                break;
            }
        }

        if ( ! $found ) {
            return new WP_Error(
                'tcp_jwt_refresh_revoked',
                __( 'Refresh token has been revoked.', 'theme-course-pro' ),
                array( 'status' => 401 )
            );
        }

        return array(
            'user_id' => $user_id,
            'jti'     => $data['jti'],
        );
    }

    /**
     * Revoke a specific refresh token.
     *
     * @since 1.1.0
     *
     * @param int    $user_id       User ID.
     * @param string $refresh_token Refresh token to revoke.
     * @return bool
     */
    private function revoke_refresh_token( int $user_id, string $refresh_token ): bool {
        $tokens = get_user_meta( $user_id, 'tcp_jwt_refresh_tokens', true ) ?: array();
        $hash   = wp_hash( $refresh_token );

        $tokens = array_filter( $tokens, function( $stored ) use ( $hash ) {
            return ! hash_equals( $stored['hash'], $hash );
        } );

        update_user_meta( $user_id, 'tcp_jwt_refresh_tokens', array_values( $tokens ) );
        
        return true;
    }

    /**
     * Base64 URL-safe encode.
     *
     * @since 1.1.0
     *
     * @param string $data Data to encode.
     * @return string Encoded data.
     */
    private function base64url_encode( string $data ): string {
        return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
    }

    /**
     * Base64 URL-safe decode.
     *
     * @since 1.1.0
     *
     * @param string $data Data to decode.
     * @return string Decoded data.
     */
    private function base64url_decode( string $data ): string {
        $remainder = strlen( $data ) % 4;
        if ( $remainder ) {
            $data .= str_repeat( '=', 4 - $remainder );
        }
        return base64_decode( strtr( $data, '-_', '+/' ) );
    }

    /**
     * Get client IP address.
     *
     * @since 1.1.0
     *
     * @return string
     */
    private function get_client_ip(): string {
        $ip_keys = array(
            'HTTP_CF_CONNECTING_IP', // Cloudflare
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
            'REMOTE_ADDR',
        );

        foreach ( $ip_keys as $key ) {
            if ( ! empty( $_SERVER[ $key ] ) ) {
                $ip = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
                // Handle comma-separated IPs.
                if ( strpos( $ip, ',' ) !== false ) {
                    $ip = trim( explode( ',', $ip )[0] );
                }
                if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
                    return $ip;
                }
            }
        }

        return '0.0.0.0';
    }

    /**
     * Get token expiration time.
     *
     * @since 1.1.0
     *
     * @return int Expiration in seconds.
     */
    public function get_token_expiration(): int {
        return $this->token_expiration;
    }

    /**
     * Get refresh token expiration time.
     *
     * @since 1.1.0
     *
     * @return int Expiration in seconds.
     */
    public function get_refresh_expiration(): int {
        return $this->refresh_expiration;
    }
}

/**
 * Get JWT Handler instance.
 *
 * @since 1.1.0
 *
 * @return JWTHandler
 */
function tcp_jwt(): JWTHandler {
    return JWTHandler::get_instance();
}
