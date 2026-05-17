<?php
    /**
 * Smart WP Lock — Admin Bootstrap
 * Registers menus, loads sub-pages, enqueues assets, handles AJAX.
 */

    if ( !defined( 'ABSPATH' ) ) {
    exit;
    }

    require_once SWPL_PLUGIN_DIR . 'admin/views/header.php';
    require_once SWPL_PLUGIN_DIR . 'admin/views/dashboard.php';
    require_once SWPL_PLUGIN_DIR . 'admin/views/url-manager.php';
    require_once SWPL_PLUGIN_DIR . 'admin/views/settings.php';
    require_once SWPL_PLUGIN_DIR . 'admin/views/access-log.php';

    // -------------------------------------------------------------------
    // REGISTER TOP-LEVEL MENU
    // -------------------------------------------------------------------
    add_action( 'admin_menu', function () {

    // SVG lock icon as base64 for the menu
    $icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="5" y="11" width="14" height="10" rx="2" fill="white" fill-opacity="0.8"/><path d="M8 11V7a4 4 0 0 1 8 0v4" stroke="white" stroke-width="2" stroke-linecap="round"/><circle cx="12" cy="16" r="1.2" fill="#1a1a2e"/></svg>' );

    add_menu_page(
        'Smart WP Lock',
        'Smart WP Lock',
        'manage_options',
        'smart-wp-lock',
        'swpl_view_dashboard',
        $icon,
        80
    );

    add_submenu_page( 'smart-wp-lock', 'Dashboard', 'Dashboard', 'manage_options', 'smart-wp-lock', 'swpl_view_dashboard' );
    add_submenu_page( 'smart-wp-lock', 'URL Manager', 'URL Manager', 'manage_options', 'swpl-url-manager', 'swpl_view_url_manager' );
    add_submenu_page( 'smart-wp-lock', 'Access Manager', 'Access Manager', 'manage_options', 'swpl-access-log', 'swpl_view_access_log' );
    add_submenu_page( 'smart-wp-lock', 'Settings', 'Settings', 'manage_options', 'swpl-settings', 'swpl_view_settings' );
    } );

    // -------------------------------------------------------------------
    // ENQUEUE ADMIN ASSETS
    // -------------------------------------------------------------------
    add_action( 'admin_enqueue_scripts', function ( $hook ) {
    $swpl_pages = array(
        'toplevel_page_smart-wp-lock',
        'smart-wp-lock_page_swpl-url-manager',
        'smart-wp-lock_page_swpl-access-log',
        'smart-wp-lock_page_swpl-settings',
    );
    if ( !in_array( $hook, $swpl_pages, true ) ) {
        return;
    }

    wp_enqueue_style( 'swpl-admin', SWPL_PLUGIN_URL . 'assets/css/admin.css', array(), SWPL_VERSION );
    wp_enqueue_script( 'swpl-admin', SWPL_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery' ), SWPL_VERSION, true );
    wp_localize_script( 'swpl-admin', 'swplAdmin', array(
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'swpl_admin_nonce' ),
        'confirm' => array(
            'clearLog'  => 'Are you sure you want to clear all log entries? This cannot be undone.',
            'removeUrl' => 'Remove this URL from protection?',
        ),
    ) );
    } );

    // -------------------------------------------------------------------
    // HIDE ALL OTHER PLUGIN NOTICES ON OUR PAGES
    // remove_all_actions is the only reliable way — CSS cannot catch
    // notices injected at various hook priorities by other plugins.
    // -------------------------------------------------------------------
    add_action( 'current_screen', function () {
    $screen = get_current_screen();
    if ( !$screen ) {
        return;
    }

    $swpl_ids = array(
        'toplevel_page_smart-wp-lock',
        'smart-wp-lock_page_swpl-url-manager',
        'smart-wp-lock_page_swpl-access-log',
        'smart-wp-lock_page_swpl-settings',
    );

    if ( !in_array( $screen->id, $swpl_ids, true ) ) {
        return;
    }

    remove_all_actions( 'admin_notices' );
    remove_all_actions( 'all_admin_notices' );
    remove_all_actions( 'network_admin_notices' );
    } );

    // -------------------------------------------------------------------
    // DASHBOARD WIDGET
    // -------------------------------------------------------------------
    add_action( 'wp_dashboard_setup', function () {
    wp_add_dashboard_widget( 'swpl_dashboard_widget', '🔒 Smart WP Lock', 'swpl_dashboard_widget_render' );
    } );

    function swpl_dashboard_widget_render() {
    $stats     = swpl_get_stats();
    $url_count = count( swpl_get_url_configs() );
    ?>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
        <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:12px;text-align:center;">
            <div style="font-size:22px;font-weight:700;color:#15803d;"><?php echo $stats['unlocks_today']; ?></div>
            <div style="font-size:11px;color:#166534;">Unlocks Today</div>
        </div>
        <div style="background:#fff1f2;border:1px solid #fecdd3;border-radius:8px;padding:12px;text-align:center;">
            <div style="font-size:22px;font-weight:700;color:#be123c;"><?php echo $stats['blocked_today']; ?></div>
            <div style="font-size:11px;color:#9f1239;">Blocked Today</div>
        </div>
        <div style="background:#f8f9ff;border:1px solid #e0e7ff;border-radius:8px;padding:12px;text-align:center;">
            <div style="font-size:22px;font-weight:700;color:#4f46e5;"><?php echo $url_count; ?></div>
            <div style="font-size:11px;color:#3730a3;">Protected URLs</div>
        </div>
        <div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:12px;text-align:center;">
            <div style="font-size:22px;font-weight:700;color:#374151;"><?php echo $stats['total_unlocks']; ?></div>
            <div style="font-size:11px;color:#6b7280;">Total Unlocks</div>
        </div>
    </div>
    <?php if ( !empty( $stats['recent'] ) ): ?>
    <p style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#9ca3af;margin:0 0 8px;">Recent Activity</p>
    <ul style="margin:0;padding:0;list-style:none;">
        <?php foreach ( $stats['recent'] as $row ):
                    $icon = $row->event_type === 'unlock' ? '✅' : '🚫';
            ?>
        <li style="display:flex;gap:8px;align-items:center;padding:5px 0;border-bottom:1px solid #f3f4f6;font-size:12px;">
            <span><?php echo $icon; ?></span>
            <span style="flex:1;color:#374151;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo esc_html( $row->url ); ?></span>
            <span style="color:#9ca3af;white-space:nowrap;"><?php echo esc_html( $row->ip ); ?></span>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <p style="margin:12px 0 0;"><a href="<?php echo admin_url( 'admin.php?page=smart-wp-lock' ); ?>" style="font-size:12px;">View full dashboard →</a></p>
    <?php
        }

        // -------------------------------------------------------------------
        // AJAX: SAVE URLs
        // -------------------------------------------------------------------
        add_action( 'wp_ajax_swpl_save_urls', function () {
            check_ajax_referer( 'swpl_admin_nonce', 'nonce' );
            if ( !current_user_can( 'manage_options' ) ) {
                wp_die( 'Unauthorized', 403 );
            }

            $raw   = isset( $_POST['urls'] ) ? $_POST['urls'] : array();
            $clean = array();

            foreach ( $raw as $item ) {
                $raw_path = sanitize_text_field( $item['path'] ?? '' );
                $raw_path = trim( $raw_path );
                if ( $raw_path === '' ) {
                    continue;
                }

                // If a full URL was entered (e.g. https://example.com or https://example.com/staff/)
                // extract just the path portion. A bare "/" or empty means home page.
                if ( preg_match( '#^https?://#i', $raw_path ) ) {
                    $parsed   = parse_url( $raw_path );
                    $raw_path = isset( $parsed['path'] ) ? $parsed['path'] : '/';
                }

                // Normalise: always store with leading+trailing slash e.g. "/staff/"
                // Home page stored as "/"
                $path = '/' . trim( $raw_path, '/' );
                if ( $path !== '/' ) {
                    $path .= '/';
                }

                $type     = isset( $item['password_type'] ) && $item['password_type'] === 'custom' ? 'custom' : 'global';
                $password = ( $type === 'custom' ) ? sanitize_text_field( $item['password'] ?? '' ) : '';

                $clean[] = array(
                    'path'          => $path,
                    'password_type' => $type,
                    'password'      => $password,
                );
            }

            update_option( SWPL_URLS_OPTION, $clean );
            wp_send_json_success( array( 'count' => count( $clean ) ) );
        } );

        // -------------------------------------------------------------------
        // AJAX: SAVE SETTINGS
        // -------------------------------------------------------------------
        add_action( 'wp_ajax_swpl_save_settings', function () {
            check_ajax_referer( 'swpl_admin_nonce', 'nonce' );
            if ( !current_user_can( 'manage_options' ) ) {
                wp_die( 'Unauthorized', 403 );
            }

            $input = isset( $_POST[ SWPL_OPTION ] ) ? wp_unslash( (array) $_POST[ SWPL_OPTION ] ) : array();
            $clean = swpl_sanitize_settings( $input );
            update_option( SWPL_OPTION, $clean );
            wp_send_json_success();
        } );

        // -------------------------------------------------------------------
        // AJAX: CLEAR LOG
        // -------------------------------------------------------------------
        add_action( 'wp_ajax_swpl_clear_log', function () {
            check_ajax_referer( 'swpl_admin_nonce', 'nonce' );
            if ( !current_user_can( 'manage_options' ) ) {
                wp_die( 'Unauthorized', 403 );
            }

            swpl_clear_log();
            wp_send_json_success();
        } );

        // -------------------------------------------------------------------
        // EXPORT LOG CSV (direct download)
        // -------------------------------------------------------------------
        add_action( 'admin_init', function () {
            if ( !isset( $_GET['swpl_export_log'] ) ) {
                return;
            }

            if ( !current_user_can( 'manage_options' ) ) {
                wp_die( 'Unauthorized' );
            }

            check_admin_referer( 'swpl_export_log' );

            $csv = swpl_export_log_csv();
            header( 'Content-Type: text/csv' );
            header( 'Content-Disposition: attachment; filename="smart-wp-lock-log-' . date( 'Y-m-d' ) . '.csv"' );
            header( 'Pragma: no-cache' );
            echo $csv;
        exit;
    } );