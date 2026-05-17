<?php
    /**
 * Shared admin UI helpers
 */
    if ( !defined( 'ABSPATH' ) ) {
    exit;
    }

    function swpl_admin_header( $active_page = '' ) {
    $nav = array(
        'Dashboard'      => admin_url( 'admin.php?page=smart-wp-lock' ),
        'URL Manager'    => admin_url( 'admin.php?page=swpl-url-manager' ),
        'Access Manager' => admin_url( 'admin.php?page=swpl-access-log' ),
        'Settings'       => admin_url( 'admin.php?page=swpl-settings' ),
    );
    ?>
    <div class="swpl-header">
        <div class="swpl-header-icon">
            <svg viewBox="0 0 24 24" fill="none">
                <rect x="5" y="11" width="14" height="10" rx="2" stroke="currentColor" stroke-width="1.8"/>
                <path d="M8 11V7a4 4 0 0 1 8 0v4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                <circle cx="12" cy="16" r="1.2" fill="currentColor"/>
            </svg>
        </div>
        <div>
            <h1>Smart WP Lock <span class="swpl-version">v<?php echo SWPL_VERSION; ?></span></h1>
            <p>Password protection for WordPress — by Wyarej Ali</p>
        </div>
    </div>
    <nav class="swpl-tab-nav">
        <?php foreach ( $nav as $label => $url ): ?>
        <a href="<?php echo esc_url( $url ); ?>" class="swpl-tab <?php echo $label === $active_page ? 'swpl-tab--active' : ''; ?>">
            <?php echo esc_html( $label ); ?>
        </a>
        <?php endforeach; ?>
    </nav>
    <?php
    }
