<?php
/**
 * Template: Learning Interface / Course Player
 * 
 * Zeigt den Kurs-Player mit Lektionen, Navigation und Fortschritt
 *
 * @package Theme_Course_Pro
 */

if (!defined('ABSPATH')) {
    exit;
}

// CSS & JS einbinden
wp_enqueue_style(
    'tcp-learn',
    TCP_PLUGIN_URL . 'public/css/tcp-learn.css',
    array('dashicons'),
    defined('TCP_VERSION') ? TCP_VERSION : '1.0.0'
);

wp_enqueue_script(
    'tcp-learn',
    TCP_PLUGIN_URL . 'public/js/tcp-learn.js',
    array('jquery'),
    defined('TCP_VERSION') ? TCP_VERSION : '1.0.0',
    true
);

// Quiz JavaScript einbinden
wp_enqueue_script(
    'tcp-quiz',
    TCP_PLUGIN_URL . 'public/js/tcp-quiz.js',
    array('jquery'),
    defined('TCP_VERSION') ? TCP_VERSION : '1.0.0',
    true
);

wp_localize_script('tcp-learn', 'tcp_learn', array(
    'ajax_url' => admin_url('admin-ajax.php'),
    'nonce'    => wp_create_nonce('tcp_nonce'),
    'strings'  => array(
        'loading'        => __('Laden...', 'theme-course-pro'),
        'lesson_done'    => __('Lektion abgeschlossen!', 'theme-course-pro'),
        'course_done'    => __('Herzlichen Glückwunsch! Du hast den Kurs abgeschlossen!', 'theme-course-pro'),
        'error'          => __('Ein Fehler ist aufgetreten.', 'theme-course-pro'),
        'confirm_leave'  => __('Möchtest du diese Lektion wirklich verlassen?', 'theme-course-pro'),
    ),
));

// Quiz JavaScript Konfiguration
wp_localize_script('tcp-quiz', 'tcp_quiz', array(
    'ajax_url' => admin_url('admin-ajax.php'),
    'nonce'    => wp_create_nonce('tcp_nonce'),
));

get_header();

// Parameter abrufen
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;
$lesson_id = isset($_GET['lesson_id']) ? intval($_GET['lesson_id']) : 0;
$is_preview = isset($_GET['preview']) && $_GET['preview'] == '1';

// Validierung
if (!$course_id) {
    echo '<div class="tcp-learn-error"><p>' . esc_html__('Kein Kurs ausgewählt.', 'theme-course-pro') . '</p></div>';
    get_footer();
    exit;
}

$course = get_post($course_id);
if (!$course || $course->post_type !== 'tcp_course') {
    echo '<div class="tcp-learn-error"><p>' . esc_html__('Kurs nicht gefunden.', 'theme-course-pro') . '</p></div>';
    get_footer();
    exit;
}

// User & Enrollment prüfen
$user_id = get_current_user_id();
$is_logged_in = is_user_logged_in();
$enrollment = null;
$is_enrolled = false;

if ($is_logged_in) {
    $enrollment = TCP_Enrollment::instance()->get_enrollment($user_id, $course_id);
    $is_enrolled = $enrollment && $enrollment->status === 'active';
}

// Wenn nicht eingeschrieben und kein Preview
if (!$is_enrolled && !$is_preview) {
    ?>
    <div class="tcp-learn-access-denied">
        <div class="tcp-access-content">
            <span class="dashicons dashicons-lock"></span>
            <h2><?php esc_html_e('Zugriff verweigert', 'theme-course-pro'); ?></h2>
            <?php if (!$is_logged_in): ?>
                <p><?php esc_html_e('Bitte melde dich an, um auf diesen Kurs zuzugreifen.', 'theme-course-pro'); ?></p>
                <a href="<?php echo esc_url(wp_login_url(add_query_arg(array('course_id' => $course_id), home_url('/learn/')))); ?>" class="tcp-btn tcp-btn-primary">
                    <?php esc_html_e('Anmelden', 'theme-course-pro'); ?>
                </a>
            <?php else: ?>
                <p><?php esc_html_e('Du bist nicht in diesem Kurs eingeschrieben.', 'theme-course-pro'); ?></p>
                <a href="<?php echo esc_url(get_permalink($course_id)); ?>" class="tcp-btn tcp-btn-primary">
                    <?php esc_html_e('Zum Kurs', 'theme-course-pro'); ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
    <?php
    get_footer();
    exit;
}

// Lektionen laden
global $wpdb;

