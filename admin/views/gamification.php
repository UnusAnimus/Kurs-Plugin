<?php
/**
 * Gamification-Übersicht
 *
 * Moderne Admin-Ansicht für Badges, Punkte und Leaderboard
 *
 * @package ThemeCoursePro
 * @since 1.2.0
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

global $wpdb;

$active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'badges';

// Hole Badges
$badges = $wpdb->get_results(
    "SELECT * FROM {$wpdb->prefix}tcp_badges ORDER BY name ASC"
);

// Stats für Overview
$total_badges = count( $badges ) + 5; // 5 Standard + Custom
$total_points_awarded = (int) $wpdb->get_var( "SELECT SUM(points) FROM {$wpdb->prefix}tcp_points" );
$active_learners = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT user_id) FROM {$wpdb->prefix}tcp_points WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)" );
?>

<div class="tcp-gamification-page tcp-admin-wrap">
    
    <!-- Stats Overview -->
    <div class="tcp-gamification-stats">
        <div class="tcp-mini-stat">
            <div class="tcp-mini-stat__icon tcp-mini-stat__icon--purple">
                <?php echo TCP_Icons::get( 'award', 20 ); ?>
            </div>
            <div class="tcp-mini-stat__content">
                <span class="tcp-mini-stat__value"><?php echo esc_html( $total_badges ); ?></span>
                <span class="tcp-mini-stat__label"><?php esc_html_e( 'Badges', 'theme-course-pro' ); ?></span>
            </div>
        </div>
        <div class="tcp-mini-stat">
            <div class="tcp-mini-stat__icon tcp-mini-stat__icon--yellow">
                <?php echo TCP_Icons::get( 'star', 20 ); ?>
            </div>
            <div class="tcp-mini-stat__content">
                <span class="tcp-mini-stat__value"><?php echo number_format( $total_points_awarded, 0, ',', '.' ); ?></span>
                <span class="tcp-mini-stat__label"><?php esc_html_e( 'Punkte vergeben', 'theme-course-pro' ); ?></span>
            </div>
        </div>
        <div class="tcp-mini-stat">
            <div class="tcp-mini-stat__icon tcp-mini-stat__icon--green">
                <?php echo TCP_Icons::get( 'users', 20 ); ?>
            </div>
            <div class="tcp-mini-stat__content">
                <span class="tcp-mini-stat__value"><?php echo esc_html( $active_learners ); ?></span>
                <span class="tcp-mini-stat__label"><?php esc_html_e( 'Aktive (30 Tage)', 'theme-course-pro' ); ?></span>
            </div>
        </div>
    </div>
    
    <!-- Tabs -->
    <nav class="nav-tab-wrapper tcp-nav-tabs tcp-gamification-tabs">
        <a href="?page=tcp-gamification&tab=badges" class="nav-tab <?php echo $active_tab === 'badges' ? 'nav-tab-active' : ''; ?>">
            <?php echo TCP_Icons::get( 'award', 18 ); ?>
            <span><?php esc_html_e( 'Badges', 'theme-course-pro' ); ?></span>
        </a>
        <a href="?page=tcp-gamification&tab=points" class="nav-tab <?php echo $active_tab === 'points' ? 'nav-tab-active' : ''; ?>">
            <?php echo TCP_Icons::get( 'star', 18 ); ?>
            <span><?php esc_html_e( 'Punkte', 'theme-course-pro' ); ?></span>
        </a>
        <a href="?page=tcp-gamification&tab=leaderboard" class="nav-tab <?php echo $active_tab === 'leaderboard' ? 'nav-tab-active' : ''; ?>">
            <?php echo TCP_Icons::get( 'trophy', 18 ); ?>
            <span><?php esc_html_e( 'Leaderboard', 'theme-course-pro' ); ?></span>
        </a>
    </nav>
    
    <?php if ( $active_tab === 'badges' ) : ?>
        <!-- Badges Section -->
        <div class="tcp-tab-content tcp-badges-section">
            <div class="tcp-section-header">
                <div class="tcp-section-header__text">
                    <h3 class="tcp-section-header__title"><?php esc_html_e( 'Verfügbare Badges', 'theme-course-pro' ); ?></h3>
                    <p class="tcp-section-header__desc"><?php esc_html_e( 'Erstelle Badges die Schüler für Leistungen erhalten können.', 'theme-course-pro' ); ?></p>
                </div>
                <button type="button" class="button button-primary tcp-add-badge-btn">
                    <?php echo TCP_Icons::get( 'plus', 16 ); ?>
                    <?php esc_html_e( 'Neues Badge', 'theme-course-pro' ); ?>
                </button>
            </div>
            
            <div class="tcp-badges-grid">
                <!-- Standard Badges -->
                <div class="tcp-badge-card">
                    <div class="tcp-badge-card__icon tcp-badge-card__icon--gradient-blue">
                        <?php echo TCP_Icons::get( 'target', 32 ); ?>
                    </div>
                    <div class="tcp-badge-card__content">
                        <h4 class="tcp-badge-card__title"><?php esc_html_e( 'Erster Kurs', 'theme-course-pro' ); ?></h4>
                        <p class="tcp-badge-card__desc"><?php esc_html_e( 'Ersten Kurs abgeschlossen', 'theme-course-pro' ); ?></p>
                    </div>
                    <span class="tcp-badge-card__tag"><?php esc_html_e( 'Standard', 'theme-course-pro' ); ?></span>
                </div>
                
                <div class="tcp-badge-card">
                    <div class="tcp-badge-card__icon tcp-badge-card__icon--gradient-purple">
                        <?php echo TCP_Icons::get( 'book', 32 ); ?>
                    </div>
                    <div class="tcp-badge-card__content">
                        <h4 class="tcp-badge-card__title"><?php esc_html_e( 'Bücherwurm', 'theme-course-pro' ); ?></h4>
                        <p class="tcp-badge-card__desc"><?php esc_html_e( '5 Kurse abgeschlossen', 'theme-course-pro' ); ?></p>
                    </div>
                    <span class="tcp-badge-card__tag"><?php esc_html_e( 'Standard', 'theme-course-pro' ); ?></span>
                </div>
                
                <div class="tcp-badge-card">
                    <div class="tcp-badge-card__icon tcp-badge-card__icon--gradient-orange">
                        <?php echo TCP_Icons::get( 'zap', 32 ); ?>
                    </div>
                    <div class="tcp-badge-card__content">
                        <h4 class="tcp-badge-card__title"><?php esc_html_e( '7-Tage-Streak', 'theme-course-pro' ); ?></h4>
                        <p class="tcp-badge-card__desc"><?php esc_html_e( '7 Tage am Stück gelernt', 'theme-course-pro' ); ?></p>
                    </div>
                    <span class="tcp-badge-card__tag"><?php esc_html_e( 'Standard', 'theme-course-pro' ); ?></span>
                </div>
                
                <div class="tcp-badge-card">
                    <div class="tcp-badge-card__icon tcp-badge-card__icon--gradient-green">
                        <?php echo TCP_Icons::get( 'check-circle', 32 ); ?>
                    </div>
                    <div class="tcp-badge-card__content">
                        <h4 class="tcp-badge-card__title"><?php esc_html_e( 'Perfekt!', 'theme-course-pro' ); ?></h4>
                        <p class="tcp-badge-card__desc"><?php esc_html_e( 'Quiz mit 100% bestanden', 'theme-course-pro' ); ?></p>
                    </div>
                    <span class="tcp-badge-card__tag"><?php esc_html_e( 'Standard', 'theme-course-pro' ); ?></span>
                </div>
                
                <div class="tcp-badge-card">
                    <div class="tcp-badge-card__icon tcp-badge-card__icon--gradient-yellow">
                        <?php echo TCP_Icons::get( 'star', 32 ); ?>
                    </div>
                    <div class="tcp-badge-card__content">
                        <h4 class="tcp-badge-card__title"><?php esc_html_e( 'Experte', 'theme-course-pro' ); ?></h4>
                        <p class="tcp-badge-card__desc"><?php esc_html_e( '10 Kurse abgeschlossen', 'theme-course-pro' ); ?></p>
                    </div>
                    <span class="tcp-badge-card__tag"><?php esc_html_e( 'Standard', 'theme-course-pro' ); ?></span>
                </div>
                
                <!-- Streak Badges -->
                <div class="tcp-badge-card">
                    <div class="tcp-badge-card__icon tcp-badge-card__icon--gradient-red">
                        <?php echo TCP_Icons::get( 'zap', 32 ); ?>
                    </div>
                    <div class="tcp-badge-card__content">
                        <h4 class="tcp-badge-card__title"><?php esc_html_e( '30-Tage-Streak', 'theme-course-pro' ); ?></h4>
                        <p class="tcp-badge-card__desc"><?php esc_html_e( '30 Tage am Stück gelernt', 'theme-course-pro' ); ?></p>
                    </div>
                    <span class="tcp-badge-card__tag"><?php esc_html_e( 'Standard', 'theme-course-pro' ); ?></span>
                </div>
                
                <div class="tcp-badge-card">
                    <div class="tcp-badge-card__icon tcp-badge-card__icon--gradient-teal">
                        <?php echo TCP_Icons::get( 'users', 32 ); ?>
                    </div>
                    <div class="tcp-badge-card__content">
                        <h4 class="tcp-badge-card__title"><?php esc_html_e( '10 Lernende', 'theme-course-pro' ); ?></h4>
                        <p class="tcp-badge-card__desc"><?php esc_html_e( 'Kurs abgeschlossen', 'theme-course-pro' ); ?></p>
                    </div>
                    <span class="tcp-badge-card__tag"><?php esc_html_e( 'Standard', 'theme-course-pro' ); ?></span>
                </div>
                
                <div class="tcp-badge-card">
                    <div class="tcp-badge-card__icon tcp-badge-card__icon--gradient-pink">
                        <?php echo TCP_Icons::get( 'edit', 32 ); ?>
                    </div>
                    <div class="tcp-badge-card__content">
                        <h4 class="tcp-badge-card__title"><?php esc_html_e( 'Erste Lektion', 'theme-course-pro' ); ?></h4>
                        <p class="tcp-badge-card__desc"><?php esc_html_e( 'Erste Lektion abgeschlossen', 'theme-course-pro' ); ?></p>
                    </div>
                    <span class="tcp-badge-card__tag"><?php esc_html_e( 'Standard', 'theme-course-pro' ); ?></span>
                </div>
                
                <div class="tcp-badge-card">
                    <div class="tcp-badge-card__icon tcp-badge-card__icon--gradient-indigo">
                        <?php echo TCP_Icons::get( 'award', 32 ); ?>
                    </div>
                    <div class="tcp-badge-card__content">
                        <h4 class="tcp-badge-card__title"><?php esc_html_e( 'Erster Kurs', 'theme-course-pro' ); ?></h4>
                        <p class="tcp-badge-card__desc"><?php esc_html_e( 'Ersten Kurs abgeschlossen', 'theme-course-pro' ); ?></p>
                    </div>
                    <span class="tcp-badge-card__tag"><?php esc_html_e( 'Standard', 'theme-course-pro' ); ?></span>
                </div>
                
                <div class="tcp-badge-card">
                    <div class="tcp-badge-card__icon tcp-badge-card__icon--gradient-cyan">
                        <?php echo TCP_Icons::get( 'file-text', 32 ); ?>
                    </div>
                    <div class="tcp-badge-card__content">
                        <h4 class="tcp-badge-card__title"><?php esc_html_e( 'Notizmeister', 'theme-course-pro' ); ?></h4>
                        <p class="tcp-badge-card__desc"><?php esc_html_e( '50 Notizen erstellt', 'theme-course-pro' ); ?></p>
                    </div>
                    <span class="tcp-badge-card__tag"><?php esc_html_e( 'Standard', 'theme-course-pro' ); ?></span>
                </div>
                
                <div class="tcp-badge-card">
                    <div class="tcp-badge-card__icon tcp-badge-card__icon--gradient-emerald">
                        <?php echo TCP_Icons::get( 'check-circle', 32 ); ?>
                    </div>
                    <div class="tcp-badge-card__content">
                        <h4 class="tcp-badge-card__title"><?php esc_html_e( 'Perfektionist', 'theme-course-pro' ); ?></h4>
                        <p class="tcp-badge-card__desc"><?php esc_html_e( 'Quiz mit 100% bestanden', 'theme-course-pro' ); ?></p>
                    </div>
                    <span class="tcp-badge-card__tag"><?php esc_html_e( 'Standard', 'theme-course-pro' ); ?></span>
                </div>
                
                <div class="tcp-badge-card">
                    <div class="tcp-badge-card__icon tcp-badge-card__icon--gradient-amber">
                        <?php echo TCP_Icons::get( 'trophy', 32 ); ?>
                    </div>
                    <div class="tcp-badge-card__content">
                        <h4 class="tcp-badge-card__title"><?php esc_html_e( 'Quiz Meister', 'theme-course-pro' ); ?></h4>
                        <p class="tcp-badge-card__desc"><?php esc_html_e( '10 Quizze bestanden', 'theme-course-pro' ); ?></p>
                    </div>
                    <span class="tcp-badge-card__tag"><?php esc_html_e( 'Standard', 'theme-course-pro' ); ?></span>
                </div>
                
                <!-- Custom Badges -->
                <?php foreach ( $badges as $badge ) : ?>
                    <div class="tcp-badge-card tcp-badge-card--custom">
                        <div class="tcp-badge-card__icon">
                            <?php if ( $badge->image_url ) : ?>
                                <img src="<?php echo esc_url( $badge->image_url ); ?>" alt="" class="tcp-badge-card__img">
                            <?php else : ?>
                                <?php echo TCP_Icons::get( 'award', 32 ); ?>
                            <?php endif; ?>
                        </div>
                        <div class="tcp-badge-card__content">
                            <h4 class="tcp-badge-card__title"><?php echo esc_html( $badge->name ); ?></h4>
                            <p class="tcp-badge-card__desc"><?php echo esc_html( $badge->description ); ?></p>
                        </div>
                        <span class="tcp-badge-card__tag tcp-badge-card__tag--custom"><?php esc_html_e( 'Custom', 'theme-course-pro' ); ?></span>
                        <div class="tcp-badge-card__actions">
                            <button type="button" class="tcp-badge-card__btn" data-tooltip="<?php esc_attr_e( 'Bearbeiten', 'theme-course-pro' ); ?>">
                                <?php echo TCP_Icons::get( 'edit', 14 ); ?>
                            </button>
                            <button type="button" class="tcp-badge-card__btn tcp-badge-card__btn--danger" data-tooltip="<?php esc_attr_e( 'Löschen', 'theme-course-pro' ); ?>" data-tooltip-type="warning">
                                <?php echo TCP_Icons::get( 'trash', 14 ); ?>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <!-- Add Badge Card -->
                <button type="button" class="tcp-badge-card tcp-badge-card--add">
                    <div class="tcp-badge-card__icon tcp-badge-card__icon--muted">
                        <?php echo TCP_Icons::get( 'plus', 32 ); ?>
                    </div>
                    <div class="tcp-badge-card__content">
                        <h4 class="tcp-badge-card__title tcp-badge-card__title--muted"><?php esc_html_e( 'Badge hinzufügen', 'theme-course-pro' ); ?></h4>
                    </div>
                </button>
            </div>
        </div>
        
    <?php elseif ( $active_tab === 'points' ) : ?>
        <!-- Punkte-System -->
        <div class="tcp-tab-content tcp-points-section">
            <div class="tcp-section-header">
                <div class="tcp-section-header__text">
                    <h3 class="tcp-section-header__title"><?php esc_html_e( 'Punkte-Einstellungen', 'theme-course-pro' ); ?></h3>
                    <p class="tcp-section-header__desc"><?php esc_html_e( 'Konfiguriere wie viele Punkte für verschiedene Aktionen vergeben werden.', 'theme-course-pro' ); ?></p>
                </div>
            </div>
            
            <form method="post" action="options.php" class="tcp-points-form">
                <?php 
                settings_fields( 'tcp_gamification_settings' );
                $options = get_option( 'tcp_gamification', array() );
                ?>
                
                <!-- Gamification Toggle -->
                <div class="tcp-toggle-card">
                    <div class="tcp-toggle-card__content">
                        <div class="tcp-toggle-card__icon">
                            <?php echo TCP_Icons::get( 'zap', 24 ); ?>
                        </div>
                        <div class="tcp-toggle-card__text">
                            <h4><?php esc_html_e( 'Gamification aktivieren', 'theme-course-pro' ); ?></h4>
                            <p><?php esc_html_e( 'Punkte, Badges und Ranglisten für mehr Engagement', 'theme-course-pro' ); ?></p>
                        </div>
                    </div>
                    <label class="tcp-switch">
                        <input type="checkbox" name="tcp_gamification[enabled]" value="1" <?php checked( ! empty( $options['enabled'] ) ); ?>>
                        <span class="tcp-switch__slider"></span>
                    </label>
                </div>
                
                <!-- Points Grid -->
                <div class="tcp-points-grid">
                    <!-- Lektionen & Kurse -->
                    <div class="tcp-points-category">
                        <h4 class="tcp-points-category__title">
                            <?php echo TCP_Icons::get( 'book', 18 ); ?>
                            <?php esc_html_e( 'Lektionen & Kurse', 'theme-course-pro' ); ?>
                        </h4>
                        
                        <div class="tcp-point-item">
                            <label class="tcp-point-item__label">
                                <?php esc_html_e( 'Lektion abgeschlossen', 'theme-course-pro' ); ?>
                                <span class="tcp-help-icon" data-tooltip="<?php esc_attr_e( 'Punkte für jede abgeschlossene Lektion', 'theme-course-pro' ); ?>"></span>
                            </label>
                            <div class="tcp-point-item__input">
                                <input type="number" name="tcp_gamification[points_lesson_complete]" value="<?php echo esc_attr( $options['points_lesson_complete'] ?? 10 ); ?>" min="0">
                                <span><?php esc_html_e( 'Punkte', 'theme-course-pro' ); ?></span>
                            </div>
                        </div>
                        
                        <div class="tcp-point-item">
                            <label class="tcp-point-item__label">
                                <?php esc_html_e( 'Erste Lektion', 'theme-course-pro' ); ?>
                                <span class="tcp-help-icon" data-tooltip="<?php esc_attr_e( 'Bonus für die allererste abgeschlossene Lektion', 'theme-course-pro' ); ?>"></span>
                            </label>
                            <div class="tcp-point-item__input">
                                <input type="number" name="tcp_gamification[points_first_lesson]" value="<?php echo esc_attr( $options['points_first_lesson'] ?? 15 ); ?>" min="0">
                                <span><?php esc_html_e( 'Punkte', 'theme-course-pro' ); ?></span>
                            </div>
                        </div>
                        
                        <div class="tcp-point-item">
                            <label class="tcp-point-item__label">
                                <?php esc_html_e( 'Kurs abgeschlossen', 'theme-course-pro' ); ?>
                            </label>
                            <div class="tcp-point-item__input">
                                <input type="number" name="tcp_gamification[points_course_complete]" value="<?php echo esc_attr( $options['points_course_complete'] ?? 100 ); ?>" min="0">
                                <span><?php esc_html_e( 'Punkte', 'theme-course-pro' ); ?></span>
                            </div>
                        </div>
                        
                        <div class="tcp-point-item">
                            <label class="tcp-point-item__label">
                                <?php esc_html_e( 'Kurs-Einschreibung', 'theme-course-pro' ); ?>
                            </label>
                            <div class="tcp-point-item__input">
                                <input type="number" name="tcp_gamification[points_course_enrolled]" value="<?php echo esc_attr( $options['points_course_enrolled'] ?? 10 ); ?>" min="0">
                                <span><?php esc_html_e( 'Punkte', 'theme-course-pro' ); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quizze -->
                    <div class="tcp-points-category">
                        <h4 class="tcp-points-category__title">
                            <?php echo TCP_Icons::get( 'check-circle', 18 ); ?>
                            <?php esc_html_e( 'Quizze', 'theme-course-pro' ); ?>
                        </h4>
                        
                        <div class="tcp-point-item">
                            <label class="tcp-point-item__label">
                                <?php esc_html_e( 'Quiz bestanden', 'theme-course-pro' ); ?>
                            </label>
                            <div class="tcp-point-item__input">
                                <input type="number" name="tcp_gamification[points_quiz_pass]" value="<?php echo esc_attr( $options['points_quiz_pass'] ?? 25 ); ?>" min="0">
                                <span><?php esc_html_e( 'Punkte', 'theme-course-pro' ); ?></span>
                            </div>
                        </div>
                        
                        <div class="tcp-point-item tcp-point-item--highlight">
                            <label class="tcp-point-item__label">
                                <?php esc_html_e( 'Quiz mit 100% bestanden', 'theme-course-pro' ); ?>
                                <span class="tcp-help-icon" data-tooltip="<?php esc_attr_e( 'Zusätzliche Bonus-Punkte für perfekte Ergebnisse', 'theme-course-pro' ); ?>" data-tooltip-type="success"></span>
                            </label>
                            <div class="tcp-point-item__input">
                                <input type="number" name="tcp_gamification[points_quiz_perfect]" value="<?php echo esc_attr( $options['points_quiz_perfect'] ?? 50 ); ?>" min="0">
                                <span class="tcp-point-item__bonus"><?php esc_html_e( 'Bonus', 'theme-course-pro' ); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Engagement -->
                    <div class="tcp-points-category">
                        <h4 class="tcp-points-category__title">
                            <?php echo TCP_Icons::get( 'heart', 18 ); ?>
                            <?php esc_html_e( 'Engagement', 'theme-course-pro' ); ?>
                        </h4>
                        
                        <div class="tcp-point-item">
                            <label class="tcp-point-item__label">
                                <?php esc_html_e( 'Täglicher Login', 'theme-course-pro' ); ?>
                            </label>
                            <div class="tcp-point-item__input">
                                <input type="number" name="tcp_gamification[points_daily_login]" value="<?php echo esc_attr( $options['points_daily_login'] ?? 5 ); ?>" min="0">
                                <span><?php esc_html_e( 'Punkte', 'theme-course-pro' ); ?></span>
                            </div>
                        </div>
                        
                        <div class="tcp-point-item">
                            <label class="tcp-point-item__label">
                                <?php esc_html_e( 'Kurs-Bewertung', 'theme-course-pro' ); ?>
                            </label>
                            <div class="tcp-point-item__input">
                                <input type="number" name="tcp_gamification[points_review_written]" value="<?php echo esc_attr( $options['points_review_written'] ?? 20 ); ?>" min="0">
                                <span><?php esc_html_e( 'Punkte', 'theme-course-pro' ); ?></span>
                            </div>
                        </div>
                        
                        <div class="tcp-point-item">
                            <label class="tcp-point-item__label">
                                <?php esc_html_e( 'Notiz erstellt', 'theme-course-pro' ); ?>
                            </label>
                            <div class="tcp-point-item__input">
                                <input type="number" name="tcp_gamification[points_note_created]" value="<?php echo esc_attr( $options['points_note_created'] ?? 5 ); ?>" min="0">
                                <span><?php esc_html_e( 'Punkte', 'theme-course-pro' ); ?></span>
                            </div>
                        </div>
                        
                        <div class="tcp-point-item">
                            <label class="tcp-point-item__label">
                                <?php esc_html_e( 'Zertifikat erhalten', 'theme-course-pro' ); ?>
                            </label>
                            <div class="tcp-point-item__input">
                                <input type="number" name="tcp_gamification[points_certificate_earned]" value="<?php echo esc_attr( $options['points_certificate_earned'] ?? 75 ); ?>" min="0">
                                <span><?php esc_html_e( 'Punkte', 'theme-course-pro' ); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="tcp-form-actions">
                    <?php submit_button( __( 'Änderungen speichern', 'theme-course-pro' ), 'primary', 'submit', false ); ?>
                </div>
            </form>
        </div>
        
    <?php else : ?>
        <!-- Leaderboard -->
        <div class="tcp-tab-content tcp-leaderboard-section">
            <?php
            // Pagination
            $per_page = 20;
            $current_page = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
            $offset = ( $current_page - 1 ) * $per_page;
            
            // Total count
            $total_items = (int) $wpdb->get_var(
                "SELECT COUNT(DISTINCT user_id) FROM {$wpdb->prefix}tcp_points"
            );
            $total_pages = ceil( $total_items / $per_page );
            
            // Hole Top Schüler nach Punkten
            $top_students = $wpdb->get_results( $wpdb->prepare(
                "SELECT 
                    user_id,
                    SUM(points) as total_points
                FROM {$wpdb->prefix}tcp_points
                GROUP BY user_id
                ORDER BY total_points DESC
                LIMIT %d OFFSET %d",
                $per_page,
                $offset
            ) );
            ?>
            
            <div class="tcp-section-header">
                <div class="tcp-section-header__text">
                    <h3 class="tcp-section-header__title"><?php esc_html_e( 'Top Schüler', 'theme-course-pro' ); ?></h3>
                    <p class="tcp-section-header__desc">
                        <?php printf( 
                            esc_html( _n( '%s Schüler im Ranking', '%s Schüler im Ranking', $total_items, 'theme-course-pro' ) ), 
                            '<strong>' . number_format_i18n( $total_items ) . '</strong>'
                        ); ?>
                    </p>
                </div>
            </div>
            
            <?php if ( empty( $top_students ) ) : ?>
                <div class="tcp-empty-state">
                    <div class="tcp-empty-state__icon">
                        <?php echo TCP_Icons::get( 'trophy', 48 ); ?>
                    </div>
                    <h4 class="tcp-empty-state__title"><?php esc_html_e( 'Noch keine Punkte vergeben', 'theme-course-pro' ); ?></h4>
                    <p class="tcp-empty-state__desc"><?php esc_html_e( 'Sobald Schüler Lektionen abschließen und Quizze bestehen, erscheinen sie hier.', 'theme-course-pro' ); ?></p>
                </div>
            <?php else : ?>
                <div class="tcp-leaderboard-table-wrap">
                    <table class="tcp-leaderboard-table">
                        <thead>
                            <tr>
                                <th class="tcp-leaderboard-table__rank"><?php esc_html_e( 'Rang', 'theme-course-pro' ); ?></th>
                                <th class="tcp-leaderboard-table__user"><?php esc_html_e( 'Schüler', 'theme-course-pro' ); ?></th>
                                <th class="tcp-leaderboard-table__points"><?php esc_html_e( 'Punkte', 'theme-course-pro' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $rank = $offset + 1;
                            foreach ( $top_students as $student ) : 
                                $user = get_user_by( 'ID', $student->user_id );
                                if ( ! $user ) continue;
                                
                                $rank_class = '';
                                $rank_icon = '';
                                if ( $rank === 1 ) {
                                    $rank_class = 'tcp-leaderboard-table__row--gold';
                                    $rank_icon = '🥇';
                                } elseif ( $rank === 2 ) {
                                    $rank_class = 'tcp-leaderboard-table__row--silver';
                                    $rank_icon = '🥈';
                                } elseif ( $rank === 3 ) {
                                    $rank_class = 'tcp-leaderboard-table__row--bronze';
                                    $rank_icon = '🥉';
                                }
                            ?>
                                <tr class="tcp-leaderboard-table__row <?php echo esc_attr( $rank_class ); ?>">
                                    <td class="tcp-leaderboard-table__rank">
                                        <?php if ( $rank_icon ) : ?>
                                            <span class="tcp-rank-medal"><?php echo $rank_icon; ?></span>
                                        <?php else : ?>
                                            <span class="tcp-rank-number"><?php echo esc_html( $rank ); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="tcp-leaderboard-table__user">
                                        <div class="tcp-user-info">
                                            <?php echo get_avatar( $student->user_id, 40, '', '', array( 'class' => 'tcp-user-info__avatar' ) ); ?>
                                            <div class="tcp-user-info__details">
                                                <span class="tcp-user-info__name"><?php echo esc_html( $user->display_name ); ?></span>
                                                <span class="tcp-user-info__email"><?php echo esc_html( $user->user_email ); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="tcp-leaderboard-table__points">
                                        <span class="tcp-points-badge">
                                            <?php echo TCP_Icons::get( 'star', 16 ); ?>
                                            <?php echo number_format( $student->total_points, 0, ',', '.' ); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php 
                                $rank++;
                            endforeach; 
                            ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if ( $total_pages > 1 ) : ?>
                    <div class="tcp-pagination">
                        <span class="tcp-pagination__info">
                            <?php printf( 
                                esc_html__( 'Seite %1$d von %2$d', 'theme-course-pro' ), 
                                $current_page, 
                                $total_pages 
                            ); ?>
                        </span>
                        <div class="tcp-pagination__links">
                            <?php
                            echo paginate_links( array(
                                'base'      => add_query_arg( 'paged', '%#%' ),
                                'format'    => '',
                                'current'   => $current_page,
                                'total'     => $total_pages,
                                'prev_text' => '← ' . __( 'Zurück', 'theme-course-pro' ),
                                'next_text' => __( 'Weiter', 'theme-course-pro' ) . ' →',
                                'type'      => 'plain',
                            ) );
                            ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <!-- Leaderboard Settings -->
            <div class="tcp-settings-card">
                <div class="tcp-settings-card__header">
                    <h4 class="tcp-settings-card__title">
                        <?php echo TCP_Icons::get( 'settings', 18 ); ?>
                        <?php esc_html_e( 'Leaderboard-Einstellungen', 'theme-course-pro' ); ?>
                    </h4>
                </div>
                <div class="tcp-settings-card__body">
                    <form method="post" action="options.php">
                        <?php 
                        settings_fields( 'tcp_gamification_settings' );
                        $options = get_option( 'tcp_gamification', array() );
                        $leaderboard_enabled = isset( $options['leaderboard_enabled'] ) ? $options['leaderboard_enabled'] : true;
                        $leaderboard_public = isset( $options['leaderboard_public'] ) ? $options['leaderboard_public'] : false;
                        ?>
                        
                        <!-- Preserve other settings -->
                        <input type="hidden" name="tcp_gamification[enabled]" value="<?php echo ! empty( $options['enabled'] ) ? '1' : '0'; ?>">
                        <?php
                        $point_fields = array( 'lesson_complete', 'course_complete', 'quiz_pass', 'quiz_perfect', 'first_lesson', 'daily_login', 'review_written', 'note_created', 'certificate_earned', 'course_enrolled' );
                        foreach ( $point_fields as $field ) :
                            $value = $options['points_' . $field] ?? 10;
                        ?>
                            <input type="hidden" name="tcp_gamification[points_<?php echo esc_attr( $field ); ?>]" value="<?php echo esc_attr( $value ); ?>">
                        <?php endforeach; ?>
                        
                        <div class="tcp-checkbox-group">
                            <label class="tcp-checkbox">
                                <input type="checkbox" name="tcp_gamification[leaderboard_enabled]" value="1" <?php checked( $leaderboard_enabled ); ?>>
                                <span class="tcp-checkbox__box"></span>
                                <span class="tcp-checkbox__label"><?php esc_html_e( 'Leaderboard aktivieren', 'theme-course-pro' ); ?></span>
                            </label>
                            <label class="tcp-checkbox">
                                <input type="checkbox" name="tcp_gamification[leaderboard_public]" value="1" <?php checked( $leaderboard_public ); ?>>
                                <span class="tcp-checkbox__box"></span>
                                <span class="tcp-checkbox__label"><?php esc_html_e( 'Für nicht-angemeldete Besucher sichtbar', 'theme-course-pro' ); ?></span>
                            </label>
                        </div>
                        
                        <div class="tcp-shortcode-box">
                            <span class="tcp-shortcode-box__label"><?php esc_html_e( 'Shortcode:', 'theme-course-pro' ); ?></span>
                            <code class="tcp-shortcode-box__code" data-tooltip="<?php esc_attr_e( 'Klicken zum Kopieren', 'theme-course-pro' ); ?>">[tcp_leaderboard limit="10"]</code>
                        </div>
                        
                        <div class="tcp-form-actions">
                            <?php submit_button( __( 'Einstellungen speichern', 'theme-course-pro' ), 'primary', 'submit', false ); ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
