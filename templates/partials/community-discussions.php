<?php
/**
 * Community Discussions Tab Template
 *
 * Displays the discussions panel in course/lesson view.
 *
 * @package ThemeCoursePro
 * @since 1.3.0
 *
 * @var int $course_id Course ID.
 * @var int $lesson_id Lesson ID (optional).
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$course_id = $course_id ?? 0;
$lesson_id = $lesson_id ?? 0;
$user_id = get_current_user_id();
$can_participate = is_user_logged_in();

// Get community stats.
if ( class_exists( '\ThemeCoursePro\Community\DiscussionManager' ) ) {
    $discussion_manager = \ThemeCoursePro\Community\DiscussionManager::get_instance();
    $stats = $discussion_manager->get_course_stats( $course_id );
} else {
    $stats = array(
        'total_discussions' => 0,
        'resolved_discussions' => 0,
        'total_replies' => 0,
        'active_participants' => 0,
    );
}
?>

<div class="tcp-community" 
     data-course-id="<?php echo esc_attr( $course_id ); ?>"
     data-lesson-id="<?php echo esc_attr( $lesson_id ); ?>"
     data-nonce="<?php echo esc_attr( wp_create_nonce( 'tcp_community_nonce' ) ); ?>">
    
    <!-- Community Header -->
    <div class="tcp-community__header">
        <div class="tcp-community__title">
            <h3><?php echo TCP_Icons::get( 'message-circle', 20 ); ?> <?php esc_html_e( 'Diskussionen', 'theme-course-pro' ); ?></h3>
            <span class="tcp-community__count"><?php echo esc_html( $stats['total_discussions'] ); ?></span>
        </div>
        
        <div class="tcp-community__stats">
            <span class="tcp-stat" title="<?php esc_attr_e( 'Gelöste Fragen', 'theme-course-pro' ); ?>">
                <?php echo TCP_Icons::get( 'check-circle', 16 ); ?>
                <?php echo esc_html( $stats['resolved_discussions'] ); ?>
            </span>
            <span class="tcp-stat" title="<?php esc_attr_e( 'Antworten', 'theme-course-pro' ); ?>">
                <?php echo TCP_Icons::get( 'message-square', 16 ); ?>
                <?php echo esc_html( $stats['total_replies'] ); ?>
            </span>
            <span class="tcp-stat" title="<?php esc_attr_e( 'Teilnehmer', 'theme-course-pro' ); ?>">
                <?php echo TCP_Icons::get( 'users', 16 ); ?>
                <?php echo esc_html( $stats['active_participants'] ); ?>
            </span>
        </div>
    </div>
    
    <!-- Discussion Filters -->
    <div class="tcp-community__filters">
        <div class="tcp-filter-group">
            <select id="tcp-discussion-type" class="tcp-select">
                <option value=""><?php esc_html_e( 'Alle Typen', 'theme-course-pro' ); ?></option>
                <option value="question"><?php esc_html_e( 'Fragen', 'theme-course-pro' ); ?></option>
                <option value="discussion"><?php esc_html_e( 'Diskussionen', 'theme-course-pro' ); ?></option>
                <option value="announcement"><?php esc_html_e( 'Ankündigungen', 'theme-course-pro' ); ?></option>
            </select>
            
            <select id="tcp-discussion-status" class="tcp-select">
                <option value=""><?php esc_html_e( 'Alle Status', 'theme-course-pro' ); ?></option>
                <option value="open"><?php esc_html_e( 'Offen', 'theme-course-pro' ); ?></option>
                <option value="resolved"><?php esc_html_e( 'Gelöst', 'theme-course-pro' ); ?></option>
                <option value="closed"><?php esc_html_e( 'Geschlossen', 'theme-course-pro' ); ?></option>
            </select>
            
            <select id="tcp-discussion-sort" class="tcp-select">
                <option value="created_at-DESC"><?php esc_html_e( 'Neueste zuerst', 'theme-course-pro' ); ?></option>
                <option value="last_reply_at-DESC"><?php esc_html_e( 'Letzte Aktivität', 'theme-course-pro' ); ?></option>
                <option value="replies_count-DESC"><?php esc_html_e( 'Meiste Antworten', 'theme-course-pro' ); ?></option>
                <option value="likes_count-DESC"><?php esc_html_e( 'Meiste Likes', 'theme-course-pro' ); ?></option>
            </select>
        </div>
        
        <div class="tcp-search-group">
            <div class="tcp-search-input">
                <?php echo TCP_Icons::get( 'search', 16 ); ?>
                <input type="text" 
                       id="tcp-discussion-search" 
                       placeholder="<?php esc_attr_e( 'Diskussionen durchsuchen...', 'theme-course-pro' ); ?>" 
                       class="tcp-input">
            </div>
            
            <?php if ( $can_participate ) : ?>
            <button type="button" class="tcp-btn tcp-btn--primary" id="tcp-new-discussion-btn">
                <?php echo TCP_Icons::get( 'plus', 16 ); ?>
                <?php esc_html_e( 'Neue Diskussion', 'theme-course-pro' ); ?>
            </button>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Discussions List -->
    <div class="tcp-discussions" id="tcp-discussions-list">
        <div class="tcp-loading">
            <div class="tcp-spinner"></div>
            <span><?php esc_html_e( 'Lade Diskussionen...', 'theme-course-pro' ); ?></span>
        </div>
    </div>
    
    <!-- Pagination -->
    <div class="tcp-community__pagination" id="tcp-discussions-pagination"></div>
    
    <!-- New Discussion Modal -->
    <?php if ( $can_participate ) : ?>
    <div class="tcp-modal" id="tcp-new-discussion-modal">
        <div class="tcp-modal__overlay"></div>
        <div class="tcp-modal__content">
            <div class="tcp-modal__header">
                <h3><?php esc_html_e( 'Neue Diskussion starten', 'theme-course-pro' ); ?></h3>
                <button type="button" class="tcp-modal__close"><?php echo TCP_Icons::get( 'x', 20 ); ?></button>
            </div>
            
            <form id="tcp-new-discussion-form" class="tcp-form">
                <div class="tcp-form__group">
                    <label for="tcp-discussion-title"><?php esc_html_e( 'Titel', 'theme-course-pro' ); ?> <span class="required">*</span></label>
                    <input type="text" 
                           id="tcp-discussion-title" 
                           name="title" 
                           class="tcp-input"
                           placeholder="<?php esc_attr_e( 'Gib deiner Diskussion einen aussagekräftigen Titel...', 'theme-course-pro' ); ?>"
                           required 
                           minlength="5" 
                           maxlength="255">
                </div>
                
                <div class="tcp-form__group">
                    <label for="tcp-discussion-type-select"><?php esc_html_e( 'Typ', 'theme-course-pro' ); ?></label>
                    <div class="tcp-type-selector">
                        <label class="tcp-type-option">
                            <input type="radio" name="type" value="question" checked>
                            <span class="tcp-type-card">
                                <?php echo TCP_Icons::get( 'help-circle', 24 ); ?>
                                <span><?php esc_html_e( 'Frage', 'theme-course-pro' ); ?></span>
                            </span>
                        </label>
                        <label class="tcp-type-option">
                            <input type="radio" name="type" value="discussion">
                            <span class="tcp-type-card">
                                <?php echo TCP_Icons::get( 'message-circle', 24 ); ?>
                                <span><?php esc_html_e( 'Diskussion', 'theme-course-pro' ); ?></span>
                            </span>
                        </label>
                    </div>
                </div>
                
                <div class="tcp-form__group">
                    <label for="tcp-discussion-content"><?php esc_html_e( 'Inhalt', 'theme-course-pro' ); ?> <span class="required">*</span></label>
                    <textarea id="tcp-discussion-content" 
                              name="content" 
                              class="tcp-textarea"
                              rows="6"
                              placeholder="<?php esc_attr_e( 'Beschreibe dein Anliegen ausführlich. Du kannst @Benutzername verwenden, um andere zu erwähnen...', 'theme-course-pro' ); ?>"
                              required 
                              minlength="10"></textarea>
                    <p class="tcp-form__hint">
                        <?php esc_html_e( 'Tipp: Nutze @Benutzername um andere Teilnehmer zu erwähnen.', 'theme-course-pro' ); ?>
                    </p>
                </div>
                
                <div class="tcp-form__actions">
                    <button type="button" class="tcp-btn tcp-btn--secondary tcp-modal__close">
                        <?php esc_html_e( 'Abbrechen', 'theme-course-pro' ); ?>
                    </button>
                    <button type="submit" class="tcp-btn tcp-btn--primary">
                        <?php echo TCP_Icons::get( 'send', 16 ); ?>
                        <?php esc_html_e( 'Veröffentlichen', 'theme-course-pro' ); ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Discussion Detail View -->
    <div class="tcp-discussion-detail" id="tcp-discussion-detail" style="display: none;">
        <div class="tcp-discussion-detail__header">
            <button type="button" class="tcp-btn tcp-btn--ghost" id="tcp-back-to-list">
                <?php echo TCP_Icons::get( 'arrow-left', 16 ); ?>
                <?php esc_html_e( 'Zurück', 'theme-course-pro' ); ?>
            </button>
        </div>
        
        <div class="tcp-discussion-detail__content" id="tcp-discussion-content">
            <!-- Filled by JavaScript -->
        </div>
        
        <!-- Replies -->
        <div class="tcp-replies" id="tcp-replies-list">
            <h4 class="tcp-replies__title">
                <?php echo TCP_Icons::get( 'message-square', 18 ); ?>
                <span id="tcp-replies-count">0</span> <?php esc_html_e( 'Antworten', 'theme-course-pro' ); ?>
            </h4>
            
            <div class="tcp-replies__list" id="tcp-replies-container">
                <!-- Filled by JavaScript -->
            </div>
        </div>
        
        <!-- Reply Form -->
        <?php if ( $can_participate ) : ?>
        <div class="tcp-reply-form" id="tcp-reply-form-container">
            <div class="tcp-reply-form__avatar">
                <?php echo get_avatar( $user_id, 40 ); ?>
            </div>
            <form id="tcp-reply-form" class="tcp-form">
                <input type="hidden" id="tcp-reply-discussion-id" name="discussion_id" value="">
                <input type="hidden" id="tcp-reply-parent-id" name="parent_id" value="">
                
                <div class="tcp-form__group">
                    <textarea id="tcp-reply-content" 
                              name="content" 
                              class="tcp-textarea tcp-textarea--compact"
                              rows="3"
                              placeholder="<?php esc_attr_e( 'Schreibe eine Antwort...', 'theme-course-pro' ); ?>"
                              required 
                              minlength="5"></textarea>
                </div>
                
                <div class="tcp-form__actions tcp-form__actions--inline">
                    <button type="submit" class="tcp-btn tcp-btn--primary tcp-btn--sm">
                        <?php echo TCP_Icons::get( 'send', 14 ); ?>
                        <?php esc_html_e( 'Antworten', 'theme-course-pro' ); ?>
                    </button>
                </div>
            </form>
        </div>
        <?php else : ?>
        <div class="tcp-login-prompt">
            <p><?php esc_html_e( 'Melde dich an, um an der Diskussion teilzunehmen.', 'theme-course-pro' ); ?></p>
            <a href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>" class="tcp-btn tcp-btn--primary">
                <?php esc_html_e( 'Anmelden', 'theme-course-pro' ); ?>
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Discussion Item Template -->
<script type="text/template" id="tcp-discussion-item-template">
    <article class="tcp-discussion-item {{pinned_class}} {{status_class}}" data-id="{{id}}">
        {{#is_pinned}}
        <span class="tcp-discussion-item__pin" title="<?php esc_attr_e( 'Angepinnt', 'theme-course-pro' ); ?>">
            <?php echo TCP_Icons::get( 'pin', 14 ); ?>
        </span>
        {{/is_pinned}}
        
        <div class="tcp-discussion-item__avatar">
            <img src="{{author_avatar}}" alt="{{author_name}}">
        </div>
        
        <div class="tcp-discussion-item__content">
            <div class="tcp-discussion-item__header">
                <span class="tcp-discussion-item__type tcp-type--{{type}}">
                    {{type_icon}}
                    {{type_label}}
                </span>
                
                {{#status_badge}}
                <span class="tcp-discussion-item__status tcp-status--{{status}}">
                    {{status_label}}
                </span>
                {{/status_badge}}
            </div>
            
            <h4 class="tcp-discussion-item__title">
                <a href="#" class="tcp-discussion-link" data-id="{{id}}">{{title}}</a>
            </h4>
            
            <div class="tcp-discussion-item__meta">
                <span class="tcp-meta-author">{{author_name}}</span>
                <span class="tcp-meta-separator">·</span>
                <span class="tcp-meta-time" title="{{created_at_full}}">{{created_at_relative}}</span>
                
                {{#lesson_title}}
                <span class="tcp-meta-separator">·</span>
                <span class="tcp-meta-lesson"><?php echo TCP_Icons::get( 'book-open', 12 ); ?> {{lesson_title}}</span>
                {{/lesson_title}}
            </div>
        </div>
        
        <div class="tcp-discussion-item__stats">
            <span class="tcp-stat" title="<?php esc_attr_e( 'Antworten', 'theme-course-pro' ); ?>">
                <?php echo TCP_Icons::get( 'message-square', 14 ); ?>
                {{replies_count}}
            </span>
            <span class="tcp-stat" title="<?php esc_attr_e( 'Likes', 'theme-course-pro' ); ?>">
                <?php echo TCP_Icons::get( 'heart', 14 ); ?>
                {{likes_count}}
            </span>
            <span class="tcp-stat" title="<?php esc_attr_e( 'Aufrufe', 'theme-course-pro' ); ?>">
                <?php echo TCP_Icons::get( 'eye', 14 ); ?>
                {{views_count}}
            </span>
        </div>
        
        {{#last_reply_at}}
        <div class="tcp-discussion-item__last-reply">
            <img src="{{last_reply_author_avatar}}" alt="{{last_reply_author_name}}" class="tcp-mini-avatar">
            <span><?php esc_html_e( 'Letzte Antwort', 'theme-course-pro' ); ?></span>
            <span class="tcp-time">{{last_reply_relative}}</span>
        </div>
        {{/last_reply_at}}
    </article>
</script>

<!-- Reply Item Template -->
<script type="text/template" id="tcp-reply-item-template">
    <article class="tcp-reply-item {{best_answer_class}}" data-id="{{id}}" data-depth="{{depth}}">
        {{#is_best_answer}}
        <div class="tcp-reply-item__best-badge">
            <?php echo TCP_Icons::get( 'check-circle', 16 ); ?>
            <?php esc_html_e( 'Beste Antwort', 'theme-course-pro' ); ?>
        </div>
        {{/is_best_answer}}
        
        <div class="tcp-reply-item__avatar">
            <img src="{{author_avatar}}" alt="{{author_name}}">
        </div>
        
        <div class="tcp-reply-item__content">
            <div class="tcp-reply-item__header">
                <span class="tcp-reply-item__author">{{author_name}}</span>
                <span class="tcp-meta-separator">·</span>
                <span class="tcp-reply-item__time" title="{{created_at_full}}">{{created_at_relative}}</span>
                
                {{#is_edited}}
                <span class="tcp-reply-item__edited">(<?php esc_html_e( 'bearbeitet', 'theme-course-pro' ); ?>)</span>
                {{/is_edited}}
            </div>
            
            <div class="tcp-reply-item__body">
                {{content}}
            </div>
            
            <div class="tcp-reply-item__actions">
                <button type="button" class="tcp-action-btn tcp-like-btn {{liked_class}}" data-id="{{id}}" data-type="reply">
                    <?php echo TCP_Icons::get( 'heart', 14 ); ?>
                    <span class="tcp-like-count">{{likes_count}}</span>
                </button>
                
                {{#can_reply}}
                <button type="button" class="tcp-action-btn tcp-reply-btn" data-id="{{id}}">
                    <?php echo TCP_Icons::get( 'corner-up-left', 14 ); ?>
                    <?php esc_html_e( 'Antworten', 'theme-course-pro' ); ?>
                </button>
                {{/can_reply}}
                
                {{#can_mark_best}}
                <button type="button" class="tcp-action-btn tcp-best-answer-btn" data-id="{{id}}">
                    <?php echo TCP_Icons::get( 'check-circle', 14 ); ?>
                    <?php esc_html_e( 'Beste Antwort', 'theme-course-pro' ); ?>
                </button>
                {{/can_mark_best}}
                
                {{#can_edit}}
                <button type="button" class="tcp-action-btn tcp-edit-btn" data-id="{{id}}">
                    <?php echo TCP_Icons::get( 'edit-2', 14 ); ?>
                </button>
                {{/can_edit}}
                
                {{#can_delete}}
                <button type="button" class="tcp-action-btn tcp-delete-btn" data-id="{{id}}">
                    <?php echo TCP_Icons::get( 'trash-2', 14 ); ?>
                </button>
                {{/can_delete}}
            </div>
        </div>
        
        {{#has_children}}
        <div class="tcp-reply-item__children">
            {{children_html}}
        </div>
        {{/has_children}}
    </article>
</script>
