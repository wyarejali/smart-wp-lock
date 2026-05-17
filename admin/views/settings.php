<?php
    if ( !defined( 'ABSPATH' ) ) {
    exit;
    }

    add_action( 'admin_init', function () {
    register_setting( 'swpl_settings_group', SWPL_OPTION, 'swpl_sanitize_settings' );
    } );

    function swpl_sanitize_settings( $input ) {
    return array(
        'global_password'     => isset( $input['global_password'] ) ? sanitize_text_field( $input['global_password'] ) : '',
        'cookie_days'         => isset( $input['cookie_days'] ) ? max( 1, min( 365, absint( $input['cookie_days'] ) ) ) : 1,
        'custom_message'      => isset( $input['custom_message'] ) ? sanitize_text_field( $input['custom_message'] ) : 'This content is password protected.',
        'login_label'         => isset( $input['login_label'] ) ? sanitize_text_field( $input['login_label'] ) : 'Unlock',
        'logout_enabled'      => !empty( $input['logout_enabled'] ) ? '1' : '0',
        'bypass_roles'        => isset( $input['bypass_roles'] ) ? array_map( 'sanitize_key', (array) $input['bypass_roles'] ) : array(),
        'rate_limit_enabled'  => !empty( $input['rate_limit_enabled'] ) ? '1' : '0',
        'rate_limit_attempts' => isset( $input['rate_limit_attempts'] ) ? max( 1, min( 100, absint( $input['rate_limit_attempts'] ) ) ) : 5,
        'rate_limit_minutes'  => isset( $input['rate_limit_minutes'] ) ? max( 1, min( 1440, absint( $input['rate_limit_minutes'] ) ) ) : 15,
        'back_link_enabled'   => !empty( $input['back_link_enabled'] ) ? '1' : '0',
        'back_link_label'     => isset( $input['back_link_label'] ) ? sanitize_text_field( $input['back_link_label'] ) : '← Back to Home',
        'back_link_url'       => isset( $input['back_link_url'] ) ? esc_url_raw( $input['back_link_url'] ) : '',
    );
    }

    function swpl_view_settings() {
    $s            = swpl_get_settings();
    $roles        = swpl_get_all_roles();
    $bypass_roles = isset( $s['bypass_roles'] ) ? (array) $s['bypass_roles'] : array( 'administrator' );
    ?>
    <div class="wrap swpl-wrap">
        <?php swpl_admin_header( 'Settings' ); ?>

        <?php
            // Style WP notices
                settings_errors( 'swpl_settings_group' );
            ?>

        <form method="post" action="options.php">
            <?php settings_fields( 'swpl_settings_group' ); ?>

            <div class="swpl-grid">

                <!-- LEFT -->
                <div class="swpl-col">

                    <!-- Global Password -->
                    <div class="swpl-card">
                        <div class="swpl-card-header">
                            <span class="swpl-card-icon">🔑</span>
                            <div><h2>Global Password</h2><p>Used by all URLs that don't have a custom password.</p></div>
                        </div>
                        <div class="swpl-field">
                            <label>Password</label>
                            <div class="swpl-input-group">
                                <input type="password" id="swpl_global_password"
                                    name="<?php echo SWPL_OPTION; ?>[global_password]"
                                    value="<?php echo esc_attr( $s['global_password'] ); ?>"
                                    class="swpl-input-text" autocomplete="new-password" placeholder="Set a strong password" />
                                <button type="button" class="swpl-show-btn"
                                    onclick="var f=document.getElementById('swpl_global_password');f.type=f.type==='password'?'text':'password';this.textContent=f.type==='password'?'Show':'Hide';">Show</button>
                            </div>
                            <?php if ( empty( $s['global_password'] ) ): ?>
                            <p class="swpl-warning">⚠️ No global password set — URLs using global password are not protected.</p>
                            <?php endif; ?>
                        </div>
                        <div class="swpl-field">
                            <label>Remember Access For</label>
                            <div class="swpl-input-inline">
                                <input type="number" name="<?php echo SWPL_OPTION; ?>[cookie_days]"
                                    value="<?php echo esc_attr( $s['cookie_days'] ); ?>"
                                    min="1" max="365" class="swpl-input-text swpl-input-short" />
                                <span>day(s)</span>
                            </div>
                            <p class="swpl-desc">How long before a visitor must re-enter the password. (1–365)</p>
                        </div>
                    </div>

                    <!-- Lock Screen Text -->
                    <div class="swpl-card">
                        <div class="swpl-card-header">
                            <span class="swpl-card-icon">✏️</span>
                            <div><h2>Lock Screen Text</h2><p>What visitors see on the lock screen.</p></div>
                        </div>
                        <div class="swpl-field">
                            <label>Message</label>
                            <input type="text" name="<?php echo SWPL_OPTION; ?>[custom_message]"
                                value="<?php echo esc_attr( $s['custom_message'] ); ?>"
                                class="swpl-input-text" placeholder="This content is password protected." />
                        </div>
                        <div class="swpl-field">
                            <label>Button Label</label>
                            <input type="text" name="<?php echo SWPL_OPTION; ?>[login_label]"
                                value="<?php echo esc_attr( $s['login_label'] ); ?>"
                                class="swpl-input-text" placeholder="Unlock" />
                        </div>
                        <div class="swpl-field">
                            <label class="swpl-toggle-label">
                                <input type="checkbox" name="<?php echo SWPL_OPTION; ?>[logout_enabled]" value="1" <?php checked( $s['logout_enabled'], '1' ); ?> />
                                <span class="swpl-toggle-switch"></span>
                                Show "Lock this page" link after login
                            </label>
                        </div>
                        <div class="swpl-field">
                            <label class="swpl-toggle-label">
                                <input type="checkbox" name="<?php echo SWPL_OPTION; ?>[back_link_enabled]" value="1" <?php checked( $s['back_link_enabled'] ?? '', '1' ); ?> />
                                <span class="swpl-toggle-switch"></span>
                                Show "Back" link on lock screen
                            </label>
                        </div>
                        <div class="swpl-field">
                            <label>Back Link Label</label>
                            <input type="text" name="<?php echo SWPL_OPTION; ?>[back_link_label]"
                                value="<?php echo esc_attr( $s['back_link_label'] ?? '← Back to Home' ); ?>"
                                class="swpl-input-text" placeholder="← Back to Home" />
                        </div>
                        <div class="swpl-field">
                            <label>Back Link URL</label>
                            <input type="text" name="<?php echo SWPL_OPTION; ?>[back_link_url]"
                                value="<?php echo esc_attr( $s['back_link_url'] ?? '' ); ?>"
                                class="swpl-input-text" placeholder="Leave empty to use home URL" />
                            <p class="swpl-desc">Leave empty to use your site's home URL.</p>
                        </div>
                    </div>

                </div>

                <!-- RIGHT -->
                <div class="swpl-col">

                    <!-- Rate Limiting -->
                    <div class="swpl-card">
                        <div class="swpl-card-header">
                            <span class="swpl-card-icon">🚫</span>
                            <div><h2>Attempt Limit</h2><p>Block IPs after too many failed password attempts.</p></div>
                        </div>
                        <div class="swpl-field">
                            <label class="swpl-toggle-label">
                                <input type="checkbox" name="<?php echo SWPL_OPTION; ?>[rate_limit_enabled]" value="1" <?php checked( $s['rate_limit_enabled'], '1' ); ?> id="swpl_rl_enabled" />
                                <span class="swpl-toggle-switch"></span>
                                Enable rate limiting
                            </label>
                        </div>
                        <div class="swpl-field swpl-rl-options" <?php echo empty( $s['rate_limit_enabled'] ) ? 'style="opacity:.4;pointer-events:none;"' : ''; ?>>
                            <label>Max Attempts Before Lockout</label>
                            <div class="swpl-input-inline">
                                <input type="number" name="<?php echo SWPL_OPTION; ?>[rate_limit_attempts]"
                                    value="<?php echo esc_attr( $s['rate_limit_attempts'] ); ?>"
                                    min="1" max="100" class="swpl-input-text swpl-input-short" />
                                <span>attempt(s)</span>
                            </div>
                        </div>
                        <div class="swpl-field swpl-rl-options" <?php echo empty( $s['rate_limit_enabled'] ) ? 'style="opacity:.4;pointer-events:none;"' : ''; ?>>
                            <label>Lockout Duration</label>
                            <div class="swpl-input-inline">
                                <input type="number" name="<?php echo SWPL_OPTION; ?>[rate_limit_minutes]"
                                    value="<?php echo esc_attr( $s['rate_limit_minutes'] ); ?>"
                                    min="1" max="1440" class="swpl-input-text swpl-input-short" />
                                <span>minute(s)</span>
                            </div>
                            <p class="swpl-desc">How long an IP stays locked out after too many failed attempts.</p>
                        </div>
                    </div>

                    <!-- Role Bypass -->
                    <div class="swpl-card">
                        <div class="swpl-card-header">
                            <span class="swpl-card-icon">👤</span>
                            <div><h2>Role Bypass</h2><p>Logged-in users with these roles skip the password gate entirely.</p></div>
                        </div>
                        <div class="swpl-field">
                            <div class="swpl-role-list">
                                <?php foreach ( $roles as $role_key => $role_name ): ?>
                                <label class="swpl-role-item">
                                    <input type="checkbox"
                                        name="<?php echo SWPL_OPTION; ?>[bypass_roles][]"
                                        value="<?php echo esc_attr( $role_key ); ?>"
                                        <?php checked( in_array( $role_key, $bypass_roles, true ) ); ?>
                                    />
                                    <span><?php echo esc_html( $role_name ); ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <div class="swpl-save-bar">
                <?php submit_button( 'Save Settings', 'primary', 'submit', false ); ?>
            </div>
        </form>
        <?php swpl_admin_footer(); ?>
    </div>
    <?php
    }
