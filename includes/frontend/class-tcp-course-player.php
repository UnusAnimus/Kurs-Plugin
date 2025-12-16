<?php
/**
 * Course Player - Netflix-Style Learning Experience
 *
 * @package Theme_Course_Pro
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

class TCP_Course_Player {
    
    private static $instance = null;
    
    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_shortcode('tcp_course_player', array($this, 'render_player'));
        add_action('wp_ajax_tcp_get_lesson_content', array($this, 'ajax_get_lesson_content'));
        add_action('wp_ajax_tcp_save_progress', array($this, 'ajax_save_progress'));
        add_action('wp_ajax_tcp_complete_lesson', array($this, 'ajax_complete_lesson'));
        add_action('wp_ajax_tcp_save_note', array($this, 'ajax_save_note'));
        add_action('wp_ajax_tcp_delete_note', array($this, 'ajax_delete_note'));
        add_action('wp_ajax_tcp_get_lesson_notes', array($this, 'ajax_get_lesson_notes'));
        add_action('wp_ajax_tcp_toggle_bookmark', array($this, 'ajax_toggle_bookmark'));
        add_action('wp_ajax_tcp_submit_question', array($this, 'ajax_submit_question'));
        add_action('wp_ajax_tcp_submit_assignment', array($this, 'ajax_submit_assignment'));
    }
    
    /**
     * Render Course Player
     */
    public function render_player($atts) {
        $atts = shortcode_atts(array(
            'course_id' => 0,
            'lesson_id' => 0
        ), $atts);
        
        $course_id = intval($atts['course_id']);
        $lesson_id = intval($atts['lesson_id']);
        
        // Get from URL if not provided
        if (!$course_id) {
            $course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;
        }
        if (!$lesson_id) {
            $lesson_id = isset($_GET['lesson_id']) ? intval($_GET['lesson_id']) : 0;
        }
        
        if (!$course_id) {
            return '<div class="tcp-player-error">' . __('Kein Kurs ausgewählt.', 'theme-course-pro') . '</div>';
        }
        
        $course = get_post($course_id);
        if (!$course || $course->post_type !== 'tcp_course') {
            return '<div class="tcp-player-error">' . __('Kurs nicht gefunden.', 'theme-course-pro') . '</div>';
        }
        
        // Check enrollment
        $user_id = get_current_user_id();
        $is_enrolled = $this->is_user_enrolled($user_id, $course_id);
        $is_preview = isset($_GET['preview']) && $_GET['preview'] === '1';
        
        if (!$user_id && !$is_preview) {
            return $this->render_login_required();
        }
        
        // Enqueue assets
        $this->enqueue_player_assets();
        
        // Get course curriculum
        $curriculum = $this->get_course_curriculum($course_id);
        
        // Get current lesson
        if (!$lesson_id && !empty($curriculum)) {
            $lesson_id = $curriculum[0]['lessons'][0]['id'] ?? 0;
        }
        
        $current_lesson = $lesson_id ? get_post($lesson_id) : null;
        
        // Get user progress
        $progress = $user_id ? $this->get_user_progress($user_id, $course_id) : array();
        
        ob_start();
        ?>
        <div class="tcp-course-player" data-course-id="<?php echo $course_id; ?>" data-lesson-id="<?php echo $lesson_id; ?>">
            
            <!-- Player Header -->
            <header class="tcp-player-header">
                <div class="tcp-player-header-left">
                    <a href="<?php echo get_permalink($course_id); ?>" class="tcp-back-btn">
                        <span class="dashicons dashicons-arrow-left-alt2"></span>
                        <?php _e('Zurück zum Kurs', 'theme-course-pro'); ?>
                    </a>
                    <h1 class="tcp-player-course-title"><?php echo esc_html($course->post_title); ?></h1>
                </div>
                <div class="tcp-player-header-right">
                    <?php if ($user_id): ?>
                        <span class="tcp-progress-badge">
                            <span class="dashicons dashicons-chart-bar"></span>
                            <span class="tcp-progress-value"><?php echo intval($progress['percentage'] ?? 0); ?>%</span>
                        </span>
                    <?php endif; ?>
                    <button class="tcp-toggle-sidebar" title="<?php esc_attr_e('Sidebar ein-/ausblenden', 'theme-course-pro'); ?>">
                        <span class="dashicons dashicons-menu"></span>
                    </button>
                </div>
            </header>
            
            <div class="tcp-player-body">
                
                <!-- Sidebar - Curriculum -->
                <aside class="tcp-player-sidebar">
                    <div class="tcp-sidebar-header">
                        <h3><?php _e('Kursinhalt', 'theme-course-pro'); ?></h3>
                        <span class="tcp-lesson-counter">
                            <?php printf(
                                __('%d von %d Lektionen', 'theme-course-pro'),
                                count($progress['completed_lessons'] ?? array()),
                                $this->count_total_lessons($curriculum)
                            ); ?>
                        </span>
                    </div>
                    
                    <div class="tcp-curriculum-list">
                        <?php foreach ($curriculum as $section_index => $section): ?>
                            <div class="tcp-section" data-section="<?php echo $section_index; ?>">
                                <button class="tcp-section-header">
                                    <span class="tcp-section-title"><?php echo esc_html($section['title']); ?></span>
                                    <span class="tcp-section-meta">
                                        <?php echo count($section['lessons']); ?> <?php _e('Lektionen', 'theme-course-pro'); ?>
                                    </span>
                                    <span class="dashicons dashicons-arrow-down-alt2"></span>
                                </button>
                                <div class="tcp-section-content">
                                    <?php foreach ($section['lessons'] as $lesson): 
                                        $is_completed = in_array($lesson['id'], $progress['completed_lessons'] ?? array());
                                        $is_current = $lesson['id'] == $lesson_id;
                                        $is_locked = !$is_enrolled && !$lesson['free_preview'];
                                    ?>
                                        <a href="#" 
                                           class="tcp-lesson-item <?php echo $is_current ? 'current' : ''; ?> <?php echo $is_completed ? 'completed' : ''; ?> <?php echo $is_locked ? 'locked' : ''; ?>"
                                           data-lesson-id="<?php echo $lesson['id']; ?>"
                                           <?php echo $is_locked ? 'data-locked="true"' : ''; ?>>
                                            <span class="tcp-lesson-icon">
                                                <?php if ($is_locked): ?>
                                                    <span class="dashicons dashicons-lock"></span>
                                                <?php elseif ($is_completed): ?>
                                                    <span class="dashicons dashicons-yes-alt"></span>
                                                <?php else: ?>
                                                    <?php echo $this->get_lesson_type_icon($lesson['type']); ?>
                                                <?php endif; ?>
                                            </span>
                                            <span class="tcp-lesson-details">
                                                <span class="tcp-lesson-title"><?php echo esc_html($lesson['title']); ?></span>
                                                <span class="tcp-lesson-duration"><?php echo esc_html($lesson['duration']); ?></span>
                                            </span>
                                            <?php if ($lesson['free_preview'] && !$is_enrolled): ?>
                                                <span class="tcp-free-badge"><?php _e('Frei', 'theme-course-pro'); ?></span>
                                            <?php endif; ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </aside>
                
                <!-- Main Content Area -->
                <main class="tcp-player-main">
                    <div class="tcp-lesson-content-wrapper">
                        
                        <!-- Video / Content Area -->
                        <div class="tcp-content-area" id="tcp-content-area">
                            <?php if ($current_lesson): ?>
                                <?php echo $this->render_lesson_content($current_lesson, $is_enrolled); ?>
                            <?php else: ?>
                                <div class="tcp-no-lesson">
                                    <span class="dashicons dashicons-video-alt3"></span>
                                    <h3><?php _e('Wähle eine Lektion', 'theme-course-pro'); ?></h3>
                                    <p><?php _e('Klicke auf eine Lektion in der Seitenleiste, um zu beginnen.', 'theme-course-pro'); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php 
                        // Quiz nach der Lektion anzeigen (wenn zugeordnet)
                        if ($current_lesson && $is_enrolled): 
                            $attached_quiz = $this->get_lesson_quiz($current_lesson->ID);
                            if ($attached_quiz):
                        ?>
                        <div class="tcp-lesson-quiz-section" id="tcp-lesson-quiz">
                            <div class="tcp-quiz-divider">
                                <span class="dashicons dashicons-awards"></span>
                                <?php _e('Quiz zu dieser Lektion', 'theme-course-pro'); ?>
                            </div>
                            <?php echo do_shortcode('[tcp_quiz id="' . intval($attached_quiz) . '"]'); ?>
                        </div>
                        <?php 
                            endif;
                        endif; 
                        ?>
                        
                        <!-- Lesson Info Bar -->
                        <div class="tcp-lesson-info-bar" id="tcp-lesson-info">
                            <?php if ($current_lesson): ?>
                                <?php echo $this->render_lesson_info($current_lesson, $course_id, $user_id); ?>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Tabs -->
                        <div class="tcp-player-tabs">
                            <button class="tcp-player-tab active" data-tab="overview">
                                <span class="dashicons dashicons-info-outline"></span>
                                <?php _e('Übersicht', 'theme-course-pro'); ?>
                            </button>
                            <button class="tcp-player-tab" data-tab="notes">
                                <span class="dashicons dashicons-edit"></span>
                                <?php _e('Notizen', 'theme-course-pro'); ?>
                            </button>
                            <button class="tcp-player-tab" data-tab="resources">
                                <span class="dashicons dashicons-download"></span>
                                <?php _e('Ressourcen', 'theme-course-pro'); ?>
                            </button>
                            <button class="tcp-player-tab" data-tab="qa">
                                <span class="dashicons dashicons-format-chat"></span>
                                <?php _e('Fragen', 'theme-course-pro'); ?>
                            </button>
                        </div>
                        
                        <!-- Tab Contents -->
                        <div class="tcp-player-tab-contents">
                            
                            <!-- Overview Tab -->
                            <div class="tcp-player-tab-content active" id="tab-overview">
                                <?php if ($current_lesson): ?>
                                    <div class="tcp-lesson-description">
                                        <?php echo wpautop($current_lesson->post_content); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Notes Tab -->
                            <div class="tcp-player-tab-content" id="tab-notes">
                                <?php if ($user_id): ?>
                                    <div class="tcp-notes-section">
                                        <form class="tcp-note-form" id="tcp-note-form">
                                            <textarea id="tcp-note-content" placeholder="<?php esc_attr_e('Schreibe hier deine Notizen...', 'theme-course-pro'); ?>" rows="4"></textarea>
                                            <div class="tcp-note-form-actions">
                                                <button type="submit" class="tcp-btn tcp-btn-primary tcp-btn-sm">
                                                    <span class="dashicons dashicons-saved"></span>
                                                    <?php _e('Speichern', 'theme-course-pro'); ?>
                                                </button>
                                                <span class="tcp-timestamp-btn">
                                                    <span class="dashicons dashicons-clock"></span>
                                                    <?php _e('Zeitstempel hinzufügen', 'theme-course-pro'); ?>
                                                </span>
                                            </div>
                                        </form>
                                        <div class="tcp-notes-list" id="tcp-notes-list">
                                            <!-- Notes loaded via AJAX -->
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="tcp-login-notice">
                                        <p><?php _e('Bitte melde dich an, um Notizen zu erstellen.', 'theme-course-pro'); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Resources Tab -->
                            <div class="tcp-player-tab-content" id="tab-resources">
                                <?php if ($current_lesson): ?>
                                    <?php echo $this->render_lesson_resources($current_lesson->ID); ?>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Q&A Tab -->
                            <div class="tcp-player-tab-content" id="tab-qa">
                                <div class="tcp-qa-section">
                                    <?php if ($user_id): ?>
                                        <form class="tcp-question-form">
                                            <textarea placeholder="<?php esc_attr_e('Stelle eine Frage zu dieser Lektion...', 'theme-course-pro'); ?>" rows="3"></textarea>
                                            <button type="submit" class="tcp-btn tcp-btn-primary tcp-btn-sm">
                                                <?php _e('Frage stellen', 'theme-course-pro'); ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <div class="tcp-qa-list">
                                        <?php echo $this->render_lesson_qa($current_lesson ? $current_lesson->ID : 0); ?>
                                    </div>
                                </div>
                            </div>
                            
                        </div>
                        
                    </div>
                </main>
                
            </div>
            
            <!-- Navigation Footer -->
            <footer class="tcp-player-footer">
                <div class="tcp-nav-buttons">
                    <button class="tcp-prev-lesson" id="tcp-prev-lesson" disabled>
                        <span class="dashicons dashicons-arrow-left-alt2"></span>
                        <?php _e('Vorherige', 'theme-course-pro'); ?>
                    </button>
                    <?php if ($user_id && $is_enrolled): ?>
                        <button class="tcp-complete-btn" id="tcp-complete-btn">
                            <span class="dashicons dashicons-yes"></span>
                            <?php _e('Lektion abschließen', 'theme-course-pro'); ?>
                        </button>
                    <?php endif; ?>
                    <button class="tcp-next-lesson" id="tcp-next-lesson">
                        <?php _e('Nächste', 'theme-course-pro'); ?>
                        <span class="dashicons dashicons-arrow-right-alt2"></span>
                    </button>
                </div>
            </footer>
            
        </div>
        
        <?php if (!$is_enrolled && $user_id): ?>
            <!-- Enrollment CTA Overlay -->
            <div class="tcp-enrollment-overlay" id="tcp-enrollment-overlay" style="display: none;">
                <div class="tcp-enrollment-modal">
                    <span class="dashicons dashicons-lock"></span>
                    <h3><?php _e('Vollständigen Zugang freischalten', 'theme-course-pro'); ?></h3>
                    <p><?php _e('Schreibe dich in diesen Kurs ein, um alle Lektionen freizuschalten.', 'theme-course-pro'); ?></p>
                    <a href="<?php echo get_permalink($course_id); ?>" class="tcp-btn tcp-btn-primary">
                        <?php _e('Zum Kurs', 'theme-course-pro'); ?>
                    </a>
                </div>
            </div>
        <?php endif; ?>
        
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render lesson content based on type
     */
    private function render_lesson_content($lesson, $is_enrolled = true) {
        $lesson_type = get_post_meta($lesson->ID, '_tcp_lesson_type', true) ?: 'video';
        $free_preview = get_post_meta($lesson->ID, '_tcp_lesson_is_preview', true);
        
        // Check access
        if (!$is_enrolled && !$free_preview) {
            return $this->render_locked_content();
        }
        
        ob_start();
        
        switch ($lesson_type) {
            case 'video':
                echo $this->render_video_content($lesson);
                break;
            case 'text':
                echo $this->render_text_content($lesson);
                break;
            case 'quiz':
                echo $this->render_quiz_content($lesson);
                break;
            case 'assignment':
                echo $this->render_assignment_content($lesson);
                break;
            default:
                echo $this->render_text_content($lesson);
        }
        
        return ob_get_clean();
    }
    
    /**
     * Render video content
     */
    private function render_video_content($lesson) {
        // Prüfe zuerst die Video-ID für selbst gehostete Videos
        $video_id = get_post_meta($lesson->ID, '_tcp_lesson_video_id', true);
        $video_url = $video_id ? wp_get_attachment_url($video_id) : get_post_meta($lesson->ID, '_tcp_lesson_video_url', true);
        $video_provider = $this->detect_video_provider($video_url);
        
        ob_start();
        ?>
        <div class="tcp-video-wrapper">
            <?php if ($video_url): ?>
                <?php if ($video_provider === 'youtube'): ?>
                    <iframe src="<?php echo esc_url($this->get_youtube_embed_url($video_url)); ?>" 
                            frameborder="0" 
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                            allowfullscreen></iframe>
                <?php elseif ($video_provider === 'vimeo'): ?>
                    <iframe src="<?php echo esc_url($this->get_vimeo_embed_url($video_url)); ?>" 
                            frameborder="0" 
                            allow="autoplay; fullscreen; picture-in-picture" 
                            allowfullscreen></iframe>
                <?php else: ?>
                    <video controls>
                        <source src="<?php echo esc_url($video_url); ?>" type="video/mp4">
                        <?php _e('Dein Browser unterstützt das Video-Tag nicht.', 'theme-course-pro'); ?>
                    </video>
                <?php endif; ?>
            <?php else: ?>
                <div class="tcp-video-placeholder">
                    <span class="dashicons dashicons-video-alt3"></span>
                    <p><?php _e('Kein Video verfügbar', 'theme-course-pro'); ?></p>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render text content
     */
    private function render_text_content($lesson) {
        ob_start();
        ?>
        <div class="tcp-text-content">
            <div class="tcp-text-content-inner">
                <?php echo apply_filters('the_content', $lesson->post_content); ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render quiz content
     */
    private function render_quiz_content($lesson) {
        $quiz_id = get_post_meta($lesson->ID, '_tcp_quiz_id', true);
        
        ob_start();
        ?>
        <div class="tcp-quiz-wrapper">
            <?php if ($quiz_id): ?>
                <?php echo do_shortcode('[tcp_quiz id="' . intval($quiz_id) . '"]'); ?>
            <?php else: ?>
                <div class="tcp-quiz-placeholder">
                    <span class="dashicons dashicons-editor-help"></span>
                    <p><?php _e('Kein Quiz zugewiesen', 'theme-course-pro'); ?></p>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render assignment content
     */
    private function render_assignment_content($lesson) {
        $user_id = get_current_user_id();
        $course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;
        
        // Prüfe ob bereits eine Einreichung existiert
        global $wpdb;
        $existing_submission = null;
        if ($user_id) {
            $table = $wpdb->prefix . 'tcp_assignment_submissions';
            $existing_submission = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$table} WHERE user_id = %d AND lesson_id = %d ORDER BY submitted_at DESC LIMIT 1",
                $user_id, $lesson->ID
            ));
        }
        
        ob_start();
        ?>
        <div class="tcp-assignment-wrapper">
            <div class="tcp-assignment-header">
                <span class="dashicons dashicons-clipboard"></span>
                <h3><?php _e('Aufgabe', 'theme-course-pro'); ?></h3>
            </div>
            <div class="tcp-assignment-content">
                <?php echo apply_filters('the_content', $lesson->post_content); ?>
            </div>
            
            <?php if ($existing_submission && in_array($existing_submission->status, array('graded', 'approved'))): ?>
                <!-- Bewertete Einreichung anzeigen -->
                <div class="tcp-assignment-result">
                    <h4><?php _e('Deine Bewertung', 'theme-course-pro'); ?></h4>
                    <div class="tcp-grade-display">
                        <span class="tcp-grade"><?php echo number_format($existing_submission->grade, 0); ?>%</span>
                        <span class="tcp-grade-label"><?php echo $existing_submission->grade >= 60 ? __('Bestanden', 'theme-course-pro') : __('Nicht bestanden', 'theme-course-pro'); ?></span>
                    </div>
                    <?php if ($existing_submission->feedback): ?>
                        <div class="tcp-instructor-feedback">
                            <strong><?php _e('Feedback:', 'theme-course-pro'); ?></strong>
                            <?php echo wpautop(esc_html($existing_submission->feedback)); ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php elseif ($existing_submission && $existing_submission->status === 'submitted'): ?>
                <!-- Eingereicht, warte auf Bewertung -->
                <div class="tcp-assignment-pending">
                    <span class="dashicons dashicons-clock"></span>
                    <p><?php _e('Deine Aufgabe wurde eingereicht und wartet auf Bewertung.', 'theme-course-pro'); ?></p>
                    <small><?php printf(__('Eingereicht am: %s', 'theme-course-pro'), date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($existing_submission->submitted_at))); ?></small>
                </div>
            <?php endif; ?>
            
            <div class="tcp-assignment-submission">
                <h4><?php echo $existing_submission ? __('Erneut einreichen', 'theme-course-pro') : __('Deine Einreichung', 'theme-course-pro'); ?></h4>
                <form class="tcp-assignment-form" enctype="multipart/form-data">
                    <input type="hidden" name="lesson_id" value="<?php echo esc_attr($lesson->ID); ?>">
                    <input type="hidden" name="course_id" value="<?php echo esc_attr($course_id); ?>">
                    <textarea name="content" placeholder="<?php esc_attr_e('Schreibe deine Lösung hier...', 'theme-course-pro'); ?>" rows="6"><?php echo $existing_submission ? esc_textarea($existing_submission->content) : ''; ?></textarea>
                    <div class="tcp-assignment-upload">
                        <input type="file" name="assignment_file" id="tcp-assignment-file-<?php echo $lesson->ID; ?>" accept=".pdf,.doc,.docx,.zip,.txt,.png,.jpg,.jpeg">
                        <label for="tcp-assignment-file-<?php echo $lesson->ID; ?>">
                            <span class="dashicons dashicons-upload"></span>
                            <?php _e('Datei hochladen (max. 10MB)', 'theme-course-pro'); ?>
                        </label>
                        <?php if ($existing_submission && $existing_submission->file_name): ?>
                            <p class="tcp-existing-file">
                                <span class="dashicons dashicons-paperclip"></span>
                                <?php printf(__('Aktuelle Datei: %s', 'theme-course-pro'), esc_html($existing_submission->file_name)); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                    <button type="submit" class="tcp-btn tcp-btn-primary tcp-submit-assignment-btn">
                        <?php echo $existing_submission ? __('Erneut einreichen', 'theme-course-pro') : __('Aufgabe einreichen', 'theme-course-pro'); ?>
                    </button>
                </form>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render locked content
     */
    private function render_locked_content() {
        ob_start();
        ?>
        <div class="tcp-locked-content">
            <span class="dashicons dashicons-lock"></span>
            <h3><?php _e('Diese Lektion ist gesperrt', 'theme-course-pro'); ?></h3>
            <p><?php _e('Schreibe dich in den Kurs ein, um diese Lektion freizuschalten.', 'theme-course-pro'); ?></p>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render lesson info bar
     */
    private function render_lesson_info($lesson, $course_id, $user_id) {
        $duration = get_post_meta($lesson->ID, '_tcp_lesson_duration', true);
        $is_bookmarked = $user_id ? $this->is_lesson_bookmarked($user_id, $lesson->ID) : false;
        
        ob_start();
        ?>
        <div class="tcp-lesson-info-left">
            <h2 class="tcp-current-lesson-title"><?php echo esc_html($lesson->post_title); ?></h2>
            <?php if ($duration): ?>
                <span class="tcp-lesson-duration">
                    <span class="dashicons dashicons-clock"></span>
                    <?php echo esc_html($duration); ?>
                </span>
            <?php endif; ?>
        </div>
        <div class="tcp-lesson-info-right">
            <?php if ($user_id): ?>
                <button class="tcp-action-btn tcp-bookmark-btn <?php echo $is_bookmarked ? 'active' : ''; ?>" 
                        data-lesson-id="<?php echo $lesson->ID; ?>"
                        title="<?php esc_attr_e('Lesezeichen', 'theme-course-pro'); ?>">
                    <span class="dashicons dashicons-<?php echo $is_bookmarked ? 'star-filled' : 'star-empty'; ?>"></span>
                </button>
            <?php endif; ?>
            <button class="tcp-action-btn" id="tcp-fullscreen-btn" title="<?php esc_attr_e('Vollbild', 'theme-course-pro'); ?>">
                <span class="dashicons dashicons-fullscreen-alt"></span>
            </button>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render lesson resources
     */
    private function render_lesson_resources($lesson_id) {
        $resources = get_post_meta($lesson_id, '_tcp_resources', true);
        
        ob_start();
        
        if (empty($resources) || !is_array($resources)) {
            ?>
            <div class="tcp-empty-resources">
                <span class="dashicons dashicons-media-document"></span>
                <p><?php _e('Keine Ressourcen für diese Lektion verfügbar.', 'theme-course-pro'); ?></p>
            </div>
            <?php
        } else {
            ?>
            <div class="tcp-resources-list">
                <?php foreach ($resources as $resource): ?>
                    <div class="tcp-resource-item">
                        <span class="tcp-resource-icon">
                            <?php echo $this->get_file_icon($resource['type'] ?? 'file'); ?>
                        </span>
                        <div class="tcp-resource-info">
                            <span class="tcp-resource-name"><?php echo esc_html($resource['name']); ?></span>
                            <span class="tcp-resource-size"><?php echo esc_html($resource['size'] ?? ''); ?></span>
                        </div>
                        <a href="<?php echo esc_url($resource['url']); ?>" class="tcp-btn tcp-btn-sm tcp-btn-outline" download>
                            <span class="dashicons dashicons-download"></span>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php
        }
        
        return ob_get_clean();
    }
    
    /**
     * Render lesson Q&A
     */
    private function render_lesson_qa($lesson_id) {
        if (!$lesson_id) {
            return '<p class="tcp-no-qa">' . __('Wähle eine Lektion, um Fragen zu sehen.', 'theme-course-pro') . '</p>';
        }
        
        $questions = get_comments(array(
            'post_id' => $lesson_id,
            'type' => 'tcp_question',
            'status' => 'approve',
            'parent' => 0
        ));
        
        ob_start();
        
        if (empty($questions)) {
            ?>
            <p class="tcp-no-qa"><?php _e('Noch keine Fragen. Sei der Erste!', 'theme-course-pro'); ?></p>
            <?php
        } else {
            foreach ($questions as $question) {
                ?>
                <div class="tcp-qa-item">
                    <div class="tcp-qa-header">
                        <?php echo get_avatar($question->user_id, 32); ?>
                        <div class="tcp-qa-meta">
                            <span class="tcp-qa-author"><?php echo esc_html($question->comment_author); ?></span>
                            <span class="tcp-qa-date"><?php echo human_time_diff(strtotime($question->comment_date)); ?> <?php _e('her', 'theme-course-pro'); ?></span>
                        </div>
                    </div>
                    <div class="tcp-qa-content">
                        <?php echo wpautop(esc_html($question->comment_content)); ?>
                    </div>
                    <?php
                    // Get answers
                    $answers = get_comments(array(
                        'parent' => $question->comment_ID,
                        'status' => 'approve'
                    ));
                    if (!empty($answers)) {
                        ?>
                        <div class="tcp-qa-answers">
                            <?php foreach ($answers as $answer): ?>
                                <div class="tcp-qa-answer">
                                    <?php echo get_avatar($answer->user_id, 24); ?>
                                    <div class="tcp-qa-answer-content">
                                        <span class="tcp-qa-author"><?php echo esc_html($answer->comment_author); ?></span>
                                        <?php echo wpautop(esc_html($answer->comment_content)); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php
                    }
                    ?>
                </div>
                <?php
            }
        }
        
        return ob_get_clean();
    }
    
    /**
     * Render login required
     */
    private function render_login_required() {
        ob_start();
        ?>
        <div class="tcp-login-required-box">
            <span class="tcp-login-icon"><?php echo TCP_Icons::get( 'lock', 48 ); ?></span>
            <h2><?php _e('Anmeldung erforderlich', 'theme-course-pro'); ?></h2>
            <p><?php _e('Bitte melde dich an, um auf den Kurs zuzugreifen.', 'theme-course-pro'); ?></p>
            <div class="tcp-login-buttons">
                <a href="<?php echo wp_login_url(get_permalink()); ?>" class="tcp-btn tcp-btn-primary">
                    <?php _e('Anmelden', 'theme-course-pro'); ?>
                </a>
                <a href="<?php echo wp_registration_url(); ?>" class="tcp-btn tcp-btn-outline">
                    <?php _e('Registrieren', 'theme-course-pro'); ?>
                </a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Get course curriculum
     */
    private function get_course_curriculum($course_id) {
        $curriculum = array();
        
        // Get sections
        $sections = get_posts(array(
            'post_type' => 'tcp_section',
            'post_parent' => $course_id,
            'posts_per_page' => -1,
            'orderby' => 'menu_order',
            'order' => 'ASC'
        ));
        
        // If no sections, get lessons directly
        if (empty($sections)) {
            $lessons = get_posts(array(
                'post_type' => 'tcp_lesson',
                'meta_key' => '_tcp_lesson_course_id',
                'meta_value' => $course_id,
                'posts_per_page' => -1,
                'orderby' => 'menu_order',
                'order' => 'ASC'
            ));
            
            if (!empty($lessons)) {
                $curriculum[] = array(
                    'title' => __('Kursinhalt', 'theme-course-pro'),
                    'lessons' => array_map(array($this, 'format_lesson_data'), $lessons)
                );
            }
        } else {
            foreach ($sections as $section) {
                $lessons = get_posts(array(
                    'post_type' => 'tcp_lesson',
                    'meta_key' => '_tcp_section_id',
                    'meta_value' => $section->ID,
                    'posts_per_page' => -1,
                    'orderby' => 'menu_order',
                    'order' => 'ASC'
                ));
                
                $curriculum[] = array(
                    'title' => $section->post_title,
                    'lessons' => array_map(array($this, 'format_lesson_data'), $lessons)
                );
            }
        }
        
        return $curriculum;
    }
    
    /**
     * Format lesson data
     */
    private function format_lesson_data($lesson) {
        return array(
            'id' => $lesson->ID,
            'title' => $lesson->post_title,
            'type' => get_post_meta($lesson->ID, '_tcp_lesson_type', true) ?: 'video',
            'duration' => get_post_meta($lesson->ID, '_tcp_lesson_duration', true) ?: '',
            'free_preview' => (bool) get_post_meta($lesson->ID, '_tcp_lesson_is_preview', true)
        );
    }
    
    /**
     * Get user progress
     */
    private function get_user_progress($user_id, $course_id) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'tcp_progress';
        
        $completed = $wpdb->get_col($wpdb->prepare(
            "SELECT lesson_id FROM {$table} WHERE user_id = %d AND course_id = %d AND status = 'completed'",
            $user_id, $course_id
        ));
        
        // Calculate percentage
        $total_lessons = $this->count_course_lessons($course_id);
        $percentage = $total_lessons > 0 ? round((count($completed) / $total_lessons) * 100) : 0;
        
        return array(
            'completed_lessons' => $completed,
            'percentage' => $percentage
        );
    }
    
    /**
     * Count course lessons
     */
    private function count_course_lessons($course_id) {
        return (int) get_posts(array(
            'post_type' => 'tcp_lesson',
            'meta_key' => '_tcp_lesson_course_id',
            'meta_value' => $course_id,
            'posts_per_page' => -1,
            'fields' => 'ids'
        ));
    }
    
    /**
     * Count total lessons in curriculum
     */
    private function count_total_lessons($curriculum) {
        $count = 0;
        foreach ($curriculum as $section) {
            $count += count($section['lessons']);
        }
        return $count;
    }
    
    /**
     * Check if user is enrolled
     */
    private function is_user_enrolled($user_id, $course_id) {
        if (!$user_id) return false;
        
        global $wpdb;
        $table = $wpdb->prefix . 'tcp_enrollments';
        
        return (bool) $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table} WHERE user_id = %d AND course_id = %d AND status = 'active'",
            $user_id, $course_id
        ));
    }
    
    /**
     * Check if lesson is bookmarked
     */
    private function is_lesson_bookmarked($user_id, $lesson_id) {
        global $wpdb;
        $table = $wpdb->prefix . 'tcp_bookmarks';
        
        return (bool) $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table} WHERE user_id = %d AND lesson_id = %d",
            $user_id, $lesson_id
        ));
    }
    
    /**
     * Get lesson type icon
     */
    private function get_lesson_type_icon($type) {
        $icons = array(
            'video' => '<span class="dashicons dashicons-video-alt3"></span>',
            'text' => '<span class="dashicons dashicons-media-document"></span>',
            'quiz' => '<span class="dashicons dashicons-editor-help"></span>',
            'assignment' => '<span class="dashicons dashicons-clipboard"></span>'
        );
        
        return $icons[$type] ?? $icons['video'];
    }
    
    /**
     * Get quiz attached to a lesson
     * Sucht in beide Richtungen: Quiz → Lektion und Lektion → Quiz
     */
    private function get_lesson_quiz($lesson_id) {
        // Methode 1: Quiz direkt in der Lektion gespeichert
        $quiz_id = get_post_meta($lesson_id, '_tcp_quiz_id', true);
        if ($quiz_id) {
            return intval($quiz_id);
        }
        
        // Methode 2: Quiz hat Lektion als Referenz
        $quizzes = get_posts(array(
            'post_type' => 'tcp_quiz',
            'posts_per_page' => 1,
            'meta_query' => array(
                array(
                    'key' => '_tcp_quiz_lesson_id',
                    'value' => $lesson_id,
                    'compare' => '='
                )
            ),
            'fields' => 'ids'
        ));
        
        if (!empty($quizzes)) {
            return $quizzes[0];
        }
        
        return null;
    }
    
    /**
     * Get file icon
     */
    private function get_file_icon($type) {
        $icons = array(
            'pdf' => '<span class="dashicons dashicons-pdf"></span>',
            'doc' => '<span class="dashicons dashicons-media-document"></span>',
            'zip' => '<span class="dashicons dashicons-media-archive"></span>',
            'image' => '<span class="dashicons dashicons-format-image"></span>',
            'video' => '<span class="dashicons dashicons-video-alt3"></span>',
            'file' => '<span class="dashicons dashicons-media-default"></span>'
        );
        
        return $icons[$type] ?? $icons['file'];
    }
    
    /**
     * Detect video provider
     */
    private function detect_video_provider($url) {
        if (strpos($url, 'youtube.com') !== false || strpos($url, 'youtu.be') !== false) {
            return 'youtube';
        }
        if (strpos($url, 'vimeo.com') !== false) {
            return 'vimeo';
        }
        return 'self';
    }
    
    /**
     * Get YouTube embed URL
     */
    private function get_youtube_embed_url($url) {
        preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&\?]+)/', $url, $matches);
        $video_id = $matches[1] ?? '';
        return 'https://www.youtube.com/embed/' . $video_id . '?rel=0&modestbranding=1';
    }
    
    /**
     * Get Vimeo embed URL
     */
    private function get_vimeo_embed_url($url) {
        preg_match('/vimeo\.com\/(\d+)/', $url, $matches);
        $video_id = $matches[1] ?? '';
        return 'https://player.vimeo.com/video/' . $video_id;
    }
    
    /**
     * Enqueue player assets
     */
    private function enqueue_player_assets() {
        wp_enqueue_style(
            'tcp-course-player',
            TCP_PLUGIN_URL . 'public/css/course-player.css',
            array(),
            TCP_VERSION
        );
        
        wp_enqueue_script(
            'tcp-course-player',
            TCP_PLUGIN_URL . 'public/js/course-player.js',
            array('jquery'),
            TCP_VERSION,
            true
        );
        
        wp_localize_script('tcp-course-player', 'tcpPlayer', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('tcp_player_nonce'),
            'strings' => array(
                'complete' => __('Lektion abgeschlossen!', 'theme-course-pro'),
                'saved' => __('Gespeichert', 'theme-course-pro'),
                'error' => __('Ein Fehler ist aufgetreten', 'theme-course-pro'),
                'confirmLeave' => __('Du hast ungespeicherte Änderungen. Möchtest du wirklich gehen?', 'theme-course-pro')
            )
        ));
    }
    
    /**
     * AJAX: Get lesson content
     */
    public function ajax_get_lesson_content() {
        check_ajax_referer('tcp_player_nonce', 'nonce');
        
        $lesson_id = intval($_POST['lesson_id'] ?? 0);
        $course_id = intval($_POST['course_id'] ?? 0);
        
        if (!$lesson_id) {
            wp_send_json_error(array('message' => __('Ungültige Lektion', 'theme-course-pro')));
        }
        
        $lesson = get_post($lesson_id);
        if (!$lesson) {
            wp_send_json_error(array('message' => __('Lektion nicht gefunden', 'theme-course-pro')));
        }
        
        $user_id = get_current_user_id();
        $is_enrolled = $this->is_user_enrolled($user_id, $course_id);
        
        // Quiz für diese Lektion abrufen
        $quiz_html = '';
        if ($is_enrolled) {
            $attached_quiz = $this->get_lesson_quiz($lesson_id);
            if ($attached_quiz) {
                $quiz_html = '<div class="tcp-lesson-quiz-section" id="tcp-lesson-quiz">';
                $quiz_html .= '<div class="tcp-quiz-divider">';
                $quiz_html .= '<span class="dashicons dashicons-awards"></span>';
                $quiz_html .= __('Quiz zu dieser Lektion', 'theme-course-pro');
                $quiz_html .= '</div>';
                $quiz_html .= do_shortcode('[tcp_quiz id="' . intval($attached_quiz) . '"]');
                $quiz_html .= '</div>';
            }
        }
        
        wp_send_json_success(array(
            'content' => $this->render_lesson_content($lesson, $is_enrolled),
            'info' => $this->render_lesson_info($lesson, $course_id, $user_id),
            'description' => wpautop($lesson->post_content),
            'resources' => $this->render_lesson_resources($lesson_id),
            'qa' => $this->render_lesson_qa($lesson_id),
            'title' => $lesson->post_title,
            'quiz' => $quiz_html
        ));
    }
    
    /**
     * AJAX: Save progress
     */
    public function ajax_save_progress() {
        check_ajax_referer('tcp_player_nonce', 'nonce');
        
        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error(array('message' => __('Nicht angemeldet', 'theme-course-pro')));
        }
        
        $lesson_id = intval($_POST['lesson_id'] ?? 0);
        $course_id = intval($_POST['course_id'] ?? 0);
        $progress = floatval($_POST['progress'] ?? 0);
        
        global $wpdb;
        $table = $wpdb->prefix . 'tcp_progress';
        
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE user_id = %d AND lesson_id = %d",
            $user_id, $lesson_id
        ));
        
        if ($existing) {
            $wpdb->update(
                $table,
                array(
                    'progress' => $progress,
                    'updated_at' => current_time('mysql')
                ),
                array('id' => $existing->id)
            );
        } else {
            $wpdb->insert($table, array(
                'user_id' => $user_id,
                'course_id' => $course_id,
                'lesson_id' => $lesson_id,
                'progress' => $progress,
                'status' => 'in_progress',
                'created_at' => current_time('mysql')
            ));
        }
        
        wp_send_json_success();
    }
    
    /**
     * AJAX: Complete lesson
     */
    public function ajax_complete_lesson() {
        check_ajax_referer('tcp_player_nonce', 'nonce');
        
        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error(array('message' => __('Nicht angemeldet', 'theme-course-pro')));
        }
        
        $lesson_id = intval($_POST['lesson_id'] ?? 0);
        $course_id = intval($_POST['course_id'] ?? 0);
        
        global $wpdb;
        $table = $wpdb->prefix . 'tcp_progress';
        
        // Update or insert completion
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE user_id = %d AND lesson_id = %d",
            $user_id, $lesson_id
        ));
        
        if ($existing) {
            $wpdb->update(
                $table,
                array(
                    'progress' => 100,
                    'status' => 'completed',
                    'completed_at' => current_time('mysql'),
                    'updated_at' => current_time('mysql')
                ),
                array('id' => $existing->id)
            );
        } else {
            $wpdb->insert($table, array(
                'user_id' => $user_id,
                'course_id' => $course_id,
                'lesson_id' => $lesson_id,
                'progress' => 100,
                'status' => 'completed',
                'completed_at' => current_time('mysql'),
                'created_at' => current_time('mysql')
            ));
        }
        
        // Award points
        do_action('tcp_lesson_completed', $user_id, $lesson_id, $course_id);
        
        // Check if course is complete
        $progress = $this->get_user_progress($user_id, $course_id);
        $course_complete = $progress['percentage'] >= 100;
        
        if ($course_complete) {
            do_action('tcp_course_completed', $user_id, $course_id);
        }
        
        wp_send_json_success(array(
            'progress' => $progress,
            'course_complete' => $course_complete
        ));
    }
    
    /**
     * AJAX: Save note
     */
    public function ajax_save_note() {
        check_ajax_referer('tcp_player_nonce', 'nonce');
        
        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error(array('message' => __('Nicht angemeldet', 'theme-course-pro')));
        }
        
        $lesson_id = intval($_POST['lesson_id'] ?? 0);
        $course_id = intval($_POST['course_id'] ?? 0);
        $content = sanitize_textarea_field($_POST['content'] ?? '');
        $timestamp = sanitize_text_field($_POST['timestamp'] ?? '');
        
        if (empty($content)) {
            wp_send_json_error(array('message' => __('Notiz darf nicht leer sein', 'theme-course-pro')));
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'tcp_notes';
        
        $wpdb->insert($table, array(
            'user_id' => $user_id,
            'course_id' => $course_id,
            'lesson_id' => $lesson_id,
            'content' => $content,
            'timestamp' => $timestamp,
            'created_at' => current_time('mysql')
        ));
        
        wp_send_json_success(array(
            'id' => $wpdb->insert_id,
            'message' => __('Notiz gespeichert', 'theme-course-pro')
        ));
    }
    
    /**
     * AJAX: Get lesson notes
     */
    public function ajax_get_lesson_notes() {
        check_ajax_referer('tcp_player_nonce', 'nonce');
        
        $user_id = get_current_user_id();
        $lesson_id = intval($_POST['lesson_id'] ?? 0);
        
        if (!$user_id || !$lesson_id) {
            wp_send_json_error();
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'tcp_notes';
        
        $notes = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table} WHERE user_id = %d AND lesson_id = %d ORDER BY created_at DESC",
            $user_id, $lesson_id
        ));
        
        ob_start();
        
        if (empty($notes)) {
            ?>
            <p class="tcp-no-notes"><?php _e('Noch keine Notizen für diese Lektion.', 'theme-course-pro'); ?></p>
            <?php
        } else {
            foreach ($notes as $note) {
                ?>
                <div class="tcp-note-item" data-id="<?php echo $note->id; ?>">
                    <?php if ($note->timestamp): ?>
                        <span class="tcp-note-timestamp"><?php echo esc_html($note->timestamp); ?></span>
                    <?php endif; ?>
                    <div class="tcp-note-text"><?php echo wpautop(esc_html($note->content)); ?></div>
                    <div class="tcp-note-meta">
                        <span class="tcp-note-date"><?php echo date_i18n(get_option('date_format'), strtotime($note->created_at)); ?></span>
                        <button class="tcp-delete-note" data-id="<?php echo $note->id; ?>">
                            <span class="dashicons dashicons-trash"></span>
                        </button>
                    </div>
                </div>
                <?php
            }
        }
        
        wp_send_json_success(array('html' => ob_get_clean()));
    }
    
    /**
     * AJAX: Toggle bookmark
     */
    public function ajax_toggle_bookmark() {
        check_ajax_referer('tcp_player_nonce', 'nonce');
        
        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error(array('message' => __('Nicht angemeldet', 'theme-course-pro')));
        }
        
        $lesson_id = intval($_POST['lesson_id'] ?? 0);
        
        global $wpdb;
        $table = $wpdb->prefix . 'tcp_bookmarks';
        
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table} WHERE user_id = %d AND lesson_id = %d",
            $user_id, $lesson_id
        ));
        
        if ($existing) {
            $wpdb->delete($table, array('id' => $existing));
            $bookmarked = false;
        } else {
            $wpdb->insert($table, array(
                'user_id' => $user_id,
                'lesson_id' => $lesson_id,
                'created_at' => current_time('mysql')
            ));
            $bookmarked = true;
        }
        
        wp_send_json_success(array('bookmarked' => $bookmarked));
    }
    
    /**
     * AJAX: Delete note
     */
    public function ajax_delete_note() {
        check_ajax_referer('tcp_player_nonce', 'nonce');
        
        $user_id = get_current_user_id();
        $note_id = intval($_POST['note_id'] ?? 0);
        
        if (!$user_id || !$note_id) {
            wp_send_json_error(array('message' => __('Ungültige Anfrage', 'theme-course-pro')));
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'tcp_notes';
        
        // Sicherstellen, dass die Notiz dem Benutzer gehört
        $note = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE id = %d AND user_id = %d",
            $note_id, $user_id
        ));
        
        if (!$note) {
            wp_send_json_error(array('message' => __('Notiz nicht gefunden', 'theme-course-pro')));
        }
        
        $wpdb->delete($table, array('id' => $note_id, 'user_id' => $user_id));
        
        wp_send_json_success(array('message' => __('Notiz gelöscht', 'theme-course-pro')));
    }
    
    /**
     * AJAX: Submit Q&A question
     */
    public function ajax_submit_question() {
        check_ajax_referer('tcp_player_nonce', 'nonce');
        
        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error(array('message' => __('Bitte melde dich an', 'theme-course-pro')));
        }
        
        $lesson_id = intval($_POST['lesson_id'] ?? 0);
        $course_id = intval($_POST['course_id'] ?? 0);
        $question = sanitize_textarea_field($_POST['question'] ?? '');
        
        if (!$lesson_id || !$course_id || empty($question)) {
            wp_send_json_error(array('message' => __('Bitte gib eine Frage ein', 'theme-course-pro')));
        }
        
        // Frage als Kommentar zur Lektion speichern
        $comment_data = array(
            'comment_post_ID' => $lesson_id,
            'comment_author' => wp_get_current_user()->display_name,
            'comment_author_email' => wp_get_current_user()->user_email,
            'comment_content' => $question,
            'comment_type' => 'tcp_question',
            'comment_parent' => 0,
            'user_id' => $user_id,
            'comment_approved' => 1
        );
        
        $comment_id = wp_insert_comment($comment_data);
        
        if ($comment_id) {
            // Meta-Daten hinzufügen
            add_comment_meta($comment_id, '_tcp_course_id', $course_id);
            add_comment_meta($comment_id, '_tcp_is_question', true);
            
            // Optional: Instruktor benachrichtigen
            $course_author = get_post_field('post_author', $course_id);
            if ($course_author && $course_author != $user_id) {
                $this->notify_instructor_new_question($course_author, $course_id, $lesson_id, $question);
            }
            
            wp_send_json_success(array(
                'message' => __('Deine Frage wurde gestellt', 'theme-course-pro'),
                'comment_id' => $comment_id
            ));
        } else {
            wp_send_json_error(array('message' => __('Fehler beim Speichern der Frage', 'theme-course-pro')));
        }
    }
    
    /**
     * Notify instructor about new question
     */
    private function notify_instructor_new_question($instructor_id, $course_id, $lesson_id, $question) {
        $instructor = get_userdata($instructor_id);
        if (!$instructor || !$instructor->user_email) {
            return;
        }
        
        $course_title = get_the_title($course_id);
        $lesson_title = get_the_title($lesson_id);
        $student = wp_get_current_user();
        
        $subject = sprintf(
            __('[%s] Neue Frage zu: %s', 'theme-course-pro'),
            get_bloginfo('name'),
            $lesson_title
        );
        
        $message = sprintf(
            __("%s hat eine Frage zu deinem Kurs gestellt:\n\nKurs: %s\nLektion: %s\n\nFrage:\n%s\n\nAntworten: %s", 'theme-course-pro'),
            $student->display_name,
            $course_title,
            $lesson_title,
            $question,
            admin_url('edit-comments.php?comment_type=tcp_question')
        );
        
        wp_mail($instructor->user_email, $subject, $message);
    }
    
    /**
     * AJAX: Submit assignment
     */
    public function ajax_submit_assignment() {
        check_ajax_referer('tcp_player_nonce', 'nonce');
        
        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error(array('message' => __('Bitte melde dich an', 'theme-course-pro')));
        }
        
        $lesson_id = intval($_POST['lesson_id'] ?? 0);
        $course_id = intval($_POST['course_id'] ?? 0);
        $content = sanitize_textarea_field($_POST['content'] ?? '');
        
        if (!$lesson_id || !$course_id) {
            wp_send_json_error(array('message' => __('Ungültige Anfrage', 'theme-course-pro')));
        }
        
        if (empty($content) && empty($_FILES['assignment_file'])) {
            wp_send_json_error(array('message' => __('Bitte gib eine Lösung ein oder lade eine Datei hoch', 'theme-course-pro')));
        }
        
        global $wpdb;
        $table = $wpdb->prefix . 'tcp_assignment_submissions';
        
        // Prüfe ob bereits eine Einreichung existiert
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table} WHERE user_id = %d AND lesson_id = %d",
            $user_id, $lesson_id
        ));
        
        $file_url = null;
        $file_name = null;
        
        // Datei-Upload verarbeiten
        if (!empty($_FILES['assignment_file']) && $_FILES['assignment_file']['error'] === UPLOAD_ERR_OK) {
            require_once(ABSPATH . 'wp-admin/includes/file.php');
            require_once(ABSPATH . 'wp-admin/includes/media.php');
            require_once(ABSPATH . 'wp-admin/includes/image.php');
            
            // Erlaubte Dateitypen
            $allowed_types = array('pdf', 'doc', 'docx', 'zip', 'txt', 'png', 'jpg', 'jpeg');
            $file_ext = strtolower(pathinfo($_FILES['assignment_file']['name'], PATHINFO_EXTENSION));
            
            if (!in_array($file_ext, $allowed_types)) {
                wp_send_json_error(array('message' => __('Dateityp nicht erlaubt. Erlaubt: PDF, DOC, DOCX, ZIP, TXT, PNG, JPG', 'theme-course-pro')));
            }
            
            // Maximale Dateigröße: 10MB
            if ($_FILES['assignment_file']['size'] > 10 * 1024 * 1024) {
                wp_send_json_error(array('message' => __('Datei zu groß. Maximum: 10MB', 'theme-course-pro')));
            }
            
            $upload = wp_handle_upload($_FILES['assignment_file'], array('test_form' => false));
            
            if (isset($upload['error'])) {
                wp_send_json_error(array('message' => $upload['error']));
            }
            
            $file_url = $upload['url'];
            $file_name = $_FILES['assignment_file']['name'];
        }
        
        $data = array(
            'user_id' => $user_id,
            'lesson_id' => $lesson_id,
            'course_id' => $course_id,
            'content' => $content,
            'status' => 'submitted'
        );
        
        if ($file_url) {
            $data['file_url'] = $file_url;
            $data['file_name'] = $file_name;
        }
        
        if ($existing) {
            // Update bestehende Einreichung
            $data['updated_at'] = current_time('mysql');
            $data['status'] = 'resubmitted';
            $wpdb->update($table, $data, array('id' => $existing));
            $submission_id = $existing;
        } else {
            // Neue Einreichung
            $data['submitted_at'] = current_time('mysql');
            $wpdb->insert($table, $data);
            $submission_id = $wpdb->insert_id;
        }
        
        if ($submission_id) {
            // Instruktor benachrichtigen
            $course_author = get_post_field('post_author', $course_id);
            if ($course_author && $course_author != $user_id) {
                $this->notify_instructor_assignment($course_author, $course_id, $lesson_id, $user_id);
            }
            
            wp_send_json_success(array(
                'message' => $existing 
                    ? __('Deine Aufgabe wurde aktualisiert', 'theme-course-pro')
                    : __('Deine Aufgabe wurde eingereicht', 'theme-course-pro'),
                'submission_id' => $submission_id
            ));
        } else {
            wp_send_json_error(array('message' => __('Fehler beim Speichern', 'theme-course-pro')));
        }
    }
    
    /**
     * Notify instructor about new assignment submission
     */
    private function notify_instructor_assignment($instructor_id, $course_id, $lesson_id, $student_id) {
        $instructor = get_userdata($instructor_id);
        if (!$instructor || !$instructor->user_email) {
            return;
        }
        
        $student = get_userdata($student_id);
        $course_title = get_the_title($course_id);
        $lesson_title = get_the_title($lesson_id);
        
        $subject = sprintf(
            __('[%s] Neue Aufgaben-Einreichung: %s', 'theme-course-pro'),
            get_bloginfo('name'),
            $lesson_title
        );
        
        $message = sprintf(
            __("%s hat eine Aufgabe eingereicht:\n\nKurs: %s\nLektion: %s\n\nBewerten: %s", 'theme-course-pro'),
            $student->display_name,
            $course_title,
            $lesson_title,
            admin_url('admin.php?page=tcp-students')
        );
        
        wp_mail($instructor->user_email, $subject, $message);
    }
}
