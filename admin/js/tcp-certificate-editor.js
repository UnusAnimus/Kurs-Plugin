/**
 * TCP Certificate Template Editor
 * 
 * Drag & Drop visueller Editor für Zertifikat-Templates
 * 
 * @package ThemeCoursePro
 * @since 1.1.0
 */

(function($) {
    'use strict';

    // Editor State
    window.TCPCertEditor = {
        canvas: null,
        elements: [],
        selectedElement: null,
        template: {
            id: 0,
            name: '',
            orientation: 'landscape',
            width: 842,
            height: 595,
            background_color: '#ffffff',
            background_image: '',
            elements: [],
            settings: {}
        },
        zoom: 1,
        history: [],
        historyIndex: -1,
        isDragging: false,
        isResizing: false,
        dragOffset: { x: 0, y: 0 },
        gridSize: 10,
        snapToGrid: true,
        showGrid: true,
        clipboard: null
    };

    const Editor = window.TCPCertEditor;

    /**
     * Initialize Editor
     */
    Editor.init = function() {
        this.canvas = $('#tcp-editor-canvas');
        
        if (!this.canvas.length) {
            return;
        }

        this.bindEvents();
        this.initDragDrop();
        this.initKeyboard();
        this.loadTemplate();
        this.updateCanvasSize();
        
        console.log('TCP Certificate Editor initialized');
    };

    /**
     * Bind UI Events
     */
    Editor.bindEvents = function() {
        const self = this;

        // Sidebar Tab Switching
        $('.tcp-sidebar-tab').on('click', function() {
            const tab = $(this).data('tab');
            $('.tcp-sidebar-tab').removeClass('active');
            $(this).addClass('active');
            $('.tcp-sidebar-panel').removeClass('active');
            $(`.tcp-sidebar-panel[data-panel="${tab}"]`).addClass('active');
        });

        // Canvas clicks
        this.canvas.on('click', function(e) {
            if (e.target === this) {
                self.deselectAll();
            }
        });

        // Element selection
        this.canvas.on('click', '.tcp-canvas-element', function(e) {
            e.stopPropagation();
            self.selectElement($(this).data('id'));
        });

        // Element drag start
        this.canvas.on('mousedown', '.tcp-canvas-element', function(e) {
            if ($(e.target).hasClass('tcp-resize-handle')) return;
            self.startDrag(e, $(this));
        });

        // Resize handles
        this.canvas.on('mousedown', '.tcp-resize-handle', function(e) {
            e.stopPropagation();
            self.startResize(e, $(this));
        });

        // Toolbar actions
        $('.tcp-editor-toolbar').on('click', '[data-action]', function() {
            const action = $(this).data('action');
            self.handleToolbarAction(action, $(this));
        });

        // Zoom controls
        $('#tcp-zoom-in').on('click', () => self.setZoom(self.zoom + 0.1));
        $('#tcp-zoom-out').on('click', () => self.setZoom(self.zoom - 0.1));
        $('#tcp-zoom-reset').on('click', () => self.setZoom(1));
        $('#tcp-zoom-fit').on('click', () => self.zoomToFit());

        // Properties panel inputs
        $('.tcp-properties-panel').on('change input', 'input, select, textarea', function() {
            self.updateElementProperty($(this));
        });

        // Color pickers
        $('.tcp-color-picker').on('change', function() {
            self.updateElementProperty($(this));
        });

        // Style buttons (Bold, Italic, Underline)
        $(document).on('click', '.tcp-style-btn', function() {
            self.updateElementProperty($(this));
        });

        // Align buttons
        $(document).on('click', '.tcp-align-btn', function() {
            const prop = $(this).data('prop');
            const value = $(this).data('value');
            $(this).siblings().removeClass('active');
            $(this).addClass('active');
            self.updateElement(self.selectedElement, { [prop]: value });
        });

        // Insert Placeholder Button
        $(document).on('click', '.tcp-insert-placeholder-btn', function() {
            self.showPlaceholderModal();
        });

        // Template name
        $('#tcp-template-name').on('change', function() {
            self.template.name = $(this).val();
        });

        // Orientation
        $('[name="tcp-orientation"]').on('change', function() {
            self.setOrientation($(this).val());
        });

        // Background color
        $('#tcp-bg-color').on('change', function() {
            self.template.background_color = $(this).val();
            self.updateCanvasBackground();
        });

        // Background image
        $('#tcp-bg-image-btn').on('click', () => self.selectBackgroundImage());
        $('#tcp-bg-image-remove').on('click', () => self.removeBackgroundImage());

        // Background Gallery Tiles
        $('.tcp-bg-gallery-item').on('click', function() {
            const $tile = $(this);
            const bgUrl = $tile.data('bg');
            const bgKey = $tile.data('key');
            
            // Update active state
            $('.tcp-bg-gallery-item').removeClass('active');
            $tile.addClass('active');
            
            // Apply background
            if (!bgUrl || bgUrl === '') {
                self.removeBackgroundImage();
            } else {
                self.setBackgroundImage(bgUrl);
            }
        });

        // Save button
        $('#tcp-save-template').on('click', () => self.saveTemplate());

        // Preview button
        $('#tcp-preview-template').on('click', () => self.previewTemplate());

        // Export button
        $('#tcp-export-template').on('click', () => self.exportTemplate());

        // Grid toggle
        $('#tcp-toggle-grid').on('change', function() {
            self.showGrid = $(this).is(':checked');
            self.canvas.toggleClass('tcp-show-grid', self.showGrid);
        });

        // Snap to grid toggle
        $('#tcp-snap-grid').on('change', function() {
            self.snapToGrid = $(this).is(':checked');
        });

        // Preset buttons
        $('.tcp-preset-btn').on('click', function() {
            const preset = $(this).data('preset');
            self.loadPreset(preset);
        });

        // Layer actions (fix: correct selector from .tcp-layer-panel to .tcp-layers-panel)
        $('.tcp-layers-panel').on('click', '[data-layer-action]', function() {
            const action = $(this).data('layer-action');
            self.handleLayerAction(action);
        });

        // Mouse move/up for drag & resize
        $(document).on('mousemove', (e) => self.handleMouseMove(e));
        $(document).on('mouseup', (e) => self.handleMouseUp(e));
    };

    /**
     * Initialize Drag & Drop from Elements Panel
     */
    Editor.initDragDrop = function() {
        const self = this;

        // Make element items draggable
        $('.tcp-element-item').draggable({
            helper: 'clone',
            appendTo: 'body',
            zIndex: 10000,
            cursor: 'grabbing',
            opacity: 0.8,
            revert: 'invalid'
        });

        // Make canvas droppable
        this.canvas.droppable({
            accept: '.tcp-element-item',
            drop: function(e, ui) {
                const type = ui.draggable.data('type');
                const offset = self.canvas.offset();
                const x = (ui.offset.left - offset.left) / self.zoom;
                const y = (ui.offset.top - offset.top) / self.zoom;
                
                // Check for placeholder content
                const options = { x: Math.round(x), y: Math.round(y) };
                if (type === 'placeholder') {
                    const placeholder = ui.draggable.data('placeholder');
                    if (placeholder) {
                        options.content = placeholder;
                    }
                }
                
                self.addElement(type, options);
            }
        });
    };

    /**
     * Initialize Keyboard Shortcuts
     */
    Editor.initKeyboard = function() {
        const self = this;

        $(document).on('keydown', function(e) {
            // Skip if in input
            if ($(e.target).is('input, textarea, select')) return;

            const key = e.key.toLowerCase();
            const ctrl = e.ctrlKey || e.metaKey;

            // Delete selected element
            if ((key === 'delete' || key === 'backspace') && self.selectedElement) {
                e.preventDefault();
                self.deleteElement(self.selectedElement);
            }

            // Undo: Ctrl+Z
            if (ctrl && key === 'z' && !e.shiftKey) {
                e.preventDefault();
                self.undo();
            }

            // Redo: Ctrl+Shift+Z or Ctrl+Y
            if (ctrl && (key === 'y' || (key === 'z' && e.shiftKey))) {
                e.preventDefault();
                self.redo();
            }

            // Copy: Ctrl+C
            if (ctrl && key === 'c' && self.selectedElement) {
                e.preventDefault();
                self.copyElement();
            }

            // Paste: Ctrl+V
            if (ctrl && key === 'v' && self.clipboard) {
                e.preventDefault();
                self.pasteElement();
            }

            // Duplicate: Ctrl+D
            if (ctrl && key === 'd' && self.selectedElement) {
                e.preventDefault();
                self.duplicateElement();
            }

            // Select all: Ctrl+A
            if (ctrl && key === 'a') {
                e.preventDefault();
                // Could implement multi-select
            }

            // Save: Ctrl+S
            if (ctrl && key === 's') {
                e.preventDefault();
                self.saveTemplate();
            }

            // Arrow keys - move element
            if (['arrowup', 'arrowdown', 'arrowleft', 'arrowright'].includes(key) && self.selectedElement) {
                e.preventDefault();
                const step = e.shiftKey ? 10 : 1;
                self.nudgeElement(key, step);
            }

            // Escape - deselect
            if (key === 'escape') {
                self.deselectAll();
            }
        });
    };

    /**
     * Load Template
     */
    Editor.loadTemplate = function(id) {
        const self = this;
        const templateId = id || this.getUrlParam('template_id');

        if (templateId) {
            $.ajax({
                url: tcpCertEditor.ajaxUrl,
                type: 'GET',
                data: {
                    action: 'tcp_get_template',
                    id: templateId,
                    nonce: tcpCertEditor.nonce
                },
                success: function(response) {
                    if (response.success) {
                        self.template = response.data;
                        self.renderTemplate();
                        self.saveHistory();
                    }
                }
            });
        } else {
            // Load from presets or start blank
            this.renderTemplate();
            this.saveHistory();
        }
    };

    /**
     * Render Template
     */
    Editor.renderTemplate = function() {
        // Clear canvas
        this.canvas.find('.tcp-canvas-element').remove();

        // Update UI
        $('#tcp-template-name').val(this.template.name);
        $('[name="tcp-orientation"][value="' + this.template.orientation + '"]').prop('checked', true);
        $('#tcp-bg-color').val(this.template.background_color);

        // Update canvas
        this.updateCanvasSize();
        this.updateCanvasBackground();

        // Render elements
        this.elements = this.template.elements || [];
        this.elements.forEach(el => this.renderElement(el));

        // Update layers panel
        this.updateLayersPanel();
    };

    /**
     * Update Canvas Size
     */
    Editor.updateCanvasSize = function() {
        const w = this.template.orientation === 'portrait' ? 595 : 842;
        const h = this.template.orientation === 'portrait' ? 842 : 595;
        
        this.template.width = w;
        this.template.height = h;

        this.canvas.css({
            width: w * this.zoom,
            height: h * this.zoom,
            transform: `scale(${this.zoom})`,
            transformOrigin: 'top left'
        });

        // Update wrapper for scroll
        this.canvas.parent().css({
            width: w * this.zoom,
            height: h * this.zoom
        });
    };

    /**
     * Update Canvas Background
     */
    Editor.updateCanvasBackground = function() {
        let style = `background-color: ${this.template.background_color};`;
        
        if (this.template.background_image) {
            style += `background-image: url('${this.template.background_image}'); background-size: cover; background-position: center;`;
        }

        this.canvas.attr('style', style);
    };

    /**
     * Set Background Image from URL
     */
    Editor.setBackgroundImage = function(url) {
        this.template.background_image = url;
        this.updateCanvasBackground();
        this.saveHistory();
    };

    /**
     * Select Background Image via Media Library
     */
    Editor.selectBackgroundImage = function() {
        const self = this;
        
        // WordPress Media Library
        const frame = wp.media({
            title: 'Hintergrundbild auswählen',
            button: { text: 'Als Hintergrund verwenden' },
            multiple: false,
            library: { type: 'image' }
        });

        frame.on('select', function() {
            const attachment = frame.state().get('selection').first().toJSON();
            self.setBackgroundImage(attachment.url);
            
            // Clear gallery selection
            $('.tcp-bg-gallery-item').removeClass('active');
        });

        frame.open();
    };

    /**
     * Remove Background Image
     */
    Editor.removeBackgroundImage = function() {
        this.template.background_image = '';
        this.updateCanvasBackground();
        
        // Clear gallery selection and select "none" if exists
        $('.tcp-bg-gallery-item').removeClass('active');
        $('.tcp-bg-gallery-item.tcp-bg-none').addClass('active');
        
        this.saveHistory();
    };

    /**
     * Add Element
     */
    Editor.addElement = function(type, options = {}) {
        const element = this.createElementData(type, options);
        this.elements.push(element);
        this.renderElement(element);
        this.selectElement(element.id);
        this.updateLayersPanel();
        this.saveHistory();

        return element;
    };

    /**
     * Create Element Data
     */
    Editor.createElementData = function(type, options = {}) {
        const id = 'el-' + Date.now() + '-' + Math.random().toString(36).substr(2, 5);
        
        const defaults = {
            text: {
                type: 'text',
                content: 'Text hier eingeben',
                x: 100,
                y: 100,
                width: 200,
                fontSize: 16,
                fontFamily: 'Inter',
                fontWeight: 'normal',
                fontStyle: 'normal',
                color: '#1f2937',
                align: 'left',
                lineHeight: 1.4
            },
            heading: {
                type: 'text',
                content: 'Überschrift',
                x: 100,
                y: 100,
                width: 400,
                fontSize: 32,
                fontFamily: 'Inter',
                fontWeight: 'bold',
                fontStyle: 'normal',
                color: '#1f2937',
                align: 'center'
            },
            placeholder: {
                type: 'text',
                content: '{student_name}',
                x: 100,
                y: 100,
                width: 300,
                fontSize: 24,
                fontFamily: 'Inter',
                fontWeight: 'bold',
                fontStyle: 'normal',
                color: '#6366f1',
                align: 'center',
                isPlaceholder: true
            },
            image: {
                type: 'image',
                src: '',
                x: 100,
                y: 100,
                width: 150,
                height: 100,
                fit: 'contain'
            },
            shape: {
                type: 'shape',
                shape: 'rectangle',
                x: 100,
                y: 100,
                width: 200,
                height: 100,
                fill: '#6366f1',
                stroke: 'transparent',
                strokeWidth: 0,
                borderRadius: 0
            },
            line: {
                type: 'shape',
                shape: 'line',
                x: 100,
                y: 100,
                width: 200,
                height: 2,
                fill: '#d1d5db',
                stroke: '#d1d5db',
                strokeWidth: 2
            },
            circle: {
                type: 'shape',
                shape: 'circle',
                x: 100,
                y: 100,
                width: 100,
                height: 100,
                fill: '#6366f1',
                stroke: 'transparent',
                strokeWidth: 0
            },
            signature: {
                type: 'signature',
                x: 100,
                y: 400,
                width: 180,
                height: 60,
                label: 'Unterschrift',
                lineColor: '#9ca3af'
            },
            qrcode: {
                type: 'qrcode',
                content: '{verification_url}',
                x: 700,
                y: 450,
                width: 100,
                height: 100
            },
            logo: {
                type: 'image',
                placeholder: '{site_logo}',
                x: 50,
                y: 30,
                width: 120,
                height: 60,
                fit: 'contain'
            }
        };

        const base = defaults[type] || defaults.text;
        
        return {
            id: id,
            ...base,
            ...options,
            locked: false,
            visible: true
        };
    };

    /**
     * Render Element on Canvas
     */
    Editor.renderElement = function(element) {
        const el = this.createElementDOM(element);
        this.canvas.append(el);
        this.positionElement(element);
    };

    /**
     * Create Element DOM
     */
    Editor.createElementDOM = function(element) {
        const $el = $('<div>')
            .addClass('tcp-canvas-element')
            .addClass('tcp-element-' + element.type)
            .attr('data-id', element.id)
            .attr('data-type', element.type);

        // Add resize handles
        const handles = ['nw', 'n', 'ne', 'e', 'se', 's', 'sw', 'w'];
        handles.forEach(pos => {
            $el.append($('<div>').addClass('tcp-resize-handle tcp-resize-' + pos).attr('data-position', pos));
        });

        // Add content based on type
        switch (element.type) {
            case 'text':
                $el.append($('<div>').addClass('tcp-element-content').html(this.formatText(element.content)));
                break;
            case 'image':
                if (element.src) {
                    $el.append($('<img>').attr('src', element.src).css('object-fit', element.fit || 'contain'));
                } else {
                    $el.append($('<div>').addClass('tcp-image-placeholder').html('<span class="dashicons dashicons-format-image"></span>'));
                }
                break;
            case 'shape':
                $el.append($('<div>').addClass('tcp-shape-inner'));
                break;
            case 'signature':
                $el.append(`
                    <div class="tcp-signature-inner">
                        <div class="tcp-signature-line"></div>
                        <div class="tcp-signature-label">${element.label || ''}</div>
                    </div>
                `);
                break;
            case 'qrcode':
                $el.append($('<div>').addClass('tcp-qrcode-inner').html('<span class="dashicons dashicons-screenoptions"></span><span>QR</span>'));
                break;
        }

        return $el;
    };

    /**
     * Position Element
     */
    Editor.positionElement = function(element) {
        const $el = this.canvas.find('[data-id="' + element.id + '"]');
        
        const css = {
            left: element.x + 'px',
            top: element.y + 'px'
        };

        if (element.width) css.width = element.width + 'px';
        if (element.height) css.height = element.height + 'px';

        // Type specific styles
        if (element.type === 'text') {
            Object.assign(css, {
                fontSize: element.fontSize + 'px',
                fontFamily: element.fontFamily,
                fontWeight: element.fontWeight,
                fontStyle: element.fontStyle,
                color: element.color,
                textAlign: element.align,
                lineHeight: element.lineHeight || 1.4
            });
        }

        if (element.type === 'shape') {
            const inner = $el.find('.tcp-shape-inner');
            inner.css({
                backgroundColor: element.fill,
                border: element.strokeWidth + 'px solid ' + element.stroke,
                borderRadius: element.shape === 'circle' ? '50%' : (element.borderRadius || 0) + 'px'
            });
        }

        if (element.type === 'signature') {
            $el.find('.tcp-signature-line').css('borderColor', element.lineColor || '#9ca3af');
            $el.find('.tcp-signature-label').text(element.label || '');
        }

        $el.css(css);

        // Visibility & Lock
        $el.toggleClass('tcp-element-hidden', !element.visible);
        $el.toggleClass('tcp-element-locked', element.locked);
    };

    /**
     * Format Text (highlight placeholders)
     */
    Editor.formatText = function(text) {
        return text.replace(/\{([^}]+)\}/g, '<span class="tcp-placeholder-highlight">{$1}</span>');
    };

    /**
     * Select Element
     */
    Editor.selectElement = function(id) {
        this.deselectAll();
        
        const element = this.elements.find(el => el.id === id);
        if (!element || element.locked) return;

        this.selectedElement = id;
        this.canvas.find('[data-id="' + id + '"]').addClass('tcp-element-selected');
        this.showProperties(element);
        this.highlightLayer(id);
    };

    /**
     * Deselect All
     */
    Editor.deselectAll = function() {
        this.selectedElement = null;
        this.canvas.find('.tcp-canvas-element').removeClass('tcp-element-selected');
        this.hideProperties();
        $('.tcp-layer-item').removeClass('active');
    };

    /**
     * Show Properties Panel
     */
    Editor.showProperties = function(element) {
        const panel = $('.tcp-properties-content');
        panel.empty();

        // Common properties
        let html = `
            <div class="tcp-property-group">
                <h4>Position & Größe</h4>
                <div class="tcp-property-row tcp-property-row-2">
                    <div class="tcp-property-field">
                        <label>X</label>
                        <input type="number" data-prop="x" value="${element.x}">
                    </div>
                    <div class="tcp-property-field">
                        <label>Y</label>
                        <input type="number" data-prop="y" value="${element.y}">
                    </div>
                </div>
                <div class="tcp-property-row tcp-property-row-2">
                    <div class="tcp-property-field">
                        <label>Breite</label>
                        <input type="number" data-prop="width" value="${element.width || ''}">
                    </div>
                    <div class="tcp-property-field">
                        <label>Höhe</label>
                        <input type="number" data-prop="height" value="${element.height || ''}">
                    </div>
                </div>
            </div>
        `;

        // Type specific properties
        if (element.type === 'text') {
            html += this.getTextProperties(element);
        } else if (element.type === 'image') {
            html += this.getImageProperties(element);
        } else if (element.type === 'shape') {
            html += this.getShapeProperties(element);
        } else if (element.type === 'signature') {
            html += this.getSignatureProperties(element);
        }

        // Common actions
        html += `
            <div class="tcp-property-group">
                <h4>Aktionen</h4>
                <div class="tcp-property-actions">
                    <button type="button" class="button" data-action="duplicate">
                        <span class="dashicons dashicons-admin-page"></span> Duplizieren
                    </button>
                    <button type="button" class="button" data-action="delete">
                        <span class="dashicons dashicons-trash"></span> Löschen
                    </button>
                </div>
                <div class="tcp-property-row">
                    <label>
                        <input type="checkbox" data-prop="locked" ${element.locked ? 'checked' : ''}>
                        Element sperren
                    </label>
                </div>
            </div>
        `;

        panel.html(html);
        panel.closest('.tcp-properties-panel').addClass('active');

        // Bind actions
        panel.find('[data-action="duplicate"]').on('click', () => this.duplicateElement());
        panel.find('[data-action="delete"]').on('click', () => this.deleteElement(element.id));
    };

    /**
     * Get Text Properties HTML
     */
    Editor.getTextProperties = function(element) {
        const fonts = ['Inter', 'Georgia', 'Arial', 'Times New Roman', 'Courier New', 'Verdana', 'Helvetica'];
        const fontOptions = fonts.map(f => `<option value="${f}" ${element.fontFamily === f ? 'selected' : ''}>${f}</option>`).join('');

        return `
            <div class="tcp-property-group">
                <h4>Text</h4>
                <div class="tcp-property-field">
                    <label>Inhalt</label>
                    <textarea data-prop="content" rows="3">${element.content}</textarea>
                    <button type="button" class="button button-small tcp-insert-placeholder-btn">
                        <span class="dashicons dashicons-plus-alt"></span> Platzhalter
                    </button>
                </div>
            </div>
            <div class="tcp-property-group">
                <h4>Schrift</h4>
                <div class="tcp-property-field">
                    <label>Schriftart</label>
                    <select data-prop="fontFamily">${fontOptions}</select>
                </div>
                <div class="tcp-property-row tcp-property-row-2">
                    <div class="tcp-property-field">
                        <label>Größe</label>
                        <input type="number" data-prop="fontSize" value="${element.fontSize}" min="8" max="120">
                    </div>
                    <div class="tcp-property-field">
                        <label>Farbe</label>
                        <input type="color" data-prop="color" value="${element.color}" class="tcp-color-picker">
                    </div>
                </div>
                <div class="tcp-property-row tcp-property-row-3">
                    <button type="button" class="tcp-style-btn ${element.fontWeight === 'bold' ? 'active' : ''}" data-prop="fontWeight" data-value="bold" title="Fett">
                        <strong>B</strong>
                    </button>
                    <button type="button" class="tcp-style-btn ${element.fontStyle === 'italic' ? 'active' : ''}" data-prop="fontStyle" data-value="italic" title="Kursiv">
                        <em>I</em>
                    </button>
                    <button type="button" class="tcp-style-btn ${element.textDecoration === 'underline' ? 'active' : ''}" data-prop="textDecoration" data-value="underline" title="Unterstrichen">
                        <u>U</u>
                    </button>
                </div>
                <div class="tcp-property-field">
                    <label>Ausrichtung</label>
                    <div class="tcp-align-buttons">
                        <button type="button" class="tcp-align-btn ${element.align === 'left' ? 'active' : ''}" data-prop="align" data-value="left" title="Links">
                            <span class="dashicons dashicons-editor-alignleft"></span>
                        </button>
                        <button type="button" class="tcp-align-btn ${element.align === 'center' ? 'active' : ''}" data-prop="align" data-value="center" title="Mitte">
                            <span class="dashicons dashicons-editor-aligncenter"></span>
                        </button>
                        <button type="button" class="tcp-align-btn ${element.align === 'right' ? 'active' : ''}" data-prop="align" data-value="right" title="Rechts">
                            <span class="dashicons dashicons-editor-alignright"></span>
                        </button>
                    </div>
                </div>
            </div>
        `;
    };

    /**
     * Get Image Properties HTML
     */
    Editor.getImageProperties = function(element) {
        return `
            <div class="tcp-property-group">
                <h4>Bild</h4>
                <div class="tcp-property-field">
                    <label>Bildquelle</label>
                    <div class="tcp-image-source">
                        <input type="text" data-prop="src" value="${element.src || ''}" placeholder="URL oder Platzhalter">
                        <button type="button" class="button tcp-select-image-btn">
                            <span class="dashicons dashicons-upload"></span>
                        </button>
                    </div>
                </div>
                <div class="tcp-property-field">
                    <label>Anpassung</label>
                    <select data-prop="fit">
                        <option value="contain" ${element.fit === 'contain' ? 'selected' : ''}>Einpassen</option>
                        <option value="cover" ${element.fit === 'cover' ? 'selected' : ''}>Füllen</option>
                        <option value="fill" ${element.fit === 'fill' ? 'selected' : ''}>Strecken</option>
                    </select>
                </div>
            </div>
        `;
    };

    /**
     * Get Shape Properties HTML
     */
    Editor.getShapeProperties = function(element) {
        return `
            <div class="tcp-property-group">
                <h4>Form</h4>
                <div class="tcp-property-row tcp-property-row-2">
                    <div class="tcp-property-field">
                        <label>Füllfarbe</label>
                        <input type="color" data-prop="fill" value="${element.fill}" class="tcp-color-picker">
                    </div>
                    <div class="tcp-property-field">
                        <label>Randfarbe</label>
                        <input type="color" data-prop="stroke" value="${element.stroke || '#000000'}" class="tcp-color-picker">
                    </div>
                </div>
                <div class="tcp-property-row tcp-property-row-2">
                    <div class="tcp-property-field">
                        <label>Randstärke</label>
                        <input type="number" data-prop="strokeWidth" value="${element.strokeWidth || 0}" min="0" max="20">
                    </div>
                    <div class="tcp-property-field">
                        <label>Rundung</label>
                        <input type="number" data-prop="borderRadius" value="${element.borderRadius || 0}" min="0">
                    </div>
                </div>
            </div>
        `;
    };

    /**
     * Get Signature Properties HTML
     */
    Editor.getSignatureProperties = function(element) {
        return `
            <div class="tcp-property-group">
                <h4>Unterschrift</h4>
                <div class="tcp-property-field">
                    <label>Beschriftung</label>
                    <input type="text" data-prop="label" value="${element.label || ''}">
                </div>
                <div class="tcp-property-field">
                    <label>Linienfarbe</label>
                    <input type="color" data-prop="lineColor" value="${element.lineColor || '#9ca3af'}" class="tcp-color-picker">
                </div>
            </div>
        `;
    };

    /**
     * Hide Properties Panel
     */
    Editor.hideProperties = function() {
        const panel = $('.tcp-properties-content');
        panel.html(`
            <div class="tcp-no-selection">
                <span class="dashicons dashicons-arrow-left-alt"></span>
                <p>Wähle ein Element aus, um seine Eigenschaften zu bearbeiten.</p>
            </div>
        `);
    };

    /**
     * Update Element Property
     */
    Editor.updateElementProperty = function($input) {
        if (!this.selectedElement) return;

        const prop = $input.data('prop');
        let value = $input.val();

        // Handle checkboxes
        if ($input.attr('type') === 'checkbox') {
            value = $input.is(':checked');
        }

        // Handle number inputs
        if ($input.attr('type') === 'number') {
            value = parseFloat(value) || 0;
        }

        // Handle toggle buttons
        if ($input.data('value')) {
            const currentValue = this.getElement(this.selectedElement)[prop];
            value = currentValue === $input.data('value') ? 'normal' : $input.data('value');
            $input.toggleClass('active', value !== 'normal');
        }

        this.updateElement(this.selectedElement, { [prop]: value });
    };

    /**
     * Get Element by ID
     */
    Editor.getElement = function(id) {
        return this.elements.find(el => el.id === id);
    };

    /**
     * Update Element
     */
    Editor.updateElement = function(id, updates) {
        const index = this.elements.findIndex(el => el.id === id);
        if (index === -1) return;

        Object.assign(this.elements[index], updates);
        
        // Update DOM
        if ('content' in updates) {
            const $el = this.canvas.find('[data-id="' + id + '"]');
            $el.find('.tcp-element-content').html(this.formatText(updates.content));
        }

        this.positionElement(this.elements[index]);
        this.updateLayersPanel();
        this.saveHistory();
    };

    /**
     * Delete Element
     */
    Editor.deleteElement = function(id) {
        const index = this.elements.findIndex(el => el.id === id);
        if (index === -1) return;

        this.elements.splice(index, 1);
        this.canvas.find('[data-id="' + id + '"]').remove();
        
        if (this.selectedElement === id) {
            this.deselectAll();
        }

        this.updateLayersPanel();
        this.saveHistory();
    };

    /**
     * Duplicate Element
     */
    Editor.duplicateElement = function() {
        if (!this.selectedElement) return;

        const element = this.getElement(this.selectedElement);
        if (!element) return;

        const newElement = {
            ...JSON.parse(JSON.stringify(element)),
            id: 'el-' + Date.now() + '-' + Math.random().toString(36).substr(2, 5),
            x: element.x + 20,
            y: element.y + 20
        };

        this.elements.push(newElement);
        this.renderElement(newElement);
        this.selectElement(newElement.id);
        this.updateLayersPanel();
        this.saveHistory();
    };

    /**
     * Copy Element
     */
    Editor.copyElement = function() {
        if (!this.selectedElement) return;
        this.clipboard = JSON.parse(JSON.stringify(this.getElement(this.selectedElement)));
    };

    /**
     * Paste Element
     */
    Editor.pasteElement = function() {
        if (!this.clipboard) return;

        const newElement = {
            ...this.clipboard,
            id: 'el-' + Date.now() + '-' + Math.random().toString(36).substr(2, 5),
            x: this.clipboard.x + 30,
            y: this.clipboard.y + 30
        };

        this.elements.push(newElement);
        this.renderElement(newElement);
        this.selectElement(newElement.id);
        this.updateLayersPanel();
        this.saveHistory();
    };

    /**
     * Load Preset Template
     */
    Editor.loadPreset = function(presetKey) {
        if (!tcpCertEditor.presets || !tcpCertEditor.presets[presetKey]) {
            console.warn('Preset not found:', presetKey);
            return;
        }

        const preset = tcpCertEditor.presets[presetKey];
        
        // Confirm if elements exist
        if (this.elements.length > 0) {
            if (!confirm('Aktuelle Elemente werden ersetzt. Fortfahren?')) {
                return;
            }
        }

        // Clear current elements
        this.elements = [];
        this.canvas.find('.tcp-canvas-element').remove();

        // Apply preset settings
        this.template.background_color = preset.background_color || '#ffffff';
        this.updateCanvasBackground();
        $('#tcp-bg-color').val(this.template.background_color);

        // Add preset elements with proper defaults
        if (preset.elements && Array.isArray(preset.elements)) {
            preset.elements.forEach(elData => {
                // Generate unique ID
                const id = 'el-' + Date.now() + '-' + Math.random().toString(36).substr(2, 5);
                
                // Apply defaults for text elements without width
                const element = {
                    id: id,
                    width: elData.type === 'text' ? (elData.width || 600) : elData.width,
                    visible: true,
                    locked: false,
                    ...elData
                };
                
                // For centered text, calculate x position from center
                if (element.type === 'text' && element.align === 'center' && element.x > 400) {
                    element.x = (842 - element.width) / 2;
                }
                
                this.elements.push(element);
                this.renderElement(element);
            });
        }

        this.updateLayersPanel();
        this.saveHistory();
    };

    /**
     * Show Placeholder Modal
     */
    Editor.showPlaceholderModal = function() {
        const self = this;
        const template = $('#tmpl-tcp-placeholder-modal').html();
        const $modal = $(template);
        
        $('body').append($modal);

        // Handle placeholder selection
        $modal.find('.tcp-placeholder-select-btn').on('click', function() {
            const placeholder = $(this).data('placeholder');
            self.insertPlaceholder(placeholder);
            $modal.remove();
        });

        // Close modal
        $modal.find('.tcp-modal-close, .tcp-modal-overlay').on('click', function() {
            $modal.remove();
        });
    };

    /**
     * Insert Placeholder into current text element
     */
    Editor.insertPlaceholder = function(placeholder) {
        if (!this.selectedElement) return;
        
        const element = this.getElement(this.selectedElement);
        if (!element || element.type !== 'text') return;

        const $textarea = $('[data-prop="content"]');
        const cursorPos = $textarea[0].selectionStart || element.content.length;
        
        const newContent = element.content.slice(0, cursorPos) + placeholder + element.content.slice(cursorPos);
        
        this.updateElement(this.selectedElement, { content: newContent });
        $textarea.val(newContent);
    };

    // Initialize on document ready
    $(document).ready(function() {
        if ($('#tcp-certificate-editor').length) {
            Editor.init();
        }
    });

})(jQuery);
