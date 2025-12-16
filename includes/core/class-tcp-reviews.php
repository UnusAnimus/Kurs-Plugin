<?php
/**
 * Bewertungssystem für Kurse
 *
 * @package Theme_Course_Pro
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class TCP_Reviews {

    /**
     * Instance
     */
    private static $instance = null;

    /**
     * Get instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        // Register review post type
        add_action('init', array($this, 'register_review_post_type'));
        
        // AJAX handlers
        add_action('wp_ajax_tcp_submit_review', array($this, 'ajax_submit_review'));
        add_action('wp_ajax_tcp_update_review', array($this, 'ajax_update_review'));
        add_action('wp_ajax_tcp_delete_review', array($this, 'ajax_delete_review'));
        add_action('wp_ajax_tcp_vote_review', array($this, 'ajax_vote_review'));
        add_action('wp_ajax_tcp_report_review', array($this, 'ajax_report_review'));
        
        // Admin handlers
        add_action('wp_ajax_tcp_approve_review', array($this, 'ajax_approve_review'));
        add_action('wp_ajax_tcp_reject_review', array($this, 'ajax_reject_review'));
        
        // Meta boxes
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        
        // Display reviews on course page
        add_action('tcp_after_course_content', array($this, 'display_course_reviews'), 20);
        
        // Update course rating on review change
        add_action('tcp_review_submitted', array($this, 'update_course_rating'), 10, 2);
        add_action('tcp_review_approved', array($this, 'update_course_rating'), 10, 2);
        add_action('tcp_review_deleted', array($this, 'update_course_rating'), 10, 2);
        
        // Shortcodes
        add_shortcode('tcp_course_reviews', array($this, 'shortcode_course_reviews'));
        add_shortcode('tcp_course_rating', array($this, 'shortcode_course_rating'));
        add_shortcode('tcp_review_form', array($this, 'shortcode_review_form'));
    }

    /**
     * Register review post type
     */
    public function register_review_post_type() {
        $labels = array(
            'name'               => __('Bewertungen', 'theme-course-pro'),
            'singular_name'      => __('Bewertung', 'theme-course-pro'),
            'menu_name'          => __('Bewertungen', 'theme-course-pro'),
            'all_items'          => __('Alle Bewertungen', 'theme-course-pro'),
            'view_item'          => __('Bewertung ansehen', 'theme-course-pro'),
            'edit_item'          => __('Bewertung bearbeiten', 'theme-course-pro'),
            'search_items'       => __('Bewertungen suchen', 'theme-course-pro'),
            'not_found'          => __('Keine Bewertungen gefunden', 'theme-course-pro'),
        );

        $args = array(
            'labels'              => $labels,
            'public'              => false,
            'show_ui'             => true,
            'show_in_menu'        => false,
            'capability_type'     => 'post',
            'supports'            => array('title', 'editor'),
            'has_archive'         => false,
            'exclude_from_search' => true,
        );

        register_post_type('tcp_review', $args);
    }

    /**
     * Add meta boxes
     */
    public function add_meta_boxes() {
        add_meta_box(
            'tcp_review_details',
            __('Bewertungsdetails', 'theme-course-pro'),
            array($this, 'render_review_meta_box'),
            'tcp_review',
            'side',
            'high'
        );
        
        add_meta_box(
            'tcp_course_reviews_box',
            __('Kursbewertungen', 'theme-course-pro'),
            array($this, 'render_course_reviews_meta_box'),
            'tcp_course',
            'normal',
            'default'
        );
    }

    /**
     * Render review meta box
     */
    public function render_review_meta_box($post) {
        $rating = get_post_meta($post->ID, '_tcp_rating', true);
        $course_id = get_post_meta($post->ID, '_tcp_course_id', true);
        $user_id = get_post_meta($post->ID, '_tcp_user_id', true);
        $helpful_votes = get_post_meta($post->ID, '_tcp_helpful_votes', true) ?: 0;
        $reports = get_post_meta($post->ID, '_tcp_reports', true) ?: 0;
        
        $course = get_post($course_id);
        $user = get_userdata($user_id);
        ?>
        <p>
            <strong><?php _e('Bewertung:', 'theme-course-pro'); ?></strong><br>
            <?php echo $this->render_stars($rating); ?> (<?php echo esc_html($rating); ?>/5)
        </p>
        <p>
            <strong><?php _e('Kurs:', 'theme-course-pro'); ?></strong><br>
            <?php if ($course): ?>
                <a href="<?php echo get_edit_post_link($course_id); ?>"><?php echo esc_html($course->post_title); ?></a>
            <?php else: ?>
                <?php _e('Kurs nicht gefunden', 'theme-course-pro'); ?>
            <?php endif; ?>
        </p>
        <p>
            <strong><?php _e('Benutzer:', 'theme-course-pro'); ?></strong><br>
            <?php if ($user): ?>
                <a href="<?php echo get_edit_user_link($user_id); ?>"><?php echo esc_html($user->display_name); ?></a>
            <?php else: ?>
                <?php _e('Benutzer nicht gefunden', 'theme-course-pro'); ?>
            <?php endif; ?>
        </p>
        <p>
            <strong><?php _e('Hilfreich-Stimmen:', 'theme-course-pro'); ?></strong> <?php echo intval($helpful_votes); ?>
        </p>
        <p>
            <strong><?php _e('Meldungen:', 'theme-course-pro'); ?></strong> <?php echo intval($reports); ?>
        </p>
        <?php
    }

    /**
     * Render course reviews meta box
     */
    public function render_course_reviews_meta_box($post) {
        $stats = $this->get_course_rating_stats($post->ID);
        $recent_reviews = $this->get_course_reviews($post->ID, array('limit' => 5));
        ?>
        <div class="tcp-course-reviews-stats">
            <div class="tcp-overall-rating">
                <div class="tcp-rating-big">
                    <?php echo number_format($stats['average'], 1); ?>
                </div>
                <div class="tcp-rating-stars">
                    <?php echo $this->render_stars($stats['average']); ?>
                </div>
                <div class="tcp-rating-count">
                    <?php printf(__('%d Bewertungen', 'theme-course-pro'), $stats['total']); ?>
                </div>
            </div>
            
            <div class="tcp-rating-breakdown">
                <?php for ($i = 5; $i >= 1; $i--): 
                    $count = $stats['breakdown'][$i] ?? 0;
                    $percentage = $stats['total'] > 0 ? ($count / $stats['total']) * 100 : 0;
                ?>
                <div class="tcp-rating-bar">
                    <span class="tcp-rating-label"><?php echo $i; ?> ★</span>
                    <div class="tcp-rating-bar-fill">
                        <div class="tcp-rating-bar-inner" style="width: <?php echo $percentage; ?>%"></div>
                    </div>
                    <span class="tcp-rating-count"><?php echo $count; ?></span>
                </div>
                <?php endfor; ?>
            </div>
        </div>
        
        <?php if (!empty($recent_reviews)): ?>
        <h4><?php _e('Letzte Bewertungen', 'theme-course-pro'); ?></h4>
        <table class="widefat">
            <thead>
                <tr>
                    <th><?php _e('Benutzer', 'theme-course-pro'); ?></th>
                    <th><?php _e('Bewertung', 'theme-course-pro'); ?></th>
                    <th><?php _e('Status', 'theme-course-pro'); ?></th>
                    <th><?php _e('Datum', 'theme-course-pro'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_reviews as $review): 
                    $user = get_userdata($review->user_id);
                ?>
                <tr>
                    <td><?php echo $user ? esc_html($user->display_name) : __('Unbekannt', 'theme-course-pro'); ?></td>
                    <td><?php echo $this->render_stars($review->rating); ?></td>
                    <td>
                        <?php
                        $status_labels = array(
                            'pending' => __('Ausstehend', 'theme-course-pro'),
                            'approved' => __('Genehmigt', 'theme-course-pro'),
                            'rejected' => __('Abgelehnt', 'theme-course-pro'),
                        );
                        echo isset($status_labels[$review->status]) ? $status_labels[$review->status] : $review->status;
                        ?>
                    </td>
                    <td><?php echo date_i18n(get_option('date_format'), strtotime($review->created_at)); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p><?php _e('Noch keine Bewertungen für diesen Kurs.', 'theme-course-pro'); ?></p>
        <?php endif; ?>
        
        <style>
            .tcp-course-reviews-stats {
                display: flex;
                gap: 30px;
                margin-bottom: 20px;
            }
            .tcp-overall-rating {
                text-align: center;
                padding: 20px;
                background: #f9f9f9;
                border-radius: 8px;
            }
            .tcp-rating-big {
                font-size: 48px;
                font-weight: bold;
                color: #333;
            }
            .tcp-rating-breakdown {
                flex: 1;
            }
            .tcp-rating-bar {
                display: flex;
                align-items: center;
                margin-bottom: 5px;
            }
            .tcp-rating-label {
                width: 40px;
            }
            .tcp-rating-bar-fill {
                flex: 1;
                height: 12px;
                background: #e0e0e0;
                border-radius: 6px;
                overflow: hidden;
                margin: 0 10px;
            }
            .tcp-rating-bar-inner {
                height: 100%;
                background: #f5a623;
                border-radius: 6px;
            }
        </style>
        <?php
    }

    /**
     * Submit review via AJAX
     */
    public function ajax_submit_review() {
        check_ajax_referer('tcp_reviews_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Bitte melden Sie sich an, um eine Bewertung abzugeben.', 'theme-course-pro')));
        }
        
        $user_id = get_current_user_id();
        $course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : 0;
        $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
        $title = isset($_POST['title']) ? sanitize_text_field($_POST['title']) : '';
        $content = isset($_POST['content']) ? sanitize_textarea_field($_POST['content']) : '';
        
        // Validate
        if (!$course_id || get_post_type($course_id) !== 'tcp_course') {
            wp_send_json_error(array('message' => __('Ungültiger Kurs.', 'theme-course-pro')));
        }
        
        if ($rating < 1 || $rating > 5) {
            wp_send_json_error(array('message' => __('Bitte wählen Sie eine Bewertung von 1-5 Sternen.', 'theme-course-pro')));
        }
        
        if (empty($content)) {
            wp_send_json_error(array('message' => __('Bitte geben Sie einen Bewertungstext ein.', 'theme-course-pro')));
        }
        
        // Check if user is enrolled
        $enrollment = TCP_Enrollment::instance();
        if (!$enrollment->is_enrolled($user_id, $course_id)) {
            wp_send_json_error(array('message' => __('Sie müssen in diesem Kurs eingeschrieben sein, um eine Bewertung abzugeben.', 'theme-course-pro')));
        }
        
        // Check if user already reviewed
        if ($this->user_has_reviewed($user_id, $course_id)) {
            wp_send_json_error(array('message' => __('Sie haben diesen Kurs bereits bewertet.', 'theme-course-pro')));
        }
        
        // Check minimum progress requirement
        $min_progress = get_option('tcp_review_min_progress', 50);
        $progress = TCP_Progress::instance();
        $user_progress = $progress->get_course_progress($user_id, $course_id);
        
        if ($user_progress < $min_progress) {
            wp_send_json_error(array(
                'message' => sprintf(
                    __('Sie müssen mindestens %d%% des Kurses abgeschlossen haben, um eine Bewertung abzugeben.', 'theme-course-pro'),
                    $min_progress
                )
            ));
        }
        
        // Create review
        $review_id = $this->create_review(array(
            'user_id' => $user_id,
            'course_id' => $course_id,
            'rating' => $rating,
            'title' => $title,
            'content' => $content,
        ));
        
        if ($review_id) {
            do_action('tcp_review_submitted', $review_id, $course_id);
            
            wp_send_json_success(array(
                'message' => __('Vielen Dank für Ihre Bewertung! Sie wird nach Überprüfung veröffentlicht.', 'theme-course-pro'),
                'review_id' => $review_id,
            ));
        } else {
            wp_send_json_error(array('message' => __('Fehler beim Speichern der Bewertung.', 'theme-course-pro')));
        }
    }

    /**
     * Create review
     */
    public function create_review($data) {
        global $wpdb;
        
        $auto_approve = get_option('tcp_review_auto_approve', false);
        $status = $auto_approve ? 'approved' : 'pending';
        
        $result = $wpdb->insert(
            $wpdb->prefix . 'tcp_reviews',
            array(
                'user_id' => $data['user_id'],
                'course_id' => $data['course_id'],
                'rating' => $data['rating'],
                'title' => $data['title'],
                'content' => $data['content'],
                'status' => $status,
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql'),
            ),
            array('%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s')
        );
        
        if ($result) {
            $review_id = $wpdb->insert_id;
            
            // Send notification to admin
            $this->notify_admin_new_review($review_id);
            
            // Award points for review
            do_action('tcp_award_points', $data['user_id'], 'review_submitted', 10, array(
                'course_id' => $data['course_id'],
                'review_id' => $review_id,
            ));
            
            return $review_id;
        }
        
        return false;
    }

    /**
     * Update review via AJAX
     */
    public function ajax_update_review() {
        check_ajax_referer('tcp_reviews_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Nicht autorisiert.', 'theme-course-pro')));
        }
        
        $user_id = get_current_user_id();
        $review_id = isset($_POST['review_id']) ? intval($_POST['review_id']) : 0;
        $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
        $title = isset($_POST['title']) ? sanitize_text_field($_POST['title']) : '';
        $content = isset($_POST['content']) ? sanitize_textarea_field($_POST['content']) : '';
        
        $review = $this->get_review($review_id);
        
        if (!$review || $review->user_id != $user_id) {
            wp_send_json_error(array('message' => __('Bewertung nicht gefunden.', 'theme-course-pro')));
        }
        
        if ($rating < 1 || $rating > 5) {
            wp_send_json_error(array('message' => __('Ungültige Bewertung.', 'theme-course-pro')));
        }
        
        global $wpdb;
        
        $result = $wpdb->update(
            $wpdb->prefix . 'tcp_reviews',
            array(
                'rating' => $rating,
                'title' => $title,
                'content' => $content,
                'status' => 'pending', // Reset to pending on edit
                'updated_at' => current_time('mysql'),
            ),
            array('id' => $review_id),
            array('%d', '%s', '%s', '%s', '%s'),
            array('%d')
        );
        
        if ($result !== false) {
            do_action('tcp_review_updated', $review_id, $review->course_id);
            
            wp_send_json_success(array(
                'message' => __('Bewertung aktualisiert. Sie wird nach erneuter Überprüfung veröffentlicht.', 'theme-course-pro'),
            ));
        } else {
            wp_send_json_error(array('message' => __('Fehler beim Aktualisieren.', 'theme-course-pro')));
        }
    }

    /**
     * Delete review via AJAX
     */
    public function ajax_delete_review() {
        check_ajax_referer('tcp_reviews_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Nicht autorisiert.', 'theme-course-pro')));
        }
        
        $user_id = get_current_user_id();
        $review_id = isset($_POST['review_id']) ? intval($_POST['review_id']) : 0;
        
        $review = $this->get_review($review_id);
        
        if (!$review) {
            wp_send_json_error(array('message' => __('Bewertung nicht gefunden.', 'theme-course-pro')));
        }
        
        // Allow user to delete own review or admin to delete any
        if ($review->user_id != $user_id && !current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Keine Berechtigung.', 'theme-course-pro')));
        }
        
        global $wpdb;
        $course_id = $review->course_id;
        
        $result = $wpdb->delete(
            $wpdb->prefix . 'tcp_reviews',
            array('id' => $review_id),
            array('%d')
        );
        
        if ($result) {
            do_action('tcp_review_deleted', $review_id, $course_id);
            
            wp_send_json_success(array(
                'message' => __('Bewertung gelöscht.', 'theme-course-pro'),
            ));
        } else {
            wp_send_json_error(array('message' => __('Fehler beim Löschen.', 'theme-course-pro')));
        }
    }

    /**
     * Vote review helpful via AJAX
     */
    public function ajax_vote_review() {
        check_ajax_referer('tcp_reviews_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Bitte melden Sie sich an.', 'theme-course-pro')));
        }
        
        $user_id = get_current_user_id();
        $review_id = isset($_POST['review_id']) ? intval($_POST['review_id']) : 0;
        $vote_type = isset($_POST['vote_type']) ? sanitize_text_field($_POST['vote_type']) : 'helpful';
        
        $review = $this->get_review($review_id);
        
        if (!$review) {
            wp_send_json_error(array('message' => __('Bewertung nicht gefunden.', 'theme-course-pro')));
        }
        
        // Can't vote on own review
        if ($review->user_id == $user_id) {
            wp_send_json_error(array('message' => __('Sie können nicht für Ihre eigene Bewertung stimmen.', 'theme-course-pro')));
        }
        
        global $wpdb;
        
        // Check if already voted
        $existing_vote = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}tcp_review_votes 
             WHERE review_id = %d AND user_id = %d",
            $review_id,
            $user_id
        ));
        
        if ($existing_vote) {
            wp_send_json_error(array('message' => __('Sie haben bereits abgestimmt.', 'theme-course-pro')));
        }
        
        // Add vote
        $wpdb->insert(
            $wpdb->prefix . 'tcp_review_votes',
            array(
                'review_id' => $review_id,
                'user_id' => $user_id,
                'vote_type' => $vote_type,
                'created_at' => current_time('mysql'),
            ),
            array('%d', '%d', '%s', '%s')
        );
        
        // Update helpful count
        if ($vote_type === 'helpful') {
            $wpdb->query($wpdb->prepare(
                "UPDATE {$wpdb->prefix}tcp_reviews 
                 SET helpful_votes = helpful_votes + 1 
                 WHERE id = %d",
                $review_id
            ));
        }
        
        wp_send_json_success(array(
            'message' => __('Danke für Ihr Feedback!', 'theme-course-pro'),
        ));
    }

    /**
     * Report review via AJAX
     */
    public function ajax_report_review() {
        check_ajax_referer('tcp_reviews_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Bitte melden Sie sich an.', 'theme-course-pro')));
        }
        
        $user_id = get_current_user_id();
        $review_id = isset($_POST['review_id']) ? intval($_POST['review_id']) : 0;
        $reason = isset($_POST['reason']) ? sanitize_textarea_field($_POST['reason']) : '';
        
        $review = $this->get_review($review_id);
        
        if (!$review) {
            wp_send_json_error(array('message' => __('Bewertung nicht gefunden.', 'theme-course-pro')));
        }
        
        global $wpdb;
        
        // Add report
        $wpdb->insert(
            $wpdb->prefix . 'tcp_review_reports',
            array(
                'review_id' => $review_id,
                'user_id' => $user_id,
                'reason' => $reason,
                'created_at' => current_time('mysql'),
            ),
            array('%d', '%d', '%s', '%s')
        );
        
        // Update report count
        $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->prefix}tcp_reviews 
             SET reports = reports + 1 
             WHERE id = %d",
            $review_id
        ));
        
        // Auto-hide if too many reports
        $max_reports = get_option('tcp_review_max_reports', 5);
        $report_count = $wpdb->get_var($wpdb->prepare(
            "SELECT reports FROM {$wpdb->prefix}tcp_reviews WHERE id = %d",
            $review_id
        ));
        
        if ($report_count >= $max_reports) {
            $wpdb->update(
                $wpdb->prefix . 'tcp_reviews',
                array('status' => 'flagged'),
                array('id' => $review_id),
                array('%s'),
                array('%d')
            );
            
            // Notify admin
            $this->notify_admin_flagged_review($review_id);
        }
        
        wp_send_json_success(array(
            'message' => __('Vielen Dank für Ihre Meldung. Wir werden die Bewertung überprüfen.', 'theme-course-pro'),
        ));
    }

    /**
     * Approve review (admin)
     */
    public function ajax_approve_review() {
        check_ajax_referer('tcp_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Keine Berechtigung.', 'theme-course-pro')));
        }
        
        $review_id = isset($_POST['review_id']) ? intval($_POST['review_id']) : 0;
        
        global $wpdb;
        
        $review = $this->get_review($review_id);
        
        if (!$review) {
            wp_send_json_error(array('message' => __('Bewertung nicht gefunden.', 'theme-course-pro')));
        }
        
        $result = $wpdb->update(
            $wpdb->prefix . 'tcp_reviews',
            array('status' => 'approved', 'updated_at' => current_time('mysql')),
            array('id' => $review_id),
            array('%s', '%s'),
            array('%d')
        );
        
        if ($result !== false) {
            do_action('tcp_review_approved', $review_id, $review->course_id);
            
            // Notify user
            $this->notify_user_review_approved($review_id);
            
            wp_send_json_success(array(
                'message' => __('Bewertung genehmigt.', 'theme-course-pro'),
            ));
        } else {
            wp_send_json_error(array('message' => __('Fehler beim Genehmigen.', 'theme-course-pro')));
        }
    }

    /**
     * Reject review (admin)
     */
    public function ajax_reject_review() {
        check_ajax_referer('tcp_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Keine Berechtigung.', 'theme-course-pro')));
        }
        
        $review_id = isset($_POST['review_id']) ? intval($_POST['review_id']) : 0;
        $reason = isset($_POST['reason']) ? sanitize_textarea_field($_POST['reason']) : '';
        
        global $wpdb;
        
        $review = $this->get_review($review_id);
        
        if (!$review) {
            wp_send_json_error(array('message' => __('Bewertung nicht gefunden.', 'theme-course-pro')));
        }
        
        $result = $wpdb->update(
            $wpdb->prefix . 'tcp_reviews',
            array(
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'updated_at' => current_time('mysql'),
            ),
            array('id' => $review_id),
            array('%s', '%s', '%s'),
            array('%d')
        );
        
        if ($result !== false) {
            do_action('tcp_review_rejected', $review_id, $review->course_id);
            
            // Notify user
            $this->notify_user_review_rejected($review_id, $reason);
            
            wp_send_json_success(array(
                'message' => __('Bewertung abgelehnt.', 'theme-course-pro'),
            ));
        } else {
            wp_send_json_error(array('message' => __('Fehler beim Ablehnen.', 'theme-course-pro')));
        }
    }

    /**
     * Get review by ID
     */
    public function get_review($review_id) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tcp_reviews WHERE id = %d",
            $review_id
        ));
    }

    /**
     * Check if user has reviewed course
     */
    public function user_has_reviewed($user_id, $course_id) {
        global $wpdb;
        
        return (bool) $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}tcp_reviews 
             WHERE user_id = %d AND course_id = %d",
            $user_id,
            $course_id
        ));
    }

    /**
     * Get user's review for course
     */
    public function get_user_review($user_id, $course_id) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tcp_reviews 
             WHERE user_id = %d AND course_id = %d",
            $user_id,
            $course_id
        ));
    }

    /**
     * Get course reviews
     */
    public function get_course_reviews($course_id, $args = array()) {
        global $wpdb;
        
        $defaults = array(
            'status' => 'approved',
            'orderby' => 'created_at',
            'order' => 'DESC',
            'limit' => 10,
            'offset' => 0,
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $where = "WHERE course_id = %d";
        $params = array($course_id);
        
        if ($args['status']) {
            $where .= " AND status = %s";
            $params[] = $args['status'];
        }
        
        $orderby = sanitize_sql_orderby($args['orderby'] . ' ' . $args['order']);
        if (!$orderby) {
            $orderby = 'created_at DESC';
        }
        
        $query = $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tcp_reviews 
             $where 
             ORDER BY $orderby 
             LIMIT %d OFFSET %d",
            array_merge($params, array($args['limit'], $args['offset']))
        );
        
        return $wpdb->get_results($query);
    }

    /**
     * Get course rating statistics
     */
    public function get_course_rating_stats($course_id) {
        global $wpdb;
        
        $stats = $wpdb->get_row($wpdb->prepare(
            "SELECT 
                COUNT(*) as total,
                AVG(rating) as average,
                SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
                SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_star,
                SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_star,
                SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_star,
                SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star
             FROM {$wpdb->prefix}tcp_reviews 
             WHERE course_id = %d AND status = 'approved'",
            $course_id
        ));
        
        return array(
            'total' => (int) $stats->total,
            'average' => $stats->average ? round(floatval($stats->average), 1) : 0,
            'breakdown' => array(
                5 => (int) $stats->five_star,
                4 => (int) $stats->four_star,
                3 => (int) $stats->three_star,
                2 => (int) $stats->two_star,
                1 => (int) $stats->one_star,
            ),
        );
    }

    /**
     * Update course rating meta
     */
    public function update_course_rating($review_id, $course_id) {
        $stats = $this->get_course_rating_stats($course_id);
        
        update_post_meta($course_id, '_tcp_rating_average', $stats['average']);
        update_post_meta($course_id, '_tcp_rating_count', $stats['total']);
    }

    /**
     * Display course reviews
     */
    public function display_course_reviews($course_id) {
        if (!get_option('tcp_show_course_reviews', true)) {
            return;
        }
        
        echo $this->render_reviews_section($course_id);
    }

    /**
     * Render reviews section HTML
     */
    public function render_reviews_section($course_id) {
        $stats = $this->get_course_rating_stats($course_id);
        $reviews = $this->get_course_reviews($course_id, array('limit' => 10));
        $can_review = $this->can_user_review($course_id);
        $user_review = is_user_logged_in() ? $this->get_user_review(get_current_user_id(), $course_id) : null;
        
        ob_start();
        ?>
        <div class="tcp-reviews-section" id="course-reviews">
            <h3 class="tcp-reviews-title"><?php _e('Kursbewertungen', 'theme-course-pro'); ?></h3>
            
            <div class="tcp-reviews-summary">
                <div class="tcp-reviews-average">
                    <span class="tcp-average-number"><?php echo number_format($stats['average'], 1); ?></span>
                    <div class="tcp-average-stars"><?php echo $this->render_stars($stats['average']); ?></div>
                    <span class="tcp-average-count">
                        <?php printf(_n('%d Bewertung', '%d Bewertungen', $stats['total'], 'theme-course-pro'), $stats['total']); ?>
                    </span>
                </div>
                
                <div class="tcp-reviews-breakdown">
                    <?php for ($i = 5; $i >= 1; $i--): 
                        $count = $stats['breakdown'][$i];
                        $percentage = $stats['total'] > 0 ? ($count / $stats['total']) * 100 : 0;
                    ?>
                    <div class="tcp-breakdown-row">
                        <span class="tcp-breakdown-stars"><?php echo $i; ?> ★</span>
                        <div class="tcp-breakdown-bar">
                            <div class="tcp-breakdown-fill" style="width: <?php echo $percentage; ?>%"></div>
                        </div>
                        <span class="tcp-breakdown-count"><?php echo $count; ?></span>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
            
            <?php if ($can_review && !$user_review): ?>
            <div class="tcp-review-form-container">
                <h4><?php _e('Bewertung schreiben', 'theme-course-pro'); ?></h4>
                <?php echo $this->render_review_form($course_id); ?>
            </div>
            <?php elseif ($user_review): ?>
            <div class="tcp-your-review">
                <h4><?php _e('Ihre Bewertung', 'theme-course-pro'); ?></h4>
                <?php echo $this->render_single_review($user_review, true); ?>
            </div>
            <?php endif; ?>
            
            <div class="tcp-reviews-list">
                <?php if (!empty($reviews)): ?>
                    <?php foreach ($reviews as $review): ?>
                        <?php 
                        // Skip user's own review (already shown above)
                        if ($user_review && $review->id == $user_review->id) continue;
                        echo $this->render_single_review($review); 
                        ?>
                    <?php endforeach; ?>
                    
                    <?php if ($stats['total'] > 10): ?>
                    <button class="tcp-load-more-reviews" data-course="<?php echo $course_id; ?>" data-offset="10">
                        <?php _e('Mehr Bewertungen laden', 'theme-course-pro'); ?>
                    </button>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="tcp-no-reviews"><?php _e('Noch keine Bewertungen vorhanden.', 'theme-course-pro'); ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Check if user can review course
     */
    public function can_user_review($course_id) {
        if (!is_user_logged_in()) {
            return false;
        }
        
        $user_id = get_current_user_id();
        
        // Must be enrolled
        $enrollment = TCP_Enrollment::instance();
        if (!$enrollment->is_enrolled($user_id, $course_id)) {
            return false;
        }
        
        // Check minimum progress
        $min_progress = get_option('tcp_review_min_progress', 50);
        $progress = TCP_Progress::instance();
        $user_progress = $progress->get_course_progress($user_id, $course_id);
        
        if ($user_progress < $min_progress) {
            return false;
        }
        
        // Check if already reviewed
        if ($this->user_has_reviewed($user_id, $course_id)) {
            return false;
        }
        
        return true;
    }

    /**
     * Render review form
     */
    public function render_review_form($course_id) {
        ob_start();
        ?>
        <form class="tcp-review-form" id="tcp-review-form">
            <input type="hidden" name="course_id" value="<?php echo esc_attr($course_id); ?>">
            <?php wp_nonce_field('tcp_reviews_nonce', 'tcp_reviews_nonce'); ?>
            
            <div class="tcp-form-group">
                <label><?php _e('Bewertung', 'theme-course-pro'); ?> <span class="required">*</span></label>
                <div class="tcp-star-rating-input">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                    <input type="radio" name="rating" value="<?php echo $i; ?>" id="star-<?php echo $i; ?>">
                    <label for="star-<?php echo $i; ?>" title="<?php echo $i; ?> <?php echo _n('Stern', 'Sterne', $i, 'theme-course-pro'); ?>">★</label>
                    <?php endfor; ?>
                </div>
            </div>
            
            <div class="tcp-form-group">
                <label for="review-title"><?php _e('Titel', 'theme-course-pro'); ?></label>
                <input type="text" name="title" id="review-title" maxlength="100" 
                       placeholder="<?php _e('Kurze Zusammenfassung Ihrer Erfahrung', 'theme-course-pro'); ?>">
            </div>
            
            <div class="tcp-form-group">
                <label for="review-content"><?php _e('Ihre Bewertung', 'theme-course-pro'); ?> <span class="required">*</span></label>
                <textarea name="content" id="review-content" rows="5" required
                          placeholder="<?php _e('Teilen Sie Ihre Erfahrung mit diesem Kurs...', 'theme-course-pro'); ?>"></textarea>
            </div>
            
            <button type="submit" class="tcp-btn tcp-btn-primary">
                <?php _e('Bewertung absenden', 'theme-course-pro'); ?>
            </button>
        </form>
        <?php
        return ob_get_clean();
    }

    /**
     * Render single review
     */
    public function render_single_review($review, $is_own = false) {
        $user = get_userdata($review->user_id);
        $avatar = get_avatar($review->user_id, 60);
        
        ob_start();
        ?>
        <div class="tcp-review-item <?php echo $is_own ? 'tcp-own-review' : ''; ?>" data-review-id="<?php echo $review->id; ?>">
            <div class="tcp-review-header">
                <div class="tcp-review-avatar"><?php echo $avatar; ?></div>
                <div class="tcp-review-meta">
                    <span class="tcp-review-author"><?php echo $user ? esc_html($user->display_name) : __('Anonym', 'theme-course-pro'); ?></span>
                    <div class="tcp-review-rating"><?php echo $this->render_stars($review->rating); ?></div>
                    <span class="tcp-review-date">
                        <?php echo human_time_diff(strtotime($review->created_at), current_time('timestamp')); ?> 
                        <?php _e('zuvor', 'theme-course-pro'); ?>
                    </span>
                </div>
            </div>
            
            <?php if ($review->title): ?>
            <h4 class="tcp-review-title"><?php echo esc_html($review->title); ?></h4>
            <?php endif; ?>
            
            <div class="tcp-review-content">
                <?php echo wpautop(esc_html($review->content)); ?>
            </div>
            
            <div class="tcp-review-footer">
                <?php if (!$is_own && is_user_logged_in()): ?>
                <button class="tcp-review-helpful" data-review="<?php echo $review->id; ?>">
                    <span class="dashicons dashicons-thumbs-up"></span>
                    <?php _e('Hilfreich', 'theme-course-pro'); ?>
                    <?php if ($review->helpful_votes > 0): ?>
                    <span class="tcp-helpful-count">(<?php echo $review->helpful_votes; ?>)</span>
                    <?php endif; ?>
                </button>
                
                <button class="tcp-review-report" data-review="<?php echo $review->id; ?>">
                    <span class="dashicons dashicons-flag"></span>
                    <?php _e('Melden', 'theme-course-pro'); ?>
                </button>
                <?php endif; ?>
                
                <?php if ($is_own): ?>
                <button class="tcp-review-edit" data-review="<?php echo $review->id; ?>">
                    <span class="dashicons dashicons-edit"></span>
                    <?php _e('Bearbeiten', 'theme-course-pro'); ?>
                </button>
                
                <button class="tcp-review-delete" data-review="<?php echo $review->id; ?>">
                    <span class="dashicons dashicons-trash"></span>
                    <?php _e('Löschen', 'theme-course-pro'); ?>
                </button>
                
                <?php if ($review->status === 'pending'): ?>
                <span class="tcp-review-status tcp-status-pending">
                    <?php _e('Wartet auf Genehmigung', 'theme-course-pro'); ?>
                </span>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render stars HTML
     */
    public function render_stars($rating, $max = 5) {
        $rating = floatval($rating);
        $full_stars = floor($rating);
        $half_star = ($rating - $full_stars) >= 0.5;
        $empty_stars = $max - $full_stars - ($half_star ? 1 : 0);
        
        $html = '<span class="tcp-stars">';
        
        for ($i = 0; $i < $full_stars; $i++) {
            $html .= '<span class="tcp-star tcp-star-full">★</span>';
        }
        
        if ($half_star) {
            $html .= '<span class="tcp-star tcp-star-half">★</span>';
        }
        
        for ($i = 0; $i < $empty_stars; $i++) {
            $html .= '<span class="tcp-star tcp-star-empty">☆</span>';
        }
        
        $html .= '</span>';
        
        return $html;
    }

    /**
     * Notify admin about new review
     */
    private function notify_admin_new_review($review_id) {
        $review = $this->get_review($review_id);
        $course = get_post($review->course_id);
        $user = get_userdata($review->user_id);
        
        $admin_email = get_option('admin_email');
        $subject = sprintf(__('[%s] Neue Kursbewertung wartet auf Genehmigung', 'theme-course-pro'), get_bloginfo('name'));
        
        $message = sprintf(
            __("Eine neue Bewertung wurde eingereicht:\n\nKurs: %s\nBenutzer: %s\nBewertung: %d/5\n\nBewertung ansehen: %s", 'theme-course-pro'),
            $course->post_title,
            $user->display_name,
            $review->rating,
            admin_url('admin.php?page=theme-course-pro-reviews')
        );
        
        wp_mail($admin_email, $subject, $message);
    }

    /**
     * Notify admin about flagged review
     */
    private function notify_admin_flagged_review($review_id) {
        $review = $this->get_review($review_id);
        $course = get_post($review->course_id);
        
        $admin_email = get_option('admin_email');
        $subject = sprintf(__('[%s] Bewertung wurde mehrfach gemeldet', 'theme-course-pro'), get_bloginfo('name'));
        
        $message = sprintf(
            __("Eine Bewertung wurde mehrfach gemeldet und automatisch ausgeblendet:\n\nKurs: %s\nAnzahl Meldungen: %d\n\nBitte überprüfen: %s", 'theme-course-pro'),
            $course->post_title,
            $review->reports,
            admin_url('admin.php?page=theme-course-pro-reviews')
        );
        
        wp_mail($admin_email, $subject, $message);
    }

    /**
     * Notify user about approved review
     */
    private function notify_user_review_approved($review_id) {
        $review = $this->get_review($review_id);
        $user = get_userdata($review->user_id);
        $course = get_post($review->course_id);
        
        if (!$user || !get_user_meta($review->user_id, 'tcp_email_reviews', true)) {
            return;
        }
        
        $subject = sprintf(__('Ihre Bewertung wurde veröffentlicht', 'theme-course-pro'));
        
        $message = sprintf(
            __("Hallo %s,\n\nIhre Bewertung für den Kurs \"%s\" wurde genehmigt und ist jetzt öffentlich sichtbar.\n\nVielen Dank für Ihr Feedback!\n\nMit freundlichen Grüßen\n%s", 'theme-course-pro'),
            $user->display_name,
            $course->post_title,
            get_bloginfo('name')
        );
        
        wp_mail($user->user_email, $subject, $message);
    }

    /**
     * Notify user about rejected review
     */
    private function notify_user_review_rejected($review_id, $reason) {
        $review = $this->get_review($review_id);
        $user = get_userdata($review->user_id);
        $course = get_post($review->course_id);
        
        if (!$user) {
            return;
        }
        
        $subject = sprintf(__('Ihre Bewertung wurde nicht veröffentlicht', 'theme-course-pro'));
        
        $message = sprintf(
            __("Hallo %s,\n\nIhre Bewertung für den Kurs \"%s\" konnte leider nicht veröffentlicht werden.\n\nGrund: %s\n\nSie können gerne eine neue Bewertung schreiben.\n\nMit freundlichen Grüßen\n%s", 'theme-course-pro'),
            $user->display_name,
            $course->post_title,
            $reason ?: __('Verstoß gegen Richtlinien', 'theme-course-pro'),
            get_bloginfo('name')
        );
        
        wp_mail($user->user_email, $subject, $message);
    }

    /**
     * Shortcode: Course reviews
     */
    public function shortcode_course_reviews($atts) {
        $atts = shortcode_atts(array(
            'course_id' => get_the_ID(),
            'limit' => 10,
        ), $atts);
        
        return $this->render_reviews_section($atts['course_id']);
    }

    /**
     * Shortcode: Course rating
     */
    public function shortcode_course_rating($atts) {
        $atts = shortcode_atts(array(
            'course_id' => get_the_ID(),
            'show_count' => true,
        ), $atts);
        
        $stats = $this->get_course_rating_stats($atts['course_id']);
        
        ob_start();
        ?>
        <span class="tcp-course-rating-inline">
            <?php echo $this->render_stars($stats['average']); ?>
            <span class="tcp-rating-value"><?php echo number_format($stats['average'], 1); ?></span>
            <?php if ($atts['show_count']): ?>
            <span class="tcp-rating-count">(<?php echo $stats['total']; ?>)</span>
            <?php endif; ?>
        </span>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode: Review form
     */
    public function shortcode_review_form($atts) {
        $atts = shortcode_atts(array(
            'course_id' => get_the_ID(),
        ), $atts);
        
        if (!$this->can_user_review($atts['course_id'])) {
            return '<p class="tcp-notice">' . __('Sie können diesen Kurs nicht bewerten.', 'theme-course-pro') . '</p>';
        }
        
        return $this->render_review_form($atts['course_id']);
    }
}
