<?php
/**
 * WooCommerce Integration
 *
 * Handles integration with WooCommerce for course sales and subscriptions.
 *
 * @package    ThemeCoursePro
 * @subpackage ThemeCoursePro/Integrations
 * @since      1.1.0
 */

namespace ThemeCoursePro\Integrations;

use WC_Product;
use WC_Order;
use WC_Subscription;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * WooCommerce Integration class.
 *
 * @since 1.1.0
 */
class WooCommerceIntegration {

    /**
     * Singleton instance.
     *
     * @var WooCommerceIntegration|null
     */
    private static ?WooCommerceIntegration $instance = null;

    /**
     * Product meta key for linked course.
     *
     * @var string
     */
    public const COURSE_META_KEY = '_tcp_linked_course_id';

    /**
     * Product meta key for linked membership.
     *
     * @var string
     */
    public const MEMBERSHIP_META_KEY = '_tcp_membership_level';

    /**
     * Get singleton instance.
     *
     * @since 1.1.0
     *
     * @return WooCommerceIntegration
     */
    public static function get_instance(): WooCommerceIntegration {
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
        // Check if WooCommerce is active.
        if ( ! $this->is_woocommerce_active() ) {
            return;
        }

        $this->init_hooks();
    }

    /**
     * Check if WooCommerce is active.
     *
     * @since 1.1.0
     *
     * @return bool
     */
    public function is_woocommerce_active(): bool {
        return class_exists( 'WooCommerce' );
    }

    /**
     * Check if WooCommerce Subscriptions is active.
     *
     * @since 1.1.0
     *
     * @return bool
     */
    public function is_subscriptions_active(): bool {
        return class_exists( 'WC_Subscriptions' );
    }

    /**
     * Initialize hooks.
     *
     * @since 1.1.0
     *
     * @return void
     */
    private function init_hooks(): void {
        // Product meta box.
        add_action( 'woocommerce_product_options_general_product_data', array( $this, 'add_course_link_field' ) );
        add_action( 'woocommerce_process_product_meta', array( $this, 'save_course_link_field' ) );

        // Order processing.
        add_action( 'woocommerce_order_status_completed', array( $this, 'process_completed_order' ) );
        add_action( 'woocommerce_order_status_processing', array( $this, 'process_completed_order' ) );

        // Subscription hooks (if WC Subscriptions is active).
        if ( $this->is_subscriptions_active() ) {
            add_action( 'woocommerce_subscription_status_active', array( $this, 'on_subscription_activated' ) );
            add_action( 'woocommerce_subscription_status_expired', array( $this, 'on_subscription_expired' ) );
            add_action( 'woocommerce_subscription_status_cancelled', array( $this, 'on_subscription_cancelled' ) );
            add_action( 'woocommerce_subscription_status_on-hold', array( $this, 'on_subscription_on_hold' ) );
        }

        // Refund handling.
        add_action( 'woocommerce_order_refunded', array( $this, 'process_refund' ), 10, 2 );
        add_action( 'woocommerce_order_status_refunded', array( $this, 'on_order_refunded' ) );

        // Course access restrictions.
        add_filter( 'tcp_user_can_access_course', array( $this, 'check_purchase_access' ), 10, 3 );

        // Add course purchase button.
        add_filter( 'tcp_course_action_button', array( $this, 'get_purchase_button' ), 10, 2 );

        // My Account integration.
        add_filter( 'woocommerce_account_menu_items', array( $this, 'add_courses_menu_item' ) );
        add_action( 'woocommerce_account_courses_endpoint', array( $this, 'courses_endpoint_content' ) );
        add_action( 'init', array( $this, 'add_endpoints' ) );
    }

    /**
     * Add WooCommerce endpoints.
     *
     * @since 1.1.0
     *
     * @return void
     */
    public function add_endpoints(): void {
        add_rewrite_endpoint( 'courses', EP_ROOT | EP_PAGES );
    }

