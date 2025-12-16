<?php
/**
 * Certificate Template Manager
 * 
 * Verwaltet Zertifikat-Templates mit CRUD-Operationen
 *
 * @package ThemeCoursePro
 * @since 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TCP_Certificate_Templates {

    /**
     * Singleton Instance
     */
    private static $instance = null;

    /**
     * Database table name
     */
    private $table_name;

    /**
     * Default placeholders
     */
    private $placeholders = array();

    /**
     * Get instance
     */
    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'tcp_certificate_templates';
        $this->init_placeholders();
        $this->init_hooks();
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action( 'wp_ajax_tcp_save_template', array( $this, 'ajax_save_template' ) );
        add_action( 'wp_ajax_tcp_delete_template', array( $this, 'ajax_delete_template' ) );
        add_action( 'wp_ajax_tcp_duplicate_template', array( $this, 'ajax_duplicate_template' ) );
        add_action( 'wp_ajax_tcp_get_template', array( $this, 'ajax_get_template' ) );
        add_action( 'wp_ajax_tcp_preview_template', array( $this, 'ajax_preview_template' ) );
        add_action( 'wp_ajax_tcp_upload_template_image', array( $this, 'ajax_upload_image' ) );
        add_action( 'wp_ajax_tcp_export_template_pdf', array( $this, 'ajax_export_template_pdf' ) );
    }

    /**
     * Initialize placeholders
     */
    private function init_placeholders() {
        $this->placeholders = array(
            'student' => array(
                'label' => __( 'Schüler', 'theme-course-pro' ),
                'items' => array(
                    '{student_name}'       => __( 'Vollständiger Name', 'theme-course-pro' ),
                    '{student_first_name}' => __( 'Vorname', 'theme-course-pro' ),
                    '{student_last_name}'  => __( 'Nachname', 'theme-course-pro' ),
                    '{student_email}'      => __( 'E-Mail', 'theme-course-pro' ),
                ),
            ),
            'course' => array(
                'label' => __( 'Kurs', 'theme-course-pro' ),
                'items' => array(
                    '{course_title}'       => __( 'Kurstitel', 'theme-course-pro' ),
                    '{course_duration}'    => __( 'Kursdauer', 'theme-course-pro' ),
                    '{course_lessons}'     => __( 'Anzahl Lektionen', 'theme-course-pro' ),
                    '{course_instructor}'  => __( 'Kursleiter', 'theme-course-pro' ),
                ),
            ),
            'certificate' => array(
                'label' => __( 'Zertifikat', 'theme-course-pro' ),
                'items' => array(
                    '{certificate_number}' => __( 'Zertifikatsnummer', 'theme-course-pro' ),
                    '{issue_date}'         => __( 'Ausstellungsdatum', 'theme-course-pro' ),
                    '{issue_date_long}'    => __( 'Datum (ausgeschrieben)', 'theme-course-pro' ),
                    '{expiry_date}'        => __( 'Ablaufdatum', 'theme-course-pro' ),
                    '{verification_url}'   => __( 'Verifizierungs-URL', 'theme-course-pro' ),
                    '{qr_code}'            => __( 'QR-Code', 'theme-course-pro' ),
                ),
            ),
            'progress' => array(
                'label' => __( 'Fortschritt', 'theme-course-pro' ),
                'items' => array(
                    '{completion_date}'    => __( 'Abschlussdatum', 'theme-course-pro' ),
                    '{quiz_score}'         => __( 'Quiz-Punktzahl', 'theme-course-pro' ),
                    '{total_points}'       => __( 'Gesamtpunkte', 'theme-course-pro' ),
                    '{grade}'              => __( 'Note/Bewertung', 'theme-course-pro' ),
                ),
            ),
            'site' => array(
                'label' => __( 'Website', 'theme-course-pro' ),
                'items' => array(
                    '{site_name}'          => __( 'Website-Name', 'theme-course-pro' ),
                    '{site_url}'           => __( 'Website-URL', 'theme-course-pro' ),
                    '{site_logo}'          => __( 'Website-Logo', 'theme-course-pro' ),
                    '{current_year}'       => __( 'Aktuelles Jahr', 'theme-course-pro' ),
                ),
            ),
        );
    }

    /**
     * Get all placeholders
     */
    public function get_placeholders() {
        return apply_filters( 'tcp_certificate_placeholders', $this->placeholders );
    }

    /**
     * Get available background images
     * 
     * Returns predefined background images that can be used in templates.
     * Also scans the "Zertifikate Bilder" folder for additional images.
     */
    public function get_background_images() {
        $backgrounds = array();
        
        // 1. Standard backgrounds from admin/images/backgrounds/
        $base_url = TCP_PLUGIN_URL . 'admin/images/backgrounds/';
        $base_path = TCP_PLUGIN_DIR . 'admin/images/backgrounds/';
        
        $standard_backgrounds = array(
            'elegant-gold' => array(
                'name'      => __( 'Elegant Gold', 'theme-course-pro' ),
                'url'       => $base_url . 'certificate-bg-elegant-gold.png',
                'thumbnail' => $base_url . 'certificate-bg-elegant-gold.png',
                'category'  => 'premium',
            ),
            'black-gold' => array(
                'name'      => __( 'Black & Gold', 'theme-course-pro' ),
                'url'       => $base_url . 'certificate-bg-black-gold.png',
                'thumbnail' => $base_url . 'certificate-bg-black-gold.png',
                'category'  => 'premium',
            ),
        );
        
        // Add standard backgrounds if files exist
        foreach ( $standard_backgrounds as $key => $bg ) {
            $file_path = str_replace( TCP_PLUGIN_URL, TCP_PLUGIN_DIR, $bg['url'] );
            if ( file_exists( $file_path ) ) {
                $backgrounds[ $key ] = $bg;
            }
        }
        
        // 2. Scan "Zertifikate Bilder" folder for additional images
        $custom_folder = TCP_PLUGIN_DIR . 'Zertifikate Bilder/';
        $custom_url = TCP_PLUGIN_URL . 'Zertifikate Bilder/';
        
        if ( is_dir( $custom_folder ) ) {
            $allowed_extensions = array( 'png', 'jpg', 'jpeg', 'gif', 'webp' );
            $files = scandir( $custom_folder );
            
            foreach ( $files as $file ) {
                if ( $file === '.' || $file === '..' ) {
                    continue;
                }
                
                $extension = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
                
                if ( in_array( $extension, $allowed_extensions, true ) ) {
                    $file_name = pathinfo( $file, PATHINFO_FILENAME );
                    $safe_key = sanitize_title( $file_name );
                    
                    // Create human-readable name
                    $display_name = ucwords( str_replace( array( '-', '_' ), ' ', $file_name ) );
                    
                    $backgrounds[ 'custom-' . $safe_key ] = array(
                        'name'      => $display_name,
                        'url'       => $custom_url . rawurlencode( $file ),
                        'thumbnail' => $custom_url . rawurlencode( $file ),
                        'category'  => 'custom',
                    );
                }
            }
        }

        return apply_filters( 'tcp_certificate_backgrounds', $backgrounds );
    }

    /**
     * Create templates table
     */
    public static function create_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'tcp_certificate_templates';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            description text,
            orientation varchar(20) DEFAULT 'landscape',
            width int(11) DEFAULT 842,
            height int(11) DEFAULT 595,
            background_color varchar(20) DEFAULT '#ffffff',
            background_image varchar(500),
            elements longtext,
            settings longtext,
            is_default tinyint(1) DEFAULT 0,
            status varchar(20) DEFAULT 'active',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            created_by bigint(20) unsigned,
            PRIMARY KEY (id),
            KEY status (status),
            KEY is_default (is_default)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );

        // Insert default templates if table is empty
        self::maybe_insert_default_templates();
    }

    /**
     * Insert default templates if none exist
     * 
     * Templates werden jetzt manuell über Bilder aus dem "Zertifikate Bilder" Ordner hinzugefügt.
     * Diese Funktion fügt keine automatischen Templates mehr ein.
     */
    public static function maybe_insert_default_templates() {
        // Templates werden manuell hinzugefügt - keine automatischen Standard-Templates
        return;
    }

    /**
     * Get certificate background images from the "Zertifikate Bilder" folder
     * 
     * @return array Array of available background images
     */
    public static function get_certificate_images() {
        $images = array();
        $folder_path = TCP_PLUGIN_DIR . 'Zertifikate Bilder/';
        $folder_url = TCP_PLUGIN_URL . 'Zertifikate Bilder/';

        if ( ! is_dir( $folder_path ) ) {
            return $images;
        }

        $allowed_extensions = array( 'png', 'jpg', 'jpeg', 'webp' );
        $files = scandir( $folder_path );

        foreach ( $files as $file ) {
            if ( $file === '.' || $file === '..' ) {
                continue;
            }

            $ext = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
            if ( in_array( $ext, $allowed_extensions, true ) ) {
                $name = pathinfo( $file, PATHINFO_FILENAME );
                $images[] = array(
                    'name'      => ucwords( str_replace( array( '-', '_' ), ' ', $name ) ),
                    'filename'  => $file,
                    'url'       => $folder_url . rawurlencode( $file ),
                    'path'      => $folder_path . $file,
                );
            }
        }

        return $images;
    }

    /**
     * Create a template from a background image
     * 
     * @param string $image_url URL of the background image
     * @param string $name Template name
     * @return int|false Template ID or false on failure
     */
    public function create_template_from_image( $image_url, $name = '' ) {
        global $wpdb;

        if ( empty( $name ) ) {
            $name = __( 'Neues Template', 'theme-course-pro' );
        }

        $result = $wpdb->insert(
            $this->table_name,
            array(
                'name'             => $name,
                'description'      => __( 'Template erstellt aus Hintergrundbild', 'theme-course-pro' ),
                'orientation'      => 'landscape',
                'width'            => 842,
                'height'           => 595,
                'background_color' => '#ffffff',
                'background_image' => $image_url,
                'elements'         => wp_json_encode( array() ), // Leere Elemente - Benutzer fügt selbst hinzu
                'settings'         => wp_json_encode( array( 'show_qr' => false ) ),
                'is_default'       => 0,
                'status'           => 'active',
                'created_by'       => get_current_user_id(),
            ),
            array( '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%d' )
        );

        return $result ? $wpdb->insert_id : false;
    }

    /**
     * Get all templates
     */
    public function get_templates( $args = array() ) {
        global $wpdb;

        $defaults = array(
            'status'  => 'active',
            'orderby' => 'created_at',
            'order'   => 'DESC',
            'limit'   => 50,
        );

        $args = wp_parse_args( $args, $defaults );

        $where = array( '1=1' );
        $values = array();

        if ( $args['status'] ) {
            $where[] = 'status = %s';
            $values[] = $args['status'];
        }

        $order = in_array( strtoupper( $args['order'] ), array( 'ASC', 'DESC' ), true ) 
            ? strtoupper( $args['order'] ) 
            : 'DESC';

        $allowed_orderby = array( 'id', 'name', 'created_at', 'updated_at' );
        $orderby = in_array( $args['orderby'], $allowed_orderby, true ) 
            ? $args['orderby'] 
            : 'created_at';

        $where_sql = implode( ' AND ', $where );
        $limit = absint( $args['limit'] );

        if ( ! empty( $values ) ) {
            $sql = $wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE {$where_sql} ORDER BY {$orderby} {$order} LIMIT %d",
                array_merge( $values, array( $limit ) )
            );
        } else {
            $sql = $wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE {$where_sql} ORDER BY {$orderby} {$order} LIMIT %d",
                $limit
            );
        }

        $templates = $wpdb->get_results( $sql );

        foreach ( $templates as &$template ) {
            $template->elements = json_decode( $template->elements, true ) ?: array();
            $template->settings = json_decode( $template->settings, true ) ?: array();
        }

        return $templates;
    }

    /**
     * Get single template
     */
    public function get_template( $id ) {
        global $wpdb;

        $template = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$this->table_name} WHERE id = %d",
            $id
        ) );

        if ( $template ) {
            $template->elements = json_decode( $template->elements, true ) ?: array();
            $template->settings = json_decode( $template->settings, true ) ?: array();
        }

        return $template;
    }

    /**
     * Get default template
     * 
     * Returns the default template from database, or creates one from 
     * the 'professional' preset if no templates exist.
     */
    public function get_default_template() {
        global $wpdb;

        $template = $wpdb->get_row(
            "SELECT * FROM {$this->table_name} WHERE is_default = 1 AND status = 'active' LIMIT 1"
        );

        if ( ! $template ) {
            $template = $wpdb->get_row(
                "SELECT * FROM {$this->table_name} WHERE status = 'active' ORDER BY created_at ASC LIMIT 1"
            );
        }

        if ( $template ) {
            $template->elements = json_decode( $template->elements, true ) ?: array();
            $template->settings = json_decode( $template->settings, true ) ?: array();
            return $template;
        }

        // No templates in database - return professional preset as fallback
        $presets = $this->get_presets();
        if ( isset( $presets['professional'] ) ) {
            return (object) array(
                'id'               => 0,
                'name'             => $presets['professional']['name'],
                'description'      => $presets['professional']['description'],
                'orientation'      => 'landscape',
                'width'            => 842,
                'height'           => 595,
                'background_color' => '#ffffff',
                'background_image' => '',
                'elements'         => $presets['professional']['elements'],
                'settings'         => array(),
                'is_default'       => 1,
            );
        }

        return null;
    }

    /**
     * Save template
     */
    public function save_template( $data ) {
        global $wpdb;

        $id = isset( $data['id'] ) ? absint( $data['id'] ) : 0;

        $template_data = array(
            'name'             => sanitize_text_field( $data['name'] ?? __( 'Neues Template', 'theme-course-pro' ) ),
            'description'      => sanitize_textarea_field( $data['description'] ?? '' ),
            'orientation'      => in_array( $data['orientation'] ?? 'landscape', array( 'landscape', 'portrait' ), true ) 
                ? $data['orientation'] 
                : 'landscape',
            'width'            => absint( $data['width'] ?? 842 ),
            'height'           => absint( $data['height'] ?? 595 ),
            'background_color' => sanitize_hex_color( $data['background_color'] ?? '#ffffff' ) ?: '#ffffff',
            'background_image' => esc_url_raw( $data['background_image'] ?? '' ),
            'elements'         => wp_json_encode( $data['elements'] ?? array() ),
            'settings'         => wp_json_encode( $data['settings'] ?? array() ),
            'status'           => in_array( $data['status'] ?? 'active', array( 'active', 'draft', 'trash' ), true )
                ? $data['status']
                : 'active',
        );

        if ( ! empty( $data['is_default'] ) ) {
            // Remove default from other templates
            $wpdb->update( $this->table_name, array( 'is_default' => 0 ), array( 'is_default' => 1 ) );
            $template_data['is_default'] = 1;
        }

        if ( $id > 0 ) {
            // Update
            $template_data['updated_at'] = current_time( 'mysql' );
            $result = $wpdb->update( $this->table_name, $template_data, array( 'id' => $id ) );
            return $result !== false ? $id : false;
        } else {
            // Insert
            $template_data['created_by'] = get_current_user_id();
            $template_data['created_at'] = current_time( 'mysql' );
            $result = $wpdb->insert( $this->table_name, $template_data );
            return $result ? $wpdb->insert_id : false;
        }
    }

    /**
     * Delete template
     */
    public function delete_template( $id ) {
        global $wpdb;
        return $wpdb->delete( $this->table_name, array( 'id' => absint( $id ) ) );
    }

    /**
     * Duplicate template
     */
    public function duplicate_template( $id ) {
        $template = $this->get_template( $id );
        
        if ( ! $template ) {
            return false;
        }

        $new_data = array(
            'name'             => $template->name . ' ' . __( '(Kopie)', 'theme-course-pro' ),
            'description'      => $template->description,
            'orientation'      => $template->orientation,
            'width'            => $template->width,
            'height'           => $template->height,
            'background_color' => $template->background_color,
            'background_image' => $template->background_image,
            'elements'         => $template->elements,
            'settings'         => $template->settings,
            'is_default'       => 0,
            'status'           => 'draft',
        );

        return $this->save_template( $new_data );
    }

    /**
     * Get preset templates
     */
    public function get_presets() {
        return array(
            'professional' => array(
                'name'        => __( 'Professionell', 'theme-course-pro' ) . ' ⭐',
                'description' => __( 'Business-orientiertes Premium-Design (Empfohlen)', 'theme-course-pro' ),
                'thumbnail'   => TCP_PLUGIN_URL . 'admin/images/templates/professional.png',
                'elements'    => $this->get_professional_elements(),
                'recommended' => true,
            ),
            'classic' => array(
                'name'        => __( 'Klassisch', 'theme-course-pro' ),
                'description' => __( 'Elegantes, zeitloses Design', 'theme-course-pro' ),
                'thumbnail'   => TCP_PLUGIN_URL . 'admin/images/templates/classic.png',
                'elements'    => $this->get_classic_elements(),
            ),
            'modern' => array(
                'name'        => __( 'Modern', 'theme-course-pro' ),
                'description' => __( 'Klares, minimalistisches Design', 'theme-course-pro' ),
                'thumbnail'   => TCP_PLUGIN_URL . 'admin/images/templates/modern.png',
                'elements'    => $this->get_modern_elements(),
            ),
            'creative' => array(
                'name'        => __( 'Kreativ', 'theme-course-pro' ),
                'description' => __( 'Farbenfrohes, dynamisches Design', 'theme-course-pro' ),
                'thumbnail'   => TCP_PLUGIN_URL . 'admin/images/templates/creative.png',
                'elements'    => $this->get_creative_elements(),
            ),
            'minimal' => array(
                'name'        => __( 'Minimal', 'theme-course-pro' ),
                'description' => __( 'Reduziertes, fokussiertes Design', 'theme-course-pro' ),
                'thumbnail'   => TCP_PLUGIN_URL . 'admin/images/templates/minimal.png',
                'elements'    => $this->get_minimal_elements(),
            ),
            'academic' => array(
                'name'        => __( 'Akademisch', 'theme-course-pro' ),
                'description' => __( 'Traditionelles Universitäts-Design', 'theme-course-pro' ),
                'thumbnail'   => TCP_PLUGIN_URL . 'admin/images/templates/academic.png',
                'elements'    => $this->get_academic_elements(),
            ),
        );
    }

    /**
     * Classic template elements
     */
    private function get_classic_elements() {
        return array(
            array(
                'id'       => 'border',
                'type'     => 'shape',
                'shape'    => 'rectangle',
                'x'        => 20,
                'y'        => 20,
                'width'    => 802,
                'height'   => 555,
                'fill'     => 'transparent',
                'stroke'   => '#c9a227',
                'strokeWidth' => 3,
            ),
            array(
                'id'       => 'inner-border',
                'type'     => 'shape',
                'shape'    => 'rectangle',
                'x'        => 30,
                'y'        => 30,
                'width'    => 782,
                'height'   => 535,
                'fill'     => 'transparent',
                'stroke'   => '#c9a227',
                'strokeWidth' => 1,
            ),
            array(
                'id'       => 'title',
                'type'     => 'text',
                'content'  => 'ZERTIFIKAT',
                'x'        => 421,
                'y'        => 80,
                'fontSize' => 42,
                'fontFamily' => 'Georgia',
                'fontWeight' => 'normal',
                'fontStyle' => 'normal',
                'color'    => '#1a1a1a',
                'align'    => 'center',
            ),
            array(
                'id'       => 'subtitle',
                'type'     => 'text',
                'content'  => 'Hiermit wird bestätigt, dass',
                'x'        => 421,
                'y'        => 160,
                'fontSize' => 16,
                'fontFamily' => 'Georgia',
                'color'    => '#666666',
                'align'    => 'center',
            ),
            array(
                'id'       => 'student-name',
                'type'     => 'text',
                'content'  => '{student_name}',
                'x'        => 421,
                'y'        => 220,
                'fontSize' => 36,
                'fontFamily' => 'Georgia',
                'fontStyle' => 'italic',
                'color'    => '#c9a227',
                'align'    => 'center',
            ),
            array(
                'id'       => 'course-intro',
                'type'     => 'text',
                'content'  => 'erfolgreich den Kurs',
                'x'        => 421,
                'y'        => 290,
                'fontSize' => 16,
                'fontFamily' => 'Georgia',
                'color'    => '#666666',
                'align'    => 'center',
            ),
            array(
                'id'       => 'course-title',
                'type'     => 'text',
                'content'  => '{course_title}',
                'x'        => 421,
                'y'        => 340,
                'fontSize' => 28,
                'fontFamily' => 'Georgia',
                'fontWeight' => 'bold',
                'color'    => '#1a1a1a',
                'align'    => 'center',
            ),
            array(
                'id'       => 'completion-text',
                'type'     => 'text',
                'content'  => 'abgeschlossen hat.',
                'x'        => 421,
                'y'        => 400,
                'fontSize' => 16,
                'fontFamily' => 'Georgia',
                'color'    => '#666666',
                'align'    => 'center',
            ),
            array(
                'id'       => 'date',
                'type'     => 'text',
                'content'  => 'Ausgestellt am {issue_date_long}',
                'x'        => 421,
                'y'        => 480,
                'fontSize' => 12,
                'fontFamily' => 'Georgia',
                'color'    => '#999999',
                'align'    => 'center',
            ),
            array(
                'id'       => 'cert-number',
                'type'     => 'text',
                'content'  => 'Zertifikat-Nr.: {certificate_number}',
                'x'        => 421,
                'y'        => 510,
                'fontSize' => 10,
                'fontFamily' => 'Georgia',
                'color'    => '#999999',
                'align'    => 'center',
            ),
            array(
                'id'       => 'signature-line',
                'type'     => 'signature',
                'x'        => 621,
                'y'        => 450,
                'width'    => 150,
                'label'    => 'Kursleiter',
            ),
        );
    }

    /**
     * Modern template elements
     */
    private function get_modern_elements() {
        return array(
            array(
                'id'       => 'accent-bar',
                'type'     => 'shape',
                'shape'    => 'rectangle',
                'x'        => 0,
                'y'        => 0,
                'width'    => 842,
                'height'   => 8,
                'fill'     => '#6366f1',
            ),
            array(
                'id'       => 'logo-placeholder',
                'type'     => 'image',
                'x'        => 60,
                'y'        => 40,
                'width'    => 120,
                'height'   => 60,
                'placeholder' => '{site_logo}',
            ),
            array(
                'id'       => 'title',
                'type'     => 'text',
                'content'  => 'Abschlusszertifikat',
                'x'        => 421,
                'y'        => 100,
                'fontSize' => 32,
                'fontFamily' => 'Inter',
                'fontWeight' => 'bold',
                'color'    => '#1f2937',
                'align'    => 'center',
            ),
            array(
                'id'       => 'student-name',
                'type'     => 'text',
                'content'  => '{student_name}',
                'x'        => 421,
                'y'        => 200,
                'fontSize' => 42,
                'fontFamily' => 'Inter',
                'fontWeight' => 'bold',
                'color'    => '#6366f1',
                'align'    => 'center',
            ),
            array(
                'id'       => 'course-title',
                'type'     => 'text',
                'content'  => '{course_title}',
                'x'        => 421,
                'y'        => 300,
                'fontSize' => 24,
                'fontFamily' => 'Inter',
                'fontWeight' => 'medium',
                'color'    => '#374151',
                'align'    => 'center',
            ),
            array(
                'id'       => 'completion-date',
                'type'     => 'text',
                'content'  => '{issue_date}',
                'x'        => 421,
                'y'        => 360,
                'fontSize' => 16,
                'fontFamily' => 'Inter',
                'color'    => '#6b7280',
                'align'    => 'center',
            ),
            array(
                'id'       => 'qr',
                'type'     => 'qrcode',
                'x'        => 720,
                'y'        => 470,
                'width'    => 80,
                'height'   => 80,
                'content'  => '{verification_url}',
            ),
            array(
                'id'       => 'cert-number',
                'type'     => 'text',
                'content'  => '{certificate_number}',
                'x'        => 60,
                'y'        => 540,
                'fontSize' => 11,
                'fontFamily' => 'Inter',
                'color'    => '#9ca3af',
                'align'    => 'left',
            ),
        );
    }

    /**
     * Professional template elements - Premium Business Design (Recommended)
     */
    private function get_professional_elements() {
        return array(
            // Dark header band
            array(
                'id'          => 'header-band',
                'type'        => 'shape',
                'shape'       => 'rectangle',
                'x'           => 0,
                'y'           => 0,
                'width'       => 842,
                'height'      => 85,
                'fill'        => '#111827',
                'stroke'      => 'transparent',
                'strokeWidth' => 0,
            ),
            // Accent line under header
            array(
                'id'          => 'accent-line',
                'type'        => 'shape',
                'shape'       => 'rectangle',
                'x'           => 0,
                'y'           => 85,
                'width'       => 842,
                'height'      => 4,
                'fill'        => '#6366f1',
                'stroke'      => 'transparent',
                'strokeWidth' => 0,
            ),
            // Logo placeholder in header
            array(
                'id'          => 'logo',
                'type'        => 'image',
                'placeholder' => '{site_logo}',
                'x'           => 40,
                'y'           => 17,
                'width'       => 160,
                'height'      => 50,
            ),
            // Site name in header (if no logo)
            array(
                'id'         => 'site-name',
                'type'       => 'text',
                'content'    => '{site_name}',
                'x'          => 802,
                'y'          => 30,
                'width'      => 300,
                'fontSize'   => 14,
                'fontFamily' => 'Inter',
                'fontWeight' => '600',
                'color'      => '#ffffff',
                'align'      => 'right',
            ),
            // Certificate title
            array(
                'id'         => 'title',
                'type'       => 'text',
                'content'    => 'ABSCHLUSSZERTIFIKAT',
                'x'          => 421,
                'y'          => 130,
                'width'      => 600,
                'fontSize'   => 38,
                'fontFamily' => 'Inter',
                'fontWeight' => 'bold',
                'color'      => '#111827',
                'align'      => 'center',
            ),
            // Subtitle
            array(
                'id'         => 'subtitle',
                'type'       => 'text',
                'content'    => 'Hiermit wird bestätigt, dass',
                'x'          => 421,
                'y'          => 185,
                'width'      => 600,
                'fontSize'   => 15,
                'fontFamily' => 'Inter',
                'color'      => '#6b7280',
                'align'      => 'center',
            ),
            // Student name - prominent
            array(
                'id'         => 'student-name',
                'type'       => 'text',
                'content'    => '{student_name}',
                'x'          => 421,
                'y'          => 225,
                'width'      => 700,
                'fontSize'   => 36,
                'fontFamily' => 'Georgia',
                'fontStyle'  => 'italic',
                'fontWeight' => 'normal',
                'color'      => '#111827',
                'align'      => 'center',
            ),
            // Decorative line under name
            array(
                'id'          => 'name-line',
                'type'        => 'shape',
                'shape'       => 'rectangle',
                'x'          => 271,
                'y'          => 275,
                'width'       => 300,
                'height'      => 2,
                'fill'        => '#6366f1',
                'stroke'      => 'transparent',
                'strokeWidth' => 0,
            ),
            // Course completion text
            array(
                'id'         => 'completion-text',
                'type'       => 'text',
                'content'    => 'den Kurs erfolgreich abgeschlossen hat:',
                'x'          => 421,
                'y'          => 300,
                'width'      => 600,
                'fontSize'   => 15,
                'fontFamily' => 'Inter',
                'color'      => '#6b7280',
                'align'      => 'center',
            ),
            // Course title
            array(
                'id'         => 'course-title',
                'type'       => 'text',
                'content'    => '{course_title}',
                'x'          => 421,
                'y'          => 340,
                'width'      => 700,
                'fontSize'   => 24,
                'fontFamily' => 'Inter',
                'fontWeight' => '600',
                'color'      => '#111827',
                'align'      => 'center',
            ),
            // Course details
            array(
                'id'         => 'course-details',
                'type'       => 'text',
                'content'    => '{course_lessons} Lektionen • {course_duration}',
                'x'          => 421,
                'y'          => 380,
                'width'      => 600,
                'fontSize'   => 13,
                'fontFamily' => 'Inter',
                'color'      => '#9ca3af',
                'align'      => 'center',
            ),
            // Date - left bottom
            array(
                'id'         => 'date-label',
                'type'       => 'text',
                'content'    => 'Ausgestellt am',
                'x'          => 80,
                'y'          => 460,
                'width'      => 200,
                'fontSize'   => 11,
                'fontFamily' => 'Inter',
                'color'      => '#9ca3af',
                'align'      => 'left',
            ),
            array(
                'id'         => 'date',
                'type'       => 'text',
                'content'    => '{issue_date_long}',
                'x'          => 80,
                'y'          => 480,
                'width'      => 200,
                'fontSize'   => 14,
                'fontFamily' => 'Inter',
                'fontWeight' => '500',
                'color'      => '#374151',
                'align'      => 'left',
            ),
            // Certificate number
            array(
                'id'         => 'cert-number',
                'type'       => 'text',
                'content'    => 'Nr. {certificate_number}',
                'x'          => 80,
                'y'          => 510,
                'width'      => 300,
                'fontSize'   => 10,
                'fontFamily' => 'Inter',
                'color'      => '#9ca3af',
                'align'      => 'left',
            ),
            // Signature area - right bottom
            array(
                'id'        => 'signature',
                'type'      => 'signature',
                'x'         => 550,
                'y'         => 450,
                'width'     => 200,
                'label'     => '{course_instructor}',
                'lineColor' => '#d1d5db',
            ),
            // QR Code
            array(
                'id'      => 'qrcode',
                'type'    => 'qrcode',
                'content' => '{verification_url}',
                'x'       => 730,
                'y'       => 470,
                'width'   => 70,
                'height'  => 70,
            ),
            // Footer accent
            array(
                'id'          => 'footer-line',
                'type'        => 'shape',
                'shape'       => 'rectangle',
                'x'           => 0,
                'y'           => 575,
                'width'       => 842,
                'height'      => 20,
                'fill'        => '#111827',
                'stroke'      => 'transparent',
                'strokeWidth' => 0,
            ),
        );
    }

    /**
     * Creative template elements - Colorful, dynamic design
     */
    private function get_creative_elements() {
        return array(
            // Gradient-like left accent
            array(
                'id'          => 'left-accent',
                'type'        => 'shape',
                'shape'       => 'rectangle',
                'x'           => 0,
                'y'           => 0,
                'width'       => 15,
                'height'      => 595,
                'fill'        => '#8b5cf6',
                'stroke'      => 'transparent',
                'strokeWidth' => 0,
            ),
            // Top decorative shape
            array(
                'id'          => 'top-shape',
                'type'        => 'shape',
                'shape'       => 'rectangle',
                'x'           => 15,
                'y'           => 0,
                'width'       => 827,
                'height'      => 120,
                'fill'        => '#f3e8ff',
                'stroke'      => 'transparent',
                'strokeWidth' => 0,
            ),
            // Achievement badge circle
            array(
                'id'          => 'badge-circle',
                'type'        => 'shape',
                'shape'       => 'circle',
                'x'           => 371,
                'y'           => 60,
                'width'       => 100,
                'height'      => 100,
                'fill'        => '#8b5cf6',
                'stroke'      => '#ffffff',
                'strokeWidth' => 4,
            ),
            // Title
            array(
                'id'         => 'title',
                'type'       => 'text',
                'content'    => 'Glückwunsch!',
                'x'          => 421,
                'y'          => 180,
                'width'      => 600,
                'fontSize'   => 42,
                'fontFamily' => 'Inter',
                'fontWeight' => 'bold',
                'color'      => '#7c3aed',
                'align'      => 'center',
            ),
            // Student name
            array(
                'id'         => 'student-name',
                'type'       => 'text',
                'content'    => '{student_name}',
                'x'          => 421,
                'y'          => 240,
                'width'      => 700,
                'fontSize'   => 32,
                'fontFamily' => 'Inter',
                'fontWeight' => '600',
                'color'      => '#1f2937',
                'align'      => 'center',
            ),
            // Completion text
            array(
                'id'         => 'completion-text',
                'type'       => 'text',
                'content'    => 'hat erfolgreich abgeschlossen',
                'x'          => 421,
                'y'          => 290,
                'width'      => 600,
                'fontSize'   => 16,
                'fontFamily' => 'Inter',
                'color'      => '#6b7280',
                'align'      => 'center',
            ),
            // Course title
            array(
                'id'         => 'course-title',
                'type'       => 'text',
                'content'    => '{course_title}',
                'x'          => 421,
                'y'          => 340,
                'width'      => 700,
                'fontSize'   => 26,
                'fontFamily' => 'Inter',
                'fontWeight' => '700',
                'color'      => '#8b5cf6',
                'align'      => 'center',
            ),
            // Score badge
            array(
                'id'         => 'score',
                'type'       => 'text',
                'content'    => '✓ Abschluss mit {quiz_score}',
                'x'          => 421,
                'y'          => 400,
                'width'      => 300,
                'fontSize'   => 14,
                'fontFamily' => 'Inter',
                'fontWeight' => '500',
                'color'      => '#059669',
                'align'      => 'center',
            ),
            // Date
            array(
                'id'         => 'date',
                'type'       => 'text',
                'content'    => '{issue_date_long}',
                'x'          => 100,
                'y'          => 520,
                'width'      => 200,
                'fontSize'   => 13,
                'fontFamily' => 'Inter',
                'color'      => '#6b7280',
                'align'      => 'left',
            ),
            // Certificate number
            array(
                'id'         => 'cert-number',
                'type'       => 'text',
                'content'    => '{certificate_number}',
                'x'          => 100,
                'y'          => 545,
                'width'      => 300,
                'fontSize'   => 10,
                'fontFamily' => 'Inter',
                'color'      => '#9ca3af',
                'align'      => 'left',
            ),
            // Signature
            array(
                'id'        => 'signature',
                'type'      => 'signature',
                'x'         => 550,
                'y'         => 490,
                'width'     => 180,
                'label'     => 'Kursleiter',
                'lineColor' => '#d1d5db',
            ),
            // QR Code
            array(
                'id'      => 'qrcode',
                'type'    => 'qrcode',
                'content' => '{verification_url}',
                'x'       => 750,
                'y'       => 500,
                'width'   => 60,
                'height'  => 60,
            ),
        );
    }

    /**
     * Minimal template elements - Clean, focused design
     */
    private function get_minimal_elements() {
        return array(
            // Simple top line
            array(
                'id'          => 'top-line',
                'type'        => 'shape',
                'shape'       => 'rectangle',
                'x'           => 100,
                'y'           => 80,
                'width'       => 642,
                'height'      => 1,
                'fill'        => '#e5e7eb',
                'stroke'      => 'transparent',
                'strokeWidth' => 0,
            ),
            // Title - very clean
            array(
                'id'         => 'title',
                'type'       => 'text',
                'content'    => 'Zertifikat',
                'x'          => 421,
                'y'          => 120,
                'width'      => 600,
                'fontSize'   => 14,
                'fontFamily' => 'Inter',
                'fontWeight' => '500',
                'color'      => '#9ca3af',
                'align'      => 'center',
                'textTransform' => 'uppercase',
            ),
            // Student name - hero element
            array(
                'id'         => 'student-name',
                'type'       => 'text',
                'content'    => '{student_name}',
                'x'          => 421,
                'y'          => 200,
                'width'      => 700,
                'fontSize'   => 44,
                'fontFamily' => 'Inter',
                'fontWeight' => '300',
                'color'      => '#111827',
                'align'      => 'center',
            ),
            // Course title
            array(
                'id'         => 'course-title',
                'type'       => 'text',
                'content'    => '{course_title}',
                'x'          => 421,
                'y'          => 290,
                'width'      => 600,
                'fontSize'   => 18,
                'fontFamily' => 'Inter',
                'fontWeight' => '400',
                'color'      => '#6b7280',
                'align'      => 'center',
            ),
            // Completion date
            array(
                'id'         => 'date',
                'type'       => 'text',
                'content'    => '{issue_date_long}',
                'x'          => 421,
                'y'          => 340,
                'width'      => 300,
                'fontSize'   => 13,
                'fontFamily' => 'Inter',
                'color'      => '#9ca3af',
                'align'      => 'center',
            ),
            // Bottom line
            array(
                'id'          => 'bottom-line',
                'type'        => 'shape',
                'shape'       => 'rectangle',
                'x'           => 100,
                'y'           => 500,
                'width'       => 642,
                'height'      => 1,
                'fill'        => '#e5e7eb',
                'stroke'      => 'transparent',
                'strokeWidth' => 0,
            ),
            // Certificate number - subtle
            array(
                'id'         => 'cert-number',
                'type'       => 'text',
                'content'    => '{certificate_number}',
                'x'          => 421,
                'y'          => 530,
                'width'      => 300,
                'fontSize'   => 10,
                'fontFamily' => 'Inter',
                'color'      => '#d1d5db',
                'align'      => 'center',
            ),
        );
    }

    /**
     * Academic template elements - Traditional university style
     */
    private function get_academic_elements() {
        return array(
            // Ornate double border - outer
            array(
                'id'          => 'outer-border',
                'type'        => 'shape',
                'shape'       => 'rectangle',
                'x'           => 25,
                'y'           => 25,
                'width'       => 792,
                'height'      => 545,
                'fill'        => 'transparent',
                'stroke'      => '#1e3a5f',
                'strokeWidth' => 3,
            ),
            // Inner border
            array(
                'id'          => 'inner-border',
                'type'        => 'shape',
                'shape'       => 'rectangle',
                'x'           => 35,
                'y'           => 35,
                'width'       => 772,
                'height'      => 525,
                'fill'        => 'transparent',
                'stroke'      => '#1e3a5f',
                'strokeWidth' => 1,
            ),
            // Institution header
            array(
                'id'         => 'institution',
                'type'       => 'text',
                'content'    => '{site_name}',
                'x'          => 421,
                'y'          => 70,
                'width'      => 600,
                'fontSize'   => 16,
                'fontFamily' => 'Georgia',
                'fontWeight' => 'normal',
                'color'      => '#1e3a5f',
                'align'      => 'center',
            ),
            // Decorative line
            array(
                'id'          => 'header-line',
                'type'        => 'shape',
                'shape'       => 'rectangle',
                'x'           => 321,
                'y'           => 100,
                'width'       => 200,
                'height'      => 1,
                'fill'        => '#1e3a5f',
                'stroke'      => 'transparent',
                'strokeWidth' => 0,
            ),
            // Certificate title - formal
            array(
                'id'         => 'title',
                'type'       => 'text',
                'content'    => 'ABSCHLUSSZERTIFIKAT',
                'x'          => 421,
                'y'          => 130,
                'width'      => 700,
                'fontSize'   => 32,
                'fontFamily' => 'Georgia',
                'fontWeight' => 'normal',
                'color'      => '#1e3a5f',
                'align'      => 'center',
            ),
            // Formal text
            array(
                'id'         => 'formal-text',
                'type'       => 'text',
                'content'    => 'Hiermit wird bescheinigt, dass',
                'x'          => 421,
                'y'          => 195,
                'width'      => 600,
                'fontSize'   => 14,
                'fontFamily' => 'Georgia',
                'fontStyle'  => 'italic',
                'color'      => '#374151',
                'align'      => 'center',
            ),
            // Student name - prominent serif
            array(
                'id'         => 'student-name',
                'type'       => 'text',
                'content'    => '{student_name}',
                'x'          => 421,
                'y'          => 240,
                'width'      => 700,
                'fontSize'   => 36,
                'fontFamily' => 'Georgia',
                'fontWeight' => 'normal',
                'color'      => '#111827',
                'align'      => 'center',
            ),
            // Completion text
            array(
                'id'         => 'completion-text',
                'type'       => 'text',
                'content'    => 'den nachfolgenden Kurs erfolgreich absolviert hat:',
                'x'          => 421,
                'y'          => 300,
                'width'      => 600,
                'fontSize'   => 14,
                'fontFamily' => 'Georgia',
                'fontStyle'  => 'italic',
                'color'      => '#374151',
                'align'      => 'center',
            ),
            // Course title
            array(
                'id'         => 'course-title',
                'type'       => 'text',
                'content'    => '{course_title}',
                'x'          => 421,
                'y'          => 345,
                'width'      => 700,
                'fontSize'   => 22,
                'fontFamily' => 'Georgia',
                'fontWeight' => 'bold',
                'color'      => '#1e3a5f',
                'align'      => 'center',
            ),
            // Course details
            array(
                'id'         => 'course-details',
                'type'       => 'text',
                'content'    => 'Umfang: {course_lessons} Lektionen | Dauer: {course_duration}',
                'x'          => 421,
                'y'          => 385,
                'width'      => 600,
                'fontSize'   => 12,
                'fontFamily' => 'Georgia',
                'color'      => '#6b7280',
                'align'      => 'center',
            ),
            // Grade
            array(
                'id'         => 'grade',
                'type'       => 'text',
                'content'    => 'Bewertung: {grade}',
                'x'          => 421,
                'y'          => 420,
                'width'      => 300,
                'fontSize'   => 14,
                'fontFamily' => 'Georgia',
                'fontWeight' => 'bold',
                'color'      => '#1e3a5f',
                'align'      => 'center',
            ),
            // Date - formal style
            array(
                'id'         => 'date',
                'type'       => 'text',
                'content'    => 'Ausgestellt am {issue_date_long}',
                'x'          => 120,
                'y'          => 490,
                'width'      => 250,
                'fontSize'   => 12,
                'fontFamily' => 'Georgia',
                'color'      => '#374151',
                'align'      => 'left',
            ),
            // Certificate number
            array(
                'id'         => 'cert-number',
                'type'       => 'text',
                'content'    => 'Urkundennummer: {certificate_number}',
                'x'          => 120,
                'y'          => 515,
                'width'      => 350,
                'fontSize'   => 10,
                'fontFamily' => 'Georgia',
                'color'      => '#6b7280',
                'align'      => 'left',
            ),
            // Signature with title
            array(
                'id'        => 'signature',
                'type'      => 'signature',
                'x'         => 530,
                'y'         => 470,
                'width'     => 200,
                'label'     => '{course_instructor}\nKursleitung',
                'lineColor' => '#1e3a5f',
            ),
            // QR Code
            array(
                'id'      => 'qrcode',
                'type'    => 'qrcode',
                'content' => '{verification_url}',
                'x'       => 750,
                'y'       => 475,
                'width'   => 55,
                'height'  => 55,
            ),
        );
    }

    /**
     * AJAX: Save template
     */
    public function ajax_save_template() {
        check_ajax_referer( 'tcp_template_editor', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Keine Berechtigung.', 'theme-course-pro' ) ) );
        }

        $data = isset( $_POST['template'] ) ? json_decode( stripslashes( $_POST['template'] ), true ) : array();

        if ( empty( $data ) ) {
            wp_send_json_error( array( 'message' => __( 'Keine Daten empfangen.', 'theme-course-pro' ) ) );
        }

        $result = $this->save_template( $data );

        if ( $result ) {
            wp_send_json_success( array(
                'id'      => $result,
                'message' => __( 'Template gespeichert.', 'theme-course-pro' ),
            ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Fehler beim Speichern.', 'theme-course-pro' ) ) );
        }
    }

    /**
     * AJAX: Delete template
     */
    public function ajax_delete_template() {
        check_ajax_referer( 'tcp_template_editor', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Keine Berechtigung.', 'theme-course-pro' ) ) );
        }

        $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;

        if ( ! $id ) {
            wp_send_json_error( array( 'message' => __( 'Ungültige Template-ID.', 'theme-course-pro' ) ) );
        }

        if ( $this->delete_template( $id ) ) {
            wp_send_json_success( array( 'message' => __( 'Template gelöscht.', 'theme-course-pro' ) ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Fehler beim Löschen.', 'theme-course-pro' ) ) );
        }
    }

    /**
     * AJAX: Duplicate template
     */
    public function ajax_duplicate_template() {
        check_ajax_referer( 'tcp_template_editor', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => __( 'Keine Berechtigung.', 'theme-course-pro' ) ) );
        }

        $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
        $new_id = $this->duplicate_template( $id );

        if ( $new_id ) {
            wp_send_json_success( array(
                'id'      => $new_id,
                'message' => __( 'Template dupliziert.', 'theme-course-pro' ),
            ) );
        } else {
            wp_send_json_error( array( 'message' => __( 'Fehler beim Duplizieren.', 'theme-course-pro' ) ) );
        }
    }

    /**
     * AJAX: Get template
     */
    public function ajax_get_template() {
        check_ajax_referer( 'tcp_template_editor', 'nonce' );

        $id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
        $template = $this->get_template( $id );

        if ( $template ) {
            wp_send_json_success( $template );
        } else {
            wp_send_json_error( array( 'message' => __( 'Template nicht gefunden.', 'theme-course-pro' ) ) );
        }
    }

    /**
     * AJAX: Preview template
     */
    public function ajax_preview_template() {
        check_ajax_referer( 'tcp_template_editor', 'nonce' );

        $data = isset( $_POST['template'] ) ? json_decode( stripslashes( $_POST['template'] ), true ) : array();

        // Generate preview HTML with sample data
        $sample_data = array(
            '{student_name}'       => 'Max Mustermann',
            '{student_first_name}' => 'Max',
            '{student_last_name}'  => 'Mustermann',
            '{student_email}'      => 'max@example.com',
            '{course_title}'       => 'WordPress Masterclass 2024',
            '{course_duration}'    => '12 Stunden',
            '{course_lessons}'     => '48',
            '{course_instructor}'  => 'Dr. Anna Schmidt',
            '{certificate_number}' => 'TCP-2024-ABCD1234',
            '{issue_date}'         => date_i18n( get_option( 'date_format' ) ),
            '{issue_date_long}'    => date_i18n( 'j. F Y' ),
            '{expiry_date}'        => date_i18n( get_option( 'date_format' ), strtotime( '+1 year' ) ),
            '{verification_url}'   => home_url( '/zertifikat/TCP-2024-ABCD1234' ),
            '{completion_date}'    => date_i18n( get_option( 'date_format' ) ),
            '{quiz_score}'         => '92%',
            '{total_points}'       => '1,250',
            '{grade}'              => 'Sehr gut',
            '{site_name}'          => get_bloginfo( 'name' ),
            '{site_url}'           => home_url(),
            '{current_year}'       => date( 'Y' ),
        );

        $html = $this->render_template_html( $data, $sample_data );

        wp_send_json_success( array( 'html' => $html ) );
    }

    /**
     * AJAX: Export template as PDF
     */
    public function ajax_export_template_pdf() {
        check_ajax_referer( 'tcp_template_editor', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'Keine Berechtigung.', 'theme-course-pro' ) );
        }

        $template_id = isset( $_GET['template_id'] ) ? absint( $_GET['template_id'] ) : 0;
        
        $template = null;
        if ( $template_id ) {
            $template = $this->get_template( $template_id );
        }

        if ( ! $template ) {
            wp_die( __( 'Template nicht gefunden.', 'theme-course-pro' ) );
        }

        // Generate preview HTML with sample data
        $sample_data = array(
            '{student_name}'       => 'Max Mustermann',
            '{student_first_name}' => 'Max',
            '{student_last_name}'  => 'Mustermann',
            '{student_email}'      => 'max@example.com',
            '{course_title}'       => 'WordPress Masterclass 2024',
            '{course_duration}'    => '12 Stunden',
            '{course_lessons}'     => '48',
            '{course_instructor}'  => 'Dr. Anna Schmidt',
            '{certificate_number}' => 'TCP-2024-PREVIEW',
            '{issue_date}'         => date_i18n( get_option( 'date_format' ) ),
            '{issue_date_long}'    => date_i18n( 'j. F Y' ),
            '{expiry_date}'        => date_i18n( get_option( 'date_format' ), strtotime( '+1 year' ) ),
            '{verification_url}'   => home_url( '/zertifikat/TCP-2024-PREVIEW' ),
            '{completion_date}'    => date_i18n( get_option( 'date_format' ) ),
            '{quiz_score}'         => '92%',
            '{total_points}'       => '1,250',
            '{grade}'              => 'Sehr gut',
            '{site_name}'          => get_bloginfo( 'name' ),
            '{site_url}'           => home_url(),
            '{site_logo}'          => $this->get_site_logo(),
            '{current_year}'       => date( 'Y' ),
        );

        $inner_html = $this->render_template_html( (array) $template, $sample_data );
        
        // Wrap in full HTML document for PDF
        $html = $this->wrap_for_pdf( $inner_html, $template );
        
        // Generate PDF
        $this->output_template_pdf( $html, $template->name );
    }

    /**
     * Get site logo URL
     */
    private function get_site_logo() {
        $custom_logo_id = get_theme_mod( 'custom_logo' );
        if ( $custom_logo_id ) {
            return wp_get_attachment_image_url( $custom_logo_id, 'medium' );
        }
        return get_option( 'tcp_certificate_logo', '' );
    }

    /**
     * Wrap template HTML in full document for PDF
     */
    private function wrap_for_pdf( $inner_html, $template ) {
        $width = $template->width ?? 842;
        $height = $template->height ?? 595;
        $orientation = ( $width > $height ) ? 'landscape' : 'portrait';
        
        return '<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>' . esc_html( $template->name ) . '</title>
    <style>
        @page {
            size: A4 ' . $orientation . ';
            margin: 0;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: "Helvetica Neue", Helvetica, Arial, sans-serif;
            background: #fff;
        }
        .tcp-certificate-preview {
            position: relative;
        }
    </style>
</head>
<body>' . $inner_html . '</body>
</html>';
    }

    /**
     * Output template as PDF
     */
    private function output_template_pdf( $html, $template_name ) {
        $filename = sanitize_file_name( $template_name ) . '-preview.pdf';
        
        // Try TCPDF first
        if ( class_exists( 'TCPDF' ) ) {
            $pdf = new \TCPDF( 'L', 'mm', 'A4', true, 'UTF-8', false );
            $pdf->SetCreator( get_bloginfo( 'name' ) );
            $pdf->SetTitle( $template_name . ' - Preview' );
            $pdf->setPrintHeader( false );
            $pdf->setPrintFooter( false );
            $pdf->SetMargins( 0, 0, 0 );
            $pdf->SetAutoPageBreak( false, 0 );
            $pdf->AddPage();
            $pdf->writeHTML( $html, true, false, true, false, '' );
            $pdf->Output( $filename, 'D' );
            exit;
        }
        
        // Try DOMPDF
        if ( class_exists( 'Dompdf\\Dompdf' ) ) {
            $dompdf = new \Dompdf\Dompdf();
            $dompdf->loadHtml( $html );
            $dompdf->setPaper( 'A4', 'landscape' );
            $dompdf->render();
            $dompdf->stream( $filename, array( 'Attachment' => true ) );
            exit;
        }
        
        // Fallback: Output HTML
        header( 'Content-Type: text/html; charset=utf-8' );
        echo $html;
        echo '<script>window.print();</script>';
        exit;
    }

    /**
     * Render template to HTML
     */
    public function render_template_html( $template, $data = array() ) {
        $elements = $template['elements'] ?? array();
        $width = $template['width'] ?? 842;
        $height = $template['height'] ?? 595;
        $bg_color = $template['background_color'] ?? '#ffffff';
        $bg_image = $template['background_image'] ?? '';

        $style = "width: {$width}px; height: {$height}px; background-color: {$bg_color};";
        if ( $bg_image ) {
            $style .= " background-image: url('{$bg_image}'); background-size: cover;";
        }

        $html = "<div class=\"tcp-certificate-preview\" style=\"{$style} position: relative;\">";

        foreach ( $elements as $element ) {
            $html .= $this->render_element( $element, $data );
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * Render single element
     */
    private function render_element( $element, $data = array() ) {
        $type = $element['type'] ?? 'text';
        $x = $element['x'] ?? 0;
        $y = $element['y'] ?? 0;
        $width = isset( $element['width'] ) ? "width: {$element['width']}px;" : '';
        $height = isset( $element['height'] ) ? "height: {$element['height']}px;" : '';

        $base_style = "position: absolute; left: {$x}px; top: {$y}px; {$width} {$height}";

        switch ( $type ) {
            case 'text':
                return $this->render_text_element( $element, $data, $base_style );
            case 'image':
                return $this->render_image_element( $element, $data, $base_style );
            case 'shape':
                return $this->render_shape_element( $element, $base_style );
            case 'signature':
                return $this->render_signature_element( $element, $base_style );
            case 'qrcode':
                return $this->render_qrcode_element( $element, $data, $base_style );
            default:
                return '';
        }
    }

    /**
     * Render text element
     */
    private function render_text_element( $element, $data, $base_style ) {
        $content = $element['content'] ?? '';
        $fontSize = $element['fontSize'] ?? 16;
        $fontFamily = $element['fontFamily'] ?? 'Arial';
        $fontWeight = $element['fontWeight'] ?? 'normal';
        $fontStyle = $element['fontStyle'] ?? 'normal';
        $color = $element['color'] ?? '#000000';
        $align = $element['align'] ?? 'left';

        // Replace placeholders
        $content = str_replace( array_keys( $data ), array_values( $data ), $content );

        $style = "{$base_style} font-size: {$fontSize}px; font-family: '{$fontFamily}', sans-serif; ";
        $style .= "font-weight: {$fontWeight}; font-style: {$fontStyle}; color: {$color}; text-align: {$align};";

        if ( $align === 'center' ) {
            $style .= ' transform: translateX(-50%);';
        }

        return "<div style=\"{$style}\">{$content}</div>";
    }

    /**
     * Render image element
     */
    private function render_image_element( $element, $data, $base_style ) {
        $src = $element['src'] ?? '';
        $placeholder = $element['placeholder'] ?? '';

        if ( $placeholder && isset( $data[ $placeholder ] ) ) {
            $src = $data[ $placeholder ];
        }

        if ( empty( $src ) ) {
            return "<div style=\"{$base_style} background: #f3f4f6; display: flex; align-items: center; justify-content: center;\">
                <span style=\"color: #9ca3af;\">Bild</span>
            </div>";
        }

        return "<img src=\"{$src}\" style=\"{$base_style} object-fit: contain;\" />";
    }

    /**
     * Render shape element
     */
    private function render_shape_element( $element, $base_style ) {
        $shape = $element['shape'] ?? 'rectangle';
        $fill = $element['fill'] ?? 'transparent';
        $stroke = $element['stroke'] ?? '#000000';
        $strokeWidth = $element['strokeWidth'] ?? 1;

        $radius = $shape === 'circle' ? '50%' : ( $shape === 'rounded' ? '8px' : '0' );

        $style = "{$base_style} background: {$fill}; border: {$strokeWidth}px solid {$stroke}; border-radius: {$radius};";

        return "<div style=\"{$style}\"></div>";
    }

    /**
     * Render signature element
     */
    private function render_signature_element( $element, $base_style ) {
        $label = $element['label'] ?? '';
        $width = $element['width'] ?? 150;

        return "<div style=\"{$base_style} text-align: center;\">
            <div style=\"width: {$width}px; border-bottom: 1px solid #666; height: 40px;\"></div>
            <div style=\"font-size: 11px; color: #666; margin-top: 4px;\">{$label}</div>
        </div>";
    }

    /**
     * Render QR code element
     */
    private function render_qrcode_element( $element, $data, $base_style ) {
        $content = $element['content'] ?? '{verification_url}';
        $content = str_replace( array_keys( $data ), array_values( $data ), $content );
        $size = $element['width'] ?? 80;

        // Use Google Charts API for QR code
        $qr_url = 'https://chart.googleapis.com/chart?cht=qr&chs=' . $size . 'x' . $size . '&chl=' . urlencode( $content );

        return "<img src=\"{$qr_url}\" style=\"{$base_style}\" />";
    }

    /**
     * AJAX: Upload image
     */
    public function ajax_upload_image() {
        check_ajax_referer( 'tcp_template_editor', 'nonce' );

        if ( ! current_user_can( 'upload_files' ) ) {
            wp_send_json_error( array( 'message' => __( 'Keine Berechtigung.', 'theme-course-pro' ) ) );
        }

        if ( empty( $_FILES['image'] ) ) {
            wp_send_json_error( array( 'message' => __( 'Keine Datei hochgeladen.', 'theme-course-pro' ) ) );
        }

        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        $attachment_id = media_handle_upload( 'image', 0 );

        if ( is_wp_error( $attachment_id ) ) {
            wp_send_json_error( array( 'message' => $attachment_id->get_error_message() ) );
        }

        wp_send_json_success( array(
            'id'  => $attachment_id,
            'url' => wp_get_attachment_url( $attachment_id ),
        ) );
    }
}
