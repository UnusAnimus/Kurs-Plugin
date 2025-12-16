<?php
/**
 * Certificate Template Editor View
 *
 * @package ThemeCoursePro
 * @since 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get template manager instance
$template_manager = TCP_Certificate_Templates::instance();
$placeholders = $template_manager->get_placeholders();
$presets = $template_manager->get_presets();
$templates = $template_manager->get_templates();
$backgrounds = $template_manager->get_background_images();

// Get current template if editing - support both 'id' and 'template_id' parameters
$template_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : ( isset( $_GET['template_id'] ) ? absint( $_GET['template_id'] ) : 0 );
$current_template = $template_id ? $template_manager->get_template( $template_id ) : null;
?>

<div id="tcp-certificate-editor" class="tcp-certificate-editor">
    <!-- Editor Notices -->
    <div class="tcp-editor-notices"></div>

    <!-- Editor Header -->
    <div class="tcp-editor-header">
        <div class="tcp-editor-header-left">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=tcp-certificates&tab=templates' ) ); ?>" class="tcp-back-link">
                <span class="dashicons dashicons-arrow-left-alt"></span>
                <?php esc_html_e( 'Zurück', 'theme-course-pro' ); ?>
            </a>
            <input type="text" id="tcp-template-name" class="tcp-template-name-input" 
                   value="<?php echo esc_attr( $current_template ? $current_template->name : __( 'Neues Template', 'theme-course-pro' ) ); ?>"
                   placeholder="<?php esc_attr_e( 'Template-Name', 'theme-course-pro' ); ?>">
        </div>
        <div class="tcp-editor-header-right">
            <button type="button" id="tcp-preview-template" class="button">
                <span class="dashicons dashicons-visibility"></span>
                <?php esc_html_e( 'Vorschau', 'theme-course-pro' ); ?>
            </button>
            <button type="button" id="tcp-export-template" class="button">
                <span class="dashicons dashicons-download"></span>
                <?php esc_html_e( 'Export', 'theme-course-pro' ); ?>
            </button>
            <button type="button" id="tcp-save-template" class="button button-primary">
                <span class="dashicons dashicons-saved"></span>
                <?php esc_html_e( 'Speichern', 'theme-course-pro' ); ?>
            </button>
        </div>
    </div>

    <!-- Main Editor Area -->
    <div class="tcp-editor-main">
        
        <!-- Left Sidebar - Elements -->
        <div class="tcp-editor-sidebar tcp-elements-panel">
            <div class="tcp-panel-header">
                <h3><?php esc_html_e( 'Elemente', 'theme-course-pro' ); ?></h3>
            </div>
            <div class="tcp-panel-content">
                
                <!-- Text Elements -->
                <div class="tcp-element-group">
                    <h4><?php esc_html_e( 'Text', 'theme-course-pro' ); ?></h4>
                    <div class="tcp-element-items">
                        <div class="tcp-element-item" data-type="heading" draggable="true">
                            <span class="dashicons dashicons-heading"></span>
                            <span><?php esc_html_e( 'Überschrift', 'theme-course-pro' ); ?></span>
                        </div>
                        <div class="tcp-element-item" data-type="text" draggable="true">
                            <span class="dashicons dashicons-editor-textcolor"></span>
                            <span><?php esc_html_e( 'Text', 'theme-course-pro' ); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Placeholders -->
                <div class="tcp-element-group">
                    <h4><?php esc_html_e( 'Platzhalter', 'theme-course-pro' ); ?></h4>
                    <div class="tcp-element-items tcp-placeholder-items">
                        <?php foreach ( $placeholders as $group_key => $group ) : ?>
                            <div class="tcp-placeholder-group">
                                <span class="tcp-placeholder-group-label"><?php echo esc_html( $group['label'] ); ?></span>
                                <?php foreach ( $group['items'] as $placeholder => $label ) : ?>
                                    <div class="tcp-element-item tcp-placeholder-item" data-type="placeholder" data-placeholder="<?php echo esc_attr( $placeholder ); ?>" draggable="true">
                                        <span class="dashicons dashicons-shortcode"></span>
                                        <span title="<?php echo esc_attr( $placeholder ); ?>"><?php echo esc_html( $label ); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Media -->
                <div class="tcp-element-group">
                    <h4><?php esc_html_e( 'Medien', 'theme-course-pro' ); ?></h4>
                    <div class="tcp-element-items">
                        <div class="tcp-element-item" data-type="image" draggable="true">
                            <span class="dashicons dashicons-format-image"></span>
                            <span><?php esc_html_e( 'Bild', 'theme-course-pro' ); ?></span>
                        </div>
                        <div class="tcp-element-item" data-type="logo" draggable="true">
                            <span class="dashicons dashicons-admin-site-alt3"></span>
                            <span><?php esc_html_e( 'Logo', 'theme-course-pro' ); ?></span>
                        </div>
                        <div class="tcp-element-item" data-type="qrcode" draggable="true">
                            <span class="dashicons dashicons-screenoptions"></span>
                            <span><?php esc_html_e( 'QR-Code', 'theme-course-pro' ); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Shapes -->
                <div class="tcp-element-group">
                    <h4><?php esc_html_e( 'Formen', 'theme-course-pro' ); ?></h4>
                    <div class="tcp-element-items">
                        <div class="tcp-element-item" data-type="shape" draggable="true">
                            <span class="dashicons dashicons-marker"></span>
                            <span><?php esc_html_e( 'Rechteck', 'theme-course-pro' ); ?></span>
                        </div>
                        <div class="tcp-element-item" data-type="circle" draggable="true">
                            <span class="dashicons dashicons-marker"></span>
                            <span><?php esc_html_e( 'Kreis', 'theme-course-pro' ); ?></span>
                        </div>
                        <div class="tcp-element-item" data-type="line" draggable="true">
                            <span class="dashicons dashicons-minus"></span>
                            <span><?php esc_html_e( 'Linie', 'theme-course-pro' ); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Special -->
                <div class="tcp-element-group">
                    <h4><?php esc_html_e( 'Speziell', 'theme-course-pro' ); ?></h4>
                    <div class="tcp-element-items">
                        <div class="tcp-element-item" data-type="signature" draggable="true">
                            <span class="dashicons dashicons-edit"></span>
                            <span><?php esc_html_e( 'Unterschrift', 'theme-course-pro' ); ?></span>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Center - Canvas Area -->
        <div class="tcp-editor-center">
            
            <!-- Toolbar -->
            <div class="tcp-editor-toolbar">
                <div class="tcp-toolbar-group">
                    <button type="button" id="tcp-undo" class="tcp-toolbar-btn" data-action="undo" title="<?php esc_attr_e( 'Rückgängig (Strg+Z)', 'theme-course-pro' ); ?>" disabled>
                        <span class="dashicons dashicons-undo"></span>
                    </button>
                    <button type="button" id="tcp-redo" class="tcp-toolbar-btn" data-action="redo" title="<?php esc_attr_e( 'Wiederholen (Strg+Y)', 'theme-course-pro' ); ?>" disabled>
                        <span class="dashicons dashicons-redo"></span>
                    </button>
                </div>
                
                <div class="tcp-toolbar-separator"></div>
                
                <div class="tcp-toolbar-group">
                    <button type="button" class="tcp-toolbar-btn" data-action="bring-front" title="<?php esc_attr_e( 'Ganz nach vorne', 'theme-course-pro' ); ?>">
                        <span class="dashicons dashicons-arrow-up-alt"></span>
                    </button>
                    <button type="button" class="tcp-toolbar-btn" data-action="send-back" title="<?php esc_attr_e( 'Ganz nach hinten', 'theme-course-pro' ); ?>">
                        <span class="dashicons dashicons-arrow-down-alt"></span>
                    </button>
                </div>
                
                <div class="tcp-toolbar-separator"></div>
                
                <div class="tcp-toolbar-group">
                    <button type="button" class="tcp-toolbar-btn" data-action="duplicate" title="<?php esc_attr_e( 'Duplizieren (Strg+D)', 'theme-course-pro' ); ?>">
                        <span class="dashicons dashicons-admin-page"></span>
                    </button>
                    <button type="button" class="tcp-toolbar-btn" data-action="delete" title="<?php esc_attr_e( 'Löschen (Entf)', 'theme-course-pro' ); ?>">
                        <span class="dashicons dashicons-trash"></span>
                    </button>
                </div>
                
                <div class="tcp-toolbar-spacer"></div>
                
                <div class="tcp-toolbar-group tcp-zoom-controls">
                    <button type="button" id="tcp-zoom-out" class="tcp-toolbar-btn" title="<?php esc_attr_e( 'Verkleinern', 'theme-course-pro' ); ?>">
                        <span class="dashicons dashicons-minus"></span>
                    </button>
                    <span id="tcp-zoom-level" class="tcp-zoom-display">100%</span>
                    <button type="button" id="tcp-zoom-in" class="tcp-toolbar-btn" title="<?php esc_attr_e( 'Vergrößern', 'theme-course-pro' ); ?>">
                        <span class="dashicons dashicons-plus-alt2"></span>
                    </button>
                    <button type="button" id="tcp-zoom-fit" class="tcp-toolbar-btn" title="<?php esc_attr_e( 'Einpassen', 'theme-course-pro' ); ?>">
                        <span class="dashicons dashicons-editor-expand"></span>
                    </button>
                </div>
                
                <div class="tcp-toolbar-separator"></div>
                
                <div class="tcp-toolbar-group tcp-toolbar-options">
                    <label class="tcp-toolbar-checkbox" title="<?php esc_attr_e( 'Raster anzeigen', 'theme-course-pro' ); ?>">
                        <input type="checkbox" id="tcp-toggle-grid" checked>
                        <span class="dashicons dashicons-grid-view"></span>
                    </label>
                    <label class="tcp-toolbar-checkbox" title="<?php esc_attr_e( 'Am Raster ausrichten', 'theme-course-pro' ); ?>">
                        <input type="checkbox" id="tcp-snap-grid" checked>
                        <span class="dashicons dashicons-align-center"></span>
                    </label>
                </div>
            </div>

            <!-- Canvas Container -->
            <div class="tcp-canvas-container">
                <div class="tcp-canvas-wrapper">
                    <div id="tcp-editor-canvas" class="tcp-editor-canvas tcp-show-grid">
                        <!-- Elements are rendered here -->
                    </div>
                </div>
            </div>

        </div>

        <!-- Right Sidebar - Properties & Layers -->
        <div class="tcp-editor-sidebar tcp-right-sidebar">
            
            <!-- Tab Navigation -->
            <div class="tcp-sidebar-tabs">
                <button type="button" class="tcp-sidebar-tab active" data-tab="properties">
                    <?php esc_html_e( 'Eigenschaften', 'theme-course-pro' ); ?>
                </button>
                <button type="button" class="tcp-sidebar-tab" data-tab="layers">
                    <?php esc_html_e( 'Ebenen', 'theme-course-pro' ); ?>
                </button>
                <button type="button" class="tcp-sidebar-tab" data-tab="settings">
                    <?php esc_html_e( 'Seite', 'theme-course-pro' ); ?>
                </button>
            </div>

            <!-- Properties Panel -->
            <div class="tcp-sidebar-panel tcp-properties-panel active" data-panel="properties">
                <div class="tcp-properties-content">
                    <div class="tcp-no-selection">
                        <span class="dashicons dashicons-arrow-left-alt"></span>
                        <p><?php esc_html_e( 'Wähle ein Element aus, um seine Eigenschaften zu bearbeiten.', 'theme-course-pro' ); ?></p>
                    </div>
                </div>
            </div>

            <!-- Layers Panel -->
            <div class="tcp-sidebar-panel tcp-layers-panel" data-panel="layers">
                <div class="tcp-panel-header">
                    <div class="tcp-layer-actions-bar">
                        <button type="button" class="tcp-layer-action-btn" data-layer-action="bring-front" title="<?php esc_attr_e( 'Nach vorne', 'theme-course-pro' ); ?>">
                            <span class="dashicons dashicons-arrow-up-alt"></span>
                        </button>
                        <button type="button" class="tcp-layer-action-btn" data-layer-action="move-up" title="<?php esc_attr_e( 'Eins nach oben', 'theme-course-pro' ); ?>">
                            <span class="dashicons dashicons-arrow-up-alt2"></span>
                        </button>
                        <button type="button" class="tcp-layer-action-btn" data-layer-action="move-down" title="<?php esc_attr_e( 'Eins nach unten', 'theme-course-pro' ); ?>">
                            <span class="dashicons dashicons-arrow-down-alt2"></span>
                        </button>
                        <button type="button" class="tcp-layer-action-btn" data-layer-action="send-back" title="<?php esc_attr_e( 'Nach hinten', 'theme-course-pro' ); ?>">
                            <span class="dashicons dashicons-arrow-down-alt"></span>
                        </button>
                    </div>
                </div>
                <div class="tcp-layers-list">
                    <!-- Layers rendered via JS -->
                </div>
            </div>

            <!-- Settings Panel -->
            <div class="tcp-sidebar-panel tcp-settings-panel" data-panel="settings">
                <div class="tcp-panel-content">
                    
                    <div class="tcp-property-group">
                        <h4><?php esc_html_e( 'Seitenformat', 'theme-course-pro' ); ?></h4>
                        <div class="tcp-orientation-selector">
                            <label class="tcp-orientation-option">
                                <input type="radio" name="tcp-orientation" value="landscape" checked>
                                <span class="tcp-orientation-preview tcp-landscape">
                                    <span class="dashicons dashicons-image-rotate-right"></span>
                                </span>
                                <span><?php esc_html_e( 'Querformat', 'theme-course-pro' ); ?></span>
                            </label>
                            <label class="tcp-orientation-option">
                                <input type="radio" name="tcp-orientation" value="portrait">
                                <span class="tcp-orientation-preview tcp-portrait">
                                    <span class="dashicons dashicons-image-rotate-left"></span>
                                </span>
                                <span><?php esc_html_e( 'Hochformat', 'theme-course-pro' ); ?></span>
                            </label>
                        </div>
                    </div>

                    <div class="tcp-property-group">
                        <h4><?php esc_html_e( 'Hintergrund', 'theme-course-pro' ); ?></h4>
                        <div class="tcp-property-field">
                            <label><?php esc_html_e( 'Farbe', 'theme-course-pro' ); ?></label>
                            <input type="color" id="tcp-bg-color" value="#ffffff" class="tcp-color-picker">
                        </div>
                        <div class="tcp-property-field">
                            <label><?php esc_html_e( 'Hintergrundbild', 'theme-course-pro' ); ?></label>
                            <div class="tcp-bg-image-control">
                                <img id="tcp-bg-image-preview" src="" style="display: none; max-width: 100%; margin-bottom: 10px; border-radius: 4px;">
                                <div class="tcp-bg-buttons">
                                    <button type="button" id="tcp-bg-image-btn" class="button">
                                        <span class="dashicons dashicons-upload"></span>
                                        <?php esc_html_e( 'Eigenes Bild', 'theme-course-pro' ); ?>
                                    </button>
                                    <button type="button" id="tcp-bg-image-remove" class="button" style="display: none;">
                                        <span class="dashicons dashicons-no"></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Background Image Gallery -->
                        <?php if ( ! empty( $backgrounds ) ) : ?>
                        <div class="tcp-property-field">
                            <label><?php esc_html_e( 'Oder wähle eine Vorlage:', 'theme-course-pro' ); ?></label>
                            <div class="tcp-bg-gallery">
                                <div class="tcp-bg-gallery-item tcp-bg-none active" data-bg="">
                                    <div class="tcp-bg-gallery-preview tcp-bg-none-preview">
                                        <span class="dashicons dashicons-no-alt"></span>
                                    </div>
                                    <span class="tcp-bg-gallery-name"><?php esc_html_e( 'Ohne', 'theme-course-pro' ); ?></span>
                                </div>
                                <?php foreach ( $backgrounds as $key => $bg ) : ?>
                                    <div class="tcp-bg-gallery-item" data-bg="<?php echo esc_attr( $bg['url'] ); ?>" data-key="<?php echo esc_attr( $key ); ?>">
                                        <div class="tcp-bg-gallery-preview" style="background-image: url('<?php echo esc_url( $bg['thumbnail'] ); ?>');"></div>
                                        <span class="tcp-bg-gallery-name"><?php echo esc_html( $bg['name'] ); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="tcp-property-group">
                        <h4><?php esc_html_e( 'Vorlagen', 'theme-course-pro' ); ?></h4>
                        <p class="description"><?php esc_html_e( 'Starte mit einer Vorlage:', 'theme-course-pro' ); ?></p>
                        <div class="tcp-presets-grid">
                            <?php foreach ( $presets as $key => $preset ) : ?>
                                <button type="button" class="tcp-preset-btn" data-preset="<?php echo esc_attr( $key ); ?>">
                                    <span class="tcp-preset-icon dashicons dashicons-layout"></span>
                                    <span class="tcp-preset-name"><?php echo esc_html( $preset['name'] ); ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

<!-- Placeholder Selection Modal Template -->
<script type="text/html" id="tmpl-tcp-placeholder-modal">
    <div class="tcp-modal tcp-placeholder-modal">
        <div class="tcp-modal-overlay"></div>
        <div class="tcp-modal-content">
            <div class="tcp-modal-header">
                <h3><?php esc_html_e( 'Platzhalter einfügen', 'theme-course-pro' ); ?></h3>
                <button type="button" class="tcp-modal-close">&times;</button>
            </div>
            <div class="tcp-modal-body">
                <div class="tcp-placeholder-list">
                    <?php foreach ( $placeholders as $group_key => $group ) : ?>
                        <div class="tcp-placeholder-modal-group">
                            <h4><?php echo esc_html( $group['label'] ); ?></h4>
                            <?php foreach ( $group['items'] as $placeholder => $label ) : ?>
                                <button type="button" class="tcp-placeholder-select-btn" data-placeholder="<?php echo esc_attr( $placeholder ); ?>">
                                    <code><?php echo esc_html( $placeholder ); ?></code>
                                    <span><?php echo esc_html( $label ); ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</script>

<script>
// Pass data to JavaScript
var tcpCertEditor = {
    ajaxUrl: '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>',
    nonce: '<?php echo esc_js( wp_create_nonce( 'tcp_template_editor' ) ); ?>',
    templateId: <?php echo intval( $template_id ); ?>,
    template: <?php echo $current_template ? wp_json_encode( $current_template ) : 'null'; ?>,
    presets: <?php echo wp_json_encode( $presets ); ?>,
    i18n: {
        confirmDelete: '<?php esc_html_e( 'Element wirklich löschen?', 'theme-course-pro' ); ?>',
        unsavedChanges: '<?php esc_html_e( 'Ungespeicherte Änderungen. Wirklich verlassen?', 'theme-course-pro' ); ?>',
        saved: '<?php esc_html_e( 'Gespeichert!', 'theme-course-pro' ); ?>',
        error: '<?php esc_html_e( 'Fehler beim Speichern.', 'theme-course-pro' ); ?>'
    }
};
</script>
