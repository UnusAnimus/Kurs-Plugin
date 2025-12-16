<?php
/**
 * Template: Single Course
 * 
 * Modern course landing page
 *
 * @package Theme_Course_Pro
 */

if (!defined('ABSPATH')) {
    exit;
}

// Enqueue single course template styles BEFORE get_header()
wp_enqueue_style(
    'tcp-single-course',
    TCP_PLUGIN_URL . 'public/css/tcp-single-course.css',
    array(),
    defined('TCP_VERSION') ? TCP_VERSION : '1.0.0'
);

// Dashicons für Icons
wp_enqueue_style('dashicons');

/**
 * Hilfsfunktion für Preisformatierung mit WooCommerce Fallback
 * 
 * @param float $price Der zu formatierende Preis
 * @return string Formatierter Preis
 */
if (!function_exists('tcp_format_price')) {
    function tcp_format_price($price) {
        if (function_exists('wc_price')) {
            return wc_price($price);
        }
        // Fallback ohne WooCommerce
        return number_format((float) $price, 2, ',', '.') . ' €';
    }
}

/**
 * Hilfsfunktion für Cart URL mit WooCommerce Fallback
 * 
 * @return string Cart URL
 */
if (!function_exists('tcp_get_cart_url')) {
    function tcp_get_cart_url() {
        if (function_exists('wc_get_cart_url')) {
            return wc_get_cart_url();
        }
        // Fallback: versuche Cart-Seite zu finden
        $cart_page = get_page_by_path('cart');
        if ($cart_page) {
            return get_permalink($cart_page->ID);
        }
        return home_url('/cart/');
    }
}

get_header();

$course_id = get_the_ID();
$user_id = get_current_user_id();

// Course data
$instructor_id = get_post_meta($course_id, '_tcp_instructor_id', true);
$instructor = $instructor_id ? get_userdata($instructor_id) : null;
$price = get_post_meta($course_id, '_tcp_price', true);
$sale_price = get_post_meta($course_id, '_tcp_sale_price', true);
$duration = get_post_meta($course_id, '_tcp_duration', true);
$level = get_post_meta($course_id, '_tcp_level', true);
$language = get_post_meta($course_id, '_tcp_language', true) ?: 'Deutsch';
$max_students = get_post_meta($course_id, '_tcp_max_students', true);
$certificate = get_post_meta($course_id, '_tcp_certificate', true);
$video_preview = get_post_meta($course_id, '_tcp_preview_video', true);

// Stats
global $wpdb;
$enrolled_count = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_enrollments WHERE course_id = %d AND status = 'active'",
    $course_id
));

// Check enrollment
$is_enrolled = false;
if ($user_id) {
    $is_enrolled = (bool) $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}tcp_enrollments WHERE user_id = %d AND course_id = %d AND status = 'active'",
        $user_id, $course_id
    ));
}

// Get curriculum
$sections = get_posts(array(
    'post_type' => 'tcp_section',
    'post_parent' => $course_id,
    'posts_per_page' => -1,
    'orderby' => 'menu_order',
    'order' => 'ASC'
));

$total_lessons = 0;
$curriculum = array();

if (empty($sections)) {
    $lessons = get_posts(array(
        'post_type' => 'tcp_lesson',
        'meta_key' => '_tcp_course_id',
        'meta_value' => $course_id,
        'posts_per_page' => -1,
        'orderby' => 'menu_order',
        'order' => 'ASC'
    ));
    if (!empty($lessons)) {
        $curriculum[] = array(
            'title' => __('Kursinhalt', 'theme-course-pro'),
            'lessons' => $lessons
        );
        $total_lessons = count($lessons);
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
            'lessons' => $lessons
        );
        $total_lessons += count($lessons);
    }
}

// Get reviews
$reviews = $wpdb->get_results($wpdb->prepare(
    "SELECT r.*, u.display_name FROM {$wpdb->prefix}tcp_reviews r 
     LEFT JOIN {$wpdb->users} u ON r.user_id = u.ID 
     WHERE r.course_id = %d AND r.status = 'approved' 
     ORDER BY r.created_at DESC LIMIT 5",
    $course_id
));

