<?php
/**
 * KI-Assistent Klasse
 * 
 * Integration mit OpenAI API für verschiedene KI-Funktionen
 *
 * @package ThemeCoursePro
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TCP_AI_Assistant {

    /**
     * Instanz
     *
     * @var TCP_AI_Assistant
     */
    private static $instance = null;

    /**
     * API-Key
     *
     * @var string
     */
    private $api_key;

    /**
     * Modell
     *
     * @var string
     */
    private $model;

    /**
     * Maximale Tokens
     *
     * @var int
     */
    private $max_tokens;

    /**
     * Singleton Instanz
     *
     * @return TCP_AI_Assistant
     */
    public static function instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Get AI option from tcp_ai array
     *
     * @param string $key Option key
     * @param mixed $default Default value
     * @return mixed
     */
    private function get_ai_option( $key, $default = '' ) {
        $options = get_option( 'tcp_ai', array() );
        return isset( $options[ $key ] ) ? $options[ $key ] : $default;
    }

    /**
     * Konstruktor
     */
    private function __construct() {
        $this->api_key    = $this->get_ai_option( 'api_key', '' );
        $this->model      = $this->get_ai_option( 'model', 'gpt-4o-mini' );
        $this->max_tokens = $this->get_ai_option( 'max_tokens', 1000 );
        
        $this->init_hooks();
    }

    /**
     * Hooks initialisieren
     */
    private function init_hooks() {
        // AJAX Handler
        add_action( 'wp_ajax_tcp_ai_chat', array( $this, 'ajax_chat' ) );
        add_action( 'wp_ajax_tcp_ai_explain', array( $this, 'ajax_explain' ) );
        add_action( 'wp_ajax_tcp_ai_summarize', array( $this, 'ajax_summarize' ) );
        add_action( 'wp_ajax_tcp_ai_generate_quiz', array( $this, 'ajax_generate_quiz' ) );
        add_action( 'wp_ajax_tcp_ai_translate', array( $this, 'ajax_translate' ) );
        
        // Shortcode
        add_shortcode( 'tcp_ai_assistant', array( $this, 'shortcode_assistant' ) );
    }

    /**
     * Prüfen ob KI aktiviert ist
     *
     * @return bool
     */
    public function is_enabled() {
        return ! empty( $this->api_key );
    }

    /**
     * OpenAI API Anfrage senden
     *
     * @param array $messages Nachrichten
     * @param array $options Optionen
     * @return array|WP_Error Antwort oder Fehler
     */
    public function send_request( $messages, $options = array() ) {
        if ( ! $this->is_enabled() ) {
            return new WP_Error( 'no_api_key', __( 'OpenAI API-Key nicht konfiguriert.', 'theme-course-pro' ) );
        }
        
        $defaults = array(
            'model'       => $this->model,
            'max_tokens'  => $this->max_tokens,
            'temperature' => 0.7,
        );
        
        $options = wp_parse_args( $options, $defaults );
        
        $body = array(
            'model'       => $options['model'],
            'messages'    => $messages,
            'max_tokens'  => $options['max_tokens'],
            'temperature' => $options['temperature'],
        );
        
        $response = wp_remote_post(
            'https://api.openai.com/v1/chat/completions',
            array(
                'timeout' => 60,
                'headers' => array(
                    'Authorization' => 'Bearer ' . $this->api_key,
                    'Content-Type'  => 'application/json',
                ),
                'body'    => wp_json_encode( $body ),
            )
        );
        
        if ( is_wp_error( $response ) ) {
            return $response;
        }
        
        $code = wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        
        if ( $code !== 200 ) {
            $error_message = isset( $body['error']['message'] ) 
                ? $body['error']['message'] 
                : __( 'API-Fehler', 'theme-course-pro' );
            return new WP_Error( 'api_error', $error_message );
        }
        
        // Nutzung protokollieren
        $this->log_usage( $body );
        
        return array(
            'content' => $body['choices'][0]['message']['content'],
            'usage'   => $body['usage'],
        );
    }

    /**
     * Chat mit Kontext
     *
     * @param string $message Benutzer-Nachricht
     * @param int    $course_id Kurs-ID für Kontext
     * @param array  $history Chat-Verlauf
     * @return array|WP_Error Antwort
     */
    public function chat( $message, $course_id = 0, $history = array() ) {
        $system_prompt = $this->get_system_prompt( $course_id );
        
        $messages = array(
            array(
                'role'    => 'system',
                'content' => $system_prompt,
            ),
        );
        
        // Chat-Verlauf hinzufügen
        foreach ( $history as $entry ) {
            $messages[] = array(
                'role'    => $entry['role'],
                'content' => $entry['content'],
            );
        }
        
        // Aktuelle Nachricht
        $messages[] = array(
            'role'    => 'user',
            'content' => $message,
        );
        
        return $this->send_request( $messages );
    }

    /**
     * Konzept erklären
     *
     * @param string $concept Konzept
     * @param string $level Schwierigkeitsgrad
     * @param int    $course_id Kurs-ID für Kontext
     * @return array|WP_Error Erklärung
     */
    public function explain_concept( $concept, $level = 'intermediate', $course_id = 0 ) {
        $level_instructions = array(
            'beginner'     => 'Erkläre es wie für einen Anfänger, verwende einfache Sprache und Analogien.',
            'intermediate' => 'Erkläre es auf einem mittleren Niveau mit angemessener Fachsprache.',
            'advanced'     => 'Erkläre es detailliert mit Fachbegriffen für Fortgeschrittene.',
        );
        
        $instruction = isset( $level_instructions[ $level ] ) 
            ? $level_instructions[ $level ] 
            : $level_instructions['intermediate'];
        
        $context = '';
        if ( $course_id ) {
            $course = get_post( $course_id );
            $context = sprintf( 
                'Der Kontext ist der Kurs "%s". ',
                $course->post_title
            );
        }
        
        $prompt = sprintf(
            '%sErkläre folgendes Konzept: "%s". %s Strukturiere deine Antwort übersichtlich mit Überschriften.',
            $context,
            $concept,
            $instruction
        );
        
        $messages = array(
            array(
                'role'    => 'system',
                'content' => 'Du bist ein erfahrener Lehrer und erklärst komplexe Konzepte verständlich. Antworte auf Deutsch.',
            ),
            array(
                'role'    => 'user',
                'content' => $prompt,
            ),
        );
        
        return $this->send_request( $messages, array(
            'max_tokens' => 1500,
        ) );
    }

    /**
     * Text zusammenfassen
     *
     * @param string $text Text
     * @param int    $length Ungefähre Wortanzahl
     * @return array|WP_Error Zusammenfassung
     */
    public function summarize( $text, $length = 150 ) {
        $prompt = sprintf(
            'Fasse folgenden Text in etwa %d Wörtern zusammen. Behalte die wichtigsten Punkte bei:\n\n%s',
            $length,
            $text
        );
        
        $messages = array(
            array(
                'role'    => 'system',
                'content' => 'Du bist ein Experte für Textzusammenfassungen. Erstelle prägnante und informative Zusammenfassungen auf Deutsch.',
            ),
            array(
                'role'    => 'user',
                'content' => $prompt,
            ),
        );
        
        return $this->send_request( $messages, array(
            'max_tokens' => min( $length * 3, 1000 ),
        ) );
    }

    /**
     * Quiz-Fragen generieren
     *
     * @param string $content Inhalt als Basis
     * @param int    $count Anzahl Fragen
     * @param array  $types Fragetypen
     * @return array|WP_Error Fragen
     */
    public function generate_quiz_questions( $content, $count = 5, $types = array( 'single_choice', 'multiple_choice', 'true_false' ) ) {
        $types_str = implode( ', ', $types );
        
        $prompt = sprintf(
            'Erstelle %d Quiz-Fragen basierend auf folgendem Inhalt. Verwende diese Fragetypen: %s.

Formatiere die Ausgabe als JSON-Array mit folgender Struktur:
[
  {
    "type": "single_choice",
    "question": "Die Frage",
    "options": ["Option A", "Option B", "Option C", "Option D"],
    "correct_answer": "Option A",
    "explanation": "Erklärung warum das richtig ist",
    "points": 1
  }
]

Für true_false Fragen nutze options: ["Wahr", "Falsch"]
Für multiple_choice kann correct_answer ein Array sein.

Inhalt:
%s',
            $count,
            $types_str,
            mb_substr( $content, 0, 6000 ) // Begrenzen für API
        );
        
        $messages = array(
            array(
                'role'    => 'system',
                'content' => 'Du bist ein Experte für Bildungsassessment und erstellst hochwertige Quiz-Fragen. Antworte NUR mit validem JSON.',
            ),
            array(
                'role'    => 'user',
                'content' => $prompt,
            ),
        );
        
        $result = $this->send_request( $messages, array(
            'max_tokens'  => 2000,
            'temperature' => 0.5, // Weniger kreativ für konsistentes JSON
        ) );
        
        if ( is_wp_error( $result ) ) {
            return $result;
        }
        
        // JSON parsen
        $content = $result['content'];
        
        // JSON aus Markdown Code-Block extrahieren falls vorhanden
        if ( preg_match( '/```(?:json)?\s*([\s\S]*?)```/', $content, $matches ) ) {
            $content = $matches[1];
        }
        
        $questions = json_decode( trim( $content ), true );
        
        if ( json_last_error() !== JSON_ERROR_NONE ) {
            return new WP_Error( 'json_error', __( 'Fehler beim Parsen der generierten Fragen.', 'theme-course-pro' ) );
        }
        
        return array(
            'questions' => $questions,
            'usage'     => $result['usage'],
        );
    }

    /**
     * Text übersetzen
     *
     * @param string $text Text
     * @param string $target_language Zielsprache
     * @param string $source_language Quellsprache
     * @return array|WP_Error Übersetzung
     */
    public function translate( $text, $target_language, $source_language = 'auto' ) {
        $languages = array(
            'de' => 'Deutsch',
            'en' => 'Englisch',
            'fr' => 'Französisch',
            'es' => 'Spanisch',
            'it' => 'Italienisch',
            'pt' => 'Portugiesisch',
            'nl' => 'Niederländisch',
            'pl' => 'Polnisch',
            'ru' => 'Russisch',
            'ja' => 'Japanisch',
            'zh' => 'Chinesisch',
            'ko' => 'Koreanisch',
            'ar' => 'Arabisch',
            'tr' => 'Türkisch',
        );
        
        $target_name = isset( $languages[ $target_language ] ) ? $languages[ $target_language ] : $target_language;
        
        $prompt = sprintf(
            'Übersetze folgenden Text ins %s. Behalte die Formatierung bei:\n\n%s',
            $target_name,
            $text
        );
        
        $messages = array(
            array(
                'role'    => 'system',
                'content' => 'Du bist ein professioneller Übersetzer. Übersetze den Text akkurat und natürlich klingend. Gib NUR die Übersetzung aus, keine Erklärungen.',
            ),
            array(
                'role'    => 'user',
                'content' => $prompt,
            ),
        );
        
        return $this->send_request( $messages );
    }

    /**
     * Lernhilfe generieren
     *
     * @param int    $lesson_id Lektions-ID
     * @param string $type Typ (flashcards, summary, key_points)
     * @return array|WP_Error Lernhilfe
     */
    public function generate_study_aid( $lesson_id, $type = 'key_points' ) {
        $lesson = get_post( $lesson_id );
        if ( ! $lesson ) {
            return new WP_Error( 'invalid_lesson', __( 'Lektion nicht gefunden.', 'theme-course-pro' ) );
        }
        
        $content = $lesson->post_content;
        
        switch ( $type ) {
            case 'flashcards':
                $prompt = sprintf(
                    'Erstelle 5-10 Lernkarten (Flashcards) basierend auf diesem Inhalt. Format als JSON:
[{"front": "Frage/Begriff", "back": "Antwort/Definition"}]

Inhalt:
%s',
                    $content
                );
                break;
                
            case 'summary':
                $prompt = sprintf(
                    'Erstelle eine strukturierte Zusammenfassung dieser Lektion mit Überschriften und Aufzählungspunkten:

%s',
                    $content
                );
                break;
                
            case 'key_points':
            default:
                $prompt = sprintf(
                    'Extrahiere die 5-7 wichtigsten Kernpunkte aus dieser Lektion als Aufzählungsliste:

%s',
                    $content
                );
                break;
        }
        
        $messages = array(
            array(
                'role'    => 'system',
                'content' => 'Du bist ein Lernassistent, der Schülern hilft, Inhalte besser zu verstehen und zu merken. Antworte auf Deutsch.',
            ),
            array(
                'role'    => 'user',
                'content' => $prompt,
            ),
        );
        
        return $this->send_request( $messages );
    }

    /**
     * Code erklären
     *
     * @param string $code Code
     * @param string $language Programmiersprache
     * @return array|WP_Error Erklärung
     */
    public function explain_code( $code, $language = '' ) {
        $prompt = sprintf(
            'Erkläre folgenden %sCode Zeile für Zeile. Erkläre was der Code macht und warum:\n\n```%s\n%s\n```',
            $language ? $language . ' ' : '',
            $language,
            $code
        );
        
        $messages = array(
            array(
                'role'    => 'system',
                'content' => 'Du bist ein erfahrener Programmierer und Lehrer. Erkläre Code verständlich auf Deutsch, auch für Anfänger.',
            ),
            array(
                'role'    => 'user',
                'content' => $prompt,
            ),
        );
        
        return $this->send_request( $messages, array(
            'max_tokens' => 1500,
        ) );
    }

    /**
     * Feedback zu Antwort geben
     *
     * @param string $question Frage
     * @param string $user_answer Benutzerantwort
     * @param string $expected Erwartete Antwort
     * @return array|WP_Error Feedback
     */
    public function provide_feedback( $question, $user_answer, $expected = '' ) {
        $prompt = sprintf(
            'Ein Schüler hat folgende Frage beantwortet:

Frage: %s

Antwort des Schülers: %s

%s

Gib konstruktives Feedback. Erkläre was gut war und was verbessert werden könnte. Sei ermutigend aber ehrlich.',
            $question,
            $user_answer,
            $expected ? "Erwartete Antwort: $expected" : ''
        );
        
        $messages = array(
            array(
                'role'    => 'system',
                'content' => 'Du bist ein unterstützender Lehrer, der konstruktives Feedback gibt. Antworte auf Deutsch.',
            ),
            array(
                'role'    => 'user',
                'content' => $prompt,
            ),
        );
        
        return $this->send_request( $messages );
    }

    /**
     * System-Prompt für Kurs-Kontext
     *
     * @param int $course_id Kurs-ID
     * @return string Prompt
     */
    private function get_system_prompt( $course_id = 0 ) {
        $base_prompt = 'Du bist ein hilfreicher Lernassistent für eine Online-Kursplattform. ' .
                      'Du hilfst Schülern beim Verstehen von Kursinhalten, beantwortest Fragen und gibst Lernhinweise. ' .
                      'Sei freundlich, geduldig und ermutigend. Antworte auf Deutsch.';
        
        if ( $course_id ) {
            $course = get_post( $course_id );
            if ( $course ) {
                $base_prompt .= sprintf(
                    ' Der aktuelle Kurs ist "%s".',
                    $course->post_title
                );
                
                // Kurs-Beschreibung als Kontext
                if ( $course->post_content ) {
                    $base_prompt .= sprintf(
                        ' Kursbeschreibung: %s',
                        wp_trim_words( $course->post_content, 100 )
                    );
                }
            }
        }
        
        return $base_prompt;
    }

    /**
     * API-Nutzung protokollieren
     *
     * @param array $response API-Antwort
     */
    private function log_usage( $response ) {
        global $wpdb;
        
        $user_id = get_current_user_id();
        $usage = isset( $response['usage'] ) ? $response['usage'] : array();
        
        $wpdb->insert(
            $wpdb->prefix . 'tcp_ai_usage',
            array(
                'user_id'           => $user_id,
                'model'             => $this->model,
                'prompt_tokens'     => isset( $usage['prompt_tokens'] ) ? $usage['prompt_tokens'] : 0,
                'completion_tokens' => isset( $usage['completion_tokens'] ) ? $usage['completion_tokens'] : 0,
                'total_tokens'      => isset( $usage['total_tokens'] ) ? $usage['total_tokens'] : 0,
                'created_at'        => current_time( 'mysql' ),
            ),
            array( '%d', '%s', '%d', '%d', '%d', '%s' )
        );
    }

    /**
     * Nutzungsstatistiken abrufen
     *
     * @param int    $user_id User-ID (0 für alle)
     * @param string $period Zeitraum
     * @return array Statistiken
     */
    public function get_usage_stats( $user_id = 0, $period = '30days' ) {
        global $wpdb;
        
        $where = array( '1=1' );
        $values = array();
        
        if ( $user_id ) {
            $where[] = 'user_id = %d';
            $values[] = $user_id;
        }
        
        switch ( $period ) {
            case '7days':
                $where[] = 'created_at >= %s';
                $values[] = date( 'Y-m-d', strtotime( '-7 days' ) );
                break;
            case '30days':
                $where[] = 'created_at >= %s';
                $values[] = date( 'Y-m-d', strtotime( '-30 days' ) );
                break;
            case 'month':
                $where[] = 'MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())';
                break;
        }
        
        $where_sql = implode( ' AND ', $where );
        
        $query = "SELECT 
            COUNT(*) as request_count,
            SUM(total_tokens) as total_tokens,
            SUM(prompt_tokens) as prompt_tokens,
            SUM(completion_tokens) as completion_tokens
        FROM {$wpdb->prefix}tcp_ai_usage
        WHERE {$where_sql}";
        
        if ( ! empty( $values ) ) {
            $query = $wpdb->prepare( $query, $values );
        }
        
        $stats = $wpdb->get_row( $query, ARRAY_A );
        
        // Geschätzte Kosten (basierend auf GPT-4o-mini Preisen)
        $cost_per_1k_prompt = 0.00015;
        $cost_per_1k_completion = 0.0006;
        
        $estimated_cost = ( $stats['prompt_tokens'] / 1000 * $cost_per_1k_prompt ) +
                         ( $stats['completion_tokens'] / 1000 * $cost_per_1k_completion );
        
        $stats['estimated_cost'] = round( $estimated_cost, 4 );
        
        return $stats;
    }

    /**
     * Shortcode: KI-Assistent Widget
     *
     * @param array $atts Attribute
     * @return string HTML
     */
    public function shortcode_assistant( $atts ) {
        if ( ! $this->is_enabled() ) {
            return '';
        }
        
        if ( ! is_user_logged_in() ) {
            return '<div class="tcp-ai-login-required">' .
                   __( 'Bitte melden Sie sich an, um den KI-Assistenten zu nutzen.', 'theme-course-pro' ) .
                   '</div>';
        }
        
        $atts = shortcode_atts( array(
            'course_id' => 0,
            'compact'   => 'no',
        ), $atts, 'tcp_ai_assistant' );
        
        ob_start();
        ?>
        <div class="tcp-ai-assistant" data-course-id="<?php echo intval( $atts['course_id'] ); ?>">
            <div class="tcp-ai-header">
                <span class="tcp-ai-icon"><?php echo TCP_Icons::get( 'cpu', 20 ); ?></span>
                <span class="tcp-ai-title"><?php esc_html_e( 'KI-Lernassistent', 'theme-course-pro' ); ?></span>
                <button class="tcp-ai-toggle" title="<?php esc_attr_e( 'Minimieren', 'theme-course-pro' ); ?>">−</button>
            </div>
            
            <div class="tcp-ai-body">
                <div class="tcp-ai-messages">
                    <div class="tcp-ai-message tcp-ai-message-bot">
                        <div class="tcp-ai-avatar"><?php echo TCP_Icons::get( 'cpu', 20 ); ?></div>
                        <div class="tcp-ai-content">
                            <?php esc_html_e( 'Hallo! Ich bin dein KI-Lernassistent. Wie kann ich dir helfen?', 'theme-course-pro' ); ?>
                        </div>
                    </div>
                </div>
                
                <div class="tcp-ai-suggestions">
                    <button class="tcp-ai-suggestion" data-action="explain">
                        <?php echo TCP_Icons::get( 'lightbulb', 18 ); ?> <?php esc_html_e( 'Erkläre ein Konzept', 'theme-course-pro' ); ?>
                    </button>
                    <button class="tcp-ai-suggestion" data-action="summarize">
                        <?php echo TCP_Icons::get( 'file-text', 18 ); ?> <?php esc_html_e( 'Zusammenfassen', 'theme-course-pro' ); ?>
                    </button>
                    <button class="tcp-ai-suggestion" data-action="quiz">
                        <?php echo TCP_Icons::get( 'help-circle', 18 ); ?> <?php esc_html_e( 'Quiz erstellen', 'theme-course-pro' ); ?>
                    </button>
                </div>
                
                <div class="tcp-ai-input-area">
                    <textarea class="tcp-ai-input" placeholder="<?php esc_attr_e( 'Stelle eine Frage...', 'theme-course-pro' ); ?>" rows="1"></textarea>
                    <button class="tcp-ai-send" title="<?php esc_attr_e( 'Senden', 'theme-course-pro' ); ?>">
                        ➤
                    </button>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    // AJAX Handler

    /**
     * AJAX: Chat
     */
    public function ajax_chat() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        $message = isset( $_POST['message'] ) ? sanitize_textarea_field( $_POST['message'] ) : '';
        $course_id = isset( $_POST['course_id'] ) ? intval( $_POST['course_id'] ) : 0;
        $history = isset( $_POST['history'] ) ? $_POST['history'] : array();
        
        // History bereinigen
        $clean_history = array();
        if ( is_array( $history ) ) {
            foreach ( $history as $entry ) {
                if ( isset( $entry['role'] ) && isset( $entry['content'] ) ) {
                    $clean_history[] = array(
                        'role'    => sanitize_text_field( $entry['role'] ),
                        'content' => sanitize_textarea_field( $entry['content'] ),
                    );
                }
            }
        }
        
        if ( empty( $message ) ) {
            wp_send_json_error( array( 'message' => __( 'Nachricht fehlt.', 'theme-course-pro' ) ) );
        }
        
        $result = $this->chat( $message, $course_id, $clean_history );
        
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        
        wp_send_json_success( array(
            'response' => $result['content'],
            'usage'    => $result['usage'],
        ) );
    }

    /**
     * AJAX: Erklären
     */
    public function ajax_explain() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        $concept = isset( $_POST['concept'] ) ? sanitize_text_field( $_POST['concept'] ) : '';
        $level = isset( $_POST['level'] ) ? sanitize_text_field( $_POST['level'] ) : 'intermediate';
        $course_id = isset( $_POST['course_id'] ) ? intval( $_POST['course_id'] ) : 0;
        
        if ( empty( $concept ) ) {
            wp_send_json_error( array( 'message' => __( 'Konzept fehlt.', 'theme-course-pro' ) ) );
        }
        
        $result = $this->explain_concept( $concept, $level, $course_id );
        
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        
        wp_send_json_success( array(
            'explanation' => $result['content'],
            'usage'       => $result['usage'],
        ) );
    }

    /**
     * AJAX: Zusammenfassen
     */
    public function ajax_summarize() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        $text = isset( $_POST['text'] ) ? sanitize_textarea_field( $_POST['text'] ) : '';
        $length = isset( $_POST['length'] ) ? intval( $_POST['length'] ) : 150;
        
        if ( empty( $text ) ) {
            wp_send_json_error( array( 'message' => __( 'Text fehlt.', 'theme-course-pro' ) ) );
        }
        
        $result = $this->summarize( $text, $length );
        
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        
        wp_send_json_success( array(
            'summary' => $result['content'],
            'usage'   => $result['usage'],
        ) );
    }

    /**
     * AJAX: Quiz generieren
     */
    public function ajax_generate_quiz() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => __( 'Keine Berechtigung.', 'theme-course-pro' ) ) );
        }
        
        $content = isset( $_POST['content'] ) ? sanitize_textarea_field( $_POST['content'] ) : '';
        $count = isset( $_POST['count'] ) ? intval( $_POST['count'] ) : 5;
        $types = isset( $_POST['types'] ) ? array_map( 'sanitize_text_field', $_POST['types'] ) : array( 'single_choice' );
        
        if ( empty( $content ) ) {
            wp_send_json_error( array( 'message' => __( 'Inhalt fehlt.', 'theme-course-pro' ) ) );
        }
        
        $result = $this->generate_quiz_questions( $content, $count, $types );
        
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        
        wp_send_json_success( $result );
    }

    /**
     * AJAX: Übersetzen
     */
    public function ajax_translate() {
        check_ajax_referer( 'tcp_nonce', 'nonce' );
        
        $text = isset( $_POST['text'] ) ? sanitize_textarea_field( $_POST['text'] ) : '';
        $target = isset( $_POST['target_language'] ) ? sanitize_text_field( $_POST['target_language'] ) : 'en';
        
        if ( empty( $text ) ) {
            wp_send_json_error( array( 'message' => __( 'Text fehlt.', 'theme-course-pro' ) ) );
        }
        
        $result = $this->translate( $text, $target );
        
        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }
        
        wp_send_json_success( array(
            'translation' => $result['content'],
            'usage'       => $result['usage'],
        ) );
    }
}

// Globale Funktion
function tcp_ai() {
    return TCP_AI_Assistant::instance();
}
