/**
 * Theme Course Pro - Course Player JavaScript
 * Netflix-style learning experience
 */

(function($) {
    'use strict';

    // Player state
    const PlayerState = {
        courseId: 0,
        lessonId: 0,
        isEnrolled: false,
        completedLessons: [],
        currentProgress: 0,
        videoPlayer: null
    };

    /**
     * Initialize Player
     */
    function initPlayer() {
        const $player = $('.tcp-course-player');
        if (!$player.length) return;

        PlayerState.courseId = $player.data('course-id');
        PlayerState.lessonId = $player.data('lesson-id');

        // Initialize components
        initSidebar();
        initLessonNavigation();
        initTabs();
        initNotes();
        initVideoTracking();
        initSectionToggle();
        initFullscreen();
        initKeyboardShortcuts();
        loadLessonNotes();

        // Open first section by default
        $('.tcp-section').first().addClass('open');
    }

    /**
     * Initialize Sidebar Toggle
     */
    function initSidebar() {
        $('.tcp-toggle-sidebar').on('click', function() {
            const $sidebar = $('.tcp-player-sidebar');
            
            if ($(window).width() <= 1024) {
                $sidebar.toggleClass('open');
            } else {
                $sidebar.toggleClass('collapsed');
            }
        });

        // Close sidebar on mobile when clicking outside
        $(document).on('click', function(e) {
            if ($(window).width() <= 1024) {
                const $sidebar = $('.tcp-player-sidebar');
                if ($sidebar.hasClass('open') && 
                    !$(e.target).closest('.tcp-player-sidebar').length &&
                    !$(e.target).closest('.tcp-toggle-sidebar').length) {
                    $sidebar.removeClass('open');
                }
            }
        });
    }

    /**
     * Initialize Section Toggle
     */
    function initSectionToggle() {
        $('.tcp-section-header').on('click', function() {
            $(this).parent('.tcp-section').toggleClass('open');
        });
    }

    /**
     * Initialize Lesson Navigation
     */
    function initLessonNavigation() {
        // Click on lesson item
        $('.tcp-lesson-item').on('click', function(e) {
            e.preventDefault();
            
            const $item = $(this);
            
            // Check if locked
            if ($item.data('locked')) {
                showEnrollmentOverlay();
                return;
            }
            
            const lessonId = $item.data('lesson-id');
            loadLesson(lessonId);
        });

        // Previous lesson button
        $('#tcp-prev-lesson').on('click', function() {
            navigateLesson('prev');
        });

        // Next lesson button
        $('#tcp-next-lesson').on('click', function() {
            navigateLesson('next');
        });

        // Complete lesson button
        $('#tcp-complete-btn').on('click', function() {
            completeLesson();
        });

        // Update navigation buttons
        updateNavigationButtons();
    }

    /**
     * Load Lesson via AJAX
     */
    function loadLesson(lessonId) {
        if (lessonId === PlayerState.lessonId) return;

        // Show loading state
        $('#tcp-content-area').addClass('loading');

        $.ajax({
            url: tcpPlayer.ajaxurl,
            type: 'POST',
            data: {
                action: 'tcp_get_lesson_content',
                nonce: tcpPlayer.nonce,
                lesson_id: lessonId,
                course_id: PlayerState.courseId
            },
            success: function(response) {
                if (response.success) {
                    // Update content
                    $('#tcp-content-area').html(response.data.content);
                    $('#tcp-lesson-info').html(response.data.info);
                    $('#tab-overview').html('<div class="tcp-lesson-description">' + response.data.description + '</div>');
                    $('#tab-resources').html(response.data.resources);
                    $('#tab-qa .tcp-qa-list').html(response.data.qa);
                    
                    // Update quiz section
                    $('#tcp-lesson-quiz').remove(); // Entferne altes Quiz
                    if (response.data.quiz) {
                        $('#tcp-content-area').after(response.data.quiz);
                    }
                    
                    // Update state
                    PlayerState.lessonId = lessonId;
                    
                    // Update URL without reload
                    const newUrl = updateQueryParam(window.location.href, 'lesson_id', lessonId);
                    history.pushState({lessonId: lessonId}, response.data.title, newUrl);
                    
                    // Update active lesson in sidebar
                    $('.tcp-lesson-item').removeClass('current');
                    $(`.tcp-lesson-item[data-lesson-id="${lessonId}"]`).addClass('current');
                    
                    // Update navigation buttons
                    updateNavigationButtons();
                    
                    // Load notes for new lesson
                    loadLessonNotes();
                    
                    // Reinitialize video tracking if video lesson
                    initVideoTracking();
                    
                    // Re-init bookmark button
                    initBookmarkButton();
                    
                    // Scroll into view in sidebar
                    scrollToCurrentLesson();
                }
            },
            error: function() {
                showNotification(tcpPlayer.strings.error, 'error');
            },
            complete: function() {
                $('#tcp-content-area').removeClass('loading');
            }
        });
    }

    /**
     * Navigate to Previous/Next Lesson
     */
    function navigateLesson(direction) {
        const $lessons = $('.tcp-lesson-item:not(.locked)');
        const $current = $(`.tcp-lesson-item[data-lesson-id="${PlayerState.lessonId}"]`);
        const currentIndex = $lessons.index($current);
        
        let newIndex;
        if (direction === 'prev') {
            newIndex = currentIndex - 1;
        } else {
            newIndex = currentIndex + 1;
        }
        
        if (newIndex >= 0 && newIndex < $lessons.length) {
            const newLessonId = $lessons.eq(newIndex).data('lesson-id');
            loadLesson(newLessonId);
        }
    }

    /**
     * Update Navigation Buttons State
     */
    function updateNavigationButtons() {
        const $lessons = $('.tcp-lesson-item:not(.locked)');
        const $current = $(`.tcp-lesson-item[data-lesson-id="${PlayerState.lessonId}"]`);
        const currentIndex = $lessons.index($current);
        
        $('#tcp-prev-lesson').prop('disabled', currentIndex <= 0);
        $('#tcp-next-lesson').prop('disabled', currentIndex >= $lessons.length - 1);
        
        // Update complete button state
        const isCompleted = $(`.tcp-lesson-item[data-lesson-id="${PlayerState.lessonId}"]`).hasClass('completed');
        $('#tcp-complete-btn').toggleClass('completed', isCompleted);
    }

    /**
     * Complete Lesson
     */
    function completeLesson() {
        const $btn = $('#tcp-complete-btn');
        
        if ($btn.hasClass('completed')) {
            // Auto navigate to next lesson
            navigateLesson('next');
            return;
        }
        
        $btn.prop('disabled', true);

        $.ajax({
            url: tcpPlayer.ajaxurl,
            type: 'POST',
            data: {
                action: 'tcp_complete_lesson',
                nonce: tcpPlayer.nonce,
                lesson_id: PlayerState.lessonId,
                course_id: PlayerState.courseId
            },
            success: function(response) {
                if (response.success) {
                    // Update UI
                    $(`.tcp-lesson-item[data-lesson-id="${PlayerState.lessonId}"]`)
                        .addClass('completed')
                        .find('.tcp-lesson-icon')
                        .html('<span class="dashicons dashicons-yes-alt"></span>');
                    
                    $btn.addClass('completed');
                    
                    // Update progress badge
                    $('.tcp-progress-value').text(response.data.progress.percentage + '%');
                    
                    // Update lesson counter
                    const completedCount = response.data.progress.completed_lessons.length;
                    const totalLessons = $('.tcp-lesson-item').length;
                    $('.tcp-lesson-counter').text(`${completedCount} von ${totalLessons} Lektionen`);
                    
                    // Show notification
                    showNotification(tcpPlayer.strings.complete, 'success');
                    
                    // Check if course is complete
                    if (response.data.course_complete) {
                        showCourseCompleteModal();
                    } else {
                        // Auto navigate after delay
                        setTimeout(function() {
                            navigateLesson('next');
                        }, 1500);
                    }
                }
            },
            error: function() {
                showNotification(tcpPlayer.strings.error, 'error');
            },
            complete: function() {
                $btn.prop('disabled', false);
            }
        });
    }

    /**
     * Initialize Tabs
     */
    function initTabs() {
        $('.tcp-player-tab').on('click', function() {
            const tab = $(this).data('tab');
            
            $('.tcp-player-tab').removeClass('active');
            $(this).addClass('active');
            
            $('.tcp-player-tab-content').removeClass('active');
            $(`#tab-${tab}`).addClass('active');
        });
    }

    /**
     * Initialize Notes
     */
    function initNotes() {
        // Save note
        $('#tcp-note-form').on('submit', function(e) {
            e.preventDefault();
            
            const content = $('#tcp-note-content').val().trim();
            if (!content) return;
            
            const timestamp = getCurrentVideoTime();
            
            $.ajax({
                url: tcpPlayer.ajaxurl,
                type: 'POST',
                data: {
                    action: 'tcp_save_note',
                    nonce: tcpPlayer.nonce,
                    lesson_id: PlayerState.lessonId,
                    course_id: PlayerState.courseId,
                    content: content,
                    timestamp: timestamp
                },
                success: function(response) {
                    if (response.success) {
                        $('#tcp-note-content').val('');
                        loadLessonNotes();
                        showNotification(tcpPlayer.strings.saved, 'success');
                    }
                },
                error: function() {
                    showNotification(tcpPlayer.strings.error, 'error');
                }
            });
        });

        // Add timestamp button
        $('.tcp-timestamp-btn').on('click', function() {
            const timestamp = getCurrentVideoTime();
            if (timestamp) {
                const $textarea = $('#tcp-note-content');
                const currentVal = $textarea.val();
                $textarea.val(`[${timestamp}] ${currentVal}`);
                $textarea.focus();
            }
        });

        // Delete note
        $(document).on('click', '.tcp-delete-note', function() {
            const noteId = $(this).data('id');
            const $item = $(this).closest('.tcp-note-item');
            
            if (confirm('Notiz wirklich löschen?')) {
                $.ajax({
                    url: tcpPlayer.ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'tcp_delete_note',
                        nonce: tcpPlayer.nonce,
                        note_id: noteId
                    },
                    success: function(response) {
                        if (response.success) {
                            $item.fadeOut(function() {
                                $(this).remove();
                            });
                        }
                    }
                });
            }
        });

        // Click on timestamp to seek video
        $(document).on('click', '.tcp-note-timestamp', function() {
            const timestamp = $(this).text().replace(/[\[\]]/g, '');
            seekToTimestamp(timestamp);
        });
        
        // Assignment form submission
        initAssignmentForm();
    }
    
    /**
     * Initialize Assignment Form
     */
    function initAssignmentForm() {
        $(document).on('submit', '.tcp-assignment-form', function(e) {
            e.preventDefault();
            
            const $form = $(this);
            const $btn = $form.find('.tcp-submit-assignment-btn');
            const originalText = $btn.text();
            
            // Get form data
            const formData = new FormData();
            formData.append('action', 'tcp_submit_assignment');
            formData.append('nonce', tcpPlayer.nonce);
            formData.append('lesson_id', $form.find('[name="lesson_id"]').val());
            formData.append('course_id', $form.find('[name="course_id"]').val() || PlayerState.courseId);
            formData.append('content', $form.find('[name="content"]').val());
            
            // Add file if selected
            const fileInput = $form.find('[name="assignment_file"]')[0];
            if (fileInput && fileInput.files.length > 0) {
                formData.append('assignment_file', fileInput.files[0]);
            }
            
            $btn.prop('disabled', true).text(tcpPlayer.strings.submitting || 'Wird eingereicht...');
            
            $.ajax({
                url: tcpPlayer.ajaxurl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        showNotification(response.data.message, 'success');
                        // Reload lesson content to show updated status
                        setTimeout(function() {
                            loadLesson(PlayerState.lessonId);
                        }, 1500);
                    } else {
                        showNotification(response.data.message || tcpPlayer.strings.error, 'error');
                    }
                },
                error: function() {
                    showNotification(tcpPlayer.strings.error, 'error');
                },
                complete: function() {
                    $btn.prop('disabled', false).text(originalText);
                }
            });
        });
    }

    /**
     * Load Lesson Notes
     */
    function loadLessonNotes() {
        if (!PlayerState.lessonId) return;

        $.ajax({
            url: tcpPlayer.ajaxurl,
            type: 'POST',
            data: {
                action: 'tcp_get_lesson_notes',
                nonce: tcpPlayer.nonce,
                lesson_id: PlayerState.lessonId
            },
            success: function(response) {
                if (response.success) {
                    $('#tcp-notes-list').html(response.data.html);
                }
            }
        });
    }

    /**
     * Initialize Video Tracking
     */
    function initVideoTracking() {
        const $video = $('.tcp-video-wrapper video');
        
        if ($video.length) {
            const video = $video[0];
            
            // Track progress
            video.addEventListener('timeupdate', function() {
                const progress = (video.currentTime / video.duration) * 100;
                saveProgress(progress);
            });
            
            // Auto-complete when video ends
            video.addEventListener('ended', function() {
                // Don't auto-complete, let user click the button
            });
            
            PlayerState.videoPlayer = video;
        }
        
        // For YouTube/Vimeo iframes, we'd need their APIs
        // This is a simplified version
    }

    /**
     * Get Current Video Time
     */
    function getCurrentVideoTime() {
        if (PlayerState.videoPlayer) {
            const seconds = Math.floor(PlayerState.videoPlayer.currentTime);
            const minutes = Math.floor(seconds / 60);
            const remainingSeconds = seconds % 60;
            return `${minutes}:${remainingSeconds.toString().padStart(2, '0')}`;
        }
        return '';
    }

    /**
     * Seek to Timestamp
     */
    function seekToTimestamp(timestamp) {
        if (PlayerState.videoPlayer) {
            const parts = timestamp.split(':');
            const seconds = parseInt(parts[0]) * 60 + parseInt(parts[1]);
            PlayerState.videoPlayer.currentTime = seconds;
            PlayerState.videoPlayer.play();
        }
    }

    /**
     * Save Progress
     */
    let progressTimeout;
    function saveProgress(progress) {
        // Throttle progress saves
        clearTimeout(progressTimeout);
        progressTimeout = setTimeout(function() {
            $.ajax({
                url: tcpPlayer.ajaxurl,
                type: 'POST',
                data: {
                    action: 'tcp_save_progress',
                    nonce: tcpPlayer.nonce,
                    lesson_id: PlayerState.lessonId,
                    course_id: PlayerState.courseId,
                    progress: progress
                }
            });
        }, 5000);
    }

    /**
     * Initialize Fullscreen
     */
    function initFullscreen() {
        $('#tcp-fullscreen-btn').on('click', function() {
            toggleFullscreen();
        });
    }

    /**
     * Toggle Fullscreen
     */
    function toggleFullscreen() {
        const $player = $('.tcp-course-player');
        
        if (document.fullscreenElement) {
            document.exitFullscreen();
            $player.removeClass('fullscreen');
        } else {
            const elem = $player[0];
            if (elem.requestFullscreen) {
                elem.requestFullscreen();
                $player.addClass('fullscreen');
            }
        }
    }

    /**
     * Initialize Keyboard Shortcuts
     */
    function initKeyboardShortcuts() {
        $(document).on('keydown', function(e) {
            // Don't trigger if typing in input/textarea
            if ($(e.target).is('input, textarea')) return;
            
            switch (e.key) {
                case 'ArrowLeft':
                    if (e.ctrlKey || e.metaKey) {
                        e.preventDefault();
                        navigateLesson('prev');
                    }
                    break;
                case 'ArrowRight':
                    if (e.ctrlKey || e.metaKey) {
                        e.preventDefault();
                        navigateLesson('next');
                    }
                    break;
                case 'f':
                    if (e.ctrlKey || e.metaKey) {
                        e.preventDefault();
                        toggleFullscreen();
                    }
                    break;
                case ' ':
                    if (PlayerState.videoPlayer) {
                        e.preventDefault();
                        if (PlayerState.videoPlayer.paused) {
                            PlayerState.videoPlayer.play();
                        } else {
                            PlayerState.videoPlayer.pause();
                        }
                    }
                    break;
            }
        });
    }

    /**
     * Initialize Bookmark Button
     */
    function initBookmarkButton() {
        $('.tcp-bookmark-btn').off('click').on('click', function() {
            const $btn = $(this);
            const lessonId = $btn.data('lesson-id');
            
            $.ajax({
                url: tcpPlayer.ajaxurl,
                type: 'POST',
                data: {
                    action: 'tcp_toggle_bookmark',
                    nonce: tcpPlayer.nonce,
                    lesson_id: lessonId
                },
                success: function(response) {
                    if (response.success) {
                        $btn.toggleClass('active', response.data.bookmarked);
                        $btn.find('.dashicons')
                            .toggleClass('dashicons-star-empty', !response.data.bookmarked)
                            .toggleClass('dashicons-star-filled', response.data.bookmarked);
                    }
                }
            });
        });
    }

    /**
     * Show Enrollment Overlay
     */
    function showEnrollmentOverlay() {
        $('#tcp-enrollment-overlay').fadeIn();
    }

    /**
     * Show Notification
     */
    function showNotification(message, type = 'info') {
        const $notification = $('<div class="tcp-notification"></div>')
            .addClass(`tcp-notification-${type}`)
            .text(message);
        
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
    }

    /**
     * Show Course Complete Modal
     */
    function showCourseCompleteModal() {
        const html = `
            <div class="tcp-modal-overlay tcp-course-complete-modal">
                <div class="tcp-modal">
                    <div class="tcp-confetti"><svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg></div>
                    <h2>Herzlichen Glückwunsch!</h2>
                    <p>Du hast den Kurs erfolgreich abgeschlossen!</p>
                    <div class="tcp-modal-actions">
                        <a href="${window.location.pathname.replace(/\/learn.*/, '')}" class="tcp-btn tcp-btn-primary">
                            Zum Kurs
                        </a>
                        <a href="/?page=dashboard&tab=certificates" class="tcp-btn tcp-btn-outline">
                            Zertifikat ansehen
                        </a>
                    </div>
                </div>
            </div>
        `;
        
        $('body').append(html);
        
        setTimeout(function() {
            $('.tcp-course-complete-modal').addClass('show');
        }, 10);
    }

    /**
     * Scroll to Current Lesson in Sidebar
     */
    function scrollToCurrentLesson() {
        const $current = $('.tcp-lesson-item.current');
        if ($current.length) {
            const $container = $('.tcp-curriculum-list');
            const scrollTop = $current.offset().top - $container.offset().top + $container.scrollTop() - 100;
            $container.animate({ scrollTop: scrollTop }, 300);
            
            // Ensure section is open
            $current.closest('.tcp-section').addClass('open');
        }
    }

    /**
     * Update Query Parameter
     */
    function updateQueryParam(url, param, value) {
        const urlObj = new URL(url);
        urlObj.searchParams.set(param, value);
        return urlObj.toString();
    }

    /**
     * Handle Browser Back/Forward
     */
    window.addEventListener('popstate', function(e) {
        if (e.state && e.state.lessonId) {
            loadLesson(e.state.lessonId);
        }
    });

    // Initialize on document ready
    $(document).ready(function() {
        initPlayer();
        initBookmarkButton();
    });

})(jQuery);

