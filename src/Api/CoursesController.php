<?php
/**
 * Courses REST API Controller.
 *
 * Stellt REST-Endpunkte für Kurse bereit.
 *
 * @package ThemeCoursePro
 * @subpackage Api
 * @since 1.1.0
 */

namespace ThemeCoursePro\Api;

use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
use WP_Error;
use WP_Query;

// Verhindere direkten Zugriff.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Courses REST Controller.
 *
 * @since 1.1.0
 */
class CoursesController extends RestController {

    /**
     * Ressourcen-Basis.
     *
     * @since 1.1.0
     * @var string
     */
    protected $rest_base = 'courses';

    /**
     * Registriert die Routen.
     *
     * @since 1.1.0
     *
     * @return void
     */
    public function register_routes(): void {
        // GET /courses - Liste aller Kurse.
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base,
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_items' ),
                    'permission_callback' => '__return_true',
                    'args'                => $this->get_collection_params(),
                ),
                'schema' => array( $this, 'get_public_item_schema' ),
            )
        );

        // GET /courses/{id} - Einzelner Kurs.
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/(?P<id>[\d]+)',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_item' ),
                    'permission_callback' => '__return_true',
                    'args'                => array(
                        'id' => array(
                            'description' => __( 'Eindeutige Kurs-ID.', 'theme-course-pro' ),
                            'type'        => 'integer',
                            'required'    => true,
                        ),
                    ),
                ),
                'schema' => array( $this, 'get_public_item_schema' ),
            )
        );

        // GET /courses/{id}/progress - Kursfortschritt für aktuellen Benutzer.
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/(?P<id>[\d]+)/progress',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_progress' ),
                    'permission_callback' => array( $this, 'check_logged_in' ),
                    'args'                => array(
                        'id' => array(
                            'description' => __( 'Eindeutige Kurs-ID.', 'theme-course-pro' ),
                            'type'        => 'integer',
                            'required'    => true,
                        ),
                    ),
                ),
            )
        );

        // POST /courses/{id}/enroll - In Kurs einschreiben.
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/(?P<id>[\d]+)/enroll',
            array(
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'enroll' ),
                    'permission_callback' => array( $this, 'check_logged_in' ),
                    'args'                => array(
                        'id' => array(
                            'description' => __( 'Eindeutige Kurs-ID.', 'theme-course-pro' ),
                            'type'        => 'integer',
                            'required'    => true,
                        ),
                    ),
                ),
            )
        );

        // GET /courses/enrolled - Eingeschriebene Kurse des aktuellen Benutzers.
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/enrolled',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_enrolled' ),
                    'permission_callback' => array( $this, 'check_logged_in' ),
                    'args'                => $this->get_collection_params(),
                ),
            )
        );
    }

    /**
     * Holt eine Liste von Kursen.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Der Request.
     *
     * @return WP_REST_Response|WP_Error Die Response.
     */
    public function get_items( $request ) {
        $this->log_request( $request, 'courses' );

        $pagination = $this->get_pagination( $request );
        $category   = $this->get_param( $request, 'category', 'string' );
        $search     = $this->get_param( $request, 'search', 'string' );
        $orderby    = $this->get_param( $request, 'orderby', 'string', 'date' );
        $order      = $this->get_param( $request, 'order', 'string', 'DESC' );

        $args = array(
            'post_type'      => 'tcp_course',
            'post_status'    => 'publish',
            'posts_per_page' => $pagination['per_page'],
            'paged'          => $pagination['page'],
            'orderby'        => $orderby,
            'order'          => strtoupper( $order ),
        );

        if ( $category ) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'tcp_course_category',
                    'field'    => 'slug',
                    'terms'    => $category,
                ),
            );
        }

        if ( $search ) {
            $args['s'] = $search;
        }

        $query = new WP_Query( $args );
        $courses = array();

        foreach ( $query->posts as $post ) {
            $courses[] = $this->prepare_item_for_response( $post, $request );
        }

        $response = $this->success( $courses );
        $response = $this->add_pagination_headers(
            $response,
            $query->found_posts,
            $pagination['per_page'],
            $pagination['page']
        );

        return $response;
    }

    /**
     * Holt einen einzelnen Kurs.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Der Request.
     *
     * @return WP_REST_Response|WP_Error Die Response.
     */
    public function get_item( $request ) {
        $this->log_request( $request, 'courses/' . $request['id'] );

        $course_id = absint( $request['id'] );
        $post      = get_post( $course_id );

        if ( ! $post || 'tcp_course' !== $post->post_type ) {
            return $this->error(
                'course_not_found',
                __( 'Kurs nicht gefunden.', 'theme-course-pro' ),
                404
            );
        }

        if ( 'publish' !== $post->post_status && ! current_user_can( 'edit_post', $course_id ) ) {
            return $this->error(
                'course_not_accessible',
                __( 'Kurs nicht zugänglich.', 'theme-course-pro' ),
                403
            );
        }

        $course = $this->prepare_item_for_response( $post, $request, true );

        return $this->success( $course );
    }

    /**
     * Holt den Kursfortschritt.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Der Request.
     *
     * @return WP_REST_Response|WP_Error Die Response.
     */
    public function get_progress( $request ) {
        $this->log_request( $request, 'courses/' . $request['id'] . '/progress' );

        $course_id = absint( $request['id'] );
        $user_id   = get_current_user_id();

        $post = get_post( $course_id );
        if ( ! $post || 'tcp_course' !== $post->post_type ) {
            return $this->error(
                'course_not_found',
                __( 'Kurs nicht gefunden.', 'theme-course-pro' ),
                404
            );
        }

        // Prüfe ob eingeschrieben.
        $enrolled = get_user_meta( $user_id, 'tcp_enrolled_courses', true );
        $enrolled = is_array( $enrolled ) ? $enrolled : array();

        if ( ! in_array( $course_id, $enrolled, true ) ) {
            return $this->error(
                'not_enrolled',
                __( 'Du bist nicht in diesem Kurs eingeschrieben.', 'theme-course-pro' ),
                403
            );
        }

        // Fortschritt berechnen.
        $progress_key  = 'tcp_course_progress_' . $course_id;
        $progress_data = get_user_meta( $user_id, $progress_key, true );
        $progress_data = is_array( $progress_data ) ? $progress_data : array();

        $total_lessons     = (int) get_post_meta( $course_id, '_tcp_total_lessons', true );
        $completed_lessons = isset( $progress_data['completed_lessons'] ) ? count( $progress_data['completed_lessons'] ) : 0;
        $percentage        = $total_lessons > 0 ? round( ( $completed_lessons / $total_lessons ) * 100 ) : 0;

        $response_data = array(
            'course_id'          => $course_id,
            'user_id'            => $user_id,
            'total_lessons'      => $total_lessons,
            'completed_lessons'  => $completed_lessons,
            'percentage'         => $percentage,
            'is_completed'       => $percentage >= 100,
            'last_accessed'      => $progress_data['last_accessed'] ?? null,
            'started_at'         => $progress_data['started_at'] ?? null,
            'completed_at'       => $progress_data['completed_at'] ?? null,
        );

        return $this->success( $response_data );
    }

    /**
     * Schreibt den Benutzer in einen Kurs ein.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Der Request.
     *
     * @return WP_REST_Response|WP_Error Die Response.
     */
    public function enroll( $request ) {
        $this->log_request( $request, 'courses/' . $request['id'] . '/enroll' );

        $course_id = absint( $request['id'] );
        $user_id   = get_current_user_id();

        $post = get_post( $course_id );
        if ( ! $post || 'tcp_course' !== $post->post_type ) {
            return $this->error(
                'course_not_found',
                __( 'Kurs nicht gefunden.', 'theme-course-pro' ),
                404
            );
        }

        // Prüfe ob bereits eingeschrieben.
        $enrolled = get_user_meta( $user_id, 'tcp_enrolled_courses', true );
        $enrolled = is_array( $enrolled ) ? $enrolled : array();

        if ( in_array( $course_id, $enrolled, true ) ) {
            return $this->error(
                'already_enrolled',
                __( 'Du bist bereits in diesem Kurs eingeschrieben.', 'theme-course-pro' ),
                400
            );
        }

        // Prüfe Zugang (kostenlos oder gekauft).
        $is_free    = get_post_meta( $course_id, '_tcp_is_free', true );
        $has_access = (bool) $is_free;

        /**
         * Filter für Kurszugang.
         *
         * @since 1.1.0
         *
         * @param bool $has_access Ob Zugang erlaubt ist.
         * @param int  $user_id    Die User-ID.
         * @param int  $course_id  Die Kurs-ID.
         */
        $has_access = apply_filters( 'tcp_user_can_enroll', $has_access, $user_id, $course_id );

        if ( ! $has_access ) {
            return $this->error(
                'enrollment_not_allowed',
                __( 'Du hast keinen Zugang zu diesem Kurs.', 'theme-course-pro' ),
                403
            );
        }

        // Einschreiben.
        $enrolled[]  = $course_id;
        update_user_meta( $user_id, 'tcp_enrolled_courses', array_unique( $enrolled ) );

        // Fortschritt initialisieren.
        $progress_key = 'tcp_course_progress_' . $course_id;
        update_user_meta( $user_id, $progress_key, array(
            'started_at'         => current_time( 'mysql' ),
            'completed_lessons'  => array(),
            'last_accessed'      => current_time( 'mysql' ),
        ) );

        // Einschreibungszähler erhöhen.
        $enrollment_count = (int) get_post_meta( $course_id, '_tcp_enrollment_count', true );
        update_post_meta( $course_id, '_tcp_enrollment_count', $enrollment_count + 1 );

        /**
         * Fires after a user enrolls in a course.
         *
         * @since 1.1.0
         *
         * @param int $user_id   The user ID.
         * @param int $course_id The course ID.
         */
        do_action( 'tcp_user_enrolled', $user_id, $course_id );

        tcp_log( "User {$user_id} enrolled in course {$course_id}", 'info', 'course' );

        return $this->success(
            array(
                'course_id' => $course_id,
                'user_id'   => $user_id,
            ),
            201,
            __( 'Erfolgreich eingeschrieben.', 'theme-course-pro' )
        );
    }

    /**
     * Holt die eingeschriebenen Kurse des Benutzers.
     *
     * @since 1.1.0
     *
     * @param WP_REST_Request $request Der Request.
     *
     * @return WP_REST_Response|WP_Error Die Response.
     */
    public function get_enrolled( $request ) {
        $this->log_request( $request, 'courses/enrolled' );

        $user_id    = get_current_user_id();
        $pagination = $this->get_pagination( $request );

        $enrolled = get_user_meta( $user_id, 'tcp_enrolled_courses', true );
        $enrolled = is_array( $enrolled ) ? $enrolled : array();

        if ( empty( $enrolled ) ) {
            return $this->success( array() );
        }

        $args = array(
            'post_type'      => 'tcp_course',
            'post_status'    => 'publish',
            'post__in'       => $enrolled,
            'posts_per_page' => $pagination['per_page'],
            'paged'          => $pagination['page'],
            'orderby'        => 'post__in',
        );

        $query   = new WP_Query( $args );
        $courses = array();

        foreach ( $query->posts as $post ) {
            $course = $this->prepare_item_for_response( $post, $request );
            
            // Fortschritt hinzufügen.
            $progress_key  = 'tcp_course_progress_' . $post->ID;
            $progress_data = get_user_meta( $user_id, $progress_key, true );
            $progress_data = is_array( $progress_data ) ? $progress_data : array();

            $total_lessons     = (int) get_post_meta( $post->ID, '_tcp_total_lessons', true );
            $completed_lessons = isset( $progress_data['completed_lessons'] ) ? count( $progress_data['completed_lessons'] ) : 0;
            
            $course['progress'] = array(
                'percentage'    => $total_lessons > 0 ? round( ( $completed_lessons / $total_lessons ) * 100 ) : 0,
                'is_completed'  => isset( $progress_data['completed_at'] ),
                'last_accessed' => $progress_data['last_accessed'] ?? null,
            );

            $courses[] = $course;
        }

        $response = $this->success( $courses );
        $response = $this->add_pagination_headers(
            $response,
            count( $enrolled ),
            $pagination['per_page'],
            $pagination['page']
        );

        return $response;
    }

    /**
     * Bereitet einen Kurs für die Response vor.
     *
     * @since 1.1.0
     *
     * @param WP_Post         $post         Der Post.
     * @param WP_REST_Request $request      Der Request.
     * @param bool            $include_full Ob alle Details inkludiert werden sollen.
     *
     * @return array Die Kurs-Daten.
     */
    protected function prepare_item_for_response( $post, $request, bool $include_full = false ): array {
        $course_id = $post->ID;

        $data = array(
            'id'           => $course_id,
            'title'        => get_the_title( $post ),
            'slug'         => $post->post_name,
            'excerpt'      => get_the_excerpt( $post ),
            'permalink'    => get_permalink( $post ),
            'thumbnail'    => get_the_post_thumbnail_url( $post, 'medium' ),
            'author'       => array(
                'id'   => (int) $post->post_author,
                'name' => get_the_author_meta( 'display_name', $post->post_author ),
            ),
            'date_created' => $post->post_date_gmt,
            'date_modified' => $post->post_modified_gmt,
        );

        // Meta-Daten.
        $data['meta'] = array(
            'duration'          => get_post_meta( $course_id, '_tcp_duration', true ) ?: null,
            'difficulty'        => get_post_meta( $course_id, '_tcp_difficulty', true ) ?: 'beginner',
            'total_lessons'     => (int) get_post_meta( $course_id, '_tcp_total_lessons', true ),
            'enrollment_count'  => (int) get_post_meta( $course_id, '_tcp_enrollment_count', true ),
            'is_free'           => (bool) get_post_meta( $course_id, '_tcp_is_free', true ),
            'price'             => get_post_meta( $course_id, '_tcp_price', true ) ?: null,
        );

        // Kategorien.
        $categories = get_the_terms( $post, 'tcp_course_category' );
        $data['categories'] = array();
        if ( $categories && ! is_wp_error( $categories ) ) {
            foreach ( $categories as $category ) {
                $data['categories'][] = array(
                    'id'   => $category->term_id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                );
            }
        }

        // Vollständige Daten wenn angefordert.
        if ( $include_full ) {
            $data['content'] = apply_filters( 'the_content', $post->post_content );
            
            // Curriculum.
            $data['curriculum'] = $this->get_curriculum( $course_id );
            
            // Bewertungen.
            $data['rating'] = array(
                'average' => (float) get_post_meta( $course_id, '_tcp_average_rating', true ) ?: 0,
                'count'   => (int) get_post_meta( $course_id, '_tcp_rating_count', true ),
            );
        }

        return $data;
    }

    /**
     * Holt das Curriculum eines Kurses.
     *
     * @since 1.1.0
     *
     * @param int $course_id Die Kurs-ID.
     *
     * @return array Das Curriculum.
     */
    protected function get_curriculum( int $course_id ): array {
        $sections = get_posts( array(
            'post_type'      => 'tcp_section',
            'post_parent'    => $course_id,
            'posts_per_page' => -1,
            'orderby'        => 'menu_order',
            'order'          => 'ASC',
        ) );

        $curriculum = array();

        foreach ( $sections as $section ) {
            $lessons = get_posts( array(
                'post_type'      => 'tcp_lesson',
                'post_parent'    => $section->ID,
                'posts_per_page' => -1,
                'orderby'        => 'menu_order',
                'order'          => 'ASC',
            ) );

            $section_data = array(
                'id'      => $section->ID,
                'title'   => get_the_title( $section ),
                'lessons' => array(),
            );

            foreach ( $lessons as $lesson ) {
                $section_data['lessons'][] = array(
                    'id'       => $lesson->ID,
                    'title'    => get_the_title( $lesson ),
                    'type'     => get_post_meta( $lesson->ID, '_tcp_lesson_type', true ) ?: 'text',
                    'duration' => get_post_meta( $lesson->ID, '_tcp_duration', true ) ?: null,
                    'is_free'  => (bool) get_post_meta( $lesson->ID, '_tcp_is_preview', true ),
                );
            }

            $curriculum[] = $section_data;
        }

        return $curriculum;
    }

    /**
     * Gibt die Collection-Parameter zurück.
     *
     * @since 1.1.0
     *
     * @return array Die Parameter.
     */
    public function get_collection_params(): array {
        return array(
            'page'     => array(
                'description' => __( 'Aktuelle Seite.', 'theme-course-pro' ),
                'type'        => 'integer',
                'default'     => 1,
                'minimum'     => 1,
            ),
            'per_page' => array(
                'description' => __( 'Einträge pro Seite.', 'theme-course-pro' ),
                'type'        => 'integer',
                'default'     => 10,
                'minimum'     => 1,
                'maximum'     => 100,
            ),
            'search'   => array(
                'description' => __( 'Suchbegriff.', 'theme-course-pro' ),
                'type'        => 'string',
            ),
            'category' => array(
                'description' => __( 'Kategorie-Slug.', 'theme-course-pro' ),
                'type'        => 'string',
            ),
            'orderby'  => array(
                'description' => __( 'Sortierfeld.', 'theme-course-pro' ),
                'type'        => 'string',
                'default'     => 'date',
                'enum'        => array( 'date', 'title', 'popularity', 'rating' ),
            ),
            'order'    => array(
                'description' => __( 'Sortierrichtung.', 'theme-course-pro' ),
                'type'        => 'string',
                'default'     => 'DESC',
                'enum'        => array( 'ASC', 'DESC' ),
            ),
        );
    }

    /**
     * Gibt das Item-Schema zurück.
     *
     * @since 1.1.0
     *
     * @return array Das Schema.
     */
    public function get_item_schema(): array {
        return array(
            '$schema'    => 'http://json-schema.org/draft-04/schema#',
            'title'      => 'course',
            'type'       => 'object',
            'properties' => array_merge(
                $this->get_default_schema_properties(),
                array(
                    'title'      => array(
                        'description' => __( 'Kurstitel.', 'theme-course-pro' ),
                        'type'        => 'string',
                    ),
                    'slug'       => array(
                        'description' => __( 'Kurs-Slug.', 'theme-course-pro' ),
                        'type'        => 'string',
                    ),
                    'excerpt'    => array(
                        'description' => __( 'Kurzbeschreibung.', 'theme-course-pro' ),
                        'type'        => 'string',
                    ),
                    'content'    => array(
                        'description' => __( 'Vollständige Beschreibung.', 'theme-course-pro' ),
                        'type'        => 'string',
                    ),
                    'permalink'  => array(
                        'description' => __( 'Kurs-URL.', 'theme-course-pro' ),
                        'type'        => 'string',
                        'format'      => 'uri',
                    ),
                    'thumbnail'  => array(
                        'description' => __( 'Kursbild-URL.', 'theme-course-pro' ),
                        'type'        => 'string',
                        'format'      => 'uri',
                    ),
                    'author'     => array(
                        'description' => __( 'Kursautor.', 'theme-course-pro' ),
                        'type'        => 'object',
                    ),
                    'meta'       => array(
                        'description' => __( 'Kurs-Metadaten.', 'theme-course-pro' ),
                        'type'        => 'object',
                    ),
                    'categories' => array(
                        'description' => __( 'Kurs-Kategorien.', 'theme-course-pro' ),
                        'type'        => 'array',
                    ),
                    'curriculum' => array(
                        'description' => __( 'Kurs-Curriculum.', 'theme-course-pro' ),
                        'type'        => 'array',
                    ),
                    'rating'     => array(
                        'description' => __( 'Kurs-Bewertung.', 'theme-course-pro' ),
                        'type'        => 'object',
                    ),
                )
            ),
        );
    }
}
