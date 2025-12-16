/**
 * TCP Certificate Editor - Part 2
 * 
 * Drag/Resize, Zoom, History, Save/Load Funktionen
 * 
 * @package ThemeCoursePro
 * @since 1.1.0
 */

(function($) {
    'use strict';

    const Editor = window.TCPCertEditor;
    if (!Editor) return;

    /**
     * Start Dragging Element
     */
    Editor.startDrag = function(e, $el) {
        const element = this.getElement($el.data('id'));
        if (!element || element.locked) return;

        this.isDragging = true;
        this.selectElement($el.data('id'));

        const rect = $el[0].getBoundingClientRect();
        this.dragOffset = {
            x: e.clientX - rect.left,
            y: e.clientY - rect.top
        };

        $el.addClass('tcp-dragging');
        $('body').addClass('tcp-editor-dragging');
    };

    /**
     * Start Resizing Element
     */
    Editor.startResize = function(e, $handle) {
        const $el = $handle.closest('.tcp-canvas-element');
        const element = this.getElement($el.data('id'));
        if (!element || element.locked) return;

        this.isResizing = true;
        this.resizePosition = $handle.data('position');
        this.selectElement($el.data('id'));

        this.resizeStart = {
            x: e.clientX,
            y: e.clientY,
            width: element.width || $el.width(),
            height: element.height || $el.height(),
            left: element.x,
            top: element.y
        };

        $el.addClass('tcp-resizing');
        $('body').addClass('tcp-editor-resizing');
    };

    /**
     * Handle Mouse Move
     */
    Editor.handleMouseMove = function(e) {
        if (this.isDragging) {
            this.handleDrag(e);
        } else if (this.isResizing) {
            this.handleResize(e);
        }
    };

    /**
     * Handle Drag
     */
    Editor.handleDrag = function(e) {
        if (!this.selectedElement) return;

        const canvasRect = this.canvas[0].getBoundingClientRect();
        let x = (e.clientX - canvasRect.left - this.dragOffset.x) / this.zoom;
        let y = (e.clientY - canvasRect.top - this.dragOffset.y) / this.zoom;

        // Snap to grid
        if (this.snapToGrid) {
            x = Math.round(x / this.gridSize) * this.gridSize;
            y = Math.round(y / this.gridSize) * this.gridSize;
        }

        // Constrain to canvas
        const element = this.getElement(this.selectedElement);
        const maxX = this.template.width - (element.width || 100);
        const maxY = this.template.height - (element.height || 50);

        x = Math.max(0, Math.min(x, maxX));
        y = Math.max(0, Math.min(y, maxY));

        this.updateElement(this.selectedElement, { x: Math.round(x), y: Math.round(y) });

        // Update properties panel
        $('[data-prop="x"]').val(Math.round(x));
        $('[data-prop="y"]').val(Math.round(y));
    };

    /**
     * Handle Resize
     */
    Editor.handleResize = function(e) {
        if (!this.selectedElement) return;

        const dx = (e.clientX - this.resizeStart.x) / this.zoom;
        const dy = (e.clientY - this.resizeStart.y) / this.zoom;
        const pos = this.resizePosition;

        let newWidth = this.resizeStart.width;
        let newHeight = this.resizeStart.height;
        let newX = this.resizeStart.left;
        let newY = this.resizeStart.top;

        // Calculate based on handle position
        if (pos.includes('e')) newWidth = this.resizeStart.width + dx;
        if (pos.includes('w')) {
            newWidth = this.resizeStart.width - dx;
            newX = this.resizeStart.left + dx;
        }
        if (pos.includes('s')) newHeight = this.resizeStart.height + dy;
        if (pos.includes('n')) {
            newHeight = this.resizeStart.height - dy;
            newY = this.resizeStart.top + dy;
        }

        // Minimum size
        newWidth = Math.max(20, newWidth);
        newHeight = Math.max(20, newHeight);

        // Snap to grid
        if (this.snapToGrid) {
            newWidth = Math.round(newWidth / this.gridSize) * this.gridSize;
            newHeight = Math.round(newHeight / this.gridSize) * this.gridSize;
            newX = Math.round(newX / this.gridSize) * this.gridSize;
            newY = Math.round(newY / this.gridSize) * this.gridSize;
        }

        this.updateElement(this.selectedElement, {
            width: Math.round(newWidth),
            height: Math.round(newHeight),
            x: Math.round(newX),
            y: Math.round(newY)
        });

        // Update properties panel
        $('[data-prop="width"]').val(Math.round(newWidth));
        $('[data-prop="height"]').val(Math.round(newHeight));
        $('[data-prop="x"]').val(Math.round(newX));
        $('[data-prop="y"]').val(Math.round(newY));
    };

    /**
     * Handle Mouse Up
     */
    Editor.handleMouseUp = function(e) {
        if (this.isDragging || this.isResizing) {
            this.saveHistory();
        }

        this.isDragging = false;
        this.isResizing = false;
        this.canvas.find('.tcp-canvas-element').removeClass('tcp-dragging tcp-resizing');
        $('body').removeClass('tcp-editor-dragging tcp-editor-resizing');
    };

    /**
     * Nudge Element with Arrow Keys
     */
    Editor.nudgeElement = function(direction, step) {
        if (!this.selectedElement) return;

        const element = this.getElement(this.selectedElement);
        const updates = {};

        switch (direction) {
            case 'arrowup':
                updates.y = Math.max(0, element.y - step);
                break;
            case 'arrowdown':
                updates.y = Math.min(this.template.height - (element.height || 50), element.y + step);
                break;
            case 'arrowleft':
                updates.x = Math.max(0, element.x - step);
                break;
            case 'arrowright':
                updates.x = Math.min(this.template.width - (element.width || 100), element.x + step);
                break;
        }

        this.updateElement(this.selectedElement, updates);
    };

    /**
     * Set Zoom Level
     */
    Editor.setZoom = function(level) {
        this.zoom = Math.max(0.25, Math.min(2, level));
        this.updateCanvasSize();
        
        // Update zoom display
        const percent = Math.round(this.zoom * 100);
        $('#tcp-zoom-level').text(percent + '%');
    };

    /**
     * Zoom to Fit
     */
    Editor.zoomToFit = function() {
        const container = this.canvas.parent();
        const containerWidth = container.width() - 40;
        const containerHeight = container.height() - 40;

        const scaleX = containerWidth / this.template.width;
        const scaleY = containerHeight / this.template.height;

        this.setZoom(Math.min(scaleX, scaleY, 1));
    };

    /**
     * Set Orientation
     */
    Editor.setOrientation = function(orientation) {
        this.template.orientation = orientation;
        this.updateCanvasSize();

        // Notify user if elements are outside canvas
        let outsideElements = 0;
        this.elements.forEach(el => {
            if (el.x + (el.width || 0) > this.template.width || el.y + (el.height || 0) > this.template.height) {
                outsideElements++;
            }
        });

        if (outsideElements > 0) {
            this.showNotice('warning', `${outsideElements} Element(e) befinden sich außerhalb des Bereichs.`);
        }

        this.saveHistory();
    };

    /**
     * Select Background Image
     */
    Editor.selectBackgroundImage = function() {
        const self = this;

        if (!wp.media) {
            alert('WordPress Media Library nicht verfügbar.');
            return;
        }

        const frame = wp.media({
            title: 'Hintergrundbild auswählen',
            button: { text: 'Auswählen' },
            multiple: false,
            library: { type: 'image' }
        });

        frame.on('select', function() {
            const attachment = frame.state().get('selection').first().toJSON();
            self.template.background_image = attachment.url;
            self.updateCanvasBackground();
            $('#tcp-bg-image-preview').attr('src', attachment.url).show();
            $('#tcp-bg-image-remove').show();
            self.saveHistory();
        });

        frame.open();
    };

    /**
     * Remove Background Image
     */
    Editor.removeBackgroundImage = function() {
        this.template.background_image = '';
        this.updateCanvasBackground();
        $('#tcp-bg-image-preview').hide();
        $('#tcp-bg-image-remove').hide();
        this.saveHistory();
    };

    /**
     * Update Layers Panel
     */
    Editor.updateLayersPanel = function() {
        const panel = $('.tcp-layers-list');
        panel.empty();

        // Reverse order (top element = last in array)
        const reversed = [...this.elements].reverse();

        reversed.forEach((element, index) => {
            const icon = this.getElementIcon(element.type);
            const name = this.getElementName(element);
            const isSelected = element.id === this.selectedElement;

            const html = `
                <div class="tcp-layer-item ${isSelected ? 'active' : ''} ${element.locked ? 'locked' : ''} ${!element.visible ? 'hidden' : ''}" 
                     data-id="${element.id}">
                    <span class="tcp-layer-icon">${icon}</span>
                    <span class="tcp-layer-name">${name}</span>
                    <div class="tcp-layer-actions">
                        <button type="button" class="tcp-layer-btn tcp-layer-visibility" 
                                data-action="toggle-visibility" title="${element.visible ? 'Ausblenden' : 'Einblenden'}">
                            <span class="dashicons dashicons-${element.visible ? 'visibility' : 'hidden'}"></span>
                        </button>
                        <button type="button" class="tcp-layer-btn tcp-layer-lock" 
                                data-action="toggle-lock" title="${element.locked ? 'Entsperren' : 'Sperren'}">
                            <span class="dashicons dashicons-${element.locked ? 'lock' : 'unlock'}"></span>
                        </button>
                    </div>
                </div>
            `;
            panel.append(html);
        });

        // Bind layer clicks
        panel.find('.tcp-layer-item').on('click', (e) => {
            if (!$(e.target).closest('.tcp-layer-btn').length) {
                this.selectElement($(e.currentTarget).data('id'));
            }
        });

        // Bind layer actions
        panel.find('.tcp-layer-btn').on('click', (e) => {
            e.stopPropagation();
            const $btn = $(e.currentTarget);
            const id = $btn.closest('.tcp-layer-item').data('id');
            const action = $btn.data('action');

            if (action === 'toggle-visibility') {
                this.toggleElementVisibility(id);
            } else if (action === 'toggle-lock') {
                this.toggleElementLock(id);
            }
        });

        // Make layers sortable
        if ($.fn.sortable) {
            panel.sortable({
                axis: 'y',
                handle: '.tcp-layer-icon',
                update: (e, ui) => {
                    this.reorderElements(panel.sortable('toArray', { attribute: 'data-id' }));
                }
            });
        }
    };

    /**
     * Get Element Icon
     */
    Editor.getElementIcon = function(type) {
        const icons = {
            text: '<span class="dashicons dashicons-editor-textcolor"></span>',
            image: '<span class="dashicons dashicons-format-image"></span>',
            shape: '<span class="dashicons dashicons-admin-customizer"></span>',
            signature: '<span class="dashicons dashicons-edit"></span>',
            qrcode: '<span class="dashicons dashicons-screenoptions"></span>'
        };
        return icons[type] || icons.text;
    };

    /**
     * Get Element Name for Layers Panel
     */
    Editor.getElementName = function(element) {
        if (element.type === 'text') {
            let content = element.content.replace(/\{[^}]+\}/g, '').trim();
            return content.substring(0, 20) || 'Text';
        }
        const names = {
            image: 'Bild',
            shape: element.shape === 'circle' ? 'Kreis' : 'Rechteck',
            signature: 'Unterschrift',
            qrcode: 'QR-Code'
        };
        return names[element.type] || 'Element';
    };

    /**
     * Toggle Element Visibility
     */
    Editor.toggleElementVisibility = function(id) {
        const element = this.getElement(id);
        if (!element) return;

        this.updateElement(id, { visible: !element.visible });
    };

    /**
     * Toggle Element Lock
     */
    Editor.toggleElementLock = function(id) {
        const element = this.getElement(id);
        if (!element) return;

        this.updateElement(id, { locked: !element.locked });

        if (element.locked && this.selectedElement === id) {
            this.deselectAll();
        }
    };

    /**
     * Reorder Elements (from layers panel drag)
     */
    Editor.reorderElements = function(newOrder) {
        // newOrder is reversed (first = top = last in array)
        const reordered = newOrder.reverse().map(id => this.getElement(id)).filter(Boolean);
        this.elements = reordered;

        // Re-render elements in correct order
        this.canvas.find('.tcp-canvas-element').remove();
        this.elements.forEach(el => this.renderElement(el));

        if (this.selectedElement) {
            this.canvas.find('[data-id="' + this.selectedElement + '"]').addClass('tcp-element-selected');
        }

        this.saveHistory();
    };

    /**
     * Highlight Layer in Panel
     */
    Editor.highlightLayer = function(id) {
        $('.tcp-layer-item').removeClass('active');
        $(`.tcp-layer-item[data-id="${id}"]`).addClass('active');
    };

    /**
     * Handle Layer Actions
     */
    Editor.handleLayerAction = function(action) {
        if (!this.selectedElement) return;

        const index = this.elements.findIndex(el => el.id === this.selectedElement);
        if (index === -1) return;

        switch (action) {
            case 'bring-front':
                if (index < this.elements.length - 1) {
                    const el = this.elements.splice(index, 1)[0];
                    this.elements.push(el);
                    this.reorderElements(this.elements.map(e => e.id).reverse());
                }
                break;
            case 'send-back':
                if (index > 0) {
                    const el = this.elements.splice(index, 1)[0];
                    this.elements.unshift(el);
                    this.reorderElements(this.elements.map(e => e.id).reverse());
                }
                break;
            case 'move-up':
                if (index < this.elements.length - 1) {
                    [this.elements[index], this.elements[index + 1]] = [this.elements[index + 1], this.elements[index]];
                    this.reorderElements(this.elements.map(e => e.id).reverse());
                }
                break;
            case 'move-down':
                if (index > 0) {
                    [this.elements[index], this.elements[index - 1]] = [this.elements[index - 1], this.elements[index]];
                    this.reorderElements(this.elements.map(e => e.id).reverse());
                }
                break;
        }
    };

    /**
     * Save History (Undo/Redo)
     */
    Editor.saveHistory = function() {
        // Remove future states if we're not at the end
        if (this.historyIndex < this.history.length - 1) {
            this.history = this.history.slice(0, this.historyIndex + 1);
        }

        // Save current state
        const state = {
            template: JSON.parse(JSON.stringify(this.template)),
            elements: JSON.parse(JSON.stringify(this.elements))
        };

        this.history.push(state);
        this.historyIndex = this.history.length - 1;

        // Limit history
        if (this.history.length > 50) {
            this.history.shift();
            this.historyIndex--;
        }

        this.updateUndoRedoButtons();
    };

    /**
     * Undo
     */
    Editor.undo = function() {
        if (this.historyIndex <= 0) return;

        this.historyIndex--;
        this.restoreState(this.history[this.historyIndex]);
        this.updateUndoRedoButtons();
    };

    /**
     * Redo
     */
    Editor.redo = function() {
        if (this.historyIndex >= this.history.length - 1) return;

        this.historyIndex++;
        this.restoreState(this.history[this.historyIndex]);
        this.updateUndoRedoButtons();
    };

    /**
     * Restore State
     */
    Editor.restoreState = function(state) {
        this.template = JSON.parse(JSON.stringify(state.template));
        this.elements = JSON.parse(JSON.stringify(state.elements));
        this.renderTemplate();
    };

    /**
     * Update Undo/Redo Buttons
     */
    Editor.updateUndoRedoButtons = function() {
        $('#tcp-undo').prop('disabled', this.historyIndex <= 0);
        $('#tcp-redo').prop('disabled', this.historyIndex >= this.history.length - 1);
    };

    /**
     * Save Template
     */
    Editor.saveTemplate = function() {
        const self = this;

        // Prepare data
        this.template.elements = this.elements;

        $.ajax({
            url: tcpCertEditor.ajaxUrl,
            type: 'POST',
            data: {
                action: 'tcp_save_template',
                nonce: tcpCertEditor.nonce,
                template: JSON.stringify(this.template)
            },
            beforeSend: function() {
                $('#tcp-save-template').prop('disabled', true).text('Speichern...');
            },
            success: function(response) {
                if (response.success) {
                    self.template.id = response.data.id;
                    self.showNotice('success', response.data.message);
                    
                    // Update URL without reload
                    const url = new URL(window.location.href);
                    url.searchParams.set('template_id', response.data.id);
                    window.history.replaceState({}, '', url);
                } else {
                    self.showNotice('error', response.data.message);
                }
            },
            error: function() {
                self.showNotice('error', 'Netzwerkfehler beim Speichern.');
            },
            complete: function() {
                $('#tcp-save-template').prop('disabled', false).html('<span class="dashicons dashicons-saved"></span> Speichern');
            }
        });
    };

    /**
     * Preview Template
     */
    Editor.previewTemplate = function() {
        const self = this;
        this.template.elements = this.elements;

        $.ajax({
            url: tcpCertEditor.ajaxUrl,
            type: 'POST',
            data: {
                action: 'tcp_preview_template',
                nonce: tcpCertEditor.nonce,
                template: JSON.stringify(this.template)
            },
            success: function(response) {
                if (response.success) {
                    self.showPreviewModal(response.data.html);
                }
            }
        });
    };

    /**
     * Show Preview Modal
     */
    Editor.showPreviewModal = function(html) {
        const modal = $(`
            <div class="tcp-modal tcp-preview-modal">
                <div class="tcp-modal-overlay"></div>
                <div class="tcp-modal-content">
                    <div class="tcp-modal-header">
                        <h3>Vorschau</h3>
                        <button type="button" class="tcp-modal-close">&times;</button>
                    </div>
                    <div class="tcp-modal-body">
                        <div class="tcp-preview-container">${html}</div>
                    </div>
                    <div class="tcp-modal-footer">
                        <button type="button" class="button tcp-modal-close">Schließen</button>
                        <button type="button" class="button button-primary" id="tcp-download-pdf">
                            <span class="dashicons dashicons-pdf"></span> Als PDF
                        </button>
                    </div>
                </div>
            </div>
        `);

        $('body').append(modal);

        modal.find('.tcp-modal-close, .tcp-modal-overlay').on('click', () => modal.remove());
        modal.find('#tcp-download-pdf').on('click', () => this.exportPDF());
    };

    /**
     * Export Template
     */
    Editor.exportTemplate = function() {
        this.template.elements = this.elements;
        
        const dataStr = JSON.stringify(this.template, null, 2);
        const dataUri = 'data:application/json;charset=utf-8,' + encodeURIComponent(dataStr);
        
        const filename = (this.template.name || 'template').replace(/[^a-z0-9]/gi, '_') + '.json';
        
        const link = document.createElement('a');
        link.setAttribute('href', dataUri);
        link.setAttribute('download', filename);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    };

    /**
     * Export as PDF (placeholder - requires server-side generation)
     */
    Editor.exportPDF = function() {
        this.showNotice('info', 'PDF-Export wird vorbereitet...');
        
        // This would need to call server-side PDF generation
        // For now, redirect to certificate download with template
        const url = tcpCertEditor.ajaxUrl + '?action=tcp_export_template_pdf&template_id=' + this.template.id + '&nonce=' + tcpCertEditor.nonce;
        window.open(url, '_blank');
    };

    /**
     * Handle Toolbar Actions
     */
    Editor.handleToolbarAction = function(action, $btn) {
        switch (action) {
            case 'undo':
                this.undo();
                break;
            case 'redo':
                this.redo();
                break;
            case 'delete':
                if (this.selectedElement) {
                    this.deleteElement(this.selectedElement);
                }
                break;
            case 'duplicate':
                this.duplicateElement();
                break;
            case 'bring-front':
            case 'send-back':
            case 'move-up':
            case 'move-down':
                this.handleLayerAction(action);
                break;
        }
    };

    /**
     * Show Notice
     */
    Editor.showNotice = function(type, message) {
        const notice = $(`
            <div class="tcp-notice tcp-notice-${type}">
                <span class="dashicons dashicons-${type === 'success' ? 'yes-alt' : type === 'error' ? 'dismiss' : 'info'}"></span>
                ${message}
            </div>
        `);

        $('.tcp-editor-notices').append(notice);

        setTimeout(() => {
            notice.fadeOut(300, () => notice.remove());
        }, 3000);
    };

    /**
     * Get URL Parameter
     */
    Editor.getUrlParam = function(name) {
        const urlParams = new URLSearchParams(window.location.search);
        return urlParams.get(name);
    };

})(jQuery);
