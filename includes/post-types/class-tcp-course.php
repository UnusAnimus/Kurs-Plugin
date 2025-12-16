<?php
/**
 * Kurs Custom Post Type
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Kurs Post Type Klasse
 */
class TCP_Course {

    /**
     * Post Type Name
     *
     * @var string
     */
    public static $post_type = 'tcp_course';

    /**
     * Konstruktor
     */
    public function __construct() {
        // Meta Boxes
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        add_action( 'save_post_' . self::$post_type, array( $this, 'save_meta_boxes' ), 10, 2 );
    }

    /**
     * Registriere den Post Type
     */
    public function register() {
        $labels = array(
            'name'                  => _x( 'Kurse', 'Post Type General Name', 'theme-course-pro' ),
            'singular_name'         => _x( 'Kurs', 'Post Type Singular Name', 'theme-course-pro' ),
            'menu_name'             => __( 'Kurse', 'theme-course-pro' ),
            'name_admin_bar'        => __( 'Kurs', 'theme-course-pro' ),
            'archives'              => __( 'Kurs-Archiv', 'theme-course-pro' ),
            'attributes'            => __( 'Kurs-Attribute', 'theme-course-pro' ),
            'parent_item_colon'     => __( 'Übergeordneter Kurs:', 'theme-course-pro' ),
            'all_items'             => __( 'Alle Kurse', 'theme-course-pro' ),
            'add_new_item'          => __( 'Neuen Kurs hinzufügen', 'theme-course-pro' ),
            'add_new'               => __( 'Neuer Kurs', 'theme-course-pro' ),
            'new_item'              => __( 'Neuer Kurs', 'theme-course-pro' ),
            'edit_item'             => __( 'Kurs bearbeiten', 'theme-course-pro' ),
            'update_item'           => __( 'Kurs aktualisieren', 'theme-course-pro' ),
            'view_item'             => __( 'Kurs ansehen', 'theme-course-pro' ),
            'view_items'            => __( 'Kurse ansehen', 'theme-course-pro' ),
            'search_items'          => __( 'Kurse durchsuchen', 'theme-course-pro' ),
            'not_found'             => __( 'Keine Kurse gefunden', 'theme-course-pro' ),
            'not_found_in_trash'    => __( 'Keine Kurse im Papierkorb gefunden', 'theme-course-pro' ),
            'featured_image'        => __( 'Kursbild', 'theme-course-pro' ),
            'set_featured_image'    => __( 'Kursbild festlegen', 'theme-course-pro' ),
            'remove_featured_image' => __( 'Kursbild entfernen', 'theme-course-pro' ),
            'use_featured_image'    => __( 'Als Kursbild verwenden', 'theme-course-pro' ),
            'insert_into_item'      => __( 'In Kurs einfügen', 'theme-course-pro' ),
            'uploaded_to_this_item' => __( 'Zu diesem Kurs hochgeladen', 'theme-course-pro' ),
            'items_list'            => __( 'Kursliste', 'theme-course-pro' ),
            'items_list_navigation' => __( 'Kurslisten-Navigation', 'theme-course-pro' ),
            'filter_items_list'     => __( 'Kursliste filtern', 'theme-course-pro' ),
        );
        
        $args = array(
            'label'               => __( 'Kurs', 'theme-course-pro' ),
            'description'         => __( 'Online-Kurse', 'theme-course-pro' ),
            'labels'              => $labels,
            'supports'            => array( 'title', 'editor', 'thumbnail', 'excerpt', 'author', 'revisions' ),
            'taxonomies'          => array( 'tcp_course_category', 'tcp_course_tag' ),
            'hierarchical'        => false,
            'public'              => true,
            'show_ui'             => true,
            'show_in_menu'        => false, // Wird im eigenen Menü angezeigt
            'menu_position'       => 25,
            'menu_icon'           => 'dashicons-welcome-learn-more',
            'show_in_admin_bar'   => true,
            'show_in_nav_menus'   => true,
            'can_export'          => true,
            'has_archive'         => 'kurse',
            'exclude_from_search' => false,
            'publicly_queryable'  => true,
            'capability_type'     => 'post',
            'show_in_rest'        => true,
            'rewrite'             => array(
                'slug'       => 'kurs',
                'with_front' => false,
            ),
        );
        
        register_post_type( self::$post_type, $args );
        
        // Registriere Taxonomien
        $this->register_taxonomies();
    }

