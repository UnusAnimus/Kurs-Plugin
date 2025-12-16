<?php
/**
 * Container-Klasse für Dependency Injection.
 *
 * Stellt einen einfachen Service Container für das Plugin bereit.
 *
 * @package ThemeCoursePro
 * @subpackage Core
 * @since 1.1.0
 */

namespace ThemeCoursePro\Core;

// Verhindere direkten Zugriff.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Service Container Klasse.
 *
 * Ermöglicht Dependency Injection und zentrale Service-Registrierung.
 *
 * @since 1.1.0
 */
class Container {

    /**
     * Registrierte Services.
     *
     * @since 1.1.0
     * @var array
     */
    private array $services = array();

    /**
     * Singleton-Instanzen.
     *
     * @since 1.1.0
     * @var array
     */
    private array $instances = array();

    /**
     * Registriert einen Service.
     *
     * @since 1.1.0
     *
     * @param string   $id       Die Service-ID.
     * @param callable $factory  Die Factory-Funktion.
     * @param bool     $shared   Ob der Service als Singleton behandelt werden soll.
     *
     * @return void
     */
    public function register( string $id, callable $factory, bool $shared = true ): void {
        $this->services[ $id ] = array(
            'factory' => $factory,
            'shared'  => $shared,
        );
    }

    /**
     * Holt einen Service.
     *
     * @since 1.1.0
     *
     * @param string $id Die Service-ID.
     *
     * @return mixed Der Service.
     *
     * @throws \InvalidArgumentException Wenn der Service nicht registriert ist.
     */
    public function get( string $id ) {
        if ( ! isset( $this->services[ $id ] ) ) {
            throw new \InvalidArgumentException( sprintf( 'Service "%s" not found.', $id ) );
        }

        // Prüfe ob bereits eine Instanz existiert (für shared Services).
        if ( isset( $this->instances[ $id ] ) ) {
            return $this->instances[ $id ];
        }

        $service = $this->services[ $id ];
        $instance = ( $service['factory'] )( $this );

        // Bei shared Services die Instanz speichern.
        if ( $service['shared'] ) {
            $this->instances[ $id ] = $instance;
        }

        return $instance;
    }

    /**
     * Prüft ob ein Service registriert ist.
     *
     * @since 1.1.0
     *
     * @param string $id Die Service-ID.
     *
     * @return bool True wenn registriert.
     */
    public function has( string $id ): bool {
        return isset( $this->services[ $id ] );
    }

    /**
     * Entfernt einen Service.
     *
     * @since 1.1.0
     *
     * @param string $id Die Service-ID.
     *
     * @return void
     */
    public function remove( string $id ): void {
        unset( $this->services[ $id ], $this->instances[ $id ] );
    }

    /**
     * Setzt einen Service direkt (für Tests).
     *
     * @since 1.1.0
     *
     * @param string $id       Die Service-ID.
     * @param mixed  $instance Die Service-Instanz.
     *
     * @return void
     */
    public function set( string $id, $instance ): void {
        $this->instances[ $id ] = $instance;
        $this->services[ $id ] = array(
            'factory' => fn() => $instance,
            'shared'  => true,
        );
    }

    /**
     * Gibt alle registrierten Service-IDs zurück.
     *
     * @since 1.1.0
     *
     * @return array Die Service-IDs.
     */
    public function keys(): array {
        return array_keys( $this->services );
    }
}