$avg_rating = $wpdb->get_var($wpdb->prepare(
    "SELECT AVG(rating) FROM {$wpdb->prefix}tcp_reviews WHERE course_id = %d AND status = 'approved'",
    $course_id
));
$review_count = $wpdb->get_var($wpdb->prepare(
    "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_reviews WHERE course_id = %d AND status = 'approved'",
    $course_id
));

// Level labels
$level_labels = array(
    'beginner' => __('Anfänger', 'theme-course-pro'),
    'intermediate' => __('Fortgeschritten', 'theme-course-pro'),
    'advanced' => __('Experte', 'theme-course-pro')
);
?>

<div class="tcp-single-course">
    
    <?php
    // Erfolgsmeldungen und Fehlermeldungen
    if ( isset( $_GET['tcp_enrolled'] ) && $_GET['tcp_enrolled'] == '1' ) :
    ?>
    <div class="tcp-notice tcp-notice-success">
        <span class="dashicons dashicons-yes-alt"></span>
        <?php _e( 'Herzlichen Glückwunsch! Du bist jetzt in diesem Kurs eingeschrieben.', 'theme-course-pro' ); ?>
    </div>
    <?php endif; ?>
    
    <?php if ( isset( $_GET['tcp_error'] ) ) : ?>
    <div class="tcp-notice tcp-notice-error">
        <span class="dashicons dashicons-warning"></span>
        <?php
        $error = sanitize_text_field( $_GET['tcp_error'] );
        switch ( $error ) {
            case 'paid_course':
                _e( 'Dieser Kurs ist kostenpflichtig. Bitte kaufe den Kurs zuerst.', 'theme-course-pro' );
                break;
            case 'enrollment_failed':
                _e( 'Die Einschreibung konnte nicht abgeschlossen werden. Bitte versuche es erneut.', 'theme-course-pro' );
                break;
            default:
                _e( 'Ein Fehler ist aufgetreten.', 'theme-course-pro' );
        }
        ?>
    </div>
    <?php endif; ?>
    
    <!-- Hero Section -->
    <section class="tcp-course-hero">
        <div class="tcp-container">
            <div class="tcp-hero-content">
                <div class="tcp-hero-text">
                    <div class="tcp-course-meta-top">
                        <?php
                        $categories = get_the_terms($course_id, 'tcp_course_category');
                        if ($categories && !is_wp_error($categories)):
                            foreach ($categories as $cat):
                        ?>
                            <a href="<?php echo get_term_link($cat); ?>" class="tcp-category-badge">
                                <?php echo esc_html($cat->name); ?>
                            </a>
                        <?php 
                            endforeach;
                        endif; 
                        ?>
                        <?php if ($avg_rating): ?>
                            <span class="tcp-rating-badge">
                                <?php echo TCP_Icons::get( 'star', 18 ); ?> <?php echo number_format($avg_rating, 1); ?>
                                <span class="tcp-review-count">(<?php echo $review_count; ?>)</span>
                            </span>
                        <?php endif; ?>
                    </div>
                    
                    <h1 class="tcp-course-title"><?php the_title(); ?></h1>
                    
                    <div class="tcp-course-excerpt">
                        <?php the_excerpt(); ?>
                    </div>
                    
                    <div class="tcp-course-meta">
                        <?php if ($instructor): ?>
                            <div class="tcp-meta-item">
                                <?php echo get_avatar($instructor->ID, 32); ?>
                                <span><?php echo esc_html($instructor->display_name); ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="tcp-meta-item">
                            <?php echo TCP_Icons::get( 'users', 20 ); ?>
                            <?php printf(_n('%d Teilnehmer', '%d Teilnehmer', $enrolled_count, 'theme-course-pro'), $enrolled_count); ?>
                        </div>
                        <div class="tcp-meta-item">
                            <?php echo TCP_Icons::get( 'clock', 20 ); ?>
                            <?php echo esc_html($duration ?: __('Selbstbestimmt', 'theme-course-pro')); ?>
                        </div>
                    </div>
                </div>
                
                <div class="tcp-hero-card">
                    <div class="tcp-course-preview">
                        <?php if ($video_preview): ?>
                            <div class="tcp-preview-video">
                                <iframe src="<?php echo esc_url($video_preview); ?>" frameborder="0" allowfullscreen></iframe>
                                <button class="tcp-play-preview">
                                    <span class="dashicons dashicons-controls-play"></span>
                                </button>
                            </div>
                        <?php elseif (has_post_thumbnail()): ?>
                            <?php the_post_thumbnail('large', array('class' => 'tcp-course-thumbnail')); ?>
                        <?php else: ?>
                            <div class="tcp-preview-placeholder">
                                <?php echo TCP_Icons::get( 'book-open', 64 ); ?>
                                <span class="tcp-placeholder-text"><?php _e('Kurs Vorschau', 'theme-course-pro'); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="tcp-course-card-body">
                        <div class="tcp-price-box">
                            <?php if ($price && floatval($price) > 0): ?>
                                <?php if ($sale_price && floatval($sale_price) < floatval($price)): ?>
                                    <span class="tcp-sale-price"><?php echo tcp_format_price($sale_price); ?></span>
                                    <span class="tcp-original-price"><?php echo tcp_format_price($price); ?></span>
                                    <span class="tcp-discount-badge">
                                        <?php echo round((1 - $sale_price / $price) * 100); ?>% <?php _e('Rabatt', 'theme-course-pro'); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="tcp-price"><?php echo tcp_format_price($price); ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="tcp-free-badge"><?php _e('Kostenlos', 'theme-course-pro'); ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($is_enrolled): ?>
                            <a href="<?php echo add_query_arg(array('course_id' => $course_id), home_url('/learn/')); ?>" class="tcp-btn tcp-btn-primary tcp-btn-block">
                                <?php echo TCP_Icons::get( 'play', 20 ); ?>
                                <?php _e('Weiterlernen', 'theme-course-pro'); ?>
                            </a>
                        <?php else: ?>
                            <?php if ($price && floatval($price) > 0): ?>
                                <a href="<?php echo add_query_arg('add-to-cart', $course_id, tcp_get_cart_url()); ?>" class="tcp-btn tcp-btn-primary tcp-btn-block">
                                    <?php echo TCP_Icons::get( 'shopping-cart', 20 ); ?>
                                    <?php _e('Jetzt kaufen', 'theme-course-pro'); ?>
                                </a>
                            <?php else: ?>
                                <form method="post" action="" class="tcp-enroll-form">
                                    <?php wp_nonce_field('tcp_enroll', 'tcp_enroll_nonce'); ?>
                                    <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
                                    <button type="submit" name="tcp_enroll" class="tcp-btn tcp-btn-primary tcp-btn-block">
                                        <?php echo TCP_Icons::get( 'check', 20 ); ?>
                                        <?php _e('Kostenlos einschreiben', 'theme-course-pro'); ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <div class="tcp-course-includes">
                            <h4><?php _e('Dieser Kurs beinhaltet:', 'theme-course-pro'); ?></h4>
                            <ul>
                                <li>
                                    <?php echo TCP_Icons::get( 'play-circle', 22 ); ?>
                                    <?php printf(__('%d Lektionen', 'theme-course-pro'), $total_lessons); ?>
                                </li>
                                <?php if ($duration): ?>
                                <li>
                                    <?php echo TCP_Icons::get( 'clock', 22 ); ?>
                                    <?php echo esc_html($duration); ?> <?php _e('Videomaterial', 'theme-course-pro'); ?>
                                </li>
                                <?php endif; ?>
                                <li>
                                    <?php echo TCP_Icons::get( 'smartphone', 22 ); ?>
                                    <?php _e('Zugriff auf allen Geräten', 'theme-course-pro'); ?>
                                </li>
                                <li>
                                    <?php echo TCP_Icons::get( 'unlock', 22 ); ?>
                                    <?php _e('Lebenslanger Zugang', 'theme-course-pro'); ?>
                                </li>
                                <?php if ($certificate): ?>
                                <li>
                                    <?php echo TCP_Icons::get( 'award', 22 ); ?>
                                    <?php _e('Abschlusszertifikat', 'theme-course-pro'); ?>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Course Content -->
    <section class="tcp-course-body">
        <div class="tcp-container">
            <div class="tcp-course-layout">
                
                <div class="tcp-course-main">
                    
                    <!-- About -->
                    <div class="tcp-content-section" id="about">
                        <h2><?php _e('Über diesen Kurs', 'theme-course-pro'); ?></h2>
                        <div class="tcp-course-description">
                            <?php the_content(); ?>
                        </div>
                    </div>
                    
                    <!-- What you'll learn -->
                    <?php 
                    $learning_outcomes = get_post_meta($course_id, '_tcp_learning_outcomes', true);
                    if ($learning_outcomes && is_array($learning_outcomes)): 
                    ?>
                    <div class="tcp-content-section" id="outcomes">
                        <h2><?php _e('Was du lernen wirst', 'theme-course-pro'); ?></h2>
                        <div class="tcp-outcomes-grid">
                            <?php foreach ($learning_outcomes as $outcome): ?>
                                <div class="tcp-outcome-item">
                                    <span class="dashicons dashicons-yes-alt"></span>
                                    <?php echo esc_html($outcome); ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Curriculum -->
                    <div class="tcp-content-section" id="curriculum">
                        <h2><?php _e('Kursinhalt', 'theme-course-pro'); ?></h2>
                        <div class="tcp-curriculum-summary">
                            <?php echo count($curriculum); ?> <?php _e('Abschnitte', 'theme-course-pro'); ?> • 
                            <?php echo $total_lessons; ?> <?php _e('Lektionen', 'theme-course-pro'); ?>
                            <?php if ($duration): ?>
                                • <?php echo esc_html($duration); ?> <?php _e('Gesamtdauer', 'theme-course-pro'); ?>
                            <?php endif; ?>
                        </div>
                        
                        <div class="tcp-curriculum-accordion">
                            <?php foreach ($curriculum as $index => $section): ?>
                                <div class="tcp-accordion-item <?php echo $index === 0 ? 'open' : ''; ?>">
                                    <button class="tcp-accordion-header">
                                        <span class="tcp-accordion-icon">
                                            <span class="dashicons dashicons-arrow-down-alt2"></span>
                                        </span>
                                        <span class="tcp-section-title"><?php echo esc_html($section['title']); ?></span>
                                        <span class="tcp-section-meta">
                                            <?php echo count($section['lessons']); ?> <?php _e('Lektionen', 'theme-course-pro'); ?>
                                        </span>
                                    </button>
                                    <div class="tcp-accordion-content">
                                        <?php foreach ($section['lessons'] as $lesson): 
                                            $lesson_type = get_post_meta($lesson->ID, '_tcp_lesson_type', true) ?: 'video';
                                            $lesson_duration = get_post_meta($lesson->ID, '_tcp_duration', true);
                                            $free_preview = get_post_meta($lesson->ID, '_tcp_free_preview', true);
                                        ?>
                                            <div class="tcp-lesson-row">
                                                <span class="tcp-lesson-icon">
                                                    <?php
                                                    switch ($lesson_type) {
                                                        case 'video': echo '<span class="dashicons dashicons-video-alt3"></span>'; break;
                                                        case 'text': echo '<span class="dashicons dashicons-media-document"></span>'; break;
                                                        case 'quiz': echo '<span class="dashicons dashicons-editor-help"></span>'; break;
                                                        default: echo '<span class="dashicons dashicons-media-default"></span>';
                                                    }
                                                    ?>
                                                </span>
                                                <span class="tcp-lesson-title"><?php echo esc_html($lesson->post_title); ?></span>
                                                <?php if ($free_preview && !$is_enrolled): ?>
                                                    <a href="<?php echo add_query_arg(array('course_id' => $course_id, 'lesson_id' => $lesson->ID, 'preview' => 1), home_url('/learn/')); ?>" class="tcp-preview-link">
                                                        <?php _e('Vorschau', 'theme-course-pro'); ?>
                                                    </a>
                                                <?php endif; ?>
                                                <?php if ($lesson_duration): ?>
                                                    <span class="tcp-lesson-duration"><?php echo esc_html($lesson_duration); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Requirements -->
                    <?php 
                    $requirements = get_post_meta($course_id, '_tcp_requirements', true);
                    if ($requirements && is_array($requirements)): 
                    ?>
                    <div class="tcp-content-section" id="requirements">
                        <h2><?php _e('Voraussetzungen', 'theme-course-pro'); ?></h2>
                        <ul class="tcp-requirements-list">
                            <?php foreach ($requirements as $req): ?>
                                <li><?php echo esc_html($req); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Instructor -->
                    <?php if ($instructor): ?>
                    <div class="tcp-content-section" id="instructor">
                        <h2><?php _e('Dein Kursleiter', 'theme-course-pro'); ?></h2>
                        <div class="tcp-instructor-card">
                            <div class="tcp-instructor-avatar">
                                <?php echo get_avatar($instructor->ID, 120); ?>
                            </div>
                            <div class="tcp-instructor-info">
                                <h3><?php echo esc_html($instructor->display_name); ?></h3>
                                <p class="tcp-instructor-title"><?php echo esc_html(get_user_meta($instructor->ID, 'tcp_title', true)); ?></p>
                                <div class="tcp-instructor-bio">
                                    <?php echo wpautop(get_user_meta($instructor->ID, 'description', true)); ?>
                                </div>
                                <div class="tcp-instructor-stats">
                                    <span>
                                        <span class="dashicons dashicons-welcome-learn-more"></span>
                                        <?php 
                                        $instructor_courses = count(get_posts(array(
                                            'post_type' => 'tcp_course',
                                            'meta_key' => '_tcp_instructor_id',
                                            'meta_value' => $instructor->ID,
                                            'posts_per_page' => -1,
                                            'fields' => 'ids'
                                        ))); 
                                        printf(__('%d Kurse', 'theme-course-pro'), $instructor_courses);
                                        ?>
                                    </span>
                                    <span>
                                        <span class="dashicons dashicons-groups"></span>
                                        <?php 
                                        $instructor_students = $wpdb->get_var($wpdb->prepare(
                                            "SELECT COUNT(DISTINCT e.user_id) FROM {$wpdb->prefix}tcp_enrollments e
                                             INNER JOIN {$wpdb->postmeta} pm ON e.course_id = pm.post_id
                                             WHERE pm.meta_key = '_tcp_instructor_id' AND pm.meta_value = %d",
                                            $instructor->ID
                                        ));
                                        printf(__('%d Teilnehmer', 'theme-course-pro'), $instructor_students);
                                        ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Reviews -->
                    <div class="tcp-content-section" id="reviews">
                        <h2><?php _e('Bewertungen', 'theme-course-pro'); ?></h2>
                        
                        <?php if ($avg_rating): ?>
                        <div class="tcp-reviews-summary">
                            <div class="tcp-rating-big">
                                <span class="tcp-rating-value"><?php echo number_format($avg_rating, 1); ?></span>
                                <div class="tcp-rating-stars">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <span class="dashicons dashicons-star-<?php echo $i <= round($avg_rating) ? 'filled' : 'empty'; ?>"></span>
                                    <?php endfor; ?>
                                </div>
                                <span class="tcp-rating-count"><?php printf(__('%d Bewertungen', 'theme-course-pro'), $review_count); ?></span>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($reviews): ?>
                        <div class="tcp-reviews-list">
                            <?php foreach ($reviews as $review): ?>
                            <div class="tcp-review-item">
                                <div class="tcp-review-header">
                                    <?php echo get_avatar($review->user_id, 48); ?>
                                    <div class="tcp-review-meta">
                                        <span class="tcp-reviewer-name"><?php echo esc_html($review->display_name); ?></span>
                                        <div class="tcp-review-rating">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <span class="dashicons dashicons-star-<?php echo $i <= $review->rating ? 'filled' : 'empty'; ?>"></span>
                                            <?php endfor; ?>
                                        </div>
                                        <span class="tcp-review-date"><?php echo human_time_diff(strtotime($review->created_at)); ?> <?php _e('her', 'theme-course-pro'); ?></span>
                                    </div>
                                </div>
                                <div class="tcp-review-content">
                                    <?php echo wpautop(esc_html($review->content)); ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <p class="tcp-no-reviews"><?php _e('Noch keine Bewertungen. Sei der Erste!', 'theme-course-pro'); ?></p>
                        <?php endif; ?>
                        
                        <?php if ($is_enrolled && $user_id): ?>
                        <div class="tcp-write-review">
                            <h4><?php _e('Deine Bewertung', 'theme-course-pro'); ?></h4>
                            <?php echo do_shortcode('[tcp_review_form course_id="' . $course_id . '"]'); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Community / Diskussionen -->
                    <div class="tcp-content-section" id="community">
                        <h2>
                            <span class="dashicons dashicons-format-chat"></span>
                            <?php _e('Kurs-Community', 'theme-course-pro'); ?>
                        </h2>
                        <p class="tcp-section-intro">
                            <?php _e('Stelle Fragen, diskutiere mit anderen Teilnehmern und lerne gemeinsam.', 'theme-course-pro'); ?>
                        </p>
                        
                        <?php if ($is_enrolled): ?>
                            <?php echo do_shortcode('[tcp_community course_id="' . $course_id . '"]'); ?>
                        <?php else: ?>
                            <div class="tcp-community-locked">
                                <span class="dashicons dashicons-lock"></span>
                                <p><?php _e('Schreibe dich in den Kurs ein, um an der Community teilzunehmen.', 'theme-course-pro'); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                </div>
                
                <!-- Sidebar Sticky Card (mobile) -->
                <aside class="tcp-course-sidebar">
                    <div class="tcp-sidebar-sticky">
                        <div class="tcp-quick-info">
                            <div class="tcp-info-item">
                                <span class="tcp-info-icon dashicons dashicons-chart-bar"></span>
                                <div class="tcp-info-text">
                                    <span class="tcp-info-label"><?php _e('Level', 'theme-course-pro'); ?></span>
                                    <span class="tcp-info-value"><?php echo esc_html($level_labels[$level] ?? __('Alle Level', 'theme-course-pro')); ?></span>
                                </div>
                            </div>
                            <div class="tcp-info-item">
                                <span class="tcp-info-icon dashicons dashicons-translation"></span>
                                <div class="tcp-info-text">
                                    <span class="tcp-info-label"><?php _e('Sprache', 'theme-course-pro'); ?></span>
                                    <span class="tcp-info-value"><?php echo esc_html($language); ?></span>
                                </div>
                            </div>
                            <div class="tcp-info-item">
                                <span class="tcp-info-icon dashicons dashicons-media-document"></span>
                                <div class="tcp-info-text">
                                    <span class="tcp-info-label"><?php _e('Lektionen', 'theme-course-pro'); ?></span>
                                    <span class="tcp-info-value"><?php echo $total_lessons; ?></span>
                                </div>
                            </div>
                            <?php if ($certificate): ?>
                            <div class="tcp-info-item">
                                <span class="tcp-info-icon dashicons dashicons-awards"></span>
                                <div class="tcp-info-text">
                                    <span class="tcp-info-label"><?php _e('Zertifikat', 'theme-course-pro'); ?></span>
                                    <span class="tcp-info-value"><?php _e('Ja', 'theme-course-pro'); ?></span>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </aside>
                
            </div>
        </div>
    </section>
    
</div>

<script>
jQuery(document).ready(function($) {
    // Accordion toggle
    $('.tcp-accordion-header').on('click', function() {
        $(this).parent('.tcp-accordion-item').toggleClass('open');
    });
});
</script>

<?php get_footer(); ?>
