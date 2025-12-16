<?php
/**
 * TCP Icons Helper
 * 
 * Rendert SVG Icons aus dem Icons-Ordner
 * Ersetzt alle Emojis durch professionelle Feather Icons
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TCP_Icons {

    /**
     * Icon base path
     */
    private static $icon_path;

    /**
     * Icon base URL
     */
    private static $icon_url;

    /**
     * Icon cache
     */
    private static $cache = array();

    /**
     * Icon mapping: emoji/key => feather icon name
     */
    private static $icon_map = array(
        // Navigation & UI
        'dashboard'       => 'bar-chart-2',
        'courses'         => 'book',
        'lessons'         => 'file-text',
        'sections'        => 'layers',
        'quiz'            => 'help-circle',
        'students'        => 'users',
        'certificates'    => 'award',
        'earnings'        => 'dollar-sign',
        'gamification'    => 'target',
        'analytics'       => 'trending-up',
        'settings'        => 'settings',
        'live_sessions'   => 'video',
        
        // Actions & Status
        'check'           => 'check',
        'check-circle'    => 'check-circle',
        'x'               => 'x',
        'x-circle'        => 'x-circle',
        'warning'         => 'alert-triangle',
        'info'            => 'info',
        'lock'            => 'lock',
        'unlock'          => 'unlock',
        'star'            => 'star',
        'star-filled'     => 'star',
        'heart'           => 'heart',
        'fire'            => 'zap',
        'rocket'          => 'send',
        'celebration'     => 'gift',
        'plus'            => 'plus',
        'minus'           => 'minus',
        'edit'            => 'edit-2',
        'trash'           => 'trash-2',
        'search'          => 'search',
        'filter'          => 'filter',
        
        // Content Types
        'video'           => 'play-circle',
        'audio'           => 'headphones',
        'text'            => 'file-text',
        'pdf'             => 'file',
        'image'           => 'image',
        'download'        => 'download',
        'link'            => 'link',
        
        // Users & Social
        'user'            => 'user',
        'users'           => 'users',
        'user-plus'       => 'user-plus',
        'user-check'      => 'user-check',
        
        // Gamification
        'trophy'          => 'award',
        'medal'           => 'award',
        'badge'           => 'shield',
        'points'          => 'star',
        'leaderboard'     => 'bar-chart',
        'streak'          => 'zap',
        'level'           => 'trending-up',
        'diamond'         => 'hexagon',
        'target'          => 'target',
        'book-open'       => 'book-open',
        'graduation'      => 'award',
        
        // Ranking
        'rank-1'          => 'award',
        'rank-2'          => 'award',
        'rank-3'          => 'award',
        
        // Time & Calendar
        'calendar'        => 'calendar',
        'clock'           => 'clock',
        'time'            => 'clock',
        
        // Finance
        'money'           => 'dollar-sign',
        'credit-card'     => 'credit-card',
        'wallet'          => 'credit-card',
        
        // Communication
        'mail'            => 'mail',
        'message'         => 'message-circle',
        'bell'            => 'bell',
        'comment'         => 'message-square',
        
        // Charts & Data
        'chart'           => 'bar-chart-2',
        'chart-up'        => 'trending-up',
        'chart-down'      => 'trending-down',
        'pie-chart'       => 'pie-chart',
        
        // Navigation
        'arrow-left'      => 'arrow-left',
        'arrow-right'     => 'arrow-right',
        'arrow-up'        => 'arrow-up',
        'arrow-down'      => 'arrow-down',
        'chevron-left'    => 'chevron-left',
        'chevron-right'   => 'chevron-right',
        'chevron-up'      => 'chevron-up',
        'chevron-down'    => 'chevron-down',
        'menu'            => 'menu',
        'more'            => 'more-horizontal',
        'external'        => 'external-link',
        
        // Media
        'play'            => 'play',
        'pause'           => 'pause',
        'stop'            => 'square',
        'volume'          => 'volume-2',
        'mute'            => 'volume-x',
        'fullscreen'      => 'maximize',
        
        // Misc
        'home'            => 'home',
        'folder'          => 'folder',
        'file'            => 'file',
        'save'            => 'save',
        'copy'            => 'copy',
        'share'           => 'share-2',
        'refresh'         => 'refresh-cw',
        'loader'          => 'loader',
        'grid'            => 'grid',
        'list'            => 'list',
        'eye'             => 'eye',
        'eye-off'         => 'eye-off',
        'bulb'            => 'zap',
        'idea'            => 'zap',
        'ai'              => 'cpu',
        'notes'           => 'edit-3',
        'bookmark'        => 'bookmark',
        'certificate'     => 'award',
        'profile'         => 'user',
        'progress'        => 'loader',
        'complete'        => 'check-circle',
    );

    /**
     * Initialize
     */
    public static function init() {
        self::$icon_path = TCP_PLUGIN_DIR . 'Icons/';
        self::$icon_url  = TCP_PLUGIN_URL . 'Icons/';
    }

    /**
     * Get icon SVG content
     *
     * @param string $name Icon name (from map or direct feather icon name)
     * @param array  $args Optional arguments (size, class, color)
     * @return string SVG HTML
     */
    public static function get( $name, $args = array() ) {
        // Initialize if not done
        if ( empty( self::$icon_path ) ) {
            self::init();
        }

        // Map icon name if exists
        $icon_file = isset( self::$icon_map[ $name ] ) ? self::$icon_map[ $name ] : $name;
        
        // Default args
        $defaults = array(
            'size'   => 16,
            'class'  => '',
            'color'  => 'currentColor',
            'stroke' => 2,
        );
        $args = wp_parse_args( $args, $defaults );
        
        // Build cache key
        $cache_key = $icon_file . '_' . md5( serialize( $args ) );
        
        // Check cache
        if ( isset( self::$cache[ $cache_key ] ) ) {
            return self::$cache[ $cache_key ];
        }
        
        // Get SVG file
        $file_path = self::$icon_path . $icon_file . '.svg';
        
        if ( ! file_exists( $file_path ) ) {
            // Fallback to circle
            $file_path = self::$icon_path . 'circle.svg';
        }
        
        $svg = file_get_contents( $file_path );
        
        if ( ! $svg ) {
            return '';
        }
        
        // Build classes
        $classes = 'tcp-icon tcp-icon-' . esc_attr( $name );
        if ( ! empty( $args['class'] ) ) {
            $classes .= ' ' . esc_attr( $args['class'] );
        }
        
        // Modify SVG attributes
        $svg = preg_replace( '/width="[^"]*"/', 'width="' . intval( $args['size'] ) . '"', $svg );
        $svg = preg_replace( '/height="[^"]*"/', 'height="' . intval( $args['size'] ) . '"', $svg );
        $svg = preg_replace( '/stroke="[^"]*"/', 'stroke="' . esc_attr( $args['color'] ) . '"', $svg );
        $svg = preg_replace( '/stroke-width="[^"]*"/', 'stroke-width="' . floatval( $args['stroke'] ) . '"', $svg );
        
        // Add class
        $svg = preg_replace( '/<svg/', '<svg class="' . $classes . '"', $svg, 1 );
        
        // Cache and return
        self::$cache[ $cache_key ] = $svg;
        
        return $svg;
    }

    /**
     * Render icon (echo)
     *
     * @param string $name Icon name
     * @param array  $args Optional arguments
     */
    public static function render( $name, $args = array() ) {
        echo self::get( $name, $args );
    }

    /**
     * Get icon for admin menu (with specific styling)
     *
     * @param string $name Icon name
     * @return string
     */
    public static function admin_menu( $name ) {
        return self::get( $name, array(
            'size'  => 18,
            'class' => 'tcp-admin-menu-icon',
        ) );
    }

    /**
     * Get icon for frontend (with specific styling)
     *
     * @param string $name Icon name
     * @param int    $size Icon size
     * @return string
     */
    public static function frontend( $name, $size = 20 ) {
        return self::get( $name, array(
            'size'  => $size,
            'class' => 'tcp-frontend-icon',
        ) );
    }

    /**
     * Get badge icon for gamification
     *
     * @param string $name Icon name
     * @return string
     */
    public static function badge( $name, $size = 48 ) {
        return self::get( $name, array(
            'size'   => $size,
            'class'  => 'tcp-badge-icon',
            'stroke' => 1.5,
        ) );
    }

    /**
     * Get rank icon for leaderboard
     *
     * @param int $rank Rank position (1, 2, 3 or other)
     * @return string
     */
    public static function rank( $rank ) {
        $colors = array(
            1 => '#FFD700', // Gold
            2 => '#C0C0C0', // Silver
            3 => '#CD7F32', // Bronze
        );
        
        $color = isset( $colors[ $rank ] ) ? $colors[ $rank ] : 'currentColor';
        
        return self::get( 'award', array(
            'size'  => 24,
            'color' => $color,
            'class' => 'tcp-rank-icon tcp-rank-' . intval( $rank ),
        ) );
    }

    /**
     * Get lesson type icon
     *
     * @param string $type Lesson type (video, audio, text, pdf, quiz)
     * @return string
     */
    public static function lesson_type( $type ) {
        $type_map = array(
            'video' => 'play-circle',
            'audio' => 'headphones',
            'text'  => 'file-text',
            'pdf'   => 'file',
            'quiz'  => 'help-circle',
        );
        
        $icon = isset( $type_map[ $type ] ) ? $type_map[ $type ] : 'file';
        
        return self::get( $icon, array(
            'size'  => 16,
            'class' => 'tcp-lesson-type-icon',
        ) );
    }

    /**
     * Get activity type icon
     *
     * @param string $type Activity type
     * @return string
     */
    public static function activity( $type ) {
        $type_map = array(
            'lesson_view'     => 'book-open',
            'lesson_complete' => 'check-circle',
            'course_start'    => 'play',
            'course_complete' => 'award',
            'quiz_complete'   => 'check-circle',
            'badge_earned'    => 'shield',
            'enrollment'      => 'user-plus',
        );
        
        $icon = isset( $type_map[ $type ] ) ? $type_map[ $type ] : 'activity';
        
        return self::get( $icon, array(
            'size'  => 16,
            'class' => 'tcp-activity-icon',
        ) );
    }

    /**
     * Get all available icons
     *
     * @return array
     */
    public static function get_available_icons() {
        if ( empty( self::$icon_path ) ) {
            self::init();
        }
        
        $icons = array();
        $files = glob( self::$icon_path . '*.svg' );
        
        foreach ( $files as $file ) {
            $icons[] = basename( $file, '.svg' );
        }
        
        return $icons;
    }

    /**
     * Get icon map
     *
     * @return array
     */
    public static function get_icon_map() {
        return self::$icon_map;
    }
}

// Initialize on load
TCP_Icons::init();
