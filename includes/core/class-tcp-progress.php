<?php
/**
 * Progress Tracking Klasse
 * 
 * Verwaltet den Lernfortschritt der Schüler
 *
 * @package ThemeCoursePro
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TCP_Progress {

    /**
     * Instanz
     *
     * @var TCP_Progress
     */
    private static $instance = null;

    /**
     * Singleton Instanz
     *
     * @return TCP_Progress
     */
    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Konstruktor
     */
    private function __construct() {
        // AJAX Hooks
        add_action( 'wp_ajax_tcp_complete_lesson', array( $this, 'ajax_complete_lesson' ) );
        add_action( 'wp_ajax_tcp_get_progress', array( $this, 'ajax_get_progress' ) );
    }

    /**
     * Fortschritt für einen Kurs abrufen
     *
     * @param int $user_id User ID
     * @param int $course_id Kurs ID
     * @return object|null Fortschritts-Objekt
     */
    public function get_progress( $user_id, $course_id ) {
        global $wpdb;
        
        $progress = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tcp_progress 
             WHERE user_id = %d AND course_id = %d",
            $user_id,
            $course_id
        ) );
        
        return $progress;
    }

    /**
     * Fortschritt erstellen oder aktualisieren
     *
     * @param int $user_id User ID
     * @param int $course_id Kurs ID
     * @param array $data Fortschrittsdaten
     * @return bool|int ID bei Erfolg, false bei Fehler
     */
    public function update_progress( $user_id, $course_id, $data = array() ) {
        global $wpdb;
        
        $existing = $this->get_progress( $user_id, $course_id );
        
        $defaults = array(
            'current_lesson_id' => 0,
            'completed_lessons' => '[]',
            'progress_percent'  => 0,
            'status'            => 'in_progress',
            'last_activity'     => current_time( 'mysql' ),
        );
        
        $data = wp_parse_args( $data, $defaults );
        
        if ( $existing ) {
            // Update
            $result = $wpdb->update(
                $wpdb->prefix . 'tcp_progress',
                array(
                    'current_lesson_id' => $data['current_lesson_id'],
                    'completed_lessons' => $data['completed_lessons'],
                    'progress_percent'  => $data['progress_percent'],
                    'status'            => $data['status'],
                    'last_activity'     => $data['last_activity'],
                    'completed_at'      => $data['status'] === 'completed' ? current_time( 'mysql' ) : null,
                ),
                array( 'id' => $existing->id ),
                array( '%d', '%s', '%f', '%s', '%s', '%s' ),
                array( '%d' )
            );
            
            return $result !== false ? $existing->id : false;
        } else {
            // Insert
            $result = $wpdb->insert(
                $wpdb->prefix . 'tcp_progress',
                array(
                    'user_id'           => $user_id,
                    'course_id'         => $course_id,
                    'current_lesson_id' => $data['current_lesson_id'],
                    'completed_lessons' => $data['completed_lessons'],
                    'progress_percent'  => $data['progress_percent'],
                    'status'            => $data['status'],
                    'last_activity'     => $data['last_activity'],
                    'started_at'        => current_time( 'mysql' ),
                ),
                array( '%d', '%d', '%d', '%s', '%f', '%s', '%s', '%s' )
            );
            
            return $result ? $wpdb->insert_id : false;
        }
    }

    /**
     * Lektion als abgeschlossen markieren
     *
     * @param int $user_id User ID
     * @param int $lesson_id Lektion ID
     * @return bool|array Erfolg mit Fortschrittsdaten
     */
    public function complete_lesson( $user_id, $lesson_id ) {
        // Unterstütze beide Meta-Keys für Kompatibilität
        $course_id = get_post_meta( $lesson_id, '_tcp_course_id', true );
        if ( ! $course_id ) {
            $course_id = get_post_meta( $lesson_id, '_tcp_lesson_course_id', true );
        }
        
        if ( ! $course_id ) {
            return false;
        }
        
        // Prüfe ob eingeschrieben
        $enrollment = TCP_Enrollment::instance()->get_enrollment( $user_id, $course_id );
        if ( ! $enrollment || $enrollment->status !== 'active' ) {
            return false;
        }
        
        // Hole aktuellen Fortschritt
        $progress = $this->get_progress( $user_id, $course_id );
        $completed_lessons = $progress ? json_decode( $progress->completed_lessons, true ) : array();
        
        if ( ! is_array( $completed_lessons ) ) {
            $completed_lessons = array();
        }
        
        // Füge Lektion hinzu falls noch nicht abgeschlossen
        if ( ! in_array( $lesson_id, $completed_lessons ) ) {
            $completed_lessons[] = $lesson_id;
            
            // Punkte vergeben
            $this->award_points( $user_id, 'lesson_complete', $lesson_id );
        }
        
        // Berechne Fortschritt
        $total_lessons = $this->get_course_lesson_count( $course_id );
        $progress_percent = $total_lessons > 0 
            ? ( count( $completed_lessons ) / $total_lessons ) * 100 
            : 0;
        
        // Status bestimmen
        $status = $progress_percent >= 100 ? 'completed' : 'in_progress';
        
        // Fortschritt speichern
        $this->update_progress( $user_id, $course_id, array(
            'current_lesson_id' => $lesson_id,
            'completed_lessons' => wp_json_encode( $completed_lessons ),
            'progress_percent'  => $progress_percent,
            'status'            => $status,
        ) );
        
        // Bei Kursabschluss
        if ( $status === 'completed' && ( ! $progress || $progress->status !== 'completed' ) ) {
            $this->on_course_completed( $user_id, $course_id );
        }
        
        return array(
            'completed_lessons' => $completed_lessons,
            'progress_percent'  => $progress_percent,
            'status'            => $status,
            'course_completed'  => $status === 'completed',
        );
    }

    /**
     * Kurs-Fortschritt in Prozent abrufen
     *
     * @param int $user_id User ID
     * @param int $course_id Kurs ID
     * @return int Fortschritt in Prozent (0-100)
     */
    public function get_course_progress( $user_id, $course_id ) {
        $progress = $this->get_progress( $user_id, $course_id );
        
        if ( $progress && isset( $progress->progress_percent ) ) {
            return (int) $progress->progress_percent;
        }
        
        return 0;
    }

    /**
     * Anzahl der Lektionen eines Kurses
     *
     * @param int $course_id Kurs ID
     * @return int Anzahl
     */
    public function get_course_lesson_count( $course_id ) {
        $lessons = get_posts( array(
            'post_type'      => 'tcp_lesson',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'meta_query'     => array(
                'relation' => 'OR',
                array(
                    'key'   => '_tcp_course_id',
                    'value' => $course_id,
                ),
                array(
                    'key'   => '_tcp_lesson_course_id',
                    'value' => $course_id,
                ),
            ),
            'fields'         => 'ids',
        ) );
        
        return count( $lessons );
    }

    /**
     * Nächste Lektion ermitteln
     *
     * @param int $user_id User ID
     * @param int $course_id Kurs ID
     * @return int|null Lektion ID oder null
     */
    public function get_next_lesson( $user_id, $course_id ) {
        $progress = $this->get_progress( $user_id, $course_id );
        $completed = $progress ? json_decode( $progress->completed_lessons, true ) : array();
        
        if ( ! is_array( $completed ) ) {
            $completed = array();
        }
        
        // Hole alle Lektionen sortiert nach Reihenfolge - unterstütze beide Meta-Keys
        $lessons = get_posts( array(
            'post_type'      => 'tcp_lesson',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'meta_query'     => array(
                'relation' => 'OR',
                array(
                    'key'   => '_tcp_course_id',
                    'value' => $course_id,
                ),
                array(
                    'key'   => '_tcp_lesson_course_id',
                    'value' => $course_id,
                ),
            ),
            'meta_key'       => '_tcp_lesson_order',
            'orderby'        => 'meta_value_num',
            'order'          => 'ASC',
            'fields'         => 'ids',
        ) );
        
        foreach ( $lessons as $lesson_id ) {
            if ( ! in_array( $lesson_id, $completed ) ) {
                return $lesson_id;
            }
        }
        
        return null;
    }

    /**
     * Bei Kursabschluss
     *
     * @param int $user_id User ID
     * @param int $course_id Kurs ID
     */
    private function on_course_completed( $user_id, $course_id ) {
        // Punkte vergeben
        $this->award_points( $user_id, 'course_complete', $course_id );
        
        // Badge vergeben
        $this->maybe_award_badge( $user_id, 'course_complete' );
        
        // Zertifikat erstellen
        $this->create_certificate( $user_id, $course_id );
        
        // Action Hook für Erweiterungen
        do_action( 'tcp_course_completed', $user_id, $course_id );
    }

    /**
     * Punkte vergeben
     *
     * @param int    $user_id User ID
     * @param string $action Aktion
     * @param int    $reference_id Referenz ID
     */
    private function award_points( $user_id, $action, $reference_id = 0 ) {
        global $wpdb;
        
        $points_settings = array(
            'lesson_complete' => 10,
            'course_complete' => 100,
            'quiz_pass'       => 25,
            'quiz_perfect'    => 50,
            'daily_login'     => 5,
            'review_written'  => 20,
        );
        
        $points = isset( $points_settings[ $action ] ) ? $points_settings[ $action ] : 0;
        
        if ( $points > 0 ) {
            $wpdb->insert(
                $wpdb->prefix . 'tcp_points',
                array(
                    'user_id'      => $user_id,
                    'points'       => $points,
                    'action'       => $action,
                    'reference_id' => $reference_id,
                    'created_at'   => current_time( 'mysql' ),
                ),
                array( '%d', '%d', '%s', '%d', '%s' )
            );
            
            do_action( 'tcp_points_awarded', $user_id, $points, $action, $reference_id );
        }
    }

    /**
     * Badge prüfen und vergeben
     *
     * @param int    $user_id User ID
     * @param string $trigger Trigger-Event
     */
    private function maybe_award_badge( $user_id, $trigger ) {
        global $wpdb;
        
        // Zähle abgeschlossene Kurse
        $completed_courses = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_progress 
             WHERE user_id = %d AND status = 'completed'",
            $user_id
        ) );
        
        $badges_to_award = array();
        
        // Badges basierend auf abgeschlossenen Kursen
        if ( $completed_courses >= 1 ) {
            $badges_to_award[] = 'first_course';
        }
        if ( $completed_courses >= 5 ) {
            $badges_to_award[] = 'bookworm';
        }
        if ( $completed_courses >= 10 ) {
            $badges_to_award[] = 'expert';
        }
        
        foreach ( $badges_to_award as $badge_slug ) {
            // Prüfe ob Badge schon vergeben
            $badge = $wpdb->get_row( $wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}tcp_badges WHERE slug = %s",
                $badge_slug
            ) );
            
            if ( $badge ) {
                $existing = $wpdb->get_var( $wpdb->prepare(
                    "SELECT id FROM {$wpdb->prefix}tcp_user_badges 
                     WHERE user_id = %d AND badge_id = %d",
                    $user_id,
                    $badge->id
                ) );
                
                if ( ! $existing ) {
                    $wpdb->insert(
                        $wpdb->prefix . 'tcp_user_badges',
                        array(
                            'user_id'    => $user_id,
                            'badge_id'   => $badge->id,
                            'awarded_at' => current_time( 'mysql' ),
                        ),
                        array( '%d', '%d', '%s' )
                    );
                    
                    do_action( 'tcp_badge_awarded', $user_id, $badge->id );
                }
            }
        }
    }

    /**
     * Zertifikat erstellen
     *
     * @param int $user_id User ID
     * @param int $course_id Kurs ID
     * @return int|false Zertifikat ID
     */
    private function create_certificate( $user_id, $course_id ) {
        global $wpdb;
        
        // Prüfe ob Zertifikat bereits existiert
        $existing = $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}tcp_certificates 
             WHERE user_id = %d AND course_id = %d",
            $user_id,
            $course_id
        ) );
        
        if ( $existing ) {
            return $existing;
        }
        
        // Generiere eindeutige Zertifikat-Nummer
        $certificate_number = 'TCP-' . strtoupper( substr( md5( $user_id . $course_id . time() ), 0, 8 ) );
        
        $result = $wpdb->insert(
            $wpdb->prefix . 'tcp_certificates',
            array(
                'user_id'            => $user_id,
                'course_id'          => $course_id,
                'certificate_number' => $certificate_number,
                'issued_at'          => current_time( 'mysql' ),
            ),
            array( '%d', '%d', '%s', '%s' )
        );
        
        if ( $result ) {
            do_action( 'tcp_certificate_created', $wpdb->insert_id, $user_id, $course_id );
            return $wpdb->insert_id;
        }
        
        return false;
    }

    /**
     * Gesamtpunkte eines Users
     *
     * @param int $user_id User ID
     * @return int Gesamtpunkte
     */
    public function get_user_total_points( $user_id ) {
        global $wpdb;
        
        $total = $wpdb->get_var( $wpdb->prepare(
            "SELECT SUM(points) FROM {$wpdb->prefix}tcp_points WHERE user_id = %d",
            $user_id
        ) );
        
        return intval( $total );
    }

    /**
     * Badges eines Users
     *
     * @param int $user_id User ID
     * @return array Badges
     */
    public function get_user_badges( $user_id ) {
        global $wpdb;
        
        $badges = $wpdb->get_results( $wpdb->prepare( "
            SELECT b.*, ub.awarded_at
            FROM {$wpdb->prefix}tcp_user_badges ub
            INNER JOIN {$wpdb->prefix}tcp_badges b ON ub.badge_id = b.id
            WHERE ub.user_id = %d
            ORDER BY ub.awarded_at DESC
        ", $user_id ) );
        
        return $badges;
    }

    /**
     * Zertifikate eines Users
     *
     * @param int $user_id User ID
     * @return array Zertifikate
     */
    public function get_user_certificates( $user_id ) {
        global $wpdb;
        
        $certificates = $wpdb->get_results( $wpdb->prepare( "
            SELECT c.*, p.post_title as course_title
            FROM {$wpdb->prefix}tcp_certificates c
            INNER JOIN {$wpdb->posts} p ON c.course_id = p.ID
            WHERE c.user_id = %d
            ORDER BY c.issued_at DESC
        ", $user_id ) );
        
        return $certificates;
    }

    /**
     * AJAX: Lektion abschließen
     */
    public function ajax_complete_lesson() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        $lesson_id = isset( $_POST['lesson_id'] ) ? intval( $_POST['lesson_id'] ) : 0;
        
        if ( ! $lesson_id || ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'Ungültige Anfrage.', 'theme-course-pro' ) ) );
        }
        
        $result = $this->complete_lesson( get_current_user_id(), $lesson_id );
        
        if ( $result ) {
            wp_send_json_success( $result );
        } else {
            wp_send_json_error( array( 'message' => __( 'Fehler beim Speichern des Fortschritts.', 'theme-course-pro' ) ) );
        }
    }

    /**
     * AJAX: Fortschritt abrufen
     */
    public function ajax_get_progress() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        $course_id = isset( $_POST['course_id'] ) ? intval( $_POST['course_id'] ) : 0;
        
        if ( ! $course_id || ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'Ungültige Anfrage.', 'theme-course-pro' ) ) );
        }
        
        $progress = $this->get_progress( get_current_user_id(), $course_id );
        
        if ( $progress ) {
            wp_send_json_success( array(
                'progress_percent'  => $progress->progress_percent,
                'completed_lessons' => json_decode( $progress->completed_lessons, true ),
                'status'            => $progress->status,
                'current_lesson_id' => $progress->current_lesson_id,
            ) );
        } else {
            wp_send_json_success( array(
                'progress_percent'  => 0,
                'completed_lessons' => array(),
                'status'            => 'not_started',
                'current_lesson_id' => 0,
            ) );
        }
    }
}

// Globale Funktion für einfachen Zugriff
function tcp_progress() {
    return TCP_Progress::instance();
}
