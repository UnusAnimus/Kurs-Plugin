/**
 * Theme Course Pro Settings JavaScript.
 *
 * Handles settings page interactions.
 *
 * @package ThemeCoursePro
 * @since 1.0.0
 */

( function( $ ) {
    'use strict';

    /**
     * Settings Module.
     */
    const TCPSettings = {

        /**
         * Initialize the module.
         */
        init: function() {
            this.bindEvents();
        },

        /**
         * Bind event handlers.
         */
        bindEvents: function() {
            $( '#tcp-clear-cache' ).on( 'click', this.clearCache );
            $( '#tcp-clear-logs' ).on( 'click', this.clearLogs );
            $( '#tcp-export-settings' ).on( 'click', this.exportSettings );
            $( '#tcp-import-settings' ).on( 'click', this.importSettings );
        },

        /**
         * Clear the cache.
         *
         * @param {Event} e Click event.
         */
        clearCache: function( e ) {
            e.preventDefault();

            if ( ! confirm( tcpSettings.strings.confirmClearCache ) ) {
                return;
            }

            const $button = $( this );
            $button.prop( 'disabled', true );

            $.ajax( {
                url: tcpSettings.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'tcp_clear_cache',
                    nonce: tcpSettings.nonce
                },
                success: function( response ) {
                    if ( response.success ) {
                        TCPSettings.showNotice( tcpSettings.strings.cacheCleared, 'success' );
                    } else {
                        TCPSettings.showNotice( response.data.message || tcpSettings.strings.error, 'error' );
                    }
                },
                error: function() {
                    TCPSettings.showNotice( tcpSettings.strings.error, 'error' );
                },
                complete: function() {
                    $button.prop( 'disabled', false );
                }
            } );
        },

        /**
         * Clear old logs.
         *
         * @param {Event} e Click event.
         */
        clearLogs: function( e ) {
            e.preventDefault();

            if ( ! confirm( tcpSettings.strings.confirmClearLogs ) ) {
                return;
            }

            const $button = $( this );
            $button.prop( 'disabled', true );

            $.ajax( {
                url: tcpSettings.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'tcp_clear_logs',
                    nonce: tcpSettings.nonce
                },
                success: function( response ) {
                    if ( response.success ) {
                        TCPSettings.showNotice( tcpSettings.strings.logsCleared, 'success' );
                    } else {
                        TCPSettings.showNotice( response.data.message || tcpSettings.strings.error, 'error' );
                    }
                },
                error: function() {
                    TCPSettings.showNotice( tcpSettings.strings.error, 'error' );
                },
                complete: function() {
                    $button.prop( 'disabled', false );
                }
            } );
        },

        /**
         * Export settings.
         *
         * @param {Event} e Click event.
         */
        exportSettings: function( e ) {
            e.preventDefault();

            $.ajax( {
                url: tcpSettings.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'tcp_export_settings',
                    nonce: tcpSettings.nonce
                },
                success: function( response ) {
                    if ( response.success ) {
                        // Create download.
                        const blob = new Blob( [ response.data.json ], { type: 'application/json' } );
                        const url = URL.createObjectURL( blob );
                        const a = document.createElement( 'a' );
                        a.href = url;
                        a.download = 'tcp-settings-' + new Date().toISOString().slice( 0, 10 ) + '.json';
                        document.body.appendChild( a );
                        a.click();
                        document.body.removeChild( a );
                        URL.revokeObjectURL( url );
                    } else {
                        TCPSettings.showNotice( response.data.message || tcpSettings.strings.error, 'error' );
                    }
                },
                error: function() {
                    TCPSettings.showNotice( tcpSettings.strings.error, 'error' );
                }
            } );
        },

        /**
         * Import settings.
         *
         * @param {Event} e Click event.
         */
        importSettings: function( e ) {
            e.preventDefault();

            // Create file input.
            const input = document.createElement( 'input' );
            input.type = 'file';
            input.accept = '.json';
            
            input.onchange = function( event ) {
                const file = event.target.files[0];
                if ( ! file ) {
                    return;
                }

                const reader = new FileReader();
                reader.onload = function( e ) {
                    $.ajax( {
                        url: tcpSettings.ajaxUrl,
                        type: 'POST',
                        data: {
                            action: 'tcp_import_settings',
                            nonce: tcpSettings.nonce,
                            settings: e.target.result
                        },
                        success: function( response ) {
                            if ( response.success ) {
                                TCPSettings.showNotice( response.data.message, 'success' );
                                setTimeout( function() {
                                    location.reload();
                                }, 1500 );
                            } else {
                                TCPSettings.showNotice( response.data.message || tcpSettings.strings.error, 'error' );
                            }
                        },
                        error: function() {
                            TCPSettings.showNotice( tcpSettings.strings.error, 'error' );
                        }
                    } );
                };
                reader.readAsText( file );
            };

            input.click();
        },

        /**
         * Show a notice.
         *
         * @param {string} message The message to display.
         * @param {string} type    The notice type (success, error, warning).
         */
        showNotice: function( message, type ) {
            const $notice = $( '<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>' );
            
            $( '.tcp-settings-page h1' ).after( $notice );
            
            // Auto dismiss after 5 seconds.
            setTimeout( function() {
                $notice.fadeOut( 300, function() {
                    $( this ).remove();
                } );
            }, 5000 );

            // Make dismissible.
            $notice.on( 'click', '.notice-dismiss', function() {
                $notice.fadeOut( 300, function() {
                    $( this ).remove();
                } );
            } );
        }
    };

    // Initialize on DOM ready.
    $( document ).ready( function() {
        TCPSettings.init();
    } );

} )( jQuery );
