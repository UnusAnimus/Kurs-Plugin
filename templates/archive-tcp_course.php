<?php
/**
 * Template: Course Archive
 * 
 * Course catalog / browse page
 *
 * @package Theme_Course_Pro
 */

if (!defined('ABSPATH')) {
    exit;
}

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

get_header();

// Filter parameters
$category = isset($_GET['category']) ? sanitize_text_field($_GET['category']) : '';
$level = isset($_GET['level']) ? sanitize_text_field($_GET['level']) : '';
$price = isset($_GET['price']) ? sanitize_text_field($_GET['price']) : '';
$sort = isset($_GET['sort']) ? sanitize_text_field($_GET['sort']) : 'newest';
$search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';

// Query args
$args = array(
    'post_type' => 'tcp_course',
    'posts_per_page' => 12,
    'paged' => get_query_var('paged') ? get_query_var('paged') : 1
);

// Search
if ($search) {
    $args['s'] = $search;
}

// Category filter
if ($category) {
    $args['tax_query'] = array(
        array(
            'taxonomy' => 'tcp_course_category',
            'field' => 'slug',
            'terms' => $category
        )
    );
}

// Level filter
if ($level) {
    $args['meta_query'][] = array(
        'key' => '_tcp_level',
        'value' => $level
    );
}

// Price filter
if ($price === 'free') {
    $args['meta_query'][] = array(
        'relation' => 'OR',
        array(
            'key' => '_tcp_price',
            'value' => '',
            'compare' => '='
        ),
        array(
            'key' => '_tcp_price',
            'value' => '0',
            'compare' => '='
        ),
        array(
            'key' => '_tcp_price',
            'compare' => 'NOT EXISTS'
        )
    );
} elseif ($price === 'paid') {
    $args['meta_query'][] = array(
        'key' => '_tcp_price',
        'value' => '0',
        'compare' => '>'
    );
}

// Sorting
switch ($sort) {
    case 'popular':
        $args['meta_key'] = '_tcp_enrolled_count';
        $args['orderby'] = 'meta_value_num';
        $args['order'] = 'DESC';
        break;
    case 'rating':
        $args['meta_key'] = '_tcp_avg_rating';
        $args['orderby'] = 'meta_value_num';
        $args['order'] = 'DESC';
        break;
    case 'price-low':
        $args['meta_key'] = '_tcp_price';
        $args['orderby'] = 'meta_value_num';
        $args['order'] = 'ASC';
        break;
    case 'price-high':
        $args['meta_key'] = '_tcp_price';
        $args['orderby'] = 'meta_value_num';
        $args['order'] = 'DESC';
        break;
    case 'newest':
    default:
        $args['orderby'] = 'date';
        $args['order'] = 'DESC';
}

$courses = new WP_Query($args);

// Get all categories
$categories = get_terms(array(
    'taxonomy' => 'tcp_course_category',
    'hide_empty' => true
));

// Level options
$levels = array(
    'beginner' => __('Anfänger', 'theme-course-pro'),
    'intermediate' => __('Fortgeschritten', 'theme-course-pro'),
    'advanced' => __('Experte', 'theme-course-pro')
);
?>

