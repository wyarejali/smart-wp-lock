<?php
/**
 * Shared admin UI helpers
 */
if ( ! defined( 'ABSPATH' ) ) {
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
    <header class="swpl-hero">
        <div class="swpl-hero-inner">
            <div class="swpl-hero-wrapper">
                <div class="swpl-logo">
                    <div class="swpl-logo-img">
                        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <rect x="5" y="11" width="14" height="10" stroke="currentColor" stroke-width="1.8"/>
                            <path d="M8 11V7a4 4 0 0 1 8 0v4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                            <circle cx="12" cy="16" r="1.2" fill="currentColor"/>
                        </svg>
                    </div>
                </div>
                <div class="swpl-hero-text">
                    <h1 class="swpl-title">Smart WP Lock</h1>
                    <p class="swpl-subtitle">Password protection for WordPress — by Wyarej Ali</p>
                </div>
            </div>
            <div class="swpl-hero-meta">
                <span class="swpl-version">v<?php echo esc_html( SWPL_VERSION ); ?></span>
            </div>
        </div>

        <nav class="swpl-tab-nav" aria-label="Smart WP Lock sections">
            <?php foreach ( $nav as $label => $url ): ?>
                <a href="<?php echo esc_url( $url ); ?>" class="swpl-tab <?php echo $label === $active_page ? 'swpl-tab--active' : ''; ?>">
                    <?php echo esc_html( $label ); ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </header>
    <main class="swpl-content">
    <?php
}

/**
 * Closes the .swpl-content wrapper opened by swpl_admin_header().
 */
function swpl_admin_footer() {
    echo '</main>';
}
