<?php
/**
 * Notizen & Lesezeichen Klasse
 * 
 * Ermöglicht Schülern, Notizen und Lesezeichen zu erstellen
 *
 * @package ThemeCoursePro
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TCP_Notes {

    /**
     * Instanz
     *
     * @var TCP_Notes
     */
    private static $instance = null;

    /**
     * Singleton Instanz
     *
     * @return TCP_Notes
     */
    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Konstruktor
     */
    private function __construct() {
        $this->init_hooks();
    }

    /**
     * Hooks initialisieren
     */
    private function init_hooks() {
        // AJAX Handler
        add_action( 'wp_ajax_tcp_save_note', array( $this, 'ajax_save_note' ) );
        add_action( 'wp_ajax_tcp_save_notes', array( $this, 'ajax_save_notes_simple' ) );
        add_action( 'wp_ajax_tcp_get_notes', array( $this, 'ajax_get_notes' ) );
        // Note: tcp_delete_note und tcp_toggle_bookmark werden im Course Player registriert
        add_action( 'wp_ajax_tcp_get_bookmarks', array( $this, 'ajax_get_bookmarks' ) );
        add_action( 'wp_ajax_tcp_export_notes', array( $this, 'ajax_export_notes' ) );
        
        // Shortcodes
        add_shortcode( 'tcp_notes', array( $this, 'shortcode_notes' ) );
        add_shortcode( 'tcp_bookmarks', array( $this, 'shortcode_bookmarks' ) );
        add_shortcode( 'tcp_note_editor', array( $this, 'shortcode_note_editor' ) );
    }

    /**
     * Notiz speichern
     *
     * @param int    $user_id User-ID
     * @param int    $lesson_id Lektions-ID
     * @param string $content Notizinhalt
     * @param int    $note_id Notiz-ID (für Update)
     * @param array  $meta Zusätzliche Metadaten
     * @return int|WP_Error Notiz-ID oder Fehler
     */
    public function save_note( $user_id, $lesson_id, $content, $note_id = 0, $meta = array() ) {
        global $wpdb;
        
        // Kurs ermitteln - unterstütze beide Meta-Keys für Kompatibilität
        $course_id = get_post_meta( $lesson_id, '_tcp_lesson_course_id', true );
        if ( ! $course_id ) {
            $course_id = get_post_meta( $lesson_id, '_tcp_course_id', true );
        }
        
        $defaults = array(
            'timestamp'     => '', // Zeitstempel im Video
            'highlight'     => '', // Markierter Text
            'color'         => 'yellow',
            'is_important'  => false,
        );
        
        $meta = wp_parse_args( $meta, $defaults );
        
        $data = array(
            'user_id'       => $user_id,
            'lesson_id'     => $lesson_id,
            'course_id'     => $course_id,
            'content'       => $content,
            'timestamp'     => $meta['timestamp'],
            'highlight'     => $meta['highlight'],
            'color'         => $meta['color'],
            'is_important'  => $meta['is_important'] ? 1 : 0,
            'updated_at'    => current_time( 'mysql' ),
        );
        
        $format = array( '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%s' );
        
        if ( $note_id ) {
            // Update
            $result = $wpdb->update(
                $wpdb->prefix . 'tcp_notes',
                $data,
                array( 'id' => $note_id, 'user_id' => $user_id ),
                $format,
                array( '%d', '%d' )
            );
            
            return $result !== false ? $note_id : new WP_Error( 'update_failed', __( 'Notiz konnte nicht aktualisiert werden.', 'theme-course-pro' ) );
        } else {
            // Insert
            $data['created_at'] = current_time( 'mysql' );
            $format[] = '%s';
            
            $result = $wpdb->insert(
                $wpdb->prefix . 'tcp_notes',
                $data,
                $format
            );
            
            return $result ? $wpdb->insert_id : new WP_Error( 'insert_failed', __( 'Notiz konnte nicht gespeichert werden.', 'theme-course-pro' ) );
        }
    }

    /**
     * Notiz löschen
     *
     * @param int $user_id User-ID
     * @param int $note_id Notiz-ID
     * @return bool
     */
    public function delete_note( $user_id, $note_id ) {
        global $wpdb;
        
        $result = $wpdb->delete(
            $wpdb->prefix . 'tcp_notes',
            array( 'id' => $note_id, 'user_id' => $user_id ),
            array( '%d', '%d' )
        );
        
        return $result !== false;
    }

    /**
     * Notizen für Lektion abrufen
     *
     * @param int $user_id User-ID
     * @param int $lesson_id Lektions-ID
     * @return array Notizen
     */
    public function get_lesson_notes( $user_id, $lesson_id ) {
        global $wpdb;
        
        $notes = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tcp_notes 
             WHERE user_id = %d AND lesson_id = %d
             ORDER BY created_at DESC",
            $user_id,
            $lesson_id
        ), ARRAY_A );
        
        return $notes ?: array();
    }

    /**
     * Notizen für Kurs abrufen
     *
     * @param int $user_id User-ID
     * @param int $course_id Kurs-ID
     * @return array Notizen
     */
    public function get_course_notes( $user_id, $course_id ) {
        global $wpdb;
        
        $notes = $wpdb->get_results( $wpdb->prepare(
            "SELECT n.*, p.post_title as lesson_title
             FROM {$wpdb->prefix}tcp_notes n
             LEFT JOIN {$wpdb->posts} p ON n.lesson_id = p.ID
             WHERE n.user_id = %d AND n.course_id = %d
             ORDER BY n.created_at DESC",
            $user_id,
            $course_id
        ), ARRAY_A );
        
        return $notes ?: array();
    }

    /**
     * Alle Notizen eines Users abrufen
     *
     * @param int   $user_id User-ID
     * @param array $args Argumente
     * @return array Notizen
     */
    public function get_user_notes( $user_id, $args = array() ) {
        global $wpdb;
        
        $defaults = array(
            'limit'     => 50,
            'offset'    => 0,
            'order'     => 'DESC',
            'important' => null,
            'search'    => '',
        );
        
        $args = wp_parse_args( $args, $defaults );
        
        $where = array( 'n.user_id = %d' );
        $values = array( $user_id );
        
        if ( $args['important'] !== null ) {
            $where[] = 'n.is_important = %d';
            $values[] = $args['important'] ? 1 : 0;
        }
        
        if ( ! empty( $args['search'] ) ) {
            $where[] = 'n.content LIKE %s';
            $values[] = '%' . $wpdb->esc_like( $args['search'] ) . '%';
        }
        
        $where_sql = implode( ' AND ', $where );
        $order = $args['order'] === 'ASC' ? 'ASC' : 'DESC';
        
        $query = $wpdb->prepare(
            "SELECT n.*, p.post_title as lesson_title, c.post_title as course_title
             FROM {$wpdb->prefix}tcp_notes n
             LEFT JOIN {$wpdb->posts} p ON n.lesson_id = p.ID
             LEFT JOIN {$wpdb->posts} c ON n.course_id = c.ID
             WHERE {$where_sql}
             ORDER BY n.created_at {$order}
             LIMIT %d OFFSET %d",
            array_merge( $values, array( $args['limit'], $args['offset'] ) )
        );
        
        return $wpdb->get_results( $query, ARRAY_A ) ?: array();
    }

    /**
     * Lesezeichen setzen/entfernen
     *
     * @param int $user_id User-ID
     * @param int $lesson_id Lektions-ID
     * @return array Status
     */
    public function toggle_bookmark( $user_id, $lesson_id ) {
        $bookmarks = get_user_meta( $user_id, 'tcp_bookmarks', true );
        
        if ( ! is_array( $bookmarks ) ) {
            $bookmarks = array();
        }
        
        // Unterstütze beide Meta-Keys für Kompatibilität
        $course_id = get_post_meta( $lesson_id, '_tcp_lesson_course_id', true );
        if ( ! $course_id ) {
            $course_id = get_post_meta( $lesson_id, '_tcp_course_id', true );
        }
        
        $key = array_search( $lesson_id, $bookmarks );
        
        if ( $key !== false ) {
            // Entfernen
            unset( $bookmarks[ $key ] );
            $bookmarks = array_values( $bookmarks );
            $action = 'removed';
        } else {
            // Hinzufügen
            $bookmarks[] = $lesson_id;
            $action = 'added';
            
            // Zeitstempel speichern
            $bookmark_data = get_user_meta( $user_id, 'tcp_bookmark_data', true ) ?: array();
            $bookmark_data[ $lesson_id ] = array(
                'added_at'  => current_time( 'mysql' ),
                'course_id' => $course_id,
            );
            update_user_meta( $user_id, 'tcp_bookmark_data', $bookmark_data );
        }
        
        update_user_meta( $user_id, 'tcp_bookmarks', $bookmarks );
        
        return array(
            'action'       => $action,
            'is_bookmarked' => $action === 'added',
            'total'        => count( $bookmarks ),
        );
    }

    /**
     * Prüfen ob Lektion mit Lesezeichen versehen ist
     *
     * @param int $user_id User-ID
     * @param int $lesson_id Lektions-ID
     * @return bool
     */
    public function is_bookmarked( $user_id, $lesson_id ) {
        $bookmarks = get_user_meta( $user_id, 'tcp_bookmarks', true );
        
        if ( ! is_array( $bookmarks ) ) {
            return false;
        }
        
        return in_array( $lesson_id, $bookmarks );
    }

    /**
     * Lesezeichen eines Users abrufen
     *
     * @param int $user_id User-ID
     * @param int $course_id Kurs-ID (optional)
     * @return array Lesezeichen
     */
    public function get_bookmarks( $user_id, $course_id = 0 ) {
        $bookmarks = get_user_meta( $user_id, 'tcp_bookmarks', true );
        $bookmark_data = get_user_meta( $user_id, 'tcp_bookmark_data', true ) ?: array();
        
        if ( ! is_array( $bookmarks ) || empty( $bookmarks ) ) {
            return array();
        }
        
        $results = array();
        
        foreach ( $bookmarks as $lesson_id ) {
            $lesson = get_post( $lesson_id );
            
            if ( ! $lesson || $lesson->post_type !== 'tcp_lesson' ) {
                continue;
            }
            
            $lesson_course_id = get_post_meta( $lesson_id, '_tcp_course_id', true );
            
            // Kurs-Filter
            if ( $course_id && $lesson_course_id != $course_id ) {
                continue;
            }
            
            $results[] = array(
                'lesson_id'    => $lesson_id,
                'lesson_title' => $lesson->post_title,
                'lesson_url'   => get_permalink( $lesson_id ),
                'course_id'    => $lesson_course_id,
                'course_title' => get_the_title( $lesson_course_id ),
                'added_at'     => isset( $bookmark_data[ $lesson_id ]['added_at'] ) 
                    ? $bookmark_data[ $lesson_id ]['added_at'] 
                    : '',
            );
        }
        
        return $results;
    }

    /**
     * Notizen als PDF exportieren
     *
     * @param int $user_id User-ID
     * @param int $course_id Kurs-ID (optional)
     * @return string HTML-Inhalt für Export
     */
    public function export_notes_html( $user_id, $course_id = 0 ) {
        if ( $course_id ) {
            $notes = $this->get_course_notes( $user_id, $course_id );
            $title = sprintf(
                __( 'Notizen für: %s', 'theme-course-pro' ),
                get_the_title( $course_id )
            );
        } else {
            $notes = $this->get_user_notes( $user_id );
            $title = __( 'Alle meine Notizen', 'theme-course-pro' );
        }
        
        $user = get_user_by( 'ID', $user_id );
        
        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title><?php echo esc_html( $title ); ?></title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    font-size: 14px;
                    line-height: 1.6;
                    max-width: 800px;
                    margin: 0 auto;
                    padding: 20px;
                }
                h1 { color: #333; border-bottom: 2px solid #007cba; padding-bottom: 10px; }
                h2 { color: #007cba; margin-top: 30px; }
                .note { 
                    background: #f9f9f9; 
                    border-left: 4px solid #007cba; 
                    padding: 15px; 
                    margin: 15px 0;
                }
                .note.important { border-left-color: #dc3545; }
                .note-meta { font-size: 12px; color: #666; margin-top: 10px; }
                .highlight { background: yellow; padding: 2px 4px; }
                .timestamp { color: #007cba; font-weight: bold; }
                .footer { 
                    margin-top: 40px; 
                    padding-top: 20px; 
                    border-top: 1px solid #ddd;
                    font-size: 12px;
                    color: #666;
                }
            </style>
        </head>
        <body>
            <h1><?php echo esc_html( $title ); ?></h1>
            <p><?php printf( __( 'Exportiert am %s für %s', 'theme-course-pro' ), date_i18n( get_option( 'date_format' ) ), esc_html( $user->display_name ) ); ?></p>
            
            <?php if ( empty( $notes ) ) : ?>
                <p><?php esc_html_e( 'Keine Notizen vorhanden.', 'theme-course-pro' ); ?></p>
            <?php else : ?>
                <?php 
                $current_lesson = '';
                foreach ( $notes as $note ) : 
                    if ( $current_lesson !== $note['lesson_id'] ) :
                        $current_lesson = $note['lesson_id'];
                ?>
                    <h2><?php echo esc_html( $note['lesson_title'] ); ?></h2>
                <?php 
                    endif;
                ?>
                    <div class="note <?php echo $note['is_important'] ? 'important' : ''; ?>">
                        <?php if ( $note['highlight'] ) : ?>
                            <p class="highlight"><?php echo esc_html( $note['highlight'] ); ?></p>
                        <?php endif; ?>
                        
                        <?php if ( $note['timestamp'] ) : ?>
                            <span class="timestamp">[<?php echo esc_html( $note['timestamp'] ); ?>]</span>
                        <?php endif; ?>
                        
                        <p><?php echo nl2br( esc_html( $note['content'] ) ); ?></p>
                        
                        <div class="note-meta">
                            <?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $note['created_at'] ) ) ); ?>
                            <?php if ( $note['is_important'] ) : ?>
                                | <span class="tcp-icon-star">★</span> <?php esc_html_e( 'Wichtig', 'theme-course-pro' ); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <div class="footer">
                <?php printf( __( 'Erstellt mit Theme Course Pro - %s', 'theme-course-pro' ), home_url() ); ?>
            </div>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode: Notizen-Liste
     *
     * @param array $atts Attribute
     * @return string HTML
     */
    public function shortcode_notes( $atts ) {
        if ( ! is_user_logged_in() ) {
            return '<p class="tcp-login-required">' . 
                   __( 'Bitte melden Sie sich an, um Ihre Notizen zu sehen.', 'theme-course-pro' ) . 
                   '</p>';
        }
        
        $atts = shortcode_atts( array(
            'course_id' => 0,
            'limit'     => 20,
        ), $atts, 'tcp_notes' );
        
        $user_id = get_current_user_id();
        
        if ( $atts['course_id'] ) {
            $notes = $this->get_course_notes( $user_id, $atts['course_id'] );
        } else {
            $notes = $this->get_user_notes( $user_id, array( 'limit' => $atts['limit'] ) );
        }
        
        ob_start();
        ?>
        <div class="tcp-notes-list">
            <div class="tcp-notes-header">
                <h3><?php esc_html_e( 'Meine Notizen', 'theme-course-pro' ); ?></h3>
                <?php if ( ! empty( $notes ) ) : ?>
                    <button class="tcp-btn tcp-btn-secondary tcp-export-notes" 
                            data-course-id="<?php echo intval( $atts['course_id'] ); ?>">
                        <?php echo TCP_Icons::get( 'download', 18 ); ?> <?php esc_html_e( 'Exportieren', 'theme-course-pro' ); ?>
                    </button>
                <?php endif; ?>
            </div>
            
            <?php if ( empty( $notes ) ) : ?>
                <p class="tcp-no-notes"><?php esc_html_e( 'Sie haben noch keine Notizen erstellt.', 'theme-course-pro' ); ?></p>
            <?php else : ?>
                <div class="tcp-notes-items">
                    <?php foreach ( $notes as $note ) : ?>
                        <div class="tcp-note-item <?php echo $note['is_important'] ? 'tcp-note-important' : ''; ?>" 
                             data-note-id="<?php echo intval( $note['id'] ); ?>"
                             style="border-left-color: <?php echo esc_attr( $note['color'] ); ?>;">
                            
                            <div class="tcp-note-header">
                                <span class="tcp-note-lesson">
                                    <a href="<?php echo esc_url( get_permalink( $note['lesson_id'] ) ); ?>">
                                        <?php echo esc_html( $note['lesson_title'] ); ?>
                                    </a>
                                </span>
                                
                                <?php if ( $note['timestamp'] ) : ?>
                                    <span class="tcp-note-timestamp">[<?php echo esc_html( $note['timestamp'] ); ?>]</span>
                                <?php endif; ?>
                                
                                <?php if ( $note['is_important'] ) : ?>
                                    <span class="tcp-note-important-badge">★</span>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ( $note['highlight'] ) : ?>
                                <div class="tcp-note-highlight" style="background-color: <?php echo esc_attr( $note['color'] ); ?>;">
                                    "<?php echo esc_html( $note['highlight'] ); ?>"
                                </div>
                            <?php endif; ?>
                            
                            <div class="tcp-note-content">
                                <?php echo nl2br( esc_html( $note['content'] ) ); ?>
                            </div>
                            
                            <div class="tcp-note-footer">
                                <span class="tcp-note-date">
                                    <?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $note['created_at'] ) ) ); ?>
                                </span>
                                
                                <div class="tcp-note-actions">
                                    <button class="tcp-note-edit" data-note-id="<?php echo intval( $note['id'] ); ?>" title="<?php esc_attr_e( 'Bearbeiten', 'theme-course-pro' ); ?>">
                                        <?php echo TCP_Icons::get( 'edit-2', 18 ); ?>
                                    </button>
                                    <button class="tcp-note-delete" data-note-id="<?php echo intval( $note['id'] ); ?>" title="<?php esc_attr_e( 'Löschen', 'theme-course-pro' ); ?>">
                                        <?php echo TCP_Icons::get( 'trash-2', 18 ); ?>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode: Lesezeichen-Liste
     *
     * @param array $atts Attribute
     * @return string HTML
     */
    public function shortcode_bookmarks( $atts ) {
        if ( ! is_user_logged_in() ) {
            return '<p class="tcp-login-required">' . 
                   __( 'Bitte melden Sie sich an, um Ihre Lesezeichen zu sehen.', 'theme-course-pro' ) . 
                   '</p>';
        }
        
        $atts = shortcode_atts( array(
            'course_id' => 0,
        ), $atts, 'tcp_bookmarks' );
        
        $bookmarks = $this->get_bookmarks( get_current_user_id(), $atts['course_id'] );
        
        ob_start();
        ?>
        <div class="tcp-bookmarks-list">
            <h3><?php esc_html_e( 'Meine Lesezeichen', 'theme-course-pro' ); ?></h3>
            
            <?php if ( empty( $bookmarks ) ) : ?>
                <p class="tcp-no-bookmarks"><?php esc_html_e( 'Sie haben noch keine Lesezeichen gesetzt.', 'theme-course-pro' ); ?></p>
            <?php else : ?>
                <ul class="tcp-bookmarks-items">
                    <?php foreach ( $bookmarks as $bookmark ) : ?>
                        <li class="tcp-bookmark-item">
                            <a href="<?php echo esc_url( $bookmark['lesson_url'] ); ?>">
                                <span class="tcp-bookmark-icon"><?php echo TCP_Icons::get( 'bookmark', 18 ); ?></span>
                                <span class="tcp-bookmark-title"><?php echo esc_html( $bookmark['lesson_title'] ); ?></span>
                                <span class="tcp-bookmark-course"><?php echo esc_html( $bookmark['course_title'] ); ?></span>
                            </a>
                            <button class="tcp-remove-bookmark" 
                                    data-lesson-id="<?php echo intval( $bookmark['lesson_id'] ); ?>"
                                    title="<?php esc_attr_e( 'Entfernen', 'theme-course-pro' ); ?>">
                                ✕
                            </button>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode: Notiz-Editor
     *
     * @param array $atts Attribute
     * @return string HTML
     */
    public function shortcode_note_editor( $atts ) {
        if ( ! is_user_logged_in() ) {
            return '';
        }
        
        $atts = shortcode_atts( array(
            'lesson_id' => 0,
        ), $atts, 'tcp_note_editor' );
        
        $lesson_id = $atts['lesson_id'] ?: get_the_ID();
        
        ob_start();
        ?>
        <div class="tcp-note-editor" data-lesson-id="<?php echo intval( $lesson_id ); ?>">
            <div class="tcp-note-editor-header">
                <span class="tcp-note-editor-icon"><?php echo TCP_Icons::get( 'edit-3', 18 ); ?></span>
                <span class="tcp-note-editor-title"><?php esc_html_e( 'Notiz hinzufügen', 'theme-course-pro' ); ?></span>
            </div>
            
            <div class="tcp-note-editor-body">
                <textarea class="tcp-note-textarea" 
                          placeholder="<?php esc_attr_e( 'Schreibe eine Notiz...', 'theme-course-pro' ); ?>"
                          rows="3"></textarea>
                
                <div class="tcp-note-options">
                    <label class="tcp-note-color-picker">
                        <span><?php esc_html_e( 'Farbe:', 'theme-course-pro' ); ?></span>
                        <input type="color" class="tcp-note-color" value="#ffeb3b">
                    </label>
                    
                    <label class="tcp-note-important-toggle">
                        <input type="checkbox" class="tcp-note-important">
                        <span>★ <?php esc_html_e( 'Wichtig', 'theme-course-pro' ); ?></span>
                    </label>
                </div>
                
                <div class="tcp-note-editor-actions">
                    <button class="tcp-btn tcp-btn-primary tcp-save-note">
                        <?php esc_html_e( 'Notiz speichern', 'theme-course-pro' ); ?>
                    </button>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    // AJAX Handler

    /**
     * AJAX: Einfache Notizen speichern (für Learn-Template)
     * Speichert eine einzelne Notiz pro Lektion für den einfachen Notiz-Editor
     */
    public function ajax_save_notes_simple() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        $lesson_id = isset( $_POST['lesson_id'] ) ? intval( $_POST['lesson_id'] ) : 0;
        $course_id = isset( $_POST['course_id'] ) ? intval( $_POST['course_id'] ) : 0;
        $notes = isset( $_POST['notes'] ) ? sanitize_textarea_field( $_POST['notes'] ) : '';
        
        if ( ! $lesson_id ) {
            wp_send_json_error( array( 'message' => __( 'Ungültige Lektion.', 'theme-course-pro' ) ) );
        }
        
        $user_id = get_current_user_id();
        
        // Prüfen ob bereits eine Notiz existiert
        global $wpdb;
        $existing = $wpdb->get_row( $wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}tcp_notes 
             WHERE user_id = %d AND lesson_id = %d 
             LIMIT 1",
            $user_id,
            $lesson_id
        ) );
        
        $note_id = $existing ? $existing->id : 0;
        
        if ( empty( $notes ) && $note_id ) {
            // Wenn leer, Notiz löschen
            $this->delete_note( $user_id, $note_id );
            wp_send_json_success( array( 'message' => __( 'Notiz gelöscht.', 'theme-course-pro' ) ) );
            return;
        }
        
        if ( empty( $notes ) ) {
            wp_send_json_success( array( 'message' => __( 'Keine Notiz zu speichern.', 'theme-course-pro' ) ) );
            return;
        }
        
        $result = $this->save_note( $user_id, $lesson_id, $notes, $note_id );
        
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        
        wp_send_json_success( array(
            'note_id' => $result,
            'message' => __( 'Notiz gespeichert.', 'theme-course-pro' ),
        ) );
    }

    /**
     * AJAX: Notiz speichern
     */
    public function ajax_save_note() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        $lesson_id = isset( $_POST['lesson_id'] ) ? intval( $_POST['lesson_id'] ) : 0;
        $content = isset( $_POST['content'] ) ? sanitize_textarea_field( $_POST['content'] ) : '';
        $note_id = isset( $_POST['note_id'] ) ? intval( $_POST['note_id'] ) : 0;
        
        $meta = array(
            'timestamp'    => isset( $_POST['timestamp'] ) ? sanitize_text_field( $_POST['timestamp'] ) : '',
            'highlight'    => isset( $_POST['highlight'] ) ? sanitize_text_field( $_POST['highlight'] ) : '',
            'color'        => isset( $_POST['color'] ) ? sanitize_hex_color( $_POST['color'] ) : '#ffeb3b',
            'is_important' => isset( $_POST['is_important'] ) && $_POST['is_important'],
        );
        
        if ( ! $lesson_id || empty( $content ) ) {
            wp_send_json_error( array( 'message' => __( 'Lektion und Inhalt sind erforderlich.', 'theme-course-pro' ) ) );
        }
        
        $result = $this->save_note( get_current_user_id(), $lesson_id, $content, $note_id, $meta );
        
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        
        wp_send_json_success( array(
            'note_id' => $result,
            'message' => $note_id ? __( 'Notiz aktualisiert.', 'theme-course-pro' ) : __( 'Notiz gespeichert.', 'theme-course-pro' ),
        ) );
    }

    /**
     * AJAX: Notizen abrufen
     */
    public function ajax_get_notes() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        $lesson_id = isset( $_POST['lesson_id'] ) ? intval( $_POST['lesson_id'] ) : 0;
        $course_id = isset( $_POST['course_id'] ) ? intval( $_POST['course_id'] ) : 0;
        
        $user_id = get_current_user_id();
        
        if ( $lesson_id ) {
            $notes_array = $this->get_lesson_notes( $user_id, $lesson_id );
            // Für den einfachen Editor: Nur erste Notiz als Text zurückgeben
            $notes_text = ! empty( $notes_array ) ? $notes_array[0]['content'] : '';
            wp_send_json_success( array( 
                'notes' => $notes_text,
                'notes_array' => $notes_array 
            ) );
        } elseif ( $course_id ) {
            $notes = $this->get_course_notes( $user_id, $course_id );
            wp_send_json_success( array( 'notes' => $notes ) );
        } else {
            $notes = $this->get_user_notes( $user_id );
            wp_send_json_success( array( 'notes' => $notes ) );
        }
    }

    /**
     * AJAX: Notiz löschen
     */
    public function ajax_delete_note() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        $note_id = isset( $_POST['note_id'] ) ? intval( $_POST['note_id'] ) : 0;
        
        if ( ! $note_id ) {
            wp_send_json_error( array( 'message' => __( 'Ungültige Notiz.', 'theme-course-pro' ) ) );
        }
        
        $result = $this->delete_note( get_current_user_id(), $note_id );
        
        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Notiz gelöscht.', 'theme-course-pro' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Notiz konnte nicht gelöscht werden.', 'theme-course-pro' ) ) );
        }
    }

    /**
     * AJAX: Lesezeichen umschalten
     */
    public function ajax_toggle_bookmark() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        $lesson_id = isset( $_POST['lesson_id'] ) ? intval( $_POST['lesson_id'] ) : 0;
        
        if ( ! $lesson_id ) {
            wp_send_json_error( array( 'message' => __( 'Ungültige Lektion.', 'theme-course-pro' ) ) );
        }
        
        $result = $this->toggle_bookmark( get_current_user_id(), $lesson_id );
        
        wp_send_json_success( $result );
    }

    /**
     * AJAX: Lesezeichen abrufen
     */
    public function ajax_get_bookmarks() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        $course_id = isset( $_POST['course_id'] ) ? intval( $_POST['course_id'] ) : 0;
        
        $bookmarks = $this->get_bookmarks( get_current_user_id(), $course_id );
        
        wp_send_json_success( array( 'bookmarks' => $bookmarks ) );
    }

    /**
     * AJAX: Notizen exportieren
     */
    public function ajax_export_notes() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        $course_id = isset( $_POST['course_id'] ) ? intval( $_POST['course_id'] ) : 0;
        
        $html = $this->export_notes_html( get_current_user_id(), $course_id );
        
        wp_send_json_success( array( 'html' => $html ) );
    }
}

// Globale Funktion
function tcp_notes() {
    return TCP_Notes::instance();
}
