<?php
/**
 * Schüler-Detail-Ansicht
 *
 * Zeigt detaillierte Informationen zu einem Schüler in einem Kurs,
 * inklusive Quiz-Versuche und Möglichkeit zum Zurücksetzen.
 *
 * @package ThemeCoursePro
 * @since 1.3.0
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

global $wpdb;

$user_id = intval( $_GET['user_id'] );
$course_id = intval( $_GET['course_id'] );

// Daten laden
$user = get_userdata( $user_id );
$course = get_post( $course_id );

if ( ! $user || ! $course ) {
    echo '<div class="notice notice-error"><p>' . esc_html__( 'Schüler oder Kurs nicht gefunden.', 'theme-course-pro' ) . '</p></div>';
    return;
}

// Enrollment-Daten
$enrollment = $wpdb->get_row( $wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}tcp_enrollments WHERE user_id = %d AND course_id = %d",
    $user_id, $course_id
) );

// Quiz-Engine
$quiz_engine = TCP_Quiz_Engine::instance();

// Alle Quizze des Kurses
$course_quizzes = $wpdb->get_col( $wpdb->prepare(
    "SELECT post_id FROM {$wpdb->postmeta} 
     WHERE meta_key IN ('_tcp_quiz_course_id', '_tcp_course_id') 
     AND meta_value = %d",
    $course_id
) );

// Quiz-Daten sammeln
$quiz_data = array();
foreach ( $course_quizzes as $quiz_id ) {
    $quiz = get_post( $quiz_id );
    if ( ! $quiz ) continue;
    
    $settings = $quiz_engine->get_quiz_settings( $quiz_id );
    $attempts = $quiz_engine->get_user_quiz_attempts( $user_id, $quiz_id );
    $attempts_count = count( $attempts );
    
    // Bestes Ergebnis
    $best_score = 0;
    $best_passed = false;
    foreach ( $attempts as $attempt ) {
        if ( $attempt['status'] === 'completed' && $attempt['score'] > $best_score ) {
            $best_score = $attempt['score'];
            $best_passed = $attempt['passed'];
        }
    }
    
    $is_blocked = $settings['max_attempts'] > 0 && $attempts_count >= $settings['max_attempts'] && ! $best_passed;
    
    $quiz_data[] = array(
        'quiz_id'       => $quiz_id,
        'title'         => $quiz->post_title,
        'settings'      => $settings,
        'attempts'      => $attempts,
        'attempts_count' => $attempts_count,
        'best_score'    => $best_score,
        'best_passed'   => $best_passed,
        'is_blocked'    => $is_blocked,
    );
}

// Fortschrittsdaten
$progress = $wpdb->get_row( $wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}tcp_progress WHERE user_id = %d AND course_id = %d",
    $user_id, $course_id
) );

$progress_percent = $enrollment ? round( $enrollment->progress_percent ) : 0;
?>

<div class="tcp-student-detail">
    
    <!-- Zurück-Link -->
    <p>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=tcp-students' ) ); ?>" class="tcp-back-link">
            &larr; <?php esc_html_e( 'Zurück zur Übersicht', 'theme-course-pro' ); ?>
        </a>
    </p>
    
    <!-- Header -->
    <div class="tcp-detail-header">
        <div class="tcp-detail-avatar">
            <?php echo get_avatar( $user_id, 80 ); ?>
        </div>
        <div class="tcp-detail-info">
            <h2><?php echo esc_html( $user->display_name ); ?></h2>
            <p class="tcp-detail-email">
                <a href="mailto:<?php echo esc_attr( $user->user_email ); ?>"><?php echo esc_html( $user->user_email ); ?></a>
            </p>
            <p class="tcp-detail-course">
                <?php echo TCP_Icons::get( 'book-open', 16 ); ?>
                <strong><?php echo esc_html( $course->post_title ); ?></strong>
            </p>
        </div>
        <div class="tcp-detail-stats">
            <div class="tcp-detail-stat">
                <span class="tcp-detail-stat-value"><?php echo esc_html( $progress_percent ); ?>%</span>
                <span class="tcp-detail-stat-label"><?php esc_html_e( 'Fortschritt', 'theme-course-pro' ); ?></span>
            </div>
            <div class="tcp-detail-stat">
                <span class="tcp-detail-stat-value"><?php echo esc_html( count( $course_quizzes ) ); ?></span>
                <span class="tcp-detail-stat-label"><?php esc_html_e( 'Quiz', 'theme-course-pro' ); ?></span>
            </div>
            <div class="tcp-detail-stat">
                <span class="tcp-detail-stat-value"><?php echo $enrollment ? esc_html( date_i18n( get_option( 'date_format' ), strtotime( $enrollment->enrolled_at ) ) ) : '-'; ?></span>
                <span class="tcp-detail-stat-label"><?php esc_html_e( 'Eingeschrieben', 'theme-course-pro' ); ?></span>
            </div>
        </div>
    </div>
    
    <!-- Quiz-Übersicht -->
    <div class="tcp-detail-section">
        <h3><?php echo TCP_Icons::get( 'help-circle', 20 ); ?> <?php esc_html_e( 'Quiz-Versuche', 'theme-course-pro' ); ?></h3>
        
        <?php if ( empty( $quiz_data ) ) : ?>
            <p class="tcp-muted"><?php esc_html_e( 'Keine Quiz für diesen Kurs vorhanden.', 'theme-course-pro' ); ?></p>
        <?php else : ?>
            
            <?php foreach ( $quiz_data as $qd ) : ?>
                <div class="tcp-quiz-card <?php echo $qd['is_blocked'] ? 'tcp-quiz-blocked' : ''; ?> <?php echo $qd['best_passed'] ? 'tcp-quiz-passed' : ''; ?>">
                    <div class="tcp-quiz-card-header">
                        <div class="tcp-quiz-title">
                            <strong><?php echo esc_html( $qd['title'] ); ?></strong>
                            <?php if ( $qd['best_passed'] ) : ?>
                                <span class="tcp-badge tcp-badge-success"><?php esc_html_e( 'Bestanden', 'theme-course-pro' ); ?></span>
                            <?php elseif ( $qd['is_blocked'] ) : ?>
                                <span class="tcp-badge tcp-badge-danger"><?php esc_html_e( 'Blockiert', 'theme-course-pro' ); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="tcp-quiz-meta">
                            <span><?php printf( esc_html__( '%d / %d Versuche', 'theme-course-pro' ), $qd['attempts_count'], $qd['settings']['max_attempts'] ?: '∞' ); ?></span>
                            <span><?php printf( esc_html__( 'Bestehensgrenze: %d%%', 'theme-course-pro' ), $qd['settings']['passing_score'] ); ?></span>
                        </div>
                    </div>
                    
                    <?php if ( ! empty( $qd['attempts'] ) ) : ?>
                        <table class="tcp-attempts-table">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e( 'Versuch', 'theme-course-pro' ); ?></th>
                                    <th><?php esc_html_e( 'Datum', 'theme-course-pro' ); ?></th>
                                    <th><?php esc_html_e( 'Score', 'theme-course-pro' ); ?></th>
                                    <th><?php esc_html_e( 'Status', 'theme-course-pro' ); ?></th>
                                    <th><?php esc_html_e( 'Aktion', 'theme-course-pro' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $attempt_num = 1;
                                foreach ( $qd['attempts'] as $attempt ) : 
                                ?>
                                    <tr>
                                        <td>#<?php echo esc_html( $attempt_num++ ); ?></td>
                                        <td><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $attempt['started_at'] ) ) ); ?></td>
                                        <td>
                                            <?php if ( $attempt['status'] === 'completed' ) : ?>
                                                <strong><?php echo esc_html( round( $attempt['score'], 1 ) ); ?>%</strong>
                                            <?php elseif ( $attempt['status'] === 'pending_review' ) : ?>
                                                <em><?php esc_html_e( 'Wird bewertet...', 'theme-course-pro' ); ?></em>
                                            <?php else : ?>
                                                <em><?php esc_html_e( 'In Bearbeitung', 'theme-course-pro' ); ?></em>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ( $attempt['status'] === 'completed' ) : ?>
                                                <?php if ( $attempt['passed'] ) : ?>
                                                    <span class="tcp-status-passed">✓ <?php esc_html_e( 'Bestanden', 'theme-course-pro' ); ?></span>
                                                <?php else : ?>
                                                    <span class="tcp-status-failed">✗ <?php esc_html_e( 'Nicht bestanden', 'theme-course-pro' ); ?></span>
                                                <?php endif; ?>
                                            <?php elseif ( $attempt['status'] === 'pending_review' ) : ?>
                                                <span class="tcp-status-pending">⏳ <?php esc_html_e( 'Ausstehend', 'theme-course-pro' ); ?></span>
                                            <?php else : ?>
                                                <span class="tcp-status-progress">⋯ <?php esc_html_e( 'Läuft', 'theme-course-pro' ); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <form method="post" style="display: inline;" onsubmit="return confirm('<?php esc_attr_e( 'Diesen Versuch wirklich löschen?', 'theme-course-pro' ); ?>');">
                                                <?php wp_nonce_field( 'tcp_students_action', 'tcp_students_nonce' ); ?>
                                                <input type="hidden" name="tcp_action" value="delete_attempt">
                                                <input type="hidden" name="attempt_id" value="<?php echo esc_attr( $attempt['id'] ); ?>">
                                                <button type="submit" class="button button-small button-link-delete" title="<?php esc_attr_e( 'Versuch löschen', 'theme-course-pro' ); ?>">
                                                    <?php echo TCP_Icons::get( 'trash-2', 14 ); ?>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else : ?>
                        <p class="tcp-no-attempts"><?php esc_html_e( 'Noch keine Versuche.', 'theme-course-pro' ); ?></p>
                    <?php endif; ?>
                    
                    <div class="tcp-quiz-card-actions">
                        <?php if ( $qd['attempts_count'] > 0 ) : ?>
                            <form method="post" style="display: inline;" onsubmit="return confirm('<?php esc_attr_e( 'Alle Versuche für dieses Quiz zurücksetzen? Der Schüler kann dann von vorne beginnen.', 'theme-course-pro' ); ?>');">
                                <?php wp_nonce_field( 'tcp_students_action', 'tcp_students_nonce' ); ?>
                                <input type="hidden" name="tcp_action" value="reset_quiz_attempts">
                                <input type="hidden" name="user_id" value="<?php echo esc_attr( $user_id ); ?>">
                                <input type="hidden" name="quiz_id" value="<?php echo esc_attr( $qd['quiz_id'] ); ?>">
                                <button type="submit" class="button button-secondary">
                                    <?php echo TCP_Icons::get( 'refresh-cw', 14 ); ?>
                                    <?php esc_html_e( 'Alle Versuche zurücksetzen', 'theme-course-pro' ); ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
            
        <?php endif; ?>
    </div>
    
    <!-- Aktionen -->
    <div class="tcp-detail-section tcp-detail-actions">
        <h3><?php echo TCP_Icons::get( 'settings', 20 ); ?> <?php esc_html_e( 'Aktionen', 'theme-course-pro' ); ?></h3>
        
        <div class="tcp-action-buttons">
            <a href="<?php echo esc_url( admin_url( 'user-edit.php?user_id=' . $user_id ) ); ?>" class="button">
                <?php echo TCP_Icons::get( 'user', 14 ); ?>
                <?php esc_html_e( 'Benutzer bearbeiten', 'theme-course-pro' ); ?>
            </a>
            
            <a href="mailto:<?php echo esc_attr( $user->user_email ); ?>" class="button">
                <?php echo TCP_Icons::get( 'mail', 14 ); ?>
                <?php esc_html_e( 'E-Mail senden', 'theme-course-pro' ); ?>
            </a>
            
            <form method="post" style="display: inline;" onsubmit="return confirm('<?php esc_attr_e( 'Diesen Schüler wirklich aus dem Kurs entfernen? Alle Fortschrittsdaten gehen verloren.', 'theme-course-pro' ); ?>');">
                <?php wp_nonce_field( 'tcp_students_action', 'tcp_students_nonce' ); ?>
                <input type="hidden" name="tcp_action" value="unenroll_user">
                <input type="hidden" name="user_id" value="<?php echo esc_attr( $user_id ); ?>">
                <input type="hidden" name="course_id" value="<?php echo esc_attr( $course_id ); ?>">
                <button type="submit" class="button button-link-delete">
                    <?php echo TCP_Icons::get( 'user-minus', 14 ); ?>
                    <?php esc_html_e( 'Aus Kurs entfernen', 'theme-course-pro' ); ?>
                </button>
            </form>
        </div>
    </div>
    
</div>

<style>
/* Detail Page */
.tcp-student-detail {
    max-width: 1000px;
}

