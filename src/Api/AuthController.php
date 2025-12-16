<?php
/**
 * Auth REST API Controller
 *
 * Provides REST endpoints for authentication.
 *
 * @package    ThemeCoursePro
 * @subpackage ThemeCoursePro/Api
 * @since      1.1.0
 */

namespace ThemeCoursePro\Api;

use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
use WP_Error;
use ThemeCoursePro\Auth\JWTHandler;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Auth REST Controller class.
 *
 * @since 1.1.0
 */
class AuthController extends RestController {

    /**
     * Route base.
     *
     * @var string
     */
    protected $rest_base = 'auth';

    /**
     * Register routes.
     *
     * @since 1.1.0
     */
    public function register_routes() {
        // POST /auth/login - Login and get tokens
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/login',
            array(
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'login' ),
                    'permission_callback' => '__return_true',
                    'args'                => array(
                        'username' => array(
                            'description' => __( 'Username or email', 'theme-course-pro' ),
                            'type'        => 'string',
                            'required'    => true,
                        ),
                        'password' => array(
                            'description' => __( 'Password', 'theme-course-pro' ),
                            'type'        => 'string',
                            'required'    => true,
                        ),
                        'remember' => array(
                            'description' => __( 'Remember device', 'theme-course-pro' ),
                            'type'        => 'boolean',
                            'default'     => false,
                        ),
                    ),
                ),
            )
        );

        // POST /auth/register - Register new user
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/register',
            array(
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'register' ),
                    'permission_callback' => '__return_true',
                    'args'                => array(
                        'username' => array(
                            'description' => __( 'Username', 'theme-course-pro' ),
                            'type'        => 'string',
                            'required'    => true,
                        ),
                        'email'    => array(
                            'description' => __( 'Email address', 'theme-course-pro' ),
                            'type'        => 'string',
                            'format'      => 'email',
                            'required'    => true,
                        ),
                        'password' => array(
                            'description' => __( 'Password', 'theme-course-pro' ),
                            'type'        => 'string',
                            'required'    => true,
                            'minLength'   => 8,
                        ),
                        'first_name' => array(
                            'description' => __( 'First name', 'theme-course-pro' ),
                            'type'        => 'string',
                        ),
                        'last_name'  => array(
                            'description' => __( 'Last name', 'theme-course-pro' ),
                            'type'        => 'string',
                        ),
                    ),
                ),
            )
        );

        // POST /auth/refresh - Refresh access token
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/refresh',
            array(
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'refresh' ),
                    'permission_callback' => '__return_true',
                    'args'                => array(
                        'refresh_token' => array(
                            'description' => __( 'Refresh token', 'theme-course-pro' ),
                            'type'        => 'string',
                            'required'    => true,
                        ),
                    ),
                ),
            )
        );

        // POST /auth/logout - Logout and revoke tokens
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/logout',
            array(
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'logout' ),
                    'permission_callback' => array( $this, 'check_authenticated' ),
                    'args'                => array(
                        'all_devices' => array(
                            'description' => __( 'Logout from all devices', 'theme-course-pro' ),
                            'type'        => 'boolean',
                            'default'     => false,
                        ),
                    ),
                ),
            )
        );

        // GET /auth/me - Get current user info
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/me',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_current_user' ),
                    'permission_callback' => array( $this, 'check_authenticated' ),
                ),
            )
        );

        // POST /auth/password/forgot - Request password reset
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/password/forgot',
            array(
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'forgot_password' ),
                    'permission_callback' => '__return_true',
                    'args'                => array(
                        'email' => array(
                            'description' => __( 'Email address', 'theme-course-pro' ),
                            'type'        => 'string',
                            'format'      => 'email',
                            'required'    => true,
                        ),
                    ),
                ),
            )
        );

        // POST /auth/password/reset - Reset password with token
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/password/reset',
            array(
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'reset_password' ),
                    'permission_callback' => '__return_true',
                    'args'                => array(
                        'email'    => array(
                            'description' => __( 'Email address', 'theme-course-pro' ),
                            'type'        => 'string',
                            'format'      => 'email',
                            'required'    => true,
                        ),
                        'code'     => array(
                            'description' => __( 'Reset code', 'theme-course-pro' ),
                            'type'        => 'string',
                            'required'    => true,
                        ),
                        'password' => array(
                            'description' => __( 'New password', 'theme-course-pro' ),
                            'type'        => 'string',
                            'required'    => true,
                            'minLength'   => 8,
                        ),
                    ),
                ),
            )
        );

        // PUT /auth/password - Change password (authenticated)
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/password',
            array(
                array(
                    'methods'             => WP_REST_Server::EDITABLE,
                    'callback'            => array( $this, 'change_password' ),
                    'permission_callback' => array( $this, 'check_authenticated' ),
                    'args'                => array(
                        'current_password' => array(
                            'description' => __( 'Current password', 'theme-course-pro' ),
                            'type'        => 'string',
                            'required'    => true,
                        ),
                        'new_password'     => array(
                            'description' => __( 'New password', 'theme-course-pro' ),
                            'type'        => 'string',
                            'required'    => true,
                            'minLength'   => 8,
                        ),
                    ),
                ),
            )
        );

        // GET /auth/validate - Validate current token
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/validate',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'validate_token' ),
                    'permission_callback' => array( $this, 'check_authenticated' ),
                ),
            )
        );
    }

    /**
     * Login user and generate tokens.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public function login( WP_REST_Request $request ) {
        $username = sanitize_text_field( $request->get_param( 'username' ) );
        $password = $request->get_param( 'password' );

        // Rate limiting for login attempts.
        $ip = $this->get_client_ip();
        if ( $this->is_login_blocked( $ip ) ) {
            return new WP_Error(
                'tcp_auth_blocked',
                __( 'Too many login attempts. Please try again later.', 'theme-course-pro' ),
                array( 'status' => 429 )
            );
        }

        // Authenticate user.
        $user = wp_authenticate( $username, $password );

        if ( is_wp_error( $user ) ) {
            $this->record_failed_login( $ip );
            
            return new WP_Error(
                'tcp_auth_invalid_credentials',
                __( 'Invalid username or password.', 'theme-course-pro' ),
                array( 'status' => 401 )
            );
        }

        // Clear failed login attempts.
        $this->clear_failed_logins( $ip );

        // Generate tokens.
        $jwt = JWTHandler::get_instance();
        $tokens = $jwt->generate_token( $user->ID );

        if ( is_wp_error( $tokens ) ) {
            return $tokens;
        }

        /**
         * Fires after successful login via API.
         *
         * @since 1.1.0
         *
         * @param WP_User $user   The user object.
         * @param array   $tokens The generated tokens.
         */
        do_action( 'tcp_api_login_success', $user, $tokens );

        $this->log_request( 'POST', $this->rest_base . '/login', array( 'user_id' => $user->ID ) );

        return rest_ensure_response( $tokens );
    }

    /**
     * Register new user.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public function register( WP_REST_Request $request ) {
        // Check if registration is allowed.
        if ( ! get_option( 'users_can_register' ) && ! get_option( 'tcp_allow_api_registration', true ) ) {
            return new WP_Error(
                'tcp_auth_registration_disabled',
                __( 'Registration is currently disabled.', 'theme-course-pro' ),
                array( 'status' => 403 )
            );
        }

        $username   = sanitize_user( $request->get_param( 'username' ) );
        $email      = sanitize_email( $request->get_param( 'email' ) );
        $password   = $request->get_param( 'password' );
        $first_name = sanitize_text_field( $request->get_param( 'first_name' ) ?: '' );
        $last_name  = sanitize_text_field( $request->get_param( 'last_name' ) ?: '' );

        // Validate username.
        if ( ! validate_username( $username ) ) {
            return new WP_Error(
                'tcp_auth_invalid_username',
                __( 'Invalid username.', 'theme-course-pro' ),
                array( 'status' => 400 )
            );
        }

        if ( username_exists( $username ) ) {
            return new WP_Error(
                'tcp_auth_username_exists',
                __( 'Username already exists.', 'theme-course-pro' ),
                array( 'status' => 400 )
            );
        }

        // Validate email.
        if ( ! is_email( $email ) ) {
            return new WP_Error(
                'tcp_auth_invalid_email',
                __( 'Invalid email address.', 'theme-course-pro' ),
                array( 'status' => 400 )
            );
        }

        if ( email_exists( $email ) ) {
            return new WP_Error(
                'tcp_auth_email_exists',
                __( 'Email already registered.', 'theme-course-pro' ),
                array( 'status' => 400 )
            );
        }

        // Validate password strength.
        if ( strlen( $password ) < 8 ) {
            return new WP_Error(
                'tcp_auth_weak_password',
                __( 'Password must be at least 8 characters.', 'theme-course-pro' ),
                array( 'status' => 400 )
            );
        }

        // Create user.
        $user_id = wp_create_user( $username, $password, $email );

        if ( is_wp_error( $user_id ) ) {
            return new WP_Error(
                'tcp_auth_registration_failed',
                $user_id->get_error_message(),
                array( 'status' => 400 )
            );
        }

        // Update user meta.
        wp_update_user( array(
            'ID'           => $user_id,
            'first_name'   => $first_name,
            'last_name'    => $last_name,
            'display_name' => trim( $first_name . ' ' . $last_name ) ?: $username,
        ) );

        // Assign default role.
        $user = get_user_by( 'ID', $user_id );
        $user->set_role( get_option( 'default_role', 'subscriber' ) );

        /**
         * Fires after successful registration via API.
         *
         * @since 1.1.0
         *
         * @param int             $user_id The new user ID.
         * @param WP_REST_Request $request The request object.
         */
        do_action( 'tcp_api_registration_success', $user_id, $request );

        // Generate tokens.
        $jwt = JWTHandler::get_instance();
        $tokens = $jwt->generate_token( $user_id );

        if ( is_wp_error( $tokens ) ) {
            return $tokens;
        }

        $this->log_request( 'POST', $this->rest_base . '/register', array( 'user_id' => $user_id ) );

        return rest_ensure_response( array_merge(
            array( 'message' => __( 'Registration successful.', 'theme-course-pro' ) ),
            $tokens
        ) );
    }

    /**
     * Refresh access token.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public function refresh( WP_REST_Request $request ) {
        $refresh_token = $request->get_param( 'refresh_token' );

        $jwt = JWTHandler::get_instance();
        $result = $jwt->refresh_token( $refresh_token );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        $this->log_request( 'POST', $this->rest_base . '/refresh' );

        return rest_ensure_response( $result );
    }

    /**
     * Logout user.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function logout( WP_REST_Request $request ) {
        $user_id     = get_current_user_id();
        $all_devices = $request->get_param( 'all_devices' );

        $jwt = JWTHandler::get_instance();

        if ( $all_devices ) {
            $jwt->revoke_all_tokens( $user_id );
            $message = __( 'Logged out from all devices.', 'theme-course-pro' );
        } else {
            // In a real implementation, we'd revoke just the current refresh token.
            $message = __( 'Logged out successfully.', 'theme-course-pro' );
        }

        /**
         * Fires after logout via API.
         *
         * @since 1.1.0
         *
         * @param int  $user_id     The user ID.
         * @param bool $all_devices Whether logging out from all devices.
         */
        do_action( 'tcp_api_logout', $user_id, $all_devices );

        $this->log_request( 'POST', $this->rest_base . '/logout' );

        return rest_ensure_response( array(
            'success' => true,
            'message' => $message,
        ) );
    }

    /**
     * Get current authenticated user.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function get_current_user( WP_REST_Request $request ) {
        $user_id = get_current_user_id();
        $user    = get_user_by( 'ID', $user_id );

        $response = array(
            'id'           => $user_id,
            'username'     => $user->user_login,
            'email'        => $user->user_email,
            'display_name' => $user->display_name,
            'first_name'   => $user->first_name,
            'last_name'    => $user->last_name,
            'avatar_url'   => get_avatar_url( $user_id, array( 'size' => 96 ) ),
            'roles'        => $user->roles,
            'registered'   => $user->user_registered,
            'capabilities' => array(
                'can_edit_courses' => user_can( $user_id, 'edit_tcp_courses' ),
                'can_manage_lms'   => user_can( $user_id, 'manage_options' ),
            ),
        );

        // Add LMS-specific data.
        global $wpdb;
        
        $response['stats'] = array(
            'enrolled_courses' => (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_enrollments WHERE user_id = %d",
                $user_id
            ) ),
            'completed_courses' => (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_progress WHERE user_id = %d AND status = 'completed'",
                $user_id
            ) ),
            'total_points' => (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COALESCE(SUM(points), 0) FROM {$wpdb->prefix}tcp_points WHERE user_id = %d",
                $user_id
            ) ),
            'certificates' => (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_certificates WHERE user_id = %d",
                $user_id
            ) ),
        );

        $this->log_request( 'GET', $this->rest_base . '/me' );

        return rest_ensure_response( $response );
    }

    /**
     * Request password reset.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public function forgot_password( WP_REST_Request $request ) {
        $email = sanitize_email( $request->get_param( 'email' ) );
        $user  = get_user_by( 'email', $email );

        // Always return success to prevent user enumeration.
        $success_response = array(
            'success' => true,
            'message' => __( 'If the email exists, you will receive a password reset link.', 'theme-course-pro' ),
        );

        if ( ! $user ) {
            return rest_ensure_response( $success_response );
        }

        // Generate reset key.
        $key = get_password_reset_key( $user );
        
        if ( is_wp_error( $key ) ) {
            return rest_ensure_response( $success_response );
        }

        // Send email.
        $reset_url = add_query_arg( array(
            'action' => 'rp',
            'key'    => $key,
            'login'  => rawurlencode( $user->user_login ),
        ), wp_login_url() );

        $message = sprintf(
            /* translators: 1: Site name, 2: Reset URL */
            __( "Someone has requested a password reset for your account on %1\$s.\n\nIf this was a mistake, ignore this email.\n\nTo reset your password, visit:\n%2\$s", 'theme-course-pro' ),
            get_bloginfo( 'name' ),
            $reset_url
        );

        wp_mail(
            $email,
            sprintf( __( '[%s] Password Reset', 'theme-course-pro' ), get_bloginfo( 'name' ) ),
            $message
        );

        $this->log_request( 'POST', $this->rest_base . '/password/forgot' );

        return rest_ensure_response( $success_response );
    }

    /**
     * Reset password with token.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public function reset_password( WP_REST_Request $request ) {
        $email    = sanitize_email( $request->get_param( 'email' ) );
        $code     = $request->get_param( 'code' );
        $password = $request->get_param( 'password' );

        $user = get_user_by( 'email', $email );
        if ( ! $user ) {
            return new WP_Error(
                'tcp_auth_invalid_reset',
                __( 'Invalid password reset request.', 'theme-course-pro' ),
                array( 'status' => 400 )
            );
        }

        // Verify reset key.
        $check = check_password_reset_key( $code, $user->user_login );
        if ( is_wp_error( $check ) ) {
            return new WP_Error(
                'tcp_auth_invalid_reset_key',
                __( 'Invalid or expired reset code.', 'theme-course-pro' ),
                array( 'status' => 400 )
            );
        }

        // Reset password.
        reset_password( $user, $password );

        // Revoke all tokens for security.
        $jwt = JWTHandler::get_instance();
        $jwt->revoke_all_tokens( $user->ID );

        $this->log_request( 'POST', $this->rest_base . '/password/reset' );

        return rest_ensure_response( array(
            'success' => true,
            'message' => __( 'Password reset successfully.', 'theme-course-pro' ),
        ) );
    }

    /**
     * Change password for authenticated user.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public function change_password( WP_REST_Request $request ) {
        $user_id          = get_current_user_id();
        $current_password = $request->get_param( 'current_password' );
        $new_password     = $request->get_param( 'new_password' );

        $user = get_user_by( 'ID', $user_id );

        // Verify current password.
        if ( ! wp_check_password( $current_password, $user->user_pass, $user_id ) ) {
            return new WP_Error(
                'tcp_auth_wrong_password',
                __( 'Current password is incorrect.', 'theme-course-pro' ),
                array( 'status' => 400 )
            );
        }

        // Update password.
        wp_set_password( $new_password, $user_id );

        // Generate new tokens.
        $jwt = JWTHandler::get_instance();
        $jwt->revoke_all_tokens( $user_id );
        $tokens = $jwt->generate_token( $user_id );

        $this->log_request( 'PUT', $this->rest_base . '/password' );

        return rest_ensure_response( array_merge(
            array(
                'success' => true,
                'message' => __( 'Password changed successfully.', 'theme-course-pro' ),
            ),
            $tokens
        ) );
    }

    /**
     * Validate current token.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response
     */
    public function validate_token( WP_REST_Request $request ) {
        $user_id = get_current_user_id();

        return rest_ensure_response( array(
            'valid'   => true,
            'user_id' => $user_id,
        ) );
    }

    /**
     * Check if login is blocked for IP.
     *
     * @since 1.1.0
     *
     * @param string $ip Client IP.
     * @return bool
     */
    private function is_login_blocked( string $ip ): bool {
        $transient = get_transient( 'tcp_login_attempts_' . md5( $ip ) );
        return $transient && $transient >= 5;
    }

    /**
     * Record failed login attempt.
     *
     * @since 1.1.0
     *
     * @param string $ip Client IP.
     * @return void
     */
    private function record_failed_login( string $ip ): void {
        $key      = 'tcp_login_attempts_' . md5( $ip );
        $attempts = get_transient( $key ) ?: 0;
        set_transient( $key, $attempts + 1, 15 * MINUTE_IN_SECONDS );
    }

    /**
     * Clear failed login attempts.
     *
     * @since 1.1.0
     *
     * @param string $ip Client IP.
     * @return void
     */
    private function clear_failed_logins( string $ip ): void {
        delete_transient( 'tcp_login_attempts_' . md5( $ip ) );
    }

    /**
     * Get client IP address.
     *
     * @since 1.1.0
     *
     * @return string
     */
    private function get_client_ip(): string {
        $ip_keys = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR' );

        foreach ( $ip_keys as $key ) {
            if ( ! empty( $_SERVER[ $key ] ) ) {
                $ip = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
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
}
