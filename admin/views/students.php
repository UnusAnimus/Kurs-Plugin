<?php
/**
 * Schüler-Verwaltung (Erweitert)
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 * @updated 1.3.0 - Quiz-Versuche Management hinzugefügt
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

global $wpdb;

// AJAX Actions verarbeiten
if ( isset( $_POST['tcp_action'] ) && wp_verify_nonce( $_POST['tcp_students_nonce'], 'tcp_students_action' ) ) {
    $action = sanitize_text_field( $_POST['tcp_action'] );
    
    switch ( $action ) {
        case 'reset_quiz_attempts':
            $user_id = intval( $_POST['user_id'] );
            $quiz_id = intval( $_POST['quiz_id'] );
            
            if ( $user_id && $quiz_id ) {
                $quiz_engine = TCP_Quiz_Engine::instance();
                $result = $quiz_engine->reset_user_quiz_attempts( $user_id, $quiz_id );
                
                if ( is_wp_error( $result ) ) {
                    echo '<div class="notice notice-error"><p>' . esc_html( $result->get_error_message() ) . '</p></div>';
                } else {
                    echo '<div class="notice notice-success"><p>' . esc_html__( 'Quiz-Versuche wurden zurückgesetzt.', 'theme-course-pro' ) . '</p></div>';
                }
            }
            break;
            
        case 'delete_attempt':
            $attempt_id = intval( $_POST['attempt_id'] );
            
            if ( $attempt_id ) {
                $quiz_engine = TCP_Quiz_Engine::instance();
                $result = $quiz_engine->delete_quiz_attempt( $attempt_id );
                
                if ( is_wp_error( $result ) ) {
                    echo '<div class="notice notice-error"><p>' . esc_html( $result->get_error_message() ) . '</p></div>';
                } else {
                    echo '<div class="notice notice-success"><p>' . esc_html__( 'Versuch wurde gelöscht.', 'theme-course-pro' ) . '</p></div>';
                }
            }
            break;
            
        case 'unenroll_user':
            $user_id = intval( $_POST['user_id'] );
            $course_id = intval( $_POST['course_id'] );
            
            if ( $user_id && $course_id ) {
                $deleted = $wpdb->delete(
                    $wpdb->prefix . 'tcp_enrollments',
                    array( 'user_id' => $user_id, 'course_id' => $course_id ),
                    array( '%d', '%d' )
                );
                
                if ( $deleted ) {
                    echo '<div class="notice notice-success"><p>' . esc_html__( 'Schüler wurde aus dem Kurs entfernt.', 'theme-course-pro' ) . '</p></div>';
                }
            }
            break;
    }
}

// Detail-Ansicht?
$detail_user_id = isset( $_GET['user_id'] ) ? intval( $_GET['user_id'] ) : 0;
$detail_course_id = isset( $_GET['course_id'] ) ? intval( $_GET['course_id'] ) : 0;

if ( $detail_user_id && $detail_course_id ) {
    // Detail-Ansicht für einen Schüler in einem Kurs
    include_once __DIR__ . '/student-detail.php';
    return;
}

// Pagination
$per_page = 20;
$current_page = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
$offset = ( $current_page - 1 ) * $per_page;

// Filter
$course_filter = isset( $_GET['course_id'] ) ? intval( $_GET['course_id'] ) : 0;
$search = isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : '';
$status_filter = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : '';

// Query bauen
$where = "WHERE 1=1";
if ( $course_filter ) {
    $where .= $wpdb->prepare( " AND e.course_id = %d", $course_filter );
}
if ( $search ) {
    $where .= $wpdb->prepare( " AND (u.display_name LIKE %s OR u.user_email LIKE %s)", '%' . $wpdb->esc_like( $search ) . '%', '%' . $wpdb->esc_like( $search ) . '%' );
}

// Haupt-Query mit erweiterten Daten
$students_query = $wpdb->prepare(
    "SELECT 
        e.id as enrollment_id,
        e.user_id,
        e.course_id,
        e.enrolled_at,
        e.progress_percent,
        e.status as enrollment_status,
        u.display_name,
        u.user_email,
        p.post_title as course_title,
        (SELECT MAX(last_activity) FROM {$wpdb->prefix}tcp_progress WHERE user_id = e.user_id AND course_id = e.course_id) as last_activity
    FROM {$wpdb->prefix}tcp_enrollments e
    LEFT JOIN {$wpdb->users} u ON e.user_id = u.ID
    LEFT JOIN {$wpdb->posts} p ON e.course_id = p.ID
    {$where}
    ORDER BY e.enrolled_at DESC
    LIMIT %d OFFSET %d",
    $per_page,
    $offset
);

$students = $wpdb->get_results( $students_query );

// Zählung
$count_query = "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_enrollments e
    LEFT JOIN {$wpdb->users} u ON e.user_id = u.ID
    {$where}";
$total_items = (int) $wpdb->get_var( $count_query );
$total_pages = ceil( $total_items / $per_page );

// Quiz-Daten für jeden Schüler laden
$quiz_engine = TCP_Quiz_Engine::instance();
foreach ( $students as &$student ) {
    // Quizze des Kurses finden
    $course_quizzes = $wpdb->get_col( $wpdb->prepare(
        "SELECT post_id FROM {$wpdb->postmeta} 
         WHERE meta_key IN ('_tcp_quiz_course_id', '_tcp_course_id') 
         AND meta_value = %d",
        $student->course_id
    ) );
    
    $student->quiz_status = array(
        'total' => count( $course_quizzes ),
        'passed' => 0,
        'failed' => 0,
        'blocked' => 0,
        'pending' => 0,
    );
    
    foreach ( $course_quizzes as $quiz_id ) {
        $settings = $quiz_engine->get_quiz_settings( $quiz_id );
        $attempts = $quiz_engine->get_attempts_count( $student->user_id, $quiz_id );
        
        // Bestes Ergebnis
        $best = $wpdb->get_row( $wpdb->prepare(
            "SELECT passed, score FROM {$wpdb->prefix}tcp_quiz_attempts 
             WHERE user_id = %d AND quiz_id = %d AND status = 'completed'
             ORDER BY score DESC LIMIT 1",
            $student->user_id, $quiz_id
        ) );
        
        if ( $best && $best->passed ) {
            $student->quiz_status['passed']++;
        } elseif ( $settings['max_attempts'] > 0 && $attempts >= $settings['max_attempts'] ) {
            $student->quiz_status['blocked']++;
        } elseif ( $attempts > 0 ) {
            $student->quiz_status['failed']++;
        } else {
            $student->quiz_status['pending']++;
        }
    }
}
unset( $student );

// Kurse für Filter
$courses = get_posts( array(
    'post_type'      => 'tcp_course',
    'posts_per_page' => -1,
    'orderby'        => 'title',
    'order'          => 'ASC',
) );

// Statistiken
$stats = array(
    'total_students' => $wpdb->get_var( "SELECT COUNT(DISTINCT user_id) FROM {$wpdb->prefix}tcp_enrollments" ),
    'active_today' => $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(DISTINCT user_id) FROM {$wpdb->prefix}tcp_progress WHERE last_activity >= %s",
        date( 'Y-m-d 00:00:00' )
    ) ),
);

// Blocked quizzes zählen (komplexere Query)
$blocked_count = $wpdb->get_var(
    "SELECT COUNT(*) FROM (
        SELECT a.user_id, a.quiz_id, COUNT(*) as attempt_count, m.meta_value as max_attempts
        FROM {$wpdb->prefix}tcp_quiz_attempts a
        INNER JOIN {$wpdb->postmeta} m ON a.quiz_id = m.post_id AND m.meta_key = '_tcp_quiz_max_attempts'
        WHERE a.status = 'completed' AND a.passed = 0 AND m.meta_value > 0
        GROUP BY a.user_id, a.quiz_id, m.meta_value
        HAVING attempt_count >= CAST(max_attempts AS UNSIGNED)
    ) blocked"
);
$stats['blocked_quizzes'] = $blocked_count ?: 0;
?>

<div class="tcp-students-page tcp-students-enhanced">
    
    <!-- Statistik-Karten -->
    <div class="tcp-stats-row">
        <div class="tcp-stat-card">
            <div class="tcp-stat-icon"><?php echo TCP_Icons::get( 'users', 24 ); ?></div>
            <div class="tcp-stat-content">
                <div class="tcp-stat-value"><?php echo esc_html( number_format_i18n( $stats['total_students'] ) ); ?></div>
                <div class="tcp-stat-label"><?php esc_html_e( 'Schüler gesamt', 'theme-course-pro' ); ?></div>
            </div>
        </div>
        <div class="tcp-stat-card">
            <div class="tcp-stat-icon tcp-stat-success"><?php echo TCP_Icons::get( 'activity', 24 ); ?></div>
            <div class="tcp-stat-content">
                <div class="tcp-stat-value"><?php echo esc_html( number_format_i18n( $stats['active_today'] ) ); ?></div>
                <div class="tcp-stat-label"><?php esc_html_e( 'Heute aktiv', 'theme-course-pro' ); ?></div>
            </div>
        </div>
        <div class="tcp-stat-card">
            <div class="tcp-stat-icon tcp-stat-warning"><?php echo TCP_Icons::get( 'alert-triangle', 24 ); ?></div>
            <div class="tcp-stat-content">
                <div class="tcp-stat-value"><?php echo esc_html( number_format_i18n( $stats['blocked_quizzes'] ) ); ?></div>
                <div class="tcp-stat-label"><?php esc_html_e( 'Blockierte Quiz', 'theme-course-pro' ); ?></div>
            </div>
        </div>
    </div>
    
    <!-- Filter -->
    <div class="tablenav top">
        <form method="get" class="tcp-filter-form">
            <input type="hidden" name="page" value="tcp-students">
            
            <select name="course_id">
                <option value=""><?php esc_html_e( 'Alle Kurse', 'theme-course-pro' ); ?></option>
                <?php foreach ( $courses as $course ) : ?>
                    <option value="<?php echo esc_attr( $course->ID ); ?>" <?php selected( $course_filter, $course->ID ); ?>>
                        <?php echo esc_html( $course->post_title ); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Schüler suchen...', 'theme-course-pro' ); ?>">
            
            <button type="submit" class="button"><?php esc_html_e( 'Filtern', 'theme-course-pro' ); ?></button>
            
            <?php if ( $course_filter || $search ) : ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=tcp-students' ) ); ?>" class="button"><?php esc_html_e( 'Zurücksetzen', 'theme-course-pro' ); ?></a>
            <?php endif; ?>
        </form>
        
        <div class="tablenav-pages">
            <span class="displaying-num">
                <?php printf( esc_html( _n( '%s Einschreibung', '%s Einschreibungen', $total_items, 'theme-course-pro' ) ), number_format_i18n( $total_items ) ); ?>
            </span>
        </div>
    </div>
    
    <!-- Tabelle -->
    <table class="wp-list-table widefat fixed striped tcp-students-table">
        <thead>
            <tr>
                <th class="column-avatar" style="width: 50px;"></th>
                <th class="column-name"><?php esc_html_e( 'Schüler', 'theme-course-pro' ); ?></th>
                <th class="column-course"><?php esc_html_e( 'Kurs', 'theme-course-pro' ); ?></th>
                <th class="column-progress" style="width: 150px;"><?php esc_html_e( 'Fortschritt', 'theme-course-pro' ); ?></th>
                <th class="column-quiz" style="width: 140px;"><?php esc_html_e( 'Quiz-Status', 'theme-course-pro' ); ?></th>
                <th class="column-activity" style="width: 120px;"><?php esc_html_e( 'Letzte Aktivität', 'theme-course-pro' ); ?></th>
                <th class="column-actions" style="width: 100px;"><?php esc_html_e( 'Aktionen', 'theme-course-pro' ); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if ( empty( $students ) ) : ?>
                <tr>
                    <td colspan="7">
                        <p class="tcp-no-data"><?php esc_html_e( 'Keine Einschreibungen gefunden.', 'theme-course-pro' ); ?></p>
                    </td>
                </tr>
            <?php else : ?>
                <?php foreach ( $students as $student ) : 
                    $progress = round( $student->progress_percent );
                    $has_blocked = $student->quiz_status['blocked'] > 0;
                ?>
                    <tr class="<?php echo $has_blocked ? 'tcp-row-warning' : ''; ?>">
                        <td class="column-avatar">
                            <?php echo get_avatar( $student->user_id, 40 ); ?>
                        </td>
                        <td class="column-name">
                            <strong><?php echo esc_html( $student->display_name ); ?></strong>
                            <br><span class="tcp-email"><?php echo esc_html( $student->user_email ); ?></span>
                        </td>
                        <td class="column-course">
                            <a href="<?php echo esc_url( get_edit_post_link( $student->course_id ) ); ?>">
                                <?php echo esc_html( $student->course_title ); ?>
                            </a>
                        </td>
                        <td class="column-progress">
                            <div class="tcp-progress-bar">
                                <div class="tcp-progress-bar__fill" style="width: <?php echo esc_attr( $progress ); ?>%;">
                                    <?php echo esc_html( $progress ); ?>%
                                </div>
                            </div>
                        </td>
                        <td class="column-quiz">
                            <?php if ( $student->quiz_status['total'] > 0 ) : ?>
                                <div class="tcp-quiz-status-badges">
                                    <?php if ( $student->quiz_status['passed'] > 0 ) : ?>
                                        <span class="tcp-badge tcp-badge-success" title="<?php esc_attr_e( 'Bestanden', 'theme-course-pro' ); ?>">
                                            ✓ <?php echo esc_html( $student->quiz_status['passed'] ); ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ( $student->quiz_status['blocked'] > 0 ) : ?>
                                        <span class="tcp-badge tcp-badge-danger" title="<?php esc_attr_e( 'Max. Versuche erreicht', 'theme-course-pro' ); ?>">
                                            ⚠ <?php echo esc_html( $student->quiz_status['blocked'] ); ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ( $student->quiz_status['failed'] > 0 ) : ?>
                                        <span class="tcp-badge tcp-badge-warning" title="<?php esc_attr_e( 'Nicht bestanden', 'theme-course-pro' ); ?>">
                                            ✗ <?php echo esc_html( $student->quiz_status['failed'] ); ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ( $student->quiz_status['pending'] > 0 ) : ?>
                                        <span class="tcp-badge tcp-badge-secondary" title="<?php esc_attr_e( 'Noch nicht versucht', 'theme-course-pro' ); ?>">
                                            ○ <?php echo esc_html( $student->quiz_status['pending'] ); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php else : ?>
                                <span class="tcp-muted"><?php esc_html_e( 'Keine Quiz', 'theme-course-pro' ); ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="column-activity">
                            <?php if ( $student->last_activity ) : ?>
                                <?php echo esc_html( human_time_diff( strtotime( $student->last_activity ), current_time( 'timestamp' ) ) ); ?>
                            <?php else : ?>
                                <span class="tcp-muted"><?php esc_html_e( 'Nie', 'theme-course-pro' ); ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="column-actions">
                            <a href="<?php echo esc_url( add_query_arg( array( 'user_id' => $student->user_id, 'course_id' => $student->course_id ) ) ); ?>" 
                               class="button button-small" title="<?php esc_attr_e( 'Details anzeigen', 'theme-course-pro' ); ?>">
                                <?php echo TCP_Icons::get( 'eye', 16 ); ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <!-- Pagination -->
    <?php if ( $total_pages > 1 ) : ?>
        <div class="tablenav bottom">
            <div class="tablenav-pages">
                <?php
                echo paginate_links( array(
                    'base'      => add_query_arg( 'paged', '%#%' ),
                    'format'    => '',
                    'prev_text' => '&laquo;',
                    'next_text' => '&raquo;',
                    'total'     => $total_pages,
                    'current'   => $current_page,
                ) );
                ?>
            </div>
        </div>
    <?php endif; ?>
    
</div>

<style>
/* Statistik-Karten */
.tcp-stats-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}