.tcp-back-link {
    text-decoration: none;
    color: #2271b1;
}

.tcp-back-link:hover {
    color: #135e96;
}

/* Header */
.tcp-detail-header {
    display: flex;
    align-items: center;
    gap: 24px;
    padding: 24px;
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    margin-bottom: 24px;
}

.tcp-detail-avatar img {
    border-radius: 50%;
}

.tcp-detail-info {
    flex: 1;
}

.tcp-detail-info h2 {
    margin: 0 0 8px;
}

.tcp-detail-email,
.tcp-detail-course {
    margin: 4px 0;
    color: #666;
    display: flex;
    align-items: center;
    gap: 6px;
}

.tcp-detail-stats {
    display: flex;
    gap: 24px;
}

.tcp-detail-stat {
    text-align: center;
    padding: 12px 16px;
    background: #f6f7f7;
    border-radius: 8px;
}

.tcp-detail-stat-value {
    display: block;
    font-size: 20px;
    font-weight: 600;
    color: #1d2327;
}

.tcp-detail-stat-label {
    display: block;
    font-size: 12px;
    color: #666;
    margin-top: 4px;
}

/* Sections */
.tcp-detail-section {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 24px;
    margin-bottom: 24px;
}

.tcp-detail-section h3 {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0 0 20px;
    padding-bottom: 12px;
    border-bottom: 1px solid #eee;
}

