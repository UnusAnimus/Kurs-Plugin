<?php
/**
 * Zertifikate-Übersicht (Modern Redesign)
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 * @updated 1.3.0 - Modernes UI-Design
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

global $wpdb;

$table_name = $wpdb->prefix . 'tcp_certificates';
$active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'certificates';

// Statistiken für beide Tabs
$stats = array(
    'total_certificates' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name}" ),
    'this_month' => (int) $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM {$table_name} WHERE issued_at >= %s",
        date( 'Y-m-01 00:00:00' )
    ) ),
    'total_templates' => 0,
    'quiz_certificates' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name} WHERE quiz_id > 0" ),
);

// Template Manager
$template_manager = TCP_Certificate_Templates::instance();
$templates = $template_manager->get_templates();
$stats['total_templates'] = count( $templates );

// Hole Zertifikate mit Pagination
$per_page = 20;
$current_page = isset( $_GET['paged'] ) ? max( 1, intval( $_GET['paged'] ) ) : 1;
$offset = ( $current_page - 1 ) * $per_page;

$certificates = $wpdb->get_results( $wpdb->prepare(
    "SELECT c.*, u.display_name, u.user_email, p.post_title as course_title,
            q.post_title as quiz_title
    FROM {$wpdb->prefix}tcp_certificates c
    LEFT JOIN {$wpdb->users} u ON c.user_id = u.ID
    LEFT JOIN {$wpdb->posts} p ON c.course_id = p.ID
    LEFT JOIN {$wpdb->posts} q ON c.quiz_id = q.ID
    ORDER BY c.issued_at DESC
    LIMIT %d OFFSET %d",
    $per_page,
    $offset
) );

$total_items = $stats['total_certificates'];
$total_pages = ceil( $total_items / $per_page );
?>

<div class="tcp-certificates-page tcp-modern-page">
    
    <!-- Statistik-Karten -->
    <div class="tcp-stats-row tcp-stats-4">
        <div class="tcp-stat-card tcp-stat-primary">
            <div class="tcp-stat-icon">
                <?php echo TCP_Icons::get( 'award', 24 ); ?>
            </div>
            <div class="tcp-stat-content">
                <div class="tcp-stat-value"><?php echo esc_html( number_format_i18n( $stats['total_certificates'] ) ); ?></div>
                <div class="tcp-stat-label"><?php esc_html_e( 'Zertifikate gesamt', 'theme-course-pro' ); ?></div>
            </div>
        </div>
        <div class="tcp-stat-card tcp-stat-success">
            <div class="tcp-stat-icon">
                <?php echo TCP_Icons::get( 'calendar', 24 ); ?>
            </div>
            <div class="tcp-stat-content">
                <div class="tcp-stat-value"><?php echo esc_html( number_format_i18n( $stats['this_month'] ) ); ?></div>
                <div class="tcp-stat-label"><?php esc_html_e( 'Diesen Monat', 'theme-course-pro' ); ?></div>
            </div>
        </div>
        <div class="tcp-stat-card tcp-stat-info">
            <div class="tcp-stat-icon">
                <?php echo TCP_Icons::get( 'file-text', 24 ); ?>
            </div>
            <div class="tcp-stat-content">
                <div class="tcp-stat-value"><?php echo esc_html( number_format_i18n( $stats['total_templates'] ) ); ?></div>
                <div class="tcp-stat-label"><?php esc_html_e( 'Templates', 'theme-course-pro' ); ?></div>
            </div>
        </div>
        <div class="tcp-stat-card tcp-stat-accent">
            <div class="tcp-stat-icon">
                <?php echo TCP_Icons::get( 'check-circle', 24 ); ?>
            </div>
            <div class="tcp-stat-content">
                <div class="tcp-stat-value"><?php echo esc_html( number_format_i18n( $stats['quiz_certificates'] ) ); ?></div>
                <div class="tcp-stat-label"><?php esc_html_e( 'Quiz-Zertifikate', 'theme-course-pro' ); ?></div>
            </div>
        </div>
    </div>
    
    <!-- Modern Tabs -->
    <div class="tcp-tabs-container">
        <nav class="tcp-tabs-nav">
            <a href="?page=tcp-certificates&tab=certificates" 
               class="tcp-tab <?php echo $active_tab === 'certificates' ? 'tcp-tab-active' : ''; ?>">
                <?php echo TCP_Icons::get( 'award', 18 ); ?>
                <span><?php esc_html_e( 'Ausgestellte Zertifikate', 'theme-course-pro' ); ?></span>
                <span class="tcp-tab-count"><?php echo esc_html( $stats['total_certificates'] ); ?></span>
            </a>
            <a href="?page=tcp-certificates&tab=templates" 
               class="tcp-tab <?php echo $active_tab === 'templates' ? 'tcp-tab-active' : ''; ?>">
                <?php echo TCP_Icons::get( 'layout', 18 ); ?>
                <span><?php esc_html_e( 'Templates', 'theme-course-pro' ); ?></span>
                <span class="tcp-tab-count"><?php echo esc_html( $stats['total_templates'] ); ?></span>
            </a>
        </nav>
    </div>
    
    <?php if ( $active_tab === 'certificates' ) : ?>
        <!-- Zertifikate Liste -->
        <div class="tcp-card tcp-certificates-list">
            <div class="tcp-card-header">
                <h3 class="tcp-card-title">
                    <?php echo TCP_Icons::get( 'award', 20 ); ?>
                    <?php esc_html_e( 'Ausgestellte Zertifikate', 'theme-course-pro' ); ?>
                </h3>
                <div class="tcp-card-actions">
                    <span class="tcp-results-count">
                        <?php printf( esc_html( _n( '%s Zertifikat', '%s Zertifikate', $total_items, 'theme-course-pro' ) ), number_format_i18n( $total_items ) ); ?>
                    </span>
                </div>
            </div>
            
            <?php if ( empty( $certificates ) ) : ?>
                <div class="tcp-empty-state">
                    <div class="tcp-empty-icon">
                        <?php echo TCP_Icons::get( 'award', 48 ); ?>
                    </div>
                    <h4><?php esc_html_e( 'Noch keine Zertifikate ausgestellt', 'theme-course-pro' ); ?></h4>
                    <p><?php esc_html_e( 'Sobald Schüler Kurse oder Quiz erfolgreich abschließen, erscheinen hier ihre Zertifikate.', 'theme-course-pro' ); ?></p>
                </div>
            <?php else : ?>
                <div class="tcp-table-responsive">
                    <table class="tcp-modern-table">
                        <thead>
                            <tr>
                                <th class="col-certificate"><?php esc_html_e( 'Zertifikat', 'theme-course-pro' ); ?></th>
                                <th class="col-student"><?php esc_html_e( 'Schüler', 'theme-course-pro' ); ?></th>
                                <th class="col-source"><?php esc_html_e( 'Quelle', 'theme-course-pro' ); ?></th>
                                <th class="col-date"><?php esc_html_e( 'Ausgestellt', 'theme-course-pro' ); ?></th>
                                <th class="col-actions"><?php esc_html_e( 'Aktionen', 'theme-course-pro' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $certificates as $cert ) : 
                                $is_quiz_cert = ! empty( $cert->quiz_id ) && $cert->quiz_id > 0;
                            ?>
                                <tr>
                                    <td class="col-certificate">
                                        <div class="tcp-cert-number">
                                            <span class="tcp-cert-icon <?php echo $is_quiz_cert ? 'tcp-cert-quiz' : 'tcp-cert-course'; ?>">
                                                <?php echo TCP_Icons::get( $is_quiz_cert ? 'check-circle' : 'award', 16 ); ?>
                                            </span>
                                            <code><?php echo esc_html( $cert->certificate_number ); ?></code>
                                        </div>
                                    </td>
                                    <td class="col-student">
                                        <div class="tcp-user-info">
                                            <?php echo get_avatar( $cert->user_id, 32 ); ?>
                                            <div class="tcp-user-details">
                                                <strong><?php echo esc_html( $cert->display_name ); ?></strong>
                                                <span class="tcp-user-email"><?php echo esc_html( $cert->user_email ); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="col-source">
                                        <?php if ( $is_quiz_cert ) : ?>
                                            <span class="tcp-source-badge tcp-source-quiz">
                                                <?php echo TCP_Icons::get( 'help-circle', 14 ); ?>
                                                <?php echo esc_html( $cert->quiz_title ?: __( 'Quiz', 'theme-course-pro' ) ); ?>
                                            </span>
                                        <?php else : ?>
                                            <span class="tcp-source-badge tcp-source-course">
                                                <?php echo TCP_Icons::get( 'book-open', 14 ); ?>
                                                <?php echo esc_html( $cert->course_title ?: __( 'Kurs', 'theme-course-pro' ) ); ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="col-date">
                                        <div class="tcp-date-info">
                                            <span class="tcp-date"><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $cert->issued_at ) ) ); ?></span>
                                            <span class="tcp-time"><?php echo esc_html( date_i18n( get_option( 'time_format' ), strtotime( $cert->issued_at ) ) ); ?></span>
                                        </div>
                                    </td>
                                    <td class="col-actions">
                                        <div class="tcp-action-buttons">
                                            <a href="<?php echo esc_url( home_url( '/zertifikat/' . $cert->certificate_number ) ); ?>" 
                                               class="tcp-btn tcp-btn-icon tcp-btn-view" 
                                               target="_blank"
                                               title="<?php esc_attr_e( 'Zertifikat ansehen', 'theme-course-pro' ); ?>">
                                                <?php echo TCP_Icons::get( 'external-link', 16 ); ?>
                                            </a>
                                            <?php if ( ! empty( $cert->pdf_url ) ) : ?>
                                                <a href="<?php echo esc_url( $cert->pdf_url ); ?>" 
                                                   class="tcp-btn tcp-btn-icon tcp-btn-download" 
                                                   target="_blank"
                                                   title="<?php esc_attr_e( 'PDF herunterladen', 'theme-course-pro' ); ?>">
                                                    <?php echo TCP_Icons::get( 'download', 16 ); ?>
                                                </a>
                                            <?php endif; ?>
                                            <button type="button" 
                                                    class="tcp-btn tcp-btn-icon tcp-btn-verify tcp-verify-cert" 
                                                    data-cert="<?php echo esc_attr( $cert->certificate_number ); ?>"
                                                    title="<?php esc_attr_e( 'Verifizieren', 'theme-course-pro' ); ?>">
                                                <?php echo TCP_Icons::get( 'shield', 16 ); ?>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ( $total_pages > 1 ) : ?>
                    <div class="tcp-card-footer tcp-pagination">
                        <?php
                        echo paginate_links( array(
                            'base'      => add_query_arg( 'paged', '%#%' ),
                            'format'    => '',
                            'prev_text' => '&larr; ' . __( 'Zurück', 'theme-course-pro' ),
                            'next_text' => __( 'Weiter', 'theme-course-pro' ) . ' &rarr;',
                            'total'     => $total_pages,
                            'current'   => $current_page,
                        ) );
                        ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        
    <?php else : ?>
        <!-- Templates Tab -->
        <div class="tcp-templates-section">
            <div class="tcp-section-header">
                <div class="tcp-section-info">
                    <h3><?php esc_html_e( 'Zertifikat-Templates', 'theme-course-pro' ); ?></h3>
                    <p><?php esc_html_e( 'Gestalte professionelle Zertifikate mit dem visuellen Editor.', 'theme-course-pro' ); ?></p>
                </div>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=tcp-certificate-editor' ) ); ?>" class="tcp-btn tcp-btn-primary tcp-btn-lg">
                    <?php echo TCP_Icons::get( 'plus', 18 ); ?>
                    <?php esc_html_e( 'Neues Template', 'theme-course-pro' ); ?>
                </a>
            </div>
            
            <?php if ( empty( $templates ) ) : ?>
                <div class="tcp-empty-state tcp-empty-large">
                    <div class="tcp-empty-illustration">
                        <div class="tcp-empty-icon-bg">
                            <?php echo TCP_Icons::get( 'file-text', 64 ); ?>
                        </div>
                        <div class="tcp-empty-decoration tcp-decoration-1"></div>
                        <div class="tcp-empty-decoration tcp-decoration-2"></div>
                        <div class="tcp-empty-decoration tcp-decoration-3"></div>
                    </div>
                    <h4><?php esc_html_e( 'Noch keine Templates erstellt', 'theme-course-pro' ); ?></h4>
                    <p><?php esc_html_e( 'Erstelle dein erstes Zertifikat-Template mit unserem Drag & Drop Editor. Wähle aus verschiedenen Hintergründen und gestalte ein professionelles Design.', 'theme-course-pro' ); ?></p>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=tcp-certificate-editor' ) ); ?>" class="tcp-btn tcp-btn-primary tcp-btn-hero">
                        <?php echo TCP_Icons::get( 'plus-circle', 20 ); ?>
                        <?php esc_html_e( 'Erstes Template erstellen', 'theme-course-pro' ); ?>
                    </a>
                </div>
            <?php else : ?>
                <div class="tcp-templates-grid tcp-templates-modern">
                    <?php foreach ( $templates as $template ) : 
                        // Zähle wie oft dieses Template verwendet wird
                        $usage_count = $wpdb->get_var( $wpdb->prepare(
                            "SELECT COUNT(*) FROM {$table_name} WHERE template_id = %d",
                            $template->id
                        ) );
                    ?>
                        <div class="tcp-template-card <?php echo $template->is_default ? 'tcp-template-default' : ''; ?>">
                            <!-- Preview mit Overlay -->
                            <div class="tcp-template-preview">
                                <div class="tcp-template-preview-inner" style="background-color: <?php echo esc_attr( $template->background_color ?: '#ffffff' ); ?>">
                                    <?php if ( ! empty( $template->background_image ) ) : ?>
                                        <img src="<?php echo esc_url( $template->background_image ); ?>" 
                                             alt="<?php echo esc_attr( $template->name ); ?>"
                                             loading="lazy">
                                    <?php else : ?>
                                        <div class="tcp-template-placeholder">
                                            <?php echo TCP_Icons::get( 'award', 48 ); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Hover Overlay -->
                                <div class="tcp-template-overlay">
                                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=tcp-certificate-editor&id=' . $template->id ) ); ?>" 
                                       class="tcp-overlay-btn tcp-btn-edit">
                                        <?php echo TCP_Icons::get( 'edit-2', 20 ); ?>
                                        <span><?php esc_html_e( 'Bearbeiten', 'theme-course-pro' ); ?></span>
                                    </a>
                                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=tcp-certificate-editor&preview=' . $template->id ) ); ?>" 
                                       class="tcp-overlay-btn tcp-btn-preview" target="_blank">
                                        <?php echo TCP_Icons::get( 'eye', 20 ); ?>
                                        <span><?php esc_html_e( 'Vorschau', 'theme-course-pro' ); ?></span>
                                    </a>
                                </div>
                                
                                <!-- Badges -->
                                <?php if ( $template->is_default ) : ?>
                                    <span class="tcp-template-badge tcp-badge-default">
                                        <?php echo TCP_Icons::get( 'star', 12 ); ?>
                                        <?php esc_html_e( 'Standard', 'theme-course-pro' ); ?>
                                    </span>
                                <?php endif; ?>
                                
                                <span class="tcp-template-badge tcp-badge-orientation">
                                    <?php echo TCP_Icons::get( $template->orientation === 'landscape' ? 'monitor' : 'smartphone', 12 ); ?>
                                    <?php echo esc_html( $template->orientation === 'landscape' ? 'Querformat' : 'Hochformat' ); ?>
                                </span>
                            </div>
                            
                            <!-- Info Section -->
                            <div class="tcp-template-info">
                                <h4 class="tcp-template-name"><?php echo esc_html( $template->name ); ?></h4>
                                <div class="tcp-template-meta">
                                    <span class="tcp-meta-item">
                                        <?php echo TCP_Icons::get( 'calendar', 14 ); ?>
                                        <?php echo esc_html( date_i18n( 'j. M Y', strtotime( $template->created_at ) ) ); ?>
                                    </span>
                                    <span class="tcp-meta-item">
                                        <?php echo TCP_Icons::get( 'award', 14 ); ?>
                                        <?php printf( esc_html( _n( '%d Zertifikat', '%d Zertifikate', $usage_count, 'theme-course-pro' ) ), $usage_count ); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <!-- Actions -->
                            <div class="tcp-template-actions">
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=tcp-certificate-editor&id=' . $template->id ) ); ?>" 
                                   class="tcp-btn tcp-btn-primary tcp-btn-sm tcp-btn-block">
                                    <?php echo TCP_Icons::get( 'edit-2', 16 ); ?>
                                    <?php esc_html_e( 'Bearbeiten', 'theme-course-pro' ); ?>
                                </a>
                                <div class="tcp-template-secondary-actions">
                                    <button type="button" 
                                            class="tcp-btn tcp-btn-ghost tcp-btn-sm tcp-duplicate-template" 
                                            data-id="<?php echo esc_attr( $template->id ); ?>"
                                            title="<?php esc_attr_e( 'Duplizieren', 'theme-course-pro' ); ?>">
                                        <?php echo TCP_Icons::get( 'copy', 16 ); ?>
                                    </button>
                                    <?php if ( ! $template->is_default ) : ?>
                                        <button type="button" 
                                                class="tcp-btn tcp-btn-ghost tcp-btn-sm tcp-set-default-template" 
                                                data-id="<?php echo esc_attr( $template->id ); ?>"
                                                title="<?php esc_attr_e( 'Als Standard setzen', 'theme-course-pro' ); ?>">
                                            <?php echo TCP_Icons::get( 'star', 16 ); ?>
                                        </button>
                                        <button type="button" 
                                                class="tcp-btn tcp-btn-ghost tcp-btn-danger tcp-btn-sm tcp-delete-template" 
                                                data-id="<?php echo esc_attr( $template->id ); ?>"
                                                title="<?php esc_attr_e( 'Löschen', 'theme-course-pro' ); ?>">
                                            <?php echo TCP_Icons::get( 'trash-2', 16 ); ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <!-- Add New Template Card -->
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=tcp-certificate-editor' ) ); ?>" class="tcp-template-card tcp-template-add-new">
                        <div class="tcp-add-new-content">
                            <div class="tcp-add-icon">
                                <?php echo TCP_Icons::get( 'plus', 32 ); ?>
                            </div>
                            <span><?php esc_html_e( 'Neues Template', 'theme-course-pro' ); ?></span>
                        </div>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    
</div>

<style>
/* ========================================
   Certificates Page - Modern Design
   ======================================== */