    /**
     * Registriere Taxonomien für Kurse
     */
    private function register_taxonomies() {
        // Kurs-Kategorien
        $cat_labels = array(
            'name'              => _x( 'Kurs-Kategorien', 'taxonomy general name', 'theme-course-pro' ),
            'singular_name'     => _x( 'Kurs-Kategorie', 'taxonomy singular name', 'theme-course-pro' ),
            'search_items'      => __( 'Kategorien durchsuchen', 'theme-course-pro' ),
            'all_items'         => __( 'Alle Kategorien', 'theme-course-pro' ),
            'parent_item'       => __( 'Übergeordnete Kategorie', 'theme-course-pro' ),
            'parent_item_colon' => __( 'Übergeordnete Kategorie:', 'theme-course-pro' ),
            'edit_item'         => __( 'Kategorie bearbeiten', 'theme-course-pro' ),
            'update_item'       => __( 'Kategorie aktualisieren', 'theme-course-pro' ),
            'add_new_item'      => __( 'Neue Kategorie hinzufügen', 'theme-course-pro' ),
            'new_item_name'     => __( 'Neuer Kategoriename', 'theme-course-pro' ),
            'menu_name'         => __( 'Kategorien', 'theme-course-pro' ),
        );
        
        register_taxonomy( 'tcp_course_category', array( self::$post_type ), array(
            'hierarchical'      => true,
            'labels'            => $cat_labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'show_in_rest'      => true,
            'rewrite'           => array( 'slug' => 'kurs-kategorie' ),
        ) );
        
        // Kurs-Tags
        $tag_labels = array(
            'name'                       => _x( 'Kurs-Tags', 'taxonomy general name', 'theme-course-pro' ),
            'singular_name'              => _x( 'Kurs-Tag', 'taxonomy singular name', 'theme-course-pro' ),
            'search_items'               => __( 'Tags durchsuchen', 'theme-course-pro' ),
            'popular_items'              => __( 'Beliebte Tags', 'theme-course-pro' ),
            'all_items'                  => __( 'Alle Tags', 'theme-course-pro' ),
            'edit_item'                  => __( 'Tag bearbeiten', 'theme-course-pro' ),
            'update_item'                => __( 'Tag aktualisieren', 'theme-course-pro' ),
            'add_new_item'               => __( 'Neuen Tag hinzufügen', 'theme-course-pro' ),
            'new_item_name'              => __( 'Neuer Tag-Name', 'theme-course-pro' ),
            'separate_items_with_commas' => __( 'Tags mit Kommas trennen', 'theme-course-pro' ),
            'add_or_remove_items'        => __( 'Tags hinzufügen oder entfernen', 'theme-course-pro' ),
            'choose_from_most_used'      => __( 'Aus häufig genutzten Tags wählen', 'theme-course-pro' ),
            'not_found'                  => __( 'Keine Tags gefunden', 'theme-course-pro' ),
            'menu_name'                  => __( 'Tags', 'theme-course-pro' ),
        );
        
        register_taxonomy( 'tcp_course_tag', array( self::$post_type ), array(
            'hierarchical'          => false,
            'labels'                => $tag_labels,
            'show_ui'               => true,
            'show_admin_column'     => true,
            'update_count_callback' => '_update_post_term_count',
            'query_var'             => true,
            'show_in_rest'          => true,
            'rewrite'               => array( 'slug' => 'kurs-tag' ),
        ) );
        
        // Schwierigkeitsgrad
        $level_labels = array(
            'name'              => _x( 'Schwierigkeitsgrade', 'taxonomy general name', 'theme-course-pro' ),
            'singular_name'     => _x( 'Schwierigkeitsgrad', 'taxonomy singular name', 'theme-course-pro' ),
            'search_items'      => __( 'Schwierigkeitsgrade durchsuchen', 'theme-course-pro' ),
            'all_items'         => __( 'Alle Schwierigkeitsgrade', 'theme-course-pro' ),
            'edit_item'         => __( 'Schwierigkeitsgrad bearbeiten', 'theme-course-pro' ),
            'update_item'       => __( 'Schwierigkeitsgrad aktualisieren', 'theme-course-pro' ),
            'add_new_item'      => __( 'Neuen Schwierigkeitsgrad hinzufügen', 'theme-course-pro' ),
            'new_item_name'     => __( 'Neuer Schwierigkeitsgrad', 'theme-course-pro' ),
            'menu_name'         => __( 'Schwierigkeitsgrad', 'theme-course-pro' ),
        );
        
        register_taxonomy( 'tcp_course_level', array( self::$post_type ), array(
            'hierarchical'      => true,
            'labels'            => $level_labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'show_in_rest'      => true,
            'rewrite'           => array( 'slug' => 'kurs-level' ),
        ) );
    }

