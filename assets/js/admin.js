/**
 * Smart WP Lock — Admin JS
 */
(function ($) {
    'use strict';

    // ----------------------------------------------------------------
    // URL MANAGER — Add Row
    // ----------------------------------------------------------------
    $('#swpl-add-row').on('click', function () {
        var template = $('#swpl-row-template').html();
        var $row = $(template);
        $('#swpl-empty-row').remove();
        $('#swpl-url-rows').append($row);
        $row.find('.swpl-url-path').focus();
        swpl_bind_row_events($row);
    });

    // Bind events on existing rows on page load
    $('#swpl-url-rows .swpl-url-row').each(function () {
        swpl_bind_row_events($(this));
    });

    function swpl_bind_row_events($row) {
        // Password type toggle
        $row.find('.swpl-pw-type').on('change', function () {
            var isCustom = $(this).val() === 'custom';
            $row.find('.swpl-custom-pw').toggle(isCustom);
            $row.find('.swpl-global-pw-note').toggle(!isCustom);
            if (isCustom) $row.find('.swpl-custom-pw').focus();
        });

        // Remove row
        $row.find('.swpl-remove-row').on('click', function () {
            if (!confirm(swplAdmin.confirm.removeUrl)) return;
            $row.remove();
            if ($('#swpl-url-rows .swpl-url-row').length === 0) {
                $('#swpl-url-rows').append(
                    '<tr id="swpl-empty-row"><td colspan="4" class="swpl-empty">No URLs added yet. Click "+ Add URL" to get started.</td></tr>',
                );
            }
        });
    }

    // ----------------------------------------------------------------
    // URL MANAGER — Save via AJAX
    // ----------------------------------------------------------------
    $('#swpl-save-urls').on('click', function () {
        var $btn = $(this);
        var $status = $('#swpl-save-status');
        var urls = [];

        $('#swpl-url-rows .swpl-url-row').each(function () {
            var $row = $(this);
            var path = $row.find('.swpl-url-path').val().trim();
            if (!path) return;

            var pwType = $row.find('.swpl-pw-type').val();
            var pw =
                pwType === 'custom'
                    ? $row.find('.swpl-custom-pw').val().trim()
                    : '';
            urls.push({ path: path, password_type: pwType, password: pw });
        });

        $btn.prop('disabled', true).text('Saving...');
        $status
            .text('')
            .removeClass(
                'is-visible swpl-save-status--success swpl-save-status--error',
            );

        $.post(
            swplAdmin.ajaxUrl,
            {
                action: 'swpl_save_urls',
                nonce: swplAdmin.nonce,
                urls: urls,
            },
            function (res) {
                if (res.success) {
                    $status
                        .text('✓ Saved ' + res.data.count + ' URL(s).')
                        .addClass('swpl-save-status--success is-visible');
                } else {
                    $status
                        .text('✕ Save failed.')
                        .addClass('swpl-save-status--error is-visible');
                }
            },
        )
            .fail(function () {
                $status
                    .text('✕ Network error.')
                    .addClass('swpl-save-status--error is-visible');
            })
            .always(function () {
                $btn.prop('disabled', false).text('Save Changes');
                setTimeout(function () {
                    $status.removeClass(
                        'is-visible swpl-save-status--success swpl-save-status--error',
                    );
                }, 4000);
            });
    });

    // ----------------------------------------------------------------
    // SETTINGS — Save via AJAX
    // ----------------------------------------------------------------
    $('#swpl-save-settings').on('click', function () {
        var $btn = $(this);
        var $status = $('#swpl-settings-status');
        var data = $('#swpl-settings-form').serializeArray();
        data.push({ name: 'action', value: 'swpl_save_settings' });
        data.push({ name: 'nonce', value: swplAdmin.nonce });

        $btn.prop('disabled', true).text('Saving...');
        $status
            .removeClass(
                'is-visible swpl-save-status--success swpl-save-status--error',
            )
            .text('');

        $.post(swplAdmin.ajaxUrl, data, function (res) {
            if (res.success) {
                $status
                    .text('✓ Settings saved.')
                    .addClass('swpl-save-status--success is-visible');
            } else {
                $status
                    .text('✕ Save failed.')
                    .addClass('swpl-save-status--error is-visible');
            }
        })
            .fail(function () {
                $status
                    .text('✕ Network error.')
                    .addClass('swpl-save-status--error is-visible');
            })
            .always(function () {
                $btn.prop('disabled', false).text('Save Settings');
                setTimeout(function () {
                    $status.removeClass(
                        'is-visible swpl-save-status--success swpl-save-status--error',
                    );
                }, 4000);
            });
    });

    // ----------------------------------------------------------------
    // ACCESS LOG — Clear Log
    // ----------------------------------------------------------------
    $('#swpl-clear-log').on('click', function () {
        if (!confirm(swplAdmin.confirm.clearLog)) return;
        var $btn = $(this);
        $btn.prop('disabled', true).text('Clearing...');

        $.post(
            swplAdmin.ajaxUrl,
            {
                action: 'swpl_clear_log',
                nonce: swplAdmin.nonce,
            },
            function (res) {
                if (res.success) {
                    location.reload();
                }
            },
        ).fail(function () {
            alert('Failed to clear log. Please try again.');
            $btn.prop('disabled', false).text('🗑 Clear Log');
        });
    });

    // ----------------------------------------------------------------
    // SETTINGS — Rate limit toggle dims/enables sub-options
    // ----------------------------------------------------------------
    $('#swpl_rl_enabled').on('change', function () {
        var enabled = $(this).is(':checked');
        $('.swpl-rl-options').css({
            opacity: enabled ? 1 : 0.4,
            'pointer-events': enabled ? '' : 'none',
        });
    });
})(jQuery);
