<?php
/**
 * Smart WP Lock — Rate Limiting
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function swpl_rate_limit_key() {
    return 'swpl_rl_' . md5( swpl_get_ip() );
}

function swpl_is_rate_limited() {
    $s = swpl_get_settings();
    if ( empty( $s['rate_limit_enabled'] ) ) return false;

    $data = get_transient( swpl_rate_limit_key() );
    if ( ! $data ) return false;

    return isset( $data['locked'] ) && $data['locked'];
}

function swpl_get_lockout_remaining() {
    $data = get_transient( swpl_rate_limit_key() );
    if ( ! $data || empty( $data['locked_until'] ) ) return 0;
    $remaining = $data['locked_until'] - time();
    return max( 0, $remaining );
}

function swpl_record_failed_attempt() {
    $s       = swpl_get_settings();
    if ( empty( $s['rate_limit_enabled'] ) ) return;

    $max_attempts = (int) $s['rate_limit_attempts'];
    $lockout_secs = (int) $s['rate_limit_minutes'] * 60;
    $key          = swpl_rate_limit_key();
    $data         = get_transient( $key );

    if ( ! $data ) {
        $data = array( 'attempts' => 0, 'locked' => false, 'locked_until' => 0 );
    }

    $data['attempts']++;

    if ( $data['attempts'] >= $max_attempts ) {
        $data['locked']       = true;
        $data['locked_until'] = time() + $lockout_secs;
        set_transient( $key, $data, $lockout_secs );

        // Log the block event
        $request_uri = isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '/';
        swpl_log_event( $request_uri, 'blocked' );
    } else {
        set_transient( $key, $data, $lockout_secs );
    }
}

function swpl_reset_rate_limit() {
    delete_transient( swpl_rate_limit_key() );
}

function swpl_get_failed_attempts() {
    $data = get_transient( swpl_rate_limit_key() );
    return $data ? (int) $data['attempts'] : 0;
}
