<?php
/**
 * Zertifikate System
 * 
 * PDF-Generierung und Verwaltung von Kurszertifikaten
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class TCP_Certificates {

    /**
     * Instance
     */
    private static $instance = null;

    /**
     * Get instance
     */
    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Auto-generate certificate on course completion
        add_action('tcp_course_completed', array($this, 'maybe_generate_certificate'), 10, 2);
        
        // Auto-generate certificate on quiz pass
        add_action('tcp_quiz_passed', array($this, 'maybe_generate_quiz_certificate'), 10, 4);
        
        // AJAX handlers
        add_action('wp_ajax_tcp_generate_certificate', array($this, 'ajax_generate_certificate'));
        add_action('wp_ajax_tcp_download_certificate', array($this, 'ajax_download_certificate'));
        add_action('wp_ajax_tcp_verify_certificate', array($this, 'ajax_verify_certificate'));
        add_action('wp_ajax_nopriv_tcp_verify_certificate', array($this, 'ajax_verify_certificate'));
        
        // Certificate verification page
        add_action('init', array($this, 'register_verification_endpoint'));
        add_action('template_redirect', array($this, 'handle_verification_page'));
        add_action('template_redirect', array($this, 'handle_certificate_download'));
        
        // Shortcodes
        add_shortcode('tcp_certificate', array($this, 'shortcode_certificate'));
        add_shortcode('tcp_my_certificates', array($this, 'shortcode_my_certificates'));
        add_shortcode('tcp_verify_certificate', array($this, 'shortcode_verify_certificate'));
        
        // Admin
        add_action('add_meta_boxes', array($this, 'add_certificate_meta_boxes'));
        add_action('save_post_tcp_course', array($this, 'save_certificate_settings'));
    }

    /**
     * Register verification endpoint
     */
    public function register_verification_endpoint() {
        add_rewrite_rule(
            'zertifikat/([^/]+)/?$',
            'index.php?tcp_certificate=$matches[1]',
            'top'
        );
        add_rewrite_tag('%tcp_certificate%', '([^&]+)');
        
        add_rewrite_rule(
            'zertifikat-download/([^/]+)/?$',
            'index.php?tcp_certificate_download=$matches[1]',
            'top'
        );
        add_rewrite_tag('%tcp_certificate_download%', '([^&]+)');
    }

    /**
     * Handle verification page
     */
    public function handle_verification_page() {
        $certificate_number = get_query_var('tcp_certificate');
        
        if (!$certificate_number) {
            return;
        }
        
        $certificate = $this->get_certificate_by_number($certificate_number);
        
        include TCP_PLUGIN_DIR . 'public/templates/certificate-verify.php';
        exit;
    }

    /**
     * Handle certificate download
     */
    public function handle_certificate_download() {
        $certificate_number = get_query_var('tcp_certificate_download');
        
        if (!$certificate_number) {
            return;
        }
        
        if (!is_user_logged_in()) {
            wp_redirect(wp_login_url(home_url('/zertifikat-download/' . $certificate_number)));
            exit;
        }
        
        $certificate = $this->get_certificate_by_number($certificate_number);
        
        if (!$certificate) {
            wp_die(__('Zertifikat nicht gefunden.', 'theme-course-pro'));
        }
        
        // Check if user owns this certificate or is admin
        if ($certificate->user_id != get_current_user_id() && !current_user_can('manage_options')) {
            wp_die(__('Keine Berechtigung.', 'theme-course-pro'));
        }
        
        $this->output_pdf($certificate);
        exit;
    }

    /**
     * Maybe generate certificate on course completion
     */
    public function maybe_generate_certificate($user_id, $course_id) {
        // Check if certificates are enabled for this course
        $certificates_enabled = get_post_meta($course_id, '_tcp_certificates_enabled', true);
        
        if ($certificates_enabled === 'no') {
            return;
        }
        
        // Check if certificate already exists
        if ($this->certificate_exists($user_id, $course_id)) {
            return;
        }
        
        // Check minimum requirements
        $min_quiz_score = get_post_meta($course_id, '_tcp_certificate_min_score', true) ?: 0;
        
        if ($min_quiz_score > 0) {
            $avg_score = $this->get_user_average_quiz_score($user_id, $course_id);
            if ($avg_score < $min_quiz_score) {
                return;
            }
        }
        
        // Generate certificate
        $this->generate_certificate($user_id, $course_id);
    }

    /**
     * Maybe generate certificate on quiz pass
     *
     * @param int   $attempt_id Attempt ID
     * @param int   $user_id    User ID
     * @param int   $quiz_id    Quiz ID
     * @param float $score      Quiz score
     */
    public function maybe_generate_quiz_certificate($attempt_id, $user_id, $quiz_id, $score) {
        // Check if certificate is enabled for this quiz
        $certificate_enabled = get_post_meta($quiz_id, '_tcp_quiz_certificate', true);
        
        if (!$certificate_enabled || $certificate_enabled !== '1') {
            return;
        }
        
        // Check if certificate already exists for this quiz
        if ($this->quiz_certificate_exists($user_id, $quiz_id)) {
            return;
        }
        
        // Generate quiz certificate
        $this->generate_quiz_certificate($user_id, $quiz_id, $attempt_id, $score);
    }

    /**
     * Check if quiz certificate exists
     *
     * @param int $user_id User ID
     * @param int $quiz_id Quiz ID
     * @return bool
     */
    public function quiz_certificate_exists($user_id, $quiz_id) {
        global $wpdb;
        
        return (bool) $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}tcp_certificates 
             WHERE user_id = %d AND quiz_id = %d",
            $user_id, $quiz_id
        ));
    }

    /**
     * Generate quiz certificate
     *
     * @param int   $user_id    User ID
     * @param int   $quiz_id    Quiz ID
     * @param int   $attempt_id Attempt ID
     * @param float $score      Score achieved
     * @return object|false Certificate object or false
     */
    public function generate_quiz_certificate($user_id, $quiz_id, $attempt_id = 0, $score = 0) {
        global $wpdb;
        
        // Check if already exists
        if ($this->quiz_certificate_exists($user_id, $quiz_id)) {
            return $this->get_user_quiz_certificate($user_id, $quiz_id);
        }
        
        // Get quiz and user data
        $quiz = get_post($quiz_id);
        $user = get_userdata($user_id);
        
        if (!$quiz || !$user) {
            return false;
        }
        
        // Generate unique certificate number
        $certificate_number = $this->generate_certificate_number($user_id, $quiz_id);
        
        // Get related course if exists
        $course_id = get_post_meta($quiz_id, '_tcp_quiz_course_id', true);
        if (!$course_id) {
            $course_id = get_post_meta($quiz_id, '_tcp_course_id', true);
        }
        
        // Get template - try quiz-specific first, then course, then default
        $template_id = get_post_meta($quiz_id, '_tcp_certificate_template', true);
        if (!$template_id && $course_id) {
            $template_id = get_post_meta($course_id, '_tcp_certificate_template', true);
        }
        
        // Insert certificate record
        $result = $wpdb->insert(
            $wpdb->prefix . 'tcp_certificates',
            array(
                'user_id'            => $user_id,
                'course_id'          => $course_id ?: 0,
                'quiz_id'            => $quiz_id,
                'certificate_number' => $certificate_number,
                'issued_at'          => current_time('mysql'),
                'template_id'        => $template_id ?: 0,
                'score'              => $score,
            ),
            array('%d', '%d', '%d', '%s', '%s', '%d', '%f')
        );
        
        if ($result) {
            $certificate_id = $wpdb->insert_id;
            
            // Fire action for notifications
            do_action('tcp_certificate_generated', $certificate_id, $user_id, $quiz_id);
            do_action('tcp_quiz_certificate_generated', $certificate_id, $user_id, $quiz_id, $score);
            
            return $this->get_certificate($certificate_id);
        }
        
        return false;
    }

    /**
     * Get user's quiz certificate
     *
     * @param int $user_id User ID
     * @param int $quiz_id Quiz ID
     * @return object|null
     */
    public function get_user_quiz_certificate($user_id, $quiz_id) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tcp_certificates 
             WHERE user_id = %d AND quiz_id = %d",
            $user_id, $quiz_id
        ));
    }

    /**
     * Generate certificate
     */
    public function generate_certificate($user_id, $course_id) {
        global $wpdb;
        
        // Check if already exists
        if ($this->certificate_exists($user_id, $course_id)) {
            return $this->get_user_course_certificate($user_id, $course_id);
        }
        
        // Generate unique certificate number
        $certificate_number = $this->generate_certificate_number($user_id, $course_id);
        
        // Get course data
        $course = get_post($course_id);
        $user = get_userdata($user_id);
        
        if (!$course || !$user) {
            return false;
        }
        
        // Get completion date
        $completion_date = $wpdb->get_var($wpdb->prepare(
            "SELECT completed_at FROM {$wpdb->prefix}tcp_progress 
             WHERE user_id = %d AND course_id = %d AND status = 'completed'
             ORDER BY completed_at DESC LIMIT 1",
            $user_id, $course_id
        ));
        
        if (!$completion_date) {
            $completion_date = current_time('mysql');
        }
        
        // Insert certificate record
        $result = $wpdb->insert(
            $wpdb->prefix . 'tcp_certificates',
            array(
                'user_id'            => $user_id,
                'course_id'          => $course_id,
                'certificate_number' => $certificate_number,
                'issued_at'          => $completion_date,
                'template_id'        => get_post_meta($course_id, '_tcp_certificate_template', true) ?: 0,
            ),
            array('%d', '%d', '%s', '%s', '%d')
        );
        
        if ($result) {
            $certificate_id = $wpdb->insert_id;
            
            // Fire action for notifications
            do_action('tcp_certificate_generated', $certificate_id, $user_id, $course_id);
            
            return $this->get_certificate($certificate_id);
        }
        
        return false;
    }

    /**
     * Generate unique certificate number
     */
    private function generate_certificate_number($user_id, $course_id) {
        $prefix = get_option('tcp_certificate_prefix', 'TCP');
        $year = date('Y');
        $unique = strtoupper(substr(md5($user_id . $course_id . time() . wp_rand()), 0, 8));
        
        return "{$prefix}-{$year}-{$unique}";
    }

    /**
     * Check if certificate exists
     */
    public function certificate_exists($user_id, $course_id) {
        global $wpdb;
        
        return (bool) $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}tcp_certificates 
             WHERE user_id = %d AND course_id = %d",
            $user_id, $course_id
        ));
    }

    /**
     * Get certificate by ID
     */
    public function get_certificate($certificate_id) {
        global $wpdb;
        
        $certificate = $wpdb->get_row($wpdb->prepare(
            "SELECT c.*, p.post_title as course_title, u.display_name as user_name
             FROM {$wpdb->prefix}tcp_certificates c
             LEFT JOIN {$wpdb->posts} p ON c.course_id = p.ID
             LEFT JOIN {$wpdb->users} u ON c.user_id = u.ID
             WHERE c.id = %d",
            $certificate_id
        ));
        
        return $certificate;
    }

    /**
     * Get certificate by number
     */
    public function get_certificate_by_number($certificate_number) {
        global $wpdb;
        
        $certificate = $wpdb->get_row($wpdb->prepare(
            "SELECT c.*, p.post_title as course_title, u.display_name as user_name
             FROM {$wpdb->prefix}tcp_certificates c
             LEFT JOIN {$wpdb->posts} p ON c.course_id = p.ID
             LEFT JOIN {$wpdb->users} u ON c.user_id = u.ID
             WHERE c.certificate_number = %s",
            $certificate_number
        ));
        
        return $certificate;
    }

    /**
     * Get user's certificate for course
     */
    public function get_user_course_certificate($user_id, $course_id) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT c.*, p.post_title as course_title
             FROM {$wpdb->prefix}tcp_certificates c
             LEFT JOIN {$wpdb->posts} p ON c.course_id = p.ID
             WHERE c.user_id = %d AND c.course_id = %d",
            $user_id, $course_id
        ));
    }

    /**
     * Get user's all certificates
     */
    public function get_user_certificates($user_id) {
        global $wpdb;
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT c.*, p.post_title as course_title
             FROM {$wpdb->prefix}tcp_certificates c
             LEFT JOIN {$wpdb->posts} p ON c.course_id = p.ID
             WHERE c.user_id = %d
             ORDER BY c.issued_at DESC",
            $user_id
        ));
    }

    /**
     * Get user's average quiz score for course
     */
    private function get_user_average_quiz_score($user_id, $course_id) {
        global $wpdb;
        
        $avg = $wpdb->get_var($wpdb->prepare(
            "SELECT AVG(percentage) FROM {$wpdb->prefix}tcp_quiz_attempts 
             WHERE user_id = %d AND course_id = %d AND passed = 1",
            $user_id, $course_id
        ));
        
        return floatval($avg);
    }

    /**
     * Output PDF certificate
     * 
     * Verwendet das Template-System für die Generierung.
     * Cached generierte PDFs für schnelleren Zugriff.
     */
    public function output_pdf($certificate) {
        // Check for cached PDF first
        if ($this->has_cached_pdf($certificate)) {
            $this->serve_cached_pdf($certificate);
            return;
        }
        
        // Get certificate data
        $user = get_userdata($certificate->user_id);
        $course = get_post($certificate->course_id);
        
        if (!$user || !$course) {
            wp_die(__('Zertifikatsdaten nicht gefunden.', 'theme-course-pro'));
        }
        
        // Try Template-based generation first (new system)
        $use_template_system = apply_filters('tcp_use_template_system', true);
        
        if ($use_template_system) {
            $html = $this->generate_certificate_from_template($certificate, $user, $course);
        }
        
        // Fallback to legacy HTML if template system fails
        if (empty($html) || apply_filters('tcp_use_legacy_certificate_fallback', false)) {
            $template_settings = $this->get_template_settings($certificate->course_id);
            $html = $this->generate_legacy_certificate_html($certificate, $user, $course, $template_settings);
        }
        
        // Check for TCPDF or DOMPDF
        if (class_exists('TCPDF')) {
            $this->output_with_tcpdf($html, $certificate, true); // true = cache PDF
        } elseif (class_exists('Dompdf\Dompdf')) {
            $this->output_with_dompdf($html, $certificate, true); // true = cache PDF
        } else {
            // Fallback: Output HTML for printing
            $this->output_html_certificate($html, $certificate);
        }
    }

    /**
     * Generate certificate using the Template System
     * 
     * @param object $certificate Certificate data
     * @param WP_User $user User object
     * @param WP_Post $course Course post object
     * @return string HTML output
     */
    private function generate_certificate_from_template($certificate, $user, $course) {
        // Get template manager
        if (!class_exists('TCP_Certificate_Templates')) {
            require_once TCP_PLUGIN_DIR . 'includes/core/class-tcp-certificate-templates.php';
        }
        $template_manager = TCP_Certificate_Templates::instance();
        
        // Load template
        $template = null;
        if (!empty($certificate->template_id)) {
            $template = $template_manager->get_template($certificate->template_id);
        }
        
        // Fallback to course-specific template
        if (!$template) {
            $course_template_id = get_post_meta($course->ID, '_tcp_certificate_template', true);
            if ($course_template_id) {
                $template = $template_manager->get_template($course_template_id);
            }
        }
        
        // Fallback to default template
        if (!$template) {
            $template = $template_manager->get_default_template();
        }
        
        // If still no template, return empty (will trigger legacy fallback)
        if (!$template) {
            return '';
        }
        
        // Build placeholder data
        $data = $this->build_placeholder_data($certificate, $user, $course);
        
        // Render HTML using template engine
        return $template_manager->render_template_html((array) $template, $data);
    }

    /**
     * Build placeholder data for template
     */
    private function build_placeholder_data($certificate, $user, $course) {
        $verification_url = home_url('/zertifikat/' . $certificate->certificate_number);
        
        // Get quiz score
        $quiz_score = $this->get_user_average_quiz_score($user->ID, $course->ID);
        
        // Get course duration
        $duration = get_post_meta($course->ID, '_tcp_duration', true) ?: __('Selbstbestimmt', 'theme-course-pro');
        
        // Count lessons
        $lessons_count = $this->count_course_lessons($course->ID);
        
        // Get instructor
        $instructor = get_the_author_meta('display_name', $course->post_author);
        
        // Get site logo
        $site_logo = '';
        $custom_logo_id = get_theme_mod('custom_logo');
        if ($custom_logo_id) {
            $site_logo = wp_get_attachment_image_url($custom_logo_id, 'medium');
        }
        if (!$site_logo) {
            $site_logo = get_option('tcp_certificate_logo', '');
        }
        
        return array(
            // Student
            '{student_name}'       => $user->display_name,
            '{student_first_name}' => $user->first_name ?: $user->display_name,
            '{student_last_name}'  => $user->last_name ?: '',
            '{student_email}'      => $user->user_email,
            
            // Course
            '{course_title}'       => $course->post_title,
            '{course_duration}'    => $duration,
            '{course_lessons}'     => $lessons_count,
            '{course_instructor}'  => $instructor,
            
            // Certificate
            '{certificate_number}' => $certificate->certificate_number,
            '{issue_date}'         => date_i18n(get_option('date_format'), strtotime($certificate->issued_at)),
            '{issue_date_long}'    => date_i18n('j. F Y', strtotime($certificate->issued_at)),
            '{expiry_date}'        => '', // Optional: Could be calculated
            '{verification_url}'   => $verification_url,
            '{qr_code}'            => 'https://chart.googleapis.com/chart?chs=100x100&cht=qr&chl=' . urlencode($verification_url),
            
            // Progress
            '{completion_date}'    => date_i18n(get_option('date_format'), strtotime($certificate->issued_at)),
            '{quiz_score}'         => $quiz_score ? round($quiz_score, 1) . '%' : __('N/A', 'theme-course-pro'),
            '{total_points}'       => $this->get_user_total_points($user->ID, $course->ID),
            '{grade}'              => $this->calculate_grade($quiz_score),
            
            // Site
            '{site_name}'          => get_bloginfo('name'),
            '{site_url}'           => home_url(),
            '{site_logo}'          => $site_logo,
            '{current_year}'       => date('Y'),
        );
    }

    /**
     * Count course lessons
     */
    private function count_course_lessons($course_id) {
        global $wpdb;
        
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->posts} 
             WHERE post_parent = %d AND post_type = 'tcp_lesson' AND post_status = 'publish'",
            $course_id
        ));
        
        return intval($count);
    }

    /**
     * Get user total points for course
     */
    private function get_user_total_points($user_id, $course_id) {
        global $wpdb;
        
        $points = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(score) FROM {$wpdb->prefix}tcp_quiz_results 
             WHERE user_id = %d AND course_id = %d AND passed = 1",
            $user_id, $course_id
        ));
        
        return intval($points) ?: 0;
    }

    /**
     * Calculate grade based on score
     */
    private function calculate_grade($score) {
        if (!$score) return __('Bestanden', 'theme-course-pro');
        
        if ($score >= 90) return __('Ausgezeichnet', 'theme-course-pro');
        if ($score >= 80) return __('Sehr Gut', 'theme-course-pro');
        if ($score >= 70) return __('Gut', 'theme-course-pro');
        if ($score >= 60) return __('Befriedigend', 'theme-course-pro');
        return __('Bestanden', 'theme-course-pro');
    }

    /**
     * Check if cached PDF exists
     */
    private function has_cached_pdf($certificate) {
        $cache_path = $this->get_pdf_cache_path($certificate);
        return file_exists($cache_path) && !empty($certificate->pdf_url);
    }

    /**
     * Serve cached PDF
     */
    private function serve_cached_pdf($certificate) {
        $cache_path = $this->get_pdf_cache_path($certificate);
        
        if (!file_exists($cache_path)) {
            // Cache invalid, regenerate
            $this->clear_pdf_cache($certificate);
            return;
        }
        
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $certificate->certificate_number . '.pdf"');
        header('Content-Length: ' . filesize($cache_path));
        header('Cache-Control: public, max-age=86400');
        
        readfile($cache_path);
        exit;
    }

    /**
     * Get PDF cache path
     */
    private function get_pdf_cache_path($certificate) {
        $upload_dir = wp_upload_dir();
        $cache_dir = $upload_dir['basedir'] . '/theme-course-pro/certificates/';
        
        // Create directory if not exists
        if (!file_exists($cache_dir)) {
            wp_mkdir_p($cache_dir);
            // Protect directory
            file_put_contents($cache_dir . '.htaccess', 'deny from all');
            file_put_contents($cache_dir . 'index.php', '<?php // Silence is golden');
        }
        
        return $cache_dir . $certificate->certificate_number . '.pdf';
    }

    /**
     * Save PDF to cache and update database
     */
    private function cache_pdf($certificate, $pdf_content) {
        global $wpdb;
        
        $cache_path = $this->get_pdf_cache_path($certificate);
        
        // Save PDF file
        file_put_contents($cache_path, $pdf_content);
        
        // Generate URL
        $upload_dir = wp_upload_dir();
        $pdf_url = $upload_dir['baseurl'] . '/theme-course-pro/certificates/' . $certificate->certificate_number . '.pdf';
        
        // Update database with pdf_url
        $wpdb->update(
            $wpdb->prefix . 'tcp_certificates',
            array('pdf_url' => $pdf_url),
            array('id' => $certificate->id),
            array('%s'),
            array('%d')
        );
        
        return $pdf_url;
    }

    /**
     * Clear PDF cache for certificate
     */
    public function clear_pdf_cache($certificate) {
        global $wpdb;
        
        $cache_path = $this->get_pdf_cache_path($certificate);
        
        if (file_exists($cache_path)) {
            unlink($cache_path);
        }
        
        // Clear pdf_url in database
        $wpdb->update(
            $wpdb->prefix . 'tcp_certificates',
            array('pdf_url' => ''),
            array('id' => $certificate->id),
            array('%s'),
            array('%d')
        );
    }

    /**
     * Legacy certificate HTML (deprecated - use Template System)
     * 
     * @deprecated 1.2.0 Use generate_certificate_from_template() instead
     */
    private function generate_legacy_certificate_html($certificate, $user, $course, $settings) {
        // Mark as deprecated but keep for fallback
        _deprecated_function(__METHOD__, '1.2.0', 'generate_certificate_from_template');
        
        return $this->generate_certificate_html($certificate, $user, $course, $settings);
    }

    /**
     * Get template settings
     */
    private function get_template_settings($course_id) {
        $defaults = array(
            'background_color' => '#ffffff',
            'border_color'     => '#2563eb',
            'text_color'       => '#1f2937',
            'accent_color'     => '#2563eb',
            'logo_url'         => get_option('tcp_certificate_logo', ''),
            'signature_url'    => get_option('tcp_certificate_signature', ''),
            'signature_name'   => get_option('tcp_certificate_signatory', get_bloginfo('name')),
            'signature_title'  => get_option('tcp_certificate_signatory_title', __('Kursleiter', 'theme-course-pro')),
            'show_qr'          => get_option('tcp_certificate_show_qr', true),
            'custom_css'       => '',
        );
        
        $course_settings = get_post_meta($course_id, '_tcp_certificate_settings', true);
        
        if (is_array($course_settings)) {
            return wp_parse_args($course_settings, $defaults);
        }
        
        return $defaults;
    }

    /**
     * Generate certificate HTML
     */
    private function generate_certificate_html($certificate, $user, $course, $settings) {
        $verification_url = home_url('/zertifikat/' . $certificate->certificate_number);
        $issued_date = date_i18n(get_option('date_format'), strtotime($certificate->issued_at));
        
        // Get course duration
        $duration = get_post_meta($course->ID, '_tcp_duration', true) ?: __('Selbstbestimmt', 'theme-course-pro');
        
        // QR Code URL (using Google Charts API as fallback)
        $qr_url = 'https://chart.googleapis.com/chart?chs=100x100&cht=qr&chl=' . urlencode($verification_url);
        
        ob_start();
        ?>
        <!DOCTYPE html>
        <html lang="de">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?php echo esc_html($certificate->certificate_number); ?></title>
            <style>
                @page {
                    size: A4 landscape;
                    margin: 0;
                }
                
                * {
                    margin: 0;
                    padding: 0;
                    box-sizing: border-box;
                }
                
                body {
                    font-family: 'Georgia', 'Times New Roman', serif;
                    background: <?php echo esc_attr($settings['background_color']); ?>;
                    color: <?php echo esc_attr($settings['text_color']); ?>;
                }
                
                .certificate {
                    width: 297mm;
                    height: 210mm;
                    padding: 15mm;
                    position: relative;
                    background: <?php echo esc_attr($settings['background_color']); ?>;
                }
                
                .certificate-border {
                    position: absolute;
                    top: 10mm;
                    left: 10mm;
                    right: 10mm;
                    bottom: 10mm;
                    border: 3px solid <?php echo esc_attr($settings['border_color']); ?>;
                    border-radius: 5px;
                }
                
                .certificate-inner-border {
                    position: absolute;
                    top: 13mm;
                    left: 13mm;
                    right: 13mm;
                    bottom: 13mm;
                    border: 1px solid <?php echo esc_attr($settings['border_color']); ?>;
                    border-radius: 3px;
                }
                
                .certificate-content {
                    position: relative;
                    z-index: 1;
                    text-align: center;
                    padding: 20mm 30mm;
                    height: 100%;
                    display: flex;
                    flex-direction: column;
                    justify-content: space-between;
                }
                
                .certificate-header {
                    margin-bottom: 10mm;
                }
                
                .certificate-logo {
                    max-height: 20mm;
                    margin-bottom: 5mm;
                }
                
                .certificate-title {
                    font-size: 14pt;
                    text-transform: uppercase;
                    letter-spacing: 3px;
                    color: <?php echo esc_attr($settings['accent_color']); ?>;
                    margin-bottom: 3mm;
                }
                
                .certificate-main-title {
                    font-size: 36pt;
                    font-weight: bold;
                    color: <?php echo esc_attr($settings['accent_color']); ?>;
                    margin-bottom: 5mm;
                    text-transform: uppercase;
                    letter-spacing: 5px;
                }
                
                .certificate-body {
                    flex-grow: 1;
                    display: flex;
                    flex-direction: column;
                    justify-content: center;
                }
                
                .certificate-text {
                    font-size: 14pt;
                    margin-bottom: 5mm;
                }
                
                .certificate-recipient {
                    font-size: 28pt;
                    font-weight: bold;
                    color: <?php echo esc_attr($settings['text_color']); ?>;
                    margin: 5mm 0;
                    border-bottom: 2px solid <?php echo esc_attr($settings['accent_color']); ?>;
                    padding-bottom: 3mm;
                    display: inline-block;
                }
                
                .certificate-course {
                    font-size: 18pt;
                    font-style: italic;
                    margin: 5mm 0;
                    color: <?php echo esc_attr($settings['accent_color']); ?>;
                }
                
                .certificate-details {
                    font-size: 11pt;
                    margin-top: 5mm;
                    color: #666;
                }
                
                .certificate-footer {
                    display: flex;
                    justify-content: space-between;
                    align-items: flex-end;
                    margin-top: 10mm;
                }
                
                .certificate-signature {
                    text-align: center;
                    width: 45%;
                }
                
                .signature-image {
                    max-height: 15mm;
                    margin-bottom: 2mm;
                }
                
                .signature-line {
                    border-top: 1px solid <?php echo esc_attr($settings['text_color']); ?>;
                    padding-top: 2mm;
                    font-size: 10pt;
                }
                
                .signature-title {
                    font-size: 9pt;
                    color: #666;
                }
                
                .certificate-verification {
                    text-align: center;
                    width: 45%;
                }
                
                .qr-code {
                    width: 20mm;
                    height: 20mm;
                }
                
                .certificate-number {
                    font-size: 8pt;
                    color: #999;
                    margin-top: 2mm;
                }
                
                .certificate-date {
                    text-align: center;
                    width: 30%;
                }
                
                .date-label {
                    font-size: 9pt;
                    color: #666;
                }
                
                .date-value {
                    font-size: 11pt;
                    border-top: 1px solid <?php echo esc_attr($settings['text_color']); ?>;
                    padding-top: 2mm;
                    margin-top: 5mm;
                }
                
                .decorative-corner {
                    position: absolute;
                    width: 30mm;
                    height: 30mm;
                    border: 2px solid <?php echo esc_attr($settings['accent_color']); ?>;
                    opacity: 0.3;
                }
                
                .corner-tl {
                    top: 18mm;
                    left: 18mm;
                    border-right: none;
                    border-bottom: none;
                }
                
                .corner-tr {
                    top: 18mm;
                    right: 18mm;
                    border-left: none;
                    border-bottom: none;
                }
                
                .corner-bl {
                    bottom: 18mm;
                    left: 18mm;
                    border-right: none;
                    border-top: none;
                }
                
                .corner-br {
                    bottom: 18mm;
                    right: 18mm;
                    border-left: none;
                    border-top: none;
                }
                
                <?php echo $settings['custom_css']; ?>
            </style>
        </head>
        <body>
            <div class="certificate">
                <div class="certificate-border"></div>
                <div class="certificate-inner-border"></div>
                
                <div class="decorative-corner corner-tl"></div>
                <div class="decorative-corner corner-tr"></div>
                <div class="decorative-corner corner-bl"></div>
                <div class="decorative-corner corner-br"></div>
                
                <div class="certificate-content">
                    <div class="certificate-header">
                        <?php if ($settings['logo_url']): ?>
                        <img src="<?php echo esc_url($settings['logo_url']); ?>" alt="" class="certificate-logo">
                        <?php endif; ?>
                        <div class="certificate-title"><?php echo esc_html(get_bloginfo('name')); ?></div>
                        <div class="certificate-main-title"><?php _e('Zertifikat', 'theme-course-pro'); ?></div>
                    </div>
                    
                    <div class="certificate-body">
                        <div class="certificate-text">
                            <?php _e('Hiermit wird bestätigt, dass', 'theme-course-pro'); ?>
                        </div>
                        
                        <div class="certificate-recipient">
                            <?php echo esc_html($user->display_name); ?>
                        </div>
                        
                        <div class="certificate-text">
                            <?php _e('erfolgreich den Kurs', 'theme-course-pro'); ?>
                        </div>
                        
                        <div class="certificate-course">
                            "<?php echo esc_html($course->post_title); ?>"
                        </div>
                        
                        <div class="certificate-text">
                            <?php _e('abgeschlossen hat.', 'theme-course-pro'); ?>
                        </div>
                        
                        <div class="certificate-details">
                            <?php printf(__('Kursdauer: %s', 'theme-course-pro'), esc_html($duration)); ?>
                        </div>
                    </div>
                    
                    <div class="certificate-footer">
                        <div class="certificate-signature">
                            <?php if ($settings['signature_url']): ?>
                            <img src="<?php echo esc_url($settings['signature_url']); ?>" alt="" class="signature-image">
                            <?php endif; ?>
                            <div class="signature-line"><?php echo esc_html($settings['signature_name']); ?></div>
                            <div class="signature-title"><?php echo esc_html($settings['signature_title']); ?></div>
                        </div>
                        
                        <div class="certificate-date">
                            <div class="date-label"><?php _e('Ausstellungsdatum', 'theme-course-pro'); ?></div>
                            <div class="date-value"><?php echo esc_html($issued_date); ?></div>
                        </div>
                        
                        <?php if ($settings['show_qr']): ?>
                        <div class="certificate-verification">
                            <img src="<?php echo esc_url($qr_url); ?>" alt="QR" class="qr-code">
                            <div class="certificate-number">
                                <?php echo esc_html($certificate->certificate_number); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }

    /**
     * Output with TCPDF
     * 
     * @param string $html HTML content
     * @param object $certificate Certificate object
     * @param bool $cache Whether to cache the PDF
     */
    private function output_with_tcpdf($html, $certificate, $cache = false) {
        $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
        
        $pdf->SetCreator(get_bloginfo('name'));
        $pdf->SetAuthor(get_bloginfo('name'));
        $pdf->SetTitle(__('Zertifikat', 'theme-course-pro') . ' - ' . $certificate->certificate_number);
        
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetAutoPageBreak(false, 0);
        
        $pdf->AddPage();
        $pdf->writeHTML($html, true, false, true, false, '');
        
        // Cache PDF if requested
        if ($cache) {
            $pdf_content = $pdf->Output('', 'S'); // Get as string
            $this->cache_pdf($certificate, $pdf_content);
        }
        
        $pdf->Output('Zertifikat-' . $certificate->certificate_number . '.pdf', 'D');
    }

    /**
     * Output with DOMPDF
     * 
     * @param string $html HTML content
     * @param object $certificate Certificate object
     * @param bool $cache Whether to cache the PDF
     */
    private function output_with_dompdf($html, $certificate, $cache = false) {
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        
        // Cache PDF if requested
        if ($cache) {
            $pdf_content = $dompdf->output();
            $this->cache_pdf($certificate, $pdf_content);
        }
        
        $dompdf->stream('Zertifikat-' . $certificate->certificate_number . '.pdf', array('Attachment' => true));
    }

    /**
     * Output HTML certificate (fallback)
     */
    private function output_html_certificate($html, $certificate) {
        // Add print styles and button
        $print_html = str_replace('</head>', '
            <style>
                @media print {
                    .print-button { display: none !important; }
                }
                .print-button {
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: #2563eb;
                    color: white;
                    border: none;
                    padding: 15px 30px;
                    font-size: 16px;
                    border-radius: 8px;
                    cursor: pointer;
                    z-index: 1000;
                }
                .print-button:hover {
                    background: #1d4ed8;
                }
            </style>
            </head>', $html);
        
        $print_html = str_replace('</body>', '
            <button class="print-button" onclick="window.print()">
                ' . TCP_Icons::get( 'printer', 18 ) . ' ' . __('Zertifikat drucken', 'theme-course-pro') . '
            </button>
            </body>', $print_html);
        
        echo $print_html;
    }

    /**
     * AJAX: Generate certificate
     */
    public function ajax_generate_certificate() {
        check_ajax_referer('tcp_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Nicht angemeldet.', 'theme-course-pro')));
        }
        
        $course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : 0;
        $user_id = get_current_user_id();
        
        if (!$course_id) {
            wp_send_json_error(array('message' => __('Ungültiger Kurs.', 'theme-course-pro')));
        }
        
        // Check if course is completed
        $progress = TCP_Progress::instance()->get_progress($user_id, $course_id);
        
        if (!$progress || $progress->status !== 'completed') {
            wp_send_json_error(array('message' => __('Der Kurs muss zuerst abgeschlossen werden.', 'theme-course-pro')));
        }
        
        $certificate = $this->generate_certificate($user_id, $course_id);
        
        if ($certificate) {
            wp_send_json_success(array(
                'message'     => __('Zertifikat wurde erstellt!', 'theme-course-pro'),
                'certificate' => $certificate,
                'download_url' => home_url('/zertifikat-download/' . $certificate->certificate_number),
            ));
        } else {
            wp_send_json_error(array('message' => __('Fehler beim Erstellen des Zertifikats.', 'theme-course-pro')));
        }
    }

    /**
     * AJAX: Download certificate
     */
    public function ajax_download_certificate() {
        check_ajax_referer('tcp_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('Nicht angemeldet.', 'theme-course-pro')));
        }
        
        $certificate_id = isset($_POST['certificate_id']) ? intval($_POST['certificate_id']) : 0;
        $certificate = $this->get_certificate($certificate_id);
        
        if (!$certificate) {
            wp_send_json_error(array('message' => __('Zertifikat nicht gefunden.', 'theme-course-pro')));
        }
        
        if ($certificate->user_id != get_current_user_id() && !current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Keine Berechtigung.', 'theme-course-pro')));
        }
        
        wp_send_json_success(array(
            'download_url' => home_url('/zertifikat-download/' . $certificate->certificate_number),
        ));
    }

    /**
     * AJAX: Verify certificate
     */
    public function ajax_verify_certificate() {
        $certificate_number = isset($_POST['certificate_number']) ? sanitize_text_field($_POST['certificate_number']) : '';
        
        if (empty($certificate_number)) {
            wp_send_json_error(array('message' => __('Bitte Zertifikatsnummer eingeben.', 'theme-course-pro')));
        }
        
        $certificate = $this->get_certificate_by_number($certificate_number);
        
        if (!$certificate) {
            wp_send_json_error(array(
                'message' => __('Zertifikat nicht gefunden. Bitte überprüfen Sie die Nummer.', 'theme-course-pro'),
                'valid'   => false,
            ));
        }
        
        wp_send_json_success(array(
            'valid'        => true,
            'message'      => __('Zertifikat ist gültig!', 'theme-course-pro'),
            'recipient'    => $certificate->user_name,
            'course'       => $certificate->course_title,
            'issued_at'    => date_i18n(get_option('date_format'), strtotime($certificate->issued_at)),
            'number'       => $certificate->certificate_number,
        ));
    }

    /**
     * Add certificate meta boxes
     */
    public function add_certificate_meta_boxes() {
        add_meta_box(
            'tcp_certificate_settings',
            __('Zertifikat-Einstellungen', 'theme-course-pro'),
            array($this, 'render_certificate_meta_box'),
            'tcp_course',
            'side',
            'default'
        );
    }

    /**
     * Render certificate meta box
     */
    public function render_certificate_meta_box($post) {
        wp_nonce_field('tcp_certificate_settings', 'tcp_certificate_nonce');
        
        $enabled = get_post_meta($post->ID, '_tcp_certificates_enabled', true);
        $min_score = get_post_meta($post->ID, '_tcp_certificate_min_score', true);
        
        if ($enabled === '') {
            $enabled = 'yes';
        }
        ?>
        <p>
            <label>
                <input type="checkbox" name="tcp_certificates_enabled" value="yes" <?php checked($enabled, 'yes'); ?>>
                <?php _e('Zertifikat aktivieren', 'theme-course-pro'); ?>
            </label>
        </p>
        
        <p>
            <label for="tcp_certificate_min_score"><?php _e('Min. Quiz-Durchschnitt (%)', 'theme-course-pro'); ?></label>
            <input type="number" id="tcp_certificate_min_score" name="tcp_certificate_min_score" 
                   value="<?php echo esc_attr($min_score); ?>" min="0" max="100" style="width: 100%;">
            <small><?php _e('0 = keine Anforderung', 'theme-course-pro'); ?></small>
        </p>
        <?php
    }

    /**
     * Save certificate settings
     */
    public function save_certificate_settings($post_id) {
        if (!isset($_POST['tcp_certificate_nonce']) || 
            !wp_verify_nonce($_POST['tcp_certificate_nonce'], 'tcp_certificate_settings')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        $enabled = isset($_POST['tcp_certificates_enabled']) ? 'yes' : 'no';
        $min_score = isset($_POST['tcp_certificate_min_score']) ? intval($_POST['tcp_certificate_min_score']) : 0;
        
        update_post_meta($post_id, '_tcp_certificates_enabled', $enabled);
        update_post_meta($post_id, '_tcp_certificate_min_score', $min_score);
    }

    /**
     * Shortcode: Certificate display
     */
    public function shortcode_certificate($atts) {
        $atts = shortcode_atts(array(
            'course_id' => 0,
        ), $atts);
        
        if (!is_user_logged_in()) {
            return '<p>' . __('Bitte melden Sie sich an.', 'theme-course-pro') . '</p>';
        }
        
        $user_id = get_current_user_id();
        $course_id = $atts['course_id'] ?: get_the_ID();
        
        $certificate = $this->get_user_course_certificate($user_id, $course_id);
        
        if (!$certificate) {
            return '<p>' . __('Kein Zertifikat für diesen Kurs verfügbar.', 'theme-course-pro') . '</p>';
        }
        
        ob_start();
        ?>
        <div class="tcp-certificate-card">
            <div class="tcp-certificate-icon"><?php echo TCP_Icons::get( 'award', 32 ); ?></div>
            <div class="tcp-certificate-info">
                <h4><?php echo esc_html($certificate->course_title); ?></h4>
                <p><?php printf(__('Ausgestellt am %s', 'theme-course-pro'), date_i18n(get_option('date_format'), strtotime($certificate->issued_at))); ?></p>
                <p class="tcp-certificate-number"><?php echo esc_html($certificate->certificate_number); ?></p>
            </div>
            <div class="tcp-certificate-actions">
                <a href="<?php echo esc_url(home_url('/zertifikat-download/' . $certificate->certificate_number)); ?>" 
                   class="tcp-btn tcp-btn-primary" target="_blank">
                    <?php _e('Herunterladen', 'theme-course-pro'); ?>
                </a>
                <a href="<?php echo esc_url(home_url('/zertifikat/' . $certificate->certificate_number)); ?>" 
                   class="tcp-btn tcp-btn-secondary" target="_blank">
                    <?php _e('Verifizieren', 'theme-course-pro'); ?>
                </a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode: My certificates
     */
    public function shortcode_my_certificates($atts) {
        if (!is_user_logged_in()) {
            return '<p>' . __('Bitte melden Sie sich an, um Ihre Zertifikate zu sehen.', 'theme-course-pro') . '</p>';
        }
        
        $certificates = $this->get_user_certificates(get_current_user_id());
        
        if (empty($certificates)) {
            return '<p>' . __('Sie haben noch keine Zertifikate erhalten. Schließen Sie einen Kurs ab, um ein Zertifikat zu erhalten.', 'theme-course-pro') . '</p>';
        }
        
        ob_start();
        ?>
        <div class="tcp-certificates-list">
            <?php foreach ($certificates as $certificate): ?>
            <div class="tcp-certificate-card">
                <div class="tcp-certificate-icon"><?php echo TCP_Icons::get( 'award', 32 ); ?></div>
                <div class="tcp-certificate-info">
                    <h4><?php echo esc_html($certificate->course_title); ?></h4>
                    <p><?php printf(__('Ausgestellt am %s', 'theme-course-pro'), date_i18n(get_option('date_format'), strtotime($certificate->issued_at))); ?></p>
                    <p class="tcp-certificate-number"><?php echo esc_html($certificate->certificate_number); ?></p>
                </div>
                <div class="tcp-certificate-actions">
                    <a href="<?php echo esc_url(home_url('/zertifikat-download/' . $certificate->certificate_number)); ?>" 
                       class="tcp-btn tcp-btn-primary" target="_blank">
                        <?php _e('PDF', 'theme-course-pro'); ?>
                    </a>
                    <a href="<?php echo esc_url(home_url('/zertifikat/' . $certificate->certificate_number)); ?>" 
                       class="tcp-btn tcp-btn-secondary" target="_blank">
                        <?php _e('Ansehen', 'theme-course-pro'); ?>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode: Verify certificate form
     */
    public function shortcode_verify_certificate($atts) {
        ob_start();
        ?>
        <div class="tcp-verify-certificate">
            <h3><?php _e('Zertifikat überprüfen', 'theme-course-pro'); ?></h3>
            <p><?php _e('Geben Sie die Zertifikatsnummer ein, um die Echtheit zu überprüfen.', 'theme-course-pro'); ?></p>
            
            <form id="tcp-verify-form" class="tcp-verify-form">
                <input type="text" name="certificate_number" id="certificate_number" 
                       placeholder="<?php _e('z.B. TCP-2024-ABC12345', 'theme-course-pro'); ?>" required>
                <button type="submit" class="tcp-btn tcp-btn-primary">
                    <?php _e('Überprüfen', 'theme-course-pro'); ?>
                </button>
            </form>
            
            <div id="tcp-verify-result" class="tcp-verify-result" style="display: none;"></div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('#tcp-verify-form').on('submit', function(e) {
                e.preventDefault();
                
                var number = $('#certificate_number').val();
                var $result = $('#tcp-verify-result');
                
                $.ajax({
                    url: tcp_ajax.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'tcp_verify_certificate',
                        certificate_number: number
                    },
                    beforeSend: function() {
                        $result.html('<p><?php _e('Überprüfe...', 'theme-course-pro'); ?></p>').show();
                    },
                    success: function(response) {
                        if (response.success) {
                            $result.html(
                                '<div class="tcp-verify-valid">' +
                                '<h4><span class="dashicons dashicons-yes-alt"></span> <?php _e('Zertifikat gültig', 'theme-course-pro'); ?></h4>' +
                                '<p><strong><?php _e('Inhaber:', 'theme-course-pro'); ?></strong> ' + response.data.recipient + '</p>' +
                                '<p><strong><?php _e('Kurs:', 'theme-course-pro'); ?></strong> ' + response.data.course + '</p>' +
                                '<p><strong><?php _e('Ausgestellt:', 'theme-course-pro'); ?></strong> ' + response.data.issued_at + '</p>' +
                                '</div>'
                            );
                        } else {
                            $result.html(
                                '<div class="tcp-verify-invalid">' +
                                '<h4><span class="dashicons dashicons-dismiss"></span> <?php _e('Nicht gefunden', 'theme-course-pro'); ?></h4>' +
                                '<p>' + response.data.message + '</p>' +
                                '</div>'
                            );
                        }
                    }
                });
            });
        });
        </script>
        <?php
        return ob_get_clean();
    }
}

// Global function
function tcp_certificates() {
    return TCP_Certificates::instance();
}
