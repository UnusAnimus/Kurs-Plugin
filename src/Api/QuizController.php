<?php
/**
 * Quiz REST API Controller
 *
 * Provides REST endpoints for quiz operations.
 *
 * @package    ThemeCoursePro
 * @subpackage ThemeCoursePro/Api
 * @since      1.1.0
 */

namespace ThemeCoursePro\Api;

use WP_REST_Request;
use WP_REST_Response;
use WP_Error;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Quiz REST Controller class.
 *
 * @since 1.1.0
 */
class QuizController extends RestController {

    /**
     * Route base.
     *
     * @var string
     */
    protected $rest_base = 'quizzes';

    /**
     * Register routes.
     *
     * @since 1.1.0
     */
    public function register_routes() {
        // GET /quizzes - List all quizzes
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base,
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_quizzes' ),
                    'permission_callback' => array( $this, 'get_items_permission_check' ),
                    'args'                => $this->get_collection_params(),
                ),
            )
        );

        // GET /quizzes/{id} - Get single quiz
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/(?P<id>[\d]+)',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_quiz' ),
                    'permission_callback' => array( $this, 'get_item_permission_check' ),
                    'args'                => array(
                        'id' => array(
                            'description' => __( 'Quiz ID', 'theme-course-pro' ),
                            'type'        => 'integer',
                            'required'    => true,
                        ),
                    ),
                ),
            )
        );

        // GET /quizzes/{id}/questions - Get quiz questions
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/(?P<id>[\d]+)/questions',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_quiz_questions' ),
                    'permission_callback' => array( $this, 'check_authenticated' ),
                    'args'                => array(
                        'id' => array(
                            'description' => __( 'Quiz ID', 'theme-course-pro' ),
                            'type'        => 'integer',
                            'required'    => true,
                        ),
                    ),
                ),
            )
        );

        // POST /quizzes/{id}/start - Start quiz attempt
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/(?P<id>[\d]+)/start',
            array(
                array(
                    'methods'             => \WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'start_quiz' ),
                    'permission_callback' => array( $this, 'check_authenticated' ),
                    'args'                => array(
                        'id' => array(
                            'description' => __( 'Quiz ID', 'theme-course-pro' ),
                            'type'        => 'integer',
                            'required'    => true,
                        ),
                    ),
                ),
            )
        );

        // POST /quizzes/{id}/submit - Submit quiz answers
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/(?P<id>[\d]+)/submit',
            array(
                array(
                    'methods'             => \WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'submit_quiz' ),
                    'permission_callback' => array( $this, 'check_authenticated' ),
                    'args'                => array(
                        'id'         => array(
                            'description' => __( 'Quiz ID', 'theme-course-pro' ),
                            'type'        => 'integer',
                            'required'    => true,
                        ),
                        'attempt_id' => array(
                            'description' => __( 'Attempt ID', 'theme-course-pro' ),
                            'type'        => 'integer',
                            'required'    => true,
                        ),
                        'answers'    => array(
                            'description' => __( 'Answers array', 'theme-course-pro' ),
                            'type'        => 'array',
                            'required'    => true,
                        ),
                    ),
                ),
            )
        );

        // POST /quizzes/{id}/answer - Submit single answer
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/(?P<id>[\d]+)/answer',
            array(
                array(
                    'methods'             => \WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'submit_answer' ),
                    'permission_callback' => array( $this, 'check_authenticated' ),
                    'args'                => array(
                        'id'           => array(
                            'description' => __( 'Quiz ID', 'theme-course-pro' ),
                            'type'        => 'integer',
                            'required'    => true,
                        ),
                        'attempt_id'   => array(
                            'description' => __( 'Attempt ID', 'theme-course-pro' ),
                            'type'        => 'integer',
                            'required'    => true,
                        ),
                        'question_id'  => array(
                            'description' => __( 'Question ID', 'theme-course-pro' ),
                            'type'        => 'integer',
                            'required'    => true,
                        ),
                        'answer'       => array(
                            'description' => __( 'Answer value', 'theme-course-pro' ),
                            'type'        => array( 'string', 'array', 'integer' ),
                            'required'    => true,
                        ),
                    ),
                ),
            )
        );

        // GET /quizzes/attempts - Get user's quiz attempts
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/attempts',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_attempts' ),
                    'permission_callback' => array( $this, 'check_authenticated' ),
                    'args'                => array(
                        'quiz_id' => array(
                            'description' => __( 'Filter by Quiz ID', 'theme-course-pro' ),
                            'type'        => 'integer',
                        ),
                        'status'  => array(
                            'description' => __( 'Filter by status', 'theme-course-pro' ),
                            'type'        => 'string',
                            'enum'        => array( 'in_progress', 'completed', 'passed', 'failed' ),
                        ),
                    ),
                ),
            )
        );

        // GET /quizzes/attempts/{id} - Get single attempt with results
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/attempts/(?P<attempt_id>[\d]+)',
            array(
                array(
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_attempt_results' ),
                    'permission_callback' => array( $this, 'check_authenticated' ),
                    'args'                => array(
                        'attempt_id' => array(
                            'description' => __( 'Attempt ID', 'theme-course-pro' ),
                            'type'        => 'integer',
                            'required'    => true,
                        ),
                    ),
                ),
            )
        );
    }

    /**
     * Get quizzes list.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public function get_quizzes( WP_REST_Request $request ) {
        $args = array(
            'post_type'      => 'tcp_quiz',
            'post_status'    => 'publish',
            'posts_per_page' => $request->get_param( 'per_page' ) ?: 10,
            'paged'          => $request->get_param( 'page' ) ?: 1,
            'orderby'        => $request->get_param( 'orderby' ) ?: 'date',
            'order'          => $request->get_param( 'order' ) ?: 'DESC',
        );

        // Filter by course
        $course_id = $request->get_param( 'course_id' );
        if ( $course_id ) {
            $args['meta_query'] = array(
                array(
                    'key'   => '_tcp_quiz_course',
                    'value' => absint( $course_id ),
                ),
            );
        }

        // Filter by lesson
        $lesson_id = $request->get_param( 'lesson_id' );
        if ( $lesson_id ) {
            $args['meta_query'] = array(
                array(
                    'key'   => '_tcp_quiz_lesson',
                    'value' => absint( $lesson_id ),
                ),
            );
        }

        $query   = new \WP_Query( $args );
        $quizzes = array();

        foreach ( $query->posts as $quiz ) {
            $quizzes[] = $this->prepare_quiz_response( $quiz );
        }

        $response = rest_ensure_response( $quizzes );
        $response = $this->add_pagination_headers( $response, $query->found_posts, $args['posts_per_page'] );

        $this->log_request( 'GET', $this->rest_base, array( 'count' => count( $quizzes ) ) );

        return $response;
    }

    /**
     * Get single quiz.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public function get_quiz( WP_REST_Request $request ) {
        $quiz_id = absint( $request->get_param( 'id' ) );
        $quiz    = get_post( $quiz_id );

        if ( ! $quiz || 'tcp_quiz' !== $quiz->post_type ) {
            return new WP_Error(
                'tcp_quiz_not_found',
                __( 'Quiz not found.', 'theme-course-pro' ),
                array( 'status' => 404 )
            );
        }

        $response = $this->prepare_quiz_response( $quiz, true );

        $this->log_request( 'GET', $this->rest_base . '/' . $quiz_id );

        return rest_ensure_response( $response );
    }

    /**
     * Get quiz questions.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public function get_quiz_questions( WP_REST_Request $request ) {
        $quiz_id = absint( $request->get_param( 'id' ) );
        $quiz    = get_post( $quiz_id );

        if ( ! $quiz || 'tcp_quiz' !== $quiz->post_type ) {
            return new WP_Error(
                'tcp_quiz_not_found',
                __( 'Quiz not found.', 'theme-course-pro' ),
                array( 'status' => 404 )
            );
        }

        // Get questions from meta
        $questions_data = get_post_meta( $quiz_id, '_tcp_quiz_questions', true );
        $questions      = array();

        if ( is_array( $questions_data ) ) {
            foreach ( $questions_data as $index => $question ) {
                $questions[] = $this->prepare_question_response( $question, $index );
            }
        }

        $settings = $this->get_quiz_settings( $quiz_id );

        // Shuffle questions if enabled
        if ( ! empty( $settings['shuffle_questions'] ) ) {
            shuffle( $questions );
        }

        $response = array(
            'quiz_id'        => $quiz_id,
            'quiz_title'     => $quiz->post_title,
            'total_questions'=> count( $questions ),
            'time_limit'     => $settings['time_limit'] ?? 0,
            'questions'      => $questions,
        );

        $this->log_request( 'GET', $this->rest_base . '/' . $quiz_id . '/questions' );

        return rest_ensure_response( $response );
    }

    /**
     * Start a quiz attempt.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public function start_quiz( WP_REST_Request $request ) {
        $quiz_id = absint( $request->get_param( 'id' ) );
        $user_id = get_current_user_id();

        $quiz = get_post( $quiz_id );
        if ( ! $quiz || 'tcp_quiz' !== $quiz->post_type ) {
            return new WP_Error(
                'tcp_quiz_not_found',
                __( 'Quiz not found.', 'theme-course-pro' ),
                array( 'status' => 404 )
            );
        }

        // Check if user can take quiz
        $can_take = $this->can_user_take_quiz( $user_id, $quiz_id );
        if ( is_wp_error( $can_take ) ) {
            return $can_take;
        }

        // Use quiz engine if available
        if ( function_exists( 'tcp_quiz_engine' ) ) {
            $result = tcp_quiz_engine()->start_quiz( $quiz_id, $user_id );
            
            if ( is_wp_error( $result ) ) {
                return $result;
            }

            $response = array(
                'success'    => true,
                'attempt_id' => $result,
                'quiz_id'    => $quiz_id,
                'started_at' => current_time( 'mysql' ),
                'message'    => __( 'Quiz started successfully.', 'theme-course-pro' ),
            );
        } else {
            // Fallback: Create attempt directly
            global $wpdb;

            $settings = $this->get_quiz_settings( $quiz_id );
            
            $wpdb->insert(
                $wpdb->prefix . 'tcp_quiz_attempts',
                array(
                    'user_id'      => $user_id,
                    'quiz_id'      => $quiz_id,
                    'started_at'   => current_time( 'mysql' ),
                    'status'       => 'in_progress',
                    'time_limit'   => $settings['time_limit'] ?? 0,
                    'answers_data' => wp_json_encode( array() ),
                ),
                array( '%d', '%d', '%s', '%s', '%d', '%s' )
            );

            $attempt_id = $wpdb->insert_id;

            $response = array(
                'success'    => true,
                'attempt_id' => $attempt_id,
                'quiz_id'    => $quiz_id,
                'started_at' => current_time( 'mysql' ),
                'time_limit' => $settings['time_limit'] ?? 0,
                'message'    => __( 'Quiz started successfully.', 'theme-course-pro' ),
            );
        }

        $this->log_request( 'POST', $this->rest_base . '/' . $quiz_id . '/start', $response );

        return rest_ensure_response( $response );
    }

    /**
     * Submit quiz answers.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public function submit_quiz( WP_REST_Request $request ) {
        $quiz_id    = absint( $request->get_param( 'id' ) );
        $attempt_id = absint( $request->get_param( 'attempt_id' ) );
        $answers    = $request->get_param( 'answers' );
        $user_id    = get_current_user_id();

        // Validate attempt ownership
        $attempt = $this->get_user_attempt( $attempt_id, $user_id );
        if ( is_wp_error( $attempt ) ) {
            return $attempt;
        }

        if ( 'in_progress' !== $attempt->status ) {
            return new WP_Error(
                'tcp_quiz_already_submitted',
                __( 'Quiz has already been submitted.', 'theme-course-pro' ),
                array( 'status' => 400 )
            );
        }

        // Process answers and calculate score
        if ( function_exists( 'tcp_quiz_engine' ) ) {
            $result = tcp_quiz_engine()->submit_quiz( $attempt_id, $answers );
            
            if ( is_wp_error( $result ) ) {
                return $result;
            }

            $response = array(
                'success'     => true,
                'attempt_id'  => $attempt_id,
                'score'       => $result['score'],
                'passed'      => $result['passed'],
                'correct'     => $result['correct_answers'],
                'total'       => $result['total_questions'],
                'percentage'  => $result['percentage'],
                'time_taken'  => $result['time_taken'] ?? null,
                'completed_at'=> current_time( 'mysql' ),
                'message'     => $result['passed'] 
                    ? __( 'Congratulations! You passed the quiz.', 'theme-course-pro' )
                    : __( 'Quiz completed. Better luck next time!', 'theme-course-pro' ),
            );
        } else {
            // Fallback: Simple scoring
            $result = $this->calculate_score( $quiz_id, $answers );
            
            global $wpdb;
            $wpdb->update(
                $wpdb->prefix . 'tcp_quiz_attempts',
                array(
                    'status'       => $result['passed'] ? 'passed' : 'failed',
                    'score'        => $result['score'],
                    'completed_at' => current_time( 'mysql' ),
                    'answers_data' => wp_json_encode( $answers ),
                ),
                array( 'id' => $attempt_id ),
                array( '%s', '%d', '%s', '%s' ),
                array( '%d' )
            );

            $response = array(
                'success'     => true,
                'attempt_id'  => $attempt_id,
                'score'       => $result['score'],
                'passed'      => $result['passed'],
                'correct'     => $result['correct'],
                'total'       => $result['total'],
                'percentage'  => $result['percentage'],
                'completed_at'=> current_time( 'mysql' ),
                'message'     => $result['passed'] 
                    ? __( 'Congratulations! You passed the quiz.', 'theme-course-pro' )
                    : __( 'Quiz completed. Better luck next time!', 'theme-course-pro' ),
            );
        }

        // Trigger action for gamification etc.
        do_action( 'tcp_quiz_completed', $attempt_id, $user_id, $quiz_id, $response );

        $this->log_request( 'POST', $this->rest_base . '/' . $quiz_id . '/submit', $response );

        return rest_ensure_response( $response );
    }

    /**
     * Submit single answer.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public function submit_answer( WP_REST_Request $request ) {
        $quiz_id     = absint( $request->get_param( 'id' ) );
        $attempt_id  = absint( $request->get_param( 'attempt_id' ) );
        $question_id = absint( $request->get_param( 'question_id' ) );
        $answer      = $request->get_param( 'answer' );
        $user_id     = get_current_user_id();

        // Validate attempt
        $attempt = $this->get_user_attempt( $attempt_id, $user_id );
        if ( is_wp_error( $attempt ) ) {
            return $attempt;
        }

        if ( 'in_progress' !== $attempt->status ) {
            return new WP_Error(
                'tcp_quiz_not_in_progress',
                __( 'Quiz is not in progress.', 'theme-course-pro' ),
                array( 'status' => 400 )
            );
        }

        // Update answers data
        global $wpdb;
        
        $answers_data = json_decode( $attempt->answers_data, true ) ?: array();
        $answers_data[ $question_id ] = $answer;

        $wpdb->update(
            $wpdb->prefix . 'tcp_quiz_attempts',
            array( 'answers_data' => wp_json_encode( $answers_data ) ),
            array( 'id' => $attempt_id ),
            array( '%s' ),
            array( '%d' )
        );

        $response = array(
            'success'      => true,
            'question_id'  => $question_id,
            'saved'        => true,
            'answers_count'=> count( $answers_data ),
        );

        return rest_ensure_response( $response );
    }

    /**
     * Get user's quiz attempts.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public function get_attempts( WP_REST_Request $request ) {
        global $wpdb;
        
        $user_id = get_current_user_id();
        $quiz_id = $request->get_param( 'quiz_id' );
        $status  = $request->get_param( 'status' );

        $where = array( $wpdb->prepare( 'user_id = %d', $user_id ) );
        
        if ( $quiz_id ) {
            $where[] = $wpdb->prepare( 'quiz_id = %d', $quiz_id );
        }
        
        if ( $status ) {
            $where[] = $wpdb->prepare( 'status = %s', $status );
        }

        $where_sql = implode( ' AND ', $where );

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- WHERE is already prepared
        $attempts = $wpdb->get_results(
            "SELECT a.*, p.post_title as quiz_title
             FROM {$wpdb->prefix}tcp_quiz_attempts a
             LEFT JOIN {$wpdb->posts} p ON a.quiz_id = p.ID
             WHERE {$where_sql}
             ORDER BY a.started_at DESC"
        );

        $response = array();
        foreach ( $attempts as $attempt ) {
            $response[] = array(
                'id'           => (int) $attempt->id,
                'quiz_id'      => (int) $attempt->quiz_id,
                'quiz_title'   => $attempt->quiz_title,
                'status'       => $attempt->status,
                'score'        => (int) $attempt->score,
                'started_at'   => $attempt->started_at,
                'completed_at' => $attempt->completed_at,
                'time_taken'   => $this->calculate_time_taken( $attempt ),
            );
        }

        $this->log_request( 'GET', $this->rest_base . '/attempts', array( 'count' => count( $response ) ) );

        return rest_ensure_response( $response );
    }

    /**
     * Get attempt results with details.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Request object.
     * @return WP_REST_Response|WP_Error
     */
    public function get_attempt_results( WP_REST_Request $request ) {
        $attempt_id = absint( $request->get_param( 'attempt_id' ) );
        $user_id    = get_current_user_id();

        $attempt = $this->get_user_attempt( $attempt_id, $user_id );
        if ( is_wp_error( $attempt ) ) {
            return $attempt;
        }

        $quiz          = get_post( $attempt->quiz_id );
        $settings      = $this->get_quiz_settings( $attempt->quiz_id );
        $questions     = get_post_meta( $attempt->quiz_id, '_tcp_quiz_questions', true ) ?: array();
        $user_answers  = json_decode( $attempt->answers_data, true ) ?: array();
        $show_answers  = ! empty( $settings['show_correct_answers'] );

        $question_results = array();
        foreach ( $questions as $index => $question ) {
            $q_result = array(
                'id'         => $index,
                'question'   => $question['question'] ?? '',
                'type'       => $question['type'] ?? 'single',
                'user_answer'=> $user_answers[ $index ] ?? null,
            );

            // Only show correct answer if settings allow
            if ( $show_answers ) {
                $q_result['correct_answer'] = $question['correct'] ?? null;
                $q_result['is_correct']     = $this->check_answer( $question, $user_answers[ $index ] ?? null );
                $q_result['explanation']    = $question['explanation'] ?? '';
            }

            $question_results[] = $q_result;
        }

        $response = array(
            'attempt_id'    => (int) $attempt->id,
            'quiz_id'       => (int) $attempt->quiz_id,
            'quiz_title'    => $quiz->post_title,
            'status'        => $attempt->status,
            'score'         => (int) $attempt->score,
            'passing_score' => (int) ( $settings['passing_score'] ?? 70 ),
            'passed'        => in_array( $attempt->status, array( 'passed', 'completed' ), true ) 
                               && (int) $attempt->score >= (int) ( $settings['passing_score'] ?? 70 ),
            'started_at'    => $attempt->started_at,
            'completed_at'  => $attempt->completed_at,
            'time_taken'    => $this->calculate_time_taken( $attempt ),
            'questions'     => $question_results,
            'total_questions' => count( $questions ),
        );

        $this->log_request( 'GET', $this->rest_base . '/attempts/' . $attempt_id );

        return rest_ensure_response( $response );
    }

    /**
     * Prepare quiz response data.
     *
     * @since 1.1.0
     *
     * @param \WP_Post $quiz      Quiz post object.
     * @param bool     $detailed  Include detailed info.
     * @return array
     */
    protected function prepare_quiz_response( $quiz, $detailed = false ) {
        $settings   = $this->get_quiz_settings( $quiz->ID );
        $questions  = get_post_meta( $quiz->ID, '_tcp_quiz_questions', true ) ?: array();
        $course_id  = get_post_meta( $quiz->ID, '_tcp_quiz_course', true );
        $lesson_id  = get_post_meta( $quiz->ID, '_tcp_quiz_lesson', true );

        $data = array(
            'id'              => $quiz->ID,
            'title'           => $quiz->post_title,
            'description'     => $quiz->post_excerpt,
            'course_id'       => (int) $course_id,
            'lesson_id'       => (int) $lesson_id,
            'total_questions' => count( $questions ),
            'time_limit'      => (int) ( $settings['time_limit'] ?? 0 ),
            'passing_score'   => (int) ( $settings['passing_score'] ?? 70 ),
            'max_attempts'    => (int) ( $settings['max_attempts'] ?? 0 ),
            'created_at'      => $quiz->post_date,
            'modified_at'     => $quiz->post_modified,
        );

        if ( $detailed ) {
            $data['content']          = $quiz->post_content;
            $data['shuffle_questions']= ! empty( $settings['shuffle_questions'] );
            $data['shuffle_answers']  = ! empty( $settings['shuffle_answers'] );
            $data['show_correct']     = ! empty( $settings['show_correct_answers'] );
            $data['allow_review']     = ! empty( $settings['allow_review'] );
        }

        // Add user-specific data if authenticated
        if ( is_user_logged_in() ) {
            $user_id = get_current_user_id();
            $data['user_attempts'] = $this->get_user_attempt_count( $user_id, $quiz->ID );
            $data['best_score']    = $this->get_user_best_score( $user_id, $quiz->ID );
            $data['can_attempt']   = $this->can_user_take_quiz( $user_id, $quiz->ID ) === true;
        }

        return $data;
    }

    /**
     * Prepare question response (without correct answer).
     *
     * @since 1.1.0
     *
     * @param array $question Question data.
     * @param int   $index    Question index.
     * @return array
     */
    protected function prepare_question_response( $question, $index ) {
        $settings = array();
        
        $data = array(
            'id'       => $index,
            'question' => $question['question'] ?? '',
            'type'     => $question['type'] ?? 'single',
            'points'   => (int) ( $question['points'] ?? 1 ),
        );

        // Add options for choice questions
        if ( isset( $question['options'] ) && is_array( $question['options'] ) ) {
            $data['options'] = array_values( $question['options'] );
            
            // Shuffle options if enabled
            if ( ! empty( $settings['shuffle_answers'] ) ) {
                shuffle( $data['options'] );
            }
        }

        // Add hints if available
        if ( ! empty( $question['hint'] ) ) {
            $data['hint'] = $question['hint'];
        }

        // Add media if available
        if ( ! empty( $question['image'] ) ) {
            $data['image'] = $question['image'];
        }

        return $data;
    }

    /**
     * Get quiz settings.
     *
     * @since 1.1.0
     *
     * @param int $quiz_id Quiz ID.
     * @return array
     */
    protected function get_quiz_settings( $quiz_id ) {
        $settings = get_post_meta( $quiz_id, '_tcp_quiz_settings', true );
        
        return wp_parse_args( $settings ?: array(), array(
            'time_limit'           => 0,
            'passing_score'        => 70,
            'max_attempts'         => 0,
            'shuffle_questions'    => false,
            'shuffle_answers'      => false,
            'show_correct_answers' => true,
            'allow_review'         => true,
        ) );
    }

    /**
     * Check if user can take quiz.
     *
     * @since 1.1.0
     *
     * @param int $user_id User ID.
     * @param int $quiz_id Quiz ID.
     * @return bool|WP_Error
     */
    protected function can_user_take_quiz( $user_id, $quiz_id ) {
        $settings     = $this->get_quiz_settings( $quiz_id );
        $max_attempts = (int) $settings['max_attempts'];

        if ( $max_attempts > 0 ) {
            $attempt_count = $this->get_user_attempt_count( $user_id, $quiz_id );
            
            if ( $attempt_count >= $max_attempts ) {
                return new WP_Error(
                    'tcp_quiz_max_attempts',
                    sprintf(
                        __( 'Maximum attempts (%d) reached.', 'theme-course-pro' ),
                        $max_attempts
                    ),
                    array( 'status' => 403 )
                );
            }
        }

        // Check if there's an in-progress attempt
        global $wpdb;
        $in_progress = $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}tcp_quiz_attempts 
             WHERE user_id = %d AND quiz_id = %d AND status = 'in_progress'",
            $user_id,
            $quiz_id
        ) );

        if ( $in_progress ) {
            return new WP_Error(
                'tcp_quiz_in_progress',
                __( 'You have an attempt in progress. Please complete it first.', 'theme-course-pro' ),
                array( 
                    'status'     => 400,
                    'attempt_id' => (int) $in_progress,
                )
            );
        }

        return true;
    }

    /**
     * Get user's attempt count for a quiz.
     *
     * @since 1.1.0
     *
     * @param int $user_id User ID.
     * @param int $quiz_id Quiz ID.
     * @return int
     */
    protected function get_user_attempt_count( $user_id, $quiz_id ) {
        global $wpdb;

        return (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tcp_quiz_attempts 
             WHERE user_id = %d AND quiz_id = %d",
            $user_id,
            $quiz_id
        ) );
    }

    /**
     * Get user's best score for a quiz.
     *
     * @since 1.1.0
     *
     * @param int $user_id User ID.
     * @param int $quiz_id Quiz ID.
     * @return int|null
     */
    protected function get_user_best_score( $user_id, $quiz_id ) {
        global $wpdb;

        $score = $wpdb->get_var( $wpdb->prepare(
            "SELECT MAX(score) FROM {$wpdb->prefix}tcp_quiz_attempts 
             WHERE user_id = %d AND quiz_id = %d AND status IN ('passed', 'failed', 'completed')",
            $user_id,
            $quiz_id
        ) );

        return $score !== null ? (int) $score : null;
    }

    /**
     * Get user attempt.
     *
     * @since 1.1.0
     *
     * @param int $attempt_id Attempt ID.
     * @param int $user_id    User ID.
     * @return object|WP_Error
     */
    protected function get_user_attempt( $attempt_id, $user_id ) {
        global $wpdb;

        $attempt = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}tcp_quiz_attempts WHERE id = %d",
            $attempt_id
        ) );

        if ( ! $attempt ) {
            return new WP_Error(
                'tcp_attempt_not_found',
                __( 'Attempt not found.', 'theme-course-pro' ),
                array( 'status' => 404 )
            );
        }

        if ( (int) $attempt->user_id !== $user_id ) {
            return new WP_Error(
                'tcp_attempt_forbidden',
                __( 'You do not have permission to access this attempt.', 'theme-course-pro' ),
                array( 'status' => 403 )
            );
        }

        return $attempt;
    }

    /**
     * Calculate score for submitted answers.
     *
     * @since 1.1.0
     *
     * @param int   $quiz_id Quiz ID.
     * @param array $answers User answers.
     * @return array
     */
    protected function calculate_score( $quiz_id, $answers ) {
        $questions     = get_post_meta( $quiz_id, '_tcp_quiz_questions', true ) ?: array();
        $settings      = $this->get_quiz_settings( $quiz_id );
        $passing_score = (int) $settings['passing_score'];
        
        $correct = 0;
        $total   = count( $questions );

        foreach ( $questions as $index => $question ) {
            $user_answer = $answers[ $index ] ?? null;
            
            if ( $this->check_answer( $question, $user_answer ) ) {
                $correct++;
            }
        }

        $percentage = $total > 0 ? round( ( $correct / $total ) * 100 ) : 0;

        return array(
            'correct'    => $correct,
            'total'      => $total,
            'score'      => $percentage,
            'percentage' => $percentage,
            'passed'     => $percentage >= $passing_score,
        );
    }

    /**
     * Check if answer is correct.
     *
     * @since 1.1.0
     *
     * @param array $question    Question data.
     * @param mixed $user_answer User's answer.
     * @return bool
     */
    protected function check_answer( $question, $user_answer ) {
        if ( $user_answer === null ) {
            return false;
        }

        $correct = $question['correct'] ?? null;
        $type    = $question['type'] ?? 'single';

        switch ( $type ) {
            case 'single':
            case 'true_false':
                return (string) $user_answer === (string) $correct;

            case 'multiple':
                if ( ! is_array( $user_answer ) || ! is_array( $correct ) ) {
                    return false;
                }
                sort( $user_answer );
                sort( $correct );
                return $user_answer === $correct;

            case 'text':
            case 'short_answer':
                $user_clean    = strtolower( trim( $user_answer ) );
                $correct_clean = strtolower( trim( $correct ) );
                return $user_clean === $correct_clean;

            default:
                return (string) $user_answer === (string) $correct;
        }
    }

    /**
     * Calculate time taken for an attempt.
     *
     * @since 1.1.0
     *
     * @param object $attempt Attempt object.
     * @return int|null Time in seconds.
     */
    protected function calculate_time_taken( $attempt ) {
        if ( empty( $attempt->completed_at ) || empty( $attempt->started_at ) ) {
            return null;
        }

        $start = strtotime( $attempt->started_at );
        $end   = strtotime( $attempt->completed_at );

        return $end - $start;
    }
}
