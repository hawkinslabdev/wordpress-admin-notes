<?php
/**
 * Plugin Name: Admin Team Notes
 * Description: Persistent dashboard notes for Administrators
 * Version: 2026.12.0
 * Author: github.com/hawkinslabdev
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ATN_Dashboard_Widget {

    const OPTION_NAME = 'atn_persistent_notes';
    const DEFAULT_CONTENT = "Team Notes\n\nClick Edit to start writing, then Save.";
    const VERSION = '2026.12.0';

    /**
     * Singleton instance
     */
    private static $instance = null;

    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        add_action( 'wp_dashboard_setup', [ $this, 'register_widget' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_action( 'rest_api_init', [ $this, 'register_rest_route' ], 10 );
        
        // Add admin notice for debugging (remove in production)
        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            add_action( 'admin_notices', [ $this, 'debug_notice' ] );
        }
    }

    /**
     * Debug notice to show REST API endpoint (only in WP_DEBUG mode)
     */
    public function debug_notice() {
        $screen = get_current_screen();
        if ( 'dashboard' === $screen->id && current_user_can( 'manage_options' ) ) {
            $test_endpoint = rest_url( 'atn/v1/test' );
            $save_endpoint = rest_url( 'atn/v1/save' );
            
            echo '<div class="notice notice-info is-dismissible">';
            echo '<p><strong>ATN Debug Mode:</strong></p>';
            echo '<ul style="margin-left: 20px;">';
            echo '<li>Save endpoint: <code>' . esc_html( $save_endpoint ) . '</code></li>';
            echo '<li>Test endpoint: <a href="' . esc_url( $test_endpoint ) . '" target="_blank"><code>' . esc_html( $test_endpoint ) . '</code></a> (click to test)</li>';
            echo '<li>REST API base: <code>' . esc_html( rest_url() ) . '</code></li>';
            echo '</ul>';
            echo '<p><strong>Troubleshooting:</strong> If endpoints return 404, go to Settings -> Permalinks and click Save.</p>';
            echo '</div>';
        }
    }

    /**
     * Register the dashboard widget
     */
    public function register_widget() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        wp_add_dashboard_widget(
            'atn_dashboard_widget',
            'Admin Team Notes',
            [ $this, 'render_widget' ],
            null,
            null,
            'normal',
            'high'
        );
    }

    /**
     * Register REST API endpoint
     */
    public function register_rest_route() {
        // Register the save endpoint
        register_rest_route( 
            'atn/v1', 
            '/save', 
            [
                'methods'             => 'POST',
                'callback'            => [ $this, 'handle_save' ],
                'permission_callback' => [ $this, 'check_permission' ],
                'args'                => [
                    'revision' => [ 'type' => 'string' ],
                    'content' => [
                        'required'          => true,
                        'type'              => 'string',
                        'sanitize_callback' => 'sanitize_textarea_field',
                    ],
                ],
            ]
        );

        // Register a test endpoint to verify REST API is working
        register_rest_route( 
            'atn/v1', 
            '/test', 
            [
                'methods'             => 'GET',
                'callback'            => function() {
                    return [
                        'success' => true,
                        'message' => 'Hello world!',
                        'time'    => current_time( 'mysql' ),
                    ];
                },
                'permission_callback' => '__return_true',
            ]
        );
    }

    /**
     * Check user permission
     */
    public function check_permission() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return new WP_Error(
                'rest_forbidden',
                __( 'You do not have permission for this action.' ),
                [ 'status' => 403 ]
            );
        }
        return true;
    }

    /**
     * Handle save request
     */
    public function handle_save( $request ) {
        $content = $request->get_param( 'content' );
        
        if ( ! is_string( $content ) ) {
            return new WP_REST_Response( [
                'success' => false,
                'message' => 'Invalid content format',
            ], 400 );
        }
        
        $revision = $request->get_param( 'revision' );
        $current = get_option( self::OPTION_NAME, self::DEFAULT_CONTENT );
        if ( null !== $revision && $content !== $current && hash( 'sha256', $current ) !== $revision ) {
            return new WP_REST_Response( [
                'success' => false,
                'message' => 'Someone else saved a newer note. Copy your edits, then reload to review their changes.',
            ], 409 );
        }

        $updated = update_option( self::OPTION_NAME, $content, false );
        
        if ( $updated || get_option( self::OPTION_NAME ) === $content ) {
            return new WP_REST_Response( [
                'success' => true,
                'message' => 'Content saved successfully',
                'content' => $content,
                'revision' => hash( 'sha256', $content ),
                'timestamp' => current_time( 'timestamp' ),
            ], 200 );
        }
        
        return new WP_REST_Response( [
            'success' => false,
            'message' => 'Failed to save content',
        ], 500 );
    }

    /**
     * Render widget HTML
     */
    public function render_widget() {
        $content = get_option( self::OPTION_NAME, self::DEFAULT_CONTENT );
        ?>
        <div id="atn-app" class="atn-wrapper" data-revision="<?php echo esc_attr( hash( 'sha256', $content ) ); ?>">
            <div id="atn-view" class="atn-content"></div>
            
            <textarea 
                id="atn-editor" 
                class="atn-editor" 
                aria-label="Team notes"
                placeholder="Type your notes here..."
            ><?php echo esc_textarea( $content ); ?></textarea>
            
            <div class="atn-controls">
                <button type="button" id="atn-edit-btn" class="button">
                    Edit
                </button>
                <button type="button" id="atn-save-btn" class="button button-primary atn-hidden">
                    Save Note
                </button>
                <button type="button" id="atn-cancel-btn" class="button atn-hidden">
                    Cancel
                </button>
                <span id="atn-status" class="atn-status" role="status"></span>
            </div>
        </div>
        <?php
    }

    /**
     * Enqueue CSS and JavaScript
     */
    public function enqueue_assets( $hook ) {
        // Only load on dashboard
        if ( 'index.php' !== $hook || ! current_user_can( 'manage_options' ) ) {
            return;
        }

        // Register and enqueue styles
        wp_register_style( 'atn-styles', false, [], self::VERSION );
        wp_enqueue_style( 'atn-styles' );
        wp_add_inline_style( 'atn-styles', $this->get_css() );

        // Register and enqueue scripts
        wp_register_script( 'atn-script', false, [ 'jquery' ], self::VERSION, true );
        wp_enqueue_script( 'atn-script' );
        
        // Pass data to JavaScript
        wp_localize_script( 'atn-script', 'ATN_CONFIG', [
            'apiUrl'     => rest_url( 'atn/v1/save' ),
            'nonce'      => wp_create_nonce( 'wp_rest' ),
        ]);
        
        wp_add_inline_script( 'atn-script', $this->get_js() );
    }

    /**
     * Get CSS styles
     */
    private function get_css() {
        return "
            .atn-wrapper {
                position: relative;
                font-size: 14px;
                line-height: 1.5;
            }
            
            .atn-content {
                padding: 5px 0 15px 0;
                min-height: 80px;
                max-height: 400px;
                overflow-y: auto;
                white-space: pre-wrap;
                word-wrap: break-word;
            }
            
            .atn-editor {
                width: 100%;
                min-height: 200px;
                padding: 8px;
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen-Sans, Ubuntu, Cantarell, sans-serif;
                font-size: 13px;
                line-height: 1.6;
                border: 1px solid #dcdcde;
                border-radius: 4px;
                margin-bottom: 10px;
                resize: vertical;
                display: none;
            }
            
            .atn-editor:focus {
                border-color: #2271b1;
                outline: none;
                box-shadow: 0 0 0 1px #2271b1;
            }
            
            .atn-editor.atn-active {
                display: block;
            }
            
            .atn-controls {
                border-top: 1px solid #f0f0f1;
                padding-top: 10px;
                display: flex;
                align-items: center;
                flex-wrap: wrap;
                gap: 8px;
            }
            
            .atn-hidden {
                display: none !important;
            }
            
            .atn-status {
                color: #00a32a;
                font-weight: 600;
                font-size: 13px;
                margin-left: auto;
                opacity: 0;
                transition: opacity 0.3s ease;
            }
            
            .atn-status.atn-show {
                opacity: 1;
            }
            
            .atn-status.atn-error {
                color: #d63638;
            }
        ";
    }

    /**
     * Get JavaScript code
     */
    private function get_js() {
        return "
        (function($) {
            'use strict';
            
            $(document).ready(function() {
                const elements = {
                    view: $('#atn-view'),
                    editor: $('#atn-editor'),
                    btnEdit: $('#atn-edit-btn'),
                    btnSave: $('#atn-save-btn'),
                    btnCancel: $('#atn-cancel-btn'),
                    status: $('#atn-status')
                };
                
                if (!elements.editor.length) return;

                let originalContent = elements.editor.val();
                let revision = $('#atn-app').attr('data-revision');
                let statusTimer;

                function warnBeforeLeaving(event) {
                    if (elements.editor.val() !== originalContent) {
                        event.preventDefault();
                        event.returnValue = '';
                    }
                }

                /**
                 * Show status message
                 */
                function showStatus(message, isError = false) {
                    clearTimeout(statusTimer);
                    elements.status
                        .text(message)
                        .toggleClass('atn-error', isError)
                        .addClass('atn-show');
                    
                    if (isError) return;
                    statusTimer = setTimeout(function() {
                        elements.status.removeClass('atn-show');
                    }, 3000);
                }
                
                /**
                 * Toggle between view and edit mode
                 */
                function toggleMode(editMode) {
                    if (editMode) {
                        window.addEventListener('beforeunload', warnBeforeLeaving);
                        elements.status.text('');
                        elements.view.addClass('atn-hidden');
                        elements.editor.addClass('atn-active').focus();
                        elements.btnEdit.addClass('atn-hidden');
                        elements.btnSave.removeClass('atn-hidden');
                        elements.btnCancel.removeClass('atn-hidden');
                    } else {
                        window.removeEventListener('beforeunload', warnBeforeLeaving);
                        elements.status.text('');
                        elements.view.removeClass('atn-hidden');
                        elements.editor.removeClass('atn-active');
                        elements.btnEdit.removeClass('atn-hidden').focus();
                        elements.btnSave.addClass('atn-hidden');
                        elements.btnCancel.addClass('atn-hidden');
                    }
                }
                
                /**
                 * Save notes via REST API
                 */
                async function saveNotes() {
                    if (elements.btnSave.prop('disabled')) return;

                    const content = elements.editor.val();
                    elements.editor.prop('readOnly', true);
                    elements.btnCancel.prop('disabled', true);
                    elements.btnSave.prop('disabled', true).text('Saving...');

                    try {
                        const response = await fetch(ATN_CONFIG.apiUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-WP-Nonce': ATN_CONFIG.nonce
                            },
                            body: JSON.stringify({ content, revision })
                        });
                        
                        const data = await response.json();
                        if (!response.ok || !data.success) {
                            showStatus(data.message || 'Save failed. Please try again.', true);
                            return;
                        }

                        originalContent = data.content;
                        revision = data.revision;
                        elements.editor.val(originalContent);
                        elements.view.text(originalContent);
                        toggleMode(false);
                        showStatus('Saved!');
                    } catch (error) {
                        showStatus('Could not confirm the save. Your edits are still here. Try again.', true);
                    } finally {
                        elements.editor.prop('readOnly', false);
                        elements.btnCancel.prop('disabled', false);
                        elements.btnSave.prop('disabled', false).text('Save Note');
                    }
                }

                elements.view.text(originalContent);

                // Event handlers
                elements.btnEdit.on('click', function() {
                    toggleMode(true);
                });
                
                elements.btnCancel.on('click', function() {
                    elements.editor.val(originalContent);
                    toggleMode(false);
                });
                
                elements.btnSave.on('click', saveNotes);
                
                // Keyboard shortcut: Ctrl/Cmd + S to save
                elements.editor.on('keydown', function(e) {
                    if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                        e.preventDefault();
                        saveNotes();
                    }
                });
            });
        })(jQuery);
        ";
    }
}

// Initialize the plugin
function atn_init() {
    return ATN_Dashboard_Widget::get_instance();
}
add_action( 'plugins_loaded', 'atn_init' );

// Activation hook - flush rewrite rules
register_activation_hook( __FILE__, function() {
    // Trigger rest_api_init to register routes
    do_action( 'rest_api_init' );
    // Flush rewrite rules
    flush_rewrite_rules();
});

// Deactivation hook
register_deactivation_hook( __FILE__, function() {
    flush_rewrite_rules();
});
