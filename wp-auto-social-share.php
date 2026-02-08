<?php
/**
 * Plugin Name: WP Auto Social Share
 * Plugin URI:  https://github.com/CypherNinjaa/wp-auto-social-share
 * Description: Automatically share newly published WordPress posts to Facebook Pages and Instagram Business accounts via the Meta Graph API.
 * Version:     1.0.0
 * Author:      Vikash (CypherNinjaa)
 * Author URI:  https://github.com/CypherNinjaa
 * Author Email: vikashkelly@gmail.com
 * License:     MIT
 * License URI: https://opensource.org/licenses/MIT
 * Text Domain: wp-auto-social-share
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * GitHub Plugin URI: CypherNinjaa/wp-auto-social-share
 * GitHub Branch: main
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Plugin constants
define( 'WPASS_VERSION', '1.0.0' );
define( 'WPASS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPASS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WPASS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Autoload includes
require_once WPASS_PLUGIN_DIR . 'includes/class-wpass-logger.php';
require_once WPASS_PLUGIN_DIR . 'includes/class-wpass-meta-api.php';
require_once WPASS_PLUGIN_DIR . 'includes/class-wpass-facebook.php';
require_once WPASS_PLUGIN_DIR . 'includes/class-wpass-instagram.php';
require_once WPASS_PLUGIN_DIR . 'includes/class-wpass-share-handler.php';
require_once WPASS_PLUGIN_DIR . 'includes/class-wpass-github-updater.php';

if ( is_admin() ) {
    require_once WPASS_PLUGIN_DIR . 'admin/class-wpass-admin.php';
}

// Initialize GitHub updater
new WPASS_GitHub_Updater( __FILE__ );

/**
 * Plugin activation hook.
 */
function wpass_activate() {
    // Create logs directory
    $log_dir = WPASS_PLUGIN_DIR . 'logs';
    if ( ! file_exists( $log_dir ) ) {
        wp_mkdir_p( $log_dir );
    }

    // Create .htaccess to protect logs
    $htaccess = $log_dir . '/.htaccess';
    if ( ! file_exists( $htaccess ) ) {
        file_put_contents( $htaccess, 'Deny from all' );
    }

    // Set default options
    $defaults = array(
        'wpass_facebook_enabled'   => '0',
        'wpass_instagram_enabled'  => '0',
        'wpass_access_token'       => '',
        'wpass_page_id'            => '',
        'wpass_instagram_id'       => '',
        'wpass_caption_template'   => '{title} - {link}',
        'wpass_debug_mode'         => '0',
        'wpass_github_user'        => 'CypherNinjaa',
        'wpass_github_repo'        => 'wp-auto-social-share',
    );

    foreach ( $defaults as $key => $value ) {
        if ( get_option( $key ) === false ) {
            add_option( $key, $value );
        }
    }
}
register_activation_hook( __FILE__, 'wpass_activate' );

/**
 * Plugin deactivation hook.
 */
function wpass_deactivate() {
    // Clean up if needed
}
register_deactivation_hook( __FILE__, 'wpass_deactivate' );

/**
 * Initialize the share handler on WordPress init.
 */
function wpass_init() {
    $handler = new WPASS_Share_Handler();
    $handler->init();
}
add_action( 'init', 'wpass_init' );