/* Quiz Cards */
.tcp-quiz-card {
    border: 1px solid #ddd;
    border-radius: 8px;
    margin-bottom: 16px;
    overflow: hidden;
}

.tcp-quiz-card.tcp-quiz-passed {
    border-color: #46b450;
}

.tcp-quiz-card.tcp-quiz-blocked {
    border-color: #dc3232;
    background: #fff8f8;
}

.tcp-quiz-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 16px;
    background: #f9f9f9;
    border-bottom: 1px solid #eee;
}

.tcp-quiz-title {
    display: flex;
    align-items: center;
    gap: 10px;
}

.tcp-quiz-meta {
    display: flex;
    gap: 16px;
    color: #666;
    font-size: 13px;
}

/* Attempts Table */
.tcp-attempts-table {
    width: 100%;
    border-collapse: collapse;
}

.tcp-attempts-table th,
.tcp-attempts-table td {
    padding: 10px 16px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.tcp-attempts-table th {
    background: #f6f7f7;
    font-weight: 500;
    font-size: 12px;
    text-transform: uppercase;
    color: #666;
}

.tcp-attempts-table tr:last-child td {
    border-bottom: none;
}

/* Status Colors */
.tcp-status-passed { color: #46b450; font-weight: 500; }
.tcp-status-failed { color: #dc3232; }
.tcp-status-pending { color: #f0b849; }
.tcp-status-progress { color: #999; }

/* Quiz Card Actions */
.tcp-quiz-card-actions {
    padding: 12px 16px;
    background: #f9f9f9;
    border-top: 1px solid #eee;
}

.tcp-no-attempts {
    padding: 20px;
    text-align: center;
    color: #999;
    font-style: italic;
}

/* Badges */
.tcp-badge {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    padding: 3px 10px;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 500;
}

.tcp-badge-success { background: #d4edda; color: #155724; }
.tcp-badge-danger { background: #f8d7da; color: #721c24; }
.tcp-badge-warning { background: #fff3cd; color: #856404; }

/* Action Buttons */
.tcp-action-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.tcp-action-buttons .button {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.button-link-delete {
    color: #b32d2e !important;
    border-color: #b32d2e !important;
}

.button-link-delete:hover {
    background: #b32d2e !important;
    color: #fff !important;
}

/* Muted */
.tcp-muted {
    color: #999;
    font-style: italic;
}
</style>