// Add notification styles dynamically
const notificationStyles = `
    .tcp-notification {
        position: fixed;
        bottom: 24px;
        left: 50%;
        transform: translateX(-50%) translateY(100px);
        padding: 16px 24px;
        background: var(--tcp-gray-800, #1f2937);
        color: var(--tcp-white, #ffffff);
        border-radius: 12px;
        font-size: 14px;
        font-weight: 500;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        z-index: 10000;
        opacity: 0;
        transition: all 0.3s ease;
    }
    
    .tcp-notification.show {
        transform: translateX(-50%) translateY(0);
        opacity: 1;
    }
    
    .tcp-notification-success {
        background: var(--tcp-secondary, #10b981);
    }
    
    .tcp-notification-error {
        background: var(--tcp-danger, #ef4444);
    }
    
    .tcp-modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.8);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10001;
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    
    .tcp-modal-overlay.show {
        opacity: 1;
    }
    
    .tcp-modal {
        background: var(--tcp-white, #ffffff);
        border-radius: 16px;
        padding: 48px;
        text-align: center;
        max-width: 450px;
        transform: scale(0.9);
        transition: transform 0.3s ease;
    }
    
    .tcp-modal-overlay.show .tcp-modal {
        transform: scale(1);
    }
    
    .tcp-confetti {
        font-size: 64px;
        margin-bottom: 16px;
        animation: bounce 0.5s ease infinite alternate;
    }
    
    @keyframes bounce {
        from { transform: translateY(0); }
        to { transform: translateY(-10px); }
    }
    
    .tcp-modal h2 {
        margin: 0 0 12px;
        color: var(--tcp-gray-900, #111827);
    }
    
    .tcp-modal p {
        color: var(--tcp-gray-500, #6b7280);
        margin: 0 0 24px;
    }
    
    .tcp-modal-actions {
        display: flex;
        gap: 12px;
        justify-content: center;
    }
    
    #tcp-content-area.loading {
        position: relative;
        min-height: 400px;
    }
    
    #tcp-content-area.loading::after {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 40px;
        height: 40px;
        margin: -20px 0 0 -20px;
        border: 3px solid rgba(255, 255, 255, 0.1);
        border-top-color: var(--tcp-primary, #6366f1);
        border-radius: 50%;
        animation: spin 0.8s linear infinite;
    }
    
    @keyframes spin {
        to { transform: rotate(360deg); }
    }
`;

const styleSheet = document.createElement('style');
styleSheet.textContent = notificationStyles;
document.head.appendChild(styleSheet);
