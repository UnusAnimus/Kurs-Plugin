<?php
/**
 * Quiz Custom Post Type
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Quiz Post Type Klasse
 */
class TCP_Quiz {

    /**
     * Post Type Name
     *
     * @var string
     */
    public static $post_type = 'tcp_quiz';

    /**
     * Konstruktor
     */
    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
        add_action( 'save_post_' . self::$post_type, array( $this, 'save_meta_boxes' ), 10, 2 );
    }

    /**
     * Registriere den Post Type
     */
    public function register() {
        $labels = array(
            'name'                  => _x( 'Quiz', 'Post Type General Name', 'theme-course-pro' ),
            'singular_name'         => _x( 'Quiz', 'Post Type Singular Name', 'theme-course-pro' ),
            'menu_name'             => __( 'Quiz', 'theme-course-pro' ),
            'name_admin_bar'        => __( 'Quiz', 'theme-course-pro' ),
            'archives'              => __( 'Quiz-Archiv', 'theme-course-pro' ),
            'attributes'            => __( 'Quiz-Attribute', 'theme-course-pro' ),
            'all_items'             => __( 'Alle Quiz', 'theme-course-pro' ),
            'add_new_item'          => __( 'Neues Quiz hinzufügen', 'theme-course-pro' ),
            'add_new'               => __( 'Neues Quiz', 'theme-course-pro' ),
            'new_item'              => __( 'Neues Quiz', 'theme-course-pro' ),
            'edit_item'             => __( 'Quiz bearbeiten', 'theme-course-pro' ),
            'update_item'           => __( 'Quiz aktualisieren', 'theme-course-pro' ),
            'view_item'             => __( 'Quiz ansehen', 'theme-course-pro' ),
            'view_items'            => __( 'Quiz ansehen', 'theme-course-pro' ),
            'search_items'          => __( 'Quiz durchsuchen', 'theme-course-pro' ),
            'not_found'             => __( 'Keine Quiz gefunden', 'theme-course-pro' ),
            'not_found_in_trash'    => __( 'Keine Quiz im Papierkorb gefunden', 'theme-course-pro' ),
        );
        
        $args = array(
            'label'               => __( 'Quiz', 'theme-course-pro' ),
            'description'         => __( 'Kurs-Quiz', 'theme-course-pro' ),
            'labels'              => $labels,
            'supports'            => array( 'title', 'editor', 'revisions' ),
            'hierarchical'        => false,
            'public'              => true,
            'show_ui'             => true,
            'show_in_menu'        => false,
            'menu_position'       => 27,
            'menu_icon'           => 'dashicons-forms',
            'show_in_admin_bar'   => true,
            'show_in_nav_menus'   => false,
            'can_export'          => true,
            'has_archive'         => false,
            'exclude_from_search' => true,
            'publicly_queryable'  => true,
            'capability_type'     => 'post',
            'show_in_rest'        => true,
            'rewrite'             => array(
                'slug'       => 'quiz',
                'with_front' => false,
            ),
        );
        
        register_post_type( self::$post_type, $args );
    }

    /**
     * Füge Meta Boxes hinzu
     */
    public function add_meta_boxes() {
        // Quiz-Einstellungen
        add_meta_box(
            'tcp_quiz_settings',
            __( 'Quiz-Einstellungen', 'theme-course-pro' ),
            array( $this, 'render_settings_meta_box' ),
            self::$post_type,
            'normal',
            'high'
        );
        
        // Zugehöriger Kurs
        add_meta_box(
            'tcp_quiz_course',
            __( 'Zugehöriger Kurs', 'theme-course-pro' ),
            array( $this, 'render_course_meta_box' ),
            self::$post_type,
            'side',
            'high'
        );
        
        // Fragen
        add_meta_box(
            'tcp_quiz_questions',
            __( 'Fragen', 'theme-course-pro' ),
            array( $this, 'render_questions_meta_box' ),
            self::$post_type,
            'normal',
            'default'
        );
    }

    /**
     * Render Quiz-Einstellungen Meta Box
     *
     * @param WP_Post $post Post-Objekt
     */
    public function render_settings_meta_box( $post ) {
        wp_nonce_field( 'tcp_quiz_settings_nonce', 'tcp_quiz_settings_nonce' );
        
        $passing_score      = get_post_meta( $post->ID, '_tcp_quiz_passing_score', true ) ?: 70;
        $time_limit         = get_post_meta( $post->ID, '_tcp_quiz_time_limit', true );
        $max_attempts       = get_post_meta( $post->ID, '_tcp_quiz_max_attempts', true );
        $randomize          = get_post_meta( $post->ID, '_tcp_quiz_randomize', true );
        $randomize_answers  = get_post_meta( $post->ID, '_tcp_quiz_randomize_answers', true );
        $show_correct       = get_post_meta( $post->ID, '_tcp_quiz_show_correct', true );
        $certificate        = get_post_meta( $post->ID, '_tcp_quiz_certificate', true );
        $points_per_correct = get_post_meta( $post->ID, '_tcp_quiz_points_per_correct', true ) ?: 10;
        ?>
        <div class="tcp-meta-box-content">
            <div class="tcp-grid-2">
                <p>
                    <label for="tcp_quiz_passing_score"><strong><?php esc_html_e( 'Bestehensgrenze (%)', 'theme-course-pro' ); ?></strong></label><br>
                    <input type="number" id="tcp_quiz_passing_score" name="tcp_quiz_passing_score" value="<?php echo esc_attr( $passing_score ); ?>" class="small-text" min="0" max="100">
                </p>
                
                <p>
                    <label for="tcp_quiz_time_limit"><strong><?php esc_html_e( 'Zeitlimit (Minuten)', 'theme-course-pro' ); ?></strong></label><br>
                    <input type="number" id="tcp_quiz_time_limit" name="tcp_quiz_time_limit" value="<?php echo esc_attr( $time_limit ); ?>" class="small-text" min="0">
                    <span class="description"><?php esc_html_e( '0 = Kein Limit', 'theme-course-pro' ); ?></span>
                </p>
                
                <p>
                    <label for="tcp_quiz_max_attempts"><strong><?php esc_html_e( 'Maximale Versuche', 'theme-course-pro' ); ?></strong></label><br>
                    <input type="number" id="tcp_quiz_max_attempts" name="tcp_quiz_max_attempts" value="<?php echo esc_attr( $max_attempts ); ?>" class="small-text" min="0">
                    <span class="description"><?php esc_html_e( '0 = Unbegrenzt', 'theme-course-pro' ); ?></span>
                </p>
                
                <p>
                    <label for="tcp_quiz_points_per_correct"><strong><?php esc_html_e( 'Punkte pro richtige Antwort', 'theme-course-pro' ); ?></strong></label><br>
                    <input type="number" id="tcp_quiz_points_per_correct" name="tcp_quiz_points_per_correct" value="<?php echo esc_attr( $points_per_correct ); ?>" class="small-text" min="0">
                </p>
            </div>
            
            <hr>
            
            <p>
                <label>
                    <input type="checkbox" name="tcp_quiz_randomize" value="1" <?php checked( $randomize, '1' ); ?>>
                    <strong><?php esc_html_e( 'Fragen zufällig anordnen', 'theme-course-pro' ); ?></strong>
                </label>
            </p>
            
            <p>
                <label>
                    <input type="checkbox" name="tcp_quiz_randomize_answers" value="1" <?php checked( $randomize_answers, '1' ); ?>>
                    <strong><?php esc_html_e( 'Antwortoptionen zufällig anordnen', 'theme-course-pro' ); ?></strong>
                </label>
                <span class="description" style="display: block; margin-left: 24px;"><?php esc_html_e( 'Gilt für Multiple/Single Choice Fragen', 'theme-course-pro' ); ?></span>
            </p>
            
            <p>
                <label>
                    <input type="checkbox" name="tcp_quiz_show_correct" value="1" <?php checked( $show_correct, '1' ); ?>>
                    <strong><?php esc_html_e( 'Richtige Antworten nach Quiz anzeigen', 'theme-course-pro' ); ?></strong>
                </label>
            </p>
            
            <p>
                <label>
                    <input type="checkbox" name="tcp_quiz_certificate" value="1" <?php checked( $certificate, '1' ); ?>>
                    <strong><?php esc_html_e( 'Zertifikat bei Bestehen ausstellen', 'theme-course-pro' ); ?></strong>
                </label>
            </p>
        </div>
        
        <style>
            .tcp-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        </style>
        <?php
    }

    /**
     * Render Kurs Meta Box
     *
     * @param WP_Post $post Post-Objekt
     */
    public function render_course_meta_box( $post ) {
        $course_id = get_post_meta( $post->ID, '_tcp_quiz_course_id', true );
        $lesson_id = get_post_meta( $post->ID, '_tcp_quiz_lesson_id', true );
        
        $courses = get_posts( array(
            'post_type'      => 'tcp_course',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ) );
        
        // Lektionen für den ausgewählten Kurs laden
        $lessons = array();
        if ( $course_id ) {
            $lessons = get_posts( array(
                'post_type'      => 'tcp_lesson',
                'posts_per_page' => -1,
                'meta_key'       => '_tcp_lesson_course_id',
                'meta_value'     => $course_id,
                'orderby'        => 'menu_order',
                'order'          => 'ASC',
            ) );
        }
        ?>
        <p>
            <label><strong><?php esc_html_e( 'Kurs', 'theme-course-pro' ); ?></strong></label><br>
            <select id="tcp_quiz_course_id" name="tcp_quiz_course_id" style="width: 100%;">
                <option value=""><?php esc_html_e( '— Kurs auswählen —', 'theme-course-pro' ); ?></option>
                <?php foreach ( $courses as $course ) : ?>
                    <option value="<?php echo esc_attr( $course->ID ); ?>" <?php selected( $course_id, $course->ID ); ?>>
                        <?php echo esc_html( $course->post_title ); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        
        <p>
            <label><strong><?php esc_html_e( 'Nach Lektion (optional)', 'theme-course-pro' ); ?></strong></label><br>
            <select id="tcp_quiz_lesson_id" name="tcp_quiz_lesson_id" style="width: 100%;">
                <option value=""><?php esc_html_e( '— Keine Lektion —', 'theme-course-pro' ); ?></option>
                <?php foreach ( $lessons as $lesson ) : ?>
                    <option value="<?php echo esc_attr( $lesson->ID ); ?>" <?php selected( $lesson_id, $lesson->ID ); ?>>
                        <?php echo esc_html( $lesson->post_title ); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <span class="description"><?php esc_html_e( 'Quiz wird nach dieser Lektion angezeigt', 'theme-course-pro' ); ?></span>
        </p>
        
        <script>
        jQuery(document).ready(function($) {
            $('#tcp_quiz_course_id').on('change', function() {
                var courseId = $(this).val();
                var $lessonSelect = $('#tcp_quiz_lesson_id');
                
                $lessonSelect.html('<option value=""><?php esc_html_e( '— Lade Lektionen... —', 'theme-course-pro' ); ?></option>');
                
                if (!courseId) {
                    $lessonSelect.html('<option value=""><?php esc_html_e( '— Keine Lektion —', 'theme-course-pro' ); ?></option>');
                    return;
                }
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'tcp_get_course_lessons',
                        course_id: courseId,
                        nonce: '<?php echo wp_create_nonce( 'tcp_admin_nonce' ); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            var html = '<option value=""><?php esc_html_e( '— Keine Lektion —', 'theme-course-pro' ); ?></option>';
                            $.each(response.data, function(i, lesson) {
                                html += '<option value="' + lesson.id + '">' + lesson.title + '</option>';
                            });
                            $lessonSelect.html(html);
                        }
                    }
                });
            });
        });
        </script>
        <?php
    }

    /**
     * Render Fragen Meta Box
     *
     * @param WP_Post $post Post-Objekt
     */
    public function render_questions_meta_box( $post ) {
        $questions = get_post_meta( $post->ID, '_tcp_quiz_questions', true ) ?: array();
        ?>
        <div id="tcp-questions-builder">
            <div class="tcp-questions-list">
                <?php if ( ! empty( $questions ) ) : ?>
                    <?php foreach ( $questions as $q_index => $question ) : ?>
                        <?php $this->render_question_template( $q_index, $question ); ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="tcp-add-question-buttons">
                <button type="button" class="button button-primary tcp-add-question" data-type="multiple_choice">
                    <?php esc_html_e( '+ Multiple Choice', 'theme-course-pro' ); ?>
                </button>
                <button type="button" class="button tcp-add-question" data-type="single_choice">
                    <?php esc_html_e( '+ Single Choice', 'theme-course-pro' ); ?>
                </button>
                <button type="button" class="button tcp-add-question" data-type="true_false">
                    <?php esc_html_e( '+ Wahr/Falsch', 'theme-course-pro' ); ?>
                </button>
                <button type="button" class="button tcp-add-question" data-type="text">
                    <?php esc_html_e( '+ Freitext', 'theme-course-pro' ); ?>
                </button>
                <button type="button" class="button tcp-add-question" data-type="fill_blank">
                    <?php esc_html_e( '+ Lückentext', 'theme-course-pro' ); ?>
                </button>
                <button type="button" class="button tcp-add-question" data-type="matching">
                    <?php esc_html_e( '+ Zuordnung', 'theme-course-pro' ); ?>
                </button>
                <button type="button" class="button tcp-add-question" data-type="ordering">
                    <?php esc_html_e( '+ Reihenfolge', 'theme-course-pro' ); ?>
                </button>
            </div>
            
            <hr>
            
            <div class="tcp-ai-generate" style="margin-top: 15px;">
                <button type="button" class="button tcp-generate-quiz-ai" disabled>
                    <?php echo TCP_Icons::get( 'cpu', 18 ); ?> <?php esc_html_e( 'Quiz mit KI generieren', 'theme-course-pro' ); ?>
                </button>
                <span class="description"><?php esc_html_e( 'KI-Einstellungen konfigurieren um diese Funktion zu nutzen.', 'theme-course-pro' ); ?></span>
            </div>
        </div>
        
        <!-- Question Template (versteckt) -->
        <script type="text/html" id="tcp-question-template">
            <?php $this->render_question_template( '{{INDEX}}', array() ); ?>
        </script>
        
        <style>
            .tcp-question { background: #f9f9f9; border: 1px solid #ddd; padding: 15px; margin-bottom: 15px; position: relative; }
            .tcp-question-header { display: flex; align-items: center; gap: 10px; margin-bottom: 15px; }
            .tcp-question-header .tcp-question-handle { cursor: move; }
            .tcp-question-header .tcp-question-type { background: #0073aa; color: #fff; padding: 2px 8px; border-radius: 3px; font-size: 12px; }
            .tcp-question-header .tcp-question-title { flex: 1; }
            .tcp-question-header .tcp-remove-question { color: #a00; }
            .tcp-question-content textarea { width: 100%; }
            .tcp-answers-list { margin: 15px 0; }
            .tcp-answer-item { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; padding: 8px; background: #fff; border: 1px solid #e0e0e0; }
            .tcp-answer-item input[type="text"] { flex: 1; }
            .tcp-answer-item .tcp-answer-correct { }
            .tcp-add-question-buttons { margin-top: 15px; display: flex; flex-wrap: wrap; gap: 10px; }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            var questionIndex = <?php echo count( $questions ); ?>;
            
            // Frage hinzufügen
            $('.tcp-add-question').on('click', function() {
                var type = $(this).data('type');
                var template = $('#tcp-question-template').html();
                template = template.replace(/{{INDEX}}/g, questionIndex);
                template = template.replace(/{{TYPE}}/g, type);
                
                $('.tcp-questions-list').append(template);
                questionIndex++;
            });
            
            // Frage entfernen
            $(document).on('click', '.tcp-remove-question', function() {
                $(this).closest('.tcp-question').remove();
            });
            
            // Antwort hinzufügen
            $(document).on('click', '.tcp-add-answer', function() {
                var $question = $(this).closest('.tcp-question');
                var qIndex = $question.data('index');
                var aIndex = $question.find('.tcp-answer-item').length;
                var type = $question.find('input[name$="[type]"]').val();
                var inputType = (type === 'multiple_choice') ? 'checkbox' : 'radio';
                
                var answerHtml = '<div class="tcp-answer-item">' +
                    '<input type="' + inputType + '" name="tcp_quiz_questions[' + qIndex + '][answers][' + aIndex + '][correct]" value="1">' +
                    '<input type="text" name="tcp_quiz_questions[' + qIndex + '][answers][' + aIndex + '][text]" placeholder="<?php esc_attr_e( 'Antwort', 'theme-course-pro' ); ?>">' +
                    '<button type="button" class="button tcp-remove-answer">&times;</button>' +
                '</div>';
                
                $question.find('.tcp-answers-list').append(answerHtml);
            });
            
            // Antwort entfernen
            $(document).on('click', '.tcp-remove-answer', function() {
                $(this).closest('.tcp-answer-item').remove();
            });
            
            // Matching-Paar hinzufügen
            $(document).on('click', '.tcp-add-matching-pair', function() {
                var $question = $(this).closest('.tcp-question');
                var qIndex = $question.data('index');
                
                var pairHtml = '<div class="tcp-matching-pair-item" style="display: flex; gap: 10px; margin-bottom: 8px; align-items: center;">' +
                    '<input type="text" name="tcp_quiz_questions[' + qIndex + '][left_items][]" placeholder="<?php esc_attr_e( 'Linke Seite', 'theme-course-pro' ); ?>" style="flex: 1;">' +
                    '<span style="color: #999;">↔</span>' +
                    '<input type="text" name="tcp_quiz_questions[' + qIndex + '][right_items][]" placeholder="<?php esc_attr_e( 'Rechte Seite', 'theme-course-pro' ); ?>" style="flex: 1;">' +
                    '<button type="button" class="button tcp-remove-matching-pair">&times;</button>' +
                '</div>';
                
                $question.find('.tcp-matching-pairs-list').append(pairHtml);
            });
            
            // Matching-Paar entfernen
            $(document).on('click', '.tcp-remove-matching-pair', function() {
                $(this).closest('.tcp-matching-pair-item').remove();
            });
            
            // Ordering-Element hinzufügen
            $(document).on('click', '.tcp-add-ordering-item', function() {
                var $question = $(this).closest('.tcp-question');
                var qIndex = $question.data('index');
                var itemNum = $question.find('.tcp-ordering-item-input').length + 1;
                
                var itemHtml = '<div class="tcp-ordering-item-input" style="display: flex; gap: 10px; margin-bottom: 8px; align-items: center;">' +
                    '<span style="color: #999; min-width: 20px;">' + itemNum + '.</span>' +
                    '<input type="text" name="tcp_quiz_questions[' + qIndex + '][items][]" placeholder="<?php esc_attr_e( 'Element', 'theme-course-pro' ); ?>" style="flex: 1;">' +
                    '<button type="button" class="button tcp-remove-ordering-item">&times;</button>' +
                '</div>';
                
                $question.find('.tcp-ordering-items-list').append(itemHtml);
                updateOrderingNumbers($question);
            });
            
            // Ordering-Element entfernen
            $(document).on('click', '.tcp-remove-ordering-item', function() {
                var $question = $(this).closest('.tcp-question');
                $(this).closest('.tcp-ordering-item-input').remove();
                updateOrderingNumbers($question);
            });
            
            // Nummerierung aktualisieren
            function updateOrderingNumbers($question) {
                $question.find('.tcp-ordering-item-input').each(function(idx) {
                    $(this).find('span').first().text((idx + 1) + '.');
                });
            }
        });
        </script>
        <?php
    }

    /**
     * Render Frage Template
     *
     * @param int|string $index    Frage-Index
     * @param array      $question Frage-Daten
     */
    private function render_question_template( $index, $question ) {
        $type     = isset( $question['type'] ) ? $question['type'] : '{{TYPE}}';
        $text     = isset( $question['text'] ) ? $question['text'] : '';
        $answers  = isset( $question['answers'] ) ? $question['answers'] : array();
        $points   = isset( $question['points'] ) ? $question['points'] : 1;
        $hint     = isset( $question['hint'] ) ? $question['hint'] : '';
        
        $type_labels = array(
            'multiple_choice' => __( 'Multiple Choice', 'theme-course-pro' ),
            'single_choice'   => __( 'Single Choice', 'theme-course-pro' ),
            'true_false'      => __( 'Wahr/Falsch', 'theme-course-pro' ),
            'text'            => __( 'Freitext', 'theme-course-pro' ),
            'fill_blank'      => __( 'Lückentext', 'theme-course-pro' ),
            'matching'        => __( 'Zuordnung', 'theme-course-pro' ),
            'ordering'        => __( 'Reihenfolge', 'theme-course-pro' ),
        );
        ?>
        <div class="tcp-question" data-index="<?php echo esc_attr( $index ); ?>">
            <input type="hidden" name="tcp_quiz_questions[<?php echo esc_attr( $index ); ?>][type]" value="<?php echo esc_attr( $type ); ?>">
            
            <div class="tcp-question-header">
                <span class="dashicons dashicons-menu tcp-question-handle"></span>
                <span class="tcp-question-type"><?php echo isset( $type_labels[ $type ] ) ? esc_html( $type_labels[ $type ] ) : $type; ?></span>
                <span class="tcp-question-title"><?php printf( esc_html__( 'Frage %s', 'theme-course-pro' ), '<span class="tcp-question-number">' . ( is_numeric( $index ) ? $index + 1 : '#' ) . '</span>' ); ?></span>
                <label>
                    <?php esc_html_e( 'Punkte:', 'theme-course-pro' ); ?>
                    <input type="number" name="tcp_quiz_questions[<?php echo esc_attr( $index ); ?>][points]" value="<?php echo esc_attr( $points ); ?>" class="small-text" min="1">
                </label>
                <button type="button" class="button-link tcp-remove-question"><?php esc_html_e( 'Entfernen', 'theme-course-pro' ); ?></button>
            </div>
            
            <div class="tcp-question-content">
                <p>
                    <textarea name="tcp_quiz_questions[<?php echo esc_attr( $index ); ?>][text]" rows="3" placeholder="<?php esc_attr_e( 'Frage eingeben...', 'theme-course-pro' ); ?>"><?php echo esc_textarea( $text ); ?></textarea>
                </p>
                
                <?php if ( in_array( $type, array( 'multiple_choice', 'single_choice', '{{TYPE}}' ), true ) ) : ?>
                    <div class="tcp-answers-list">
                        <p><strong><?php esc_html_e( 'Antworten:', 'theme-course-pro' ); ?></strong> <small>(<?php esc_html_e( 'Richtige Antwort(en) markieren', 'theme-course-pro' ); ?>)</small></p>
                        <?php if ( ! empty( $answers ) ) : ?>
                            <?php foreach ( $answers as $a_index => $answer ) : ?>
                                <div class="tcp-answer-item">
                                    <input type="<?php echo $type === 'multiple_choice' ? 'checkbox' : 'radio'; ?>" 
                                           name="tcp_quiz_questions[<?php echo esc_attr( $index ); ?>][answers][<?php echo esc_attr( $a_index ); ?>][correct]" 
                                           value="1" 
                                           <?php checked( isset( $answer['correct'] ) && $answer['correct'] ); ?>>
                                    <input type="text" 
                                           name="tcp_quiz_questions[<?php echo esc_attr( $index ); ?>][answers][<?php echo esc_attr( $a_index ); ?>][text]" 
                                           value="<?php echo esc_attr( $answer['text'] ); ?>" 
                                           placeholder="<?php esc_attr_e( 'Antwort', 'theme-course-pro' ); ?>">
                                    <button type="button" class="button tcp-remove-answer">&times;</button>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="button tcp-add-answer"><?php esc_html_e( '+ Antwort hinzufügen', 'theme-course-pro' ); ?></button>
                <?php endif; ?>
                
                <?php if ( $type === 'true_false' ) : ?>
                    <div class="tcp-answers-list">
                        <p><strong><?php esc_html_e( 'Richtige Antwort:', 'theme-course-pro' ); ?></strong></p>
                        <label>
                            <input type="radio" name="tcp_quiz_questions[<?php echo esc_attr( $index ); ?>][correct]" value="true" <?php checked( isset( $question['correct'] ) && $question['correct'] === 'true' ); ?>>
                            <?php esc_html_e( 'Wahr', 'theme-course-pro' ); ?>
                        </label>
                        <label>
                            <input type="radio" name="tcp_quiz_questions[<?php echo esc_attr( $index ); ?>][correct]" value="false" <?php checked( isset( $question['correct'] ) && $question['correct'] === 'false' ); ?>>
                            <?php esc_html_e( 'Falsch', 'theme-course-pro' ); ?>
                        </label>
                    </div>
                <?php endif; ?>
                
                <?php if ( $type === 'text' ) : ?>
                    <p>
                        <label><strong><?php esc_html_e( 'Erwartete Schlüsselwörter (optional):', 'theme-course-pro' ); ?></strong></label><br>
                        <input type="text" name="tcp_quiz_questions[<?php echo esc_attr( $index ); ?>][keywords]" value="<?php echo esc_attr( isset( $question['keywords'] ) ? $question['keywords'] : '' ); ?>" class="large-text" placeholder="<?php esc_attr_e( 'Kommagetrennt', 'theme-course-pro' ); ?>">
                    </p>
                <?php endif; ?>
                
                <?php if ( $type === 'matching' ) : 
                    $left_items = isset( $question['left_items'] ) ? $question['left_items'] : array();
                    $right_items = isset( $question['right_items'] ) ? $question['right_items'] : array();
                ?>
                    <div class="tcp-matching-editor">
                        <p><strong><?php esc_html_e( 'Zuordnungs-Paare:', 'theme-course-pro' ); ?></strong> <small>(<?php esc_html_e( 'Linke Spalte wird mit rechter Spalte in gleicher Zeile verbunden', 'theme-course-pro' ); ?>)</small></p>
                        <div class="tcp-matching-pairs-list">
                            <?php 
                            $pair_count = max( count( $left_items ), count( $right_items ), 2 );
                            for ( $p = 0; $p < $pair_count; $p++ ) : 
                            ?>
                                <div class="tcp-matching-pair-item" style="display: flex; gap: 10px; margin-bottom: 8px; align-items: center;">
                                    <input type="text" 
                                           name="tcp_quiz_questions[<?php echo esc_attr( $index ); ?>][left_items][]" 
                                           value="<?php echo esc_attr( isset( $left_items[ $p ] ) ? $left_items[ $p ] : '' ); ?>" 
                                           placeholder="<?php esc_attr_e( 'Linke Seite', 'theme-course-pro' ); ?>"
                                           style="flex: 1;">
                                    <span style="color: #999;">↔</span>
                                    <input type="text" 
                                           name="tcp_quiz_questions[<?php echo esc_attr( $index ); ?>][right_items][]" 
                                           value="<?php echo esc_attr( isset( $right_items[ $p ] ) ? $right_items[ $p ] : '' ); ?>" 
                                           placeholder="<?php esc_attr_e( 'Rechte Seite', 'theme-course-pro' ); ?>"
                                           style="flex: 1;">
                                    <button type="button" class="button tcp-remove-matching-pair">&times;</button>
                                </div>
                            <?php endfor; ?>
                        </div>
                        <button type="button" class="button tcp-add-matching-pair"><?php esc_html_e( '+ Paar hinzufügen', 'theme-course-pro' ); ?></button>
                    </div>
                <?php endif; ?>
                
                <?php if ( $type === 'ordering' ) : 
                    $items = isset( $question['items'] ) ? $question['items'] : array();
                ?>
                    <div class="tcp-ordering-editor">
                        <p><strong><?php esc_html_e( 'Elemente in korrekter Reihenfolge:', 'theme-course-pro' ); ?></strong> <small>(<?php esc_html_e( 'Die Reihenfolge hier ist die richtige Lösung', 'theme-course-pro' ); ?>)</small></p>
                        <div class="tcp-ordering-items-list">
                            <?php 
                            $item_count = max( count( $items ), 3 );
                            for ( $i = 0; $i < $item_count; $i++ ) : 
                            ?>
                                <div class="tcp-ordering-item-input" style="display: flex; gap: 10px; margin-bottom: 8px; align-items: center;">
                                    <span style="color: #999; min-width: 20px;"><?php echo $i + 1; ?>.</span>
                                    <input type="text" 
                                           name="tcp_quiz_questions[<?php echo esc_attr( $index ); ?>][items][]" 
                                           value="<?php echo esc_attr( isset( $items[ $i ] ) ? $items[ $i ] : '' ); ?>" 
                                           placeholder="<?php printf( esc_attr__( 'Element %d', 'theme-course-pro' ), $i + 1 ); ?>"
                                           style="flex: 1;">
                                    <button type="button" class="button tcp-remove-ordering-item">&times;</button>
                                </div>
                            <?php endfor; ?>
                        </div>
                        <button type="button" class="button tcp-add-ordering-item"><?php esc_html_e( '+ Element hinzufügen', 'theme-course-pro' ); ?></button>
                    </div>
                <?php endif; ?>
                
                <p>
                    <label><strong><?php esc_html_e( 'Hinweis (optional):', 'theme-course-pro' ); ?></strong></label><br>
                    <input type="text" name="tcp_quiz_questions[<?php echo esc_attr( $index ); ?>][hint]" value="<?php echo esc_attr( $hint ); ?>" class="large-text" placeholder="<?php esc_attr_e( 'Wird bei falscher Antwort angezeigt', 'theme-course-pro' ); ?>">
                </p>
            </div>
        </div>
        <?php
    }

    /**
     * Speichere Meta Box Daten
     *
     * @param int     $post_id Post ID
     * @param WP_Post $post    Post-Objekt
     */
    public function save_meta_boxes( $post_id, $post ) {
        // Prüfe Nonce
        if ( ! isset( $_POST['tcp_quiz_settings_nonce'] ) || ! wp_verify_nonce( $_POST['tcp_quiz_settings_nonce'], 'tcp_quiz_settings_nonce' ) ) {
            return;
        }
        
        // Prüfe Autosave
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }
        
        // Prüfe Berechtigung
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        
        // Speichere Einstellungen
        $fields = array(
            'tcp_quiz_passing_score'      => '_tcp_quiz_passing_score',
            'tcp_quiz_time_limit'         => '_tcp_quiz_time_limit',
            'tcp_quiz_max_attempts'       => '_tcp_quiz_max_attempts',
            'tcp_quiz_randomize'          => '_tcp_quiz_randomize',
            'tcp_quiz_randomize_answers'  => '_tcp_quiz_randomize_answers',
            'tcp_quiz_show_correct'       => '_tcp_quiz_show_correct',
            'tcp_quiz_certificate'        => '_tcp_quiz_certificate',
            'tcp_quiz_points_per_correct' => '_tcp_quiz_points_per_correct',
            'tcp_quiz_course_id'          => '_tcp_quiz_course_id',
            'tcp_quiz_lesson_id'          => '_tcp_quiz_lesson_id',
        );
        
        foreach ( $fields as $post_key => $meta_key ) {
            if ( isset( $_POST[ $post_key ] ) ) {
                update_post_meta( $post_id, $meta_key, sanitize_text_field( $_POST[ $post_key ] ) );
            } else {
                delete_post_meta( $post_id, $meta_key );
            }
        }
        
        // Speichere Fragen
        if ( isset( $_POST['tcp_quiz_questions'] ) && is_array( $_POST['tcp_quiz_questions'] ) ) {
            $questions = array();
            foreach ( $_POST['tcp_quiz_questions'] as $question ) {
                $q = array(
                    'type'   => sanitize_text_field( $question['type'] ),
                    'text'   => wp_kses_post( $question['text'] ),
                    'points' => absint( $question['points'] ),
                    'hint'   => sanitize_text_field( isset( $question['hint'] ) ? $question['hint'] : '' ),
                );
                
                // Antworten für Multiple/Single Choice
                if ( isset( $question['answers'] ) && is_array( $question['answers'] ) ) {
                    $q['answers'] = array();
                    foreach ( $question['answers'] as $answer ) {
                        $q['answers'][] = array(
                            'text'    => sanitize_text_field( $answer['text'] ),
                            'correct' => isset( $answer['correct'] ) && $answer['correct'],
                        );
                    }
                }
                
                // Wahr/Falsch
                if ( isset( $question['correct'] ) ) {
                    $q['correct'] = sanitize_text_field( $question['correct'] );
                }
                
                // Freitext Keywords
                if ( isset( $question['keywords'] ) ) {
                    $q['keywords'] = sanitize_text_field( $question['keywords'] );
                }
                
                $questions[] = $q;
            }
            update_post_meta( $post_id, '_tcp_quiz_questions', $questions );
        }
    }
}
