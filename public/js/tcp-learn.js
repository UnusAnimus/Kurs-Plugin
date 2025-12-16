/**
 * Learning Interface JavaScript
 * 
 * Handles lesson completion, navigation, tabs, notes and UI interactions
 *
 * @package Theme_Course_Pro
 * @since 1.0.0
 */

(function($) {
    'use strict';

    // Learning Interface Controller
    var TCPLearn = {
        
        /**
         * Initialize
         */
        init: function() {
            this.bindEvents();
            this.initSidebar();
            this.initTabs();
            this.initNotes();
        },

        /**
         * Bind Events
         */
        bindEvents: function() {
            // Complete lesson button
            $(document).on('click', '.tcp-btn-complete:not(.completed):not(.loading)', this.completeLesson.bind(this));
            
            // Sidebar toggle (mobile)
            $(document).on('click', '.tcp-sidebar-toggle', this.toggleSidebar.bind(this));
            
            // Close sidebar on overlay click
            $(document).on('click', '.tcp-sidebar-overlay', this.closeSidebar.bind(this));
            
            // Tab switching
            $(document).on('click', '.tcp-tab-btn', this.switchTab.bind(this));
            
            // Save notes
            $(document).on('click', '.tcp-save-notes', this.saveNotes.bind(this));
            
            // Auto-save notes on blur
            $(document).on('blur', '.tcp-notes-editor', this.autoSaveNotes.bind(this));
            
            // Keyboard navigation
            $(document).on('keydown', this.handleKeyboard.bind(this));
            
            // Close modal
            $(document).on('click', '.tcp-modal', function(e) {
                if ($(e.target).hasClass('tcp-modal')) {
                    $(this).fadeOut(200);
                }
            });
        },

        /**
         * Initialize Tabs
         */
        initTabs: function() {
            var self = this;
            
            // Check if there are tabs
            if (!$('.tcp-tabs-header').length) {
                return;
            }
            
            // Restore last active tab from localStorage
            var courseId = $('.tcp-learn-wrapper').data('course-id');
            var lastTab = localStorage.getItem('tcp_active_tab_' + courseId);
            
            if (lastTab && $('.tcp-tab-btn[data-tab="' + lastTab + '"]').length) {
                this.activateTab(lastTab);
            }
            
            // Load community count
            this.loadCommunityCount();
        },

        /**
         * Switch Tab
         */
        switchTab: function(e) {
            e.preventDefault();
            
            var $btn = $(e.currentTarget);
            var tabId = $btn.data('tab');
            
            this.activateTab(tabId);
            
            // Save to localStorage
            var courseId = $('.tcp-learn-wrapper').data('course-id');
            localStorage.setItem('tcp_active_tab_' + courseId, tabId);
        },

        /**
         * Activate Tab
         */
        activateTab: function(tabId) {
            // Update buttons
            $('.tcp-tab-btn').removeClass('active');
            $('.tcp-tab-btn[data-tab="' + tabId + '"]').addClass('active');
            
            // Update panels
            $('.tcp-tab-panel').removeClass('active');
            $('#tcp-tab-' + tabId).addClass('active');
            
            // Trigger event for other scripts
            $(document).trigger('tcp:tab:changed', [tabId]);
        },

        /**
         * Load Community Count
         */
        loadCommunityCount: function() {
            var courseId = $('.tcp-learn-wrapper').data('course-id');
            
            if (!courseId) return;
            
            $.ajax({
                url: tcp_learn.ajax_url,
                type: 'POST',
                data: {
                    action: 'tcp_get_discussion_count',
                    nonce: tcp_learn.nonce,
                    course_id: courseId
                },
                success: function(response) {
                    if (response.success && response.data.count > 0) {
                        $('.tcp-community-count').text(response.data.count).show();
                    }
                }
            });
        },

        /**
         * Initialize Notes
         */
        initNotes: function() {
            var self = this;
            var $editor = $('.tcp-notes-editor');
            
            if (!$editor.length) {
                return;
            }
            
            // Load existing notes
            this.loadNotes();
            
            // Auto-resize textarea
            $editor.on('input', function() {
                this.style.height = 'auto';
                this.style.height = this.scrollHeight + 'px';
            });
        },

        /**
         * Load Notes
         */
        loadNotes: function() {
            var self = this;
            var courseId = $('.tcp-learn-wrapper').data('course-id');
            var lessonId = $('.tcp-btn-complete').data('lesson-id');
            
            if (!lessonId) {
                // Try to get from URL
                var urlParams = new URLSearchParams(window.location.search);
                lessonId = urlParams.get('lesson_id');
            }
            
            if (!lessonId) return;
            
            $.ajax({
                url: tcp_learn.ajax_url,
                type: 'POST',
                data: {
                    action: 'tcp_get_notes',
                    nonce: tcp_learn.nonce,
                    course_id: courseId,
                    lesson_id: lessonId
                },
                success: function(response) {
                    if (response.success && response.data.notes) {
                        $('.tcp-notes-editor').val(response.data.notes);
                    }
                }
            });
        },

        /**
         * Save Notes
         */
        saveNotes: function(e) {
            if (e) e.preventDefault();
            
            var self = this;
            var $btn = $('.tcp-save-notes');
            var $editor = $('.tcp-notes-editor');
            var notes = $editor.val();
            
            var courseId = $('.tcp-learn-wrapper').data('course-id');
            var lessonId = $('.tcp-btn-complete').data('lesson-id');
            
            if (!lessonId) {
                var urlParams = new URLSearchParams(window.location.search);
                lessonId = urlParams.get('lesson_id');
            }
            
            if (!lessonId) return;
            
            // Set loading state
            var originalHtml = $btn.html();
            $btn.prop('disabled', true).html('<span class="dashicons dashicons-update-alt tcp-spin"></span> Speichern...');
            
            $.ajax({
                url: tcp_learn.ajax_url,
                type: 'POST',
                data: {
                    action: 'tcp_save_notes',
                    nonce: tcp_learn.nonce,
                    course_id: courseId,
                    lesson_id: lessonId,
                    notes: notes
                },
                success: function(response) {
                    if (response.success) {
                        $btn.html('<span class="dashicons dashicons-yes"></span> Gespeichert!');
                        setTimeout(function() {
                            $btn.prop('disabled', false).html(originalHtml);
                        }, 2000);
                    } else {
                        self.showError(response.data.message || 'Fehler beim Speichern');
                        $btn.prop('disabled', false).html(originalHtml);
                    }
                },
                error: function() {
                    self.showError('Fehler beim Speichern');
                    $btn.prop('disabled', false).html(originalHtml);
                }
            });
        },

        /**
         * Auto-save Notes (on blur)
         */
        autoSaveNotes: function() {
            // Debounce auto-save
            var self = this;
            clearTimeout(this.autoSaveTimeout);
            this.autoSaveTimeout = setTimeout(function() {
                var $editor = $('.tcp-notes-editor');
                if ($editor.val().trim() !== '') {
                    self.saveNotes();
                }
            }, 1000);
        },

        /**
         * Initialize Sidebar
         */
        initSidebar: function() {
            // Add overlay for mobile
            if (!$('.tcp-sidebar-overlay').length) {
                $('body').append('<div class="tcp-sidebar-overlay"></div>');
            }
            
            // Scroll active lesson into view
            var $activeLesson = $('.tcp-nav-lesson.active');
            if ($activeLesson.length) {
                var $nav = $('.tcp-curriculum-nav');
                var scrollTop = $activeLesson.offset().top - $nav.offset().top - 100;
                if (scrollTop > 0) {
                    $nav.scrollTop(scrollTop);
                }
            }
        },

        /**
         * Toggle Sidebar (Mobile)
         */
        toggleSidebar: function(e) {
            e.preventDefault();
            var $sidebar = $('.tcp-learn-sidebar');
            var $overlay = $('.tcp-sidebar-overlay');
            
            if ($sidebar.hasClass('open')) {
                this.closeSidebar();
            } else {
                $sidebar.addClass('open');
                $overlay.addClass('active');
                $('body').css('overflow', 'hidden');
            }
        },

        /**
         * Close Sidebar
         */
        closeSidebar: function() {
            $('.tcp-learn-sidebar').removeClass('open');
            $('.tcp-sidebar-overlay').removeClass('active');
            $('body').css('overflow', '');
        },

        /**
         * Complete Lesson
         */
        completeLesson: function(e) {
            e.preventDefault();
            
            var $btn = $(e.currentTarget);
            var lessonId = $btn.data('lesson-id');
            var self = this;
            
            if (!lessonId || $btn.hasClass('loading')) {
                return;
            }
            
            // Set loading state
            $btn.addClass('loading');
            var originalHtml = $btn.html();
            $btn.html('<span class="dashicons dashicons-update-alt tcp-spin"></span> ' + tcp_learn.strings.loading);
            
            // AJAX request
            $.ajax({
                url: tcp_learn.ajax_url,
                type: 'POST',
                data: {
                    action: 'tcp_complete_lesson',
                    nonce: tcp_learn.nonce,
                    lesson_id: lessonId
                },
                success: function(response) {
                    if (response.success) {
                        self.onLessonCompleted(response.data, $btn);
                    } else {
                        self.showError(response.data.message || tcp_learn.strings.error);
                        $btn.removeClass('loading').html(originalHtml);
                    }
                },
                error: function() {
                    self.showError(tcp_learn.strings.error);
                    $btn.removeClass('loading').html(originalHtml);
                }
            });
        },

        /**
         * Handle Lesson Completed
         */
        onLessonCompleted: function(data, $btn) {
            // Update button state
            $btn.removeClass('loading')
                .addClass('completed')
                .prop('disabled', true)
                .html('<span class="dashicons dashicons-yes-alt"></span> ' + 'Abgeschlossen');
            
            // Update sidebar lesson status
            var lessonId = $btn.data('lesson-id');
            var $navLesson = $('.tcp-nav-lesson a[href*="lesson_id=' + lessonId + '"]').closest('.tcp-nav-lesson');
            $navLesson.addClass('completed');
            $navLesson.find('.tcp-lesson-status').html('<span class="dashicons dashicons-yes-alt"></span>');
            
            // Update progress bar
            if (data.progress_percent !== undefined) {
                var percent = Math.round(data.progress_percent);
                $('.tcp-progress-value').text(percent + '%');
                $('.tcp-progress-bar').css('width', percent + '%');
            }
            
            // Update section progress
            this.updateSectionProgress();
            
            // Check if course completed
            if (data.course_completed) {
                this.showCourseCompleteModal();
            } else {
                // Show success notification
                this.showNotification(tcp_learn.strings.lesson_done, 'success');
                
                // Auto-scroll or highlight next lesson after delay
                setTimeout(function() {
                    var $nextBtn = $('.tcp-nav-next');
                    if ($nextBtn.length) {
                        $nextBtn.addClass('tcp-highlight');
                        setTimeout(function() {
                            $nextBtn.removeClass('tcp-highlight');
                        }, 2000);
                    }
                }, 1500);
            }
        },

        /**
         * Update Section Progress
         */
        updateSectionProgress: function() {
            $('.tcp-nav-section').each(function() {
                var $section = $(this);
                var $lessons = $section.find('.tcp-nav-lesson');
                var completed = $section.find('.tcp-nav-lesson.completed').length;
                var total = $lessons.length;
                
                $section.find('.tcp-nav-section-progress').text(completed + '/' + total);
            });
        },

        /**
         * Show Course Complete Modal
         */
        showCourseCompleteModal: function() {
            $('#tcp-complete-modal').fadeIn(300);
            
            // Confetti effect (optional)
            this.triggerConfetti();
        },

        /**
         * Simple Confetti Effect
         */
        triggerConfetti: function() {
            var colors = ['#6366f1', '#8b5cf6', '#10b981', '#fbbf24', '#ef4444'];
            var confettiCount = 100;
            
            for (var i = 0; i < confettiCount; i++) {
                var $confetti = $('<div class="tcp-confetti"></div>');
                $confetti.css({
                    left: Math.random() * 100 + '%',
                    backgroundColor: colors[Math.floor(Math.random() * colors.length)],
                    animationDelay: Math.random() * 2 + 's',
                    animationDuration: (Math.random() * 2 + 2) + 's'
                });
                $('body').append($confetti);
                
                // Remove after animation
                setTimeout(function() {
                    $confetti.remove();
                }, 4000);
            }
        },

        /**
         * Show Notification
         */
        showNotification: function(message, type) {
            type = type || 'info';
            
            var $notification = $('<div class="tcp-notification tcp-notification-' + type + '">' + 
                '<span class="dashicons dashicons-' + (type === 'success' ? 'yes-alt' : 'info') + '"></span>' +
                '<span>' + message + '</span>' +
                '</div>');
            
            $('body').append($notification);
            
            setTimeout(function() {
                $notification.addClass('show');
            }, 10);
            
            setTimeout(function() {
                $notification.removeClass('show');
                setTimeout(function() {
                    $notification.remove();
                }, 300);
            }, 3000);
        },

        /**
         * Show Error
         */
        showError: function(message) {
            this.showNotification(message, 'error');
        },

        /**
         * Handle Keyboard Navigation
         */
        handleKeyboard: function(e) {
            // Left arrow - previous lesson
            if (e.keyCode === 37 && e.altKey) {
                var $prev = $('.tcp-nav-prev');
                if ($prev.length) {
                    window.location.href = $prev.attr('href');
                }
            }
            
            // Right arrow - next lesson
            if (e.keyCode === 39 && e.altKey) {
                var $next = $('.tcp-nav-next');
                if ($next.length) {
                    window.location.href = $next.attr('href');
                }
            }
            
            // Escape - close sidebar on mobile
            if (e.keyCode === 27) {
                this.closeSidebar();
                $('#tcp-complete-modal').fadeOut(200);
            }
        }
    };

    // Initialize on DOM ready
    $(document).ready(function() {
        TCPLearn.init();
    });

    // Add CSS for notifications and confetti dynamically
    var dynamicCSS = `
        .tcp-notification {
            position: fixed;
            bottom: 100px;
            right: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 16px 24px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            transform: translateX(120%);
            transition: transform 0.3s ease;
            z-index: 10000;
            font-size: 14px;
            font-weight: 500;
        }
        
        .tcp-notification.show {
            transform: translateX(0);
        }
        
        .tcp-notification-success {
            border-left: 4px solid #10b981;
        }
        
        .tcp-notification-success .dashicons {
            color: #10b981;
        }
        
        .tcp-notification-error {
            border-left: 4px solid #ef4444;
        }
        
        .tcp-notification-error .dashicons {
            color: #ef4444;
        }
        
        .tcp-spin {
            animation: tcp-spin 1s linear infinite;
        }
        
        @keyframes tcp-spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        .tcp-highlight {
            animation: tcp-pulse 0.5s ease 3;
        }
        
        @keyframes tcp-pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.02); box-shadow: 0 8px 30px rgba(99, 102, 241, 0.3); }
        }
        
        .tcp-confetti {
            position: fixed;
            top: -10px;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            animation: tcp-confetti-fall linear forwards;
            z-index: 99999;
            pointer-events: none;
        }
        
        @keyframes tcp-confetti-fall {
            to {
                top: 100vh;
                transform: rotate(720deg) translateX(100px);
                opacity: 0;
            }
        }
    `;
    
    $('<style>').text(dynamicCSS).appendTo('head');

})(jQuery);
