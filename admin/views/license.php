<?php
    if ( !defined( 'ABSPATH' ) ) {
    exit;
    }

    function swpl_view_license() {
    $license_key = swpl_get_license_key();
    $status      = swpl_get_license_status();
    ?>
    <div class="wrap swpl-wrap">
        <?php swpl_admin_header( 'License' ); ?>

        <div class="swpl-card" style="max-width:600px;">
            <div class="swpl-card-header">
                <span class="swpl-card-icon">🔑</span>
                <div><h2>License Key</h2><p>Enter your license key to receive updates and support.</p></div>
            </div>
            <form id="swpl-license-form" method="post" action="">
                <input class="swpl-input-text" type="text" name="swpl_license_key" value="<?php echo esc_attr( $license_key ); ?>" placeholder="Enter your license key here">
                <button type="button" id="swpl-save-urls" class="swpl-btn-primary" style="margin-top: 20px;">Save License</button>
                <span id="swpl-license-status" style="margin-left:15px; font-weight:bold;"><?php echo esc_html( $status ); ?></span>
            </form>
        </div>
        <?php swpl_admin_footer(); ?>
    </div>
    <?php
    }