<div class="tcp-archive-page">
    
    <!-- Hero Section -->
    <section class="tcp-archive-hero">
        <div class="tcp-container">
            <h1><?php _e('Alle Kurse', 'theme-course-pro'); ?></h1>
            <p><?php _e('Entdecke unsere Kurssammlung und starte deine Lernreise', 'theme-course-pro'); ?></p>
            
            <!-- Search Bar -->
            <div class="tcp-search-bar">
                <form action="" method="get">
                    <input type="text" name="s" value="<?php echo esc_attr($search); ?>" placeholder="<?php esc_attr_e('Nach Kursen suchen...', 'theme-course-pro'); ?>">
                    <button type="submit">
                        <span class="dashicons dashicons-search"></span>
                    </button>
                </form>
            </div>
        </div>
    </section>
    
    <!-- Main Content -->
    <section class="tcp-archive-content">
        <div class="tcp-container">
            <div class="tcp-archive-layout">
                
                <!-- Sidebar Filters -->
                <aside class="tcp-archive-sidebar">
                    <form action="" method="get" class="tcp-filter-form">
                        <?php if ($search): ?>
                            <input type="hidden" name="s" value="<?php echo esc_attr($search); ?>">
                        <?php endif; ?>
                        
                        <!-- Categories -->
                        <div class="tcp-filter-group">
                            <h4><?php _e('Kategorien', 'theme-course-pro'); ?></h4>
                            <select name="category">
                                <option value=""><?php _e('Alle Kategorien', 'theme-course-pro'); ?></option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo esc_attr($cat->slug); ?>" <?php selected($category, $cat->slug); ?>>
                                        <?php echo esc_html($cat->name); ?> (<?php echo $cat->count; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Level -->
                        <div class="tcp-filter-group">
                            <h4><?php _e('Schwierigkeitsgrad', 'theme-course-pro'); ?></h4>
                            <select name="level">
                                <option value=""><?php _e('Alle Level', 'theme-course-pro'); ?></option>
                                <?php foreach ($levels as $key => $label): ?>
                                    <option value="<?php echo esc_attr($key); ?>" <?php selected($level, $key); ?>>
                                        <?php echo esc_html($label); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Price -->
                        <div class="tcp-filter-group">
                            <h4><?php _e('Preis', 'theme-course-pro'); ?></h4>
                            <select name="price">
                                <option value=""><?php _e('Alle', 'theme-course-pro'); ?></option>
                                <option value="free" <?php selected($price, 'free'); ?>><?php _e('Kostenlos', 'theme-course-pro'); ?></option>
                                <option value="paid" <?php selected($price, 'paid'); ?>><?php _e('Kostenpflichtig', 'theme-course-pro'); ?></option>
                            </select>
                        </div>
                        
                        <button type="submit" class="tcp-btn tcp-btn-primary tcp-btn-block">
                            <?php _e('Filter anwenden', 'theme-course-pro'); ?>
                        </button>
                        
                        <?php if ($category || $level || $price): ?>
                            <a href="<?php echo get_post_type_archive_link('tcp_course'); ?>" class="tcp-clear-filters">
                                <?php _e('Filter zurücksetzen', 'theme-course-pro'); ?>
                            </a>
                        <?php endif; ?>
                    </form>
                </aside>
                
                <!-- Course Grid -->
                <div class="tcp-archive-main">
                    
                    <!-- Sort Bar -->
                    <div class="tcp-sort-bar">
                        <span class="tcp-results-count">
                            <?php printf(__('%d Kurse gefunden', 'theme-course-pro'), $courses->found_posts); ?>
                        </span>
                        <div class="tcp-sort-options">
                            <label><?php _e('Sortieren:', 'theme-course-pro'); ?></label>
                            <select name="sort" onchange="this.form.submit()" form="sort-form">
                                <option value="newest" <?php selected($sort, 'newest'); ?>><?php _e('Neueste', 'theme-course-pro'); ?></option>
                                <option value="popular" <?php selected($sort, 'popular'); ?>><?php _e('Beliebteste', 'theme-course-pro'); ?></option>
                                <option value="rating" <?php selected($sort, 'rating'); ?>><?php _e('Bestbewertet', 'theme-course-pro'); ?></option>
                                <option value="price-low" <?php selected($sort, 'price-low'); ?>><?php _e('Preis: niedrig → hoch', 'theme-course-pro'); ?></option>
                                <option value="price-high" <?php selected($sort, 'price-high'); ?>><?php _e('Preis: hoch → niedrig', 'theme-course-pro'); ?></option>
                            </select>
                        </div>
                        <form id="sort-form" method="get" style="display:none;">
                            <?php if ($search): ?><input type="hidden" name="s" value="<?php echo esc_attr($search); ?>"><?php endif; ?>
                            <?php if ($category): ?><input type="hidden" name="category" value="<?php echo esc_attr($category); ?>"><?php endif; ?>
                            <?php if ($level): ?><input type="hidden" name="level" value="<?php echo esc_attr($level); ?>"><?php endif; ?>
                            <?php if ($price): ?><input type="hidden" name="price" value="<?php echo esc_attr($price); ?>"><?php endif; ?>
                        </form>
                    </div>
                    
                    <?php if ($courses->have_posts()): ?>
                        <div class="tcp-courses-grid">
                            <?php while ($courses->have_posts()): $courses->the_post(); 
                                global $wpdb;
                                $course_id = get_the_ID();
                                $course_price = get_post_meta($course_id, '_tcp_price', true);
                                $sale_price = get_post_meta($course_id, '_tcp_sale_price', true);
                                $instructor_id = get_post_meta($course_id, '_tcp_instructor_id', true);
                                $instructor = $instructor_id ? get_userdata($instructor_id) : null;
                                $course_level = get_post_meta($course_id, '_tcp_level', true);
                                $duration = get_post_meta($course_id, '_tcp_duration', true);
                                
                                // Stats
                                $enrolled = $wpdb->get_var($wpdb->prepare(
                                    "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_enrollments WHERE course_id = %d",
                                    $course_id
                                ));
                                
                                $avg_rating = $wpdb->get_var($wpdb->prepare(
                                    "SELECT AVG(rating) FROM {$wpdb->prefix}tcp_reviews WHERE course_id = %d AND status = 'approved'",
                                    $course_id
                                ));
                                
                                // Lesson count
                                $lesson_count = count(get_posts(array(
                                    'post_type' => 'tcp_lesson',
                                    'meta_key' => '_tcp_course_id',
                                    'meta_value' => $course_id,
                                    'posts_per_page' => -1,
                                    'fields' => 'ids'
                                )));
                            ?>
                                <div class="tcp-course-card">
                                    <a href="<?php the_permalink(); ?>" class="tcp-course-thumb">
                                        <?php if (has_post_thumbnail()): ?>
                                            <?php the_post_thumbnail('medium_large'); ?>
                                        <?php else: ?>
                                            <div class="tcp-course-thumb-placeholder">
                                                <span class="dashicons dashicons-welcome-learn-more"></span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($course_price && floatval($course_price) <= 0 || !$course_price): ?>
                                            <span class="tcp-badge tcp-badge-free"><?php _e('Kostenlos', 'theme-course-pro'); ?></span>
                                        <?php elseif ($sale_price && floatval($sale_price) < floatval($course_price)): ?>
                                            <span class="tcp-badge tcp-badge-sale"><?php echo round((1 - $sale_price / $course_price) * 100); ?>% <?php _e('Rabatt', 'theme-course-pro'); ?></span>
                                        <?php endif; ?>
                                    </a>
                                    
                                    <div class="tcp-course-body">
                                        <?php 
                                        $course_cats = get_the_terms($course_id, 'tcp_course_category');
                                        if ($course_cats && !is_wp_error($course_cats)):
                                        ?>
                                            <a href="<?php echo add_query_arg('category', $course_cats[0]->slug, get_post_type_archive_link('tcp_course')); ?>" class="tcp-course-category">
                                                <?php echo esc_html($course_cats[0]->name); ?>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <h3 class="tcp-course-title">
                                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                                        </h3>
                                        
                                        <?php if ($instructor): ?>
                                            <div class="tcp-course-instructor">
                                                <?php echo get_avatar($instructor->ID, 24); ?>
                                                <span><?php echo esc_html($instructor->display_name); ?></span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="tcp-course-meta">
                                            <?php if ($avg_rating): ?>
                                                <span class="tcp-course-rating">
                                                    <span class="dashicons dashicons-star-filled"></span>
                                                    <?php echo number_format($avg_rating, 1); ?>
                                                </span>
                                            <?php endif; ?>
                                            <span class="tcp-course-students">
                                                <span class="dashicons dashicons-groups"></span>
                                                <?php echo $enrolled; ?>
                                            </span>
                                            <span class="tcp-course-lessons">
                                                <span class="dashicons dashicons-video-alt3"></span>
                                                <?php echo $lesson_count; ?>
                                            </span>
                                            <?php if ($course_level): ?>
                                                <span class="tcp-course-level tcp-level-<?php echo esc_attr($course_level); ?>">
                                                    <?php echo esc_html($levels[$course_level] ?? $course_level); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="tcp-course-footer">
                                            <div class="tcp-course-price">
                                                <?php if ($course_price && floatval($course_price) > 0): ?>
                                                    <?php if ($sale_price && floatval($sale_price) < floatval($course_price)): ?>
                                                        <span class="tcp-price-current"><?php echo tcp_format_price($sale_price); ?></span>
                                                        <span class="tcp-price-original"><?php echo tcp_format_price($course_price); ?></span>
                                                    <?php else: ?>
                                                        <span class="tcp-price-current"><?php echo tcp_format_price($course_price); ?></span>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="tcp-price-free"><?php _e('Kostenlos', 'theme-course-pro'); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <a href="<?php the_permalink(); ?>" class="tcp-btn tcp-btn-sm tcp-btn-outline">
                                                <?php _e('Details', 'theme-course-pro'); ?>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($courses->max_num_pages > 1): ?>
                            <div class="tcp-pagination">
                                <?php
                                echo paginate_links(array(
                                    'total' => $courses->max_num_pages,
                                    'current' => max(1, get_query_var('paged')),
                                    'prev_text' => '<span class="dashicons dashicons-arrow-left-alt2"></span>',
                                    'next_text' => '<span class="dashicons dashicons-arrow-right-alt2"></span>'
                                ));
                                ?>
                            </div>
                        <?php endif; ?>
                        
                    <?php else: ?>
                        <div class="tcp-no-courses">
                            <span class="dashicons dashicons-search"></span>
                            <h3><?php _e('Keine Kurse gefunden', 'theme-course-pro'); ?></h3>
                            <p><?php _e('Versuche andere Filter oder Suchbegriffe.', 'theme-course-pro'); ?></p>
                            <a href="<?php echo get_post_type_archive_link('tcp_course'); ?>" class="tcp-btn tcp-btn-primary">
                                <?php _e('Alle Kurse anzeigen', 'theme-course-pro'); ?>
                            </a>
                        </div>
                    <?php endif; ?>
                    
                    <?php wp_reset_postdata(); ?>
                </div>
                
            </div>
        </div>
    </section>
    
</div>

<?php get_footer(); ?>
