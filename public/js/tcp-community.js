/**
 * Community Module JavaScript
 *
 * Handles course discussions and community interactions.
 *
 * @package ThemeCoursePro
 * @since 1.3.0
 */

(function($) {
    'use strict';

    /**
     * Community Discussion Manager
     */
    const TCPCommunity = {
        // Config
        config: {
            courseId: 0,
            lessonId: 0,
            nonce: '',
            perPage: 20,
            currentPage: 1,
            currentDiscussionId: null,
            ajaxUrl: typeof tcpCommunity !== 'undefined' ? tcpCommunity.ajaxUrl : (typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php'),
        },

        // DOM elements
        $container: null,
        $discussionsList: null,
        $discussionDetail: null,
        $repliesList: null,
        $pagination: null,

        // Templates
        templates: {},

        /**
         * Initialize
         */
        init: function() {
            this.$container = $('.tcp-community');
            if (!this.$container.length) return;

            // Get config from data attributes
            this.config.courseId = this.$container.data('course-id') || 0;
            this.config.lessonId = this.$container.data('lesson-id') || 0;
            this.config.nonce = this.$container.data('nonce') || '';

            // Cache DOM elements
            this.$discussionsList = $('#tcp-discussions-list');
            this.$discussionDetail = $('#tcp-discussion-detail');
            this.$repliesList = $('#tcp-replies-container');
            this.$pagination = $('#tcp-discussions-pagination');

            // Compile templates
            this.compileTemplates();

            // Bind events
            this.bindEvents();

            // Load initial discussions
            this.loadDiscussions();
        },

        /**
         * Compile Mustache-style templates
         */
        compileTemplates: function() {
            const discussionTpl = $('#tcp-discussion-item-template').html();
            const replyTpl = $('#tcp-reply-item-template').html();

            if (discussionTpl) {
                this.templates.discussion = discussionTpl;
            }
            if (replyTpl) {
                this.templates.reply = replyTpl;
            }
        },

        /**
         * Bind events
         */
        bindEvents: function() {
            const self = this;

            // Filter changes
            this.$container.on('change', '#tcp-discussion-type, #tcp-discussion-status, #tcp-discussion-sort', function() {
                self.config.currentPage = 1;
                self.loadDiscussions();
            });

            // Search
            let searchTimeout;
            this.$container.on('input', '#tcp-discussion-search', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(function() {
                    self.config.currentPage = 1;
                    self.loadDiscussions();
                }, 300);
            });

            // New discussion button
            this.$container.on('click', '#tcp-new-discussion-btn', function() {
                $('#tcp-new-discussion-modal').addClass('tcp-modal--open');
            });

            // Close modal
            this.$container.on('click', '.tcp-modal__close, .tcp-modal__overlay', function() {
                $(this).closest('.tcp-modal').removeClass('tcp-modal--open');
            });

            // Create discussion form
            this.$container.on('submit', '#tcp-new-discussion-form', function(e) {
                e.preventDefault();
                self.createDiscussion($(this));
            });

            // View discussion
            this.$container.on('click', '.tcp-discussion-link', function(e) {
                e.preventDefault();
                const discussionId = $(this).data('id');
                self.viewDiscussion(discussionId);
            });

            // Back to list
            this.$container.on('click', '#tcp-back-to-list', function() {
                self.showList();
            });

            // Like discussion/reply
            this.$container.on('click', '.tcp-like-btn', function() {
                const $btn = $(this);
                const objectId = $btn.data('id');
                const objectType = $btn.data('type') || 'discussion';
                self.toggleLike($btn, objectId, objectType);
            });

            // Follow discussion
            this.$container.on('click', '.tcp-follow-btn', function() {
                const $btn = $(this);
                const discussionId = $btn.data('id');
                self.toggleFollow($btn, discussionId);
            });

            // Reply form
            this.$container.on('submit', '#tcp-reply-form', function(e) {
                e.preventDefault();
                self.createReply($(this));
            });

            // Reply to reply (nested)
            this.$container.on('click', '.tcp-reply-btn', function() {
                const replyId = $(this).data('id');
                self.setReplyParent(replyId);
            });

            // Mark best answer
            this.$container.on('click', '.tcp-best-answer-btn', function() {
                const replyId = $(this).data('id');
                self.markBestAnswer(replyId);
            });

            // Pagination
            this.$container.on('click', '.tcp-pagination-btn:not(:disabled)', function() {
                const page = $(this).data('page');
                self.config.currentPage = page;
                self.loadDiscussions();
            });

            // Close modal with ESC
            $(document).on('keydown', function(e) {
                if (e.key === 'Escape') {
                    $('.tcp-modal--open').removeClass('tcp-modal--open');
                }
            });
        },

        /**
         * Load discussions
         */
        loadDiscussions: function() {
            const self = this;
            const $sort = $('#tcp-discussion-sort').val() || 'created_at-DESC';
            const [orderby, order] = $sort.split('-');

            this.$discussionsList.html('<div class="tcp-loading"><div class="tcp-spinner"></div><span>Lade Diskussionen...</span></div>');

            $.ajax({
                url: this.config.ajaxUrl,
                method: 'GET',
                data: {
                    action: 'tcp_get_discussions',
                    course_id: this.config.courseId,
                    lesson_id: this.config.lessonId,
                    type: $('#tcp-discussion-type').val() || null,
                    status: $('#tcp-discussion-status').val() || null,
                    search: $('#tcp-discussion-search').val() || '',
                    orderby: orderby,
                    order: order,
                    limit: this.config.perPage,
                    offset: (this.config.currentPage - 1) * this.config.perPage,
                },
                success: function(response) {
                    if (response.success) {
                        self.renderDiscussions(response.data);
                    } else {
                        self.showError(response.data?.message || 'Fehler beim Laden.');
                    }
                },
                error: function() {
                    self.showError('Verbindungsfehler. Bitte versuche es erneut.');
                }
            });
        },

        /**
         * Render discussions list
         */
        renderDiscussions: function(data) {
            const discussions = data.discussions || [];
            
            if (discussions.length === 0) {
                this.$discussionsList.html(`
                    <div class="tcp-empty">
                        <div class="tcp-empty__icon">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                        </div>
                        <h4 class="tcp-empty__title">Noch keine Diskussionen</h4>
                        <p class="tcp-empty__text">Sei der Erste, der eine Diskussion startet!</p>
                    </div>
                `);
                this.$pagination.empty();
                return;
            }

            let html = '';
            discussions.forEach(discussion => {
                html += this.renderDiscussionItem(discussion);
            });
            
            this.$discussionsList.html(html);
            this.renderPagination(data.total, data.pages);
        },

        /**
         * Render single discussion item
         */
        renderDiscussionItem: function(discussion) {
            const typeIcons = {
                question: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>',
                discussion: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg>',
                announcement: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 17H2a3 3 0 0 0 3-3V9a7 7 0 0 1 14 0v5a3 3 0 0 0 3 3zm-8.27 4a2 2 0 0 1-3.46 0"></path></svg>'
            };
            
            const typeLabels = {
                question: 'Frage',
                discussion: 'Diskussion',
                announcement: 'Ankündigung'
            };
            
            const statusLabels = {
                resolved: 'Gelöst',
                closed: 'Geschlossen'
            };

            let template = this.templates.discussion || '';
            
            // Replace placeholders
            const replacements = {
                '{{id}}': discussion.id,
                '{{title}}': this.escapeHtml(discussion.title),
                '{{author_name}}': this.escapeHtml(discussion.author_name),
                '{{author_avatar}}': discussion.author_avatar,
                '{{type}}': discussion.type,
                '{{type_icon}}': typeIcons[discussion.type] || '',
                '{{type_label}}': typeLabels[discussion.type] || discussion.type,
                '{{status}}': discussion.status,
                '{{status_label}}': statusLabels[discussion.status] || '',
                '{{replies_count}}': discussion.replies_count || 0,
                '{{likes_count}}': discussion.likes_count || 0,
                '{{views_count}}': discussion.views_count || 0,
                '{{created_at_relative}}': this.timeAgo(discussion.created_at),
                '{{created_at_full}}': discussion.created_at,
                '{{pinned_class}}': discussion.is_pinned == 1 ? 'tcp-discussion-item--pinned' : '',
                '{{status_class}}': discussion.status === 'resolved' ? 'tcp-discussion-item--resolved' : '',
                '{{lesson_title}}': discussion.lesson_title || '',
                '{{last_reply_at}}': discussion.last_reply_at || '',
                '{{last_reply_relative}}': discussion.last_reply_at ? this.timeAgo(discussion.last_reply_at) : '',
                '{{last_reply_author_name}}': discussion.last_reply_author_name || '',
                '{{last_reply_author_avatar}}': discussion.last_reply_author_avatar || '',
            };

            Object.keys(replacements).forEach(key => {
                template = template.split(key).join(replacements[key]);
            });

            // Handle conditionals
            template = this.handleConditionals(template, {
                is_pinned: discussion.is_pinned == 1,
                status_badge: discussion.status === 'resolved' || discussion.status === 'closed',
                lesson_title: !!discussion.lesson_title,
                last_reply_at: !!discussion.last_reply_at,
            });

            return template;
        },

        /**
         * Handle Mustache-style conditionals
         */
        handleConditionals: function(template, conditions) {
            Object.keys(conditions).forEach(key => {
                const regex = new RegExp(`\\{\\{#${key}\\}\\}([\\s\\S]*?)\\{\\{\\/${key}\\}\\}`, 'g');
                template = template.replace(regex, conditions[key] ? '$1' : '');
            });
            return template;
        },

        /**
         * Render pagination
         */
        renderPagination: function(total, pages) {
            if (pages <= 1) {
                this.$pagination.empty();
                return;
            }

            let html = '';
            
            // Previous
            html += `<button class="tcp-pagination-btn" data-page="${this.config.currentPage - 1}" ${this.config.currentPage === 1 ? 'disabled' : ''}>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"></polyline></svg>
            </button>`;

            // Page numbers
            for (let i = 1; i <= pages; i++) {
                if (i === 1 || i === pages || (i >= this.config.currentPage - 2 && i <= this.config.currentPage + 2)) {
                    html += `<button class="tcp-pagination-btn ${i === this.config.currentPage ? 'tcp-active' : ''}" data-page="${i}">${i}</button>`;
                } else if (i === this.config.currentPage - 3 || i === this.config.currentPage + 3) {
                    html += '<span class="tcp-pagination-dots">...</span>';
                }
            }

            // Next
            html += `<button class="tcp-pagination-btn" data-page="${this.config.currentPage + 1}" ${this.config.currentPage === pages ? 'disabled' : ''}>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"></polyline></svg>
            </button>`;

            this.$pagination.html(html);
        },

        /**
         * Create new discussion
         */
        createDiscussion: function($form) {
            const self = this;
            const $btn = $form.find('button[type="submit"]');
            const originalText = $btn.html();

            $btn.prop('disabled', true).html('<div class="tcp-spinner" style="width:16px;height:16px;"></div> Wird erstellt...');

            $.ajax({
                url: this.config.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'tcp_create_discussion',
                    nonce: this.config.nonce,
                    course_id: this.config.courseId,
                    lesson_id: this.config.lessonId,
                    title: $form.find('[name="title"]').val(),
                    content: $form.find('[name="content"]').val(),
                    type: $form.find('[name="type"]:checked').val(),
                },
                success: function(response) {
                    if (response.success) {
                        $form[0].reset();
                        $('#tcp-new-discussion-modal').removeClass('tcp-modal--open');
                        self.loadDiscussions();
                        self.showNotice('Diskussion erfolgreich erstellt!', 'success');
                    } else {
                        self.showNotice(response.data?.message || 'Fehler beim Erstellen.', 'error');
                    }
                },
                error: function() {
                    self.showNotice('Verbindungsfehler.', 'error');
                },
                complete: function() {
                    $btn.prop('disabled', false).html(originalText);
                }
            });
        },

        /**
         * View discussion detail
         */
        viewDiscussion: function(discussionId) {
            const self = this;
            this.config.currentDiscussionId = discussionId;

            // Show loading
            this.$discussionsList.hide();
            this.$pagination.hide();
            this.$discussionDetail.show();
            $('#tcp-discussion-content').html('<div class="tcp-loading"><div class="tcp-spinner"></div></div>');

            $.ajax({
                url: this.config.ajaxUrl,
                method: 'GET',
                data: {
                    action: 'tcp_get_discussion',
                    discussion_id: discussionId,
                },
                success: function(response) {
                    if (response.success) {
                        self.renderDiscussionDetail(response.data.discussion);
                        self.loadReplies(discussionId);
                    } else {
                        self.showError(response.data?.message || 'Fehler beim Laden.');
                    }
                },
                error: function() {
                    self.showError('Verbindungsfehler.');
                }
            });
        },

        /**
         * Render discussion detail
         */
        renderDiscussionDetail: function(discussion) {
            const statusBadges = {
                resolved: '<span class="tcp-discussion-item__status tcp-status--resolved">✓ Gelöst</span>',
                closed: '<span class="tcp-discussion-item__status tcp-status--closed">Geschlossen</span>'
            };

            const html = `
                <div class="tcp-discussion-full">
                    <div class="tcp-discussion-full__header">
                        <div class="tcp-discussion-full__avatar">
                            <img src="${discussion.author_avatar}" alt="${this.escapeHtml(discussion.author_name)}">
                        </div>
                        <div class="tcp-discussion-full__info">
                            <h2 class="tcp-discussion-full__title">${this.escapeHtml(discussion.title)}</h2>
                            <div class="tcp-discussion-full__meta">
                                <span class="tcp-discussion-item__type tcp-type--${discussion.type}">${this.getTypeLabel(discussion.type)}</span>
                                ${statusBadges[discussion.status] || ''}
                                <span class="tcp-meta-separator">·</span>
                                <span>${this.escapeHtml(discussion.author_name)}</span>
                                <span class="tcp-meta-separator">·</span>
                                <span title="${discussion.created_at}">${this.timeAgo(discussion.created_at)}</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="tcp-discussion-full__body">
                        ${this.formatContent(discussion.content)}
                    </div>
                    
                    <div class="tcp-discussion-full__actions">
                        <button type="button" class="tcp-action-btn tcp-like-btn ${discussion.user_liked ? 'tcp-liked' : ''}" data-id="${discussion.id}" data-type="discussion">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="${discussion.user_liked ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2">
                                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                            </svg>
                            <span class="tcp-like-count">${discussion.likes_count}</span>
                        </button>
                        
                        <button type="button" class="tcp-action-btn tcp-follow-btn ${discussion.user_following ? 'tcp-following' : ''}" data-id="${discussion.id}">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                            </svg>
                            ${discussion.user_following ? 'Folge ich' : 'Folgen'}
                        </button>
                        
                        <span class="tcp-action-btn" style="cursor: default;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            ${discussion.views_count} Aufrufe
                        </span>
                    </div>
                </div>
            `;

            $('#tcp-discussion-content').html(html);
            $('#tcp-reply-discussion-id').val(discussion.id);
            $('#tcp-reply-parent-id').val('');
        },

        /**
         * Load replies
         */
        loadReplies: function(discussionId) {
            const self = this;

            $.ajax({
                url: this.config.ajaxUrl,
                method: 'GET',
                data: {
                    action: 'tcp_get_replies',
                    discussion_id: discussionId,
                },
                success: function(response) {
                    if (response.success) {
                        self.renderReplies(response.data.replies);
                        $('#tcp-replies-count').text(response.data.total);
                    }
                }
            });
        },

        /**
         * Render replies
         */
        renderReplies: function(replies) {
            if (!replies || replies.length === 0) {
                this.$repliesList.html('<p class="tcp-empty__text" style="padding: 1rem; text-align: center;">Noch keine Antworten. Sei der Erste!</p>');
                return;
            }

            let html = '';
            replies.forEach(reply => {
                html += this.renderReplyItem(reply);
            });
            
            this.$repliesList.html(html);
        },

        /**
         * Render single reply
         */
        renderReplyItem: function(reply, depth = 0) {
            const isEdited = reply.updated_at !== reply.created_at;
            
            let html = `
                <article class="tcp-reply-item ${reply.is_best_answer == 1 ? 'tcp-reply-item--best' : ''}" data-id="${reply.id}" data-depth="${depth}">
                    ${reply.is_best_answer == 1 ? `
                    <div class="tcp-reply-item__best-badge">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                        </svg>
                        Beste Antwort
                    </div>
                    ` : ''}
                    
                    <div class="tcp-reply-item__avatar">
                        <img src="${reply.author_avatar}" alt="${this.escapeHtml(reply.author_name)}">
                    </div>
                    
                    <div class="tcp-reply-item__content">
                        <div class="tcp-reply-item__header">
                            <span class="tcp-reply-item__author">${this.escapeHtml(reply.author_name)}</span>
                            <span class="tcp-meta-separator">·</span>
                            <span class="tcp-reply-item__time" title="${reply.created_at}">${this.timeAgo(reply.created_at)}</span>
                            ${isEdited ? '<span class="tcp-reply-item__edited">(bearbeitet)</span>' : ''}
                        </div>
                        
                        <div class="tcp-reply-item__body">
                            ${this.formatContent(reply.content)}
                        </div>
                        
                        <div class="tcp-reply-item__actions">
                            <button type="button" class="tcp-action-btn tcp-like-btn ${reply.user_liked ? 'tcp-liked' : ''}" data-id="${reply.id}" data-type="reply">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="${reply.user_liked ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2">
                                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                                </svg>
                                <span class="tcp-like-count">${reply.likes_count}</span>
                            </button>
                            
                            ${depth < 2 ? `
                            <button type="button" class="tcp-action-btn tcp-reply-btn" data-id="${reply.id}">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="9 14 4 9 9 4"></polyline>
                                    <path d="M20 20v-7a4 4 0 0 0-4-4H4"></path>
                                </svg>
                                Antworten
                            </button>
                            ` : ''}
                            
                            <button type="button" class="tcp-action-btn tcp-best-answer-btn" data-id="${reply.id}">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                                </svg>
                                Beste Antwort
                            </button>
                        </div>
                    </div>
            `;

            // Render nested children
            if (reply.children && reply.children.length > 0) {
                html += '<div class="tcp-reply-item__children">';
                reply.children.forEach(child => {
                    html += this.renderReplyItem(child, depth + 1);
                });
                html += '</div>';
            }

            html += '</article>';
            return html;
        },

        /**
         * Create reply
         */
        createReply: function($form) {
            const self = this;
            const $btn = $form.find('button[type="submit"]');
            const originalText = $btn.html();
            const content = $form.find('[name="content"]').val();

            if (!content || content.trim().length < 5) {
                this.showNotice('Bitte mindestens 5 Zeichen eingeben.', 'error');
                return;
            }

            $btn.prop('disabled', true).html('<div class="tcp-spinner" style="width:14px;height:14px;"></div>');

            $.ajax({
                url: this.config.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'tcp_create_reply',
                    nonce: this.config.nonce,
                    discussion_id: $('#tcp-reply-discussion-id').val(),
                    parent_id: $('#tcp-reply-parent-id').val() || null,
                    content: content,
                },
                success: function(response) {
                    if (response.success) {
                        $form.find('[name="content"]').val('');
                        $('#tcp-reply-parent-id').val('');
                        self.loadReplies(self.config.currentDiscussionId);
                        self.showNotice('Antwort veröffentlicht!', 'success');
                    } else {
                        self.showNotice(response.data?.message || 'Fehler beim Senden.', 'error');
                    }
                },
                error: function() {
                    self.showNotice('Verbindungsfehler.', 'error');
                },
                complete: function() {
                    $btn.prop('disabled', false).html(originalText);
                }
            });
        },

        /**
         * Set parent for nested reply
         */
        setReplyParent: function(replyId) {
            $('#tcp-reply-parent-id').val(replyId);
            $('#tcp-reply-content').focus().attr('placeholder', 'Antwort auf diesen Kommentar...');
            
            // Scroll to form
            $('html, body').animate({
                scrollTop: $('#tcp-reply-form-container').offset().top - 100
            }, 300);
        },

        /**
         * Toggle like
         */
        toggleLike: function($btn, objectId, objectType) {
            const self = this;

            $.ajax({
                url: this.config.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'tcp_toggle_discussion_like',
                    nonce: this.config.nonce,
                    object_id: objectId,
                    object_type: objectType,
                },
                success: function(response) {
                    if (response.success) {
                        $btn.toggleClass('tcp-liked', response.data.liked);
                        $btn.find('.tcp-like-count').text(response.data.count);
                        
                        // Update heart fill
                        const $svg = $btn.find('svg');
                        $svg.attr('fill', response.data.liked ? 'currentColor' : 'none');
                    }
                }
            });
        },

        /**
         * Toggle follow
         */
        toggleFollow: function($btn, discussionId) {
            const self = this;

            $.ajax({
                url: this.config.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'tcp_toggle_discussion_follow',
                    nonce: this.config.nonce,
                    discussion_id: discussionId,
                },
                success: function(response) {
                    if (response.success) {
                        $btn.toggleClass('tcp-following', response.data.following);
                        $btn.html(`
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                            </svg>
                            ${response.data.following ? 'Folge ich' : 'Folgen'}
                        `);
                    }
                }
            });
        },

        /**
         * Mark best answer
         */
        markBestAnswer: function(replyId) {
            const self = this;

            $.ajax({
                url: this.config.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'tcp_mark_best_answer',
                    nonce: this.config.nonce,
                    reply_id: replyId,
                },
                success: function(response) {
                    if (response.success) {
                        self.loadReplies(self.config.currentDiscussionId);
                        self.showNotice('Beste Antwort markiert!', 'success');
                    } else {
                        self.showNotice(response.data?.message || 'Fehler.', 'error');
                    }
                }
            });
        },

        /**
         * Show list view
         */
        showList: function() {
            this.$discussionDetail.hide();
            this.$discussionsList.show();
            this.$pagination.show();
            this.config.currentDiscussionId = null;
        },

        /**
         * Show error
         */
        showError: function(message) {
            this.$discussionsList.html(`
                <div class="tcp-empty">
                    <div class="tcp-empty__icon">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </div>
                    <h4 class="tcp-empty__title">Fehler</h4>
                    <p class="tcp-empty__text">${this.escapeHtml(message)}</p>
                </div>
            `);
        },

        /**
         * Show notice
         */
        showNotice: function(message, type) {
            // Use WordPress notices or custom notification
            if (typeof window.tcpAnnounce === 'function') {
                window.tcpAnnounce(message, type === 'error');
            } else {
                alert(message);
            }
        },

        /**
         * Format content with mentions
         */
        formatContent: function(content) {
            // Convert @mentions to links
            content = content.replace(/@([a-zA-Z0-9_]+)/g, '<span class="tcp-mention">@$1</span>');
            
            // Convert URLs to links
            content = content.replace(/(https?:\/\/[^\s]+)/g, '<a href="$1" target="_blank" rel="noopener">$1</a>');
            
            // Convert newlines to paragraphs
            content = '<p>' + content.replace(/\n\n/g, '</p><p>').replace(/\n/g, '<br>') + '</p>';
            
            return content;
        },

        /**
         * Get type label
         */
        getTypeLabel: function(type) {
            const labels = {
                question: 'Frage',
                discussion: 'Diskussion',
                announcement: 'Ankündigung'
            };
            return labels[type] || type;
        },

        /**
         * Time ago helper
         */
        timeAgo: function(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const diff = Math.floor((now - date) / 1000);

            if (diff < 60) return 'gerade eben';
            if (diff < 3600) return Math.floor(diff / 60) + ' Min.';
            if (diff < 86400) return Math.floor(diff / 3600) + ' Std.';
            if (diff < 604800) return Math.floor(diff / 86400) + ' Tage';
            if (diff < 2592000) return Math.floor(diff / 604800) + ' Wochen';
            
            return date.toLocaleDateString('de-DE', {
                day: 'numeric',
                month: 'short',
                year: date.getFullYear() !== now.getFullYear() ? 'numeric' : undefined
            });
        },

        /**
         * Escape HTML
         */
        escapeHtml: function(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    };

    // Initialize on DOM ready
    $(document).ready(function() {
        TCPCommunity.init();
    });

    // Expose for external access
    window.TCPCommunity = TCPCommunity;

})(jQuery);
