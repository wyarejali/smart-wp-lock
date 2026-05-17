<?php
if ( ! defined( 'ABSPATH' ) ) exit;

function swpl_view_access_log() {
    $per_page    = 25;
    $page        = isset( $_GET['log_page'] ) ? max( 1, (int) $_GET['log_page'] ) : 1;
    $filter_type = isset( $_GET['event_type'] ) ? sanitize_text_field( $_GET['event_type'] ) : '';
    $filter_url  = isset( $_GET['filter_url'] )  ? sanitize_text_field( $_GET['filter_url'] )  : '';

    $result      = swpl_get_log( array(
        'per_page'   => $per_page,
        'page'       => $page,
        'event_type' => $filter_type,
        'url'        => $filter_url,
    ) );
    $rows        = $result['rows'];
    $total       = $result['total'];
    $total_pages = ceil( $total / $per_page );

    $export_url = wp_nonce_url( admin_url( 'admin.php?swpl_export_log=1' ), 'swpl_export_log' );
    ?>
    <div class="wrap swpl-wrap">
        <?php swpl_admin_header( 'Access Manager' ); ?>

        <div class="swpl-card">
            <div class="swpl-card-header">
                <span class="swpl-card-icon">📋</span>
                <div><h2>Access Log</h2><p><?php echo number_format( $total ); ?> total entries</p></div>
                <div style="margin-left:auto;display:flex;gap:8px;">
                    <a href="<?php echo esc_url( $export_url ); ?>" class="swpl-btn-outline">⬇ Export CSV</a>
                    <button type="button" id="swpl-clear-log" class="swpl-btn-danger">🗑 Clear Log</button>
                </div>
            </div>

            <!-- Filters -->
            <form method="get" class="swpl-filter-bar">
                <input type="hidden" name="page" value="swpl-access-log" />
                <select name="event_type" class="swpl-input-text" style="width:auto;">
                    <option value="">All Events</option>
                    <option value="unlock"  <?php selected( $filter_type, 'unlock' ); ?>>✓ Unlocks</option>
                    <option value="blocked" <?php selected( $filter_type, 'blocked' ); ?>>✕ Blocked</option>
                </select>
                <input type="text" name="filter_url" value="<?php echo esc_attr( $filter_url ); ?>"
                    class="swpl-input-text" placeholder="Filter by URL..." style="width:200px;" />
                <button type="submit" class="swpl-btn-outline">Filter</button>
                <?php if ( $filter_type || $filter_url ) : ?>
                <a href="<?php echo admin_url( 'admin.php?page=swpl-access-log' ); ?>" class="swpl-btn-outline">✕ Clear</a>
                <?php endif; ?>
            </form>

            <?php if ( empty( $rows ) ) : ?>
            <p class="swpl-empty" style="padding:32px 0;text-align:center;">No log entries found<?php echo ( $filter_type || $filter_url ) ? ' matching your filters' : ''; ?>.</p>
            <?php else : ?>
            <table class="swpl-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Event</th>
                        <th>URL</th>
                        <th>IP Address</th>
                        <th>Country</th>
                        <th>Browser/Device</th>
                        <th>Date &amp; Time</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ( $rows as $row ) :
                    $is_unlock = $row->event_type === 'unlock';
                    $ua_short  = swpl_parse_ua( $row->user_agent );
                ?>
                <tr>
                    <td style="color:#9ca3af;font-size:11px;"><?php echo (int) $row->id; ?></td>
                    <td><span class="swpl-badge <?php echo $is_unlock ? 'swpl-badge--green' : 'swpl-badge--red'; ?>"><?php echo $is_unlock ? '✓ Unlock' : '✕ Blocked'; ?></span></td>
                    <td><code style="font-size:11px;"><?php echo esc_html( $row->url ); ?></code></td>
                    <td><span style="font-family:monospace;font-size:12px;"><?php echo esc_html( $row->ip ); ?></span></td>
                    <td><?php echo esc_html( $row->country ?: '—' ); ?></td>
                    <td style="font-size:11px;color:#6b7280;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?php echo esc_attr( $row->user_agent ); ?>"><?php echo esc_html( $ua_short ); ?></td>
                    <td style="font-size:12px;white-space:nowrap;"><?php echo esc_html( date_i18n( 'M j, Y H:i', strtotime( $row->unlocked_at ) ) ); ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <?php if ( $total_pages > 1 ) : ?>
            <div class="swpl-pagination">
                <?php
                $base_url = admin_url( 'admin.php?page=swpl-access-log' );
                if ( $filter_type ) $base_url = add_query_arg( 'event_type', $filter_type, $base_url );
                if ( $filter_url )  $base_url = add_query_arg( 'filter_url', $filter_url, $base_url );

                for ( $p = 1; $p <= $total_pages; $p++ ) :
                    $url = add_query_arg( 'log_page', $p, $base_url );
                ?>
                <a href="<?php echo esc_url( $url ); ?>" class="swpl-page-btn <?php echo $p === $page ? 'swpl-page-btn--active' : ''; ?>"><?php echo $p; ?></a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php swpl_admin_footer(); ?>
    </div>
    <?php
}

/**
 * Parse user agent string into a short readable label.
 */
function swpl_parse_ua( $ua ) {
    if ( empty( $ua ) ) return '—';
    if ( preg_match( '/Chrome\/[\d.]+.*Safari/i', $ua ) && ! preg_match( '/Edg|OPR/i', $ua ) ) return 'Chrome';
    if ( preg_match( '/Firefox\/[\d.]+/i', $ua ) ) return 'Firefox';
    if ( preg_match( '/Safari\/[\d.]+/i', $ua ) && ! preg_match( '/Chrome/i', $ua ) ) return 'Safari';
    if ( preg_match( '/Edg\//i', $ua ) ) return 'Edge';
    if ( preg_match( '/OPR\/|Opera/i', $ua ) ) return 'Opera';
    if ( preg_match( '/MSIE|Trident/i', $ua ) ) return 'Internet Explorer';
    if ( preg_match( '/bot|crawl|spider|slurp/i', $ua ) ) return 'Bot/Crawler';
    return substr( $ua, 0, 40 );
}
