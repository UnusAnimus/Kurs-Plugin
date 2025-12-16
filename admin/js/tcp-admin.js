/**
 * Theme Course Pro - Admin JavaScript
 *
 * @package ThemeCoursePro
 */

(function($) {
    'use strict';

    /**
     * Initialize admin functionality
     */
    var TCPAdmin = {
        
        /**
         * Initialize
         */
        init: function() {
            this.initCurriculumBuilder();
            this.initQuestionBuilder();
            this.initMediaUploader();
            this.initSortables();
            this.initToggleFields();
            this.initCertificateActions();
        },

        /**
         * Initialize Curriculum Builder
         */
        initCurriculumBuilder: function() {
            var moduleIndex = $('.tcp-module').length;
            
            // Add Module
            $(document).on('click', '.tcp-add-module', function(e) {
                e.preventDefault();
                
                var moduleHtml = '<div class="tcp-module" data-index="' + moduleIndex + '">' +
                    '<div class="tcp-module-header">' +
                        '<span class="dashicons dashicons-menu tcp-module-handle"></span>' +
                        '<input type="text" name="tcp_curriculum[' + moduleIndex + '][title]" placeholder="' + tcpAdmin.strings.moduleTitle + '">' +
                        '<button type="button" class="button tcp-remove-module">' + tcpAdmin.strings.remove + '</button>' +
                    '</div>' +
                    '<div class="tcp-module-lessons"></div>' +
                    '<button type="button" class="button tcp-add-lesson">' + tcpAdmin.strings.addLesson + '</button>' +
                '</div>';
                
                $('.tcp-curriculum-modules').append(moduleHtml);
                moduleIndex++;
            });
            
            // Remove Module
            $(document).on('click', '.tcp-remove-module', function(e) {
                e.preventDefault();
                if (confirm(tcpAdmin.strings.confirmDelete)) {
                    $(this).closest('.tcp-module').remove();
                }
            });
            
            // Add Lesson to Module
            $(document).on('click', '.tcp-add-lesson', function(e) {
                e.preventDefault();
                var $module = $(this).closest('.tcp-module');
                var moduleIndex = $module.data('index');
                var lessonIndex = $module.find('.tcp-lesson-item').length;
                
                // Get course ID from URL or data attribute
                var courseId = new URLSearchParams(window.location.search).get('post') || $('[name="post_ID"]').val() || 0;
                
                // Add lesson item to the module
                var lessonHtml = '<div class="tcp-lesson-item" data-index="' + lessonIndex + '">' +
                    '<span class="dashicons dashicons-menu tcp-lesson-handle"></span>' +
                    '<input type="text" name="tcp_curriculum[' + moduleIndex + '][lessons][' + lessonIndex + '][title]" placeholder="' + (tcpAdmin.strings.lessonTitle || 'Lektionstitel') + '">' +
                    '<select name="tcp_curriculum[' + moduleIndex + '][lessons][' + lessonIndex + '][type]">' +
                        '<option value="video">Video</option>' +
                        '<option value="text">Text</option>' +
                        '<option value="quiz">Quiz</option>' +
                    '</select>' +
                    '<button type="button" class="button tcp-remove-lesson">&times;</button>' +
                '</div>';
                
                $module.find('.tcp-module-lessons').append(lessonHtml);
            });
            
            // Remove Lesson
            $(document).on('click', '.tcp-remove-lesson', function(e) {
                e.preventDefault();
                if (confirm(tcpAdmin.strings.confirmDelete || 'Wirklich löschen?')) {
                    $(this).closest('.tcp-lesson-item').remove();
                }
            });
        },

        /**
         * Initialize Certificate Actions (Verify, Delete, etc.)
         */
        initCertificateActions: function() {
            var self = this;
            
            // Verify Certificate Button
            $(document).on('click', '.tcp-verify-cert', function(e) {
                e.preventDefault();
                
                var certNumber = $(this).data('cert');
                var $button = $(this);
                
                $button.prop('disabled', true).text(tcpAdmin.strings.verifying || 'Verifiziere...');
                
                $.ajax({
                    url: tcpAdmin.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'tcp_verify_certificate',
                        certificate_number: certNumber,
                        nonce: tcpAdmin.nonce
                    },
                    success: function(response) {
                        if (response.success) {
                            self.showVerifyModal(response.data);
                        } else {
                            self.showNotice('error', response.data.message || 'Verifizierung fehlgeschlagen.');
                        }
                    },
                    error: function() {
                        self.showNotice('error', 'Netzwerkfehler bei der Verifizierung.');
                    },
                    complete: function() {
                        $button.prop('disabled', false).text('Verifizieren');
                    }
                });
            });
        },

        /**
         * Show Verify Modal
         */
        showVerifyModal: function(data) {
            var modalHtml = '<div class="tcp-modal-overlay">' +
                '<div class="tcp-modal tcp-verify-modal">' +
                    '<div class="tcp-modal-header">' +
                        '<h3><span class="dashicons dashicons-yes-alt" style="color: #22c55e;"></span> Zertifikat verifiziert</h3>' +
                        '<button type="button" class="tcp-modal-close">&times;</button>' +
                    '</div>' +
                    '<div class="tcp-modal-body">' +
                        '<table class="tcp-verify-details">' +
                            '<tr><th>Zertifikatsnummer:</th><td>' + (data.certificate_number || '-') + '</td></tr>' +
                            '<tr><th>Teilnehmer:</th><td>' + (data.user_name || '-') + '</td></tr>' +
                            '<tr><th>Kurs:</th><td>' + (data.course_title || '-') + '</td></tr>' +
                            '<tr><th>Ausgestellt am:</th><td>' + (data.issued_at || '-') + '</td></tr>' +
                            '<tr><th>Status:</th><td><span class="tcp-badge tcp-badge-success">Gültig</span></td></tr>' +
                        '</table>' +
                    '</div>' +
                    '<div class="tcp-modal-footer">' +
                        '<a href="' + (data.verification_url || '#') + '" target="_blank" class="button">Öffentliche Seite öffnen</a>' +
                        '<button type="button" class="button button-primary tcp-modal-close">Schließen</button>' +
                    '</div>' +
                '</div>' +
            '</div>';
            
            $('body').append(modalHtml);
            
            // Close modal events
            $(document).on('click', '.tcp-modal-overlay, .tcp-modal-close', function(e) {
                if (e.target === this || $(this).hasClass('tcp-modal-close')) {
                    $('.tcp-modal-overlay').remove();
                }
            });
        },

        /**
         * Show Admin Notice
         */
        showNotice: function(type, message) {
            var noticeClass = type === 'error' ? 'notice-error' : (type === 'success' ? 'notice-success' : 'notice-info');
            var $notice = $('<div class="notice ' + noticeClass + ' is-dismissible"><p>' + message + '</p></div>');
            
            // Insert after h1 or at top of wrap
            var $target = $('.wrap h1').first();
            if ($target.length) {
                $notice.insertAfter($target);
            } else {
                $('.wrap').prepend($notice);
            }
            
            // Auto-dismiss after 5 seconds
            setTimeout(function() {
                $notice.fadeOut(function() {
                    $(this).remove();
                });
            }, 5000);
        },

        /**
         * Initialize Question Builder
         */
        initQuestionBuilder: function() {
            var questionIndex = $('.tcp-question').length;
            
            // Add Question
            $(document).on('click', '.tcp-add-question', function(e) {
                e.preventDefault();
                
                var type = $(this).data('type');
                var template = $('#tcp-question-template').html();
                
                if (template) {
                    template = template.replace(/{{INDEX}}/g, questionIndex);
                    template = template.replace(/{{TYPE}}/g, type);
                    
                    $('.tcp-questions-list').append(template);
                    
                    // Update question numbers
                    TCPAdmin.updateQuestionNumbers();
                    questionIndex++;
                }
            });
            
            // Remove Question
            $(document).on('click', '.tcp-remove-question', function(e) {
                e.preventDefault();
                if (confirm(tcpAdmin.strings.confirmDelete)) {
                    $(this).closest('.tcp-question').remove();
                    TCPAdmin.updateQuestionNumbers();
                }
            });
            
            // Add Answer
            $(document).on('click', '.tcp-add-answer', function(e) {
                e.preventDefault();
                
                var $question = $(this).closest('.tcp-question');
                var qIndex = $question.data('index');
                var aIndex = $question.find('.tcp-answer-item').length;
                var type = $question.find('input[name$="[type]"]').val();
                var inputType = (type === 'multiple_choice') ? 'checkbox' : 'radio';
                var radioName = 'tcp_quiz_questions[' + qIndex + '][answers][' + aIndex + '][correct]';
                
                if (inputType === 'radio') {
                    // For single choice, use same name for all radios
                    radioName = 'tcp_quiz_questions[' + qIndex + '][correct_answer]';
                }
                
                var answerHtml = '<div class="tcp-answer-item">' +
                    '<input type="' + inputType + '" name="' + radioName + '" value="' + aIndex + '">' +
                    '<input type="text" name="tcp_quiz_questions[' + qIndex + '][answers][' + aIndex + '][text]" placeholder="Antwort">' +
                    '<button type="button" class="button tcp-remove-answer">&times;</button>' +
                '</div>';
                
                $question.find('.tcp-answers-list').append(answerHtml);
            });
            
            // Remove Answer
            $(document).on('click', '.tcp-remove-answer', function(e) {
                e.preventDefault();
                $(this).closest('.tcp-answer-item').remove();
            });
        },

        /**
         * Update Question Numbers
         */
        updateQuestionNumbers: function() {
            $('.tcp-question').each(function(index) {
                $(this).find('.tcp-question-number').text(index + 1);
            });
        },

        /**
         * Initialize Media Uploader
         */
        initMediaUploader: function() {
            var mediaUploader;
            
            // Video Upload
            $(document).on('click', '.tcp-upload-video', function(e) {
                e.preventDefault();
                
                var $button = $(this);
                var $input = $button.siblings('input[type="hidden"]');
                var $filename = $button.siblings('.tcp-video-filename');
                
                if (mediaUploader) {
                    mediaUploader.open();
                    return;
                }
                
                mediaUploader = wp.media({
                    title: 'Video auswählen',
                    button: { text: 'Video verwenden' },
                    library: { type: 'video' },
                    multiple: false
                });
                
                mediaUploader.on('select', function() {
                    var attachment = mediaUploader.state().get('selection').first().toJSON();
                    $input.val(attachment.id);
                    $filename.text(attachment.filename);
                });
                
                mediaUploader.open();
            });
            
            // Audio Upload
            $(document).on('click', '.tcp-upload-audio', function(e) {
                e.preventDefault();
                
                var $button = $(this);
                var $input = $button.siblings('input[type="url"]');
                
                if (mediaUploader) {
                    mediaUploader.open();
                    return;
                }
                
                mediaUploader = wp.media({
                    title: 'Audio auswählen',
                    button: { text: 'Audio verwenden' },
                    library: { type: 'audio' },
                    multiple: false
                });
                
                mediaUploader.on('select', function() {
                    var attachment = mediaUploader.state().get('selection').first().toJSON();
                    $input.val(attachment.url);
                });
                
                mediaUploader.open();
            });
            
            // PDF Upload
            $(document).on('click', '.tcp-upload-pdf', function(e) {
                e.preventDefault();
                
                var $button = $(this);
                var $input = $button.siblings('input[type="url"]');
                
                if (mediaUploader) {
                    mediaUploader.open();
                    return;
                }
                
                mediaUploader = wp.media({
                    title: 'PDF auswählen',
                    button: { text: 'PDF verwenden' },
                    library: { type: 'application/pdf' },
                    multiple: false
                });
                
                mediaUploader.on('select', function() {
                    var attachment = mediaUploader.state().get('selection').first().toJSON();
                    $input.val(attachment.url);
                });
                
                mediaUploader.open();
            });
        },

        /**
         * Initialize Sortables
         */
        initSortables: function() {
            // Modules sortable
            if ($('.tcp-curriculum-modules').length) {
                $('.tcp-curriculum-modules').sortable({
                    handle: '.tcp-module-handle',
                    placeholder: 'tcp-module-placeholder',
                    update: function(event, ui) {
                        // Re-index modules after sorting
                    }
                });
            }
            
            // Questions sortable
            if ($('.tcp-questions-list').length) {
                $('.tcp-questions-list').sortable({
                    handle: '.tcp-question-handle',
                    placeholder: 'tcp-question-placeholder',
                    update: function(event, ui) {
                        TCPAdmin.updateQuestionNumbers();
                    }
                });
            }
            
            // Lessons within module sortable
            $('.tcp-module-lessons').sortable({
                connectWith: '.tcp-module-lessons',
                placeholder: 'tcp-lesson-placeholder'
            });
        },

        /**
         * Initialize Toggle Fields
         */
        initToggleFields: function() {
            // Price Type Toggle
            $('input[name="tcp_course_price_type"]').on('change', function() {
                if ($(this).val() === 'paid') {
                    $('.tcp-price-fields').slideDown();
                } else {
                    $('.tcp-price-fields').slideUp();
                }
            });
            
            // Access Type Toggle
            $('input[name="tcp_course_access_type"]').on('change', function() {
                if ($(this).val() === 'limited') {
                    $('.tcp-access-days').slideDown();
                } else {
                    $('.tcp-access-days').slideUp();
                }
            });
            
            // Stripe Toggle
            $('input[name="tcp_payment[enable_stripe]"]').on('change', function() {
                if ($(this).is(':checked')) {
                    $('.tcp-stripe-fields').slideDown();
                } else {
                    $('.tcp-stripe-fields').slideUp();
                }
            });
        },

        /**
         * Initialize Accessibility Features
         */
        initAccessibility: function() {
            var $wrap = $('.tcp-admin-wrap');
            
            // Detect keyboard navigation
            $(document).on('keydown', function(e) {
                if (e.key === 'Tab') {
                    $wrap.addClass('tcp-keyboard-nav');
                }
            });
            
            $(document).on('mousedown', function() {
                $wrap.removeClass('tcp-keyboard-nav');
            });
            
            // Skip link smooth scroll
            $('.tcp-skip-link').on('click', function(e) {
                var target = $($(this).attr('href'));
                if (target.length) {
                    e.preventDefault();
                    target.attr('tabindex', '-1').focus();
                    $('html, body').animate({
                        scrollTop: target.offset().top - 50
                    }, 300);
                }
            });
            
            // Announce dynamic content changes to screen readers
            window.tcpAnnounce = function(message) {
                var $liveRegion = $('#tcp-analytics-status, #tcp-students-status, #tcp-earnings-status').first();
                if ($liveRegion.length) {
                    $liveRegion.text(message);
                    setTimeout(function() {
                        $liveRegion.text('');
                    }, 3000);
                }
            };
            
            // ESC key to close modals
            $(document).on('keydown', function(e) {
                if (e.key === 'Escape') {
                    $('.tcp-modal.is-open').removeClass('is-open');
                    $('body').removeClass('tcp-modal-open');
                }
            });
            
            // Copy to clipboard with feedback
            $(document).on('click', '[data-tooltip*="Kopieren"], .tcp-copy-btn', function() {
                var $this = $(this);
                var textToCopy = $this.closest('.tcp-shortcode-box, .tcp-shortcode-hint').find('code').text() || $this.text();
                
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(textToCopy).then(function() {
                        var originalTooltip = $this.attr('data-tooltip');
                        $this.attr('data-tooltip', tcpAdmin.strings.copied || 'Kopiert!');
                        tcpAnnounce(tcpAdmin.strings.copied || 'In die Zwischenablage kopiert');
                        setTimeout(function() {
                            $this.attr('data-tooltip', originalTooltip);
                        }, 2000);
                    });
                }
            });
        }
    };

    // Initialize on document ready
    $(document).ready(function() {
        TCPAdmin.init();
        TCPAdmin.initAccessibility();
    });

})(jQuery);
