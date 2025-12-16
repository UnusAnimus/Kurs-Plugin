<?php
/**
 * Einnahmen-Übersicht
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Platzhalter-Daten (wird später mit echten Daten verbunden)
$total_earnings = 0;
$this_month = 0;
$last_month = 0;
$total_orders = 0;
?>

<div class="tcp-earnings-page" role="main" aria-label="<?php esc_attr_e( 'Einnahmen-Übersicht', 'theme-course-pro' ); ?>">
    
    <!-- Skip Link -->
    <a href="#earnings-content" class="tcp-skip-link"><?php esc_html_e( 'Zum Hauptinhalt springen', 'theme-course-pro' ); ?></a>
    
    <!-- Live Region -->
    <div class="tcp-live-region" aria-live="polite" aria-atomic="true" id="tcp-earnings-status"></div>
    
    <!-- Übersichts-Karten -->
    <section id="earnings-content" class="tcp-stats-grid" aria-label="<?php esc_attr_e( 'Einnahmen-Statistiken', 'theme-course-pro' ); ?>">
        <article class="tcp-stat-card">
            <div class="tcp-stat-icon" aria-hidden="true"><?php echo TCP_Icons::get( 'dollar-sign', 32 ); ?></div>
            <div class="tcp-stat-content">
                <div class="tcp-stat-number" aria-label="<?php echo esc_attr( sprintf( __( 'Gesamt-Einnahmen: %s Euro', 'theme-course-pro' ), number_format( $total_earnings, 2, ',', '.' ) ) ); ?>">
                    <?php echo number_format( $total_earnings, 2, ',', '.' ); ?> €
                </div>
                <div class="tcp-stat-label"><?php esc_html_e( 'Gesamt-Einnahmen', 'theme-course-pro' ); ?></div>
            </div>
        </article>
        
        <article class="tcp-stat-card">
            <div class="tcp-stat-icon" aria-hidden="true"><?php echo TCP_Icons::get( 'calendar', 32 ); ?></div>
            <div class="tcp-stat-content">
                <div class="tcp-stat-number" aria-label="<?php echo esc_attr( sprintf( __( 'Einnahmen diesen Monat: %s Euro', 'theme-course-pro' ), number_format( $this_month, 2, ',', '.' ) ) ); ?>">
                    <?php echo number_format( $this_month, 2, ',', '.' ); ?> €
                </div>
                <div class="tcp-stat-label"><?php esc_html_e( 'Dieser Monat', 'theme-course-pro' ); ?></div>
            </div>
        </article>
        
        <article class="tcp-stat-card">
            <div class="tcp-stat-icon" aria-hidden="true"><?php echo TCP_Icons::get( 'calendar', 32 ); ?></div>
            <div class="tcp-stat-content">
                <div class="tcp-stat-number" aria-label="<?php echo esc_attr( sprintf( __( 'Einnahmen letzten Monat: %s Euro', 'theme-course-pro' ), number_format( $last_month, 2, ',', '.' ) ) ); ?>">
                    <?php echo number_format( $last_month, 2, ',', '.' ); ?> €
                </div>
                <div class="tcp-stat-label"><?php esc_html_e( 'Letzter Monat', 'theme-course-pro' ); ?></div>
            </div>
        </article>
        
        <article class="tcp-stat-card">
            <div class="tcp-stat-icon" aria-hidden="true"><?php echo TCP_Icons::get( 'shopping-cart', 32 ); ?></div>
            <div class="tcp-stat-content">
                <div class="tcp-stat-number" aria-label="<?php echo esc_attr( sprintf( __( '%d Bestellungen insgesamt', 'theme-course-pro' ), $total_orders ) ); ?>">
                    <?php echo esc_html( $total_orders ); ?>
                </div>
                <div class="tcp-stat-label"><?php esc_html_e( 'Bestellungen', 'theme-course-pro' ); ?></div>
            </div>
        </article>
    </section>
    
    <!-- Chart Bereich -->
    <section class="tcp-card tcp-dashboard-card" aria-labelledby="earnings-chart-heading">
        <h2 id="earnings-chart-heading" class="tcp-card__title">
            <span aria-hidden="true"><?php echo TCP_Icons::get( 'trending-up', 20 ); ?></span>
            <?php esc_html_e( 'Einnahmen-Entwicklung', 'theme-course-pro' ); ?>
        </h2>
        <div class="tcp-chart-placeholder" role="img" aria-label="<?php esc_attr_e( 'Einnahmen-Diagramm Platzhalter', 'theme-course-pro' ); ?>">
            <p class="tcp-no-data" role="status"><?php esc_html_e( 'Chart wird mit echten Daten angezeigt sobald Zahlungen eingehen.', 'theme-course-pro' ); ?></p>
        </div>
    </section>
    
    <!-- Bestellungen -->
    <section class="tcp-card tcp-dashboard-card" aria-labelledby="orders-heading">
        <h2 id="orders-heading" class="tcp-card__title">
            <span aria-hidden="true"><?php echo TCP_Icons::get( 'shopping-cart', 20 ); ?></span>
            <?php esc_html_e( 'Letzte Bestellungen', 'theme-course-pro' ); ?>
        </h2>
        
        <?php
        // Prüfe ob WooCommerce aktiv ist
        if ( class_exists( 'WooCommerce' ) ) :
        ?>
            <p><?php esc_html_e( 'WooCommerce ist aktiv. Bestellungen werden über WooCommerce verwaltet.', 'theme-course-pro' ); ?></p>
            <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=shop_order' ) ); ?>" 
               class="button"
               aria-label="<?php esc_attr_e( 'Zu WooCommerce Bestellungen navigieren', 'theme-course-pro' ); ?>">
                <?php esc_html_e( 'Zu WooCommerce Bestellungen', 'theme-course-pro' ); ?>
            </a>
        <?php else : ?>
            <div class="tcp-notice tcp-notice--warning" role="alert">
                <strong><?php esc_html_e( 'Hinweis:', 'theme-course-pro' ); ?></strong>
                <?php esc_html_e( 'Um Zahlungen zu akzeptieren, aktiviere WooCommerce oder Stripe in den Einstellungen.', 'theme-course-pro' ); ?>
                <br><br>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=tcp-settings&tab=payments' ) ); ?>" 
                   class="button"
                   aria-label="<?php esc_attr_e( 'Zahlungs-Einstellungen öffnen', 'theme-course-pro' ); ?>">
                    <?php esc_html_e( 'Zahlungs-Einstellungen', 'theme-course-pro' ); ?>
                </a>
            </div>
        <?php endif; ?>
    </section>
    
    <!-- Gutscheine -->
    <section class="tcp-card tcp-dashboard-card" aria-labelledby="coupons-heading">
        <h2 id="coupons-heading" class="tcp-card__title"><?php esc_html_e( 'Gutschein-Codes', 'theme-course-pro' ); ?></h2>
        
        <?php if ( class_exists( 'WooCommerce' ) ) : ?>
            <p><?php esc_html_e( 'Gutscheine werden über WooCommerce verwaltet. Erstelle dort Coupons, die automatisch für Kurs-Produkte gelten.', 'theme-course-pro' ); ?></p>
            <p class="tcp-card-actions">
                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=shop_coupon' ) ); ?>" 
                   class="button button-primary"
                   aria-label="<?php esc_attr_e( 'WooCommerce Gutscheine verwalten', 'theme-course-pro' ); ?>">
                    <?php esc_html_e( 'WooCommerce Gutscheine', 'theme-course-pro' ); ?>
                </a>
                <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=shop_coupon' ) ); ?>" 
                   class="button"
                   aria-label="<?php esc_attr_e( 'Neuen Gutschein erstellen', 'theme-course-pro' ); ?>">
                    <?php esc_html_e( '+ Neuer Gutschein', 'theme-course-pro' ); ?>
                </a>
            </p>
        <?php else : ?>
            <div class="tcp-notice tcp-notice--info" role="status">
                <strong><?php esc_html_e( 'Tipp:', 'theme-course-pro' ); ?></strong>
                <?php esc_html_e( 'Aktiviere WooCommerce, um Gutschein-Codes für deine Kurse anzubieten.', 'theme-course-pro' ); ?>
            </div>
        <?php endif; ?>
    </section>
</div>