    /**
     * Füge Meta Boxes hinzu
     */
    public function add_meta_boxes() {
        // Kurs-Einstellungen
        add_meta_box(
            'tcp_course_settings',
            __( 'Kurs-Einstellungen', 'theme-course-pro' ),
            array( $this, 'render_settings_meta_box' ),
            self::$post_type,
            'normal',
            'high'
        );
        
        // Preis & Zugang
        add_meta_box(
            'tcp_course_pricing',
            __( 'Preis & Zugang', 'theme-course-pro' ),
            array( $this, 'render_pricing_meta_box' ),
            self::$post_type,
            'side',
            'high'
        );
        
        // Curriculum
        add_meta_box(
            'tcp_course_curriculum',
            __( 'Curriculum / Lehrplan', 'theme-course-pro' ),
            array( $this, 'render_curriculum_meta_box' ),
            self::$post_type,
            'normal',
            'default'
        );
    }

    /**
     * Render Kurs-Einstellungen Meta Box
     *
     * @param WP_Post $post Post-Objekt
     */
    public function render_settings_meta_box( $post ) {
        wp_nonce_field( 'tcp_course_settings_nonce', 'tcp_course_settings_nonce' );
        
        $duration       = get_post_meta( $post->ID, '_tcp_duration', true );
        $max_students   = get_post_meta( $post->ID, '_tcp_max_students', true );
        $featured       = get_post_meta( $post->ID, '_tcp_featured', true );
        $instructor_id  = get_post_meta( $post->ID, '_tcp_instructor_id', true );
        $video_url      = get_post_meta( $post->ID, '_tcp_preview_video', true );
        $requirements   = get_post_meta( $post->ID, '_tcp_requirements', true );
        $what_you_learn = get_post_meta( $post->ID, '_tcp_learning_outcomes', true );
        ?>
        <div class="tcp-meta-box-content">
            <p>
                <label for="tcp_course_duration"><strong><?php esc_html_e( 'Kursdauer', 'theme-course-pro' ); ?></strong></label><br>
                <input type="text" id="tcp_course_duration" name="tcp_course_duration" value="<?php echo esc_attr( $duration ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'z.B. 10 Stunden, 4 Wochen', 'theme-course-pro' ); ?>">
            </p>
            
            <p>
                <label for="tcp_course_max_students"><strong><?php esc_html_e( 'Maximale Teilnehmer', 'theme-course-pro' ); ?></strong></label><br>
                <input type="number" id="tcp_course_max_students" name="tcp_course_max_students" value="<?php echo esc_attr( $max_students ); ?>" class="small-text" min="0">
                <span class="description"><?php esc_html_e( '0 = Unbegrenzt', 'theme-course-pro' ); ?></span>
            </p>
            
            <p>
                <label for="tcp_course_intro_video"><strong><?php esc_html_e( 'Intro-Video URL', 'theme-course-pro' ); ?></strong></label><br>
                <input type="url" id="tcp_course_intro_video" name="tcp_course_intro_video" value="<?php echo esc_url( $video_url ); ?>" class="large-text" placeholder="https://youtube.com/watch?v=...">
            </p>
            
            <p>
                <label for="tcp_course_instructor"><strong><?php esc_html_e( 'Dozent', 'theme-course-pro' ); ?></strong></label><br>
                <?php
                wp_dropdown_users( array(
                    'name'             => 'tcp_course_instructor',
                    'id'               => 'tcp_course_instructor',
                    'selected'         => $instructor_id ? $instructor_id : $post->post_author,
                    'show_option_none' => __( '— Autor verwenden —', 'theme-course-pro' ),
                ) );
                ?>
            </p>
            
            <p>
                <label><strong><?php esc_html_e( 'Hervorgehobener Kurs', 'theme-course-pro' ); ?></strong></label><br>
                <label>
                    <input type="checkbox" name="tcp_course_featured" value="1" <?php checked( $featured, '1' ); ?>>
                    <?php esc_html_e( 'Diesen Kurs als Featured markieren', 'theme-course-pro' ); ?>
                </label>
            </p>
            
            <p>
                <label for="tcp_course_requirements"><strong><?php esc_html_e( 'Voraussetzungen', 'theme-course-pro' ); ?></strong></label><br>
                <textarea id="tcp_course_requirements" name="tcp_course_requirements" rows="4" class="large-text" placeholder="<?php esc_attr_e( 'Eine Voraussetzung pro Zeile', 'theme-course-pro' ); ?>"><?php echo esc_textarea( $requirements ); ?></textarea>
            </p>
            
            <p>
                <label for="tcp_course_what_you_learn"><strong><?php esc_html_e( 'Was du lernen wirst', 'theme-course-pro' ); ?></strong></label><br>
                <textarea id="tcp_course_what_you_learn" name="tcp_course_what_you_learn" rows="4" class="large-text" placeholder="<?php esc_attr_e( 'Ein Lernziel pro Zeile', 'theme-course-pro' ); ?>"><?php echo esc_textarea( $what_you_learn ); ?></textarea>
            </p>
        </div>
        <?php
    }

