<?php
/**
 * Schüler-Übersicht
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

global $wpdb;

// Pagination
$per_page = 20;
$current_page = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
$offset = ( $current_page - 1 ) * $per_page;

// Filter
$course_filter = isset( $_GET['course_id'] ) ? intval( $_GET['course_id'] ) : 0;
$search = isset( $_GET['s'] ) ? sanitize_text_field( $_GET['s'] ) : '';

// Query
$where = "WHERE 1=1";
if ( $course_filter ) {
    $where .= $wpdb->prepare( " AND e.course_id = %d", $course_filter );
}
if ( $search ) {
    $where .= $wpdb->prepare( " AND (u.display_name LIKE %s OR u.user_email LIKE %s)", '%' . $wpdb->esc_like( $search ) . '%', '%' . $wpdb->esc_like( $search ) . '%' );
}

// Query mit dynamisch gebauter WHERE-Clause
// WHERE-Teile sind bereits mit prepare() gebaut, LIMIT/OFFSET als Integers
$count_query = "SELECT COUNT(DISTINCT e.user_id) 
    FROM {$wpdb->prefix}tcp_enrollments e
    LEFT JOIN {$wpdb->users} u ON e.user_id = u.ID
    {$where}";

// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- WHERE bereits prepared
$total_items = (int) $wpdb->get_var( $count_query );

// Main Query - LIMIT/OFFSET mit prepare() für extra Sicherheit
$main_query = $wpdb->prepare(
    "SELECT 
        e.user_id,
        u.display_name,
        u.user_email,
        u.user_registered,
        COUNT(e.course_id) as enrolled_courses,
        AVG(e.progress_percent) as avg_progress
    FROM {$wpdb->prefix}tcp_enrollments e
    LEFT JOIN {$wpdb->users} u ON e.user_id = u.ID
    {$where}
    GROUP BY e.user_id
    ORDER BY u.display_name ASC
    LIMIT %d OFFSET %d",
    $per_page,
    $offset
);

// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query ist prepared
$students = $wpdb->get_results( $main_query );

$total_pages = ceil( $total_items / $per_page );

// Kurse für Filter
$courses = get_posts( array(
    'post_type'      => 'tcp_course',
    'posts_per_page' => -1,
    'orderby'        => 'title',
    'order'          => 'ASC',
) );
?>

<div class="tcp-students-page" role="main" aria-label="<?php esc_attr_e( 'Schüler-Verwaltung', 'theme-course-pro' ); ?>">
    
    <!-- Skip Link für Accessibility -->
    <a href="#students-table" class="tcp-skip-link"><?php esc_html_e( 'Zur Schülerliste springen', 'theme-course-pro' ); ?></a>
    
    <!-- Live Region für Status-Updates -->
    <div class="tcp-live-region" aria-live="polite" aria-atomic="true" id="tcp-students-status"></div>
    
    <!-- Filter -->
    <div class="tablenav top">
        <form method="get" class="tcp-filter-form" role="search" aria-label="<?php esc_attr_e( 'Schüler filtern', 'theme-course-pro' ); ?>">
            <input type="hidden" name="page" value="tcp-students">
            
            <label for="course-filter" class="tcp-sr-only"><?php esc_html_e( 'Nach Kurs filtern', 'theme-course-pro' ); ?></label>
            <select name="course_id" id="course-filter" aria-label="<?php esc_attr_e( 'Kurs auswählen', 'theme-course-pro' ); ?>">
                <option value=""><?php esc_html_e( 'Alle Kurse', 'theme-course-pro' ); ?></option>
                <?php foreach ( $courses as $course ) : ?>
                    <option value="<?php echo esc_attr( $course->ID ); ?>" <?php selected( $course_filter, $course->ID ); ?>>
                        <?php echo esc_html( $course->post_title ); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            
            <label for="student-search" class="tcp-sr-only"><?php esc_html_e( 'Schüler suchen', 'theme-course-pro' ); ?></label>
            <input type="search" 
                   id="student-search"
                   name="s" 
                   value="<?php echo esc_attr( $search ); ?>" 
                   placeholder="<?php esc_attr_e( 'Schüler suchen...', 'theme-course-pro' ); ?>"
                   aria-label="<?php esc_attr_e( 'Nach Name oder E-Mail suchen', 'theme-course-pro' ); ?>">
            
            <button type="submit" class="button">
                <span class="tcp-sr-only"><?php esc_html_e( 'Suche starten', 'theme-course-pro' ); ?></span>
                <?php esc_html_e( 'Filtern', 'theme-course-pro' ); ?>
            </button>
        </form>
        
        <div class="tablenav-pages" aria-live="polite">
            <span class="displaying-num">
                <?php 
                /* translators: %s: number of students */
                printf( 
                    esc_html( _n( '%s Schüler', '%s Schüler', $total_items, 'theme-course-pro' ) ), 
                    '<span aria-label="' . esc_attr( sprintf( __( '%s Schüler gefunden', 'theme-course-pro' ), number_format_i18n( $total_items ) ) ) . '">' . number_format_i18n( $total_items ) . '</span>'
                ); 
                ?>
            </span>
        </div>
    </div>
    
    <!-- Tabelle -->
    <table class="wp-list-table widefat fixed striped" id="students-table" aria-label="<?php esc_attr_e( 'Liste aller eingeschriebenen Schüler', 'theme-course-pro' ); ?>">
        <thead>
            <tr>
                <th scope="col" class="column-avatar" style="width: 50px;">
                    <span class="tcp-sr-only"><?php esc_html_e( 'Profilbild', 'theme-course-pro' ); ?></span>
                </th>
                <th scope="col" class="column-name"><?php esc_html_e( 'Name', 'theme-course-pro' ); ?></th>
                <th scope="col" class="column-email"><?php esc_html_e( 'E-Mail', 'theme-course-pro' ); ?></th>
                <th scope="col" class="column-courses"><?php esc_html_e( 'Kurse', 'theme-course-pro' ); ?></th>
                <th scope="col" class="column-progress"><?php esc_html_e( 'Ø Fortschritt', 'theme-course-pro' ); ?></th>
                <th scope="col" class="column-registered"><?php esc_html_e( 'Registriert', 'theme-course-pro' ); ?></th>
                <th scope="col" class="column-actions"><?php esc_html_e( 'Aktionen', 'theme-course-pro' ); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if ( empty( $students ) ) : ?>
                <tr>
                    <td colspan="7">
                        <p class="tcp-no-data" role="status"><?php esc_html_e( 'Noch keine Schüler gefunden.', 'theme-course-pro' ); ?></p>
                    </td>
                </tr>
            <?php else : ?>
                <?php foreach ( $students as $student ) : 
                    $progress_value = round( $student->avg_progress );
                ?>
                    <tr>
                        <td class="column-avatar">
                            <?php echo get_avatar( $student->user_id, 40, '', esc_attr( sprintf( __( 'Profilbild von %s', 'theme-course-pro' ), $student->display_name ) ) ); ?>
                        </td>
                        <td class="column-name">
                            <strong><?php echo esc_html( $student->display_name ); ?></strong>
                        </td>
                        <td class="column-email">
                            <a href="mailto:<?php echo esc_attr( $student->user_email ); ?>" 
                               aria-label="<?php echo esc_attr( sprintf( __( 'E-Mail an %s senden', 'theme-course-pro' ), $student->display_name ) ); ?>">
                                <?php echo esc_html( $student->user_email ); ?>
                            </a>
                        </td>
                        <td class="column-courses">
                            <span aria-label="<?php echo esc_attr( sprintf( __( 'In %d Kurse eingeschrieben', 'theme-course-pro' ), $student->enrolled_courses ) ); ?>">
                                <?php echo esc_html( $student->enrolled_courses ); ?>
                            </span>
                        </td>
                        <td class="column-progress">
                            <div class="tcp-progress-bar" 
                                 role="progressbar" 
                                 aria-valuenow="<?php echo esc_attr( $progress_value ); ?>" 
                                 aria-valuemin="0" 
                                 aria-valuemax="100"
                                 aria-label="<?php echo esc_attr( sprintf( __( 'Durchschnittlicher Fortschritt: %d%%', 'theme-course-pro' ), $progress_value ) ); ?>">
                                <div class="tcp-progress-bar__fill" style="width: <?php echo esc_attr( $progress_value ); ?>%;">
                                    <?php echo esc_html( $progress_value ); ?>%
                                </div>
                            </div>
                        </td>
                        <td class="column-registered">
                            <time datetime="<?php echo esc_attr( date( 'c', strtotime( $student->user_registered ) ) ); ?>">
                                <?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $student->user_registered ) ) ); ?>
                            </time>
                        </td>
                        <td class="column-actions">
                            <a href="<?php echo esc_url( admin_url( 'user-edit.php?user_id=' . $student->user_id ) ); ?>" 
                               class="button button-small"
                               aria-label="<?php echo esc_attr( sprintf( __( '%s bearbeiten', 'theme-course-pro' ), $student->display_name ) ); ?>">
                                <?php esc_html_e( 'Bearbeiten', 'theme-course-pro' ); ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    
    <!-- Pagination -->
    <?php if ( $total_pages > 1 ) : ?>
        <nav class="tablenav bottom" aria-label="<?php esc_attr_e( 'Schüler-Seitennavigation', 'theme-course-pro' ); ?>">
            <div class="tablenav-pages">
                <?php
                echo paginate_links( array(
                    'base'      => add_query_arg( 'paged', '%#%' ),
                    'format'    => '',
                    'prev_text' => '<span class="tcp-sr-only">' . __( 'Vorherige Seite', 'theme-course-pro' ) . '</span>&laquo;',
                    'next_text' => '<span class="tcp-sr-only">' . __( 'Nächste Seite', 'theme-course-pro' ) . '</span>&raquo;',
                    'total'     => $total_pages,
                    'current'   => $current_page,
                ) );
                ?>
            </div>
        </nav>
    <?php endif; ?>
</div>