// Erst Sektionen laden
$sections = get_posts(array(
    'post_type'      => 'tcp_section',
    'posts_per_page' => -1,
    'post_status'    => 'publish',
    'meta_query'     => array(
        array(
            'key'   => '_tcp_course_id',
            'value' => $course_id,
        ),
    ),
    'meta_key'       => '_tcp_section_order',
    'orderby'        => 'meta_value_num',
    'order'          => 'ASC',
));

// Lektionen laden - unterstütze beide Meta-Keys für Kompatibilität
$all_lessons = get_posts(array(
    'post_type'      => 'tcp_lesson',
    'posts_per_page' => -1,
    'post_status'    => 'publish',
    'meta_query'     => array(
        'relation' => 'OR',
        array(
            'key'   => '_tcp_course_id',
            'value' => $course_id,
        ),
        array(
            'key'   => '_tcp_lesson_course_id',
            'value' => $course_id,
        ),
    ),
    'meta_key'       => '_tcp_lesson_order',
    'orderby'        => 'meta_value_num',
    'order'          => 'ASC',
));

// Fallback: Wenn keine Sektionen, Lektionen direkt anzeigen
$has_sections = !empty($sections);

// Progress laden
$progress = null;
$completed_lessons = array();
$progress_percent = 0;

if ($is_enrolled) {
    $progress = TCP_Progress::instance()->get_progress($user_id, $course_id);
    if ($progress) {
        $completed_lessons = json_decode($progress->completed_lessons, true);
        if (!is_array($completed_lessons)) {
            $completed_lessons = array();
        }
        $progress_percent = (int) $progress->progress_percent;
    }
}

// Aktuelle Lektion bestimmen
$current_lesson = null;
if ($lesson_id) {
    $current_lesson = get_post($lesson_id);
    if (!$current_lesson || $current_lesson->post_type !== 'tcp_lesson') {
        $current_lesson = null;
    }
}

// Wenn keine Lektion gewählt, erste unabgeschlossene oder erste Lektion nehmen
if (!$current_lesson && !empty($all_lessons)) {
    foreach ($all_lessons as $lesson) {
        if (!in_array($lesson->ID, $completed_lessons)) {
            $current_lesson = $lesson;
            break;
        }
    }
    // Fallback: erste Lektion
    if (!$current_lesson) {
        $current_lesson = $all_lessons[0];
    }
}

// Prev/Next Lektion ermitteln
$prev_lesson = null;
$next_lesson = null;
$lesson_index = -1;

if ($current_lesson && !empty($all_lessons)) {
    foreach ($all_lessons as $index => $lesson) {
        if ($lesson->ID === $current_lesson->ID) {
            $lesson_index = $index;
            break;
        }
    }
    
    if ($lesson_index > 0) {
        $prev_lesson = $all_lessons[$lesson_index - 1];
    }
    if ($lesson_index < count($all_lessons) - 1) {
        $next_lesson = $all_lessons[$lesson_index + 1];
    }
}

// Prüfe Preview-Zugriff
$is_lesson_preview = false;
if ($current_lesson) {
    $is_lesson_preview = get_post_meta($current_lesson->ID, '_tcp_lesson_is_preview', true) == '1' || get_post_meta($current_lesson->ID, '_tcp_is_preview', true) === 'yes';
}

// Wenn Preview-Modus und Lektion ist kein Preview
if ($is_preview && !$is_lesson_preview && !$is_enrolled) {
    ?>
    <div class="tcp-learn-access-denied">
        <div class="tcp-access-content">
            <span class="dashicons dashicons-lock"></span>
            <h2><?php esc_html_e('Diese Lektion ist nicht verfügbar', 'theme-course-pro'); ?></h2>
            <p><?php esc_html_e('Diese Lektion ist nur für eingeschriebene Teilnehmer verfügbar.', 'theme-course-pro'); ?></p>
            <a href="<?php echo esc_url(get_permalink($course_id)); ?>" class="tcp-btn tcp-btn-primary">
                <?php esc_html_e('Kurs ansehen', 'theme-course-pro'); ?>
            </a>
        </div>
    </div>
    <?php
    get_footer();
    exit;
}

