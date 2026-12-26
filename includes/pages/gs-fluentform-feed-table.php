<?php

/**
 * Connected-feeds table shared by the Dashboard tab and the WordPress dashboard widget.
 *
 * @since 1.1.3
 */

if (!defined('ABSPATH')) {
    exit;
}
/**
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
 */
class GSCFFF_Free_Feed_Table
{
    /**
     * Compact "connected feeds" table (Form Name | Feed Name | Sheet URL).
     *
     * Shared markup for the plugin Dashboard tab and the WordPress dashboard
     * widget so the two stay in sync.
     *
     * @since 1.1.3
     * @return string Table HTML.
     */

    public static function render()
    {
        global $wpdb;

        $feeds = $wpdb->get_results(
            "SELECT s.id, s.form_id, s.feed_name, s.sheet_details, f.title AS form_title
            FROM {$wpdb->prefix}gscfff_fluentforms_db_settings s
            LEFT JOIN {$wpdb->prefix}fluentform_forms f ON f.id = s.form_id
            WHERE s.feed_name <> ''
            ORDER BY s.id ASC",
            ARRAY_A
        );

        ob_start();
        ?>
        <div class="gscfff-feed-table-wrap gscfff-scrolling">
            <table class="widefat gscfff-feed-list-table" cellspacing="0">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Form Name', 'gsheetconnector-for-fluentform'); ?></th>
                        <th><?php esc_html_e('Feed Name', 'gsheetconnector-for-fluentform'); ?></th>
                        <th><?php esc_html_e('Sheet URL', 'gsheetconnector-for-fluentform'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($feeds)): ?>
                        <tr>
                            <td colspan="3">
                                <?php esc_html_e('No Fluent Forms are connected with Google Sheets.', 'gsheetconnector-for-fluentform'); ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($feeds as $feed):
                            $details = maybe_unserialize($feed['sheet_details']);
                            if (!is_array($details)) {
                                $details = json_decode((string) $feed['sheet_details'], true);
                            }
                            $details = is_array($details) ? $details : array();
                            $sheet_id = isset($details['sheet-id']) ? (string) $details['sheet-id'] : '';
                            $tab_id = isset($details['tab-id']) ? (string) $details['tab-id'] : '';
                            $sheet_name = !empty($details['sheet-name']) ? $details['sheet-name'] : $sheet_id;
                            // "Spreadsheet Name - Tab Name"; the tab is left out when unknown.
                            $sheet_label = implode(' - ', array_filter(array(
                                trim((string) $sheet_name),
                                trim((string) ($details['sheet-tab-name'] ?? '')),
                            ), 'strlen'));

                            // edit-feed.php rejects the request without this nonce.
                            $edit_url = wp_nonce_url(
                                add_query_arg(array(
                                    'page' => 'fluentform-google-sheet-config',
                                    'tab' => 'google-sheet',
                                    'form_id' => (int) $feed['form_id'],
                                    'feed_id' => (int) $feed['id'],
                                ), admin_url('admin.php')),
                                'gscfff-ajax-nonce-feed',
                                'gscfff-ajax-nonce-feed'
                            );
                            ?>
                            <tr>
                                <td><?php echo esc_html('' !== (string) $feed['form_title'] ? $feed['form_title'] : '#' . (int) $feed['form_id']); ?>
                                </td>
                                <td><a href="<?php echo esc_url($edit_url); ?>"><?php echo esc_html($feed['feed_name']); ?></a></td>
                                <td>
                                    <?php if ('' !== $sheet_id): ?>
                                        <a target="_blank" rel="noopener noreferrer"
                                            href="<?php echo esc_url('https://docs.google.com/spreadsheets/d/' . rawurlencode($sheet_id) . '/edit#gid=' . rawurlencode($tab_id)); ?>"><?php echo esc_html($sheet_label); ?></a>
                                    <?php else: ?>
                                        <span
                                            class="gscfff-not-connected"><?php esc_html_e('Not connected', 'gsheetconnector-for-fluentform'); ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
        return ob_get_clean();
    }
}
/**
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
 */