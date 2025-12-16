<?php
/**
 * E-Mail-Benachrichtigungssystem
 *
 * @package Theme_Course_Pro
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class TCP_Emails {

    /**
     * Instance
     */
    private static $instance = null;

    /**
     * Email templates
     */
    private $templates = array();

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
        // Initialize templates
        $this->init_templates();
        
        // Hook into events
        add_action('tcp_enrollment_created', array($this, 'send_enrollment_email'), 10, 3);
        add_action('tcp_course_completed', array($this, 'send_course_completed_email'), 10, 2);
        add_action('tcp_lesson_completed', array($this, 'send_lesson_completed_email'), 10, 3);
        add_action('tcp_quiz_completed', array($this, 'send_quiz_result_email'), 10, 4);
        add_action('tcp_certificate_generated', array($this, 'send_certificate_email'), 10, 3);
        add_action('tcp_review_approved', array($this, 'send_review_approved_email'), 10, 2);
        add_action('tcp_achievement_unlocked', array($this, 'send_achievement_email'), 10, 3);
        add_action('tcp_new_announcement', array($this, 'send_announcement_email'), 10, 2);
        
        // Scheduled emails
        add_action('tcp_send_reminder_emails', array($this, 'send_inactivity_reminders'));
        add_action('tcp_send_weekly_digest', array($this, 'send_weekly_digest'));
        
        // Schedule cron events
        add_action('init', array($this, 'schedule_events'));
        
        // Admin AJAX
        add_action('wp_ajax_tcp_preview_email', array($this, 'ajax_preview_email'));
        add_action('wp_ajax_tcp_send_test_email', array($this, 'ajax_send_test_email'));
        
        // Filter email content type
        add_filter('wp_mail_content_type', array($this, 'set_html_content_type'));
        
        // Custom headers
        add_filter('wp_mail_from', array($this, 'custom_from_email'));
        add_filter('wp_mail_from_name', array($this, 'custom_from_name'));
    }

    /**
     * Initialize email templates
     */
    private function init_templates() {
        $this->templates = array(
            'enrollment' => array(
                'subject' => __('Willkommen bei {course_title}!', 'theme-course-pro'),
                'heading' => __('Kursanmeldung bestätigt', 'theme-course-pro'),
                'content' => __('Hallo {user_name},

Herzlichen Glückwunsch! Sie sind jetzt im Kurs "{course_title}" eingeschrieben.

Starten Sie jetzt mit Ihrer Lernreise und entdecken Sie alle Inhalte, die für Sie bereitgestellt wurden.

{course_button}

Bei Fragen stehen wir Ihnen gerne zur Verfügung.

Viel Erfolg beim Lernen!', 'theme-course-pro'),
            ),
            
            'course_completed' => array(
                'subject' => __('Herzlichen Glückwunsch! {course_title} abgeschlossen', 'theme-course-pro'),
                'heading' => __('Kurs erfolgreich abgeschlossen!', 'theme-course-pro'),
                'content' => __('Hallo {user_name},

Fantastisch! Sie haben den Kurs "{course_title}" erfolgreich abgeschlossen!

Ihre Leistungen:
• Fortschritt: 100%
• Abschlussdatum: {completion_date}

{certificate_text}

Entdecken Sie weitere Kurse, um Ihr Wissen zu erweitern:

{recommended_courses}

Weiter so!', 'theme-course-pro'),
            ),
            
            'quiz_result' => array(
                'subject' => __('Ihre Quiz-Ergebnisse: {quiz_title}', 'theme-course-pro'),
                'heading' => __('Quiz-Ergebnis', 'theme-course-pro'),
                'content' => __('Hallo {user_name},

Hier sind Ihre Ergebnisse für das Quiz "{quiz_title}":

• Punktzahl: {quiz_score}%
• Ergebnis: {quiz_status}
• Richtige Antworten: {correct_answers}/{total_questions}
• Benötigte Zeit: {time_taken}

{quiz_feedback}

{retry_button}

Weiterlernen und verbessern!', 'theme-course-pro'),
            ),
            
            'certificate' => array(
                'subject' => __('Ihr Zertifikat für {course_title}', 'theme-course-pro'),
                'heading' => __('Ihr Zertifikat ist bereit!', 'theme-course-pro'),
                'content' => __('Hallo {user_name},

Herzlichen Glückwunsch zu Ihrer Leistung!

Sie haben erfolgreich den Kurs "{course_title}" abgeschlossen und ein Zertifikat erhalten.

{certificate_button}

Teilen Sie Ihren Erfolg in den sozialen Medien oder fügen Sie das Zertifikat Ihrem Lebenslauf hinzu.

Weiter so!', 'theme-course-pro'),
            ),
            
            'reminder' => array(
                'subject' => __('Wir vermissen Sie! Setzen Sie Ihr Lernen fort', 'theme-course-pro'),
                'heading' => __('Zeit weiterzulernen!', 'theme-course-pro'),
                'content' => __('Hallo {user_name},

Es ist eine Weile her, seit Sie zuletzt gelernt haben. Ihr Kurs "{course_title}" wartet auf Sie!

Ihr aktueller Fortschritt: {progress}%

Kleine Schritte führen zum großen Ziel. Nehmen Sie sich heute ein paar Minuten Zeit!

{continue_button}

Wir glauben an Sie!', 'theme-course-pro'),
            ),
            
            'achievement' => array(
                'subject' => __('Neues Abzeichen erhalten: {achievement_title}', 'theme-course-pro'),
                'heading' => __('Herzlichen Glückwunsch zum neuen Abzeichen!', 'theme-course-pro'),
                'content' => __('Hallo {user_name},

Sie haben ein neues Abzeichen verdient:

{achievement_badge}

{achievement_title}
{achievement_description}

Punkte erhalten: +{points}

Sammeln Sie weitere Abzeichen und steigen Sie in der Rangliste auf!

{profile_button}', 'theme-course-pro'),
            ),
            
            'weekly_digest' => array(
                'subject' => __('Ihr wöchentlicher Lernbericht', 'theme-course-pro'),
                'heading' => __('Wöchentliche Zusammenfassung', 'theme-course-pro'),
                'content' => __('Hallo {user_name},

Hier ist Ihre Lernübersicht für diese Woche:

{weekly_stats}

{active_courses}

{recommendations}

Setzen Sie Ihre Lernreise fort!

{dashboard_button}', 'theme-course-pro'),
            ),
            
            'announcement' => array(
                'subject' => __('Neue Ankündigung: {announcement_title}', 'theme-course-pro'),
                'heading' => __('Neue Kursankündigung', 'theme-course-pro'),
                'content' => __('Hallo {user_name},

Es gibt Neuigkeiten zum Kurs "{course_title}":

{announcement_content}

{course_button}

Mit freundlichen Grüßen,
{instructor_name}', 'theme-course-pro'),
            ),
        );
    }

    /**
     * Schedule cron events
     */
    public function schedule_events() {
        if (!wp_next_scheduled('tcp_send_reminder_emails')) {
            wp_schedule_event(time(), 'daily', 'tcp_send_reminder_emails');
        }
        
        if (!wp_next_scheduled('tcp_send_weekly_digest')) {
            wp_schedule_event(strtotime('next sunday 9:00'), 'weekly', 'tcp_send_weekly_digest');
        }
    }

    /**
     * Set HTML content type
     */
    public function set_html_content_type() {
        return 'text/html';
    }

    /**
     * Get email option
     * Helper function to read from tcp_email array
     *
     * @param string $key Option key
     * @param mixed $default Default value
     * @return mixed
     */
    private function get_email_option( $key, $default = '' ) {
        $options = get_option( 'tcp_email', array() );
        return isset( $options[ $key ] ) ? $options[ $key ] : $default;
    }

    /**
     * Custom from email
     */
    public function custom_from_email($email) {
        $custom_email = $this->get_email_option( 'from_email' );
        return $custom_email ? $custom_email : $email;
    }

    /**
     * Custom from name
     */
    public function custom_from_name($name) {
        $custom_name = $this->get_email_option( 'from_name' );
        return $custom_name ? $custom_name : get_bloginfo('name');
    }

    /**
     * Get email template
     */
    public function get_template($template_key) {
        $saved_template = get_option('tcp_email_template_' . $template_key);
        
        if ($saved_template) {
            return wp_parse_args($saved_template, $this->templates[$template_key]);
        }
        
        return isset($this->templates[$template_key]) ? $this->templates[$template_key] : null;
    }

    /**
     * Build email HTML
     */
    public function build_email($template_key, $data = array()) {
        $template = $this->get_template($template_key);
        
        if (!$template) {
            return false;
        }
        
        // Replace placeholders in subject
        $subject = $this->replace_placeholders($template['subject'], $data);
        
        // Replace placeholders in content
        $heading = $this->replace_placeholders($template['heading'], $data);
        $content = $this->replace_placeholders($template['content'], $data);
        
        // Build HTML
        $html = $this->get_email_html($heading, $content, $data);
        
        return array(
            'subject' => $subject,
            'html' => $html,
        );
    }

    /**
     * Replace placeholders
     */
    private function replace_placeholders($text, $data) {
        $replacements = array(
            '{site_name}' => get_bloginfo('name'),
            '{site_url}' => home_url(),
            '{date}' => date_i18n(get_option('date_format')),
            '{year}' => date('Y'),
        );
        
        // Merge with provided data
        foreach ($data as $key => $value) {
            if (!is_array($value)) {
                $replacements['{' . $key . '}'] = $value;
            }
        }
        
        return str_replace(array_keys($replacements), array_values($replacements), $text);
    }

    /**
     * Get email HTML template
     */
    private function get_email_html($heading, $content, $data = array()) {
        $primary_color = $this->get_email_option('primary_color', '#2563eb');
        $logo_url = $this->get_email_option('logo_url', '');
        $footer_text = $this->get_email_option('footer_text', sprintf(__('© %s %s. Alle Rechte vorbehalten.', 'theme-course-pro'), date('Y'), get_bloginfo('name')));
        
        ob_start();
        ?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo esc_html($heading); ?></title>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            font-size: 16px;
            line-height: 1.6;
            color: #333;
            background-color: #f5f5f5;
        }
        .email-wrapper {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .email-container {
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .email-header {
            background: <?php echo esc_attr($primary_color); ?>;
            padding: 30px;
            text-align: center;
        }
        .email-logo {
            max-width: 150px;
            height: auto;
            margin-bottom: 15px;
        }
        .email-heading {
            color: #ffffff;
            font-size: 24px;
            font-weight: 600;
            margin: 0;
        }
        .email-body {
            padding: 30px;
        }
        .email-content {
            white-space: pre-line;
        }
        .email-button {
            display: inline-block;
            background: <?php echo esc_attr($primary_color); ?>;
            color: #ffffff !important;
            padding: 14px 28px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            margin: 20px 0;
        }
        .email-button:hover {
            opacity: 0.9;
        }
        .email-footer {
            background: #f8f9fa;
            padding: 20px 30px;
            text-align: center;
            font-size: 14px;
            color: #666;
        }
        .email-footer a {
            color: <?php echo esc_attr($primary_color); ?>;
            text-decoration: none;
        }
        .social-links {
            margin: 15px 0;
        }
        .social-links a {
            display: inline-block;
            margin: 0 8px;
        }
        .stats-box {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .stats-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .stats-row:last-child {
            border-bottom: none;
        }
        .achievement-box {
            text-align: center;
            padding: 20px;
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border-radius: 12px;
            margin: 20px 0;
        }
        .achievement-icon {
            font-size: 48px;
            margin-bottom: 10px;
        }
        .course-card {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 15px;
            margin: 10px 0;
        }
        .progress-bar {
            background: #e5e7eb;
            border-radius: 10px;
            height: 8px;
            overflow: hidden;
            margin-top: 10px;
        }
        .progress-fill {
            background: <?php echo esc_attr($primary_color); ?>;
            height: 100%;
            border-radius: 10px;
        }
        .unsubscribe {
            font-size: 12px;
            color: #999;
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <div class="email-wrapper">
        <div class="email-container">
            <div class="email-header">
                <?php if ($logo_url): ?>
                <img src="<?php echo esc_url($logo_url); ?>" alt="<?php echo esc_attr(get_bloginfo('name')); ?>" class="email-logo">
                <?php endif; ?>
                <h1 class="email-heading"><?php echo esc_html($heading); ?></h1>
            </div>
            
            <div class="email-body">
                <div class="email-content">
                    <?php echo wp_kses_post(wpautop($content)); ?>
                </div>
            </div>
            
            <div class="email-footer">
                <?php echo wp_kses_post($footer_text); ?>
                
                <?php if (isset($data['user_id'])): ?>
                <p class="unsubscribe">
                    <a href="<?php echo esc_url(add_query_arg('tcp_unsubscribe', wp_create_nonce('tcp_unsubscribe_' . $data['user_id']), home_url())); ?>">
                        <?php _e('E-Mail-Benachrichtigungen verwalten', 'theme-course-pro'); ?>
                    </a>
                </p>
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
     * Send email
     */
    public function send_email($to, $template_key, $data = array()) {
        // Check if emails are enabled
        if ( ! $this->get_email_option( 'enabled', true ) ) {
            return false;
        }
        
        // Check user preferences
        if (isset($data['user_id'])) {
            $user_prefs = get_user_meta($data['user_id'], 'tcp_email_preferences', true);
            if (is_array($user_prefs) && isset($user_prefs[$template_key]) && !$user_prefs[$template_key]) {
                return false;
            }
        }
        
        $email = $this->build_email($template_key, $data);
        
        if (!$email) {
            return false;
        }
        
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
        );
        
        $result = wp_mail($to, $email['subject'], $email['html'], $headers);
        
        // Log email
        $this->log_email($to, $template_key, $result, $data);
        
        return $result;
    }

    /**
     * Log email
     */
    private function log_email($to, $template_key, $success, $data) {
        global $wpdb;
        
        $wpdb->insert(
            $wpdb->prefix . 'tcp_email_logs',
            array(
                'recipient' => $to,
                'template' => $template_key,
                'user_id' => isset($data['user_id']) ? $data['user_id'] : null,
                'course_id' => isset($data['course_id']) ? $data['course_id'] : null,
                'status' => $success ? 'sent' : 'failed',
                'sent_at' => current_time('mysql'),
            ),
            array('%s', '%s', '%d', '%d', '%s', '%s')
        );
    }

    /**
     * Send enrollment email
     */
    public function send_enrollment_email($enrollment_id, $user_id, $course_id) {
        $user = get_userdata($user_id);
        $course = get_post($course_id);
        
        if (!$user || !$course) {
            return;
        }
        
        $data = array(
            'user_id' => $user_id,
            'user_name' => $user->display_name,
            'user_email' => $user->user_email,
            'course_id' => $course_id,
            'course_title' => $course->post_title,
            'course_url' => get_permalink($course_id),
            'course_button' => sprintf(
                '<a href="%s" class="email-button">%s</a>',
                get_permalink($course_id),
                __('Kurs starten', 'theme-course-pro')
            ),
        );
        
        $this->send_email($user->user_email, 'enrollment', $data);
    }

    /**
     * Send course completed email
     */
    public function send_course_completed_email($user_id, $course_id) {
        $user = get_userdata($user_id);
        $course = get_post($course_id);
        
        if (!$user || !$course) {
            return;
        }
        
        // Check for certificate
        $certificate_text = '';
        if (get_option('tcp_certificates_enabled', true)) {
            $certificate_url = add_query_arg(array(
                'tcp_certificate' => 1,
                'course_id' => $course_id,
            ), home_url());
            
            $certificate_text = sprintf(
                '<a href="%s" class="email-button">%s</a>',
                $certificate_url,
                __('Zertifikat herunterladen', 'theme-course-pro')
            );
        }
        
        // Get recommended courses
        $recommended_courses = $this->get_recommended_courses_html($user_id, $course_id);
        
        $data = array(
            'user_id' => $user_id,
            'user_name' => $user->display_name,
            'course_id' => $course_id,
            'course_title' => $course->post_title,
            'completion_date' => date_i18n(get_option('date_format')),
            'certificate_text' => $certificate_text,
            'recommended_courses' => $recommended_courses,
        );
        
        $this->send_email($user->user_email, 'course_completed', $data);
    }

    /**
     * Send lesson completed email
     */
    public function send_lesson_completed_email($user_id, $lesson_id, $course_id) {
        // Only send if enabled and for milestones
        if ( ! $this->get_email_option( 'lesson_milestones', false ) ) {
            return;
        }
        
        $progress = TCP_Progress::instance();
        $course_progress = $progress->get_course_progress($user_id, $course_id);
        
        // Send at 25%, 50%, 75% milestones
        $milestones = array(25, 50, 75);
        
        if (!in_array($course_progress, $milestones)) {
            return;
        }
        
        $user = get_userdata($user_id);
        $course = get_post($course_id);
        
        if (!$user || !$course) {
            return;
        }
        
        $subject = sprintf(__('%d%% von %s abgeschlossen!', 'theme-course-pro'), $course_progress, $course->post_title);
        
        $data = array(
            'user_id' => $user_id,
            'user_name' => $user->display_name,
            'course_title' => $course->post_title,
            'progress' => $course_progress,
            'continue_button' => sprintf(
                '<a href="%s" class="email-button">%s</a>',
                get_permalink($course_id),
                __('Weiterlernen', 'theme-course-pro')
            ),
        );
        
        // Custom template for milestone
        $content = sprintf(
            __('Hallo %s,

Großartig! Sie haben %d%% des Kurses "%s" abgeschlossen!

Machen Sie weiter so - Sie sind auf dem besten Weg!

%s', 'theme-course-pro'),
            $data['user_name'],
            $data['progress'],
            $data['course_title'],
            $data['continue_button']
        );
        
        $html = $this->get_email_html(__('Meilenstein erreicht!', 'theme-course-pro'), $content, $data);
        
        wp_mail($user->user_email, $subject, $html, array('Content-Type: text/html; charset=UTF-8'));
    }

    /**
     * Send quiz result email
     */
    public function send_quiz_result_email($user_id, $quiz_id, $score, $passed) {
        if ( ! $this->get_email_option( 'quiz_results', true ) ) {
            return;
        }
        
        $user = get_userdata($user_id);
        $quiz = get_post($quiz_id);
        
        if (!$user || !$quiz) {
            return;
        }
        
        // Unterstütze beide Meta-Keys für Kompatibilität
        $course_id = get_post_meta($quiz_id, '_tcp_quiz_course_id', true);
        if ( ! $course_id ) {
            $course_id = get_post_meta($quiz_id, '_tcp_course_id', true);
        }
        $attempt = $this->get_latest_quiz_attempt($user_id, $quiz_id);
        
        $quiz_status = $passed ? __('Bestanden', 'theme-course-pro') : __('Nicht bestanden', 'theme-course-pro');
        
        $feedback = $passed 
            ? __('Herzlichen Glückwunsch! Sie haben das Quiz erfolgreich bestanden.', 'theme-course-pro')
            : __('Leider haben Sie das Quiz nicht bestanden. Keine Sorge - Sie können es erneut versuchen!', 'theme-course-pro');
        
        $retry_button = '';
        if (!$passed) {
            $retry_button = sprintf(
                '<a href="%s" class="email-button">%s</a>',
                get_permalink($quiz_id),
                __('Quiz wiederholen', 'theme-course-pro')
            );
        }
        
        $data = array(
            'user_id' => $user_id,
            'user_name' => $user->display_name,
            'quiz_id' => $quiz_id,
            'quiz_title' => $quiz->post_title,
            'quiz_score' => $score,
            'quiz_status' => $quiz_status,
            'correct_answers' => $attempt ? $attempt->correct_answers : 0,
            'total_questions' => $attempt ? $attempt->total_questions : 0,
            'time_taken' => $attempt ? $this->format_time($attempt->time_taken) : '-',
            'quiz_feedback' => $feedback,
            'retry_button' => $retry_button,
            'course_id' => $course_id,
        );
        
        $this->send_email($user->user_email, 'quiz_result', $data);
    }

    /**
     * Send certificate email
     */
    public function send_certificate_email($user_id, $course_id, $certificate_url) {
        $user = get_userdata($user_id);
        $course = get_post($course_id);
        
        if (!$user || !$course) {
            return;
        }
        
        $data = array(
            'user_id' => $user_id,
            'user_name' => $user->display_name,
            'course_id' => $course_id,
            'course_title' => $course->post_title,
            'certificate_button' => sprintf(
                '<a href="%s" class="email-button">%s</a>',
                $certificate_url,
                __('Zertifikat ansehen', 'theme-course-pro')
            ),
        );
        
        $this->send_email($user->user_email, 'certificate', $data);
    }

    /**
     * Send achievement email
     */
    public function send_achievement_email($user_id, $achievement_id, $points) {
        if ( ! $this->get_email_option( 'achievements', true ) ) {
            return;
        }
        
        $user = get_userdata($user_id);
        $achievement = $this->get_achievement($achievement_id);
        
        if (!$user || !$achievement) {
            return;
        }
        
        $data = array(
            'user_id' => $user_id,
            'user_name' => $user->display_name,
            'achievement_title' => $achievement->title,
            'achievement_description' => $achievement->description,
            'achievement_badge' => sprintf(
                '<div class="achievement-box"><div class="achievement-icon">%s</div></div>',
                $achievement->icon ? TCP_Icons::get( $achievement->icon, 48 ) : TCP_Icons::get( 'award', 48 )
            ),
            'points' => $points,
            'profile_button' => sprintf(
                '<a href="%s" class="email-button">%s</a>',
                home_url('/my-account/achievements/'),
                __('Alle Abzeichen ansehen', 'theme-course-pro')
            ),
        );
        
        $this->send_email($user->user_email, 'achievement', $data);
    }

    /**
     * Send announcement email
     */
    public function send_announcement_email($course_id, $announcement) {
        $course = get_post($course_id);
        $instructor = get_userdata($course->post_author);
        
        if (!$course) {
            return;
        }
        
        // Get all enrolled students
        $enrollment = TCP_Enrollment::instance();
        $enrolled_users = $enrollment->get_course_students($course_id);
        
        foreach ($enrolled_users as $enrolled_user) {
            $user = get_userdata($enrolled_user->user_id);
            
            if (!$user) {
                continue;
            }
            
            // Check user preferences
            $prefs = get_user_meta($user->ID, 'tcp_email_preferences', true);
            if (is_array($prefs) && isset($prefs['announcements']) && !$prefs['announcements']) {
                continue;
            }
            
            $data = array(
                'user_id' => $user->ID,
                'user_name' => $user->display_name,
                'course_id' => $course_id,
                'course_title' => $course->post_title,
                'announcement_title' => $announcement['title'],
                'announcement_content' => $announcement['content'],
                'instructor_name' => $instructor ? $instructor->display_name : get_bloginfo('name'),
                'course_button' => sprintf(
                    '<a href="%s" class="email-button">%s</a>',
                    get_permalink($course_id),
                    __('Zum Kurs', 'theme-course-pro')
                ),
            );
            
            $this->send_email($user->user_email, 'announcement', $data);
        }
    }

    /**
     * Send inactivity reminders
     */
    public function send_inactivity_reminders() {
        if ( ! $this->get_email_option( 'reminder_email', false ) ) {
            return;
        }
        
        $inactive_days = $this->get_email_option( 'reminder_inactive_days', 7 );
        
        global $wpdb;
        
        // Find users who haven't completed any lessons in X days
        $inactive_users = $wpdb->get_results($wpdb->prepare(
            "SELECT DISTINCT e.user_id, e.course_id 
             FROM {$wpdb->prefix}tcp_enrollments e
             WHERE e.status = 'active'
             AND e.course_id NOT IN (
                 SELECT DISTINCT course_id 
                 FROM {$wpdb->prefix}tcp_progress 
                 WHERE user_id = e.user_id 
                 AND completed_at > DATE_SUB(NOW(), INTERVAL %d DAY)
             )
             AND e.user_id NOT IN (
                 SELECT user_id 
                 FROM {$wpdb->prefix}tcp_email_logs 
                 WHERE template = 'reminder' 
                 AND sent_at > DATE_SUB(NOW(), INTERVAL %d DAY)
             )",
            $inactive_days,
            $inactive_days
        ));
        
        foreach ($inactive_users as $record) {
            $user = get_userdata($record->user_id);
            $course = get_post($record->course_id);
            
            if (!$user || !$course) {
                continue;
            }
            
            $progress = TCP_Progress::instance();
            $course_progress = $progress->get_course_progress($record->user_id, $record->course_id);
            
            $data = array(
                'user_id' => $record->user_id,
                'user_name' => $user->display_name,
                'course_id' => $record->course_id,
                'course_title' => $course->post_title,
                'progress' => $course_progress,
                'continue_button' => sprintf(
                    '<a href="%s" class="email-button">%s</a>',
                    get_permalink($record->course_id),
                    __('Jetzt weiterlernen', 'theme-course-pro')
                ),
            );
            
            $this->send_email($user->user_email, 'reminder', $data);
        }
    }

    /**
     * Send weekly digest
     */
    public function send_weekly_digest() {
        if ( ! $this->get_email_option( 'weekly_digest', false ) ) {
            return;
        }
        
        global $wpdb;
        
        // Get all users with active enrollments who opted in
        $users = $wpdb->get_col(
            "SELECT DISTINCT user_id 
             FROM {$wpdb->prefix}tcp_enrollments 
             WHERE status = 'active'"
        );
        
        foreach ($users as $user_id) {
            // Check user preferences
            $prefs = get_user_meta($user_id, 'tcp_email_preferences', true);
            if (is_array($prefs) && isset($prefs['weekly_digest']) && !$prefs['weekly_digest']) {
                continue;
            }
            
            $user = get_userdata($user_id);
            if (!$user) {
                continue;
            }
            
            // Build digest data
            $weekly_stats = $this->get_weekly_stats_html($user_id);
            $active_courses = $this->get_active_courses_html($user_id);
            $recommendations = $this->get_recommendations_html($user_id);
            
            $data = array(
                'user_id' => $user_id,
                'user_name' => $user->display_name,
                'weekly_stats' => $weekly_stats,
                'active_courses' => $active_courses,
                'recommendations' => $recommendations,
                'dashboard_button' => sprintf(
                    '<a href="%s" class="email-button">%s</a>',
                    home_url('/my-account/'),
                    __('Zum Dashboard', 'theme-course-pro')
                ),
            );
            
            $this->send_email($user->user_email, 'weekly_digest', $data);
        }
    }

    /**
     * Get weekly stats HTML
     */
    private function get_weekly_stats_html($user_id) {
        global $wpdb;
        
        $week_ago = date('Y-m-d H:i:s', strtotime('-7 days'));
        
        $lessons_completed = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_progress 
             WHERE user_id = %d AND completed_at > %s",
            $user_id,
            $week_ago
        ));
        
        $quizzes_taken = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_quiz_attempts 
             WHERE user_id = %d AND started_at > %s",
            $user_id,
            $week_ago
        ));
        
        $points_earned = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(points) FROM {$wpdb->prefix}tcp_points 
             WHERE user_id = %d AND created_at > %s",
            $user_id,
            $week_ago
        ));
        
        ob_start();
        ?>
        <div class="stats-box">
            <div class="stats-row">
                <span><?php _e('Abgeschlossene Lektionen', 'theme-course-pro'); ?></span>
                <strong><?php echo intval($lessons_completed); ?></strong>
            </div>
            <div class="stats-row">
                <span><?php _e('Absolvierte Quizze', 'theme-course-pro'); ?></span>
                <strong><?php echo intval($quizzes_taken); ?></strong>
            </div>
            <div class="stats-row">
                <span><?php _e('Gesammelte Punkte', 'theme-course-pro'); ?></span>
                <strong>+<?php echo intval($points_earned); ?></strong>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Get active courses HTML
     */
    private function get_active_courses_html($user_id) {
        $enrollment = TCP_Enrollment::instance();
        $enrollments = $enrollment->get_user_enrollments($user_id, array('status' => 'active', 'limit' => 3));
        
        if (empty($enrollments)) {
            return '';
        }
        
        $progress = TCP_Progress::instance();
        
        ob_start();
        ?>
        <h3><?php _e('Ihre aktiven Kurse', 'theme-course-pro'); ?></h3>
        <?php foreach ($enrollments as $enr): 
            $course = get_post($enr->course_id);
            if (!$course) continue;
            $course_progress = $progress->get_course_progress($user_id, $enr->course_id);
        ?>
        <div class="course-card">
            <strong><?php echo esc_html($course->post_title); ?></strong>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo $course_progress; ?>%"></div>
            </div>
            <small><?php echo $course_progress; ?>% <?php _e('abgeschlossen', 'theme-course-pro'); ?></small>
        </div>
        <?php endforeach; ?>
        <?php
        return ob_get_clean();
    }

    /**
     * Get recommendations HTML
     */
    private function get_recommendations_html($user_id) {
        $courses = get_posts(array(
            'post_type' => 'tcp_course',
            'posts_per_page' => 2,
            'orderby' => 'rand',
            'meta_query' => array(
                array(
                    'key' => '_tcp_status',
                    'value' => 'published',
                ),
            ),
        ));
        
        if (empty($courses)) {
            return '';
        }
        
        ob_start();
        ?>
        <h3><?php _e('Empfohlen für Sie', 'theme-course-pro'); ?></h3>
        <?php foreach ($courses as $course): ?>
        <div class="course-card">
            <strong><?php echo esc_html($course->post_title); ?></strong>
            <p><?php echo wp_trim_words(get_the_excerpt($course), 15); ?></p>
            <a href="<?php echo get_permalink($course->ID); ?>"><?php _e('Mehr erfahren →', 'theme-course-pro'); ?></a>
        </div>
        <?php endforeach; ?>
        <?php
        return ob_get_clean();
    }

    /**
     * Get recommended courses HTML
     */
    private function get_recommended_courses_html($user_id, $completed_course_id) {
        // Get courses from same category
        $categories = wp_get_post_terms($completed_course_id, 'tcp_course_category', array('fields' => 'ids'));
        
        $args = array(
            'post_type' => 'tcp_course',
            'posts_per_page' => 3,
            'post__not_in' => array($completed_course_id),
        );
        
        if (!empty($categories)) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'tcp_course_category',
                    'field' => 'term_id',
                    'terms' => $categories,
                ),
            );
        }
        
        $courses = get_posts($args);
        
        if (empty($courses)) {
            return '';
        }
        
        ob_start();
        ?>
        <h3><?php _e('Das könnte Sie auch interessieren', 'theme-course-pro'); ?></h3>
        <?php foreach ($courses as $course): ?>
        <div class="course-card">
            <strong><?php echo esc_html($course->post_title); ?></strong>
            <p><?php echo wp_trim_words(get_the_excerpt($course), 15); ?></p>
            <a href="<?php echo get_permalink($course->ID); ?>"><?php _e('Kurs ansehen →', 'theme-course-pro'); ?></a>
        </div>
        <?php endforeach; ?>
        <?php
        return ob_get_clean();
    }

    /**
     * Get latest quiz attempt
     */
    private function get_latest_quiz_attempt($user_id, $quiz_id) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tcp_quiz_attempts 
             WHERE user_id = %d AND quiz_id = %d 
             ORDER BY started_at DESC LIMIT 1",
            $user_id,
            $quiz_id
        ));
    }

    /**
     * Get achievement
     */
    private function get_achievement($achievement_id) {
        global $wpdb;
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tcp_achievements WHERE id = %d",
            $achievement_id
        ));
    }

    /**
     * Format time
     */
    private function format_time($seconds) {
        if ($seconds < 60) {
            return sprintf(__('%d Sekunden', 'theme-course-pro'), $seconds);
        }
        
        $minutes = floor($seconds / 60);
        $remaining_seconds = $seconds % 60;
        
        if ($minutes < 60) {
            return sprintf(__('%d Min. %d Sek.', 'theme-course-pro'), $minutes, $remaining_seconds);
        }
        
        $hours = floor($minutes / 60);
        $remaining_minutes = $minutes % 60;
        
        return sprintf(__('%d Std. %d Min.', 'theme-course-pro'), $hours, $remaining_minutes);
    }

    /**
     * Preview email (AJAX)
     */
    public function ajax_preview_email() {
        check_ajax_referer('tcp_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Keine Berechtigung.', 'theme-course-pro')));
        }
        
        $template_key = isset($_POST['template']) ? sanitize_text_field($_POST['template']) : '';
        
        if (!$template_key || !isset($this->templates[$template_key])) {
            wp_send_json_error(array('message' => __('Ungültige Vorlage.', 'theme-course-pro')));
        }
        
        // Sample data
        $data = array(
            'user_id' => get_current_user_id(),
            'user_name' => 'Max Mustermann',
            'course_title' => 'Beispielkurs: WordPress Entwicklung',
            'course_id' => 1,
            'quiz_title' => 'Modul 1 Quiz',
            'quiz_score' => 85,
            'quiz_status' => __('Bestanden', 'theme-course-pro'),
            'correct_answers' => 17,
            'total_questions' => 20,
            'time_taken' => '12 Min. 30 Sek.',
            'progress' => 65,
            'completion_date' => date_i18n(get_option('date_format')),
            'achievement_title' => 'Schneller Lerner',
            'achievement_description' => 'Schließen Sie 5 Lektionen an einem Tag ab',
            'points' => 50,
            'announcement_title' => 'Neue Inhalte verfügbar',
            'announcement_content' => 'Wir haben das Modul 3 mit neuen Videos aktualisiert. Schauen Sie vorbei!',
            'instructor_name' => 'Prof. Dr. Beispiel',
        );
        
        $email = $this->build_email($template_key, $data);
        
        wp_send_json_success(array(
            'subject' => $email['subject'],
            'html' => $email['html'],
        ));
    }

    /**
     * Send test email (AJAX)
     */
    public function ajax_send_test_email() {
        check_ajax_referer('tcp_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Keine Berechtigung.', 'theme-course-pro')));
        }
        
        $template_key = isset($_POST['template']) ? sanitize_text_field($_POST['template']) : '';
        $email_to = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
        
        if (!$email_to) {
            $current_user = wp_get_current_user();
            $email_to = $current_user->user_email;
        }
        
        if (!$template_key || !isset($this->templates[$template_key])) {
            wp_send_json_error(array('message' => __('Ungültige Vorlage.', 'theme-course-pro')));
        }
        
        // Sample data
        $data = array(
            'user_id' => get_current_user_id(),
            'user_name' => 'Max Mustermann',
            'course_title' => 'Beispielkurs: WordPress Entwicklung',
            'course_id' => 1,
            'quiz_title' => 'Modul 1 Quiz',
            'quiz_score' => 85,
            'quiz_status' => __('Bestanden', 'theme-course-pro'),
            'correct_answers' => 17,
            'total_questions' => 20,
            'time_taken' => '12 Min. 30 Sek.',
            'progress' => 65,
            'completion_date' => date_i18n(get_option('date_format')),
        );
        
        $result = $this->send_email($email_to, $template_key, $data);
        
        if ($result) {
            wp_send_json_success(array(
                'message' => sprintf(__('Test-E-Mail wurde an %s gesendet.', 'theme-course-pro'), $email_to),
            ));
        } else {
            wp_send_json_error(array('message' => __('E-Mail konnte nicht gesendet werden.', 'theme-course-pro')));
        }
    }

    /**
     * Get all available templates
     */
    public function get_all_templates() {
        return $this->templates;
    }
}