// Lektion Metadaten - unterstütze beide Meta-Key-Varianten
$lesson_video = $current_lesson ? (get_post_meta($current_lesson->ID, '_tcp_lesson_video_url', true) ?: get_post_meta($current_lesson->ID, '_tcp_video_url', true)) : '';
$lesson_duration = $current_lesson ? (get_post_meta($current_lesson->ID, '_tcp_lesson_duration', true) ?: get_post_meta($current_lesson->ID, '_tcp_duration', true)) : '';
$lesson_type = $current_lesson ? (get_post_meta($current_lesson->ID, '_tcp_lesson_type', true) ?: get_post_meta($current_lesson->ID, '_tcp_content_type', true)) : 'text';
$lesson_pdf = $current_lesson ? (get_post_meta($current_lesson->ID, '_tcp_lesson_pdf_url', true) ?: get_post_meta($current_lesson->ID, '_tcp_pdf_attachment', true)) : '';
$is_current_completed = $current_lesson ? in_array($current_lesson->ID, $completed_lessons) : false;
?>

<div class="tcp-learn-wrapper" data-course-id="<?php echo esc_attr($course_id); ?>">
    
    <!-- Sidebar Toggle für Mobile -->
    <button class="tcp-sidebar-toggle" aria-label="<?php esc_attr_e('Menü öffnen', 'theme-course-pro'); ?>">
        <span class="dashicons dashicons-menu"></span>
    </button>
    
    <!-- Sidebar: Curriculum -->
    <aside class="tcp-learn-sidebar">
        <div class="tcp-sidebar-header">
            <a href="<?php echo esc_url(get_permalink($course_id)); ?>" class="tcp-back-to-course">
                <span class="dashicons dashicons-arrow-left-alt"></span>
                <?php esc_html_e('Zurück zum Kurs', 'theme-course-pro'); ?>
            </a>
            <h2 class="tcp-course-title-sidebar"><?php echo esc_html($course->post_title); ?></h2>
        </div>
        
        <?php if ($is_enrolled): ?>
        <div class="tcp-progress-sidebar">
            <div class="tcp-progress-info">
                <span class="tcp-progress-label"><?php esc_html_e('Dein Fortschritt', 'theme-course-pro'); ?></span>
                <span class="tcp-progress-value"><?php echo esc_html($progress_percent); ?>%</span>
            </div>
            <div class="tcp-progress-bar-container">
                <div class="tcp-progress-bar" style="width: <?php echo esc_attr($progress_percent); ?>%"></div>
            </div>
        </div>
        <?php endif; ?>
        
        <nav class="tcp-curriculum-nav">
            <?php if ($has_sections): ?>
                <?php foreach ($sections as $section): 
                    $section_lessons = array_filter($all_lessons, function($l) use ($section) {
                        return get_post_meta($l->ID, '_tcp_section_id', true) == $section->ID;
                    });
                    $section_completed = 0;
                    foreach ($section_lessons as $sl) {
                        if (in_array($sl->ID, $completed_lessons)) {
                            $section_completed++;
                        }
                    }
                ?>
                <div class="tcp-nav-section">
                    <div class="tcp-nav-section-header">
                        <span class="tcp-nav-section-title"><?php echo esc_html($section->post_title); ?></span>
                        <span class="tcp-nav-section-progress"><?php echo esc_html($section_completed); ?>/<?php echo count($section_lessons); ?></span>
                    </div>
                    <ul class="tcp-nav-lessons">
                        <?php foreach ($section_lessons as $lesson): 
                            $is_completed = in_array($lesson->ID, $completed_lessons);
                            $is_active = $current_lesson && $lesson->ID === $current_lesson->ID;
                            $can_preview = get_post_meta($lesson->ID, '_tcp_lesson_is_preview', true) == '1' || get_post_meta($lesson->ID, '_tcp_is_preview', true) === 'yes';
                            $lesson_url = add_query_arg(array(
                                'course_id' => $course_id,
                                'lesson_id' => $lesson->ID,
                            ), home_url('/learn/'));
                        ?>
                        <li class="tcp-nav-lesson <?php echo $is_active ? 'active' : ''; ?> <?php echo $is_completed ? 'completed' : ''; ?>">
                            <a href="<?php echo esc_url($lesson_url); ?>">
                                <span class="tcp-lesson-status">
                                    <?php if ($is_completed): ?>
                                        <span class="dashicons dashicons-yes-alt"></span>
                                    <?php elseif ($is_active): ?>
                                        <span class="dashicons dashicons-controls-play"></span>
                                    <?php else: ?>
                                        <span class="dashicons dashicons-marker"></span>
                                    <?php endif; ?>
                                </span>
                                <span class="tcp-lesson-title"><?php echo esc_html($lesson->post_title); ?></span>
                                <?php if ($can_preview && !$is_enrolled): ?>
                                    <span class="tcp-preview-badge"><?php esc_html_e('Vorschau', 'theme-course-pro'); ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Keine Sektionen - Lektionen direkt anzeigen -->
                <ul class="tcp-nav-lessons tcp-nav-lessons-flat">
                    <?php foreach ($all_lessons as $lesson): 
                        $is_completed = in_array($lesson->ID, $completed_lessons);
                        $is_active = $current_lesson && $lesson->ID === $current_lesson->ID;
                        $can_preview = get_post_meta($lesson->ID, '_tcp_lesson_is_preview', true) == '1' || get_post_meta($lesson->ID, '_tcp_is_preview', true) === 'yes';
                        $lesson_url = add_query_arg(array(
                            'course_id' => $course_id,
                            'lesson_id' => $lesson->ID,
                        ), home_url('/learn/'));
                    ?>
                    <li class="tcp-nav-lesson <?php echo $is_active ? 'active' : ''; ?> <?php echo $is_completed ? 'completed' : ''; ?>">
                        <a href="<?php echo esc_url($lesson_url); ?>">
                            <span class="tcp-lesson-status">
                                <?php if ($is_completed): ?>
                                    <span class="dashicons dashicons-yes-alt"></span>
                                <?php elseif ($is_active): ?>
                                    <span class="dashicons dashicons-controls-play"></span>
                                <?php else: ?>
                                    <span class="dashicons dashicons-marker"></span>
                                <?php endif; ?>
                            </span>
                            <span class="tcp-lesson-title"><?php echo esc_html($lesson->post_title); ?></span>
                            <?php if ($can_preview && !$is_enrolled): ?>
                                <span class="tcp-preview-badge"><?php esc_html_e('Vorschau', 'theme-course-pro'); ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </nav>
    </aside>
    
    <!-- Main Content -->
    <main class="tcp-learn-main">
        <?php if ($current_lesson): ?>
            
            <!-- Lesson Header -->
            <header class="tcp-lesson-header">
                <div class="tcp-lesson-meta">
                    <?php if ($lesson_duration): ?>
                        <span class="tcp-lesson-duration">
                            <span class="dashicons dashicons-clock"></span>
                            <?php echo esc_html($lesson_duration); ?>
                        </span>
                    <?php endif; ?>
                    <span class="tcp-lesson-number">
                        <?php printf(
                            esc_html__('Lektion %d von %d', 'theme-course-pro'),
                            $lesson_index + 1,
                            count($all_lessons)
                        ); ?>
                    </span>
                </div>
                <h1 class="tcp-lesson-title-main"><?php echo esc_html($current_lesson->post_title); ?></h1>
            </header>
            
            <!-- Lesson Content -->
            <div class="tcp-lesson-content">
                
                <?php if ($lesson_video): ?>
                    <div class="tcp-lesson-video">
                        <?php 
                        // YouTube/Vimeo embed
                        $embed = wp_oembed_get($lesson_video);
                        if ($embed) {
                            echo '<div class="tcp-video-wrapper">' . $embed . '</div>';
                        } else {
                            // Fallback für direkte Video-URLs
                            echo '<video controls class="tcp-video-player"><source src="' . esc_url($lesson_video) . '"></video>';
                        }
                        ?>
                    </div>
                <?php endif; ?>
                
                <div class="tcp-lesson-text">
                    <?php echo apply_filters('the_content', $current_lesson->post_content); ?>
                </div>
                
                <?php if ($lesson_pdf): 
                    $pdf_url = wp_get_attachment_url($lesson_pdf);
                    $pdf_name = get_the_title($lesson_pdf);
                ?>
                    <div class="tcp-lesson-downloads">
                        <h3><?php esc_html_e('Downloads', 'theme-course-pro'); ?></h3>
                        <a href="<?php echo esc_url($pdf_url); ?>" class="tcp-download-link" download>
                            <span class="dashicons dashicons-pdf"></span>
                            <?php echo esc_html($pdf_name ?: __('Material herunterladen', 'theme-course-pro')); ?>
                        </a>
                    </div>
                <?php endif; ?>
                
                <?php 
                // Quiz für diese Lektion anzeigen (wenn vorhanden)
                if ($is_enrolled && $current_lesson):
                    // Methode 1: Quiz direkt in der Lektion gespeichert
                    $attached_quiz = get_post_meta($current_lesson->ID, '_tcp_quiz_id', true);
                    
                    // Methode 2: Quiz hat Lektion als Referenz
                    if (!$attached_quiz) {
                        $quiz_posts = get_posts(array(
                            'post_type' => 'tcp_quiz',
                            'posts_per_page' => 1,
                            'meta_query' => array(
                                array(
                                    'key' => '_tcp_quiz_lesson_id',
                                    'value' => $current_lesson->ID,
                                    'compare' => '='
                                )
                            ),
                            'fields' => 'ids'
                        ));
                        if (!empty($quiz_posts)) {
                            $attached_quiz = $quiz_posts[0];
                        }
                    }
                    
                    if ($attached_quiz):
                ?>
                <div class="tcp-lesson-quiz-section">
                    <div class="tcp-quiz-divider">
                        <span class="dashicons dashicons-awards"></span>
                        <?php esc_html_e('Quiz zu dieser Lektion', 'theme-course-pro'); ?>
                    </div>
                    <?php echo do_shortcode('[tcp_quiz id="' . intval($attached_quiz) . '"]'); ?>
                </div>
                <?php 
                    endif;
                endif; 
                ?>
                
            </div>
            
            <!-- Lesson Footer / Actions -->
            <footer class="tcp-lesson-footer">
                <div class="tcp-lesson-nav">
                    <?php if ($prev_lesson): ?>
                        <a href="<?php echo esc_url(add_query_arg(array('course_id' => $course_id, 'lesson_id' => $prev_lesson->ID), home_url('/learn/'))); ?>" class="tcp-nav-prev">
                            <span class="dashicons dashicons-arrow-left-alt"></span>
                            <span class="tcp-nav-text">
                                <small><?php esc_html_e('Vorherige Lektion', 'theme-course-pro'); ?></small>
                                <span><?php echo esc_html($prev_lesson->post_title); ?></span>
                            </span>
                        </a>
                    <?php else: ?>
                        <span></span>
                    <?php endif; ?>
                    
                    <?php if ($is_enrolled && !$is_preview): ?>
                        <button 
                            class="tcp-btn tcp-btn-complete <?php echo $is_current_completed ? 'completed' : ''; ?>" 
                            data-lesson-id="<?php echo esc_attr($current_lesson->ID); ?>"
                            <?php echo $is_current_completed ? 'disabled' : ''; ?>
                        >
                            <?php if ($is_current_completed): ?>
                                <span class="dashicons dashicons-yes-alt"></span>
                                <?php esc_html_e('Abgeschlossen', 'theme-course-pro'); ?>
                            <?php else: ?>
                                <span class="dashicons dashicons-yes"></span>
                                <?php esc_html_e('Als abgeschlossen markieren', 'theme-course-pro'); ?>
                            <?php endif; ?>
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($next_lesson): ?>
                        <a href="<?php echo esc_url(add_query_arg(array('course_id' => $course_id, 'lesson_id' => $next_lesson->ID), home_url('/learn/'))); ?>" class="tcp-nav-next">
                            <span class="tcp-nav-text">
                                <small><?php esc_html_e('Nächste Lektion', 'theme-course-pro'); ?></small>
                                <span><?php echo esc_html($next_lesson->post_title); ?></span>
                            </span>
                            <span class="dashicons dashicons-arrow-right-alt"></span>
                        </a>
                    <?php else: ?>
                        <!-- Kurs abgeschlossen -->
                        <?php if ($progress_percent >= 100): ?>
                            <div class="tcp-course-complete-msg">
                                <span class="dashicons dashicons-awards"></span>
                                <?php esc_html_e('Kurs abgeschlossen!', 'theme-course-pro'); ?>
                            </div>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </footer>
            
            <!-- Tabs: Notizen, Fragen, Ressourcen -->
            <?php if ($is_enrolled): ?>
            <div class="tcp-lesson-tabs">
                <div class="tcp-tabs-header">
                    <button class="tcp-tab-btn active" data-tab="notes">
                        <span class="dashicons dashicons-edit"></span>
                        <?php esc_html_e('Notizen', 'theme-course-pro'); ?>
                    </button>
                    <button class="tcp-tab-btn" data-tab="community">
                        <span class="dashicons dashicons-format-chat"></span>
                        <?php esc_html_e('Fragen & Diskussion', 'theme-course-pro'); ?>
                        <span class="tcp-tab-badge tcp-community-count" style="display:none;">0</span>
                    </button>
                    <button class="tcp-tab-btn" data-tab="resources">
                        <span class="dashicons dashicons-media-document"></span>
                        <?php esc_html_e('Ressourcen', 'theme-course-pro'); ?>
                    </button>
                </div>
                
                <div class="tcp-tabs-content">
                    <!-- Notizen Tab -->
                    <div class="tcp-tab-panel active" id="tcp-tab-notes">
                        <div class="tcp-notes-wrapper">
                            <textarea class="tcp-notes-editor" placeholder="<?php esc_attr_e('Schreibe deine Notizen zu dieser Lektion...', 'theme-course-pro'); ?>"></textarea>
                            <button class="tcp-btn tcp-btn-sm tcp-save-notes">
                                <span class="dashicons dashicons-saved"></span>
                                <?php esc_html_e('Notizen speichern', 'theme-course-pro'); ?>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Community/Diskussion Tab -->
                    <div class="tcp-tab-panel" id="tcp-tab-community">
                        <?php 
                        // Community Shortcode einbinden
                        echo do_shortcode('[tcp_community course_id="' . $course_id . '" lesson_id="' . ($current_lesson ? $current_lesson->ID : 0) . '"]');
                        ?>
                    </div>
                    
                    <!-- Ressourcen Tab -->
                    <div class="tcp-tab-panel" id="tcp-tab-resources">
                        <?php
                        $attachments = get_post_meta($current_lesson->ID, '_tcp_lesson_attachments', true);
                        $pdf_url = get_post_meta($current_lesson->ID, '_tcp_lesson_pdf_url', true);
                        ?>
                        <?php if ($attachments || $pdf_url || $lesson_pdf): ?>
                            <ul class="tcp-resources-list">
                                <?php if ($pdf_url || $lesson_pdf): 
                                    $pdf_final = $pdf_url ?: wp_get_attachment_url($lesson_pdf);
                                ?>
                                    <li>
                                        <a href="<?php echo esc_url($pdf_final); ?>" download>
                                            <span class="dashicons dashicons-pdf"></span>
                                            <?php esc_html_e('PDF Material', 'theme-course-pro'); ?>
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <?php if (is_array($attachments)): ?>
                                    <?php foreach ($attachments as $attachment_id): 
                                        $att_url = wp_get_attachment_url($attachment_id);
                                        $att_title = get_the_title($attachment_id);
                                    ?>
                                        <li>
                                            <a href="<?php echo esc_url($att_url); ?>" download>
                                                <span class="dashicons dashicons-download"></span>
                                                <?php echo esc_html($att_title); ?>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        <?php else: ?>
                            <p class="tcp-no-resources"><?php esc_html_e('Keine zusätzlichen Ressourcen für diese Lektion.', 'theme-course-pro'); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
        <?php else: ?>
            <!-- Keine Lektionen vorhanden -->
            <div class="tcp-no-lessons">
                <span class="dashicons dashicons-info-outline"></span>
                <h2><?php esc_html_e('Keine Lektionen verfügbar', 'theme-course-pro'); ?></h2>
                <p><?php esc_html_e('Dieser Kurs hat noch keine Lektionen. Bitte versuche es später erneut.', 'theme-course-pro'); ?></p>
                <a href="<?php echo esc_url(get_permalink($course_id)); ?>" class="tcp-btn tcp-btn-primary">
                    <?php esc_html_e('Zurück zum Kurs', 'theme-course-pro'); ?>
                </a>
            </div>
        <?php endif; ?>
    </main>
</div>

<!-- Course Complete Modal -->
<div class="tcp-modal tcp-modal-complete" id="tcp-complete-modal" style="display: none;">
    <div class="tcp-modal-content">
        <span class="tcp-modal-icon"><?php echo TCP_Icons::get( 'award', 48 ); ?></span>
        <h2><?php esc_html_e('Herzlichen Glückwunsch!', 'theme-course-pro'); ?></h2>
        <p><?php esc_html_e('Du hast den Kurs erfolgreich abgeschlossen!', 'theme-course-pro'); ?></p>
        <div class="tcp-modal-actions">
            <a href="<?php echo esc_url(get_permalink($course_id)); ?>" class="tcp-btn tcp-btn-outline">
                <?php esc_html_e('Zum Kurs', 'theme-course-pro'); ?>
            </a>
            <a href="<?php echo esc_url(home_url('/my-courses/')); ?>" class="tcp-btn tcp-btn-primary">
                <?php esc_html_e('Meine Kurse', 'theme-course-pro'); ?>
            </a>
        </div>
    </div>
</div>

<?php get_footer(); ?>