.tcp-modern-page {
    max-width: 1400px;
}

/* Stats Row - 4 Columns */
.tcp-stats-row.tcp-stats-4 {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 28px;
}

@media (max-width: 1200px) {
    .tcp-stats-row.tcp-stats-4 {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 600px) {
    .tcp-stats-row.tcp-stats-4 {
        grid-template-columns: 1fr;
    }
}

.tcp-stat-card {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 20px 24px;
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    border: 1px solid #e5e7eb;
    transition: all 0.2s ease;
}

.tcp-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.tcp-stat-icon {
    width: 52px;
    height: 52px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    flex-shrink: 0;
}

.tcp-stat-primary .tcp-stat-icon { background: rgba(34, 113, 177, 0.1); color: #2271b1; }
.tcp-stat-success .tcp-stat-icon { background: rgba(16, 185, 129, 0.1); color: #10b981; }
.tcp-stat-info .tcp-stat-icon { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
.tcp-stat-accent .tcp-stat-icon { background: rgba(139, 92, 246, 0.1); color: #8b5cf6; }

.tcp-stat-value {
    font-size: 28px;
    font-weight: 700;
    color: #1a1a2e;
    line-height: 1;
}

.tcp-stat-label {
    font-size: 13px;
    color: #6b7280;
    margin-top: 4px;
}

/* Modern Tabs */
.tcp-tabs-container {
    margin-bottom: 24px;
}

.tcp-tabs-nav {
    display: flex;
    gap: 8px;
    background: #f3f4f6;
    padding: 6px;
    border-radius: 12px;
    width: fit-content;
}

.tcp-tab {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    color: #6b7280;
    text-decoration: none;
    transition: all 0.2s ease;
}

.tcp-tab:hover {
    color: #374151;
    background: rgba(255,255,255,0.5);
}

.tcp-tab-active {
    background: #fff;
    color: #2271b1;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.tcp-tab-count {
    background: #e5e7eb;
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 600;
}

.tcp-tab-active .tcp-tab-count {
    background: rgba(34, 113, 177, 0.1);
    color: #2271b1;
}

/* Card Styling */
.tcp-card {
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    border: 1px solid #e5e7eb;
    overflow: hidden;
}

.tcp-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 24px;
    border-bottom: 1px solid #f3f4f6;
}

.tcp-card-title {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 16px;
    font-weight: 600;
    color: #1a1a2e;
    margin: 0;
}

.tcp-results-count {
    font-size: 13px;
    color: #6b7280;
}

/* Modern Table */
.tcp-table-responsive {
    overflow-x: auto;
}

.tcp-modern-table {
    width: 100%;
    border-collapse: collapse;
}

.tcp-modern-table th {
    text-align: left;
    padding: 12px 16px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #6b7280;
    background: #f9fafb;
    border-bottom: 1px solid #e5e7eb;
}

.tcp-modern-table td {
    padding: 16px;
    border-bottom: 1px solid #f3f4f6;
    vertical-align: middle;
}

.tcp-modern-table tbody tr:hover {
    background: #f9fafb;
}

.tcp-modern-table tbody tr:last-child td {
    border-bottom: none;
}

/* Certificate Number */
.tcp-cert-number {
    display: flex;
    align-items: center;
    gap: 10px;
}

.tcp-cert-icon {
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
}

.tcp-cert-course { background: rgba(34, 113, 177, 0.1); color: #2271b1; }
.tcp-cert-quiz { background: rgba(16, 185, 129, 0.1); color: #10b981; }

.tcp-cert-number code {
    font-family: 'SF Mono', Monaco, monospace;
    font-size: 13px;
    color: #374151;
    background: none;
    padding: 0;
}

/* User Info */
.tcp-user-info {
    display: flex;
    align-items: center;
    gap: 12px;
}

.tcp-user-info img {
    border-radius: 50%;
}

.tcp-user-details {
    display: flex;
    flex-direction: column;
}

.tcp-user-details strong {
    font-size: 14px;
    color: #1a1a2e;
}

.tcp-user-email {
    font-size: 12px;
    color: #6b7280;
}

/* Source Badge */
.tcp-source-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 500;
    max-width: 200px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.tcp-source-course { background: rgba(34, 113, 177, 0.1); color: #2271b1; }
.tcp-source-quiz { background: rgba(16, 185, 129, 0.1); color: #059669; }

/* Date Info */
.tcp-date-info {
    display: flex;
    flex-direction: column;
}

.tcp-date {
    font-size: 14px;
    color: #374151;
}

.tcp-time {
    font-size: 12px;
    color: #9ca3af;
}

/* Action Buttons */
.tcp-action-buttons {
    display: flex;
    gap: 6px;
}

.tcp-btn-icon {
    width: 36px;
    height: 36px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    border: 1px solid #e5e7eb;
    background: #fff;
    color: #6b7280;
    cursor: pointer;
    transition: all 0.15s ease;
}

.tcp-btn-icon:hover {
    background: #f3f4f6;
    color: #374151;
    border-color: #d1d5db;
}

.tcp-btn-view:hover { color: #2271b1; }
.tcp-btn-download:hover { color: #10b981; }
.tcp-btn-verify:hover { color: #8b5cf6; }

/* Empty State */
.tcp-empty-state {
    text-align: center;
    padding: 60px 20px;
}

.tcp-empty-icon {
    color: #d1d5db;
    margin-bottom: 16px;
}

.tcp-empty-state h4 {
    font-size: 18px;
    font-weight: 600;
    color: #374151;
    margin: 0 0 8px;
}

.tcp-empty-state p {
    color: #6b7280;
    margin: 0;
    max-width: 400px;
    margin: 0 auto;
}

/* Templates Section */
.tcp-section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
}

.tcp-section-info h3 {
    font-size: 20px;
    font-weight: 600;
    color: #1a1a2e;
    margin: 0 0 4px;
}

.tcp-section-info p {
    color: #6b7280;
    margin: 0;
}

/* Modern Button */
.tcp-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 20px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    text-decoration: none;
    border: none;
    cursor: pointer;
    transition: all 0.15s ease;
}

.tcp-btn-primary {
    background: linear-gradient(135deg, #2271b1 0%, #135e96 100%);
    color: #fff;
}

.tcp-btn-primary:hover {
    background: linear-gradient(135deg, #135e96 0%, #0a4b78 100%);
    color: #fff;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(34, 113, 177, 0.3);
}

.tcp-btn-lg {
    padding: 14px 28px;
    font-size: 15px;
}

.tcp-btn-sm {
    padding: 8px 14px;
    font-size: 13px;
}

.tcp-btn-block {
    width: 100%;
}

.tcp-btn-ghost {
    background: transparent;
    color: #6b7280;
    border: 1px solid #e5e7eb;
}

.tcp-btn-ghost:hover {
    background: #f3f4f6;
    color: #374151;
}

.tcp-btn-danger:hover {
    background: #fef2f2;
    color: #dc2626;
    border-color: #fecaca;
}

/* Large Empty State */
.tcp-empty-large {
    padding: 80px 20px;
    background: #fff;
    border-radius: 16px;
    border: 2px dashed #e5e7eb;
}

.tcp-empty-illustration {
    position: relative;
    width: 120px;
    height: 120px;
    margin: 0 auto 24px;
}

.tcp-empty-icon-bg {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
    border-radius: 24px;
    color: #9ca3af;
}

.tcp-empty-decoration {
    position: absolute;
    border-radius: 50%;
    background: linear-gradient(135deg, #2271b1 0%, #135e96 100%);
    opacity: 0.2;
}

.tcp-decoration-1 { width: 12px; height: 12px; top: -5px; right: 10px; }
.tcp-decoration-2 { width: 8px; height: 8px; bottom: 10px; left: -5px; }
.tcp-decoration-3 { width: 6px; height: 6px; top: 20px; left: 5px; }

.tcp-btn-hero {
    padding: 16px 32px;
    font-size: 16px;
    margin-top: 24px;
}

/* Modern Template Grid */
.tcp-templates-modern {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 24px;
}

/* Template Card Modern */
.tcp-templates-modern .tcp-template-card {
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    border: 1px solid #e5e7eb;
    transition: all 0.25s ease;
}

.tcp-templates-modern .tcp-template-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 32px rgba(0,0,0,0.12);
    border-color: #d1d5db;
}

.tcp-templates-modern .tcp-template-default {
    border-color: #2271b1;
    box-shadow: 0 0 0 1px #2271b1, 0 4px 16px rgba(34, 113, 177, 0.15);
}

/* Preview with Hover Overlay */
.tcp-templates-modern .tcp-template-preview {
    position: relative;
    aspect-ratio: 1.414 / 1;
    background: #f8f9fa;
    overflow: hidden;
}

.tcp-templates-modern .tcp-template-preview-inner {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}

.tcp-templates-modern .tcp-template-preview-inner img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.tcp-templates-modern .tcp-template-card:hover .tcp-template-preview-inner img {
    transform: scale(1.05);
}

.tcp-template-placeholder {
    color: #d1d5db;
}

/* Hover Overlay */
.tcp-template-overlay {
    position: absolute;
    inset: 0;
    background: rgba(0,0,0,0.6);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 12px;
    opacity: 0;
    transition: opacity 0.25s ease;
}

.tcp-template-card:hover .tcp-template-overlay {
    opacity: 1;
}

.tcp-overlay-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    text-decoration: none;
    color: #fff;
    background: rgba(255,255,255,0.2);
    backdrop-filter: blur(4px);
    transition: all 0.15s ease;
}

.tcp-overlay-btn:hover {
    background: rgba(255,255,255,0.3);
    color: #fff;
    transform: scale(1.05);
}

.tcp-btn-edit { background: #2271b1; }
.tcp-btn-preview { background: rgba(255,255,255,0.15); }

/* Badges */
.tcp-template-badge {
    position: absolute;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 5px 10px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    z-index: 5;
}

.tcp-badge-default {
    top: 12px;
    right: 12px;
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    color: #fff;
    box-shadow: 0 2px 8px rgba(245, 158, 11, 0.4);
}

.tcp-badge-orientation {
    bottom: 12px;
    left: 12px;
    background: rgba(0,0,0,0.6);
    color: #fff;
    backdrop-filter: blur(4px);
}

/* Template Info */
.tcp-templates-modern .tcp-template-info {
    padding: 16px 20px 12px;
}

.tcp-template-name {
    font-size: 16px;
    font-weight: 600;
    color: #1a1a2e;
    margin: 0 0 8px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.tcp-templates-modern .tcp-template-meta {
    display: flex;
    align-items: center;
    gap: 16px;
    margin: 0;
}

.tcp-meta-item {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    color: #6b7280;
}

/* Template Actions */
.tcp-templates-modern .tcp-template-actions {
    padding: 12px 20px 20px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.tcp-template-secondary-actions {
    display: flex;
    justify-content: center;
    gap: 8px;
}

/* Add New Card */
.tcp-template-add-new {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 280px;
    background: #f9fafb;
    border: 2px dashed #d1d5db;
    border-radius: 16px;
    text-decoration: none;
    transition: all 0.2s ease;
}

.tcp-template-add-new:hover {
    background: #f3f4f6;
    border-color: #2271b1;
    transform: translateY(-2px);
}

.tcp-add-new-content {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 12px;
    color: #6b7280;
}

.tcp-template-add-new:hover .tcp-add-new-content {
    color: #2271b1;
}

.tcp-add-icon {
    width: 56px;
    height: 56px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #e5e7eb;
    border-radius: 50%;
    transition: all 0.2s ease;
}

.tcp-template-add-new:hover .tcp-add-icon {
    background: rgba(34, 113, 177, 0.1);
}

.tcp-add-new-content span {
    font-size: 14px;
    font-weight: 500;
}

/* Pagination */
.tcp-card-footer.tcp-pagination {
    display: flex;
    justify-content: center;
    padding: 16px 24px;
    background: #f9fafb;
    border-top: 1px solid #f3f4f6;
}

.tcp-pagination .page-numbers {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 36px;
    height: 36px;
    padding: 0 12px;
    margin: 0 4px;
    border-radius: 8px;
    font-size: 14px;
    color: #6b7280;
    text-decoration: none;
    background: #fff;
    border: 1px solid #e5e7eb;
    transition: all 0.15s ease;
}

.tcp-pagination .page-numbers:hover {
    background: #f3f4f6;
    color: #374151;
}

.tcp-pagination .page-numbers.current {
    background: #2271b1;
    color: #fff;
    border-color: #2271b1;
}
</style>

<script>
jQuery(document).ready(function($) {
    // Duplicate Template
    $('.tcp-duplicate-template').on('click', function() {
        var templateId = $(this).data('id');
        if (confirm('<?php esc_attr_e( 'Template duplizieren?', 'theme-course-pro' ); ?>')) {
            $.post(ajaxurl, {
                action: 'tcp_duplicate_certificate_template',
                template_id: templateId,
                nonce: '<?php echo wp_create_nonce( 'tcp_certificate_nonce' ); ?>'
            }, function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert(response.data.message || 'Fehler beim Duplizieren');
                }
            });
        }
    });

    // Set Default Template
    $('.tcp-set-default-template').on('click', function() {
        var templateId = $(this).data('id');
        $.post(ajaxurl, {
            action: 'tcp_set_default_certificate_template',
            template_id: templateId,
            nonce: '<?php echo wp_create_nonce( 'tcp_certificate_nonce' ); ?>'
        }, function(response) {
            if (response.success) {
                location.reload();
            } else {
                alert(response.data.message || 'Fehler');
            }
        });
    });

    // Delete Template
    $('.tcp-delete-template').on('click', function() {
        var templateId = $(this).data('id');
        if (confirm('<?php esc_attr_e( 'Template wirklich löschen? Dies kann nicht rückgängig gemacht werden.', 'theme-course-pro' ); ?>')) {
            $.post(ajaxurl, {
                action: 'tcp_delete_certificate_template',
                template_id: templateId,
                nonce: '<?php echo wp_create_nonce( 'tcp_certificate_nonce' ); ?>'
            }, function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    alert(response.data.message || 'Fehler beim Löschen');
                }
            });
        }
    });

    // Verify Certificate
    $('.tcp-verify-cert').on('click', function(e) {
        e.preventDefault();
        var certNumber = $(this).data('cert');
        var verifyUrl = '<?php echo home_url( '/zertifikat-verifizierung/' ); ?>?cert=' + certNumber;
        window.open(verifyUrl, '_blank');
    });
});
</script>
