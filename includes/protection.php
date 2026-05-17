<?php
    /**
 * Smart WP Lock - Protection
 */

    if ( !defined( 'ABSPATH' ) ) {
    exit;
    }

    // -------------------------------------------------------------------
    // HANDLE FORM SUBMISSION
    // -------------------------------------------------------------------
    add_action( 'init', function () {
    if ( !isset( $_POST['swpl_password'] ) ) {
        return;
    }

    $request_path = trim( parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ), '/' );
    $configs      = swpl_get_url_configs();
    $on_protected = false;

    foreach ( $configs as $config ) {
        if ( !isset( $config['path'] ) || $config['path'] === '' ) {
            continue;
        }

        $parsed = parse_url( $config['path'] );
        $path   = isset( $parsed['path'] ) ? $parsed['path'] : $config['path'];
        $p      = trim( $path, '/' );

        // Home page match
        if ( $p === '' ) {
            if ( $request_path === '' ) {$on_protected = true;break;}
            continue;
        }

        if ( $request_path === $p || strpos( $request_path, $p . '/' ) === 0 ) {
            $on_protected = true;
            break;
        }
    }

    if ( !$on_protected ) {
        return;
    }

    if ( swpl_is_rate_limited() ) {
        wp_safe_redirect( esc_url_raw( $_SERVER['REQUEST_URI'] ) );
        exit;
    }

    $password    = swpl_get_effective_password();
    $cookie_name = swpl_get_cookie_name();
    $s           = swpl_get_settings();

    if ( !empty( $password ) && wp_unslash( $_POST['swpl_password'] ) === $password ) {
        $expires = time() + ( absint( $s['cookie_days'] ) * DAY_IN_SECONDS );
        setcookie( $cookie_name, md5( $password . $cookie_name ), $expires, COOKIEPATH, COOKIE_DOMAIN );
        swpl_reset_rate_limit();
        swpl_log_event( $_SERVER['REQUEST_URI'], 'unlock' );
        wp_safe_redirect( esc_url_raw( $_SERVER['REQUEST_URI'] ) );
        exit;
    }

    swpl_record_failed_attempt();
    set_transient( 'swpl_error_' . md5( swpl_get_ip() ), 1, 60 );
    wp_safe_redirect( esc_url_raw( $_SERVER['REQUEST_URI'] ) );
    exit;
    } );

    // -------------------------------------------------------------------
    // HANDLE LOGOUT
    // -------------------------------------------------------------------
    add_action( 'init', function () {
    if ( !isset( $_GET['swpl_logout'] ) ) {
        return;
    }

    foreach ( $_COOKIE as $key => $val ) {
        if ( strpos( $key, SWPL_COOKIE_NAME ) === 0 ) {
            setcookie( $key, '', time() - 3600, COOKIEPATH, COOKIE_DOMAIN );
        }
    }
    wp_safe_redirect( esc_url_raw( remove_query_arg( 'swpl_logout' ) ) );
    exit;
    } );

    // -------------------------------------------------------------------
    // ADMIN BAR — "Lock this page" + Protected indicator
    // -------------------------------------------------------------------
    add_action( 'admin_bar_menu', function ( $wp_admin_bar ) {
    if ( is_admin() ) {
        return;
    }

    if ( !swpl_is_protected_page() ) {
        return;
    }

    // Always show the Protected indicator
    $wp_admin_bar->add_node( array(
        'id'    => 'swpl-indicator',
        'title' => '&#128274; Protected',
        'href'  => admin_url( 'admin.php?page=smart-wp-lock' ),
        'meta'  => array( 'title' => 'This page is managed by Smart WP Lock' ),
    ) );

    // Show "Lock this page" only when authenticated and setting is on
    $s = swpl_get_settings();
    if ( !empty( $s['logout_enabled'] ) && swpl_has_valid_cookie() ) {
        $wp_admin_bar->add_node( array(
            'id'     => 'swpl-lock-page',
            'parent' => 'swpl-indicator',
            'title'  => '&#128274; Lock this page',
            'href'   => esc_url( add_query_arg( 'swpl_logout', '1' ) ),
        ) );
    }
    }, 100 );

    // -------------------------------------------------------------------
    // TEMPLATE REDIRECT — render lock screen or pass through
    // -------------------------------------------------------------------
    add_action( 'template_redirect', function () {
    if ( !swpl_is_protected_page() ) {
        return;
    }

    // Role bypass — show page normally, no lock
    if ( swpl_current_user_bypasses() ) {
        return;
    }

    // No password set — show admin notice in content only
    $password = swpl_get_effective_password();
    if ( empty( $password ) ) {
        if ( current_user_can( 'manage_options' ) ) {
            add_filter( 'the_content', function () {
                return '<div class="swpl-admin-notice">&#9888;&#65039; <strong>Smart WP Lock:</strong> No password set. <a href="' . esc_url( admin_url( 'admin.php?page=swpl-settings' ) ) . '">Configure it here &rarr;</a></div>';
            } );
        }

        return;
    }

    // Already authenticated — show page normally
    if ( swpl_has_valid_cookie() ) {
        return;
    }

    // NOT authenticated — render our own full standalone lock page
    swpl_render_lock_page();
    exit;
    }, 1 );

    // -------------------------------------------------------------------
    // FULL PAGE LOCK RENDERER
    // Outputs a complete standalone HTML page — no theme involved.
    // wp_head() loads theme styles so the admin bar still works correctly.
    // -------------------------------------------------------------------
    function swpl_render_lock_page() {
    $s         = swpl_get_settings();
    $site_name = get_bloginfo( 'name' );
    $css_url   = SWPL_PLUGIN_URL . 'assets/css/lock-screen.css';
    $js_url    = SWPL_PLUGIN_URL . 'assets/js/lock-screen.js';
    $action    = esc_url( $_SERVER['REQUEST_URI'] );
    $message   = esc_html( $s['custom_message'] );
    $btn_label = esc_html( $s['login_label'] );

    // Error / rate limit
    $is_limited = swpl_is_rate_limited();
    $has_error  = (bool) get_transient( 'swpl_error_' . md5( swpl_get_ip() ) );
    if ( $has_error ) {
        delete_transient( 'swpl_error_' . md5( swpl_get_ip() ) );
    }

    if ( $is_limited ) {
        $mins       = ceil( swpl_get_lockout_remaining() / 60 );
        $error_html = '<p class="swpl-error swpl-error--locked">&#128683; Too many failed attempts. Try again in ' . $mins . ' minute' . ( $mins !== 1 ? 's' : '' ) . '.</p>';
    } elseif ( $has_error ) {
        $attempts    = swpl_get_failed_attempts();
        $remaining_a = max( 0, (int) $s['rate_limit_attempts'] - $attempts );
        $hint        = ( !empty( $s['rate_limit_enabled'] ) && $remaining_a > 0 ) ? ' ' . $remaining_a . ' attempt' . ( $remaining_a !== 1 ? 's' : '' ) . ' remaining.' : '';
        $error_html  = '<p class="swpl-error">Incorrect password.' . $hint . '</p>';
    } else {
        $error_html = '';
    }

    // Form
    $form = $is_limited ? '' : '
        <form class="swpl-form" method="post" action="' . $action . '">
            <div class="swpl-input-wrap">
                <input class="swpl-input" type="password" name="swpl_password" id="swpl_password_field"
                    placeholder="Enter password" autocomplete="current-password" required />
                <button type="button" class="swpl-toggle" data-target="swpl_password_field" aria-label="Show password">
                    <svg class="swpl-eye-show" viewBox="0 0 24 24" fill="none"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/></svg>
                    <svg class="swpl-eye-hide" viewBox="0 0 24 24" fill="none" style="display:none"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><line x1="1" y1="1" x2="23" y2="23" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                </button>
            </div>
            <button class="swpl-btn" type="submit">' . $btn_label . '</button>
        </form>';

    // Back link
    $back_link = '';
    if ( !empty( $s['back_link_enabled'] ) ) {
        $back_url   = !empty( $s['back_link_url'] ) ? esc_url( $s['back_link_url'] ) : esc_url( home_url( '/' ) );
        $back_label = !empty( $s['back_link_label'] ) ? esc_html( $s['back_link_label'] ) : '&larr; Back to Home';
        $back_link  = '<a class="swpl-back-link" href="' . $back_url . '">' . $back_label . '</a>';
    }

    // Render full standalone page
    status_header( 200 );
    nocache_headers();
    ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo esc_html( $site_name ); ?> &mdash; Protected</title>
    <link rel="stylesheet" href="<?php echo esc_url( $css_url ); ?>?ver=<?php echo SWPL_VERSION; ?>">
    <?php wp_head(); // needed for admin bar ?>
</head>
<body class="swpl-fullpage">
    <?php wp_body_open(); ?>

    <div class="swpl-fullpage-wrap">
        <div class="swpl-lock-card">
            <div class="swpl-lock-icon">
                <svg viewBox="0 0 24 24" fill="none">
                    <rect x="5" y="11" width="14" height="10" rx="2" stroke="currentColor" stroke-width="1.8"/>
                    <path d="M8 11V7a4 4 0 0 1 8 0v4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    <circle cx="12" cy="16" r="1.2" fill="currentColor"/>
                </svg>
            </div>
            <h2 class="swpl-lock-title">Protected Content</h2>
            <p class="swpl-lock-message"><?php echo $message; ?></p>
            <?php echo $error_html . $form . $back_link; ?>
        </div>
    </div>

    <script src="<?php echo esc_url( $js_url ); ?>?ver=<?php echo SWPL_VERSION; ?>"></script>
    <?php wp_footer(); // needed for admin bar JS ?>
</body>
</html>
    <?php
    }
