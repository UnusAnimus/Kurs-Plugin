<?php
/**
 * Analytics & Berichte
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

global $wpdb;

// Zeitraum-Filter
$period = isset( $_GET['period'] ) ? sanitize_text_field( $_GET['period'] ) : '30days';

$period_labels = array(
    '7days'  => __( '7 Tage', 'theme-course-pro' ),
    '30days' => __( '30 Tage', 'theme-course-pro' ),
    '90days' => __( '90 Tage', 'theme-course-pro' ),
    'year'   => __( '1 Jahr', 'theme-course-pro' ),
);

switch ( $period ) {
    case '7days':
        $date_from = date( 'Y-m-d', strtotime( '-7 days' ) );
        break;
    case '30days':
        $date_from = date( 'Y-m-d', strtotime( '-30 days' ) );
        break;
    case '90days':
        $date_from = date( 'Y-m-d', strtotime( '-90 days' ) );
        break;
    case 'year':
        $date_from = date( 'Y-m-d', strtotime( '-1 year' ) );
        break;
    default:
        $date_from = date( 'Y-m-d', strtotime( '-30 days' ) );
}

// Hole Statistiken
$new_enrollments = $wpdb->get_var( $wpdb->prepare(
    "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_enrollments WHERE enrolled_at >= %s",
    $date_from
) );

$completed_courses = $wpdb->get_var( $wpdb->prepare(
    "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_progress WHERE status = 'completed' AND completed_at >= %s",
    $date_from
) );

$quiz_attempts = $wpdb->get_var( $wpdb->prepare(
    "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_quiz_attempts WHERE started_at >= %s",
    $date_from
) );

$avg_quiz_score = $wpdb->get_var( $wpdb->prepare(
    "SELECT AVG(score) FROM {$wpdb->prefix}tcp_quiz_attempts WHERE started_at >= %s AND score IS NOT NULL",
    $date_from
) );

// Top Kurse
$top_courses = $wpdb->get_results( $wpdb->prepare( "
    SELECT 
        e.course_id,
        p.post_title,
        COUNT(e.id) as enrollment_count
    FROM {$wpdb->prefix}tcp_enrollments e
    INNER JOIN {$wpdb->posts} p ON e.course_id = p.ID
    WHERE e.enrolled_at >= %s
    GROUP BY e.course_id
    ORDER BY enrollment_count DESC
    LIMIT 5
", $date_from ) );

// Täglich neue Einschreibungen
$daily_enrollments = $wpdb->get_results( $wpdb->prepare( "
    SELECT 
        DATE(enrolled_at) as date,
        COUNT(*) as count
    FROM {$wpdb->prefix}tcp_enrollments
    WHERE enrolled_at >= %s
    GROUP BY DATE(enrolled_at)
    ORDER BY date ASC
", $date_from ) );
?>

<div class="tcp-analytics-page" role="main" aria-label="<?php esc_attr_e( 'Analytics Dashboard', 'theme-course-pro' ); ?>">
    
    <!-- Skip Link für Accessibility -->
    <a href="#tcp-main-stats" class="tcp-skip-link"><?php esc_html_e( 'Zu Statistiken springen', 'theme-course-pro' ); ?></a>
    
    <!-- Live Region für dynamische Ankündigungen -->
    <div class="tcp-live-region" aria-live="polite" aria-atomic="true" id="tcp-analytics-status"></div>
    
    <!-- Zeitraum Filter -->
    <nav class="tcp-filter-bar tcp-card" aria-label="<?php esc_attr_e( 'Zeitraum-Filter', 'theme-course-pro' ); ?>">
        <span class="tcp-filter-bar__label" id="period-filter-label"><?php esc_html_e( 'Zeitraum:', 'theme-course-pro' ); ?></span>
        <div class="tcp-filter-bar__buttons" role="group" aria-labelledby="period-filter-label">
            <?php foreach ( $period_labels as $key => $label ) : ?>
                <a href="<?php echo esc_url( add_query_arg( 'period', $key ) ); ?>" 
                   class="button <?php echo $period === $key ? 'button-primary' : ''; ?>"
                   <?php echo $period === $key ? 'aria-current="true"' : ''; ?>
                   aria-label="<?php echo esc_attr( sprintf( __( 'Zeitraum: %s', 'theme-course-pro' ), $label ) ); ?>">
                    <?php echo esc_html( $label ); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </nav>
    
    <!-- KPI Cards -->
    <section id="tcp-main-stats" class="tcp-stats-grid" aria-label="<?php esc_attr_e( 'Wichtige Kennzahlen', 'theme-course-pro' ); ?>">
        <article class="tcp-stat-card tcp-stat-card--primary">
            <h3 class="tcp-stat-card__title"><?php esc_html_e( 'Neue Einschreibungen', 'theme-course-pro' ); ?></h3>
            <div class="tcp-stat-card__value" aria-label="<?php echo esc_attr( sprintf( __( '%d neue Einschreibungen', 'theme-course-pro' ), intval( $new_enrollments ) ) ); ?>">
                <?php echo intval( $new_enrollments ); ?>
            </div>
        </article>
        
        <article class="tcp-stat-card tcp-stat-card--success">
            <h3 class="tcp-stat-card__title"><?php esc_html_e( 'Abgeschlossene Kurse', 'theme-course-pro' ); ?></h3>
            <div class="tcp-stat-card__value" aria-label="<?php echo esc_attr( sprintf( __( '%d abgeschlossene Kurse', 'theme-course-pro' ), intval( $completed_courses ) ) ); ?>">
                <?php echo intval( $completed_courses ); ?>
            </div>
        </article>
        
        <article class="tcp-stat-card tcp-stat-card--purple">
            <h3 class="tcp-stat-card__title"><?php esc_html_e( 'Quiz-Versuche', 'theme-course-pro' ); ?></h3>
            <div class="tcp-stat-card__value" aria-label="<?php echo esc_attr( sprintf( __( '%d Quiz-Versuche', 'theme-course-pro' ), intval( $quiz_attempts ) ) ); ?>">
                <?php echo intval( $quiz_attempts ); ?>
            </div>
        </article>
        
        <article class="tcp-stat-card tcp-stat-card--warning">
            <h3 class="tcp-stat-card__title"><?php esc_html_e( 'Ø Quiz-Ergebnis', 'theme-course-pro' ); ?></h3>
            <div class="tcp-stat-card__value" aria-label="<?php echo esc_attr( sprintf( __( 'Durchschnittliches Quiz-Ergebnis: %s', 'theme-course-pro' ), $avg_quiz_score ? round( $avg_quiz_score, 1 ) . '%' : __( 'Keine Daten', 'theme-course-pro' ) ) ); ?>">
                <?php echo $avg_quiz_score ? round( $avg_quiz_score, 1 ) . '%' : '-'; ?>
            </div>
        </article>
    </section>
    
    <div class="tcp-analytics-grid">
        <!-- Chart -->
        <section class="tcp-card tcp-chart-section" aria-labelledby="chart-heading">
            <h3 id="chart-heading" class="tcp-card__title"><?php esc_html_e( 'Einschreibungen über Zeit', 'theme-course-pro' ); ?></h3>
            
            <?php if ( empty( $daily_enrollments ) ) : ?>
                <p class="tcp-no-data" role="status"><?php esc_html_e( 'Keine Daten für diesen Zeitraum.', 'theme-course-pro' ); ?></p>
            <?php else : ?>
                <div class="tcp-bar-chart" role="img" aria-label="<?php esc_attr_e( 'Balkendiagramm der täglichen Einschreibungen', 'theme-course-pro' ); ?>">
                    <?php
                    $max_count = max( array_map( function( $d ) { return $d->count; }, $daily_enrollments ) );
                    $max_count = max( $max_count, 1 );
                    
                    foreach ( $daily_enrollments as $day ) :
                        $height = ( $day->count / $max_count ) * 100;
                        $formatted_date = date_i18n( get_option( 'date_format' ), strtotime( $day->date ) );
                    ?>
                        <div class="tcp-bar-chart__bar-container">
                            <div class="tcp-bar-chart__bar" 
                                 style="height: <?php echo esc_attr( $height ); ?>%;"
                                 role="listitem"
                                 aria-label="<?php echo esc_attr( sprintf( __( '%s: %d Einschreibungen', 'theme-course-pro' ), $formatted_date, $day->count ) ); ?>"
                                 data-tooltip="<?php echo esc_attr( $formatted_date . ': ' . $day->count ); ?>">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="tcp-chart-hint tcp-text-muted">
                    <?php esc_html_e( 'Bewegen Sie den Mauszeiger über die Balken für Details', 'theme-course-pro' ); ?>
                </p>
            <?php endif; ?>
        </section>
        
        <!-- Top Kurse -->
        <section class="tcp-card tcp-top-courses" aria-labelledby="top-courses-heading">
            <h3 id="top-courses-heading" class="tcp-card__title"><?php esc_html_e( 'Top Kurse', 'theme-course-pro' ); ?></h3>
            
            <?php if ( empty( $top_courses ) ) : ?>
                <p class="tcp-no-data" role="status"><?php esc_html_e( 'Keine Einschreibungen in diesem Zeitraum.', 'theme-course-pro' ); ?></p>
            <?php else : ?>
                <ol class="tcp-top-courses__list" aria-label="<?php esc_attr_e( 'Top 5 Kurse nach Einschreibungen', 'theme-course-pro' ); ?>">
                    <?php foreach ( $top_courses as $course ) : ?>
                        <li class="tcp-top-courses__item">
                            <span class="tcp-top-courses__title">
                                <a href="<?php echo esc_url( get_edit_post_link( $course->course_id ) ); ?>">
                                    <?php echo esc_html( $course->post_title ); ?>
                                </a>
                            </span>
                            <span class="tcp-top-courses__count" aria-label="<?php echo esc_attr( sprintf( __( '%d Einschreibungen', 'theme-course-pro' ), intval( $course->enrollment_count ) ) ); ?>">
                                <?php echo intval( $course->enrollment_count ); ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
    </div>
    
    <!-- Detaillierte Berichte -->
    <section class="tcp-reports-section" aria-labelledby="reports-heading">
        <h2 id="reports-heading"><?php esc_html_e( 'Detaillierte Berichte', 'theme-course-pro' ); ?></h2>
        
        <div class="tcp-reports-grid">
            <article class="tcp-card tcp-report-card">
                <h4 class="tcp-report-card__title">
                    <span class="tcp-report-card__icon" aria-hidden="true"><?php echo TCP_Icons::get( 'bar-chart-2', 18 ); ?></span>
                    <?php esc_html_e( 'Kurs-Bericht', 'theme-course-pro' ); ?>
                </h4>
                <p class="tcp-report-card__desc"><?php esc_html_e( 'Detaillierte Statistiken zu allen Kursen.', 'theme-course-pro' ); ?></p>
                <button class="button tcp-export-btn" data-export-type="courses">
                    <?php esc_html_e( 'Exportieren (CSV)', 'theme-course-pro' ); ?>
                </button>
            </article>
            
            <article class="tcp-card tcp-report-card">
                <h4 class="tcp-report-card__title">
                    <span class="tcp-report-card__icon" aria-hidden="true"><?php echo TCP_Icons::get( 'users', 18 ); ?></span>
                    <?php esc_html_e( 'Schüler-Bericht', 'theme-course-pro' ); ?>
                </h4>
                <p class="tcp-report-card__desc"><?php esc_html_e( 'Aktivität und Fortschritt aller Schüler.', 'theme-course-pro' ); ?></p>
                <button class="button tcp-export-btn" data-export-type="enrollments">
                    <?php esc_html_e( 'Exportieren (CSV)', 'theme-course-pro' ); ?>
                </button>
            </article>
            
            <article class="tcp-card tcp-report-card">
                <h4 class="tcp-report-card__title">
                    <span class="tcp-report-card__icon" aria-hidden="true"><?php echo TCP_Icons::get( 'file-text', 18 ); ?></span>
                    <?php esc_html_e( 'Quiz-Bericht', 'theme-course-pro' ); ?>
                </h4>
                <p class="tcp-report-card__desc"><?php esc_html_e( 'Quiz-Ergebnisse und Statistiken.', 'theme-course-pro' ); ?></p>
                <button class="button tcp-export-btn" data-export-type="quiz_results">
                    <?php esc_html_e( 'Exportieren (CSV)', 'theme-course-pro' ); ?>
                </button>
            </article>
            
            <article class="tcp-card tcp-report-card">
                <h4 class="tcp-report-card__title">
                    <span class="tcp-report-card__icon" aria-hidden="true"><?php echo TCP_Icons::get( 'dollar-sign', 18 ); ?></span>
                    <?php esc_html_e( 'Umsatz-Bericht', 'theme-course-pro' ); ?>
                </h4>
                <p class="tcp-report-card__desc"><?php esc_html_e( 'Einnahmen und Transaktionen.', 'theme-course-pro' ); ?></p>
                <button class="button tcp-export-btn" data-export-type="revenue">
                    <?php esc_html_e( 'Exportieren (CSV)', 'theme-course-pro' ); ?>
                </button>
            </article>
        </div>
    </section>
</div>

<script>
jQuery(document).ready(function($) {
    // Export Button Handler
    $('.tcp-export-btn').on('click', function() {
        var $btn = $(this);
        var exportType = $btn.data('export-type');
        var period = '<?php echo esc_js($period); ?>';
        
        $btn.prop('disabled', true).text('<?php esc_attr_e('Exportiere...', 'theme-course-pro'); ?>');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'tcp_export_analytics',
                nonce: '<?php echo wp_create_nonce('tcp_admin_nonce'); ?>',
                export_type: exportType,
                date_from: '<?php echo esc_js($date_from); ?>'
            },
            success: function(response) {
                if (response.success && response.data) {
                    // CSV generieren und downloaden
                    var csv = [];
                    csv.push(response.data.headers.join(';'));
                    
                    if (response.data.data && response.data.data.length > 0) {
                        response.data.data.forEach(function(row) {
                            csv.push(Object.values(row).join(';'));
                        });
                    }
                    
                    var csvContent = csv.join('\n');
                    var blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
                    var link = document.createElement('a');
                    link.href = URL.createObjectURL(blob);
                    link.download = 'tcp-' + exportType + '-' + new Date().toISOString().slice(0,10) + '.csv';
                    link.click();
                } else {
                    alert(response.data?.message || '<?php esc_attr_e('Export fehlgeschlagen', 'theme-course-pro'); ?>');
                }
            },
            error: function() {
                alert('<?php esc_attr_e('Netzwerkfehler beim Export', 'theme-course-pro'); ?>');
            },
            complete: function() {
                $btn.prop('disabled', false).text('<?php esc_attr_e('Exportieren (CSV)', 'theme-course-pro'); ?>');
            }
        });
    });
});
</script>
