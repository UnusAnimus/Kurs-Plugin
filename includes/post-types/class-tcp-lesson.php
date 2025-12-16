<?php
/**
 * Lektion Custom Post Type
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Lektion Post Type Klasse
 */
class TCP_Lesson {

    /**
     * Post Type Name
     *
     * @var string
     */
    public static $post_type = 'tcp_lesson';

    /**
     * Konstruktor
     */
    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        add_action( 'save_post_' . self::$post_type, array( $this, 'save_meta_boxes' ), 10, 2 );
        
        // AJAX Handler für Sektionen
        add_action( 'wp_ajax_tcp_get_course_sections', array( $this, 'ajax_get_course_sections' ) );
    }

    /**
     * AJAX: Hole Sektionen für Kurs
     */
    public function ajax_get_course_sections() {
        check_ajax_referer( 'tcp_get_sections', 'nonce' );
        
        $course_id = isset( $_POST['course_id'] ) ? absint( $_POST['course_id'] ) : 0;
        
        if ( ! $course_id ) {
            wp_send_json_error();
        }
        
        $sections = get_posts( array(
            'post_type'   => 'tcp_section',
            'post_parent' => $course_id,
            'posts_per_page' => -1,
            'orderby'     => 'menu_order',
            'order'       => 'ASC',
        ) );
        
        $data = array();
        foreach ( $sections as $section ) {
            $data[] = array(
                'id'    => $section->ID,
                'title' => $section->post_title,
            );
        }
        
        wp_send_json_success( $data );
    }

    /**
     * Registriere den Post Type
     */
    public function register() {
        $labels = array(
            'name'                  => _x( 'Lektionen', 'Post Type General Name', 'theme-course-pro' ),
            'singular_name'         => _x( 'Lektion', 'Post Type Singular Name', 'theme-course-pro' ),
            'menu_name'             => __( 'Lektionen', 'theme-course-pro' ),
            'name_admin_bar'        => __( 'Lektion', 'theme-course-pro' ),
            'archives'              => __( 'Lektionen-Archiv', 'theme-course-pro' ),
            'attributes'            => __( 'Lektionen-Attribute', 'theme-course-pro' ),
            'parent_item_colon'     => __( 'Übergeordnete Lektion:', 'theme-course-pro' ),
            'all_items'             => __( 'Alle Lektionen', 'theme-course-pro' ),
            'add_new_item'          => __( 'Neue Lektion hinzufügen', 'theme-course-pro' ),
            'add_new'               => __( 'Neue Lektion', 'theme-course-pro' ),
            'new_item'              => __( 'Neue Lektion', 'theme-course-pro' ),
            'edit_item'             => __( 'Lektion bearbeiten', 'theme-course-pro' ),
            'update_item'           => __( 'Lektion aktualisieren', 'theme-course-pro' ),
            'view_item'             => __( 'Lektion ansehen', 'theme-course-pro' ),
            'view_items'            => __( 'Lektionen ansehen', 'theme-course-pro' ),
            'search_items'          => __( 'Lektionen durchsuchen', 'theme-course-pro' ),
            'not_found'             => __( 'Keine Lektionen gefunden', 'theme-course-pro' ),
            'not_found_in_trash'    => __( 'Keine Lektionen im Papierkorb gefunden', 'theme-course-pro' ),
            'featured_image'        => __( 'Lektionsbild', 'theme-course-pro' ),
            'set_featured_image'    => __( 'Lektionsbild festlegen', 'theme-course-pro' ),
            'remove_featured_image' => __( 'Lektionsbild entfernen', 'theme-course-pro' ),
            'use_featured_image'    => __( 'Als Lektionsbild verwenden', 'theme-course-pro' ),
            'insert_into_item'      => __( 'In Lektion einfügen', 'theme-course-pro' ),
            'uploaded_to_this_item' => __( 'Zu dieser Lektion hochgeladen', 'theme-course-pro' ),
            'items_list'            => __( 'Lektionsliste', 'theme-course-pro' ),
            'items_list_navigation' => __( 'Lektionslisten-Navigation', 'theme-course-pro' ),
            'filter_items_list'     => __( 'Lektionsliste filtern', 'theme-course-pro' ),
        );
        
        $args = array(
            'label'               => __( 'Lektion', 'theme-course-pro' ),
            'description'         => __( 'Kurs-Lektionen', 'theme-course-pro' ),
            'labels'              => $labels,
            'supports'            => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ),
            'hierarchical'        => false,
            'public'              => true,
            'show_ui'             => true,
            'show_in_menu'        => false,
            'menu_position'       => 26,
            'menu_icon'           => 'dashicons-media-document',
            'show_in_admin_bar'   => true,
            'show_in_nav_menus'   => false,
            'can_export'          => true,
            'has_archive'         => false,
            'exclude_from_search' => true,
            'publicly_queryable'  => true,
            'capability_type'     => 'post',
            'show_in_rest'        => true,
            'rewrite'             => array(
                'slug'       => 'lektion',
                'with_front' => false,
            ),
        );
        
        register_post_type( self::$post_type, $args );
    }

    /**
     * Füge Meta Boxes hinzu
     */
    public function add_meta_boxes() {
        // Lektions-Einstellungen
        add_meta_box(
            'tcp_lesson_settings',
            __( 'Lektions-Einstellungen', 'theme-course-pro' ),
            array( $this, 'render_settings_meta_box' ),
            self::$post_type,
            'normal',
            'high'
        );
        
        // Zugehöriger Kurs
        add_meta_box(
            'tcp_lesson_course',
            __( 'Zugehöriger Kurs', 'theme-course-pro' ),
            array( $this, 'render_course_meta_box' ),
            self::$post_type,
            'side',
            'high'
        );
        
        // Video/Medien
        add_meta_box(
            'tcp_lesson_media',
            __( 'Video / Medien', 'theme-course-pro' ),
            array( $this, 'render_media_meta_box' ),
            self::$post_type,
            'normal',
            'high'
        );
        
        // Downloads
        add_meta_box(
            'tcp_lesson_downloads',
            __( 'Downloads', 'theme-course-pro' ),
            array( $this, 'render_downloads_meta_box' ),
            self::$post_type,
            'normal',
            'default'
        );
    }

    /**
     * Render Lektions-Einstellungen Meta Box
     *
     * @param WP_Post $post Post-Objekt
     */
    public function render_settings_meta_box( $post ) {
        wp_nonce_field( 'tcp_lesson_settings_nonce', 'tcp_lesson_settings_nonce' );
        
        $lesson_type = get_post_meta( $post->ID, '_tcp_lesson_type', true ) ?: 'video';
        $duration    = get_post_meta( $post->ID, '_tcp_lesson_duration', true );
        $is_preview  = get_post_meta( $post->ID, '_tcp_lesson_is_preview', true );
        $order       = get_post_meta( $post->ID, '_tcp_lesson_order', true );
        ?>
        <div class="tcp-meta-box-content">
            <p>
                <label for="tcp_lesson_type"><strong><?php esc_html_e( 'Lektionstyp', 'theme-course-pro' ); ?></strong></label><br>
                <select id="tcp_lesson_type" name="tcp_lesson_type">
                    <option value="video" <?php selected( $lesson_type, 'video' ); ?>><?php esc_html_e( 'Video', 'theme-course-pro' ); ?></option>
                    <option value="text" <?php selected( $lesson_type, 'text' ); ?>><?php esc_html_e( 'Text / Artikel', 'theme-course-pro' ); ?></option>
                    <option value="audio" <?php selected( $lesson_type, 'audio' ); ?>><?php esc_html_e( 'Audio / Podcast', 'theme-course-pro' ); ?></option>
                    <option value="pdf" <?php selected( $lesson_type, 'pdf' ); ?>><?php esc_html_e( 'PDF', 'theme-course-pro' ); ?></option>
                    <option value="quiz" <?php selected( $lesson_type, 'quiz' ); ?>><?php esc_html_e( 'Quiz', 'theme-course-pro' ); ?></option>
                    <option value="assignment" <?php selected( $lesson_type, 'assignment' ); ?>><?php esc_html_e( 'Aufgabe', 'theme-course-pro' ); ?></option>
                    <option value="live" <?php selected( $lesson_type, 'live' ); ?>><?php esc_html_e( 'Live-Session', 'theme-course-pro' ); ?></option>
                </select>
            </p>
            
            <p>
                <label for="tcp_lesson_duration"><strong><?php esc_html_e( 'Dauer (Minuten)', 'theme-course-pro' ); ?></strong></label><br>
                <input type="number" id="tcp_lesson_duration" name="tcp_lesson_duration" value="<?php echo esc_attr( $duration ); ?>" class="small-text" min="0">
            </p>
            
            <p>
                <label for="tcp_lesson_order"><strong><?php esc_html_e( 'Reihenfolge', 'theme-course-pro' ); ?></strong></label><br>
                <input type="number" id="tcp_lesson_order" name="tcp_lesson_order" value="<?php echo esc_attr( $order ); ?>" class="small-text" min="0">
            </p>
            
            <p>
                <label>
                    <input type="checkbox" name="tcp_lesson_is_preview" value="1" <?php checked( $is_preview, '1' ); ?>>
                    <strong><?php esc_html_e( 'Kostenlose Vorschau', 'theme-course-pro' ); ?></strong>
                </label><br>
                <span class="description"><?php esc_html_e( 'Diese Lektion kann ohne Kauf angesehen werden.', 'theme-course-pro' ); ?></span>
            </p>
            
            <?php 
            // Quiz-Auswahl (nur wenn Typ nicht Quiz ist)
            $quiz_id = get_post_meta( $post->ID, '_tcp_quiz_id', true );
            $quizzes = get_posts( array(
                'post_type'      => 'tcp_quiz',
                'posts_per_page' => -1,
                'orderby'        => 'title',
                'order'          => 'ASC',
            ) );
            ?>
            <p class="tcp-quiz-selector" style="<?php echo $lesson_type === 'quiz' ? 'display:none;' : ''; ?>">
                <label for="tcp_quiz_id"><strong><?php esc_html_e( 'Quiz nach Lektion (optional)', 'theme-course-pro' ); ?></strong></label><br>
                <select id="tcp_quiz_id" name="tcp_quiz_id" style="width: 100%;">
                    <option value=""><?php esc_html_e( '— Kein Quiz —', 'theme-course-pro' ); ?></option>
                    <?php foreach ( $quizzes as $quiz ) : ?>
                        <option value="<?php echo esc_attr( $quiz->ID ); ?>" <?php selected( $quiz_id, $quiz->ID ); ?>>
                            <?php echo esc_html( $quiz->post_title ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="description"><?php esc_html_e( 'Quiz wird nach dem Lektionsinhalt angezeigt.', 'theme-course-pro' ); ?></span>
            </p>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('#tcp_lesson_type').on('change', function() {
                if ($(this).val() === 'quiz') {
                    $('.tcp-quiz-selector').hide();
                } else {
                    $('.tcp-quiz-selector').show();
                }
            });
        });
        </script>
        <?php
    }

    /**
     * Render Kurs Meta Box
     *
     * @param WP_Post $post Post-Objekt
     */
    public function render_course_meta_box( $post ) {
        $course_id = get_post_meta( $post->ID, '_tcp_lesson_course_id', true );
        $section_id = get_post_meta( $post->ID, '_tcp_lesson_section_id', true );
        
        // Prüfe ob Section über URL-Parameter gesetzt wurde
        if ( ! $section_id && isset( $_GET['section'] ) ) {
            $section_id = absint( $_GET['section'] );
            $section = get_post( $section_id );
            if ( $section && $section->post_type === 'tcp_section' ) {
                $course_id = $section->post_parent;
            }
        }
        
        $courses = get_posts( array(
            'post_type'      => 'tcp_course',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ) );
        ?>
        <p>
            <label for="tcp_lesson_course_id"><strong><?php esc_html_e( 'Kurs', 'theme-course-pro' ); ?></strong></label><br>
            <select id="tcp_lesson_course_id" name="tcp_lesson_course_id" style="width: 100%;">
                <option value=""><?php esc_html_e( '— Kurs auswählen —', 'theme-course-pro' ); ?></option>
                <?php foreach ( $courses as $course ) : ?>
                    <option value="<?php echo esc_attr( $course->ID ); ?>" <?php selected( $course_id, $course->ID ); ?>>
                        <?php echo esc_html( $course->post_title ); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        
        <p id="tcp_section_wrapper" style="<?php echo ! $course_id ? 'display:none;' : ''; ?>">
            <label for="tcp_lesson_section_id"><strong><?php esc_html_e( 'Sektion (optional)', 'theme-course-pro' ); ?></strong></label><br>
            <select id="tcp_lesson_section_id" name="tcp_lesson_section_id" style="width: 100%;">
                <option value=""><?php esc_html_e( '— Keine Sektion —', 'theme-course-pro' ); ?></option>
                <?php
                if ( $course_id ) {
                    $sections = get_posts( array(
                        'post_type'   => 'tcp_section',
                        'post_parent' => $course_id,
                        'posts_per_page' => -1,
                        'orderby'     => 'menu_order',
                        'order'       => 'ASC',
                    ) );
                    foreach ( $sections as $section ) {
                        printf(
                            '<option value="%d" %s>%s</option>',
                            $section->ID,
                            selected( $section_id, $section->ID, false ),
                            esc_html( $section->post_title )
                        );
                    }
                }
                ?>
            </select>
            <span class="description"><?php esc_html_e( 'Ordne die Lektion einer Sektion im Kurs zu.', 'theme-course-pro' ); ?></span>
        </p>
        
        <script>
        jQuery(function($) {
            $('#tcp_lesson_course_id').on('change', function() {
                var courseId = $(this).val();
                var $wrapper = $('#tcp_section_wrapper');
                var $select = $('#tcp_lesson_section_id');
                
                if (!courseId) {
                    $wrapper.hide();
                    return;
                }
                
                $wrapper.show();
                $select.html('<option value=""><?php esc_html_e( 'Lädt...', 'theme-course-pro' ); ?></option>');
                
                $.post(ajaxurl, {
                    action: 'tcp_get_course_sections',
                    course_id: courseId,
                    nonce: '<?php echo wp_create_nonce( 'tcp_get_sections' ); ?>'
                }, function(response) {
                    if (response.success) {
                        var html = '<option value=""><?php esc_html_e( '— Keine Sektion —', 'theme-course-pro' ); ?></option>';
                        $.each(response.data, function(i, section) {
                            html += '<option value="' + section.id + '">' + section.title + '</option>';
                        });
                        $select.html(html);
                    }
                });
            });
        });
        </script>
        <?php
    }

    /**
     * Render Media Meta Box
     *
     * @param WP_Post $post Post-Objekt
     */
    public function render_media_meta_box( $post ) {
        $video_type   = get_post_meta( $post->ID, '_tcp_lesson_video_type', true ) ?: 'url';
        $video_url    = get_post_meta( $post->ID, '_tcp_lesson_video_url', true );
        $video_id     = get_post_meta( $post->ID, '_tcp_lesson_video_id', true );
        $audio_url    = get_post_meta( $post->ID, '_tcp_lesson_audio_url', true );
        $pdf_url      = get_post_meta( $post->ID, '_tcp_lesson_pdf_url', true );
        ?>
        <div class="tcp-media-box">
            <!-- Video -->
            <div class="tcp-media-section tcp-video-section">
                <h4><?php esc_html_e( 'Video', 'theme-course-pro' ); ?></h4>
                
                <p>
                    <label><strong><?php esc_html_e( 'Video-Quelle', 'theme-course-pro' ); ?></strong></label><br>
                    <label><input type="radio" name="tcp_lesson_video_type" value="url" <?php checked( $video_type, 'url' ); ?>> <?php esc_html_e( 'URL (YouTube, Vimeo, etc.)', 'theme-course-pro' ); ?></label><br>
                    <label><input type="radio" name="tcp_lesson_video_type" value="upload" <?php checked( $video_type, 'upload' ); ?>> <?php esc_html_e( 'Selbst gehostet', 'theme-course-pro' ); ?></label>
                </p>
                
                <p class="tcp-video-url-field">
                    <label for="tcp_lesson_video_url"><strong><?php esc_html_e( 'Video-URL', 'theme-course-pro' ); ?></strong></label><br>
                    <input type="url" id="tcp_lesson_video_url" name="tcp_lesson_video_url" value="<?php echo esc_url( $video_url ); ?>" class="large-text" placeholder="https://youtube.com/watch?v=...">
                </p>
                
                <p class="tcp-video-upload-field">
                    <label for="tcp_lesson_video_id"><strong><?php esc_html_e( 'Video-Datei', 'theme-course-pro' ); ?></strong></label><br>
                    <input type="hidden" id="tcp_lesson_video_id" name="tcp_lesson_video_id" value="<?php echo esc_attr( $video_id ); ?>">
                    <button type="button" class="button tcp-upload-video"><?php esc_html_e( 'Video auswählen', 'theme-course-pro' ); ?></button>
                    <span class="tcp-video-filename"><?php echo $video_id ? basename( wp_get_attachment_url( $video_id ) ) : ''; ?></span>
                </p>
            </div>
            
            <hr>
            
            <!-- Audio -->
            <div class="tcp-media-section tcp-audio-section">
                <h4><?php esc_html_e( 'Audio', 'theme-course-pro' ); ?></h4>
                <p>
                    <label for="tcp_lesson_audio_url"><strong><?php esc_html_e( 'Audio-URL', 'theme-course-pro' ); ?></strong></label><br>
                    <input type="url" id="tcp_lesson_audio_url" name="tcp_lesson_audio_url" value="<?php echo esc_url( $audio_url ); ?>" class="large-text">
                    <button type="button" class="button tcp-upload-audio"><?php esc_html_e( 'Audio auswählen', 'theme-course-pro' ); ?></button>
                </p>
            </div>
            
            <hr>
            
            <!-- PDF -->
            <div class="tcp-media-section tcp-pdf-section">
                <h4><?php esc_html_e( 'PDF', 'theme-course-pro' ); ?></h4>
                <p>
                    <label for="tcp_lesson_pdf_url"><strong><?php esc_html_e( 'PDF-URL', 'theme-course-pro' ); ?></strong></label><br>
                    <input type="url" id="tcp_lesson_pdf_url" name="tcp_lesson_pdf_url" value="<?php echo esc_url( $pdf_url ); ?>" class="large-text">
                    <button type="button" class="button tcp-upload-pdf"><?php esc_html_e( 'PDF auswählen', 'theme-course-pro' ); ?></button>
                </p>
            </div>
        </div>
        <?php
    }

    /**
     * Render Downloads Meta Box
     *
     * @param WP_Post $post Post-Objekt
     */
    public function render_downloads_meta_box( $post ) {
        $downloads = get_post_meta( $post->ID, '_tcp_lesson_downloads', true ) ?: array();
        ?>
        <div id="tcp-downloads-list">
            <?php if ( ! empty( $downloads ) ) : ?>
                <?php foreach ( $downloads as $index => $download ) : ?>
                    <div class="tcp-download-item">
                        <input type="text" name="tcp_lesson_downloads[<?php echo $index; ?>][title]" value="<?php echo esc_attr( $download['title'] ); ?>" placeholder="<?php esc_attr_e( 'Titel', 'theme-course-pro' ); ?>">
                        <input type="url" name="tcp_lesson_downloads[<?php echo $index; ?>][url]" value="<?php echo esc_url( $download['url'] ); ?>" placeholder="<?php esc_attr_e( 'URL', 'theme-course-pro' ); ?>">
                        <button type="button" class="button tcp-remove-download">&times;</button>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <button type="button" class="button tcp-add-download"><?php esc_html_e( '+ Download hinzufügen', 'theme-course-pro' ); ?></button>
        
        <style>
            .tcp-download-item { display: flex; gap: 10px; margin-bottom: 10px; }
            .tcp-download-item input[type="text"] { flex: 1; }
            .tcp-download-item input[type="url"] { flex: 2; }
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
        if ( ! isset( $_POST['tcp_lesson_settings_nonce'] ) || ! wp_verify_nonce( $_POST['tcp_lesson_settings_nonce'], 'tcp_lesson_settings_nonce' ) ) {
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
        
        // Speichere Felder
        $fields = array(
            'tcp_lesson_type'       => '_tcp_lesson_type',
            'tcp_lesson_duration'   => '_tcp_lesson_duration',
            'tcp_lesson_order'      => '_tcp_lesson_order',
            'tcp_lesson_is_preview' => '_tcp_lesson_is_preview',
            'tcp_lesson_course_id'  => '_tcp_lesson_course_id',
            'tcp_lesson_section_id' => '_tcp_lesson_section_id',
            'tcp_lesson_video_type' => '_tcp_lesson_video_type',
            'tcp_lesson_video_url'  => '_tcp_lesson_video_url',
            'tcp_lesson_video_id'   => '_tcp_lesson_video_id',
            'tcp_lesson_audio_url'  => '_tcp_lesson_audio_url',
            'tcp_lesson_pdf_url'    => '_tcp_lesson_pdf_url',
            'tcp_quiz_id'           => '_tcp_quiz_id',
        );
        
        foreach ( $fields as $post_key => $meta_key ) {
            if ( isset( $_POST[ $post_key ] ) ) {
                $value = $_POST[ $post_key ];
                if ( strpos( $meta_key, '_url' ) !== false ) {
                    $value = esc_url_raw( $value );
                } else {
                    $value = sanitize_text_field( $value );
                }
                update_post_meta( $post_id, $meta_key, $value );
            } else {
                delete_post_meta( $post_id, $meta_key );
            }
        }
        
        // Speichere Downloads
        if ( isset( $_POST['tcp_lesson_downloads'] ) && is_array( $_POST['tcp_lesson_downloads'] ) ) {
            $downloads = array();
            foreach ( $_POST['tcp_lesson_downloads'] as $download ) {
                if ( ! empty( $download['url'] ) ) {
                    $downloads[] = array(
                        'title' => sanitize_text_field( $download['title'] ),
                        'url'   => esc_url_raw( $download['url'] ),
                    );
                }
            }
            update_post_meta( $post_id, '_tcp_lesson_downloads', $downloads );
        }
    }

    /**
     * Hole Lektionen für einen Kurs
     *
     * @param int $course_id Kurs-ID
     * @return array
     */
    public static function get_lessons_by_course( $course_id ) {
        return get_posts( array(
            'post_type'      => self::$post_type,
            'posts_per_page' => -1,
            'meta_key'       => '_tcp_lesson_course_id',
            'meta_value'     => $course_id,
            'orderby'        => 'meta_value_num',
            'meta_key'       => '_tcp_lesson_order',
            'order'          => 'ASC',
        ) );
    }
}
