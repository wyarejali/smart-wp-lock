<?php
    if ( !defined( 'ABSPATH' ) ) {
    exit;
    }

    function swpl_view_url_manager() {
    $configs = swpl_get_url_configs();
    ?>
    <div class="wrap swpl-wrap">
        <?php swpl_admin_header( 'URL Manager' ); ?>

        <div class="swpl-card">
            <div class="swpl-card-header">
                <span class="swpl-card-icon">🔗</span>
                <div>
                    <h2>Protected URLs</h2>
                    <p>Add URLs to protect. Each URL can use the global password or its own custom password.</p>
                </div>

            </div>

            <div id="swpl-url-table-wrap">
                <table class="swpl-table swpl-url-table" id="swpl-url-table">
                    <thead>
                        <tr>
                            <th style="width:35%">URL Path</th>
                            <th style="width:20%">Password Type</th>
                            <th style="width:30%">Custom Password</th>
                            <th style="width:15%">Action</th>
                        </tr>
                    </thead>
                    <tbody id="swpl-url-rows">
                        <?php if ( empty( $configs ) ): ?>
                        <tr id="swpl-empty-row">
                            <td colspan="4" class="swpl-empty">No URLs added yet. Click "+ Add URL" to get started.</td>
                        </tr>
                        <?php else:
                                    foreach ( $configs as $i => $cfg ):
                                        $is_custom = $cfg['password_type'] === 'custom';
                            ?>
                        <tr class="swpl-url-row" data-index="<?php echo $i; ?>">
                            <td>
                                <input type="text" class="swpl-input-text swpl-url-path" value="<?php echo esc_attr( $cfg['path'] ); ?>" placeholder="/staff/" />
                            </td>
                            <td>
                                <select class="swpl-input-text swpl-pw-type">
                                    <option value="global" <?php selected( !$is_custom ); ?>>Global Password</option>
                                    <option value="custom" <?php selected( $is_custom ); ?>>Custom Password</option>
                                </select>
                            </td>
                            <td>
                                <input type="text" class="swpl-input-text swpl-custom-pw"
                                    value="<?php echo esc_attr( $cfg['password'] ?? '' ); ?>"
                                    placeholder="Enter custom password"
                                    style="<?php echo $is_custom ? '' : 'display:none;'; ?>" />
                                <?php if ( !$is_custom ): ?>
                                <span class="swpl-global-pw-note">Uses global password</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;align-items:center;">
                                    <a href="<?php echo esc_url( home_url( $cfg['path'] ) ); ?>" target="_blank" class="swpl-btn-icon" title="Preview">↗</a>
                                    <button type="button" class="swpl-btn-icon swpl-btn-icon--danger swpl-remove-row" title="Remove">✕</button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach;endif; ?>
                    </tbody>
                </table>
            </div>
            <button type="button" id="swpl-add-row" class="swpl-btn-primary swpl-btn-add" style="margin-left:auto;">+ Add URL</button>
        </div>
        <div class="swpl-url-actions">
            <button type="button" id="swpl-save-urls" class="swpl-btn-primary">Save Changes</button>
            <span id="swpl-save-status" class="swpl-save-status"></span>
        </div>

        <!-- Row template (hidden) -->
        <script type="text/html" id="swpl-row-template">
            <tr class="swpl-url-row">
                <td><input type="text" class="swpl-input-text swpl-url-path" value="" placeholder="/your-page/" /></td>
                <td>
                    <select class="swpl-input-text swpl-pw-type">
                        <option value="global">Global Password</option>
                        <option value="custom">Custom Password</option>
                    </select>
                </td>
                <td>
                    <input type="text" class="swpl-input-text swpl-custom-pw" value="" placeholder="Enter custom password" style="display:none;" />
                    <span class="swpl-global-pw-note">Uses global password</span>
                </td>
                <td>
                    <div style="display:flex;gap:6px;align-items:center;">
                        <button type="button" class="swpl-btn-icon swpl-btn-icon--danger swpl-remove-row" title="Remove">✕</button>
                    </div>
                </td>
            </tr>
        </script>
        <?php swpl_admin_footer(); ?>
    </div>
    <?php
    }
