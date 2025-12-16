/**
 * Theme Course Pro - Public JavaScript
 *
 * Frontend-Interaktionen für Kurse
 * Mit Lazy Loading, Intersection Observer und Performance-Optimierungen
 *
 * @package ThemeCoursePro
 * @version 1.2.0
 */

(function($) {
    'use strict';

    // TCP Public Object
    const TCP = {
        
        /**
         * Initialisierung
         */
        init: function() {
            this.bindEvents();
            this.initFilters();
            this.initProgress();
            this.initLazyLoading();
            this.initVideoLazyLoading();
        },

        /**
         * Events binden
         */
        bindEvents: function() {
            // Lektion abschließen
            $(document).on('click', '.tcp-complete-lesson', this.completeLesson.bind(this));
            
            // Kurs einschreiben
            $(document).on('click', '.tcp-enroll-btn', this.enrollCourse.bind(this));
            
            // Video-Player Events
            $(document).on('ended', '.tcp-lesson-video video', this.onVideoEnded.bind(this));
        },

        /**
         * Lazy Loading für Bilder mit Intersection Observer
         */
        initLazyLoading: function() {
            // Native lazy loading ist bereits via PHP aktiviert
            // Hier fügen wir nur Fallback und Animationen hinzu
            
            if ('IntersectionObserver' in window) {
                const imageObserver = new IntersectionObserver((entries, observer) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            const img = entry.target;
                            
                            // Fade-in Animation beim Laden
                            img.classList.add('tcp-lazy-loaded');
                            
                            // Observer entfernen nach dem Laden
                            observer.unobserve(img);
                        }
                    });
                }, {
                    rootMargin: '50px 0px', // 50px vor dem Viewport laden
                    threshold: 0.01
                });

                // Alle Kurs-Bilder beobachten
                document.querySelectorAll('.tcp-course-thumbnail img, .tcp-lazy-image').forEach(img => {
                    imageObserver.observe(img);
                });
            }
        },

        /**
         * Video Lazy Loading mit Intersection Observer
         * Lädt Videos erst wenn sie sichtbar werden
         */
        initVideoLazyLoading: function() {
            if (!('IntersectionObserver' in window)) return;

            const videoObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const container = entry.target;
                        const videoSrc = container.dataset.videoSrc;
                        const videoType = container.dataset.videoType || 'embed';

                        if (videoSrc && !container.dataset.loaded) {
                            this.loadVideo(container, videoSrc, videoType);
                            container.dataset.loaded = 'true';
                            observer.unobserve(container);
                        }
                    }
                });
            }, {
                rootMargin: '100px 0px', // 100px vor dem Viewport laden
                threshold: 0.01
            });

            // Alle Video-Container mit data-video-src beobachten
            document.querySelectorAll('[data-video-src]').forEach(container => {
                videoObserver.observe(container);
            });
        },

        /**
         * Video laden (YouTube, Vimeo oder HTML5)
         */
        loadVideo: function(container, src, type) {
            let videoHtml = '';
            
            switch(type) {
                case 'youtube':
                    // YouTube Video-ID extrahieren
                    const ytMatch = src.match(/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([^&?/]+)/);
                    if (ytMatch) {
                        videoHtml = `<iframe 
                            src="https://www.youtube.com/embed/${ytMatch[1]}?rel=0" 
                            frameborder="0" 
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                            allowfullscreen
                            loading="lazy"></iframe>`;
                    }
                    break;
                    
                case 'vimeo':
                    // Vimeo Video-ID extrahieren
                    const vimeoMatch = src.match(/vimeo\.com\/(?:video\/)?(\d+)/);
                    if (vimeoMatch) {
                        videoHtml = `<iframe 
                            src="https://player.vimeo.com/video/${vimeoMatch[1]}" 
                            frameborder="0" 
                            allow="autoplay; fullscreen; picture-in-picture" 
                            allowfullscreen
                            loading="lazy"></iframe>`;
                    }
                    break;
                    
                case 'html5':
                default:
                    videoHtml = `<video controls preload="metadata">
                        <source src="${src}" type="video/mp4">
                        Ihr Browser unterstützt kein HTML5 Video.
                    </video>`;
                    break;
            }
            
            // Placeholder entfernen und Video einfügen
            const placeholder = container.querySelector('.tcp-video-placeholder');
            if (placeholder) {
                placeholder.remove();
            }
            
            container.insertAdjacentHTML('beforeend', videoHtml);
            container.classList.add('tcp-video-loaded');
        },

        /**
         * Kurs-Filter initialisieren
         */
        initFilters: function() {
            const $filter = $('.tcp-course-filter');
            if (!$filter.length) return;

            $filter.find('select, input').on('change keyup', this.debounce(function() {
                TCP.filterCourses();
            }, 300));
        },

        /**
         * Fortschritts-Animation initialisieren
         */
        initProgress: function() {
            $('.tcp-progress-bar').each(function() {
                const $bar = $(this);
                const width = $bar.css('width');
                $bar.css('width', 0);
                setTimeout(function() {
                    $bar.css('width', width);
                }, 100);
            });
        },

        /**
         * Lektion als abgeschlossen markieren
         */
        completeLesson: function(e) {
            e.preventDefault();
            
            const $btn = $(e.currentTarget);
            const lessonId = $btn.data('lesson-id');
            
            if (!lessonId) return;
            
            $btn.prop('disabled', true).text(tcp_public.strings.loading);
            
            $.ajax({
                url: tcp_public.ajax_url,
                type: 'POST',
                data: {
                    action: 'tcp_complete_lesson',
                    nonce: tcp_public.nonce,
                    lesson_id: lessonId
                },
                success: function(response) {
                    if (response.success) {
                        TCP.showToast(tcp_public.strings.lesson_done, 'success');
                        
                        // Button aktualisieren
                        $btn.addClass('completed')
                            .html('<span class="tcp-icon-check"></span> ' + tcp_public.strings.lesson_done)
                            .prop('disabled', true);
                        
                        // Fortschrittsanzeige aktualisieren
                        if (response.data.progress_percent) {
                            TCP.updateProgress(response.data.progress_percent);
                        }
                        
                        // Bei Kursabschluss
                        if (response.data.course_completed) {
                            TCP.showToast(tcp_public.strings.course_done, 'success');
                            setTimeout(function() {
                                // Konfetti oder andere Animation
                                TCP.celebrateCourseComplete();
                            }, 500);
                        }
                        
                        // Nächste Lektion
                        if (response.data.next_lesson_url) {
                            setTimeout(function() {
                                window.location.href = response.data.next_lesson_url;
                            }, 1500);
                        }
                    } else {
                        TCP.showToast(response.data.message || tcp_public.strings.error, 'error');
                        $btn.prop('disabled', false).html('<span class="tcp-icon-check"></span> Lektion abschließen');
                    }
                },
                error: function() {
                    TCP.showToast(tcp_public.strings.error, 'error');
                    $btn.prop('disabled', false).html('<span class="tcp-icon-check"></span> Lektion abschließen');
                }
            });
        },

        /**
         * In Kurs einschreiben
         */
        enrollCourse: function(e) {
            e.preventDefault();
            
            const $btn = $(e.currentTarget);
            const courseId = $btn.data('course-id');
            
            if (!courseId) return;
            
            $btn.prop('disabled', true).text(tcp_public.strings.loading);
            
            $.ajax({
                url: tcp_public.ajax_url,
                type: 'POST',
                data: {
                    action: 'tcp_enroll',
                    nonce: tcp_public.nonce,
                    course_id: courseId
                },
                success: function(response) {
                    if (response.success) {
                        TCP.showToast(response.data.message, 'success');
                        
                        if (response.data.redirect) {
                            window.location.href = response.data.redirect;
                        } else {
                            location.reload();
                        }
                    } else {
                        if (response.data.needs_purchase && response.data.redirect) {
                            // Weiterleitung zum Shop
                            window.location.href = response.data.redirect;
                        } else {
                            TCP.showToast(response.data.message || tcp_public.strings.error, 'error');
                            $btn.prop('disabled', false).text($btn.data('original-text'));
                        }
                    }
                },
                error: function() {
                    TCP.showToast(tcp_public.strings.error, 'error');
                    $btn.prop('disabled', false).text($btn.data('original-text'));
                }
            });
        },

        /**
         * Video beendet
         */
        onVideoEnded: function(e) {
            const $completeBtn = $('.tcp-complete-lesson');
            if ($completeBtn.length && !$completeBtn.hasClass('completed')) {
                // Button hervorheben
                $completeBtn.addClass('tcp-pulse');
            }
        },

        /**
         * Kurse filtern
         */
        filterCourses: function() {
            const $filter = $('.tcp-course-filter');
            const category = $filter.find('[name="tcp_category"]').val();
            const level = $filter.find('[name="tcp_level"]').val();
            const search = $filter.find('[name="tcp_search"]').val().toLowerCase();
            
            $('.tcp-course-card').each(function() {
                const $card = $(this);
                let show = true;
                
                // Kategorie-Filter
                if (category && $card.data('category') !== category) {
                    show = false;
                }
                
                // Level-Filter
                if (level && $card.data('level') !== level) {
                    show = false;
                }
                
                // Such-Filter
                if (search) {
                    const title = $card.find('.tcp-course-title').text().toLowerCase();
                    if (title.indexOf(search) === -1) {
                        show = false;
                    }
                }
                
                $card.toggle(show);
            });
        },

        /**
         * Fortschrittsanzeige aktualisieren
         */
        updateProgress: function(percent) {
            $('.tcp-progress-bar').css('width', percent + '%');
            $('.tcp-progress-text').text(Math.round(percent) + '% abgeschlossen');
        },

        /**
         * Toast-Nachricht anzeigen
         */
        showToast: function(message, type) {
            type = type || 'info';
            
            const $toast = $('<div class="tcp-toast tcp-toast-' + type + '">' + message + '</div>');
            $('body').append($toast);
            
            setTimeout(function() {
                $toast.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 3000);
        },

        /**
         * Kursabschluss feiern
         */
        celebrateCourseComplete: function() {
            // Simple confetti effect
            const colors = ['#007cba', '#00a32a', '#ffc107', '#dc3545', '#6c757d'];
            
            for (let i = 0; i < 50; i++) {
                setTimeout(function() {
                    const $confetti = $('<div class="tcp-confetti"></div>');
                    $confetti.css({
                        left: Math.random() * 100 + '%',
                        background: colors[Math.floor(Math.random() * colors.length)],
                        animationDuration: (Math.random() * 2 + 1) + 's'
                    });
                    $('body').append($confetti);
                    
                    setTimeout(function() {
                        $confetti.remove();
                    }, 3000);
                }, i * 50);
            }
        },

        /**
         * Debounce Funktion
         */
        debounce: function(func, wait) {
            let timeout;
            return function(...args) {
                clearTimeout(timeout);
                timeout = setTimeout(() => func.apply(this, args), wait);
            };
        }
    };

    // DOM Ready
    $(document).ready(function() {
        TCP.init();
    });

    // Globaler Zugriff
    window.TCP = TCP;

})(jQuery);

// Konfetti CSS dynamisch hinzufügen
(function() {
    const style = document.createElement('style');
    style.textContent = `
        .tcp-confetti {
            position: fixed;
            top: -10px;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            animation: tcp-confetti-fall linear forwards;
            pointer-events: none;
            z-index: 10000;
        }
        
        @keyframes tcp-confetti-fall {
            to {
                transform: translateY(100vh) rotate(720deg);
                opacity: 0;
            }
        }
        
        .tcp-pulse {
            animation: tcp-pulse 1s infinite;
        }
        
        @keyframes tcp-pulse {
            0%, 100% {
                box-shadow: 0 0 0 0 rgba(40, 167, 69, 0.7);
            }
            50% {
                box-shadow: 0 0 0 15px rgba(40, 167, 69, 0);
            }
        }
    `;
    document.head.appendChild(style);
})();
