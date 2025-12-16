<?php
/**
 * Rate Limiter for API Protection
 *
 * Implements rate limiting to prevent API abuse.
 *
 * @package    ThemeCoursePro
 * @subpackage ThemeCoursePro/Security
 * @since      1.1.0
 */

namespace ThemeCoursePro\Security;

use WP_Error;
use WP_REST_Request;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Rate Limiter class.
 *
 * @since 1.1.0
 */
class RateLimiter {

    /**
     * Singleton instance.
     *
     * @var RateLimiter|null
     */
    private static ?RateLimiter $instance = null;

    /**
     * Cache group for rate limiting.
     *
     * @var string
     */
    private const CACHE_GROUP = 'tcp_rate_limit';

    /**
     * Default rate limits.
     *
     * @var array
     */
    private array $limits = array(
        'default'    => array( 'requests' => 60,  'window' => 60 ),    // 60 requests per minute.
        'auth'       => array( 'requests' => 5,   'window' => 60 ),    // 5 login attempts per minute.
        'api'        => array( 'requests' => 100, 'window' => 60 ),    // 100 API requests per minute.
        'submission' => array( 'requests' => 10,  'window' => 60 ),    // 10 form submissions per minute.
        'search'     => array( 'requests' => 20,  'window' => 60 ),    // 20 searches per minute.
    );

    /**
     * Get singleton instance.
     *
     * @since 1.1.0
     *
     * @return RateLimiter
     */
    public static function get_instance(): RateLimiter {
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
        // Allow customization of limits.
        $this->limits = apply_filters( 'tcp_rate_limits', $this->limits );
        
        // Hook into REST API.
        add_filter( 'rest_pre_dispatch', array( $this, 'check_rate_limit' ), 10, 3 );
        
        // Add rate limit headers.
        add_filter( 'rest_post_dispatch', array( $this, 'add_rate_limit_headers' ), 10, 3 );
    }

    /**
     * Check rate limit before API dispatch.
     *
     * @since 1.1.0
     *
     * @param mixed           $result  Pre-dispatch result.
     * @param WP_REST_Server  $server  REST server instance.
     * @param WP_REST_Request $request Request object.
     *
     * @return mixed|WP_Error Result or error if rate limited.
     */
    public function check_rate_limit( $result, $server, $request ) {
        // Skip if already errored.
        if ( is_wp_error( $result ) ) {
            return $result;
        }

        // Only check our namespace.
        $route = $request->get_route();
        if ( strpos( $route, '/theme-course-pro/v1/' ) === false ) {
            return $result;
        }

        // Determine limit type based on route.
        $type = $this->get_limit_type_for_route( $route, $request->get_method() );
        
        // Check rate limit.
        $check = $this->check( $type );
        
        if ( is_wp_error( $check ) ) {
            return $check;
        }

        return $result;
    }

    /**
     * Determine rate limit type based on route.
     *
     * @since 1.1.0
     *
     * @param string $route  The route.
     * @param string $method The HTTP method.
     *
     * @return string The limit type.
     */
    private function get_limit_type_for_route( string $route, string $method ): string {
        // Auth endpoints.
        if ( strpos( $route, '/auth/' ) !== false ) {
            return 'auth';
        }

        // Search endpoints.
        if ( strpos( $route, '/search' ) !== false || 'GET' === $method && strpos( $route, '?' ) !== false ) {
            return 'search';
        }

        // Form submissions (POST/PUT/PATCH).
        if ( in_array( $method, array( 'POST', 'PUT', 'PATCH' ), true ) ) {
            return 'submission';
        }

        return 'api';
    }

    /**
     * Add rate limit headers to response.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Response $response Response object.
     * @param WP_REST_Server   $server   REST server instance.
     * @param WP_REST_Request  $request  Request object.
     *
     * @return WP_REST_Response Modified response.
     */
    public function add_rate_limit_headers( $response, $server, $request ) {
        $route = $request->get_route();
        
        // Only for our namespace.
        if ( strpos( $route, '/theme-course-pro/v1/' ) === false ) {
            return $response;
        }

        $type       = $this->get_limit_type_for_route( $route, $request->get_method() );
        $identifier = $this->get_identifier();
        $key        = $this->get_cache_key( $identifier, $type );
        $limit      = $this->limits[ $type ] ?? $this->limits['default'];
        
        // Get current count.
        $data = $this->get_rate_data( $key );
        
        $response->header( 'X-RateLimit-Limit', $limit['requests'] );
        $response->header( 'X-RateLimit-Remaining', max( 0, $limit['requests'] - $data['count'] ) );
        $response->header( 'X-RateLimit-Reset', $data['reset'] );

        return $response;
    }

    /**
     * Check if request is rate limited.
     *
     * @since 1.1.0
     *
     * @param string      $type       The limit type.
     * @param string|null $identifier Optional custom identifier.
     *
     * @return bool|WP_Error True if allowed, WP_Error if rate limited.
     */
    public function check( string $type = 'default', ?string $identifier = null ) {
        $identifier = $identifier ?? $this->get_identifier();
        $key        = $this->get_cache_key( $identifier, $type );
        $limit      = $this->limits[ $type ] ?? $this->limits['default'];

        // Get current rate data.
        $data = $this->get_rate_data( $key );

        // Check if window has expired.
        if ( time() > $data['reset'] ) {
            // Reset the counter.
            $data = array(
                'count' => 1,
                'reset' => time() + $limit['window'],
            );
            $this->set_rate_data( $key, $data, $limit['window'] );
            return true;
        }

        // Increment counter.
        $data['count']++;

        // Check if over limit.
        if ( $data['count'] > $limit['requests'] ) {
            $retry_after = $data['reset'] - time();

            /**
             * Fires when a rate limit is exceeded.
             *
             * @since 1.1.0
             *
             * @param string $type       The limit type.
             * @param string $identifier The identifier (IP or user ID).
             * @param array  $data       The rate data.
             */
            do_action( 'tcp_rate_limit_exceeded', $type, $identifier, $data );

            return new WP_Error(
                'rate_limit_exceeded',
                sprintf(
                    /* translators: %d: seconds until rate limit resets */
                    __( 'Zu viele Anfragen. Bitte warte %d Sekunden.', 'theme-course-pro' ),
                    $retry_after
                ),
                array(
                    'status'      => 429,
                    'retry_after' => $retry_after,
                )
            );
        }

        // Update counter.
        $this->set_rate_data( $key, $data, $data['reset'] - time() );

        return true;
    }