    /**
     * Render Preis Meta Box
     *
     * @param WP_Post $post Post-Objekt
     */
    public function render_pricing_meta_box( $post ) {
        $price_type     = get_post_meta( $post->ID, '_tcp_pricing_type', true ) ?: 'free';
        $price          = get_post_meta( $post->ID, '_tcp_price', true );
        $sale_price     = get_post_meta( $post->ID, '_tcp_sale_price', true );
        $access_type    = get_post_meta( $post->ID, '_tcp_access_type', true ) ?: 'lifetime';
        $access_days    = get_post_meta( $post->ID, '_tcp_access_days', true );
        $drip_enabled   = get_post_meta( $post->ID, '_tcp_drip_enabled', true );
        $prerequisite   = get_post_meta( $post->ID, '_tcp_prerequisite', true );
        ?>
        <div class="tcp-pricing-box">
            <p>
                <label><strong><?php esc_html_e( 'Preistyp', 'theme-course-pro' ); ?></strong></label><br>
                <label><input type="radio" name="tcp_course_price_type" value="free" <?php checked( $price_type, 'free' ); ?>> <?php esc_html_e( 'Kostenlos', 'theme-course-pro' ); ?></label><br>
                <label><input type="radio" name="tcp_course_price_type" value="paid" <?php checked( $price_type, 'paid' ); ?>> <?php esc_html_e( 'Kostenpflichtig', 'theme-course-pro' ); ?></label>
            </p>
            
            <div class="tcp-price-fields" style="<?php echo $price_type === 'free' ? 'display:none;' : ''; ?>">
                <p>
                    <label for="tcp_course_price"><strong><?php esc_html_e( 'Preis (€)', 'theme-course-pro' ); ?></strong></label><br>
                    <input type="number" id="tcp_course_price" name="tcp_course_price" value="<?php echo esc_attr( $price ); ?>" class="small-text" min="0" step="0.01">
                </p>
                
                <p>
                    <label for="tcp_course_sale_price"><strong><?php esc_html_e( 'Angebotspreis (€)', 'theme-course-pro' ); ?></strong></label><br>
                    <input type="number" id="tcp_course_sale_price" name="tcp_course_sale_price" value="<?php echo esc_attr( $sale_price ); ?>" class="small-text" min="0" step="0.01">
                </p>
            </div>
            
            <hr>
            
            <p>
                <label><strong><?php esc_html_e( 'Zugangstyp', 'theme-course-pro' ); ?></strong></label><br>
                <label><input type="radio" name="tcp_course_access_type" value="lifetime" <?php checked( $access_type, 'lifetime' ); ?>> <?php esc_html_e( 'Lebenslang', 'theme-course-pro' ); ?></label><br>
                <label><input type="radio" name="tcp_course_access_type" value="limited" <?php checked( $access_type, 'limited' ); ?>> <?php esc_html_e( 'Zeitlich begrenzt', 'theme-course-pro' ); ?></label>
            </p>
            
            <div class="tcp-access-days" style="<?php echo $access_type === 'lifetime' ? 'display:none;' : ''; ?>">
                <p>
                    <label for="tcp_course_access_days"><strong><?php esc_html_e( 'Zugang (Tage)', 'theme-course-pro' ); ?></strong></label><br>
                    <input type="number" id="tcp_course_access_days" name="tcp_course_access_days" value="<?php echo esc_attr( $access_days ); ?>" class="small-text" min="1">
                </p>
            </div>
            
            <hr>
            
            <p>
                <label>
                    <input type="checkbox" name="tcp_course_drip_enabled" value="1" <?php checked( $drip_enabled, '1' ); ?>>
                    <strong><?php esc_html_e( 'Drip Content aktivieren', 'theme-course-pro' ); ?></strong>
                </label>
            </p>
            
            <p>
                <label for="tcp_course_prerequisite"><strong><?php esc_html_e( 'Voraussetzungs-Kurs', 'theme-course-pro' ); ?></strong></label><br>
                <select id="tcp_course_prerequisite" name="tcp_course_prerequisite" style="width:100%;">
                    <option value=""><?php esc_html_e( '— Keine —', 'theme-course-pro' ); ?></option>
                    <?php
                    $courses = get_posts( array(
                        'post_type'      => self::$post_type,
                        'posts_per_page' => -1,
                        'exclude'        => array( $post->ID ),
                        'orderby'        => 'title',
                        'order'          => 'ASC',
                    ) );
                    foreach ( $courses as $course ) {
                        printf(
                            '<option value="%d" %s>%s</option>',
                            $course->ID,
                            selected( $prerequisite, $course->ID, false ),
                            esc_html( $course->post_title )
                        );
                    }
                    ?>
                </select>
            </p>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('input[name="tcp_course_price_type"]').change(function() {
                if ($(this).val() === 'paid') {
                    $('.tcp-price-fields').slideDown();
                } else {
                    $('.tcp-price-fields').slideUp();
                }
            });
            
            $('input[name="tcp_course_access_type"]').change(function() {
                if ($(this).val() === 'limited') {
                    $('.tcp-access-days').slideDown();
                } else {
                    $('.tcp-access-days').slideUp();
                }
            });
        });
        </script>
        <?php
    }

    /**
     * Render Curriculum Meta Box
     *
     * @param WP_Post $post Post-Objekt
     */
    public function render_curriculum_meta_box( $post ) {
        $curriculum = get_post_meta( $post->ID, '_tcp_curriculum', true ) ?: array();
        ?>
        <div id="tcp-curriculum-builder">
            <div class="tcp-curriculum-modules">
                <?php if ( ! empty( $curriculum ) ) : ?>
                    <?php foreach ( $curriculum as $index => $module ) : ?>
                        <div class="tcp-module" data-index="<?php echo esc_attr( $index ); ?>">
                            <div class="tcp-module-header">
                                <span class="dashicons dashicons-menu tcp-module-handle"></span>
                                <input type="text" name="tcp_curriculum[<?php echo esc_attr( $index ); ?>][title]" value="<?php echo esc_attr( $module['title'] ); ?>" placeholder="<?php esc_attr_e( 'Modul-Titel', 'theme-course-pro' ); ?>">
                                <button type="button" class="button tcp-remove-module"><?php esc_html_e( 'Entfernen', 'theme-course-pro' ); ?></button>
                            </div>
                            <div class="tcp-module-lessons">
                                <?php if ( ! empty( $module['lessons'] ) ) : ?>
                                    <?php foreach ( $module['lessons'] as $lesson_id ) : ?>
                                        <?php $lesson = get_post( $lesson_id ); ?>
                                        <?php if ( $lesson ) : ?>
                                            <div class="tcp-curriculum-lesson">
                                                <span class="dashicons dashicons-admin-page"></span>
                                                <?php echo esc_html( $lesson->post_title ); ?>
                                                <input type="hidden" name="tcp_curriculum[<?php echo esc_attr( $index ); ?>][lessons][]" value="<?php echo esc_attr( $lesson_id ); ?>">
                                                <button type="button" class="tcp-remove-lesson">&times;</button>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <button type="button" class="button tcp-add-lesson"><?php esc_html_e( '+ Lektion hinzufügen', 'theme-course-pro' ); ?></button>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <button type="button" class="button button-primary tcp-add-module">
                <?php esc_html_e( '+ Modul hinzufügen', 'theme-course-pro' ); ?>
            </button>
        </div>
        
        <style>
            .tcp-curriculum-modules { margin-bottom: 15px; }
            .tcp-module { background: #f9f9f9; border: 1px solid #ddd; padding: 15px; margin-bottom: 10px; }
            .tcp-module-header { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
            .tcp-module-header input { flex: 1; }
            .tcp-module-handle { cursor: move; }
            .tcp-curriculum-lesson { background: #fff; padding: 8px 12px; margin: 5px 0; border: 1px solid #e0e0e0; display: flex; align-items: center; gap: 8px; }
            .tcp-curriculum-lesson .tcp-remove-lesson { margin-left: auto; background: none; border: none; cursor: pointer; color: #a00; }
            .tcp-add-lesson { margin-top: 10px; }
        </style>
        <?php
    }

    /**
     * Speichere Meta Box Daten
     *
     * @param int     $post_id Post ID
     * @param WP_Post $post    Post-Objekt
     */
    public function save_meta_boxes( $post_id, $post ) {
        // Prüfe Nonce
        if ( ! isset( $_POST['tcp_course_settings_nonce'] ) || ! wp_verify_nonce( $_POST['tcp_course_settings_nonce'], 'tcp_course_settings_nonce' ) ) {
            return;
        }
        
        // Prüfe Autosave
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        
        // Prüfe Berechtigung
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        
        // Speichere Einstellungen
        $fields = array(
            'tcp_course_duration'       => '_tcp_duration',
            'tcp_course_max_students'   => '_tcp_max_students',
            'tcp_course_intro_video'    => '_tcp_preview_video',
            'tcp_course_instructor'     => '_tcp_instructor_id',
            'tcp_course_featured'       => '_tcp_featured',
            'tcp_course_requirements'   => '_tcp_requirements',
            'tcp_course_what_you_learn' => '_tcp_learning_outcomes',
            'tcp_course_price_type'     => '_tcp_pricing_type',
            'tcp_course_price'          => '_tcp_price',
            'tcp_course_sale_price'     => '_tcp_sale_price',
            'tcp_course_access_type'    => '_tcp_access_type',
            'tcp_course_access_days'    => '_tcp_access_days',
            'tcp_course_drip_enabled'   => '_tcp_drip_enabled',
            'tcp_course_prerequisite'   => '_tcp_prerequisite',
        );
        
        foreach ( $fields as $post_key => $meta_key ) {
            if ( isset( $_POST[ $post_key ] ) ) {
                update_post_meta( $post_id, $meta_key, sanitize_text_field( $_POST[ $post_key ] ) );
            } else {
                delete_post_meta( $post_id, $meta_key );
            }
        }
        
        // Speichere Curriculum
        if ( isset( $_POST['tcp_curriculum'] ) && is_array( $_POST['tcp_curriculum'] ) ) {
            $curriculum = array();
            foreach ( $_POST['tcp_curriculum'] as $module ) {
                $curriculum[] = array(
                    'title'   => sanitize_text_field( $module['title'] ),
                    'lessons' => isset( $module['lessons'] ) ? array_map( 'absint', $module['lessons'] ) : array(),
                );
            }
            update_post_meta( $post_id, '_tcp_curriculum', $curriculum );
        }
    }

    /**
     * Hole Kurs-Daten
     *
     * @param int $course_id Kurs-ID
     * @return array
     */
    public static function get_course_data( $course_id ) {
        return array(
            'duration'       => get_post_meta( $course_id, '_tcp_duration', true ),
            'max_students'   => get_post_meta( $course_id, '_tcp_max_students', true ),
            'instructor'     => get_post_meta( $course_id, '_tcp_instructor_id', true ),
            'intro_video'    => get_post_meta( $course_id, '_tcp_preview_video', true ),
            'featured'       => get_post_meta( $course_id, '_tcp_featured', true ),
            'requirements'   => get_post_meta( $course_id, '_tcp_requirements', true ),
            'what_you_learn' => get_post_meta( $course_id, '_tcp_learning_outcomes', true ),
            'price_type'     => get_post_meta( $course_id, '_tcp_pricing_type', true ) ?: 'free',
            'price'          => get_post_meta( $course_id, '_tcp_price', true ),
            'sale_price'     => get_post_meta( $course_id, '_tcp_sale_price', true ),
            'access_type'    => get_post_meta( $course_id, '_tcp_access_type', true ) ?: 'lifetime',
            'access_days'    => get_post_meta( $course_id, '_tcp_access_days', true ),
            'drip_enabled'   => get_post_meta( $course_id, '_tcp_drip_enabled', true ),
            'prerequisite'   => get_post_meta( $course_id, '_tcp_prerequisite', true ),
            'curriculum'     => get_post_meta( $course_id, '_tcp_curriculum', true ) ?: array(),
        );
    }
}
