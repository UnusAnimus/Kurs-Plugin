<?php
/**
 * Loader-Klasse für Hooks
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

// Verhindere direkten Zugriff
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registriert alle Actions und Filter für das Plugin
 */
class TCP_Loader {

    /**
     * Array der registrierten Actions
     *
     * @var array
     */
    protected $actions;

    /**
     * Array der registrierten Filter
     *
     * @var array
     */
    protected $filters;

    /**
     * Konstruktor
     */
    public function __construct() {
        $this->actions = array();
        $this->filters = array();
    }

    /**
     * Füge eine Action hinzu
     *
     * @param string $hook          Hook-Name
     * @param object $component     Objekt mit der Callback-Methode
     * @param string $callback      Callback-Methode
     * @param int    $priority      Priorität
     * @param int    $accepted_args Akzeptierte Argumente
     */
    public function add_action( $hook, $component, $callback, $priority = 10, $accepted_args = 1 ) {
        $this->actions = $this->add( $this->actions, $hook, $component, $callback, $priority, $accepted_args );
    }

    /**
     * Füge einen Filter hinzu
     *
     * @param string $hook          Hook-Name
     * @param object $component     Objekt mit der Callback-Methode
     * @param string $callback      Callback-Methode
     * @param int    $priority      Priorität
     * @param int    $accepted_args Akzeptierte Argumente
     */
    public function add_filter( $hook, $component, $callback, $priority = 10, $accepted_args = 1 ) {
        $this->filters = $this->add( $this->filters, $hook, $component, $callback, $priority, $accepted_args );
    }

    /**
     * Füge Hook zur Collection hinzu
     *
     * @param array  $hooks         Hooks Collection
     * @param string $hook          Hook-Name
     * @param object $component     Objekt
     * @param string $callback      Callback
     * @param int    $priority      Priorität
     * @param int    $accepted_args Akzeptierte Argumente
     * @return array
     */
    private function add( $hooks, $hook, $component, $callback, $priority, $accepted_args ) {
        $hooks[] = array(
            'hook'          => $hook,
            'component'     => $component,
            'callback'      => $callback,
            'priority'      => $priority,
            'accepted_args' => $accepted_args,
        );

        return $hooks;
    }

    /**
     * Registriere alle Hooks mit WordPress
     */
    public function run() {
        foreach ( $this->filters as $hook ) {
            add_filter(
                $hook['hook'],
                array( $hook['component'], $hook['callback'] ),
                $hook['priority'],
                $hook['accepted_args']
            );
        }

        foreach ( $this->actions as $hook ) {
            add_action(
                $hook['hook'],
                array( $hook['component'], $hook['callback'] ),
                $hook['priority'],
                $hook['accepted_args']
            );
        }
    }
}
