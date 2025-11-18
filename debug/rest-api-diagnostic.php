<?php
/**
 * REST API Diagnostic Script
 * 
 * Upload this file to your WordPress root directory and visit it in your browser
 * to diagnose REST API issues.
 * 
 * URL: https://yoursite.com/rest-api-diagnostic.php
 * 
 * IMPORTANT: Delete this file after testing!
 */

// Load WordPress
require_once __DIR__ . '/wp-load.php';

// Security check
if ( ! current_user_can( 'manage_options' ) ) {
    die( 'You must be an administrator to run this diagnostic.' );
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>REST API Diagnostic</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen-Sans, Ubuntu, Cantarell, sans-serif;
            max-width: 1000px;
            margin: 50px auto;
            padding: 20px;
            background: #f0f0f1;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        h1 { color: #1d2327; margin-top: 0; }
        h2 { color: #2c3338; border-bottom: 2px solid #0073aa; padding-bottom: 10px; margin-top: 30px; }
        .test-item {
            padding: 15px;
            margin: 10px 0;
            border-left: 4px solid #ddd;
            background: #f9f9f9;
        }
        .success {
            border-left-color: #00a32a;
            background: #f0f6f0;
        }
        .error {
            border-left-color: #d63638;
            background: #f9f0f0;
        }
        .warning {
            border-left-color: #dba617;
            background: #f9f5f0;
        }
        code {
            background: #f0f0f1;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 13px;
        }
        .status-icon {
            font-size: 18px;
            margin-right: 8px;
        }
        pre {
            background: #1d2327;
            color: #f0f0f1;
            padding: 15px;
            border-radius: 4px;
            overflow-x: auto;
        }
        .button {
            display: inline-block;
            padding: 10px 20px;
            background: #2271b1;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin: 5px 5px 5px 0;
        }
        .button:hover {
            background: #135e96;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 REST API Diagnostic Tool</h1>
        <p>This tool helps diagnose REST API issues with your WordPress installation.</p>

        <h2>1. WordPress Configuration</h2>
        
        <div class="test-item <?php echo get_option( 'permalink_structure' ) ? 'success' : 'error'; ?>">
            <span class="status-icon"><?php echo get_option( 'permalink_structure' ) ? '✓' : '✗'; ?></span>
            <strong>Permalink Structure:</strong> 
            <?php 
            $permalink = get_option( 'permalink_structure' );
            echo $permalink ? '<code>' . esc_html( $permalink ) . '</code>' : '<strong>PLAIN (This will cause REST API issues!)</strong>';
            ?>
            <?php if ( ! $permalink ): ?>
                <br><small>⚠️ Go to Settings → Permalinks and choose any option except "Plain", then click Save.</small>
            <?php endif; ?>
        </div>

        <div class="test-item success">
            <span class="status-icon">✓</span>
            <strong>WordPress Version:</strong> <?php echo get_bloginfo( 'version' ); ?>
        </div>

        <div class="test-item success">
            <span class="status-icon">✓</span>
            <strong>PHP Version:</strong> <?php echo phpversion(); ?>
        </div>

        <div class="test-item success">
            <span class="status-icon">✓</span>
            <strong>REST API URL:</strong> <code><?php echo esc_html( rest_url() ); ?></code>
        </div>

        <h2>2. REST API Connectivity</h2>

        <?php
        // Test basic REST API
        $rest_url = rest_url();
        $response = wp_remote_get( $rest_url );
        $is_rest_working = ! is_wp_error( $response ) && wp_remote_retrieve_response_code( $response ) === 200;
        ?>

        <div class="test-item <?php echo $is_rest_working ? 'success' : 'error'; ?>">
            <span class="status-icon"><?php echo $is_rest_working ? '✓' : '✗'; ?></span>
            <strong>REST API Base:</strong> 
            <?php if ( $is_rest_working ): ?>
                <span style="color: #00a32a;">Working ✓</span>
                <br><a href="<?php echo esc_url( $rest_url ); ?>" target="_blank" class="button">Test in Browser</a>
            <?php else: ?>
                <span style="color: #d63638;">Not Accessible ✗</span>
                <?php if ( is_wp_error( $response ) ): ?>
                    <br><small>Error: <?php echo esc_html( $response->get_error_message() ); ?></small>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <h2>3. Plugin-Specific Tests</h2>

        <?php
        // Check if our plugin routes are registered
        $routes = rest_get_server()->get_routes();
        $atn_routes = array_filter( array_keys( $routes ), function( $route ) {
            return strpos( $route, '/atn/v1' ) === 0;
        });
        ?>

        <div class="test-item <?php echo ! empty( $atn_routes ) ? 'success' : 'error'; ?>">
            <span class="status-icon"><?php echo ! empty( $atn_routes ) ? '✓' : '✗'; ?></span>
            <strong>ATN Routes Registered:</strong>
            <?php if ( ! empty( $atn_routes ) ): ?>
                <br>
                <?php foreach ( $atn_routes as $route ): ?>
                    <code><?php echo esc_html( $route ); ?></code><br>
                <?php endforeach; ?>
            <?php else: ?>
                <span style="color: #d63638;">No routes found!</span>
                <br><small>⚠️ The Admin Team Notes plugin may not be active or properly loaded.</small>
            <?php endif; ?>
        </div>

        <?php if ( ! empty( $atn_routes ) ): ?>
            <?php
            // Test the save endpoint
            $save_url = rest_url( 'atn/v1/save' );
            $test_url = rest_url( 'atn/v1/test' );
            
            // Test GET endpoint
            $test_response = wp_remote_get( $test_url );
            $test_working = ! is_wp_error( $test_response ) && wp_remote_retrieve_response_code( $test_response ) === 200;
            ?>

            <div class="test-item <?php echo $test_working ? 'success' : 'error'; ?>">
                <span class="status-icon"><?php echo $test_working ? '✓' : '✗'; ?></span>
                <strong>Test Endpoint:</strong> 
                <code><?php echo esc_html( $test_url ); ?></code>
                <br>
                <?php if ( $test_working ): ?>
                    <span style="color: #00a32a;">Accessible ✓</span>
                    <br><a href="<?php echo esc_url( $test_url ); ?>" target="_blank" class="button">Test in Browser</a>
                <?php else: ?>
                    <span style="color: #d63638;">Not Accessible ✗</span>
                    <?php if ( is_wp_error( $test_response ) ): ?>
                        <br><small>Error: <?php echo esc_html( $test_response->get_error_message() ); ?></small>
                    <?php else: ?>
                        <br><small>HTTP Status: <?php echo wp_remote_retrieve_response_code( $test_response ); ?></small>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="test-item">
                <span class="status-icon">ℹ️</span>
                <strong>Save Endpoint:</strong> 
                <code><?php echo esc_html( $save_url ); ?></code>
                <br><small>This endpoint requires POST method and authentication (cannot be tested directly in browser)</small>
            </div>
        <?php endif; ?>

        <h2>4. Server Information</h2>

        <div class="test-item">
            <strong>Server Software:</strong> <?php echo esc_html( $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown' ); ?>
        </div>

        <div class="test-item">
            <strong>.htaccess Writable:</strong> 
            <?php echo is_writable( ABSPATH . '.htaccess' ) ? '✓ Yes' : '✗ No'; ?>
        </div>

        <?php if ( file_exists( ABSPATH . '.htaccess' ) ): ?>
            <div class="test-item">
                <strong>.htaccess Contents:</strong>
                <pre><?php echo esc_html( file_get_contents( ABSPATH . '.htaccess' ) ); ?></pre>
            </div>
        <?php endif; ?>

        <h2>5. Active Plugins</h2>

        <div class="test-item">
            <?php
            $active_plugins = get_option( 'active_plugins' );
            foreach ( $active_plugins as $plugin ):
                $plugin_data = get_plugin_data( WP_PLUGIN_DIR . '/' . $plugin );
                echo '<strong>' . esc_html( $plugin_data['Name'] ) . '</strong> (v' . esc_html( $plugin_data['Version'] ) . ')<br>';
            endforeach;
            ?>
        </div>

        <h2>6. Recommendations</h2>

        <?php if ( ! get_option( 'permalink_structure' ) ): ?>
            <div class="test-item error">
                <strong>Action Required:</strong> Change permalink structure
                <br><a href="<?php echo admin_url( 'options-permalink.php' ); ?>" class="button">Go to Permalink Settings</a>
            </div>
        <?php elseif ( ! $is_rest_working ): ?>
            <div class="test-item error">
                <strong>Action Required:</strong> REST API is not working. This could be due to:
                <ul>
                    <li>Server configuration blocking wp-json URLs</li>
                    <li>Security plugin blocking REST API</li>
                    <li>Mod_security rules on your server</li>
                    <li>Firewall blocking requests</li>
                </ul>
                <a href="<?php echo admin_url( 'options-permalink.php' ); ?>" class="button">Flush Permalinks</a>
            </div>
        <?php elseif ( empty( $atn_routes ) ): ?>
            <div class="test-item warning">
                <strong>Plugin Issue:</strong> ATN routes not registered
                <br>Try deactivating and reactivating the Admin Team Notes plugin.
                <br><a href="<?php echo admin_url( 'plugins.php' ); ?>" class="button">Go to Plugins</a>
            </div>
        <?php elseif ( ! $test_working ): ?>
            <div class="test-item warning">
                <strong>Flush Required:</strong> Routes are registered but not accessible
                <br><a href="<?php echo admin_url( 'options-permalink.php' ); ?>" class="button">Flush Permalinks</a>
            </div>
        <?php else: ?>
            <div class="test-item success">
                <strong>✓ All tests passed!</strong> The REST API should be working correctly.
                <br>If you're still experiencing issues, check the browser console for JavaScript errors.
            </div>
        <?php endif; ?>

        <hr style="margin: 30px 0;">
        <p><strong>⚠️ Security Notice:</strong> Delete this diagnostic file after testing!</p>
        <p><a href="<?php echo admin_url(); ?>" class="button">← Back to Dashboard</a></p>
    </div>
</body>
</html>
