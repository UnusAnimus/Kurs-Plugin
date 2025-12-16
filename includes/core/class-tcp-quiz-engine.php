<?php
/**
 * Quiz Engine Klasse
 * 
 * Verwaltet Quiz-Funktionalität inkl. verschiedener Fragetypen
 *
 * @package ThemeCoursePro
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TCP_Quiz_Engine {

    /**
     * Instanz
     *
     * @var TCP_Quiz_Engine
     */
    private static $instance = null;

    /**
     * Verfügbare Fragetypen
     *
     * @var array
     */
    private $question_types = array();

    /**
     * Singleton Instanz
     *
     * @return TCP_Quiz_Engine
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
        $this->register_question_types();
        $this->init_hooks();
    }

    /**
     * Fragetypen registrieren
     */
    private function register_question_types() {
        $this->question_types = array(
            'multiple_choice' => array(
                'label'       => __( 'Multiple Choice', 'theme-course-pro' ),
                'description' => __( 'Mehrere Antworten können richtig sein', 'theme-course-pro' ),
                'icon'        => 'check-square',
            ),
            'single_choice' => array(
                'label'       => __( 'Single Choice', 'theme-course-pro' ),
                'description' => __( 'Nur eine Antwort ist richtig', 'theme-course-pro' ),
                'icon'        => 'circle',
            ),
            'true_false' => array(
                'label'       => __( 'Wahr/Falsch', 'theme-course-pro' ),
                'description' => __( 'Ja oder Nein Fragen', 'theme-course-pro' ),
                'icon'        => 'toggle-left',
            ),
            'fill_blank' => array(
                'label'       => __( 'Lückentext', 'theme-course-pro' ),
                'description' => __( 'Fehlende Wörter einsetzen', 'theme-course-pro' ),
                'icon'        => 'edit-3',
            ),
            'short_answer' => array(
                'label'       => __( 'Kurzantwort', 'theme-course-pro' ),
                'description' => __( 'Freie Texteingabe', 'theme-course-pro' ),
                'icon'        => 'type',
            ),
            'matching' => array(
                'label'       => __( 'Zuordnung', 'theme-course-pro' ),
                'description' => __( 'Paare zuordnen', 'theme-course-pro' ),
                'icon'        => 'link',
            ),
            'ordering' => array(
                'label'       => __( 'Reihenfolge', 'theme-course-pro' ),
                'description' => __( 'Elemente in richtige Reihenfolge bringen', 'theme-course-pro' ),
                'icon'        => 'list',
            ),
            'essay' => array(
                'label'       => __( 'Essay/Aufsatz', 'theme-course-pro' ),
                'description' => __( 'Längere Textantwort (manuelle Bewertung)', 'theme-course-pro' ),
                'icon'        => 'file-text',
            ),
        );
        
        // Filter für benutzerdefinierte Fragetypen
        $this->question_types = apply_filters( 'tcp_question_types', $this->question_types );
    }

    /**
     * Hooks initialisieren
     */
    private function init_hooks() {
        // AJAX Handlers
        add_action( 'wp_ajax_tcp_start_quiz', array( $this, 'ajax_start_quiz' ) );
        add_action( 'wp_ajax_tcp_resume_quiz', array( $this, 'ajax_resume_quiz' ) );
        add_action( 'wp_ajax_tcp_submit_answer', array( $this, 'ajax_submit_answer' ) );
        add_action( 'wp_ajax_tcp_finish_quiz', array( $this, 'ajax_finish_quiz' ) );
        add_action( 'wp_ajax_tcp_get_quiz_results', array( $this, 'ajax_get_results' ) );
        
        // Shortcodes
        add_shortcode( 'tcp_quiz', array( $this, 'shortcode_quiz' ) );
    }

    /**
     * Fragetypen abrufen
     *
     * @return array
     */
    public function get_question_types() {
        return $this->question_types;
    }

    /**
     * Quiz starten
     *
     * @param int $user_id User ID
     * @param int $quiz_id Quiz ID
     * @return array|WP_Error Versuchs-Daten oder Fehler
     */
    public function start_quiz( $user_id, $quiz_id ) {
        global $wpdb;
        
        // Prüfe ob Quiz existiert
        $quiz = get_post( $quiz_id );
        if ( ! $quiz || $quiz->post_type !== 'tcp_quiz' ) {
            return new WP_Error( 'invalid_quiz', __( 'Quiz nicht gefunden.', 'theme-course-pro' ) );
        }
        
        // Quiz-Einstellungen
        $settings = $this->get_quiz_settings( $quiz_id );
        
        // Prüfe Versuche
        if ( $settings['max_attempts'] > 0 ) {
            $attempts_count = $this->get_user_attempts_count( $user_id, $quiz_id );
            if ( $attempts_count >= $settings['max_attempts'] ) {
                return new WP_Error( 'max_attempts', __( 'Maximale Anzahl an Versuchen erreicht.', 'theme-course-pro' ) );
            }
        }
        
        // Prüfe ob bereits ein aktiver Versuch läuft
        $active_attempt = $this->get_active_attempt( $user_id, $quiz_id );
        if ( $active_attempt ) {
            return array(
                'attempt_id'    => $active_attempt->id,
                'started_at'    => $active_attempt->started_at,
                'time_remaining' => $this->calculate_time_remaining( $active_attempt, $settings ),
                'current_question' => $active_attempt->current_question,
                'resumed'       => true,
            );
        }
        
        // Fragen laden und ggf. mischen
        $questions = $this->get_quiz_questions( $quiz_id );
        
        if ( $settings['randomize_questions'] ) {
            shuffle( $questions );
        }
        
        if ( $settings['question_limit'] > 0 && count( $questions ) > $settings['question_limit'] ) {
            $questions = array_slice( $questions, 0, $settings['question_limit'] );
        }
        
        // Neuen Versuch erstellen
        $result = $wpdb->insert(
            $wpdb->prefix . 'tcp_quiz_attempts',
            array(
                'user_id'          => $user_id,
                'quiz_id'          => $quiz_id,
                'started_at'       => current_time( 'mysql' ),
                'questions_order'  => wp_json_encode( wp_list_pluck( $questions, 'id' ) ),
                'answers'          => '{}',
                'current_question' => 0,
                'status'           => 'in_progress',
            ),
            array( '%d', '%d', '%s', '%s', '%s', '%d', '%s' )
        );
        
        if ( ! $result ) {
            return new WP_Error( 'db_error', __( 'Fehler beim Starten des Quiz.', 'theme-course-pro' ) );
        }
        
        $attempt_id = $wpdb->insert_id;
        
        do_action( 'tcp_quiz_started', $attempt_id, $user_id, $quiz_id );
        
        // Alle Fragen für Frontend formatieren
        $formatted_questions = array();
        foreach ( $questions as $question ) {
            $formatted_questions[] = $this->format_question_for_display( $question, $settings );
        }
        
        return array(
            'attempt_id'     => $attempt_id,
            'started_at'     => current_time( 'mysql' ),
            'time_limit'     => $settings['time_limit'],
            'total_questions' => count( $questions ),
            'questions'      => $formatted_questions,
        );
    }

    /**
     * Antwort einreichen
     *
     * @param int   $attempt_id Versuchs-ID
     * @param int   $question_id Fragen-ID
     * @param mixed $answer Antwort
     * @return array|WP_Error Ergebnis
     */
    public function submit_answer( $attempt_id, $question_id, $answer ) {
        global $wpdb;
        
        $attempt = $this->get_attempt( $attempt_id );
        
        if ( ! $attempt || $attempt->status !== 'in_progress' ) {
            return new WP_Error( 'invalid_attempt', __( 'Ungültiger Versuch.', 'theme-course-pro' ) );
        }
        
        // Quiz-Einstellungen
        $settings = $this->get_quiz_settings( $attempt->quiz_id );
        
        // Zeitlimit prüfen
        if ( $settings['time_limit'] > 0 ) {
            $time_remaining = $this->calculate_time_remaining( $attempt, $settings );
            if ( $time_remaining <= 0 ) {
                $this->finish_quiz( $attempt_id, true ); // Auto-Submit
                return new WP_Error( 'time_expired', __( 'Die Zeit ist abgelaufen.', 'theme-course-pro' ) );
            }
        }
        
        // Antwort speichern
        $answers = json_decode( $attempt->answers, true ) ?: array();
        $answers[ $question_id ] = array(
            'answer'      => $answer,
            'answered_at' => current_time( 'mysql' ),
        );
        
        // Sofortige Bewertung wenn aktiviert
        if ( $settings['instant_feedback'] ) {
            $question = $this->get_question( $question_id );
            $result = $this->evaluate_answer( $question, $answer );
            $answers[ $question_id ]['is_correct'] = $result['is_correct'];
            $answers[ $question_id ]['points'] = $result['points'];
        }
        
        // Nächste Frage ermitteln
        $questions_order = json_decode( $attempt->questions_order, true );
        $current_index = array_search( $question_id, $questions_order );
        $next_index = $current_index + 1;
        
        $wpdb->update(
            $wpdb->prefix . 'tcp_quiz_attempts',
            array(
                'answers'          => wp_json_encode( $answers ),
                'current_question' => $next_index,
            ),
            array( 'id' => $attempt_id ),
            array( '%s', '%d' ),
            array( '%d' )
        );
        
        $response = array(
            'saved'            => true,
            'current_question' => $next_index,
            'total_questions'  => count( $questions_order ),
            'is_last'          => $next_index >= count( $questions_order ),
        );
        
        // Sofortiges Feedback
        if ( $settings['instant_feedback'] ) {
            $response['feedback'] = array(
                'is_correct'   => $answers[ $question_id ]['is_correct'],
                'points'       => $answers[ $question_id ]['points'],
                'explanation'  => $this->get_question_explanation( $question_id ),
            );
        }
        
        // Nächste Frage laden
        if ( ! $response['is_last'] ) {
            $next_question_id = $questions_order[ $next_index ];
            $next_question = $this->get_question( $next_question_id );
            $response['next_question'] = $this->format_question_for_display( $next_question, $settings );
        }
        
        return $response;
    }

    /**
     * Quiz beenden
     *
     * @param int  $attempt_id Versuchs-ID
     * @param bool $auto_submit Automatisch beendet (Zeitablauf)
     * @return array|WP_Error Ergebnis
     */
    public function finish_quiz( $attempt_id, $auto_submit = false ) {
        global $wpdb;
        
        $attempt = $this->get_attempt( $attempt_id );
        
        if ( ! $attempt ) {
            return new WP_Error( 'invalid_attempt', __( 'Ungültiger Versuch.', 'theme-course-pro' ) );
        }
        
        if ( $attempt->status === 'completed' ) {
            return $this->get_quiz_results( $attempt_id );
        }
        
        // Alle Antworten bewerten
        $answers = json_decode( $attempt->answers, true ) ?: array();
        $questions_order = json_decode( $attempt->questions_order, true );
        
        $total_points = 0;
        $earned_points = 0;
        $correct_count = 0;
        $detailed_results = array();
        $has_pending_essays = false;
        
        foreach ( $questions_order as $question_id ) {
            $question = $this->get_question( $question_id );
            $question_points = isset( $question['points'] ) ? intval( $question['points'] ) : 1;
            $total_points += $question_points;
            
            $user_answer = isset( $answers[ $question_id ] ) ? $answers[ $question_id ]['answer'] : null;
            $result = $this->evaluate_answer( $question, $user_answer );
            
            // Prüfe ob Essay-Frage unbewertetet ist
            if ( $question['type'] === 'essay' && $result['is_correct'] === null ) {
                $has_pending_essays = true;
            }
            
            $earned_points += $result['points'];
            if ( $result['is_correct'] === true ) {
                $correct_count++;
            }
            
            // Antworten als Text für bessere Lesbarkeit
            $user_answer_text = $this->format_answer_for_results( $question, $user_answer );
            $correct_answer_text = $this->format_correct_answer_for_results( $question );
            
            $detailed_results[ $question_id ] = array(
                'question'       => isset( $question['question'] ) ? $question['question'] : $question['text'],
                'type'           => $question['type'],
                'user_answer'    => $user_answer_text,
                'correct_answer' => $correct_answer_text,
                'is_correct'     => $result['is_correct'],
                'points'         => $result['points'],
                'max_points'     => $question_points,
                'explanation'    => isset( $question['explanation'] ) ? $question['explanation'] : '',
                'pending_review' => $question['type'] === 'essay' && $result['is_correct'] === null,
            );
        }
        
        // Prozentsatz berechnen (vorläufig bei Essays)
        $score = $total_points > 0 ? ( $earned_points / $total_points ) * 100 : 0;
        
        // Status: pending_review wenn Essays noch bewertet werden müssen
        
        // Quiz-Einstellungen für Bestehen
        $settings = $this->get_quiz_settings( $attempt->quiz_id );
        $passed = $score >= $settings['passing_score'];
        
        // Versuch aktualisieren
        // Status festlegen: pending_review wenn Essays vorhanden, sonst completed
        $status = $has_pending_essays ? 'pending_review' : 'completed';
        
        $wpdb->update(
            $wpdb->prefix . 'tcp_quiz_attempts',
            array(
                'status'       => $status,
                'completed_at' => current_time( 'mysql' ),
                'score'        => $score,
                'points_earned' => $earned_points,
                'points_total' => $total_points,
                'passed'       => $passed ? 1 : 0,
                'answers'      => wp_json_encode( $answers ),
            ),
            array( 'id' => $attempt_id ),
            array( '%s', '%s', '%f', '%d', '%d', '%d', '%s' ),
            array( '%d' )
        );
        
        // Kursfortschritt aktualisieren - unterstütze beide Meta-Keys für Kompatibilität
        $course_id = get_post_meta( $attempt->quiz_id, '_tcp_quiz_course_id', true );
        if ( ! $course_id ) {
            $course_id = get_post_meta( $attempt->quiz_id, '_tcp_course_id', true );
        }
        
        // Nur triggern wenn keine Essays ausstehen
        if ( ! $has_pending_essays ) {
            if ( $course_id && $passed ) {
                do_action( 'tcp_quiz_passed', $attempt_id, $attempt->user_id, $attempt->quiz_id, $score );
            }
            
            do_action( 'tcp_quiz_completed', $attempt_id, $attempt->user_id, $attempt->quiz_id, $score, $passed );
        } else {
            // Hook für ausstehende Essay-Bewertung
            do_action( 'tcp_quiz_pending_review', $attempt_id, $attempt->user_id, $attempt->quiz_id );
        }
        
        // Prüfe ob Wiederholung möglich ist
        $attempts_count = $this->get_user_attempts_count( $attempt->user_id, $attempt->quiz_id );
        $can_retry = $settings['max_attempts'] == 0 || $attempts_count < $settings['max_attempts'];
        
        // Gamification-Punkte berechnen (für Anzeige im Frontend) - nur wenn nicht pending
        $gamification_points = 0;
        if ( ! $has_pending_essays && $passed && class_exists( 'TCP_Gamification' ) ) {
            $gamification = TCP_Gamification::instance();
            if ( $gamification->is_enabled() ) {
                $point_values = apply_filters( 'tcp_point_values', array(
                    'quiz_pass'    => 25,
                    'quiz_perfect' => 50,
                ) );
                $gamification_points = $point_values['quiz_pass'];
                if ( $score >= 100 ) {
                    $gamification_points += $point_values['quiz_perfect'];
                }
            }
        }
        
        // Prüfe ob Zertifikat generiert wurde
        $certificate_generated = false;
        $certificate_url = '';
        if ( ! $has_pending_essays && $passed ) {
            $certificate_enabled = get_post_meta( $attempt->quiz_id, '_tcp_quiz_certificate', true );
            if ( $certificate_enabled === '1' && class_exists( 'TCP_Certificates' ) ) {
                $certificates = TCP_Certificates::instance();
                $certificate = $certificates->get_user_quiz_certificate( $attempt->user_id, $attempt->quiz_id );
                if ( $certificate ) {
                    $certificate_generated = true;
                    $certificate_url = home_url( '/zertifikat/' . $certificate->certificate_number );
                }
            }
        }
        
        return array(
            'completed'            => ! $has_pending_essays,
            'pending_review'       => $has_pending_essays,
            'score'                => round( $score, 1 ),
            'passed'               => $has_pending_essays ? null : $passed,
            'passing_score'        => $settings['passing_score'],
            'points_earned'        => $earned_points,
            'points_total'         => $total_points,
            'gamification_points'  => $gamification_points,
            'correct_count'        => $correct_count,
            'wrong_count'          => count( $questions_order ) - $correct_count,
            'total_questions'      => count( $questions_order ),
            'time_taken'           => $this->calculate_time_taken( $attempt ),
            'detailed_results'     => $settings['show_answers'] ? $detailed_results : null,
            'auto_submitted'       => $auto_submit,
            'can_retry'            => ! $has_pending_essays && $can_retry && ! $passed,
            'pending_message'      => $has_pending_essays ? __( 'Dein Quiz enthält Essay-Fragen, die manuell bewertet werden müssen. Du erhältst eine Benachrichtigung, sobald die Bewertung abgeschlossen ist.', 'theme-course-pro' ) : '',
            'certificate_generated' => $certificate_generated,
            'certificate_url'      => $certificate_url,
        );
    }

    /**
     * Antwort bewerten
     *
     * @param array $question Frage-Daten
     * @param mixed $user_answer Benutzerantwort
     * @return array Bewertungsergebnis
     */
    private function evaluate_answer( $question, $user_answer ) {
        $type = $question['type'];
        $points = isset( $question['points'] ) ? intval( $question['points'] ) : 1;
        
        // Korrekte Antwort(en) ermitteln - unterstütze beide Formate
        $correct_answer = null;
        
        if ( isset( $question['correct_answer'] ) ) {
            $correct_answer = $question['correct_answer'];
        } elseif ( isset( $question['options'] ) || isset( $question['answers'] ) ) {
            // Format: options/answers Array mit 'correct' Boolean
            $options = $question['options'] ?? $question['answers'] ?? array();
            $correct_indices = array();
            
            foreach ( $options as $index => $option ) {
                if ( is_array( $option ) && ! empty( $option['correct'] ) ) {
                    $correct_indices[] = $index;
                }
            }
            
            // Bei Single Choice nur ein Index, bei Multiple Choice Array
            if ( count( $correct_indices ) === 1 ) {
                $correct_answer = $correct_indices[0];
            } else {
                $correct_answer = $correct_indices;
            }
        }
        
        $is_correct = false;
        $earned_points = 0;
        
        // User-Antwort deserialisieren falls nötig
        if ( is_string( $user_answer ) ) {
            $decoded = json_decode( $user_answer, true );
            if ( $decoded !== null ) {
                $user_answer = $decoded;
            }
        }
        
        switch ( $type ) {
            case 'single_choice':
            case 'true_false':
                $is_correct = $user_answer === $correct_answer || 
                             (string) $user_answer === (string) $correct_answer;
                $earned_points = $is_correct ? $points : 0;
                break;
                
            case 'multiple_choice':
                if ( is_array( $correct_answer ) ) {
                    $user_arr = is_array( $user_answer ) ? $user_answer : array( $user_answer );
                    
                    // In Integers konvertieren
                    $user_arr = array_map( 'intval', $user_arr );
                    $correct_arr = array_map( 'intval', $correct_answer );
                    
                    sort( $user_arr );
                    sort( $correct_arr );
                    
                    $is_correct = $user_arr === $correct_arr;
                    
                    // Teilpunkte für teilweise richtige Antworten
                    if ( ! $is_correct && ! empty( $user_arr ) ) {
                        $correct_selected = array_intersect( $user_arr, $correct_arr );
                        $wrong_selected = array_diff( $user_arr, $correct_arr );
                        
                        // Punkte für richtige minus Abzug für falsche
                        $partial = ( count( $correct_selected ) / count( $correct_arr ) ) * $points;
                        $penalty = ( count( $wrong_selected ) / count( $correct_arr ) ) * $points * 0.5;
                        $earned_points = max( 0, $partial - $penalty );
                    }
                    $earned_points = $is_correct ? $points : $earned_points;
                } else {
                    // Single correct answer
                    $is_correct = intval( $user_answer ) === intval( $correct_answer );
                    $earned_points = $is_correct ? $points : 0;
                }
                break;
                
            case 'fill_blank':
            case 'short_answer':
                // Flexible Textvergleich
                $user_answer_clean = $this->normalize_text( $user_answer );
                
                if ( is_array( $correct_answer ) ) {
                    // Mehrere akzeptierte Antworten
                    foreach ( $correct_answer as $accepted ) {
                        if ( $this->normalize_text( $accepted ) === $user_answer_clean ) {
                            $is_correct = true;
                            break;
                        }
                    }
                } else {
                    $is_correct = $this->normalize_text( $correct_answer ) === $user_answer_clean;
                }
                $earned_points = $is_correct ? $points : 0;
                break;
                
            case 'matching':
                // Für Matching: correct_answer ist ein Array {left_index => right_index}
                // Die korrekte Zuordnung ist: links[0] -> rechts[0], links[1] -> rechts[1], etc.
                if ( is_array( $user_answer ) ) {
                    $left_items = isset( $question['left_items'] ) ? $question['left_items'] : array();
                    $correct_matches = 0;
                    $total_pairs = count( $left_items );
                    
                    foreach ( $user_answer as $left_index => $right_index ) {
                        // Korrekt wenn left_index == right_index (gleiche Position = gleiches Paar)
                        if ( intval( $left_index ) === intval( $right_index ) ) {
                            $correct_matches++;
                        }
                    }
                    
                    $is_correct = $correct_matches === $total_pairs && count( $user_answer ) === $total_pairs;
                    $earned_points = $total_pairs > 0 ? ( $correct_matches / $total_pairs ) * $points : 0;
                }
                break;
                
            case 'ordering':
                // Für Ordering: korrekte Reihenfolge ist [0, 1, 2, 3, ...]
                if ( is_array( $user_answer ) ) {
                    $items = isset( $question['items'] ) ? $question['items'] : array();
                    $correct_order = range( 0, count( $items ) - 1 );
                    
                    // User-Antwort in Integers konvertieren
                    $user_order = array_map( 'intval', $user_answer );
                    
                    $is_correct = $user_order === $correct_order;
                    $earned_points = $is_correct ? $points : 0;
                }
                break;
                
            case 'essay':
                // Essay muss manuell bewertet werden
                $is_correct = null; // Pending
                $earned_points = 0;
                break;
        }
        
        return array(
            'is_correct' => $is_correct,
            'points'     => round( $earned_points, 2 ),
        );
    }

    /**
     * Benutzerantwort für Ergebnisanzeige formatieren
     *
     * @param array $question Frage
     * @param mixed $user_answer Benutzerantwort
     * @return string Formatierte Antwort
     */
    private function format_answer_for_results( $question, $user_answer ) {
        if ( $user_answer === null || $user_answer === '' ) {
            return __( 'Keine Antwort', 'theme-course-pro' );
        }
        
        $options = isset( $question['options'] ) ? $question['options'] : 
                  ( isset( $question['answers'] ) ? $question['answers'] : array() );
        
        switch ( $question['type'] ) {
            case 'multiple_choice':
            case 'single_choice':
                if ( is_array( $user_answer ) ) {
                    $texts = array();
                    foreach ( $user_answer as $index ) {
                        if ( isset( $options[ $index ] ) ) {
                            $opt = $options[ $index ];
                            $texts[] = is_array( $opt ) ? $opt['text'] : $opt;
                        }
                    }
                    return implode( ', ', $texts );
                } else {
                    $index = intval( $user_answer );
                    if ( isset( $options[ $index ] ) ) {
                        $opt = $options[ $index ];
                        return is_array( $opt ) ? $opt['text'] : $opt;
                    }
                }
                return strval( $user_answer );
                
            case 'true_false':
                if ( $user_answer === 0 || $user_answer === '0' || $user_answer === 'true' || $user_answer === true ) {
                    return __( 'Wahr', 'theme-course-pro' );
                }
                return __( 'Falsch', 'theme-course-pro' );
                
            case 'fill_blank':
                if ( is_array( $user_answer ) ) {
                    return implode( ', ', array_filter( $user_answer ) );
                }
                return strval( $user_answer );
                
            case 'matching':
                // Formatiere Matching-Antworten als lesbare Zuordnungen
                if ( is_array( $user_answer ) ) {
                    $left_items = isset( $question['left_items'] ) ? $question['left_items'] : array();
                    $right_items = isset( $question['right_items'] ) ? $question['right_items'] : array();
                    $pairs = array();
                    
                    foreach ( $user_answer as $left_idx => $right_idx ) {
                        $left_text = isset( $left_items[ $left_idx ] ) ? $left_items[ $left_idx ] : '?';
                        $right_text = isset( $right_items[ $right_idx ] ) ? $right_items[ $right_idx ] : '?';
                        $pairs[] = $left_text . ' → ' . $right_text;
                    }
                    return implode( ' | ', $pairs );
                }
                return __( 'Keine Zuordnung', 'theme-course-pro' );
                
            case 'ordering':
                // Formatiere Ordering-Antworten als nummerierte Liste
                if ( is_array( $user_answer ) ) {
                    $items = isset( $question['items'] ) ? $question['items'] : array();
                    $ordered = array();
                    
                    foreach ( $user_answer as $position => $original_idx ) {
                        $text = isset( $items[ $original_idx ] ) ? $items[ $original_idx ] : '?';
                        $ordered[] = ( $position + 1 ) . '. ' . $text;
                    }
                    return implode( ' → ', $ordered );
                }
                return __( 'Keine Reihenfolge', 'theme-course-pro' );
                
            default:
                if ( is_array( $user_answer ) ) {
                    return implode( ', ', $user_answer );
                }
                return strval( $user_answer );
        }
    }

    /**
     * Korrekte Antwort für Ergebnisanzeige formatieren
     *
     * @param array $question Frage
     * @return string Formatierte Antwort
     */
    private function format_correct_answer_for_results( $question ) {
        $options = isset( $question['options'] ) ? $question['options'] : 
                  ( isset( $question['answers'] ) ? $question['answers'] : array() );
        
        switch ( $question['type'] ) {
            case 'multiple_choice':
            case 'single_choice':
                $correct_texts = array();
                foreach ( $options as $option ) {
                    if ( is_array( $option ) && ! empty( $option['correct'] ) ) {
                        $correct_texts[] = $option['text'];
                    }
                }
                return implode( ', ', $correct_texts );
                
            case 'true_false':
                $correct = isset( $question['correct'] ) ? $question['correct'] : 
                          ( isset( $question['correct_answer'] ) ? $question['correct_answer'] : 'true' );
                return $correct === 'true' || $correct === true ? __( 'Wahr', 'theme-course-pro' ) : __( 'Falsch', 'theme-course-pro' );
                
            case 'fill_blank':
            case 'short_answer':
                if ( isset( $question['correct_answer'] ) ) {
                    if ( is_array( $question['correct_answer'] ) ) {
                        return implode( ' / ', $question['correct_answer'] );
                    }
                    return $question['correct_answer'];
                }
                return '';
                
            case 'matching':
                // Korrekte Zuordnung: Index 0 → 0, Index 1 → 1, etc.
                $left_items = isset( $question['left_items'] ) ? $question['left_items'] : array();
                $right_items = isset( $question['right_items'] ) ? $question['right_items'] : array();
                $pairs = array();
                
                foreach ( $left_items as $idx => $left_text ) {
                    $right_text = isset( $right_items[ $idx ] ) ? $right_items[ $idx ] : '?';
                    $pairs[] = $left_text . ' → ' . $right_text;
                }
                return implode( ' | ', $pairs );
                
            case 'ordering':
                // Korrekte Reihenfolge ist die gespeicherte Reihenfolge
                $items = isset( $question['items'] ) ? $question['items'] : array();
                $ordered = array();
                
                foreach ( $items as $idx => $text ) {
                    $ordered[] = ( $idx + 1 ) . '. ' . $text;
                }
                return implode( ' → ', $ordered );
                
            default:
                if ( isset( $question['correct_answer'] ) ) {
                    if ( is_array( $question['correct_answer'] ) ) {
                        return implode( ', ', $question['correct_answer'] );
                    }
                    return strval( $question['correct_answer'] );
                }
                return '';
        }
    }

    /**
     * Text normalisieren für Vergleich
     *
     * @param string $text Text
     * @return string Normalisierter Text
     */
    private function normalize_text( $text ) {
        $text = mb_strtolower( trim( $text ) );
        $text = preg_replace( '/\s+/', ' ', $text );
        return $text;
    }

    /**
     * Quiz-Einstellungen abrufen
     *
     * @param int $quiz_id Quiz ID
     * @return array Einstellungen
     */
    public function get_quiz_settings( $quiz_id ) {
        $defaults = array(
            'time_limit'          => 0, // Minuten, 0 = unbegrenzt
            'max_attempts'        => 0, // 0 = unbegrenzt
            'passing_score'       => 60, // Prozent
            'randomize_questions' => false,
            'randomize_answers'   => false,
            'question_limit'      => 0, // 0 = alle
            'instant_feedback'    => false,
            'show_answers'        => true, // Nach Abschluss
            'allow_review'        => true,
        );
        
        // Versuche zuerst das Einstellungs-Array
        $saved = get_post_meta( $quiz_id, '_tcp_quiz_settings', true );
        
        if ( is_array( $saved ) && ! empty( $saved ) ) {
            return wp_parse_args( $saved, $defaults );
        }
        
        // Falls kein Array, lade einzelne Meta-Felder (Admin-UI Kompatibilität)
        $settings = $defaults;
        
        // Zeitlimit
        $time_limit = get_post_meta( $quiz_id, '_tcp_quiz_time_limit', true );
        if ( $time_limit === '' ) {
            $time_limit = get_post_meta( $quiz_id, '_tcp_time_limit', true );
        }
        if ( $time_limit !== '' ) {
            $settings['time_limit'] = intval( $time_limit );
        }
        
        // Max Versuche
        $max_attempts = get_post_meta( $quiz_id, '_tcp_quiz_max_attempts', true );
        if ( $max_attempts === '' ) {
            $max_attempts = get_post_meta( $quiz_id, '_tcp_max_attempts', true );
        }
        if ( $max_attempts !== '' ) {
            $settings['max_attempts'] = intval( $max_attempts );
        }
        
        // Bestehensgrenze
        $passing_score = get_post_meta( $quiz_id, '_tcp_quiz_passing_score', true );
        if ( $passing_score === '' ) {
            $passing_score = get_post_meta( $quiz_id, '_tcp_passing_score', true );
        }
        if ( $passing_score !== '' ) {
            $settings['passing_score'] = intval( $passing_score );
        }
        
        // Fragen zufällig anordnen
        $randomize = get_post_meta( $quiz_id, '_tcp_quiz_randomize', true );
        if ( $randomize === '' ) {
            $randomize = get_post_meta( $quiz_id, '_tcp_randomize_questions', true );
        }
        $settings['randomize_questions'] = $randomize === '1' || $randomize === 'yes' || $randomize === true;
        
        // Antworten zufällig anordnen
        $randomize_answers = get_post_meta( $quiz_id, '_tcp_quiz_randomize_answers', true );
        $settings['randomize_answers'] = $randomize_answers === '1' || $randomize_answers === 'yes' || $randomize_answers === true;
        
        // Antworten anzeigen nach Abschluss
        $show_correct = get_post_meta( $quiz_id, '_tcp_quiz_show_correct', true );
        if ( $show_correct === '' ) {
            $show_correct = get_post_meta( $quiz_id, '_tcp_show_answers', true );
        }
        if ( $show_correct !== '' ) {
            $settings['show_answers'] = $show_correct === '1' || $show_correct === 'yes' || $show_correct === true;
        }
        
        return $settings;
    }

    /**
     * Quiz-Fragen abrufen
     *
     * @param int $quiz_id Quiz ID
     * @return array Fragen
     */
    public function get_quiz_questions( $quiz_id ) {
        // Versuche beide Meta-Keys (für Kompatibilität)
        $questions = get_post_meta( $quiz_id, '_tcp_questions', true );
        
        if ( empty( $questions ) || ! is_array( $questions ) ) {
            $questions = get_post_meta( $quiz_id, '_tcp_quiz_questions', true );
        }
        
        if ( ! is_array( $questions ) ) {
            return array();
        }
        
        // IDs hinzufügen und Felder normalisieren
        foreach ( $questions as $index => &$question ) {
            if ( ! isset( $question['id'] ) ) {
                $question['id'] = $quiz_id . '_' . $index;
            }
            // Normalisiere: 'text' -> 'question' für Kompatibilität
            if ( isset( $question['text'] ) && ! isset( $question['question'] ) ) {
                $question['question'] = $question['text'];
            }
            // Normalisiere: 'answers' -> 'options' für Kompatibilität
            if ( isset( $question['answers'] ) && ! isset( $question['options'] ) ) {
                $question['options'] = $question['answers'];
            }
        }
        
        return $questions;
    }

    /**
     * Einzelne Frage abrufen
     *
     * @param string $question_id Fragen-ID
     * @return array|null Frage
     */
    private function get_question( $question_id ) {
        $parts = explode( '_', $question_id );
        $quiz_id = intval( $parts[0] );
        $index = isset( $parts[1] ) ? intval( $parts[1] ) : 0;
        
        $questions = $this->get_quiz_questions( $quiz_id );
        
        return isset( $questions[ $index ] ) ? $questions[ $index ] : null;
    }

    /**
     * Frage für Anzeige formatieren
     *
     * @param array $question Frage
     * @param array $settings Quiz-Einstellungen (optional)
     * @return array Formatierte Frage
     */
    private function format_question_for_display( $question, $settings = array() ) {
        // Fallbacks für verschiedene Feldnamen
        $question_text = isset( $question['question'] ) ? $question['question'] : 
                        ( isset( $question['text'] ) ? $question['text'] : '' );
        $options = isset( $question['options'] ) ? $question['options'] : 
                  ( isset( $question['answers'] ) ? $question['answers'] : array() );
        
        $formatted = array(
            'id'       => $question['id'],
            'type'     => $question['type'],
            'question' => $question_text,
            'points'   => isset( $question['points'] ) ? $question['points'] : 1,
        );
        
        // Prüfen ob Antworten randomisiert werden sollen
        $randomize_answers = ! empty( $settings['randomize_answers'] );
        
        // Antwortoptionen (ohne korrekte Antwort!)
        if ( is_array( $options ) && ! empty( $options ) ) {
            $formatted['options'] = array();
            $correct_count = 0;
            
            // Erst alle Optionen mit Original-Index sammeln
            $indexed_options = array();
            foreach ( $options as $index => $option ) {
                // Nur Text weitergeben, nicht ob korrekt
                if ( is_array( $option ) ) {
                    $indexed_options[] = array(
                        'text'           => $option['text'] ?? $option[0] ?? '',
                        'original_index' => $index,
                    );
                    // Zähle korrekte Antworten
                    if ( ! empty( $option['correct'] ) ) {
                        $correct_count++;
                    }
                } else {
                    $indexed_options[] = array(
                        'text'           => $option,
                        'original_index' => $index,
                    );
                }
            }
            
            // Randomisieren wenn aktiviert
            if ( $randomize_answers && count( $indexed_options ) > 1 ) {
                shuffle( $indexed_options );
            }
            
            $formatted['options'] = $indexed_options;
            
            // Sende die Anzahl korrekter Antworten (nicht welche!)
            // Damit das Frontend weiß ob Single- oder Multi-Select
            $formatted['correct_count'] = $correct_count;
            $formatted['allow_multiple'] = $correct_count > 1;
        }
        
        // Hinweis
        if ( isset( $question['hint'] ) && ! empty( $question['hint'] ) ) {
            $formatted['hint'] = $question['hint'];
        }
        
        // Spezielle Felder je nach Typ
        switch ( $question['type'] ) {
            case 'fill_blank':
                // Text mit Lücken
                $formatted['text_with_blanks'] = $question['question'];
                break;
                
            case 'matching':
                $formatted['left_items'] = $question['left_items'] ?? array();
                $formatted['right_items'] = $question['right_items'] ?? array();
                break;
                
            case 'ordering':
                $formatted['items'] = $question['items'] ?? array();
                break;
        }
        
        return $formatted;
    }

    /**
     * Versuch abrufen
     *
     * @param int $attempt_id Versuchs-ID
     * @return object|null Versuch
     */
    private function get_attempt( $attempt_id ) {
        global $wpdb;
        
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tcp_quiz_attempts WHERE id = %d",
            $attempt_id
        ) );
    }

    /**
     * Aktiven Versuch abrufen
     *
     * @param int $user_id User ID
     * @param int $quiz_id Quiz ID
     * @return object|null Versuch
     */
    private function get_active_attempt( $user_id, $quiz_id ) {
        global $wpdb;
        
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tcp_quiz_attempts 
             WHERE user_id = %d AND quiz_id = %d AND status = 'in_progress'
             ORDER BY started_at DESC LIMIT 1",
            $user_id,
            $quiz_id
        ) );
    }

    /**
     * Anzahl der Versuche eines Users
     *
     * @param int $user_id User ID
     * @param int $quiz_id Quiz ID
     * @return int Anzahl
     */
    private function get_user_attempts_count( $user_id, $quiz_id ) {
        global $wpdb;
        
        return (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_quiz_attempts 
             WHERE user_id = %d AND quiz_id = %d",
            $user_id,
            $quiz_id
        ) );
    }

    /**
     * Verbleibende Zeit berechnen
     *
     * @param object $attempt Versuch
     * @param array  $settings Quiz-Einstellungen
     * @return int Verbleibende Sekunden
     */
    private function calculate_time_remaining( $attempt, $settings ) {
        if ( $settings['time_limit'] <= 0 ) {
            return -1; // Unbegrenzt
        }
        
        $started = strtotime( $attempt->started_at );
        $limit_seconds = $settings['time_limit'] * 60;
        $elapsed = time() - $started;
        
        return max( 0, $limit_seconds - $elapsed );
    }

    /**
     * Benötigte Zeit berechnen
     *
     * @param object $attempt Versuch
     * @return string Formatierte Zeit
     */
    private function calculate_time_taken( $attempt ) {
        $started = strtotime( $attempt->started_at );
        $completed = $attempt->completed_at ? strtotime( $attempt->completed_at ) : time();
        
        $seconds = $completed - $started;
        $minutes = floor( $seconds / 60 );
        $remaining_seconds = $seconds % 60;
        
        if ( $minutes >= 60 ) {
            $hours = floor( $minutes / 60 );
            $remaining_minutes = $minutes % 60;
            return sprintf( '%d:%02d:%02d', $hours, $remaining_minutes, $remaining_seconds );
        }
        
        return sprintf( '%d:%02d', $minutes, $remaining_seconds );
    }

    /**
     * Fragen-Erklärung abrufen
     *
     * @param string $question_id Fragen-ID
     * @return string Erklärung
     */
    private function get_question_explanation( $question_id ) {
        $question = $this->get_question( $question_id );
        return isset( $question['explanation'] ) ? $question['explanation'] : '';
    }

    /**
     * Quiz-Ergebnisse abrufen
     *
     * @param int $attempt_id Versuchs-ID
     * @return array Ergebnisse
     */
    public function get_quiz_results( $attempt_id ) {
        $attempt = $this->get_attempt( $attempt_id );
        
        if ( ! $attempt || ! in_array( $attempt->status, array( 'completed', 'pending_review' ), true ) ) {
            return new WP_Error( 'not_completed', __( 'Quiz noch nicht abgeschlossen.', 'theme-course-pro' ) );
        }
        
        $settings = $this->get_quiz_settings( $attempt->quiz_id );
        $is_pending = $attempt->status === 'pending_review';
        
        return array(
            'score'          => round( $attempt->score, 1 ),
            'passed'         => $is_pending ? null : (bool) $attempt->passed,
            'passing_score'  => $settings['passing_score'],
            'points_earned'  => $attempt->points_earned,
            'points_total'   => $attempt->points_total,
            'time_taken'     => $this->calculate_time_taken( $attempt ),
            'completed_at'   => $attempt->completed_at,
            'pending_review' => $is_pending,
            'pending_message' => $is_pending ? __( 'Dein Quiz enthält Essay-Fragen, die noch manuell bewertet werden müssen.', 'theme-course-pro' ) : '',
        );
    }

    /**
     * Shortcode: Quiz anzeigen
     *
     * @param array $atts Attribute
     * @return string HTML
     */
    public function shortcode_quiz( $atts ) {
        $atts = shortcode_atts( array(
            'id' => 0,
        ), $atts, 'tcp_quiz' );
        
        $quiz_id = intval( $atts['id'] );
        
        if ( ! $quiz_id ) {
            return '';
        }
        
        if ( ! is_user_logged_in() ) {
            return '<div class="tcp-quiz-login-required">' . 
                   __( 'Bitte melden Sie sich an, um das Quiz zu starten.', 'theme-course-pro' ) . 
                   '</div>';
        }
        
        ob_start();
        $this->render_quiz( $quiz_id );
        return ob_get_clean();
    }

    /**
     * Quiz rendern
     *
     * @param int $quiz_id Quiz ID
     */
    public function render_quiz( $quiz_id ) {
        $quiz = get_post( $quiz_id );
        $settings = $this->get_quiz_settings( $quiz_id );
        $questions = $this->get_quiz_questions( $quiz_id );
        
        // Prüfe auf aktiven oder abgeschlossenen Versuch
        $user_id = get_current_user_id();
        $active_attempt = $this->get_active_attempt( $user_id, $quiz_id );
        $attempts_count = $this->get_user_attempts_count( $user_id, $quiz_id );
        
        // Korrektur: Bei aktivem Versuch nicht +1 zählen
        $display_attempt = $active_attempt ? $attempts_count : $attempts_count + 1;
        
        ?>
        <div class="tcp-quiz-container" data-quiz-id="<?php echo intval( $quiz_id ); ?>">
            <div class="tcp-quiz-header">
                <h2><?php echo esc_html( $quiz->post_title ); ?></h2>
                
                <div class="tcp-quiz-meta">
                    <span class="tcp-quiz-questions">
                        <?php echo TCP_Icons::get( 'help-circle', 18 ); ?> <?php printf( _n( '%d Frage', '%d Fragen', count( $questions ), 'theme-course-pro' ), count( $questions ) ); ?>
                    </span>
                    
                    <?php if ( $settings['time_limit'] > 0 ) : ?>
                        <span class="tcp-quiz-time">
                            <?php echo TCP_Icons::get( 'clock', 18 ); ?> <?php printf( __( '%d Minuten', 'theme-course-pro' ), $settings['time_limit'] ); ?>
                        </span>
                    <?php endif; ?>
                    
                    <span class="tcp-quiz-passing">
                        <?php echo TCP_Icons::get( 'check-circle', 18 ); ?> <?php printf( __( '%d%% zum Bestehen', 'theme-course-pro' ), $settings['passing_score'] ); ?>
                    </span>
                    
                    <?php if ( $settings['max_attempts'] > 0 ) : ?>
                        <span class="tcp-quiz-attempts">
                            <?php echo TCP_Icons::get( 'refresh-cw', 18 ); ?> <?php printf( __( 'Versuch %d/%d', 'theme-course-pro' ), $display_attempt, $settings['max_attempts'] ); ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ( $active_attempt ) : ?>
                <!-- Fortsetzen -->
                <div class="tcp-quiz-resume">
                    <p><?php esc_html_e( 'Sie haben einen laufenden Versuch. Möchten Sie fortfahren?', 'theme-course-pro' ); ?></p>
                    <button class="tcp-btn tcp-btn-primary tcp-resume-quiz" data-attempt-id="<?php echo intval( $active_attempt->id ); ?>">
                        <?php esc_html_e( 'Quiz fortsetzen', 'theme-course-pro' ); ?>
                    </button>
                </div>
            <?php else : ?>
                <!-- Start -->
                <div class="tcp-quiz-start">
                    <?php if ( $quiz->post_content ) : ?>
                        <div class="tcp-quiz-description">
                            <?php echo wpautop( $quiz->post_content ); ?>
                        </div>
                    <?php endif; ?>
                    
                    <button class="tcp-btn tcp-btn-primary tcp-btn-large tcp-start-quiz">
                        <?php echo TCP_Icons::get( 'play', 18 ); ?> <?php esc_html_e( 'Quiz starten', 'theme-course-pro' ); ?>
                    </button>
                </div>
            <?php endif; ?>
            
            <!-- Quiz-Bereich (wird via JS gefüllt) -->
            <div class="tcp-quiz-content" style="display: none;">
                <div class="tcp-quiz-progress">
                    <div class="tcp-quiz-progress-bar">
                        <div class="tcp-quiz-progress-fill" style="width: 0%;"></div>
                    </div>
                    <span class="tcp-quiz-progress-text">0 / <?php echo count( $questions ); ?></span>
                    
                    <?php if ( $settings['time_limit'] > 0 ) : ?>
                        <span class="tcp-quiz-timer">
                            <span class="tcp-timer-icon"><?php echo TCP_Icons::get( 'clock', 18 ); ?></span>
                            <span class="tcp-timer-value"><?php echo sprintf( '%02d:00', $settings['time_limit'] ); ?></span>
                        </span>
                    <?php endif; ?>
                </div>
                
                <div class="tcp-question-container">
                    <!-- Fragen werden hier eingefügt -->
                </div>
                
                <div class="tcp-quiz-navigation">
                    <button class="tcp-btn tcp-btn-secondary tcp-prev-question" disabled>
                        ← <?php esc_html_e( 'Zurück', 'theme-course-pro' ); ?>
                    </button>
                    
                    <button class="tcp-btn tcp-btn-primary tcp-next-question">
                        <?php esc_html_e( 'Weiter', 'theme-course-pro' ); ?> →
                    </button>
                    
                    <button class="tcp-btn tcp-btn-success tcp-finish-quiz" style="display: none;">
                        <?php echo TCP_Icons::get( 'check-circle', 20 ); ?> <?php esc_html_e( 'Quiz abschließen', 'theme-course-pro' ); ?>
                    </button>
                </div>
            </div>
            
            <!-- Ergebnis-Bereich -->
            <div class="tcp-quiz-results" style="display: none;">
                <!-- Ergebnisse werden hier eingefügt -->
            </div>
        </div>
        <?php
    }

    // AJAX Handler
    
    /**
     * AJAX: Quiz starten
     */
    public function ajax_start_quiz() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        $quiz_id = isset( $_POST['quiz_id'] ) ? intval( $_POST['quiz_id'] ) : 0;
        
        if ( ! $quiz_id || ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'Ungültige Anfrage.', 'theme-course-pro' ) ) );
        }
        
        $result = $this->start_quiz( get_current_user_id(), $quiz_id );
        
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        
        wp_send_json_success( $result );
    }

    /**
     * AJAX: Quiz fortsetzen
     */
    public function ajax_resume_quiz() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        $quiz_id = isset( $_POST['quiz_id'] ) ? intval( $_POST['quiz_id'] ) : 0;
        $attempt_id = isset( $_POST['attempt_id'] ) ? intval( $_POST['attempt_id'] ) : 0;
        
        if ( ! $quiz_id || ! $attempt_id || ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => __( 'Ungültige Anfrage.', 'theme-course-pro' ) ) );
        }
        
        $user_id = get_current_user_id();
        $attempt = $this->get_attempt( $attempt_id );
        
        // Prüfe ob der Versuch dem User gehört
        if ( ! $attempt || $attempt->user_id != $user_id || $attempt->quiz_id != $quiz_id ) {
            wp_send_json_error( array( 'message' => __( 'Versuch nicht gefunden.', 'theme-course-pro' ) ) );
        }
        
        // Quiz-Einstellungen
        $settings = $this->get_quiz_settings( $quiz_id );
        
        // Fragen laden
        $questions_order = json_decode( $attempt->questions_order, true );
        $answers = json_decode( $attempt->answers, true ) ?: array();
        
        // Alle Fragen formatieren
        $formatted_questions = array();
        foreach ( $questions_order as $question_id ) {
            $question = $this->get_question( $question_id );
            if ( $question ) {
                $formatted_questions[] = $this->format_question_for_display( $question, $settings );
            }
        }
        
        // Verbleibende Zeit berechnen
        $remaining_time = 0;
        if ( $settings['time_limit'] > 0 ) {
            $remaining_time = $this->calculate_time_remaining( $attempt, $settings );
        }
        
        // Gespeicherte Antworten formatieren
        $formatted_answers = array();
        foreach ( $answers as $qid => $answer_data ) {
            $formatted_answers[ $qid ] = isset( $answer_data['answer'] ) ? $answer_data['answer'] : $answer_data;
        }
        
        wp_send_json_success( array(
            'attempt_id'     => $attempt_id,
            'questions'      => $formatted_questions,
            'time_limit'     => $settings['time_limit'],
            'remaining_time' => $remaining_time,
            'current_index'  => intval( $attempt->current_question ),
            'answers'        => $formatted_answers,
        ) );
    }

    /**
     * AJAX: Antwort einreichen
     */
    public function ajax_submit_answer() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        $attempt_id = isset( $_POST['attempt_id'] ) ? intval( $_POST['attempt_id'] ) : 0;
        $question_id = isset( $_POST['question_id'] ) ? sanitize_text_field( $_POST['question_id'] ) : '';
        $answer = isset( $_POST['answer'] ) ? $_POST['answer'] : null;
        
        // Antwort bereinigen je nach Typ
        if ( is_array( $answer ) ) {
            $answer = array_map( 'sanitize_text_field', $answer );
        } else {
            $answer = sanitize_text_field( $answer );
        }
        
        if ( ! $attempt_id || ! $question_id ) {
            wp_send_json_error( array( 'message' => __( 'Ungültige Anfrage.', 'theme-course-pro' ) ) );
        }
        
        $result = $this->submit_answer( $attempt_id, $question_id, $answer );
        
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        
        wp_send_json_success( $result );
    }

    /**
     * AJAX: Quiz beenden
     */
    public function ajax_finish_quiz() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        $attempt_id = isset( $_POST['attempt_id'] ) ? intval( $_POST['attempt_id'] ) : 0;
        
        if ( ! $attempt_id ) {
            wp_send_json_error( array( 'message' => __( 'Ungültige Anfrage.', 'theme-course-pro' ) ) );
        }
        
        $result = $this->finish_quiz( $attempt_id );
        
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        
        wp_send_json_success( $result );
    }

    /**
     * AJAX: Ergebnisse abrufen
     */
    public function ajax_get_results() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        $attempt_id = isset( $_POST['attempt_id'] ) ? intval( $_POST['attempt_id'] ) : 0;
        
        if ( ! $attempt_id ) {
            wp_send_json_error( array( 'message' => __( 'Ungültige Anfrage.', 'theme-course-pro' ) ) );
        }
        
        $result = $this->get_quiz_results( $attempt_id );
        
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        
        wp_send_json_success( $result );
    }
    
    /**
     * Essay-Antwort manuell bewerten
     *
     * @param int    $attempt_id     Versuch-ID
     * @param int    $question_id    Frage-ID
     * @param int    $points         Vergebene Punkte
     * @param string $feedback       Feedback vom Kursleiter
     * @return bool|WP_Error
     */
    public function grade_essay( $attempt_id, $question_id, $points, $feedback = '' ) {
        global $wpdb;
        
        $attempt = $this->get_attempt( $attempt_id );
        
        if ( ! $attempt ) {
            return new WP_Error( 'invalid_attempt', __( 'Ungültiger Versuch.', 'theme-course-pro' ) );
        }
        
        // Antworten laden
        $answers = json_decode( $attempt->answers, true ) ?: array();
        
        if ( ! isset( $answers[ $question_id ] ) ) {
            return new WP_Error( 'invalid_question', __( 'Ungültige Frage.', 'theme-course-pro' ) );
        }
        
        // Frage-Daten laden für max_points
        $question = $this->get_question( $question_id );
        $max_points = isset( $question['points'] ) ? intval( $question['points'] ) : 1;
        $points = min( $points, $max_points );
        $points = max( 0, $points );
        
        // Bewertung speichern
        $answers[ $question_id ]['graded'] = true;
        $answers[ $question_id ]['graded_points'] = $points;
        $answers[ $question_id ]['graded_feedback'] = $feedback;
        $answers[ $question_id ]['graded_at'] = current_time( 'mysql' );
        $answers[ $question_id ]['graded_by'] = get_current_user_id();
        
        // Antworten aktualisieren
        $wpdb->update(
            $wpdb->prefix . 'tcp_quiz_attempts',
            array( 'answers' => wp_json_encode( $answers ) ),
            array( 'id' => $attempt_id ),
            array( '%s' ),
            array( '%d' )
        );
        
        // Prüfen ob alle Essays bewertet sind
        $all_graded = $this->check_all_essays_graded( $attempt_id );
        
        if ( $all_graded ) {
            $this->finalize_essay_quiz( $attempt_id );
        }
        
        // Hook für einzelne Essay-Bewertung
        do_action( 'tcp_essay_graded', $attempt_id, $question_id, $points, $feedback, $attempt->user_id );
        
        return true;
    }
    
    /**
     * Prüfen ob alle Essay-Fragen eines Versuchs bewertet wurden
     *
     * @param int $attempt_id Versuch-ID
     * @return bool
     */
    private function check_all_essays_graded( $attempt_id ) {
        $attempt = $this->get_attempt( $attempt_id );
        
        if ( ! $attempt ) {
            return false;
        }
        
        $answers = json_decode( $attempt->answers, true ) ?: array();
        $questions_order = json_decode( $attempt->questions_order, true ) ?: array();
        
        foreach ( $questions_order as $question_id ) {
            $question = $this->get_question( $question_id );
            
            if ( $question['type'] === 'essay' ) {
                if ( ! isset( $answers[ $question_id ]['graded'] ) || ! $answers[ $question_id ]['graded'] ) {
                    return false;
                }
            }
        }
        
        return true;
    }
    
    /**
     * Quiz nach Essay-Bewertung abschließen
     *
     * @param int $attempt_id Versuch-ID
     */
    private function finalize_essay_quiz( $attempt_id ) {
        global $wpdb;
        
        $attempt = $this->get_attempt( $attempt_id );
        
        if ( ! $attempt || $attempt->status !== 'pending_review' ) {
            return;
        }
        
        $answers = json_decode( $attempt->answers, true ) ?: array();
        $questions_order = json_decode( $attempt->questions_order, true ) ?: array();
        
        // Punkte neu berechnen
        $total_points = 0;
        $earned_points = 0;
        
        foreach ( $questions_order as $question_id ) {
            $question = $this->get_question( $question_id );
            $question_points = isset( $question['points'] ) ? intval( $question['points'] ) : 1;
            $total_points += $question_points;
            
            if ( $question['type'] === 'essay' ) {
                // Essay-Punkte aus der manuellen Bewertung
                $earned_points += isset( $answers[ $question_id ]['graded_points'] ) 
                    ? intval( $answers[ $question_id ]['graded_points'] ) 
                    : 0;
            } else {
                // Andere Fragen: normale Bewertung
                $user_answer = isset( $answers[ $question_id ]['answer'] ) ? $answers[ $question_id ]['answer'] : null;
                $result = $this->evaluate_answer( $question, $user_answer );
                $earned_points += $result['points'];
            }
        }
        
        // Score berechnen
        $score = $total_points > 0 ? ( $earned_points / $total_points ) * 100 : 0;
        
        // Quiz-Einstellungen
        $settings = $this->get_quiz_settings( $attempt->quiz_id );
        $passed = $score >= $settings['passing_score'];
        
        // Status auf completed setzen
        $wpdb->update(
            $wpdb->prefix . 'tcp_quiz_attempts',
            array(
                'status'        => 'completed',
                'score'         => $score,
                'points_earned' => $earned_points,
                'points_total'  => $total_points,
                'passed'        => $passed ? 1 : 0,
            ),
            array( 'id' => $attempt_id ),
            array( '%s', '%f', '%d', '%d', '%d' ),
            array( '%d' )
        );
        
        // Jetzt die Hooks auslösen
        $course_id = get_post_meta( $attempt->quiz_id, '_tcp_quiz_course_id', true );
        if ( ! $course_id ) {
            $course_id = get_post_meta( $attempt->quiz_id, '_tcp_course_id', true );
        }
        
        if ( $course_id && $passed ) {
            do_action( 'tcp_quiz_passed', $attempt_id, $attempt->user_id, $attempt->quiz_id, $score );
        }
        
        do_action( 'tcp_quiz_completed', $attempt_id, $attempt->user_id, $attempt->quiz_id, $score, $passed );
        do_action( 'tcp_essay_quiz_finalized', $attempt_id, $attempt->user_id, $score, $passed );
    }
    
    /**
     * Ausstehende Essay-Bewertungen abrufen
     *
     * @param string $filter Filter: 'pending', 'graded', 'all'
     * @return array
     */
    public function get_pending_essays( $filter = 'pending' ) {
        global $wpdb;
        
        $table = $wpdb->prefix . 'tcp_quiz_attempts';
        
        // Basis-Query: Alle Versuche mit pending_review oder completed Status
        if ( $filter === 'pending' ) {
            $attempts = $wpdb->get_results(
                "SELECT * FROM $table WHERE status = 'pending_review' ORDER BY completed_at DESC"
            );
        } else {
            $attempts = $wpdb->get_results(
                "SELECT * FROM $table WHERE status IN ('pending_review', 'completed') ORDER BY completed_at DESC"
            );
        }
        
        $essays = array();
        
        foreach ( $attempts as $attempt ) {
            $answers = json_decode( $attempt->answers, true ) ?: array();
            $questions_order = json_decode( $attempt->questions_order, true ) ?: array();
            
            foreach ( $questions_order as $question_id ) {
                $question = $this->get_question( $question_id );
                
                if ( ! $question || $question['type'] !== 'essay' ) {
                    continue;
                }
                
                $answer_data = isset( $answers[ $question_id ] ) ? $answers[ $question_id ] : array();
                $is_graded = isset( $answer_data['graded'] ) && $answer_data['graded'];
                
                // Filter anwenden
                if ( $filter === 'pending' && $is_graded ) {
                    continue;
                }
                if ( $filter === 'graded' && ! $is_graded ) {
                    continue;
                }
                
                $user = get_user_by( 'id', $attempt->user_id );
                $quiz_title = get_the_title( $attempt->quiz_id );
                
                $essays[] = array(
                    'attempt_id'     => $attempt->id,
                    'question_id'    => $question_id,
                    'user_id'        => $attempt->user_id,
                    'user_name'      => $user ? $user->display_name : __( 'Unbekannt', 'theme-course-pro' ),
                    'user_email'     => $user ? $user->user_email : '',
                    'quiz_id'        => $attempt->quiz_id,
                    'quiz_title'     => $quiz_title,
                    'question_text'  => isset( $question['question'] ) ? $question['question'] : $question['text'],
                    'answer'         => isset( $answer_data['answer'] ) ? $answer_data['answer'] : '',
                    'max_points'     => isset( $question['points'] ) ? intval( $question['points'] ) : 1,
                    'graded'         => $is_graded,
                    'graded_points'  => isset( $answer_data['graded_points'] ) ? $answer_data['graded_points'] : null,
                    'graded_feedback' => isset( $answer_data['graded_feedback'] ) ? $answer_data['graded_feedback'] : '',
                    'graded_at'      => isset( $answer_data['graded_at'] ) ? $answer_data['graded_at'] : null,
                    'submitted_at'   => $attempt->completed_at,
                );
            }
        }
        
        return $essays;
    }
    
    /**
     * Alle Quiz-Versuche eines Benutzers für ein Quiz abrufen (Admin)
     *
     * @param int $user_id User ID
     * @param int $quiz_id Quiz ID (optional, 0 für alle)
     * @return array
     */
    public function get_user_quiz_attempts( $user_id, $quiz_id = 0 ) {
        global $wpdb;
        
        $where = $wpdb->prepare( "WHERE user_id = %d", $user_id );
        if ( $quiz_id > 0 ) {
            $where .= $wpdb->prepare( " AND quiz_id = %d", $quiz_id );
        }
        
        $attempts = $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}tcp_quiz_attempts 
             {$where}
             ORDER BY started_at DESC"
        );
        
        $result = array();
        foreach ( $attempts as $attempt ) {
            $settings = $this->get_quiz_settings( $attempt->quiz_id );
            $result[] = array(
                'id'            => $attempt->id,
                'quiz_id'       => $attempt->quiz_id,
                'quiz_title'    => get_the_title( $attempt->quiz_id ),
                'status'        => $attempt->status,
                'score'         => $attempt->score,
                'passed'        => (bool) $attempt->passed,
                'passing_score' => $settings['passing_score'],
                'points_earned' => $attempt->points_earned,
                'points_total'  => $attempt->points_total,
                'started_at'    => $attempt->started_at,
                'completed_at'  => $attempt->completed_at,
                'max_attempts'  => $settings['max_attempts'],
            );
        }
        
        return $result;
    }
    
    /**
     * Quiz-Versuche für einen Benutzer zurücksetzen (Admin)
     *
     * @param int $user_id User ID
     * @param int $quiz_id Quiz ID
     * @return bool|WP_Error
     */
    public function reset_user_quiz_attempts( $user_id, $quiz_id ) {
        global $wpdb;
        
        if ( ! current_user_can( 'manage_options' ) ) {
            return new WP_Error( 'permission_denied', __( 'Keine Berechtigung.', 'theme-course-pro' ) );
        }
        
        $deleted = $wpdb->delete(
            $wpdb->prefix . 'tcp_quiz_attempts',
            array(
                'user_id' => $user_id,
                'quiz_id' => $quiz_id,
            ),
            array( '%d', '%d' )
        );
        
        if ( $deleted === false ) {
            return new WP_Error( 'delete_failed', __( 'Fehler beim Löschen der Versuche.', 'theme-course-pro' ) );
        }
        
        // Log action
        do_action( 'tcp_quiz_attempts_reset', $user_id, $quiz_id, $deleted, get_current_user_id() );
        
        return true;
    }
    
    /**
     * Einzelnen Quiz-Versuch löschen (Admin)
     *
     * @param int $attempt_id Attempt ID
     * @return bool|WP_Error
     */
    public function delete_quiz_attempt( $attempt_id ) {
        global $wpdb;
        
        if ( ! current_user_can( 'manage_options' ) ) {
            return new WP_Error( 'permission_denied', __( 'Keine Berechtigung.', 'theme-course-pro' ) );
        }
        
        $attempt = $this->get_attempt( $attempt_id );
        if ( ! $attempt ) {
            return new WP_Error( 'not_found', __( 'Versuch nicht gefunden.', 'theme-course-pro' ) );
        }
        
        $deleted = $wpdb->delete(
            $wpdb->prefix . 'tcp_quiz_attempts',
            array( 'id' => $attempt_id ),
            array( '%d' )
        );
        
        if ( $deleted === false ) {
            return new WP_Error( 'delete_failed', __( 'Fehler beim Löschen des Versuchs.', 'theme-course-pro' ) );
        }
        
        // Log action
        do_action( 'tcp_quiz_attempt_deleted', $attempt_id, $attempt->user_id, $attempt->quiz_id, get_current_user_id() );
        
        return true;
    }
    
    /**
     * Anzahl der Versuche für einen Benutzer abrufen (öffentlich)
     *
     * @param int $user_id User ID
     * @param int $quiz_id Quiz ID
     * @return int
     */
    public function get_attempts_count( $user_id, $quiz_id ) {
        return $this->get_user_attempts_count( $user_id, $quiz_id );
    }
    
    /**
     * Quiz-Statistiken für einen Kurs abrufen (Admin)
     *
     * @param int $course_id Course ID
     * @return array
     */
    public function get_course_quiz_stats( $course_id ) {
        global $wpdb;
        
        // Alle Quizze des Kurses finden
        $quizzes = $wpdb->get_col( $wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} 
             WHERE meta_key IN ('_tcp_quiz_course_id', '_tcp_course_id') 
             AND meta_value = %d",
            $course_id
        ) );
        
        if ( empty( $quizzes ) ) {
            return array();
        }
        
        $quiz_ids = implode( ',', array_map( 'intval', $quizzes ) );
        
        $stats = $wpdb->get_results(
            "SELECT 
                quiz_id,
                COUNT(*) as total_attempts,
                SUM(CASE WHEN passed = 1 THEN 1 ELSE 0 END) as passed_count,
                AVG(score) as avg_score,
                MAX(score) as max_score,
                MIN(score) as min_score
             FROM {$wpdb->prefix}tcp_quiz_attempts
             WHERE quiz_id IN ({$quiz_ids}) AND status = 'completed'
             GROUP BY quiz_id"
        );
        
        $result = array();
        foreach ( $stats as $stat ) {
            $result[ $stat->quiz_id ] = array(
                'quiz_id'        => $stat->quiz_id,
                'quiz_title'     => get_the_title( $stat->quiz_id ),
                'total_attempts' => $stat->total_attempts,
                'passed_count'   => $stat->passed_count,
                'pass_rate'      => $stat->total_attempts > 0 ? round( ( $stat->passed_count / $stat->total_attempts ) * 100, 1 ) : 0,
                'avg_score'      => round( $stat->avg_score, 1 ),
                'max_score'      => round( $stat->max_score, 1 ),
                'min_score'      => round( $stat->min_score, 1 ),
            );
        }
        
        return $result;
    }
}

// Globale Funktion
function tcp_quiz_engine() {
    return TCP_Quiz_Engine::instance();
}