    /**
     * Add course link field to product editor.
     *
     * @since 1.1.0
     *
     * @return void
     */
    public function add_course_link_field(): void {
        global $post;

        // Get all courses.
        $courses = get_posts( array(
            'post_type'      => 'tcp_course',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'title',
            'order'          => 'ASC',
        ) );

        $options = array( '' => __( '-- Kein Kurs verknüpft --', 'theme-course-pro' ) );
        foreach ( $courses as $course ) {
            $options[ $course->ID ] = $course->post_title;
        }

        echo '<div class="options_group tcp-course-link">';

        woocommerce_wp_select( array(
            'id'          => self::COURSE_META_KEY,
            'label'       => __( 'Verknüpfter Kurs', 'theme-course-pro' ),
            'description' => __( 'Wähle einen Kurs, der beim Kauf freigeschaltet wird.', 'theme-course-pro' ),
            'desc_tip'    => true,
            'options'     => $options,
        ) );

        // Membership level field.
        woocommerce_wp_select( array(
            'id'          => self::MEMBERSHIP_META_KEY,
            'label'       => __( 'Membership Level', 'theme-course-pro' ),
            'description' => __( 'Wähle ein Membership-Level für dieses Produkt.', 'theme-course-pro' ),
            'desc_tip'    => true,
            'options'     => array(
                ''          => __( '-- Kein Membership --', 'theme-course-pro' ),
                'basic'     => __( 'Basic', 'theme-course-pro' ),
                'pro'       => __( 'Pro', 'theme-course-pro' ),
                'unlimited' => __( 'Unlimited', 'theme-course-pro' ),
            ),
        ) );

        // Multiple courses selection.
        woocommerce_wp_textarea_input( array(
            'id'          => '_tcp_linked_courses',
            'label'       => __( 'Mehrere Kurse (IDs)', 'theme-course-pro' ),
            'description' => __( 'Kommagetrennte Liste von Kurs-IDs, die freigeschaltet werden.', 'theme-course-pro' ),
            'desc_tip'    => true,
            'placeholder' => 'z.B. 123, 456, 789',
        ) );

        echo '</div>';
    }

    /**
     * Save course link field.
     *
     * @since 1.1.0
     *
     * @param int $post_id Product ID.
     *
     * @return void
     */
    public function save_course_link_field( int $post_id ): void {
        // Single course.
        if ( isset( $_POST[ self::COURSE_META_KEY ] ) ) {
            update_post_meta(
                $post_id,
                self::COURSE_META_KEY,
                absint( $_POST[ self::COURSE_META_KEY ] )
            );
        }

        // Membership level.
        if ( isset( $_POST[ self::MEMBERSHIP_META_KEY ] ) ) {
            update_post_meta(
                $post_id,
                self::MEMBERSHIP_META_KEY,
                sanitize_text_field( $_POST[ self::MEMBERSHIP_META_KEY ] )
            );
        }

        // Multiple courses.
        if ( isset( $_POST['_tcp_linked_courses'] ) ) {
            $courses = sanitize_text_field( $_POST['_tcp_linked_courses'] );
            update_post_meta( $post_id, '_tcp_linked_courses', $courses );
        }
    }

