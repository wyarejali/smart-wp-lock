<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function swpl_view_dashboard() {
    $stats     = swpl_get_stats();
    $s         = swpl_get_settings();
    $url_count = count( swpl_get_url_configs() );
    $has_pw    = ! empty( $s['global_password'] );
    ?>
    <div class="wrap swpl-wrap">
        <?php swpl_admin_header( 'Dashboard' ); ?>

        <!-- Stat Cards -->
        <div class="swpl-stat-grid">
            <div class="swpl-stat-card swpl-stat--green">
                <div class="swpl-stat-number"><?php echo $stats['unlocks_today']; ?></div>
                <div class="swpl-stat-label">Unlocks Today</div>
            </div>
            <div class="swpl-stat-card swpl-stat--red">
                <div class="swpl-stat-number"><?php echo $stats['blocked_today']; ?></div>
                <div class="swpl-stat-label">Blocked Today</div>
            </div>
            <div class="swpl-stat-card swpl-stat--blue">
                <div class="swpl-stat-number"><?php echo $url_count; ?></div>
                <div class="swpl-stat-label">Protected URLs</div>
            </div>
            <div class="swpl-stat-card swpl-stat--purple">
                <div class="swpl-stat-number"><?php echo $stats['total_unlocks']; ?></div>
                <div class="swpl-stat-label">Total Unlocks</div>
            </div>
            <div class="swpl-stat-card swpl-stat--gray">
                <div class="swpl-stat-number"><?php echo $stats['unique_ips']; ?></div>
                <div class="swpl-stat-label">Unique Visitors</div>
            </div>
        </div>

        <div class="swpl-grid">
            <!-- Recent Activity -->
            <div class="swpl-card" style="grid-column: span 2;">
                <div class="swpl-card-header">
                    <span class="swpl-card-icon">📋</span>
                    <div><h2>Recent Activity</h2><p>Last 5 access events across all protected URLs.</p></div>
                    <a href="<?php echo admin_url( 'admin.php?page=swpl-access-log' ); ?>" class="swpl-btn-link" style="margin-left:auto;">View all →</a>
                </div>
                <?php if ( empty( $stats['recent'] ) ) : ?>
                    <p class="swpl-empty">No activity yet. Activity will appear here once visitors access your protected pages.</p>
                <?php else : ?>
                <table class="swpl-table">
                    <thead><tr>
                        <th>Event</th><th>URL</th><th>IP Address</th><th>Country</th><th>Time</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ( $stats['recent'] as $row ) :
                        $is_unlock = $row->event_type === 'unlock';
                    ?>
                    <tr>
                        <td><span class="swpl-badge <?php echo $is_unlock ? 'swpl-badge--green' : 'swpl-badge--red'; ?>"><?php echo $is_unlock ? '✓ Unlock' : '✕ Blocked'; ?></span></td>
                        <td><code><?php echo esc_html( $row->url ); ?></code></td>
                        <td><?php echo esc_html( $row->ip ); ?></td>
                        <td><?php echo esc_html( $row->country ); ?></td>
                        <td><?php echo esc_html( human_time_diff( strtotime( $row->unlocked_at ), current_time( 'timestamp' ) ) ) . ' ago'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>

            <!-- Quick Status -->
            <div class="swpl-card">
                <div class="swpl-card-header">
                    <span class="swpl-card-icon">⚡</span>
                    <div><h2>Quick Status</h2></div>
                </div>
                <ul class="swpl-status-list">
                    <li>
                        <span>Global Password</span>
                        <span class="swpl-badge <?php echo $has_pw ? 'swpl-badge--green' : 'swpl-badge--red'; ?>"><?php echo $has_pw ? '✓ Set' : '✕ Not set'; ?></span>
                    </li>
                    <li>
                        <span>Rate Limiting</span>
                        <span class="swpl-badge <?php echo ! empty( $s['rate_limit_enabled'] ) ? 'swpl-badge--green' : 'swpl-badge--gray'; ?>"><?php echo ! empty( $s['rate_limit_enabled'] ) ? '✓ On' : '○ Off'; ?></span>
                    </li>
                    <li>
                        <span>Protected URLs</span>
                        <span class="swpl-badge swpl-badge--blue"><?php echo $url_count; ?> URL<?php echo $url_count !== 1 ? 's' : ''; ?></span>
                    </li>
                    <li>
                        <span>Cookie Duration</span>
                        <span><?php echo (int) $s['cookie_days']; ?> day<?php echo $s['cookie_days'] != 1 ? 's' : ''; ?></span>
                    </li>
                    <li>
                        <span>Role Bypass</span>
                        <span><?php
                            $roles = ! empty( $s['bypass_roles'] ) ? (array) $s['bypass_roles'] : array();
                            echo ! empty( $roles ) ? implode( ', ', array_map( 'ucfirst', $roles ) ) : 'None';
                        ?></span>
                    </li>
                </ul>
                <a href="<?php echo admin_url( 'admin.php?page=swpl-settings' ); ?>" class="swpl-btn-outline" style="margin-top:16px;display:inline-block;">Go to Settings →</a>
            </div>

            <!-- Quick Links -->
            <div class="swpl-card">
                <div class="swpl-card-header">
                    <span class="swpl-card-icon">🔗</span>
                    <div><h2>Quick Links</h2></div>
                </div>
                <ul class="swpl-status-list">
                    <?php
                    $configs = swpl_get_url_configs();
                    if ( empty( $configs ) ) : ?>
                        <li><span class="swpl-empty">No URLs configured yet.</span></li>
                    <?php else :
                        foreach ( $configs as $cfg ) :
                            $url = home_url( $cfg['path'] );
                    ?>
                    <li>
                        <a href="<?php echo esc_url( $url ); ?>" target="_blank" style="font-family:monospace;font-size:12px;"><?php echo esc_html( $cfg['path'] ); ?></a>
                        <span class="swpl-badge <?php echo $cfg['password_type'] === 'custom' ? 'swpl-badge--purple' : 'swpl-badge--gray'; ?>">
                            <?php echo $cfg['password_type'] === 'custom' ? 'Custom PW' : 'Global PW'; ?>
                        </span>
                    </li>
                    <?php endforeach; endif; ?>
                </ul>
                <a href="<?php echo admin_url( 'admin.php?page=swpl-url-manager' ); ?>" class="swpl-btn-outline" style="margin-top:16px;display:inline-block;">Manage URLs →</a>
            </div>
        </div>
        <?php swpl_admin_footer(); ?>
    </div>
    <?php
}
