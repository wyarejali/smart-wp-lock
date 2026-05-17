<?php
/**
 * Smart WP Lock — Helpers
 */

if ( !defined( 'ABSPATH' ) ) {
    exit;
}

// -------------------------------------------------------------------
// SETTINGS
// -------------------------------------------------------------------
function swpl_get_settings() {
    $defaults = array(
        'global_password'     => '',
        'cookie_days'         => 1,
        'custom_message'      => 'This content is password protected.',
        'login_label'         => 'Unlock',
        'logout_enabled'      => '1',
        'bypass_roles'        => array( 'administrator' ),
        'rate_limit_enabled'  => '1',
        'rate_limit_attempts' => 5,
        'rate_limit_minutes'  => 15,
    );

    return wp_parse_args( get_option( SWPL_OPTION, array() ), $defaults );
}

function swpl_get_url_configs() {
    $rows = get_option( SWPL_URLS_OPTION, array() );

    return is_array( $rows ) ? $rows : array();
}

// -------------------------------------------------------------------
// URL MATCHING
// -------------------------------------------------------------------

/**
 * Returns the matching URL config row for the current request, or false.
 */
function swpl_get_matching_url_config() {
    $request_path = trim( parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ), '/' );
    $configs      = swpl_get_url_configs();

    foreach ( $configs as $config ) {
        if ( !isset( $config['path'] ) || $config['path'] === '' ) {
            continue;
        }

        // Strip scheme + host if a full URL was entered (e.g. https://example.com/staff/)
        $parsed    = parse_url( $config['path'] );
        $path      = isset( $parsed['path'] ) ? $parsed['path'] : $config['path'];
        $protected = trim( $path, '/' );

        // Home page: user entered "/", "", full domain only, or domain with trailing slash
        if ( $protected === '' ) {
            if ( $request_path === '' ) {
                return $config;
            }

            continue;
        }

        // Normal path: exact match or sub-path
        if ( $request_path === $protected || strpos( $request_path, $protected . '/' ) === 0 ) {
            return $config;
        }

        // WP archive fallback
        if ( is_post_type_archive( $protected ) ) {
            return $config;
        }
    }

    return false;
}

function swpl_is_protected_page() {
    return swpl_get_matching_url_config() !== false;
}

/**
 * Get the effective password for the current page.
 */
function swpl_get_effective_password() {
    $config = swpl_get_matching_url_config();
    $s      = swpl_get_settings();

    if ( $config && !empty( $config['password_type'] ) && $config['password_type'] === 'custom' && !empty( $config['password'] ) ) {
        return $config['password'];
    }

    return $s['global_password'];
}

/**
 * Cookie name scoped to the current URL group so per-URL passwords work independently.
 */
function swpl_get_cookie_name() {
    $config = swpl_get_matching_url_config();
    if ( $config && !empty( $config['password_type'] ) && $config['password_type'] === 'custom' ) {
        return SWPL_COOKIE_NAME . '_' . md5( $config['path'] );
    }

    return SWPL_COOKIE_NAME;
}

function swpl_has_valid_cookie() {
    $password    = swpl_get_effective_password();
    $cookie_name = swpl_get_cookie_name();

    return isset( $_COOKIE[$cookie_name] )
    && $_COOKIE[$cookie_name] === md5( $password . $cookie_name );
}

// -------------------------------------------------------------------
// ROLE BYPASS
// -------------------------------------------------------------------
function swpl_current_user_bypasses() {
    if ( !is_user_logged_in() ) {
        return false;
    }

    $s            = swpl_get_settings();
    $bypass_roles = isset( $s['bypass_roles'] ) ? (array) $s['bypass_roles'] : array( 'administrator' );
    $user         = wp_get_current_user();
    foreach ( $bypass_roles as $role ) {
        if ( in_array( $role, (array) $user->roles, true ) ) {
            return true;
        }

    }

    return false;
}

// -------------------------------------------------------------------
// IP + COUNTRY
// -------------------------------------------------------------------
function swpl_get_ip() {
    foreach ( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR' ) as $key ) {
        if ( !empty( $_SERVER[$key] ) ) {
            $ip = trim( explode( ',', $_SERVER[$key] )[0] );
            if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
                return $ip;
            }

        }
    }

    return '0.0.0.0';
}

function swpl_get_country( $ip ) {
    // Use a free IP geo API — no key needed
    $response = wp_remote_get( 'https://ip-api.com/json/' . $ip . '?fields=country', array( 'timeout' => 3 ) );
    if ( is_wp_error( $response ) ) {
        return 'Unknown';
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    return isset( $body['country'] ) ? sanitize_text_field( $body['country'] ) : 'Unknown';
}

// -------------------------------------------------------------------
// ALL WP ROLES
// -------------------------------------------------------------------
function swpl_get_all_roles() {
    global $wp_roles;
    if ( !isset( $wp_roles ) ) {
        $wp_roles = new WP_Roles();
    }

    return $wp_roles->get_names();
}
