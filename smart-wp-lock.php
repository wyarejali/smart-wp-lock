<?php
/**
 * Plugin Name:  Smart WP Lock
 * Description:  Password-protect any URLs. Rate limiting, role bypass, per-URL passwords, access logging.
 * Version:      1.1.3
 * Author:       Wyarej Ali
 * Text Domain:  smart-wp-lock
 */

if ( !defined( 'ABSPATH' ) ) {
    exit;
}

// -------------------------------------------------------------------
// CONSTANTS
// -------------------------------------------------------------------
define( 'SWPL_VERSION', '1.1.3' );
define( 'SWPL_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SWPL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SWPL_OPTION', 'swpl_settings' );
define( 'SWPL_URLS_OPTION', 'swpl_protected_urls' );
define( 'SWPL_COOKIE_NAME', 'swpl_access' );
define( 'SWPL_DB_VERSION', '1.0' );

// -------------------------------------------------------------------
// LOAD MODULES
// -------------------------------------------------------------------
require_once SWPL_PLUGIN_DIR . 'includes/helpers.php';
require_once SWPL_PLUGIN_DIR . 'includes/database.php';
require_once SWPL_PLUGIN_DIR . 'includes/protection.php';
require_once SWPL_PLUGIN_DIR . 'includes/rate-limit.php';
require_once SWPL_PLUGIN_DIR . 'admin/admin.php';

// -------------------------------------------------------------------
// ACTIVATION / DEACTIVATION
// -------------------------------------------------------------------
register_activation_hook( __FILE__, 'swpl_activate' );
function swpl_activate() {
    swpl_create_log_table();
    // Set default settings if not exist
    if ( !get_option( SWPL_OPTION ) ) {
        update_option( SWPL_OPTION, array(
            'global_password'     => '',
            'cookie_days'         => 1,
            'custom_message'      => 'This content is password protected.',
            'login_label'         => 'Unlock',
            'logout_enabled'      => '1',
            'bypass_roles'        => array( 'administrator' ),
            'rate_limit_enabled'  => '1',
            'rate_limit_attempts' => 5,
            'rate_limit_minutes'  => 15,
        ) );
    }
    if ( !get_option( SWPL_URLS_OPTION ) ) {
        update_option( SWPL_URLS_OPTION, array() );
    }
}

register_deactivation_hook( __FILE__, 'swpl_deactivate' );
function swpl_deactivate() {
    // Flush rewrite rules etc if needed in future
}