    /**
     * Process completed order and grant course access.
     *
     * @since 1.1.0
     *
     * @param int $order_id Order ID.
     *
     * @return void
     */
    public function process_completed_order( int $order_id ): void {
        $order   = wc_get_order( $order_id );
        $user_id = $order->get_user_id();

        if ( ! $user_id ) {
            return; // Guest checkout.
        }

        foreach ( $order->get_items() as $item ) {
            $product_id = $item->get_product_id();
            
            // Grant single course access.
            $course_id = get_post_meta( $product_id, self::COURSE_META_KEY, true );
            if ( $course_id ) {
                $this->grant_course_access( $user_id, (int) $course_id, $order_id );
            }

            // Grant multiple courses access.
            $courses_string = get_post_meta( $product_id, '_tcp_linked_courses', true );
            if ( $courses_string ) {
                $course_ids = array_map( 'absint', explode( ',', $courses_string ) );
                foreach ( $course_ids as $cid ) {
                    if ( $cid ) {
                        $this->grant_course_access( $user_id, $cid, $order_id );
                    }
                }
            }

            // Grant membership.
            $membership = get_post_meta( $product_id, self::MEMBERSHIP_META_KEY, true );
            if ( $membership ) {
                $this->grant_membership( $user_id, $membership, $order_id );
            }
        }

        /**
         * Fires after order is processed.
         *
         * @since 1.1.0
         *
         * @param int      $order_id Order ID.
         * @param int      $user_id  User ID.
         * @param WC_Order $order    Order object.
         */
        do_action( 'tcp_woocommerce_order_processed', $order_id, $user_id, $order );
    }