.tcp-stat-card {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 20px;
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}

.tcp-stat-icon {
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f0f0f1;
    border-radius: 8px;
    color: #50575e;
}

.tcp-stat-icon.tcp-stat-success { background: #d4edda; color: #155724; }
.tcp-stat-icon.tcp-stat-warning { background: #fff3cd; color: #856404; }

.tcp-stat-value {
    font-size: 28px;
    font-weight: 600;
    line-height: 1;
    color: #1d2327;
}

.tcp-stat-label {
    font-size: 13px;
    color: #646970;
    margin-top: 4px;
}

/* Filter */
.tcp-filter-form {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
}

.tcp-filter-form select,
.tcp-filter-form input[type="search"] {
    max-width: 200px;
}

/* Tabelle */
.tcp-students-table .column-avatar img {
    border-radius: 50%;
}

.tcp-students-table .tcp-email {
    font-size: 12px;
    color: #646970;
}

.tcp-row-warning {
    background-color: #fff8e5 !important;
}

/* Progress Bar */
.tcp-progress-bar {
    height: 20px;
    background: #e5e5e5;
    border-radius: 10px;
    overflow: hidden;
}

.tcp-progress-bar__fill {
    height: 100%;
    background: linear-gradient(90deg, #2271b1, #135e96);
    color: #fff;
    font-size: 11px;
    font-weight: 500;
    display: flex;
    align-items: center;
    justify-content: center;
    min-width: 35px;
    border-radius: 10px;
}

/* Quiz Status Badges */
.tcp-quiz-status-badges {
    display: flex;
    gap: 4px;
    flex-wrap: wrap;
}

.tcp-badge {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 500;
}

.tcp-badge-success { background: #d4edda; color: #155724; }
.tcp-badge-danger { background: #f8d7da; color: #721c24; }
.tcp-badge-warning { background: #fff3cd; color: #856404; }
.tcp-badge-secondary { background: #e9ecef; color: #495057; }

.tcp-muted {
    color: #999;
    font-style: italic;
}

.tcp-no-data {
    text-align: center;
    padding: 40px;
    color: #666;
}

/* Actions */
.column-actions .button {
    padding: 0 8px;
}
</style>
