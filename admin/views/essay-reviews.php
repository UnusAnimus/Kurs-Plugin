<?php
/**
 * Essay-Bewertungen Admin View
 *
 * @package ThemeCoursePro
 * @since 1.1.0
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Quiz Engine laden
$quiz_engine = TCP_Quiz_Engine::instance();

// Verarbeite manuelle Bewertung
if ( isset( $_POST['tcp_grade_essay'] ) && wp_verify_nonce( $_POST['tcp_essay_nonce'], 'tcp_grade_essay' ) ) {
    $attempt_id = intval( $_POST['attempt_id'] );
    $question_id = sanitize_text_field( $_POST['question_id'] );
    $points_awarded = floatval( $_POST['points_awarded'] );
    $feedback = sanitize_textarea_field( $_POST['feedback'] );
    
    // Nutze Quiz-Engine-Methode
    $result = $quiz_engine->grade_essay( $attempt_id, $question_id, $points_awarded, $feedback );
    
    if ( is_wp_error( $result ) ) {
        echo '<div class="notice notice-error"><p>' . esc_html( $result->get_error_message() ) . '</p></div>';
    } else {
        echo '<div class="notice notice-success"><p>' . esc_html__( 'Essay-Bewertung gespeichert!', 'theme-course-pro' ) . '</p></div>';
    }
}

// Filter bestimmen
$filter = isset( $_GET['filter'] ) ? sanitize_text_field( $_GET['filter'] ) : 'pending';

// Essays über Quiz-Engine laden
$essays_to_review = $quiz_engine->get_pending_essays( 'all' );

// Zähler
$pending_count = count( array_filter( $essays_to_review, function( $e ) { return ! $e['graded']; } ) );
$graded_count = count( array_filter( $essays_to_review, function( $e ) { return $e['graded']; } ) );

// Filter anwenden
$filtered_essays = array_filter( $essays_to_review, function( $e ) use ( $filter ) {
    if ( $filter === 'pending' ) return ! $e['graded'];
    if ( $filter === 'graded' ) return $e['graded'];
    return true;
} );
?>

<div class="tcp-essay-reviews">
    <!-- Filter Tabs -->
    <ul class="subsubsub">
        <li>
            <a href="<?php echo esc_url( add_query_arg( 'filter', 'pending' ) ); ?>" 
               class="<?php echo $filter === 'pending' ? 'current' : ''; ?>">
                <?php esc_html_e( 'Ausstehend', 'theme-course-pro' ); ?>
                <span class="count">(<?php echo esc_html( $pending_count ); ?>)</span>
            </a> |
        </li>
        <li>
            <a href="<?php echo esc_url( add_query_arg( 'filter', 'graded' ) ); ?>" 
               class="<?php echo $filter === 'graded' ? 'current' : ''; ?>">
                <?php esc_html_e( 'Bewertet', 'theme-course-pro' ); ?>
                <span class="count">(<?php echo esc_html( $graded_count ); ?>)</span>
            </a> |
        </li>
        <li>
            <a href="<?php echo esc_url( add_query_arg( 'filter', 'all' ) ); ?>" 
               class="<?php echo $filter === 'all' ? 'current' : ''; ?>">
                <?php esc_html_e( 'Alle', 'theme-course-pro' ); ?>
                <span class="count">(<?php echo esc_html( count( $essays_to_review ) ); ?>)</span>
            </a>
        </li>
    </ul>
    
    <br class="clear">
    
    <?php if ( empty( $filtered_essays ) ) : ?>
        <div class="tcp-no-essays">
            <p><?php esc_html_e( 'Keine Essay-Antworten zur Bewertung vorhanden.', 'theme-course-pro' ); ?></p>
        </div>
    <?php else : ?>
        <div class="tcp-essay-list">
            <?php foreach ( $filtered_essays as $essay ) : 
                $max_points = $essay['max_points'];
            ?>
                <div class="tcp-essay-card <?php echo $essay['graded'] ? 'graded' : 'pending'; ?>">
                    <div class="tcp-essay-header">
                        <div class="tcp-essay-meta">
                            <strong><?php echo esc_html( $essay['user_name'] ); ?></strong>
                            <span class="tcp-essay-email">(<?php echo esc_html( $essay['user_email'] ); ?>)</span>
                            <span class="tcp-essay-quiz"><?php echo esc_html( $essay['quiz_title'] ); ?></span>
                            <span class="tcp-essay-date"><?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $essay['submitted_at'] ) ) ); ?></span>
                        </div>
                        <div class="tcp-essay-status">
                            <?php if ( $essay['graded'] ) : ?>
                                <span class="tcp-badge tcp-badge-success">
                                    <?php printf( esc_html__( 'Bewertet: %s/%s Punkte', 'theme-course-pro' ), 
                                        esc_html( $essay['graded_points'] ), 
                                        esc_html( $max_points ) 
                                    ); ?>
                                </span>
                            <?php else : ?>
                                <span class="tcp-badge tcp-badge-warning"><?php esc_html_e( 'Ausstehend', 'theme-course-pro' ); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="tcp-essay-question">
                        <h4><?php esc_html_e( 'Frage:', 'theme-course-pro' ); ?></h4>
                        <p><?php echo esc_html( $essay['question_text'] ); ?></p>
                    </div>
                    
                    <div class="tcp-essay-answer">
                        <h4><?php esc_html_e( 'Antwort des Schülers:', 'theme-course-pro' ); ?></h4>
                        <div class="tcp-essay-text"><?php echo nl2br( esc_html( $essay['answer'] ) ); ?></div>
                    </div>
                    
                    <?php if ( $essay['graded'] && ! empty( $essay['graded_feedback'] ) ) : ?>
                        <div class="tcp-essay-feedback">
                            <h4><?php esc_html_e( 'Feedback:', 'theme-course-pro' ); ?></h4>
                            <p><?php echo nl2br( esc_html( $essay['graded_feedback'] ) ); ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="tcp-essay-grading">
                        <form method="post" class="tcp-grading-form">
                            <?php wp_nonce_field( 'tcp_grade_essay', 'tcp_essay_nonce' ); ?>
                            <input type="hidden" name="attempt_id" value="<?php echo esc_attr( $essay['attempt_id'] ); ?>">
                            <input type="hidden" name="question_id" value="<?php echo esc_attr( $essay['question_id'] ); ?>">
                            
                            <div class="tcp-grading-row">
                                <label>
                                    <?php esc_html_e( 'Punkte:', 'theme-course-pro' ); ?>
                                    <input type="number" name="points_awarded" 
                                           value="<?php echo esc_attr( $essay['graded_points'] ?? '' ); ?>" 
                                           min="0" max="<?php echo esc_attr( $max_points ); ?>" 
                                           step="0.5" required>
                                    / <?php echo esc_html( $max_points ); ?>
                                </label>
                            </div>
                            
                            <div class="tcp-grading-row">
                                <label>
                                    <?php esc_html_e( 'Feedback (optional):', 'theme-course-pro' ); ?>
                                    <textarea name="feedback" rows="3"><?php echo esc_textarea( $essay['graded_feedback'] ?? '' ); ?></textarea>
                                </label>
                            </div>
                            
                            <div class="tcp-grading-actions">
                                <button type="submit" name="tcp_grade_essay" class="button button-primary">
                                    <?php echo $essay['graded'] ? esc_html__( 'Bewertung aktualisieren', 'theme-course-pro' ) : esc_html__( 'Bewerten', 'theme-course-pro' ); ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.tcp-essay-reviews .subsubsub {
    margin-bottom: 15px;
}
.tcp-essay-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}
.tcp-essay-card.pending {
    border-left: 4px solid #f0b849;
}
.tcp-essay-card.graded {
    border-left: 4px solid #46b450;
}
.tcp-essay-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 15px;
    padding-bottom: 15px;
    border-bottom: 1px solid #eee;
}
.tcp-essay-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
}
.tcp-essay-email {
    color: #666;
    font-size: 13px;
}
.tcp-essay-quiz {
    background: #f0f0f1;
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 12px;
}
.tcp-essay-date {
    color: #999;
    font-size: 12px;
}
.tcp-badge {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
}
.tcp-badge-success {
    background: #d4edda;
    color: #155724;
}
.tcp-badge-warning {
    background: #fff3cd;
    color: #856404;
}
.tcp-essay-question h4,
.tcp-essay-answer h4,
.tcp-essay-feedback h4 {
    margin: 0 0 8px;
    font-size: 13px;
    color: #666;
    text-transform: uppercase;
}
.tcp-essay-text {
    background: #f9f9f9;
    padding: 15px;
    border-radius: 6px;
    white-space: pre-wrap;
    font-family: inherit;
    line-height: 1.6;
}
.tcp-essay-feedback {
    background: #e8f4fd;
    padding: 15px;
    border-radius: 6px;
    margin-top: 15px;
}
.tcp-essay-grading {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}
.tcp-grading-row {
    margin-bottom: 15px;
}
.tcp-grading-row label {
    display: block;
    font-weight: 500;
    margin-bottom: 5px;
}
.tcp-grading-row input[type="number"] {
    width: 80px;
}
.tcp-grading-row textarea {
    width: 100%;
}
.tcp-grading-actions {
    margin-top: 15px;
}
.tcp-no-essays {
    text-align: center;
    padding: 40px;
    background: #f9f9f9;
    border-radius: 8px;
}
</style>