    /**
     * Grant course access to user.
     *
     * @since 1.1.0
     *
     * @param int $user_id   User ID.
     * @param int $course_id Course ID.
     * @param int $order_id  Order ID.
     *
     * @return bool True on success.
     */
    public function grant_course_access( int $user_id, int $course_id, int $order_id = 0 ): bool {
        global $wpdb;

        // Check if already enrolled.
        $table = $wpdb->prefix . 'tcp_enrollments';
        
        $existing = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM {$table} WHERE user_id = %d AND course_id = %d",
                $user_id,
                $course_id
            )
        );

        if ( $existing ) {
            // Update existing enrollment.
            $wpdb->update(
                $table,
                array(
                    'status'       => 'active',
                    'order_id'     => $order_id,
                    'access_until' => null, // Lifetime access.
                    'updated_at'   => current_time( 'mysql' ),
                ),
                array( 'id' => $existing ),
                array( '%s', '%d', '%s', '%s' ),
                array( '%d' )
            );
        } else {
            // Create new enrollment.
            $wpdb->insert(
                $table,
                array(
                    'user_id'     => $user_id,
                    'course_id'   => $course_id,
                    'order_id'    => $order_id,
                    'status'      => 'active',
                    'enrolled_at' => current_time( 'mysql' ),
                ),
                array( '%d', '%d', '%d', '%s', '%s' )
            );
        }

        /**
         * Fires when course access is granted.
         *
         * @since 1.1.0
         *
         * @param int $user_id   User ID.
         * @param int $course_id Course ID.
         * @param int $order_id  Order ID.
         */
        do_action( 'tcp_user_enrolled', $user_id, $course_id, $order_id );

        return true;
    }

    /**
     * Revoke course access from user.
     *
     * @since 1.1.0
     *
     * @param int    $user_id   User ID.
     * @param int    $course_id Course ID.
     * @param string $reason    Reason for revocation.
     *
     * @return bool True on success.
     */
    public function revoke_course_access( int $user_id, int $course_id, string $reason = 'manual' ): bool {
        global $wpdb;

        $table = $wpdb->prefix . 'tcp_enrollments';

        $result = $wpdb->update(
            $table,
            array(
                'status'     => 'revoked',
                'updated_at' => current_time( 'mysql' ),
            ),
            array(
                'user_id'   => $user_id,
                'course_id' => $course_id,
            ),
            array( '%s', '%s' ),
            array( '%d', '%d' )
        );

        /**
         * Fires when course access is revoked.
         *
         * @since 1.1.0
         *
         * @param int    $user_id   User ID.
         * @param int    $course_id Course ID.
         * @param string $reason    Reason for revocation.
         */
        do_action( 'tcp_course_access_revoked', $user_id, $course_id, $reason );

        return (bool) $result;
    }

    /**
     * Grant membership to user.
     *
     * @since 1.1.0
     *
     * @param int    $user_id    User ID.
     * @param string $level      Membership level.
     * @param int    $order_id   Order ID.
     *
     * @return bool True on success.
     */
    public function grant_membership( int $user_id, string $level, int $order_id = 0 ): bool {
        // Store membership data.
        update_user_meta( $user_id, '_tcp_membership_level', $level );
        update_user_meta( $user_id, '_tcp_membership_order_id', $order_id );
        update_user_meta( $user_id, '_tcp_membership_started', current_time( 'mysql' ) );

        // Grant access to membership courses.
        $membership_courses = $this->get_membership_courses( $level );
        foreach ( $membership_courses as $course_id ) {
            $this->grant_course_access( $user_id, $course_id, $order_id );
        }

        /**
         * Fires when membership is granted.
         *
         * @since 1.1.0
         *
         * @param int    $user_id  User ID.
         * @param string $level    Membership level.
         * @param int    $order_id Order ID.
         */
        do_action( 'tcp_membership_granted', $user_id, $level, $order_id );

        return true;
    }

    /**
     * Revoke membership from user.
     *
     * @since 1.1.0
     *
     * @param int    $user_id User ID.
     * @param string $reason  Reason for revocation.
     *
     * @return bool True on success.
     */
    public function revoke_membership( int $user_id, string $reason = 'expired' ): bool {
        $level = get_user_meta( $user_id, '_tcp_membership_level', true );

        // Revoke access to membership courses.
        $membership_courses = $this->get_membership_courses( $level );
        foreach ( $membership_courses as $course_id ) {
            // Only revoke if not purchased individually.
            if ( ! $this->has_individual_purchase( $user_id, $course_id ) ) {
                $this->revoke_course_access( $user_id, $course_id, $reason );
            }
        }

        // Remove membership meta.
        delete_user_meta( $user_id, '_tcp_membership_level' );
        update_user_meta( $user_id, '_tcp_membership_ended', current_time( 'mysql' ) );

        /**
         * Fires when membership is revoked.
         *
         * @since 1.1.0
         *
         * @param int    $user_id User ID.
         * @param string $level   Membership level.
         * @param string $reason  Reason.
         */
        do_action( 'tcp_membership_revoked', $user_id, $level, $reason );

        return true;
    }

    /**
     * Get courses included in membership level.
     *
     * @since 1.1.0
     *
     * @param string $level Membership level.
     *
     * @return array Course IDs.
     */
    public function get_membership_courses( string $level ): array {
        $courses = array();

        // Get courses by membership level meta.
        $args = array(
            'post_type'      => 'tcp_course',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'meta_query'     => array(
                array(
                    'key'     => '_tcp_membership_access',
                    'value'   => $level,
                    'compare' => 'LIKE',
                ),
            ),
        );

        $query = new \WP_Query( $args );
        
        foreach ( $query->posts as $course ) {
            $courses[] = $course->ID;
        }

        // Level hierarchy: unlimited > pro > basic.
        if ( 'unlimited' === $level ) {
            $courses = array_merge( $courses, $this->get_all_courses() );
        } elseif ( 'pro' === $level ) {
            $courses = array_merge( $courses, $this->get_membership_courses( 'basic' ) );
        }

        return array_unique( $courses );
    }

    /**
     * Get all course IDs.
     *
     * @since 1.1.0
     *
     * @return array Course IDs.
     */
    private function get_all_courses(): array {
        $courses = get_posts( array(
            'post_type'      => 'tcp_course',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'fields'         => 'ids',
        ) );

        return $courses;
    }

    /**
     * Check if user has individual purchase for course.
     *
     * @since 1.1.0
     *
     * @param int $user_id   User ID.
     * @param int $course_id Course ID.
     *
     * @return bool True if has individual purchase.
     */
    private function has_individual_purchase( int $user_id, int $course_id ): bool {
        global $wpdb;

        $table = $wpdb->prefix . 'tcp_enrollments';

        $result = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM {$table} 
                 WHERE user_id = %d 
                 AND course_id = %d 
                 AND order_id IS NOT NULL 
                 AND status = 'active'",
                $user_id,
                $course_id
            )
        );

        return (bool) $result;
    }

    /**
     * Handle subscription activation.
     *
     * @since 1.1.0
     *
     * @param WC_Subscription $subscription Subscription object.
     *
     * @return void
     */
    public function on_subscription_activated( $subscription ): void {
        $user_id = $subscription->get_user_id();

        foreach ( $subscription->get_items() as $item ) {
            $product_id = $item->get_product_id();

            // Grant course access.
            $course_id = get_post_meta( $product_id, self::COURSE_META_KEY, true );
            if ( $course_id ) {
                $this->grant_course_access( $user_id, (int) $course_id );
            }

            // Grant membership.
            $membership = get_post_meta( $product_id, self::MEMBERSHIP_META_KEY, true );
            if ( $membership ) {
                $this->grant_membership( $user_id, $membership );
            }
        }
    }

    /**
     * Handle subscription expiration.
     *
     * @since 1.1.0
     *
     * @param WC_Subscription $subscription Subscription object.
     *
     * @return void
     */
    public function on_subscription_expired( $subscription ): void {
        $this->handle_subscription_end( $subscription, 'expired' );
    }

    /**
     * Handle subscription cancellation.
     *
     * @since 1.1.0
     *
     * @param WC_Subscription $subscription Subscription object.
     *
     * @return void
     */
    public function on_subscription_cancelled( $subscription ): void {
        $this->handle_subscription_end( $subscription, 'cancelled' );
    }

    /**
     * Handle subscription on hold.
     *
     * @since 1.1.0
     *
     * @param WC_Subscription $subscription Subscription object.
     *
     * @return void
     */
    public function on_subscription_on_hold( $subscription ): void {
        $this->handle_subscription_end( $subscription, 'on-hold' );
    }

    /**
     * Handle subscription end.
     *
     * @since 1.1.0
     *
     * @param WC_Subscription $subscription Subscription object.
     * @param string          $reason       Reason.
     *
     * @return void
     */
    private function handle_subscription_end( $subscription, string $reason ): void {
        $user_id = $subscription->get_user_id();

        foreach ( $subscription->get_items() as $item ) {
            $product_id = $item->get_product_id();

            // Check if subscription product, not one-time.
            $course_id = get_post_meta( $product_id, self::COURSE_META_KEY, true );
            if ( $course_id ) {
                $this->revoke_course_access( $user_id, (int) $course_id, $reason );
            }

            // Revoke membership.
            $membership = get_post_meta( $product_id, self::MEMBERSHIP_META_KEY, true );
            if ( $membership ) {
                $this->revoke_membership( $user_id, $reason );
            }
        }
    }

    /**
     * Process refund and revoke access.
     *
     * @since 1.1.0
     *
     * @param int $order_id  Order ID.
     * @param int $refund_id Refund ID.
     *
     * @return void
     */
    public function process_refund( int $order_id, int $refund_id ): void {
        // Only handle full refunds by default.
        $order  = wc_get_order( $order_id );
        $refund = wc_get_order( $refund_id );

        if ( ! $order || ! $refund ) {
            return;
        }

        /**
         * Filter whether to revoke access on refund.
         *
         * @since 1.1.0
         *
         * @param bool     $revoke   Whether to revoke access.
         * @param WC_Order $order    Order object.
         * @param object   $refund   Refund object.
         */
        $revoke = apply_filters( 'tcp_revoke_access_on_refund', true, $order, $refund );

        if ( ! $revoke ) {
            return;
        }

        $user_id = $order->get_user_id();
        if ( ! $user_id ) {
            return;
        }

        foreach ( $order->get_items() as $item ) {
            $product_id = $item->get_product_id();
            
            $course_id = get_post_meta( $product_id, self::COURSE_META_KEY, true );
            if ( $course_id ) {
                $this->revoke_course_access( $user_id, (int) $course_id, 'refund' );
            }
        }
    }

    /**
     * Handle fully refunded order.
     *
     * @since 1.1.0
     *
     * @param int $order_id Order ID.
     *
     * @return void
     */
    public function on_order_refunded( int $order_id ): void {
        $order   = wc_get_order( $order_id );
        $user_id = $order->get_user_id();

        if ( ! $user_id ) {
            return;
        }

        foreach ( $order->get_items() as $item ) {
            $product_id = $item->get_product_id();
            
            $course_id = get_post_meta( $product_id, self::COURSE_META_KEY, true );
            if ( $course_id ) {
                $this->revoke_course_access( $user_id, (int) $course_id, 'refund' );
            }
        }
    }

    /**
     * Check if user has purchase access to course.
     *
     * @since 1.1.0
     *
     * @param bool $has_access Current access status.
     * @param int  $user_id    User ID.
     * @param int  $course_id  Course ID.
     *
     * @return bool Modified access status.
     */
    public function check_purchase_access( bool $has_access, int $user_id, int $course_id ): bool {
        if ( $has_access ) {
            return true;
        }

        global $wpdb;
        $table = $wpdb->prefix . 'tcp_enrollments';

        $enrollment = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$table} WHERE user_id = %d AND course_id = %d AND status = 'active'",
                $user_id,
                $course_id
            )
        );

        if ( $enrollment ) {
            // Check expiration.
            if ( $enrollment->access_until && strtotime( $enrollment->access_until ) < time() ) {
                return false;
            }
            return true;
        }

        // Check membership access.
        $membership_level = get_user_meta( $user_id, '_tcp_membership_level', true );
        if ( $membership_level ) {
            $membership_courses = $this->get_membership_courses( $membership_level );
            if ( in_array( $course_id, $membership_courses, true ) ) {
                return true;
            }
        }

        return $has_access;
    }

    /**
     * Get purchase button for course.
     *
     * @since 1.1.0
     *
     * @param string $button    Current button HTML.
     * @param int    $course_id Course ID.
     *
     * @return string Modified button HTML.
     */
    public function get_purchase_button( string $button, int $course_id ): string {
        // Find product linked to this course.
        $products = get_posts( array(
            'post_type'      => 'product',
            'posts_per_page' => 1,
            'post_status'    => 'publish',
            'meta_query'     => array(
                array(
                    'key'   => self::COURSE_META_KEY,
                    'value' => $course_id,
                ),
            ),
        ) );

        if ( empty( $products ) ) {
            return $button;
        }

        $product = wc_get_product( $products[0]->ID );
        if ( ! $product ) {
            return $button;
        }

        $price_html = $product->get_price_html();
        $add_url    = $product->add_to_cart_url();

        return sprintf(
            '<a href="%s" class="tcp-purchase-btn button" data-product-id="%d">
                <span class="tcp-price">%s</span>
                <span class="tcp-btn-text">%s</span>
            </a>',
            esc_url( $add_url ),
            esc_attr( $product->get_id() ),
            $price_html,
            esc_html__( 'Jetzt kaufen', 'theme-course-pro' )
        );
    }

    /**
     * Add courses menu item to My Account.
     *
     * @since 1.1.0
     *
     * @param array $items Menu items.
     *
     * @return array Modified items.
     */
    public function add_courses_menu_item( array $items ): array {
        $new_items = array();

        foreach ( $items as $key => $value ) {
            $new_items[ $key ] = $value;
            
            // Add courses after dashboard.
            if ( 'dashboard' === $key ) {
                $new_items['courses'] = __( 'Meine Kurse', 'theme-course-pro' );
            }
        }

        return $new_items;
    }

    /**
     * Display courses endpoint content.
     *
     * @since 1.1.0
     *
     * @return void
     */
    public function courses_endpoint_content(): void {
        $user_id = get_current_user_id();

        global $wpdb;
        $table = $wpdb->prefix . 'tcp_enrollments';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $enrollments = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT e.*, c.post_title as course_title 
                 FROM {$table} e 
                 LEFT JOIN {$wpdb->posts} c ON e.course_id = c.ID 
                 WHERE e.user_id = %d AND e.status = 'active' 
                 ORDER BY e.enrolled_at DESC",
                $user_id
            )
        );

        if ( empty( $enrollments ) ) {
            echo '<p>' . esc_html__( 'Du hast noch keine Kurse gekauft.', 'theme-course-pro' ) . '</p>';
            echo '<p><a href="' . esc_url( home_url( '/courses/' ) ) . '" class="button">' . 
                 esc_html__( 'Kurse entdecken', 'theme-course-pro' ) . '</a></p>';
            return;
        }

        echo '<table class="woocommerce-orders-table woocommerce-MyAccount-orders shop_table shop_table_responsive my_account_orders account-orders-table">';
        echo '<thead><tr>';
        echo '<th>' . esc_html__( 'Kurs', 'theme-course-pro' ) . '</th>';
        echo '<th>' . esc_html__( 'Eingeschrieben', 'theme-course-pro' ) . '</th>';
        echo '<th>' . esc_html__( 'Fortschritt', 'theme-course-pro' ) . '</th>';
        echo '<th>' . esc_html__( 'Aktion', 'theme-course-pro' ) . '</th>';
        echo '</tr></thead>';
        echo '<tbody>';

        foreach ( $enrollments as $enrollment ) {
            $progress = $this->get_course_progress( $user_id, $enrollment->course_id );
            
            echo '<tr>';
            echo '<td><a href="' . esc_url( get_permalink( $enrollment->course_id ) ) . '">' . 
                 esc_html( $enrollment->course_title ) . '</a></td>';
            echo '<td>' . esc_html( date_i18n( get_option( 'date_format' ), strtotime( $enrollment->enrolled_at ) ) ) . '</td>';
            echo '<td>';
            echo '<div class="tcp-progress-bar" style="background:#e0e0e0;border-radius:4px;overflow:hidden;">';
            echo '<div style="width:' . esc_attr( $progress ) . '%;background:#4caf50;height:8px;"></div>';
            echo '</div>';
            echo '<span>' . esc_html( $progress ) . '%</span>';
            echo '</td>';
            echo '<td><a href="' . esc_url( get_permalink( $enrollment->course_id ) ) . '" class="button">' . 
                 esc_html__( 'Fortsetzen', 'theme-course-pro' ) . '</a></td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
    }

    /**
     * Get course progress for user.
     *
     * @since 1.1.0
     *
     * @param int $user_id   User ID.
     * @param int $course_id Course ID.
     *
     * @return int Progress percentage.
     */
    private function get_course_progress( int $user_id, int $course_id ): int {
        global $wpdb;

        $table = $wpdb->prefix . 'tcp_course_progress';

        $progress = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT progress FROM {$table} WHERE user_id = %d AND course_id = %d",
                $user_id,
                $course_id
            )
        );

        return (int) ( $progress ?? 0 );
    }

    /**
     * Get user's membership level.
     *
     * @since 1.1.0
     *
     * @param int $user_id User ID.
     *
     * @return string|null Membership level or null.
     */
    public function get_user_membership( int $user_id ): ?string {
        return get_user_meta( $user_id, '_tcp_membership_level', true ) ?: null;
    }
}

/**
 * Get WooCommerce integration instance.
 *
 * @since 1.1.0
 *
 * @return WooCommerceIntegration
 */
function tcp_woocommerce(): WooCommerceIntegration {
    return WooCommerceIntegration::get_instance();
}

// Auto-initialize.
add_action( 'plugins_loaded', 'ThemeCoursePro\\Integrations\\tcp_woocommerce', 15 );
