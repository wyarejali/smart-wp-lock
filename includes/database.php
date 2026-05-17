<?php
/**
 * Smart WP Lock — Database
 * Handles custom table creation and access log CRUD.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function swpl_create_log_table() {
    global $wpdb;
    $table   = $wpdb->prefix . 'swpl_access_log';
    $charset = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE IF NOT EXISTS {$table} (
        id          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        url         VARCHAR(500)        NOT NULL DEFAULT '',
        ip          VARCHAR(100)        NOT NULL DEFAULT '',
        country     VARCHAR(100)        NOT NULL DEFAULT '',
        user_agent  TEXT                NOT NULL,
        event_type  VARCHAR(20)         NOT NULL DEFAULT 'unlock',
        unlocked_at DATETIME            NOT NULL DEFAULT '0000-00-00 00:00:00',
        PRIMARY KEY (id),
        KEY url (url(191)),
        KEY ip (ip(100)),
        KEY event_type (event_type),
        KEY unlocked_at (unlocked_at)
    ) {$charset};";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql );
    update_option( 'swpl_db_version', SWPL_DB_VERSION );
}

/**
 * Log an access event.
 */
function swpl_log_event( $url, $event_type = 'unlock' ) {
    global $wpdb;

    $ip      = swpl_get_ip();
    $country = swpl_get_country( $ip );
    $ua      = isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( $_SERVER['HTTP_USER_AGENT'], 0, 500 ) : '';

    $wpdb->insert(
        $wpdb->prefix . 'swpl_access_log',
        array(
            'url'         => $url,
            'ip'          => $ip,
            'country'     => $country,
            'user_agent'  => $ua,
            'event_type'  => $event_type,
            'unlocked_at' => current_time( 'mysql' ),
        ),
        array( '%s', '%s', '%s', '%s', '%s', '%s' )
    );

    // Keep max 1000 rows — purge oldest beyond that
    $count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}swpl_access_log" );
    if ( $count > 1000 ) {
        $wpdb->query(
            "DELETE FROM {$wpdb->prefix}swpl_access_log ORDER BY id ASC LIMIT " . ( $count - 1000 )
        );
    }
}

/**
 * Get log entries with optional filters.
 */
function swpl_get_log( $args = array() ) {
    global $wpdb;
    $defaults = array(
        'per_page'   => 25,
        'page'       => 1,
        'event_type' => '',
        'url'        => '',
    );
    $args   = wp_parse_args( $args, $defaults );
    $offset = ( $args['page'] - 1 ) * $args['per_page'];
    $where  = array( '1=1' );
    $values = array();

    if ( ! empty( $args['event_type'] ) ) {
        $where[]  = 'event_type = %s';
        $values[] = $args['event_type'];
    }
    if ( ! empty( $args['url'] ) ) {
        $where[]  = 'url LIKE %s';
        $values[] = '%' . $wpdb->esc_like( $args['url'] ) . '%';
    }

    $where_sql = implode( ' AND ', $where );
    $values[]  = $args['per_page'];
    $values[]  = $offset;

    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}swpl_access_log WHERE {$where_sql} ORDER BY unlocked_at DESC LIMIT %d OFFSET %d",
            $values
        )
    );

    $total = (int) $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}swpl_access_log WHERE {$where_sql}",
            array_slice( $values, 0, -2 )
        )
    );

    return array( 'rows' => $rows, 'total' => $total );
}

/**
 * Get stats for the dashboard.
 */
function swpl_get_stats() {
    global $wpdb;
    $table = $wpdb->prefix . 'swpl_access_log';
    $today = current_time( 'Y-m-d' );

    return array(
        'total_unlocks'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE event_type='unlock'" ),
        'unlocks_today'    => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE event_type='unlock' AND DATE(unlocked_at)=%s", $today ) ),
        'blocked_today'    => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE event_type='blocked' AND DATE(unlocked_at)=%s", $today ) ),
        'unique_ips'       => (int) $wpdb->get_var( "SELECT COUNT(DISTINCT ip) FROM {$table} WHERE event_type='unlock'" ),
        'recent'           => $wpdb->get_results( "SELECT * FROM {$table} ORDER BY unlocked_at DESC LIMIT 5" ),
    );
}

/**
 * Clear all log entries.
 */
function swpl_clear_log() {
    global $wpdb;
    $wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}swpl_access_log" );
}

/**
 * Export log as CSV string.
 */
function swpl_export_log_csv() {
    global $wpdb;
    $rows = $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}swpl_access_log ORDER BY unlocked_at DESC", ARRAY_A );

    $csv = "ID,URL,IP,Country,User Agent,Event,Date\n";
    foreach ( $rows as $row ) {
        $csv .= implode( ',', array_map( function( $v ) {
            return '"' . str_replace( '"', '""', $v ) . '"';
        }, $row ) ) . "\n";
    }
    return $csv;
}