    /**
     * Get identifier for rate limiting.
     *
     * @since 1.1.0
     *
     * @return string The identifier (user ID or IP).
     */
    private function get_identifier(): string {
        // Use user ID for logged-in users.
        if ( is_user_logged_in() ) {
            return 'user_' . get_current_user_id();
        }

        // Use IP for guests.
        return 'ip_' . $this->get_client_ip();
    }

    /**
     * Get client IP address.
     *
     * @since 1.1.0
     *
     * @return string The IP address.
     */
    private function get_client_ip(): string {
        // Check for proxy headers (be careful with these in production).
        $headers = array(
            'HTTP_CF_CONNECTING_IP', // Cloudflare.
            'HTTP_X_REAL_IP',        // Nginx.
            'HTTP_X_FORWARDED_FOR',  // Load balancers.
        );

        foreach ( $headers as $header ) {
            if ( ! empty( $_SERVER[ $header ] ) ) {
                $ips = explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) ) );
                $ip  = trim( $ips[0] );
                
                if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
                    return $ip;
                }
            }
        }

        return isset( $_SERVER['REMOTE_ADDR'] ) 
            ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
            : '0.0.0.0';
    }

    /**
     * Get cache key.
     *
     * @since 1.1.0
     *
     * @param string $identifier The identifier.
     * @param string $type       The limit type.
     *
     * @return string The cache key.
     */
    private function get_cache_key( string $identifier, string $type ): string {
        return 'tcp_rl_' . md5( $identifier . '_' . $type );
    }

    /**
     * Get rate data from cache.
     *
     * @since 1.1.0
     *
     * @param string $key The cache key.
     *
     * @return array The rate data.
     */
    private function get_rate_data( string $key ): array {
        // Try object cache first.
        $data = wp_cache_get( $key, self::CACHE_GROUP );

        if ( false === $data ) {
            // Fall back to transient.
            $data = get_transient( $key );
        }

        if ( ! is_array( $data ) ) {
            return array(
                'count' => 0,
                'reset' => time() + 60,
            );
        }

        return $data;
    }

    /**
     * Set rate data in cache.
     *
     * @since 1.1.0
     *
     * @param string $key        The cache key.
     * @param array  $data       The rate data.
     * @param int    $expiration Expiration in seconds.
     *
     * @return void
     */
    private function set_rate_data( string $key, array $data, int $expiration ): void {
        // Try object cache first.
        wp_cache_set( $key, $data, self::CACHE_GROUP, $expiration );

        // Also set transient as fallback.
        set_transient( $key, $data, $expiration );
    }

    /**
     * Reset rate limit for an identifier.
     *
     * @since 1.1.0
     *
     * @param string $type       The limit type.
     * @param string $identifier The identifier.
     *
     * @return void
     */
    public function reset( string $type, string $identifier ): void {
        $key = $this->get_cache_key( $identifier, $type );
        
        wp_cache_delete( $key, self::CACHE_GROUP );
        delete_transient( $key );
    }

    /**
     * Get remaining requests for identifier.
     *
     * @since 1.1.0
     *
     * @param string      $type       The limit type.
     * @param string|null $identifier Optional custom identifier.
     *
     * @return int Remaining requests.
     */
    public function get_remaining( string $type = 'default', ?string $identifier = null ): int {
        $identifier = $identifier ?? $this->get_identifier();
        $key        = $this->get_cache_key( $identifier, $type );
        $limit      = $this->limits[ $type ] ?? $this->limits['default'];
        $data       = $this->get_rate_data( $key );

        // Check if window has expired.
        if ( time() > $data['reset'] ) {
            return $limit['requests'];
        }

        return max( 0, $limit['requests'] - $data['count'] );
    }

    /**
     * Whitelist an IP or user from rate limiting.
     *
     * @since 1.1.0
     *
     * @param string $identifier The identifier to whitelist.
     *
     * @return void
     */
    public function whitelist( string $identifier ): void {
        $whitelist   = get_option( 'tcp_rate_limit_whitelist', array() );
        $whitelist[] = $identifier;
        update_option( 'tcp_rate_limit_whitelist', array_unique( $whitelist ) );
    }

    /**
     * Check if identifier is whitelisted.
     *
     * @since 1.1.0
     *
     * @param string|null $identifier The identifier to check.
     *
     * @return bool True if whitelisted.
     */
    public function is_whitelisted( ?string $identifier = null ): bool {
        $identifier = $identifier ?? $this->get_identifier();
        $whitelist  = get_option( 'tcp_rate_limit_whitelist', array() );

        return in_array( $identifier, $whitelist, true );
    }
}

/**
 * Get rate limiter instance.
 *
 * @since 1.1.0
 *
 * @return RateLimiter
 */
function tcp_rate_limiter(): RateLimiter {
    return RateLimiter::get_instance();
}

// Auto-initialize.
add_action( 'plugins_loaded', 'ThemeCoursePro\\Security\\tcp_rate_limiter', 5 );
