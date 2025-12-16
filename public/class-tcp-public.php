<?php
/**
 * Public Frontend Klasse
 * 
 * Verwaltet alle Frontend-Funktionen
 *
 * @package ThemeCoursePro
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TCP_Public {

    /**
     * Plugin Name
     *
     * @var string
     */
    private $plugin_name;

    /**
     * Version
     *
     * @var string
     */
    private $version;

    /**
     * Konstruktor
     *
     * @param string $plugin_name Plugin Name
     * @param string $version Version
     */
    public function __construct( $plugin_name, $version ) {
        $this->plugin_name = $plugin_name;
        $this->version     = $version;
        
        $this->init_hooks();
    }

    /**
     * Hooks initialisieren
     */
    private function init_hooks() {
        // Shortcodes registrieren
        add_shortcode( 'tcp_courses', array( $this, 'shortcode_courses' ) );
        add_shortcode( 'tcp_course', array( $this, 'shortcode_single_course' ) );
        add_shortcode( 'tcp_my_courses', array( $this, 'shortcode_my_courses' ) );
        add_shortcode( 'tcp_lesson', array( $this, 'shortcode_lesson' ) );
        add_shortcode( 'tcp_progress', array( $this, 'shortcode_progress' ) );
        add_shortcode( 'tcp_leaderboard', array( $this, 'shortcode_leaderboard' ) );
        add_shortcode( 'tcp_certificates', array( $this, 'shortcode_certificates' ) );
        add_shortcode( 'tcp_login_form', array( $this, 'shortcode_login_form' ) );
        add_shortcode( 'tcp_register_form', array( $this, 'shortcode_register_form' ) );
        add_shortcode( 'tcp_community', array( $this, 'shortcode_community' ) );
        // HINWEIS: tcp_review_form wird bereits in TCP_Reviews registriert (class-tcp-reviews.php)
        
        // Template Override - HINWEIS: Bereits in class-tcp.php registriert
        // add_filter( 'single_template', array( $this, 'course_single_template' ) );
        // add_filter( 'archive_template', array( $this, 'course_archive_template' ) );
        
        // Body Classes
        add_filter( 'body_class', array( $this, 'body_classes' ) );
        
        // Lazy Loading für WordPress aktivieren
        add_filter( 'wp_lazy_loading_enabled', '__return_true' );
        
        // Lazy Loading Attribute für Bilder
        add_filter( 'wp_get_attachment_image_attributes', array( $this, 'add_lazy_loading_attrs' ), 10, 2 );
    }

    /**
     * Styles einbinden
     */
    public function enqueue_styles() {
        wp_enqueue_style(
            $this->plugin_name,
            TCP_PLUGIN_URL . 'public/css/tcp-public.css',
            array(),
            $this->version,
            'all'
        );
        
        // Community Styles (nur auf relevanten Seiten)
        if ( $this->is_community_page() ) {
            wp_enqueue_style(
                $this->plugin_name . '-community',
                TCP_PLUGIN_URL . 'public/css/tcp-community.css',
                array( $this->plugin_name ),
                $this->version,
                'all'
            );
        }
    }

    /**
     * Scripts einbinden
     */
    public function enqueue_scripts() {
        wp_enqueue_script(
            $this->plugin_name,
            TCP_PLUGIN_URL . 'public/js/tcp-public.js',
            array( 'jquery' ),
            $this->version,
            true
        );
        
        wp_localize_script(
            $this->plugin_name,
            'tcp_public',
            array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'nonce'    => wp_create_nonce( 'tcp_nonce' ),
                'strings'  => array(
                    'loading'       => __( 'Laden...', 'theme-course-pro' ),
                    'error'         => __( 'Ein Fehler ist aufgetreten.', 'theme-course-pro' ),
                    'success'       => __( 'Erfolgreich!', 'theme-course-pro' ),
                    'confirm'       => __( 'Sind Sie sicher?', 'theme-course-pro' ),
                    'lesson_done'   => __( 'Lektion abgeschlossen!', 'theme-course-pro' ),
                    'course_done'   => __( 'Kurs abgeschlossen! Herzlichen Glückwunsch!', 'theme-course-pro' ),
                ),
            )
        );
        
        // Community Scripts (nur auf relevanten Seiten)
        if ( $this->is_community_page() ) {
            wp_enqueue_script(
                $this->plugin_name . '-community',
                TCP_PLUGIN_URL . 'public/js/tcp-community.js',
                array( 'jquery', $this->plugin_name ),
                $this->version,
                true
            );
            
            wp_localize_script(
                $this->plugin_name . '-community',
                'tcpCommunity',
                array(
                    'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                    'nonce'   => wp_create_nonce( 'tcp_community_nonce' ),
                    'strings' => array(
                        'loading'           => __( 'Lade Diskussionen...', 'theme-course-pro' ),
                        'error'             => __( 'Ein Fehler ist aufgetreten.', 'theme-course-pro' ),
                        'noDiscussions'     => __( 'Noch keine Diskussionen vorhanden.', 'theme-course-pro' ),
                        'replyPlaceholder'  => __( 'Schreibe eine Antwort...', 'theme-course-pro' ),
                        'confirmDelete'     => __( 'Möchten Sie diesen Beitrag wirklich löschen?', 'theme-course-pro' ),
                        'posted'            => __( 'Erfolgreich veröffentlicht!', 'theme-course-pro' ),
                        'deleted'           => __( 'Erfolgreich gelöscht.', 'theme-course-pro' ),
                    ),
                )
            );
        }
    }
    
    /**
     * Prüfe ob aktuelle Seite Community-relevante Inhalte zeigt
     * 
     * @return bool
     */
    private function is_community_page() {
        // Auf Kurs-Seiten
        if ( is_singular( 'tcp_course' ) ) {
            return true;
        }
        
        // Auf Lektions-Seiten
        if ( is_singular( 'tcp_lesson' ) ) {
            return true;
        }
        
        // Learn-Seite
        if ( is_page( 'learn' ) || isset( $_GET['course_id'] ) ) {
            return true;
        }
        
        // Dashboard
        $dashboard_page_id = get_option( 'tcp_dashboard_page' );
        if ( $dashboard_page_id && is_page( $dashboard_page_id ) ) {
            return true;
        }
        
        return false;
    }

    /**
     * Shortcode: Kursübersicht
     *
     * @param array $atts Shortcode Attribute
     * @return string HTML
     */
    public function shortcode_courses( $atts ) {
        $atts = shortcode_atts( array(
            'category'    => '',
            'level'       => '',
            'limit'       => 12,
            'orderby'     => 'date',
            'order'       => 'DESC',
            'columns'     => 3,
            'show_filter' => 'yes',
        ), $atts, 'tcp_courses' );
        
        $args = array(
            'post_type'      => 'tcp_course',
            'posts_per_page' => intval( $atts['limit'] ),
            'orderby'        => $atts['orderby'],
            'order'          => $atts['order'],
            'post_status'    => 'publish',
        );
        
        // Kategorie-Filter
        if ( ! empty( $atts['category'] ) ) {
            $args['tax_query'][] = array(
                'taxonomy' => 'tcp_course_category',
                'field'    => 'slug',
                'terms'    => explode( ',', $atts['category'] ),
            );
        }
        
        // Level-Filter
        if ( ! empty( $atts['level'] ) ) {
            $args['tax_query'][] = array(
                'taxonomy' => 'tcp_course_level',
                'field'    => 'slug',
                'terms'    => explode( ',', $atts['level'] ),
            );
        }
        
        $courses = new WP_Query( $args );
        
        ob_start();
        
        if ( $atts['show_filter'] === 'yes' ) {
            $this->render_course_filter();
        }
        
        if ( $courses->have_posts() ) {
            echo '<div class="tcp-courses-grid tcp-columns-' . intval( $atts['columns'] ) . '">';
            
            while ( $courses->have_posts() ) {
                $courses->the_post();
                $this->render_course_card( get_the_ID() );
            }
            
            echo '</div>';
            
            wp_reset_postdata();
        } else {
            echo '<p class="tcp-no-courses">' . esc_html__( 'Keine Kurse gefunden.', 'theme-course-pro' ) . '</p>';
        }
        
        return ob_get_clean();
    }

    /**
     * Shortcode: Einzelner Kurs
     *
     * @param array $atts Shortcode Attribute
     * @return string HTML
     */
    public function shortcode_single_course( $atts ) {
        $atts = shortcode_atts( array(
            'id' => 0,
        ), $atts, 'tcp_course' );
        
        $course_id = intval( $atts['id'] );
        
        if ( ! $course_id ) {
            return '';
        }
        
        ob_start();
        $this->render_course_detail( $course_id );
        return ob_get_clean();
    }

    /**
     * Shortcode: Meine Kurse
     *
     * @param array $atts Shortcode Attribute
     * @return string HTML
     */
    public function shortcode_my_courses( $atts ) {
        if ( ! is_user_logged_in() ) {
            return '<p class="tcp-login-required">' . 
                   sprintf(
                       __( 'Bitte <a href="%s">melden Sie sich an</a> um Ihre Kurse zu sehen.', 'theme-course-pro' ),
                       wp_login_url( get_permalink() )
                   ) . 
                   '</p>';
        }
        
        $atts = shortcode_atts( array(
            'status' => 'active',
        ), $atts, 'tcp_my_courses' );
        
        $enrollments = TCP_Enrollment::instance()->get_user_enrollments( 
            get_current_user_id(), 
            $atts['status'] 
        );
        
        ob_start();
        ?>
        <div class="tcp-my-courses">
            <?php if ( empty( $enrollments ) ) : ?>
                <p class="tcp-no-enrollments"><?php esc_html_e( 'Sie sind noch in keinem Kurs eingeschrieben.', 'theme-course-pro' ); ?></p>
                <a href="<?php echo esc_url( get_post_type_archive_link( 'tcp_course' ) ); ?>" class="button">
                    <?php esc_html_e( 'Kurse durchsuchen', 'theme-course-pro' ); ?>
                </a>
            <?php else : ?>
                <div class="tcp-courses-grid tcp-columns-3">
                    <?php foreach ( $enrollments as $enrollment ) : ?>
                        <?php $this->render_enrolled_course_card( $enrollment ); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode: Lektion
     *
     * @param array $atts Shortcode Attribute
     * @return string HTML
     */
    public function shortcode_lesson( $atts ) {
        $atts = shortcode_atts( array(
            'id' => 0,
        ), $atts, 'tcp_lesson' );
        
        $lesson_id = intval( $atts['id'] );
        
        if ( ! $lesson_id ) {
            return '';
        }
        
        ob_start();
        $this->render_lesson_content( $lesson_id );
        return ob_get_clean();
    }

    /**
     * Shortcode: Fortschrittsanzeige
     *
     * @param array $atts Shortcode Attribute
     * @return string HTML
     */
    public function shortcode_progress( $atts ) {
        $atts = shortcode_atts( array(
            'course_id' => 0,
        ), $atts, 'tcp_progress' );
        
        if ( ! is_user_logged_in() ) {
            return '';
        }
        
        $course_id = intval( $atts['course_id'] );
        
        if ( ! $course_id ) {
            return '';
        }
        
        $progress = TCP_Progress::instance()->get_progress( get_current_user_id(), $course_id );
        $percent = $progress ? round( $progress->progress_percent ) : 0;
        
        ob_start();
        ?>
        <div class="tcp-progress-widget">
            <div class="tcp-progress-bar-container">
                <div class="tcp-progress-bar" style="width: <?php echo $percent; ?>%"></div>
            </div>
            <span class="tcp-progress-text"><?php echo $percent; ?>% <?php esc_html_e( 'abgeschlossen', 'theme-course-pro' ); ?></span>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode: Leaderboard
     *
     * @param array $atts Shortcode Attribute
     * @return string HTML
     */
    public function shortcode_leaderboard( $atts ) {
        $atts = shortcode_atts( array(
            'limit' => 10,
        ), $atts, 'tcp_leaderboard' );
        
        global $wpdb;
        
        $top_students = $wpdb->get_results( $wpdb->prepare( "
            SELECT 
                user_id,
                SUM(points) as total_points
            FROM {$wpdb->prefix}tcp_points
            GROUP BY user_id
            ORDER BY total_points DESC
            LIMIT %d
        ", intval( $atts['limit'] ) ) );
        
        ob_start();
        ?>
        <div class="tcp-leaderboard">
            <h3><?php echo TCP_Icons::get( 'trophy', 20 ); ?> <?php esc_html_e( 'Leaderboard', 'theme-course-pro' ); ?></h3>
            
            <?php if ( empty( $top_students ) ) : ?>
                <p><?php esc_html_e( 'Noch keine Punkte vergeben.', 'theme-course-pro' ); ?></p>
            <?php else : ?>
                <ol class="tcp-leaderboard-list">
                    <?php 
                    $rank = 1;
                    foreach ( $top_students as $student ) : 
                        $user = get_user_by( 'ID', $student->user_id );
                        if ( ! $user ) continue;
                        
                        $rank_class = 'tcp-rank-' . $rank;
                    ?>
                        <li class="<?php echo $rank_class; ?>">
                            <?php echo get_avatar( $student->user_id, 40 ); ?>
                            <span class="tcp-user-name"><?php echo esc_html( $user->display_name ); ?></span>
                            <span class="tcp-user-points"><?php echo number_format( $student->total_points, 0, ',', '.' ); ?> <?php echo TCP_Icons::get( 'star', 18 ); ?></span>
                        </li>
                    <?php 
                        $rank++;
                    endforeach; 
                    ?>
                </ol>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode: Zertifikate
     *
     * @param array $atts Shortcode Attribute
     * @return string HTML
     */
    public function shortcode_certificates( $atts ) {
        if ( ! is_user_logged_in() ) {
            return '<p class="tcp-login-required">' . 
                   __( 'Bitte melden Sie sich an um Ihre Zertifikate zu sehen.', 'theme-course-pro' ) . 
                   '</p>';
        }
        
        $certificates = TCP_Progress::instance()->get_user_certificates( get_current_user_id() );
        
        ob_start();
        ?>
        <div class="tcp-certificates-list">
            <?php if ( empty( $certificates ) ) : ?>
                <p><?php esc_html_e( 'Sie haben noch keine Zertifikate erhalten.', 'theme-course-pro' ); ?></p>
            <?php else : ?>
                <div class="tcp-certificates-grid">
                    <?php foreach ( $certificates as $cert ) : ?>
                        <div class="tcp-certificate-card">
                            <div class="tcp-certificate-icon"><?php echo TCP_Icons::get( 'file', 32 ); ?></div>
                            <h4><?php echo esc_html( $cert->course_title ); ?></h4>
                            <p class="tcp-certificate-number"><?php echo esc_html( $cert->certificate_number ); ?></p>
                            <p class="tcp-certificate-date">
                                <?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $cert->issued_at ) ) ); ?>
                            </p>
                            <a href="<?php echo esc_url( add_query_arg( 'tcp_certificate', $cert->id, home_url() ) ); ?>" 
                               class="button" target="_blank">
                                <?php esc_html_e( 'Ansehen', 'theme-course-pro' ); ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode: Login Form
     *
     * @param array $atts Shortcode Attribute
     * @return string HTML
     */
    public function shortcode_login_form( $atts ) {
        if ( is_user_logged_in() ) {
            return '<p>' . __( 'Sie sind bereits angemeldet.', 'theme-course-pro' ) . '</p>';
        }
        
        $atts = shortcode_atts( array(
            'redirect' => '',
        ), $atts, 'tcp_login_form' );
        
        return wp_login_form( array(
            'echo'     => false,
            'redirect' => $atts['redirect'] ?: get_permalink(),
        ) );
    }

    /**
     * Shortcode: Registrierung Form
     *
     * @param array $atts Shortcode Attribute
     * @return string HTML
     */
    public function shortcode_register_form( $atts ) {
        if ( is_user_logged_in() ) {
            return '<p>' . __( 'Sie sind bereits angemeldet.', 'theme-course-pro' ) . '</p>';
        }
        
        if ( ! get_option( 'users_can_register' ) ) {
            return '<p>' . __( 'Registrierungen sind derzeit geschlossen.', 'theme-course-pro' ) . '</p>';
        }
        
        ob_start();
        ?>
        <form class="tcp-register-form" method="post" action="<?php echo esc_url( wp_registration_url() ); ?>">
            <p>
                <label for="user_login"><?php esc_html_e( 'Benutzername', 'theme-course-pro' ); ?></label>
                <input type="text" name="user_login" id="user_login" required>
            </p>
            <p>
                <label for="user_email"><?php esc_html_e( 'E-Mail', 'theme-course-pro' ); ?></label>
                <input type="email" name="user_email" id="user_email" required>
            </p>
            <p>
                <input type="submit" value="<?php esc_attr_e( 'Registrieren', 'theme-course-pro' ); ?>" class="button">
            </p>
        </form>
        <?php
        return ob_get_clean();
    }

    /**
     * Kurs-Filter rendern
     */
    private function render_course_filter() {
        $categories = get_terms( array(
            'taxonomy'   => 'tcp_course_category',
            'hide_empty' => true,
        ) );
        
        $levels = get_terms( array(
            'taxonomy'   => 'tcp_course_level',
            'hide_empty' => true,
        ) );
        ?>
        <div class="tcp-course-filter">
            <?php if ( ! empty( $categories ) ) : ?>
                <select name="tcp_category" class="tcp-filter-category">
                    <option value=""><?php esc_html_e( 'Alle Kategorien', 'theme-course-pro' ); ?></option>
                    <?php foreach ( $categories as $cat ) : ?>
                        <option value="<?php echo esc_attr( $cat->slug ); ?>"><?php echo esc_html( $cat->name ); ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            
            <?php if ( ! empty( $levels ) ) : ?>
                <select name="tcp_level" class="tcp-filter-level">
                    <option value=""><?php esc_html_e( 'Alle Level', 'theme-course-pro' ); ?></option>
                    <?php foreach ( $levels as $level ) : ?>
                        <option value="<?php echo esc_attr( $level->slug ); ?>"><?php echo esc_html( $level->name ); ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            
            <input type="text" name="tcp_search" placeholder="<?php esc_attr_e( 'Kurs suchen...', 'theme-course-pro' ); ?>" class="tcp-filter-search">
        </div>
        <?php
    }

    /**
     * Kurs-Karte rendern
     *
     * @param int $course_id Kurs ID
     */
    private function render_course_card( $course_id ) {
        $pricing_type = get_post_meta( $course_id, '_tcp_pricing_type', true );
        $price        = get_post_meta( $course_id, '_tcp_price', true );
        $duration     = get_post_meta( $course_id, '_tcp_duration', true );
        $students     = TCP_Enrollment::instance()->get_course_enrollment_count( $course_id );
        ?>
        <div class="tcp-course-card">
            <?php if ( has_post_thumbnail( $course_id ) ) : ?>
                <div class="tcp-course-thumbnail">
                    <a href="<?php echo esc_url( get_permalink( $course_id ) ); ?>">
                        <?php echo get_the_post_thumbnail( $course_id, 'medium' ); ?>
                    </a>
                    
                    <?php if ( $pricing_type === 'free' ) : ?>
                        <span class="tcp-badge tcp-badge-free"><?php esc_html_e( 'Kostenlos', 'theme-course-pro' ); ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <div class="tcp-course-content">
                <h3 class="tcp-course-title">
                    <a href="<?php echo esc_url( get_permalink( $course_id ) ); ?>">
                        <?php echo esc_html( get_the_title( $course_id ) ); ?>
                    </a>
                </h3>
                
                <div class="tcp-course-meta">
                    <?php if ( $duration ) : ?>
                        <span class="tcp-duration"><?php echo TCP_Icons::get( 'clock', 18 ); ?> <?php echo esc_html( $duration ); ?></span>
                    <?php endif; ?>
                    <span class="tcp-students"><?php echo TCP_Icons::get( 'users', 18 ); ?> <?php echo intval( $students ); ?></span>
                </div>
                
                <div class="tcp-course-excerpt">
                    <?php echo wp_trim_words( get_the_excerpt( $course_id ), 15 ); ?>
                </div>
                
                <div class="tcp-course-footer">
                    <?php if ( $pricing_type === 'paid' && $price ) : ?>
                        <span class="tcp-price"><?php echo wc_price( $price ); ?></span>
                    <?php elseif ( $pricing_type === 'free' ) : ?>
                        <span class="tcp-price tcp-free"><?php esc_html_e( 'Kostenlos', 'theme-course-pro' ); ?></span>
                    <?php endif; ?>
                    
                    <a href="<?php echo esc_url( get_permalink( $course_id ) ); ?>" class="tcp-btn tcp-btn-primary">
                        <?php esc_html_e( 'Mehr erfahren', 'theme-course-pro' ); ?>
                    </a>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Eingeschriebene Kurs-Karte rendern
     *
     * @param object $enrollment Enrollment Objekt
     */
    private function render_enrolled_course_card( $enrollment ) {
        $progress = $enrollment->progress_percent ?: 0;
        ?>
        <div class="tcp-course-card tcp-enrolled">
            <?php if ( has_post_thumbnail( $enrollment->course_id ) ) : ?>
                <div class="tcp-course-thumbnail">
                    <a href="<?php echo esc_url( get_permalink( $enrollment->course_id ) ); ?>">
                        <?php echo get_the_post_thumbnail( $enrollment->course_id, 'medium' ); ?>
                    </a>
                </div>
            <?php endif; ?>
            
            <div class="tcp-course-content">
                <h3 class="tcp-course-title">
                    <a href="<?php echo esc_url( get_permalink( $enrollment->course_id ) ); ?>">
                        <?php echo esc_html( $enrollment->course_title ); ?>
                    </a>
                </h3>
                
                <div class="tcp-progress-widget">
                    <div class="tcp-progress-bar-container">
                        <div class="tcp-progress-bar" style="width: <?php echo round( $progress ); ?>%"></div>
                    </div>
                    <span class="tcp-progress-text"><?php echo round( $progress ); ?>% <?php esc_html_e( 'abgeschlossen', 'theme-course-pro' ); ?></span>
                </div>
                
                <div class="tcp-course-footer">
                    <?php if ( $enrollment->progress_status === 'completed' ) : ?>
                        <span class="tcp-status tcp-status-completed"><?php echo TCP_Icons::get( 'check-circle', 18 ); ?> <?php esc_html_e( 'Abgeschlossen', 'theme-course-pro' ); ?></span>
                    <?php else : ?>
                        <a href="<?php echo esc_url( get_permalink( $enrollment->course_id ) ); ?>" class="tcp-btn tcp-btn-primary">
                            <?php esc_html_e( 'Weiterlernen', 'theme-course-pro' ); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Kurs-Detail rendern
     *
     * @param int $course_id Kurs ID
     */
    private function render_course_detail( $course_id ) {
        // Implementation für Kurs-Detailseite
        // Wird bei Bedarf implementiert
        echo '<p>' . esc_html__( 'Kurs-Detail-Ansicht', 'theme-course-pro' ) . '</p>';
    }

    /**
     * Lektions-Inhalt rendern
     *
     * @param int $lesson_id Lektion ID
     */
    private function render_lesson_content( $lesson_id ) {
        $course_id = get_post_meta( $lesson_id, '_tcp_lesson_course_id', true );
        
        // Zugriff prüfen
        if ( ! TCP_Enrollment::instance()->has_access( get_current_user_id(), $course_id ) ) {
            echo '<div class="tcp-access-denied">';
            echo '<p>' . esc_html__( 'Sie haben keinen Zugriff auf diese Lektion.', 'theme-course-pro' ) . '</p>';
            echo '</div>';
            return;
        }
        
        // Video: Prüfe zuerst Video-ID für selbst gehostete Videos
        $video_id      = get_post_meta( $lesson_id, '_tcp_lesson_video_id', true );
        $video_url     = $video_id ? wp_get_attachment_url( $video_id ) : get_post_meta( $lesson_id, '_tcp_lesson_video_url', true );
        $audio_url     = get_post_meta( $lesson_id, '_tcp_lesson_audio_url', true );
        $pdf_url       = get_post_meta( $lesson_id, '_tcp_lesson_pdf_url', true );
        $content_type  = get_post_meta( $lesson_id, '_tcp_lesson_type', true );
        ?>
        <div class="tcp-lesson-content">
            <?php if ( $video_url ) : ?>
                <div class="tcp-lesson-video">
                    <?php echo wp_oembed_get( $video_url ); ?>
                </div>
            <?php endif; ?>
            
            <?php if ( $audio_url ) : ?>
                <div class="tcp-lesson-audio">
                    <audio controls>
                        <source src="<?php echo esc_url( $audio_url ); ?>">
                    </audio>
                </div>
            <?php endif; ?>
            
            <div class="tcp-lesson-text">
                <?php echo apply_filters( 'the_content', get_post_field( 'post_content', $lesson_id ) ); ?>
            </div>
            
            <?php if ( $pdf_url ) : ?>
                <div class="tcp-lesson-download">
                    <a href="<?php echo esc_url( $pdf_url ); ?>" class="button" download>
                        <?php echo TCP_Icons::get( 'download', 20 ); ?> <?php esc_html_e( 'Material herunterladen', 'theme-course-pro' ); ?>
                    </a>
                </div>
            <?php endif; ?>
            
            <?php if ( is_user_logged_in() ) : ?>
                <div class="tcp-lesson-actions">
                    <button class="tcp-btn tcp-btn-success tcp-complete-lesson" data-lesson-id="<?php echo intval( $lesson_id ); ?>">
                        <?php echo TCP_Icons::get( 'check-circle', 20 ); ?> <?php esc_html_e( 'Lektion abschließen', 'theme-course-pro' ); ?>
                    </button>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Single Template Override
     *
     * @param string $template Template Pfad
     * @return string
     */
    public function course_single_template( $template ) {
        global $post;
        
        if ( ! $post ) {
            return $template;
        }
        
        if ( $post->post_type === 'tcp_course' ) {
            $custom_template = TCP_PLUGIN_DIR . 'templates/single-tcp_course.php';
            if ( file_exists( $custom_template ) ) {
                return $custom_template;
            }
        }
        
        if ( $post->post_type === 'tcp_lesson' ) {
            $custom_template = TCP_PLUGIN_DIR . 'templates/single-tcp_lesson.php';
            if ( file_exists( $custom_template ) ) {
                return $custom_template;
            }
        }
        
        return $template;
    }

    /**
     * Archive Template Override
     *
     * @param string $template Template Pfad
     * @return string
     */
    public function course_archive_template( $template ) {
        if ( is_post_type_archive( 'tcp_course' ) ) {
            $custom_template = TCP_PLUGIN_DIR . 'templates/archive-tcp_course.php';
            if ( file_exists( $custom_template ) ) {
                return $custom_template;
            }
        }
        
        return $template;
    }

    /**
     * Body Classes hinzufügen
     *
     * @param array $classes CSS Klassen
     * @return array
     */
    public function body_classes( $classes ) {
        if ( is_singular( 'tcp_course' ) ) {
            $classes[] = 'tcp-single-course';
        }
        
        if ( is_singular( 'tcp_lesson' ) ) {
            $classes[] = 'tcp-single-lesson';
        }
        
        if ( is_post_type_archive( 'tcp_course' ) ) {
            $classes[] = 'tcp-course-archive';
        }
        
        return $classes;
    }

    /**
     * Lazy Loading Attribute zu Bildern hinzufügen
     *
     * @param array $attr Bild-Attribute
     * @param WP_Post $attachment Attachment Post
     * @return array
     */
    public function add_lazy_loading_attrs( $attr, $attachment ) {
        // Nur für Kurs-Bilder
        if ( ! isset( $attr['loading'] ) ) {
            $attr['loading'] = 'lazy';
        }
        
        // Decoding async für bessere Performance
        if ( ! isset( $attr['decoding'] ) ) {
            $attr['decoding'] = 'async';
        }
        
        return $attr;
    }

    /**
     * Lazy Loading Bild-Tag generieren
     * 
     * Ersetzt get_the_post_thumbnail() mit optimierter Version
     *
     * @param int    $post_id Post ID
     * @param string $size    Bildgröße
     * @param array  $attr    Zusätzliche Attribute
     * @return string HTML
     */
    public static function get_lazy_thumbnail( $post_id, $size = 'medium', $attr = array() ) {
        $defaults = array(
            'loading'  => 'lazy',
            'decoding' => 'async',
            'class'    => 'tcp-lazy-image',
        );
        
        $attr = wp_parse_args( $attr, $defaults );
        
        return get_the_post_thumbnail( $post_id, $size, $attr );
    }

    /**
     * Shortcode: Community / Diskussionen
     *
     * Usage: [tcp_community course_id="123"] or [tcp_community lesson_id="456"]
     *
     * @param array $atts Shortcode Attribute
     * @return string HTML
     * @since 1.3.0
     */
    public function shortcode_community( $atts ) {
        $atts = shortcode_atts( array(
            'course_id' => 0,
            'lesson_id' => 0,
        ), $atts, 'tcp_community' );

        // Try to get from current context
        $course_id = intval( $atts['course_id'] );
        $lesson_id = intval( $atts['lesson_id'] );
        
        // Auto-detect from query vars or current post
        if ( ! $course_id ) {
            $course_id = isset( $_GET['course_id'] ) ? intval( $_GET['course_id'] ) : 0;
        }
        if ( ! $lesson_id ) {
            $lesson_id = isset( $_GET['lesson_id'] ) ? intval( $_GET['lesson_id'] ) : 0;
        }
        
        // If on a course single page
        if ( ! $course_id && is_singular( 'tcp_course' ) ) {
            $course_id = get_the_ID();
        }
        
        // If on a lesson single page
        if ( ! $lesson_id && is_singular( 'tcp_lesson' ) ) {
            $lesson_id = get_the_ID();
            if ( ! $course_id ) {
                $course_id = get_post_meta( $lesson_id, '_tcp_lesson_course_id', true );
            }
        }

        // No course context
        if ( ! $course_id ) {
            return '<p class="tcp-community-error">' . 
                   esc_html__( 'Bitte geben Sie eine Kurs-ID an.', 'theme-course-pro' ) . 
                   '</p>';
        }

        // Check enrollment
        if ( ! is_user_logged_in() ) {
            return '<div class="tcp-community-login-required">' .
                   '<p>' . esc_html__( 'Bitte melden Sie sich an, um an Diskussionen teilzunehmen.', 'theme-course-pro' ) . '</p>' .
                   '<a href="' . esc_url( wp_login_url( get_permalink() ) ) . '" class="tcp-btn tcp-btn-primary">' .
                   esc_html__( 'Anmelden', 'theme-course-pro' ) . '</a>' .
                   '</div>';
        }

        // Check if user is enrolled in the course
        $has_access = TCP_Enrollment::instance()->has_access( get_current_user_id(), $course_id );
        if ( ! $has_access && ! current_user_can( 'edit_posts' ) ) {
            return '<div class="tcp-community-no-access">' .
                   '<p>' . esc_html__( 'Sie müssen in diesem Kurs eingeschrieben sein, um Diskussionen zu sehen.', 'theme-course-pro' ) . '</p>' .
                   '</div>';
        }

        // Enqueue community assets (in case not already loaded)
        wp_enqueue_style(
            $this->plugin_name . '-community',
            TCP_PLUGIN_URL . 'public/css/tcp-community.css',
            array( $this->plugin_name ),
            $this->version,
            'all'
        );
        
        wp_enqueue_script(
            $this->plugin_name . '-community',
            TCP_PLUGIN_URL . 'public/js/tcp-community.js',
            array( 'jquery', $this->plugin_name ),
            $this->version,
            true
        );

        // Load template
        ob_start();
        
        $template_path = TCP_PLUGIN_DIR . 'templates/partials/community-discussions.php';
        
        // Allow theme override
        $theme_template = locate_template( 'theme-course-pro/partials/community-discussions.php' );
        if ( $theme_template ) {
            $template_path = $theme_template;
        }
        
        if ( file_exists( $template_path ) ) {
            // Make variables available to template
            $nonce = wp_create_nonce( 'tcp_community_nonce' );
            include $template_path;
        } else {
            echo '<p class="tcp-community-error">' . 
                 esc_html__( 'Community-Template nicht gefunden.', 'theme-course-pro' ) . 
                 '</p>';
        }
        
        return ob_get_clean();
    }
}
