<?php
/**
 * Community Controller
 *
 * REST API endpoints for community features.
 *
 * @package    ThemeCoursePro
 * @subpackage ThemeCoursePro/Community
 * @since      1.3.0
 */

namespace ThemeCoursePro\Community;

use WP_Error;
use WP_REST_Controller;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Community Controller class.
 *
 * Provides REST API endpoints for discussions and replies.
 *
 * @since 1.3.0
 */
class CommunityController extends WP_REST_Controller {

    /**
     * Singleton instance.
     *
     * @var CommunityController|null
     */
    private static ?CommunityController $instance = null;

    /**
     * API namespace.
     *
     * @var string
     */
    protected $namespace = 'theme-course-pro/v1';

    /**
     * Get singleton instance.
     *
     * @since 1.3.0
     *
     * @return CommunityController
     */
    public static function get_instance(): CommunityController {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor.
     *
     * @since 1.3.0
     */
    private function __construct() {
        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
    }

    /**
     * Register REST API routes.
     *
     * @since 1.3.0
     *
     * @return void
     */
    public function register_routes(): void {
        // Discussions.
        register_rest_route(
            $this->namespace,
            '/discussions',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_discussions' ),
                    'permission_callback' => '__return_true',
                    'args'                => $this->get_collection_params(),
                ),
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'create_discussion' ),
                    'permission_callback' => array( $this, 'create_permission_check' ),
                    'args'                => $this->get_discussion_create_args(),
                ),
            )
        );

        register_rest_route(
            $this->namespace,
            '/discussions/(?P<id>[\d]+)',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_discussion' ),
                    'permission_callback' => '__return_true',
                    'args'                => array(
                        'id' => array(
                            'required'          => true,
                            'type'              => 'integer',
                            'sanitize_callback' => 'absint',
                        ),
                    ),
                ),
                array(
                    'methods'             => WP_REST_Server::EDITABLE,
                    'callback'            => array( $this, 'update_discussion' ),
                    'permission_callback' => array( $this, 'update_permission_check' ),
                    'args'                => $this->get_discussion_update_args(),
                ),
                array(
                    'methods'             => WP_REST_Server::DELETABLE,
                    'callback'            => array( $this, 'delete_discussion' ),
                    'permission_callback' => array( $this, 'delete_permission_check' ),
                ),
            )
        );

        // Discussion actions.
        register_rest_route(
            $this->namespace,
            '/discussions/(?P<id>[\d]+)/like',
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'toggle_discussion_like' ),
                'permission_callback' => array( $this, 'create_permission_check' ),
            )
        );

        register_rest_route(
            $this->namespace,
            '/discussions/(?P<id>[\d]+)/follow',
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'toggle_discussion_follow' ),
                'permission_callback' => array( $this, 'create_permission_check' ),
            )
        );

        // Replies.
        register_rest_route(
            $this->namespace,
            '/discussions/(?P<discussion_id>[\d]+)/replies',
            array(
                array(
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => array( $this, 'get_replies' ),
                    'permission_callback' => '__return_true',
                    'args'                => $this->get_replies_params(),
                ),
                array(
                    'methods'             => WP_REST_Server::CREATABLE,
                    'callback'            => array( $this, 'create_reply' ),
                    'permission_callback' => array( $this, 'create_permission_check' ),
                    'args'                => $this->get_reply_create_args(),
                ),
            )
        );

        register_rest_route(
            $this->namespace,
            '/replies/(?P<id>[\d]+)',
            array(
                array(
                    'methods'             => WP_REST_Server::EDITABLE,
                    'callback'            => array( $this, 'update_reply' ),
                    'permission_callback' => array( $this, 'update_reply_permission_check' ),
                    'args'                => $this->get_reply_update_args(),
                ),
                array(
                    'methods'             => WP_REST_Server::DELETABLE,
                    'callback'            => array( $this, 'delete_reply' ),
                    'permission_callback' => array( $this, 'delete_reply_permission_check' ),
                ),
            )
        );

        // Reply actions.
        register_rest_route(
            $this->namespace,
            '/replies/(?P<id>[\d]+)/like',
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'toggle_reply_like' ),
                'permission_callback' => array( $this, 'create_permission_check' ),
            )
        );

        register_rest_route(
            $this->namespace,
            '/replies/(?P<id>[\d]+)/best-answer',
            array(
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => array( $this, 'mark_best_answer' ),
                'permission_callback' => array( $this, 'create_permission_check' ),
            )
        );

        // Course statistics.
        register_rest_route(
            $this->namespace,
            '/courses/(?P<course_id>[\d]+)/community-stats',
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_course_stats' ),
                'permission_callback' => '__return_true',
            )
        );

        // User mentions.
        register_rest_route(
            $this->namespace,
            '/users/search',
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'search_users' ),
                'permission_callback' => array( $this, 'create_permission_check' ),
                'args'                => array(
                    'search' => array(
                        'required'          => true,
                        'type'              => 'string',
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'course_id' => array(
                        'required'          => false,
                        'type'              => 'integer',
                        'sanitize_callback' => 'absint',
                    ),
                ),
            )
        );
    }

    /**
     * Get collection parameters.
     *
     * @since 1.3.0
     *
     * @return array
     */
    public function get_collection_params(): array {
        return array(
            'course_id' => array(
                'required'          => false,
                'type'              => 'integer',
                'sanitize_callback' => 'absint',
            ),
            'lesson_id' => array(
                'required'          => false,
                'type'              => 'integer',
                'sanitize_callback' => 'absint',
            ),
            'type' => array(
                'required'          => false,
                'type'              => 'string',
                'enum'              => array( 'question', 'discussion', 'announcement' ),
                'sanitize_callback' => 'sanitize_text_field',
            ),
            'status' => array(
                'required'          => false,
                'type'              => 'string',
                'enum'              => array( 'open', 'closed', 'resolved' ),
                'sanitize_callback' => 'sanitize_text_field',
            ),
            'search' => array(
                'required'          => false,
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
            ),
            'orderby' => array(
                'required'          => false,
                'type'              => 'string',
                'default'           => 'created_at',
                'enum'              => array( 'created_at', 'updated_at', 'last_reply_at', 'replies_count', 'likes_count' ),
                'sanitize_callback' => 'sanitize_text_field',
            ),
            'order' => array(
                'required'          => false,
                'type'              => 'string',
                'default'           => 'DESC',
                'enum'              => array( 'ASC', 'DESC' ),
                'sanitize_callback' => 'sanitize_text_field',
            ),
            'per_page' => array(
                'required'          => false,
                'type'              => 'integer',
                'default'           => 20,
                'minimum'           => 1,
                'maximum'           => 100,
                'sanitize_callback' => 'absint',
            ),
            'page' => array(
                'required'          => false,
                'type'              => 'integer',
                'default'           => 1,
                'minimum'           => 1,
                'sanitize_callback' => 'absint',
            ),
        );
    }

    /**
     * Get discussion create arguments.
     *
     * @since 1.3.0
     *
     * @return array
     */
    public function get_discussion_create_args(): array {
        return array(
            'course_id' => array(
                'required'          => true,
                'type'              => 'integer',
                'sanitize_callback' => 'absint',
            ),
            'lesson_id' => array(
                'required'          => false,
                'type'              => 'integer',
                'sanitize_callback' => 'absint',
            ),
            'title' => array(
                'required'          => true,
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'validate_callback' => function ( $value ) {
                    return strlen( $value ) >= 5 && strlen( $value ) <= 255;
                },
            ),
            'content' => array(
                'required'          => true,
                'type'              => 'string',
                'sanitize_callback' => 'wp_kses_post',
                'validate_callback' => function ( $value ) {
                    return strlen( $value ) >= 10;
                },
            ),
            'type' => array(
                'required'          => false,
                'type'              => 'string',
                'default'           => 'discussion',
                'enum'              => array( 'question', 'discussion', 'announcement' ),
                'sanitize_callback' => 'sanitize_text_field',
            ),
        );
    }

    /**
     * Get discussion update arguments.
     *
     * @since 1.3.0
     *
     * @return array
     */
    public function get_discussion_update_args(): array {
        return array(
            'id' => array(
                'required'          => true,
                'type'              => 'integer',
                'sanitize_callback' => 'absint',
            ),
            'title' => array(
                'required'          => false,
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
            ),
            'content' => array(
                'required'          => false,
                'type'              => 'string',
                'sanitize_callback' => 'wp_kses_post',
            ),
            'status' => array(
                'required'          => false,
                'type'              => 'string',
                'enum'              => array( 'open', 'closed', 'resolved' ),
                'sanitize_callback' => 'sanitize_text_field',
            ),
            'is_pinned' => array(
                'required'          => false,
                'type'              => 'boolean',
            ),
        );
    }

    /**
     * Get replies parameters.
     *
     * @since 1.3.0
     *
     * @return array
     */
    public function get_replies_params(): array {
        return array(
            'discussion_id' => array(
                'required'          => true,
                'type'              => 'integer',
                'sanitize_callback' => 'absint',
            ),
            'parent_id' => array(
                'required'          => false,
                'type'              => 'integer',
                'sanitize_callback' => 'absint',
            ),
            'orderby' => array(
                'required'          => false,
                'type'              => 'string',
                'default'           => 'created_at',
                'enum'              => array( 'created_at', 'likes_count' ),
                'sanitize_callback' => 'sanitize_text_field',
            ),
            'order' => array(
                'required'          => false,
                'type'              => 'string',
                'default'           => 'ASC',
                'enum'              => array( 'ASC', 'DESC' ),
                'sanitize_callback' => 'sanitize_text_field',
            ),
            'per_page' => array(
                'required'          => false,
                'type'              => 'integer',
                'default'           => 50,
                'minimum'           => 1,
                'maximum'           => 100,
                'sanitize_callback' => 'absint',
            ),
            'page' => array(
                'required'          => false,
                'type'              => 'integer',
                'default'           => 1,
                'minimum'           => 1,
                'sanitize_callback' => 'absint',
            ),
        );
    }

    /**
     * Get reply create arguments.
     *
     * @since 1.3.0
     *
     * @return array
     */
    public function get_reply_create_args(): array {
        return array(
            'discussion_id' => array(
                'required'          => true,
                'type'              => 'integer',
                'sanitize_callback' => 'absint',
            ),
            'parent_id' => array(
                'required'          => false,
                'type'              => 'integer',
                'sanitize_callback' => 'absint',
            ),
            'content' => array(
                'required'          => true,
                'type'              => 'string',
                'sanitize_callback' => 'wp_kses_post',
                'validate_callback' => function ( $value ) {
                    return strlen( $value ) >= 5;
                },
            ),
        );
    }

    /**
     * Get reply update arguments.
     *
     * @since 1.3.0
     *
     * @return array
     */
    public function get_reply_update_args(): array {
        return array(
            'id' => array(
                'required'          => true,
                'type'              => 'integer',
                'sanitize_callback' => 'absint',
            ),
            'content' => array(
                'required'          => true,
                'type'              => 'string',
                'sanitize_callback' => 'wp_kses_post',
            ),
        );
    }

    /**
     * Permission check for creating content.
     *
     * @since 1.3.0
     *
     * @return bool|WP_Error
     */
    public function create_permission_check() {
        if ( ! is_user_logged_in() ) {
            return new WP_Error(
                'rest_forbidden',
                __( 'Du musst angemeldet sein.', 'theme-course-pro' ),
                array( 'status' => 401 )
            );
        }
        return true;
    }

    /**
     * Permission check for updating discussion.
     *
     * @since 1.3.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return bool|WP_Error
     */
    public function update_permission_check( WP_REST_Request $request ) {
        if ( ! is_user_logged_in() ) {
            return new WP_Error( 'rest_forbidden', __( 'Du musst angemeldet sein.', 'theme-course-pro' ), array( 'status' => 401 ) );
        }

        $discussion_manager = DiscussionManager::get_instance();
        $discussion = $discussion_manager->get_discussion( $request->get_param( 'id' ) );

        if ( ! $discussion ) {
            return new WP_Error( 'not_found', __( 'Diskussion nicht gefunden.', 'theme-course-pro' ), array( 'status' => 404 ) );
        }

        if ( ! $discussion_manager->user_can_edit_discussion( get_current_user_id(), $discussion ) ) {
            return new WP_Error( 'rest_forbidden', __( 'Keine Berechtigung.', 'theme-course-pro' ), array( 'status' => 403 ) );
        }

        return true;
    }

    /**
     * Permission check for deleting discussion.
     *
     * @since 1.3.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return bool|WP_Error
     */
    public function delete_permission_check( WP_REST_Request $request ) {
        if ( ! is_user_logged_in() ) {
            return new WP_Error( 'rest_forbidden', __( 'Du musst angemeldet sein.', 'theme-course-pro' ), array( 'status' => 401 ) );
        }

        $discussion_manager = DiscussionManager::get_instance();
        $discussion = $discussion_manager->get_discussion( $request->get_param( 'id' ) );

        if ( ! $discussion ) {
            return new WP_Error( 'not_found', __( 'Diskussion nicht gefunden.', 'theme-course-pro' ), array( 'status' => 404 ) );
        }

        if ( ! $discussion_manager->user_can_delete_discussion( get_current_user_id(), $discussion ) ) {
            return new WP_Error( 'rest_forbidden', __( 'Keine Berechtigung.', 'theme-course-pro' ), array( 'status' => 403 ) );
        }

        return true;
    }

    /**
     * Permission check for updating reply.
     *
     * @since 1.3.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return bool|WP_Error
     */
    public function update_reply_permission_check( WP_REST_Request $request ) {
        if ( ! is_user_logged_in() ) {
            return new WP_Error( 'rest_forbidden', __( 'Du musst angemeldet sein.', 'theme-course-pro' ), array( 'status' => 401 ) );
        }

        $comment_manager = CommentManager::get_instance();
        $reply = $comment_manager->get_reply( $request->get_param( 'id' ) );

        if ( ! $reply ) {
            return new WP_Error( 'not_found', __( 'Antwort nicht gefunden.', 'theme-course-pro' ), array( 'status' => 404 ) );
        }

        if ( ! $comment_manager->user_can_edit_reply( get_current_user_id(), $reply ) ) {
            return new WP_Error( 'rest_forbidden', __( 'Keine Berechtigung.', 'theme-course-pro' ), array( 'status' => 403 ) );
        }

        return true;
    }

    /**
     * Permission check for deleting reply.
     *
     * @since 1.3.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return bool|WP_Error
     */
    public function delete_reply_permission_check( WP_REST_Request $request ) {
        if ( ! is_user_logged_in() ) {
            return new WP_Error( 'rest_forbidden', __( 'Du musst angemeldet sein.', 'theme-course-pro' ), array( 'status' => 401 ) );
        }

        $comment_manager = CommentManager::get_instance();
        $reply = $comment_manager->get_reply( $request->get_param( 'id' ) );

        if ( ! $reply ) {
            return new WP_Error( 'not_found', __( 'Antwort nicht gefunden.', 'theme-course-pro' ), array( 'status' => 404 ) );
        }

        if ( ! $comment_manager->user_can_delete_reply( get_current_user_id(), $reply ) ) {
            return new WP_Error( 'rest_forbidden', __( 'Keine Berechtigung.', 'theme-course-pro' ), array( 'status' => 403 ) );
        }

        return true;
    }

    // API Callbacks.

    /**
     * Get discussions.
     *
     * @since 1.3.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function get_discussions( WP_REST_Request $request ) {
        $discussion_manager = DiscussionManager::get_instance();

        $page = $request->get_param( 'page' ) ?: 1;
        $per_page = $request->get_param( 'per_page' ) ?: 20;

        $args = array(
            'course_id' => $request->get_param( 'course_id' ),
            'lesson_id' => $request->get_param( 'lesson_id' ),
            'type'      => $request->get_param( 'type' ),
            'status'    => $request->get_param( 'status' ),
            'search'    => $request->get_param( 'search' ),
            'orderby'   => $request->get_param( 'orderby' ) ?: 'created_at',
            'order'     => $request->get_param( 'order' ) ?: 'DESC',
            'limit'     => $per_page,
            'offset'    => ( $page - 1 ) * $per_page,
        );

        $result = $discussion_manager->get_discussions( $args );

        $response = new WP_REST_Response( $result['discussions'] );
        $response->header( 'X-WP-Total', $result['total'] );
        $response->header( 'X-WP-TotalPages', $result['pages'] );

        return $response;
    }

    /**
     * Get single discussion.
     *
     * @since 1.3.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function get_discussion( WP_REST_Request $request ) {
        $discussion_manager = DiscussionManager::get_instance();
        $discussion = $discussion_manager->get_discussion(
            $request->get_param( 'id' ),
            get_current_user_id()
        );

        if ( ! $discussion ) {
            return new WP_Error( 'not_found', __( 'Diskussion nicht gefunden.', 'theme-course-pro' ), array( 'status' => 404 ) );
        }

        return new WP_REST_Response( $discussion );
    }

    /**
     * Create discussion.
     *
     * @since 1.3.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function create_discussion( WP_REST_Request $request ) {
        $discussion_manager = DiscussionManager::get_instance();

        $data = array(
            'course_id' => $request->get_param( 'course_id' ),
            'lesson_id' => $request->get_param( 'lesson_id' ),
            'user_id'   => get_current_user_id(),
            'title'     => $request->get_param( 'title' ),
            'content'   => $request->get_param( 'content' ),
            'type'      => $request->get_param( 'type' ) ?: 'discussion',
        );

        $result = $discussion_manager->create_discussion( $data );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        $discussion = $discussion_manager->get_discussion( $result, get_current_user_id() );

        return new WP_REST_Response( $discussion, 201 );
    }

    /**
     * Update discussion.
     *
     * @since 1.3.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function update_discussion( WP_REST_Request $request ) {
        $discussion_manager = DiscussionManager::get_instance();

        $data = array();
        if ( $request->has_param( 'title' ) ) {
            $data['title'] = $request->get_param( 'title' );
        }
        if ( $request->has_param( 'content' ) ) {
            $data['content'] = $request->get_param( 'content' );
        }
        if ( $request->has_param( 'status' ) ) {
            $data['status'] = $request->get_param( 'status' );
        }
        if ( $request->has_param( 'is_pinned' ) ) {
            $data['is_pinned'] = $request->get_param( 'is_pinned' );
        }

        $result = $discussion_manager->update_discussion(
            $request->get_param( 'id' ),
            $data,
            get_current_user_id()
        );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        $discussion = $discussion_manager->get_discussion(
            $request->get_param( 'id' ),
            get_current_user_id()
        );

        return new WP_REST_Response( $discussion );
    }

    /**
     * Delete discussion.
     *
     * @since 1.3.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function delete_discussion( WP_REST_Request $request ) {
        $discussion_manager = DiscussionManager::get_instance();

        $result = $discussion_manager->delete_discussion(
            $request->get_param( 'id' ),
            get_current_user_id()
        );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        return new WP_REST_Response( array( 'deleted' => true ) );
    }

    /**
     * Toggle discussion like.
     *
     * @since 1.3.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response
     */
    public function toggle_discussion_like( WP_REST_Request $request ) {
        $discussion_manager = DiscussionManager::get_instance();

        $result = $discussion_manager->toggle_like(
            get_current_user_id(),
            $request->get_param( 'id' ),
            'discussion'
        );

        return new WP_REST_Response( $result );
    }

    /**
     * Toggle discussion follow.
     *
     * @since 1.3.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response
     */
    public function toggle_discussion_follow( WP_REST_Request $request ) {
        $discussion_manager = DiscussionManager::get_instance();

        $following = $discussion_manager->toggle_follow(
            get_current_user_id(),
            $request->get_param( 'id' )
        );

        return new WP_REST_Response( array( 'following' => $following ) );
    }

    /**
     * Get replies.
     *
     * @since 1.3.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function get_replies( WP_REST_Request $request ) {
        $comment_manager = CommentManager::get_instance();

        $page = $request->get_param( 'page' ) ?: 1;
        $per_page = $request->get_param( 'per_page' ) ?: 50;

        $args = array(
            'parent_id' => $request->get_param( 'parent_id' ),
            'orderby'   => $request->get_param( 'orderby' ) ?: 'created_at',
            'order'     => $request->get_param( 'order' ) ?: 'ASC',
            'limit'     => $per_page,
            'offset'    => ( $page - 1 ) * $per_page,
            'user_id'   => get_current_user_id(),
        );

        $result = $comment_manager->get_replies(
            $request->get_param( 'discussion_id' ),
            $args
        );

        $response = new WP_REST_Response( $result['replies'] );
        $response->header( 'X-WP-Total', $result['total'] );
        $response->header( 'X-WP-TotalPages', $result['pages'] );

        return $response;
    }

    /**
     * Create reply.
     *
     * @since 1.3.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function create_reply( WP_REST_Request $request ) {
        $comment_manager = CommentManager::get_instance();

        $data = array(
            'discussion_id' => $request->get_param( 'discussion_id' ),
            'parent_id'     => $request->get_param( 'parent_id' ),
            'user_id'       => get_current_user_id(),
            'content'       => $request->get_param( 'content' ),
        );

        $result = $comment_manager->create_reply( $data );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        $reply = $comment_manager->get_reply( $result, get_current_user_id() );

        return new WP_REST_Response( $reply, 201 );
    }

    /**
     * Update reply.
     *
     * @since 1.3.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function update_reply( WP_REST_Request $request ) {
        $comment_manager = CommentManager::get_instance();

        $result = $comment_manager->update_reply(
            $request->get_param( 'id' ),
            array( 'content' => $request->get_param( 'content' ) ),
            get_current_user_id()
        );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        $reply = $comment_manager->get_reply(
            $request->get_param( 'id' ),
            get_current_user_id()
        );

        return new WP_REST_Response( $reply );
    }

    /**
     * Delete reply.
     *
     * @since 1.3.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function delete_reply( WP_REST_Request $request ) {
        $comment_manager = CommentManager::get_instance();

        $result = $comment_manager->delete_reply(
            $request->get_param( 'id' ),
            get_current_user_id()
        );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        return new WP_REST_Response( array( 'deleted' => true ) );
    }

    /**
     * Toggle reply like.
     *
     * @since 1.3.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response
     */
    public function toggle_reply_like( WP_REST_Request $request ) {
        $discussion_manager = DiscussionManager::get_instance();

        $result = $discussion_manager->toggle_like(
            get_current_user_id(),
            $request->get_param( 'id' ),
            'reply'
        );

        return new WP_REST_Response( $result );
    }

    /**
     * Mark reply as best answer.
     *
     * @since 1.3.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response|WP_Error
     */
    public function mark_best_answer( WP_REST_Request $request ) {
        $discussion_manager = DiscussionManager::get_instance();

        $result = $discussion_manager->mark_best_answer(
            $request->get_param( 'id' ),
            get_current_user_id()
        );

        if ( is_wp_error( $result ) ) {
            return $result;
        }

        return new WP_REST_Response( array( 'marked' => true ) );
    }

    /**
     * Get course community statistics.
     *
     * @since 1.3.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response
     */
    public function get_course_stats( WP_REST_Request $request ) {
        $discussion_manager = DiscussionManager::get_instance();

        $stats = $discussion_manager->get_course_stats( $request->get_param( 'course_id' ) );

        return new WP_REST_Response( $stats );
    }

    /**
     * Search users for @mentions.
     *
     * @since 1.3.0
     *
     * @param WP_REST_Request $request Request object.
     *
     * @return WP_REST_Response
     */
    public function search_users( WP_REST_Request $request ) {
        $search = $request->get_param( 'search' );
        $course_id = $request->get_param( 'course_id' );

        $args = array(
            'search'         => '*' . $search . '*',
            'search_columns' => array( 'user_login', 'user_nicename', 'display_name' ),
            'number'         => 10,
            'fields'         => array( 'ID', 'user_login', 'display_name' ),
        );

        // If course_id provided, limit to enrolled users.
        if ( $course_id ) {
            global $wpdb;
            $enrolled_users = $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT user_id FROM {$wpdb->prefix}tcp_enrollments WHERE course_id = %d AND status = 'active'",
                    $course_id
                )
            );
            
            if ( ! empty( $enrolled_users ) ) {
                $args['include'] = $enrolled_users;
            }
        }

        $users = get_users( $args );

        $result = array_map( function ( $user ) {
            return array(
                'id'           => $user->ID,
                'username'     => $user->user_login,
                'display_name' => $user->display_name,
                'avatar'       => get_avatar_url( $user->ID, array( 'size' => 32 ) ),
            );
        }, $users );

        return new WP_REST_Response( $result );
    }
}

/**
 * Get community controller instance.
 *
 * @since 1.3.0
 *
 * @return CommunityController
 */
function tcp_community_api(): CommunityController {
    return CommunityController::get_instance();
}
