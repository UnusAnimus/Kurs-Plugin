<?php
/**
 * Section Custom Post Type
 *
 * Sections are used to group lessons within a course.
 * They are hierarchical and can be nested under a course.
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Section Post Type Klasse
 */
class TCP_Section {

    /**
     * Post Type Name
     *
     * @var string
     */
    public static $post_type = 'tcp_section';

    /**
     * Konstruktor
     */
    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        add_action( 'save_post_' . self::$post_type, array( $this, 'save_meta_boxes' ), 10, 2 );
    }

    /**
     * Registriere den Post Type
     */
    public function register() {
        $labels = array(
            'name'                  => _x( 'Sektionen', 'Post Type General Name', 'theme-course-pro' ),
            'singular_name'         => _x( 'Sektion', 'Post Type Singular Name', 'theme-course-pro' ),
            'menu_name'             => __( 'Sektionen', 'theme-course-pro' ),
            'name_admin_bar'        => __( 'Sektion', 'theme-course-pro' ),
            'archives'              => __( 'Sektionen-Archiv', 'theme-course-pro' ),
            'attributes'            => __( 'Sektions-Attribute', 'theme-course-pro' ),
            'parent_item_colon'     => __( 'Übergeordneter Kurs:', 'theme-course-pro' ),
            'all_items'             => __( 'Alle Sektionen', 'theme-course-pro' ),
            'add_new_item'          => __( 'Neue Sektion hinzufügen', 'theme-course-pro' ),
            'add_new'               => __( 'Neue Sektion', 'theme-course-pro' ),
            'new_item'              => __( 'Neue Sektion', 'theme-course-pro' ),
            'edit_item'             => __( 'Sektion bearbeiten', 'theme-course-pro' ),
            'update_item'           => __( 'Sektion aktualisieren', 'theme-course-pro' ),
            'view_item'             => __( 'Sektion ansehen', 'theme-course-pro' ),
            'view_items'            => __( 'Sektionen ansehen', 'theme-course-pro' ),
            'search_items'          => __( 'Sektionen durchsuchen', 'theme-course-pro' ),
            'not_found'             => __( 'Keine Sektionen gefunden', 'theme-course-pro' ),
            'not_found_in_trash'    => __( 'Keine Sektionen im Papierkorb gefunden', 'theme-course-pro' ),
            'featured_image'        => __( 'Sektionsbild', 'theme-course-pro' ),
            'set_featured_image'    => __( 'Sektionsbild festlegen', 'theme-course-pro' ),
            'remove_featured_image' => __( 'Sektionsbild entfernen', 'theme-course-pro' ),
            'use_featured_image'    => __( 'Als Sektionsbild verwenden', 'theme-course-pro' ),
            'insert_into_item'      => __( 'In Sektion einfügen', 'theme-course-pro' ),
            'uploaded_to_this_item' => __( 'Zu dieser Sektion hochgeladen', 'theme-course-pro' ),
            'items_list'            => __( 'Sektionsliste', 'theme-course-pro' ),
            'items_list_navigation' => __( 'Sektionslisten-Navigation', 'theme-course-pro' ),
            'filter_items_list'     => __( 'Sektionsliste filtern', 'theme-course-pro' ),
        );
        
        $args = array(
            'label'               => __( 'Sektion', 'theme-course-pro' ),
            'description'         => __( 'Kurs-Sektionen zum Gruppieren von Lektionen', 'theme-course-pro' ),
            'labels'              => $labels,
            'supports'            => array( 'title', 'editor', 'page-attributes' ),
            'hierarchical'        => true, // Wichtig: Ermöglicht post_parent für Kurse
            'public'              => false,
            'show_ui'             => true,
            'show_in_menu'        => false, // Wird im TCP-Menü angezeigt
            'menu_position'       => 26,
            'menu_icon'           => 'dashicons-list-view',
            'show_in_admin_bar'   => false,
            'show_in_nav_menus'   => false,
            'can_export'          => true,
            'has_archive'         => false,
            'exclude_from_search' => true,
            'publicly_queryable'  => false,
            'capability_type'     => 'post',
            'show_in_rest'        => true,
            'rewrite'             => false,
        );
        
        register_post_type( self::$post_type, $args );
    }

    /**
     * Füge Meta Boxes hinzu
     */
    public function add_meta_boxes() {
        // Sektions-Einstellungen
        add_meta_box(
            'tcp_section_settings',
            __( 'Sektions-Einstellungen', 'theme-course-pro' ),
            array( $this, 'render_settings_meta_box' ),
            self::$post_type,
            'normal',
            'high'
        );
        
        // Zugehöriger Kurs
        add_meta_box(
            'tcp_section_course',
            __( 'Zugehöriger Kurs', 'theme-course-pro' ),
            array( $this, 'render_course_meta_box' ),
            self::$post_type,
            'side',
            'high'
        );
        
        // Lektionen in dieser Sektion
        add_meta_box(
            'tcp_section_lessons',
            __( 'Lektionen', 'theme-course-pro' ),
            array( $this, 'render_lessons_meta_box' ),
            self::$post_type,
            'normal',
            'default'
        );
    }

    /**
     * Render Sektions-Einstellungen Meta Box
     *
     * @param WP_Post $post Post-Objekt
     */
    public function render_settings_meta_box( $post ) {
        wp_nonce_field( 'tcp_section_settings_nonce', 'tcp_section_settings_nonce' );
        
        $section_order = get_post_meta( $post->ID, '_tcp_section_order', true );
        $section_icon  = get_post_meta( $post->ID, '_tcp_section_icon', true ) ?: 'book';
        $is_locked     = get_post_meta( $post->ID, '_tcp_section_locked', true );
        $unlock_after  = get_post_meta( $post->ID, '_tcp_section_unlock_after', true );
        ?>
        <div class="tcp-meta-box-content">
            <p>
                <label for="tcp_section_order"><strong><?php esc_html_e( 'Reihenfolge', 'theme-course-pro' ); ?></strong></label><br>
                <input type="number" id="tcp_section_order" name="tcp_section_order" value="<?php echo esc_attr( $section_order ); ?>" class="small-text" min="0">
                <span class="description"><?php esc_html_e( 'Position der Sektion im Kurs', 'theme-course-pro' ); ?></span>
            </p>
            
            <p>
                <label for="tcp_section_icon"><strong><?php esc_html_e( 'Icon', 'theme-course-pro' ); ?></strong></label><br>
                <input type="text" id="tcp_section_icon" name="tcp_section_icon" value="<?php echo esc_attr( $section_icon ); ?>" class="small-text">
                <span class="description"><?php esc_html_e( 'z.B. book, book-open, target, star', 'theme-course-pro' ); ?></span>
            </p>
            
            <p>
                <label>
                    <input type="checkbox" name="tcp_section_locked" value="1" <?php checked( $is_locked, '1' ); ?>>
                    <strong><?php esc_html_e( 'Sektion sperren', 'theme-course-pro' ); ?></strong>
                </label><br>
                <span class="description"><?php esc_html_e( 'Diese Sektion wird erst nach Abschluss der vorherigen freigeschaltet.', 'theme-course-pro' ); ?></span>
            </p>
            
            <p class="tcp-unlock-field" style="<?php echo ! $is_locked ? 'display:none;' : ''; ?>">
                <label for="tcp_section_unlock_after"><strong><?php esc_html_e( 'Freischalten nach Sektion', 'theme-course-pro' ); ?></strong></label><br>
                <?php
                $course_id = $post->post_parent ?: get_post_meta( $post->ID, '_tcp_section_course_id', true );
                $sections = self::get_sections_by_course( $course_id );
                ?>
                <select id="tcp_section_unlock_after" name="tcp_section_unlock_after">
                    <option value=""><?php esc_html_e( '— Automatisch (vorherige Sektion) —', 'theme-course-pro' ); ?></option>
                    <?php foreach ( $sections as $section ) : ?>
                        <?php if ( $section->ID !== $post->ID ) : ?>
                            <option value="<?php echo esc_attr( $section->ID ); ?>" <?php selected( $unlock_after, $section->ID ); ?>>
                                <?php echo esc_html( $section->post_title ); ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </p>
        </div>
        
        <script>
        jQuery(function($) {
            $('input[name="tcp_section_locked"]').on('change', function() {
                $('.tcp-unlock-field').toggle($(this).is(':checked'));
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
        // Verwende post_parent oder Meta-Key als Fallback
        $course_id = $post->post_parent ?: get_post_meta( $post->ID, '_tcp_section_course_id', true );
        
        $courses = get_posts( array(
            'post_type'      => 'tcp_course',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ) );
        ?>
        <p>
            <select id="tcp_section_course_id" name="tcp_section_course_id" style="width: 100%;">
                <option value=""><?php esc_html_e( '— Kurs auswählen —', 'theme-course-pro' ); ?></option>
                <?php foreach ( $courses as $course ) : ?>
                    <option value="<?php echo esc_attr( $course->ID ); ?>" <?php selected( $course_id, $course->ID ); ?>>
                        <?php echo esc_html( $course->post_title ); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p class="description">
            <?php esc_html_e( 'Die Sektion wird als Kind des Kurses gespeichert.', 'theme-course-pro' ); ?>
        </p>
        <?php
    }

    /**
     * Render Lektionen Meta Box
     *
     * @param WP_Post $post Post-Objekt
     */
    public function render_lessons_meta_box( $post ) {
        // Hole Lektionen, die zu dieser Sektion gehören
        $lessons = get_posts( array(
            'post_type'      => 'tcp_lesson',
            'posts_per_page' => -1,
            'meta_key'       => '_tcp_lesson_section_id',
            'meta_value'     => $post->ID,
            'orderby'        => 'meta_value_num',
            'meta_key'       => '_tcp_lesson_order',
            'order'          => 'ASC',
        ) );
        
        if ( empty( $lessons ) ) {
            echo '<p>' . esc_html__( 'Noch keine Lektionen in dieser Sektion.', 'theme-course-pro' ) . '</p>';
            echo '<p><a href="' . esc_url( admin_url( 'post-new.php?post_type=tcp_lesson&section=' . $post->ID ) ) . '" class="button">';
            echo esc_html__( '+ Lektion hinzufügen', 'theme-course-pro' );
            echo '</a></p>';
            return;
        }
        
        echo '<ul id="tcp-section-lessons" class="tcp-sortable-list">';
        foreach ( $lessons as $lesson ) {
            $lesson_type = get_post_meta( $lesson->ID, '_tcp_lesson_type', true ) ?: 'video';
            $type_icon = $this->get_lesson_type_icon( $lesson_type );
            ?>
            <li data-lesson-id="<?php echo esc_attr( $lesson->ID ); ?>">
                <span class="tcp-drag-handle">☰</span>
                <span class="tcp-lesson-type"><?php echo esc_html( $type_icon ); ?></span>
                <a href="<?php echo esc_url( get_edit_post_link( $lesson->ID ) ); ?>">
                    <?php echo esc_html( $lesson->post_title ); ?>
                </a>
                <span class="tcp-lesson-status <?php echo esc_attr( $lesson->post_status ); ?>">
                    <?php echo $lesson->post_status === 'publish' ? '✓' : '○'; ?>
                </span>
            </li>
            <?php
        }
        echo '</ul>';
        
        echo '<p style="margin-top: 15px;"><a href="' . esc_url( admin_url( 'post-new.php?post_type=tcp_lesson&section=' . $post->ID ) ) . '" class="button">';
        echo esc_html__( '+ Lektion hinzufügen', 'theme-course-pro' );
        echo '</a></p>';
        
        ?>
        <style>
            .tcp-sortable-list { margin: 0; padding: 0; list-style: none; }
            .tcp-sortable-list li { 
                padding: 10px; 
                background: #f9f9f9; 
                border: 1px solid #ddd; 
                margin-bottom: 5px; 
                display: flex;
                align-items: center;
                gap: 10px;
            }
            .tcp-sortable-list li:hover { background: #fff; }
            .tcp-drag-handle { cursor: move; color: #999; }
            .tcp-lesson-type { font-size: 18px; }
            .tcp-lesson-status { margin-left: auto; }
            .tcp-lesson-status.publish { color: #46b450; }
            .tcp-lesson-status.draft { color: #999; }
        </style>
        <?php
    }

    /**
     * Get lesson type icon
     *
     * @param string $type Lesson type
     * @return string Icon
     */
    private function get_lesson_type_icon( $type ) {
        $icons = array(
            'video'      => 'video',
            'text'       => 'file-text',
            'audio'      => 'headphones',
            'pdf'        => 'file',
            'quiz'       => 'help-circle',
            'assignment' => 'clipboard',
            'live'       => 'radio',
        );
        
        $icon_name = isset( $icons[ $type ] ) ? $icons[ $type ] : 'file';
        return TCP_Icons::get( $icon_name, 18 );
    }

    /**
     * Speichere Meta Box Daten
     *
     * @param int     $post_id Post ID
     * @param WP_Post $post    Post-Objekt
     */
    public function save_meta_boxes( $post_id, $post ) {
        // Prüfe Nonce
        if ( ! isset( $_POST['tcp_section_settings_nonce'] ) || ! wp_verify_nonce( $_POST['tcp_section_settings_nonce'], 'tcp_section_settings_nonce' ) ) {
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
        
        // Speichere Kurs als post_parent
        if ( isset( $_POST['tcp_section_course_id'] ) && ! empty( $_POST['tcp_section_course_id'] ) ) {
            $course_id = absint( $_POST['tcp_section_course_id'] );
            
            // Update post_parent
            wp_update_post( array(
                'ID'          => $post_id,
                'post_parent' => $course_id,
            ) );
            
            // Auch als Meta speichern für Fallback
            update_post_meta( $post_id, '_tcp_section_course_id', $course_id );
        }
        
        // Speichere andere Felder
        $fields = array(
            'tcp_section_order'        => '_tcp_section_order',
            'tcp_section_icon'         => '_tcp_section_icon',
            'tcp_section_locked'       => '_tcp_section_locked',
            'tcp_section_unlock_after' => '_tcp_section_unlock_after',
        );
        
        foreach ( $fields as $post_key => $meta_key ) {
            if ( isset( $_POST[ $post_key ] ) ) {
                $value = sanitize_text_field( $_POST[ $post_key ] );
                update_post_meta( $post_id, $meta_key, $value );
            } else {
                delete_post_meta( $post_id, $meta_key );
            }
        }
    }

    /**
     * Hole Sektionen für einen Kurs
     *
     * @param int $course_id Kurs-ID
     * @return array
     */
    public static function get_sections_by_course( $course_id ) {
        if ( ! $course_id ) {
            return array();
        }
        
        return get_posts( array(
            'post_type'      => self::$post_type,
            'post_parent'    => $course_id,
            'posts_per_page' => -1,
            'orderby'        => 'meta_value_num menu_order',
            'meta_key'       => '_tcp_section_order',
            'order'          => 'ASC',
        ) );
    }

    /**
     * Prüfe ob Sektion freigeschaltet ist
     *
     * @param int $section_id Sektions-ID
     * @param int $user_id User-ID
     * @return bool
     */
    public static function is_section_unlocked( $section_id, $user_id ) {
        $is_locked = get_post_meta( $section_id, '_tcp_section_locked', true );
        
        if ( ! $is_locked ) {
            return true; // Nicht gesperrt
        }
        
        $unlock_after = get_post_meta( $section_id, '_tcp_section_unlock_after', true );
        $section = get_post( $section_id );
        
        if ( ! $section ) {
            return false;
        }
        
        $course_id = $section->post_parent;
        
        if ( $unlock_after ) {
            // Prüfe ob spezifische Sektion abgeschlossen ist
            return self::is_section_completed( $unlock_after, $user_id );
        }
        
        // Prüfe ob vorherige Sektion abgeschlossen ist
        $sections = self::get_sections_by_course( $course_id );
        $prev_section = null;
        
        foreach ( $sections as $s ) {
            if ( $s->ID == $section_id ) {
                break;
            }
            $prev_section = $s;
        }
        
        if ( ! $prev_section ) {
            return true; // Erste Sektion ist immer freigeschaltet
        }
        
        return self::is_section_completed( $prev_section->ID, $user_id );
    }

    /**
     * Prüfe ob Sektion abgeschlossen ist
     *
     * @param int $section_id Sektions-ID
     * @param int $user_id User-ID
     * @return bool
     */
    public static function is_section_completed( $section_id, $user_id ) {
        // Hole alle Lektionen der Sektion
        $lessons = get_posts( array(
            'post_type'      => 'tcp_lesson',
            'posts_per_page' => -1,
            'meta_key'       => '_tcp_lesson_section_id',
            'meta_value'     => $section_id,
            'fields'         => 'ids',
        ) );
        
        if ( empty( $lessons ) ) {
            return true; // Keine Lektionen = abgeschlossen
        }
        
        // Hole Fortschritt des Users
        $section = get_post( $section_id );
        if ( ! $section ) {
            return false;
        }
        
        $course_id = $section->post_parent;
        $progress = TCP_Progress::instance()->get_progress( $user_id, $course_id );
        
        if ( ! $progress ) {
            return false;
        }
        
        $completed_lessons = json_decode( $progress->completed_lessons, true ) ?: array();
        
        // Prüfe ob alle Lektionen abgeschlossen sind
        foreach ( $lessons as $lesson_id ) {
            if ( ! in_array( $lesson_id, $completed_lessons ) ) {
                return false;
            }
        }
        
        return true;
    }

    /**
     * Hole Anzahl der Lektionen in einer Sektion
     *
     * @param int $section_id Sektions-ID
     * @return int
     */
    public static function get_lesson_count( $section_id ) {
        return count( get_posts( array(
            'post_type'      => 'tcp_lesson',
            'posts_per_page' => -1,
            'meta_key'       => '_tcp_lesson_section_id',
            'meta_value'     => $section_id,
            'fields'         => 'ids',
        ) ) );
    }

    /**
     * Hole Gesamtdauer einer Sektion
     *
     * @param int $section_id Sektions-ID
     * @return int Dauer in Minuten
     */
    public static function get_total_duration( $section_id ) {
        $lessons = get_posts( array(
            'post_type'      => 'tcp_lesson',
            'posts_per_page' => -1,
            'meta_key'       => '_tcp_lesson_section_id',
            'meta_value'     => $section_id,
        ) );
        
        $total = 0;
        foreach ( $lessons as $lesson ) {
            $duration = get_post_meta( $lesson->ID, '_tcp_lesson_duration', true );
            $total += absint( $duration );
        }
        
        return $total;
    }
}
