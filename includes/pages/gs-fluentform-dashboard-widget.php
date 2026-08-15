<?php

/*
 * GS Fluent Form Google sheet connector Dashboard Widget
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit();
}
/**
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
 */
?>
<div class="dashboard-content">
    <?php
    $gscfff_connector_service = new GSCFFF_Integration_Service();
    $gscfff_forms_list = $gscfff_connector_service->gscfff_get_forms_connected_to_sheet();
    ?>
    <div class="main-content">

        <div>
            <h3><?php echo esc_html__("Feed List with Connected Sheets", 'gsheetconnector-for-fluentform'); ?></h3>

            <?php if (!empty($gscfff_forms_list)) { ?>
                <table class="widefat gscfff-feed-list-table" cellspacing="0">
                    <thead>
                        <tr>
                            <th><?php echo esc_html__("Form Name", 'gsheetconnector-for-fluentform'); ?></th>
                            <th><?php echo esc_html__("Feed Name", 'gsheetconnector-for-fluentform'); ?></th>
                            <th><?php echo esc_html__("Sheet Name", 'gsheetconnector-for-fluentform'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        foreach ($gscfff_forms_list as $gscfff_key => $gscfff_value) {
                            $gscfff_form_id   = $gscfff_value->form_id;
                            $gscfff_feed_id   = $gscfff_value->id;
                            $gscfff_feed_name = $gscfff_value->feed_name;

                            global $wpdb;
                            $gscfff_table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';
                            $gscfff_feed_row = $wpdb->get_row(
                                $wpdb->prepare(
                                    "SELECT * FROM {$wpdb->prefix}gscfff_fluentforms_db_settings WHERE id = %d",
                                    $gscfff_feed_id
                                ),
                                ARRAY_A
                            );

                            if (empty($gscfff_feed_id) || empty($gscfff_feed_name)) {
                                continue; // skip rows with no feed
                            }

                            $gscfff_form_name = $wpdb->get_var(
                                $wpdb->prepare(
                                    "SELECT title FROM {$wpdb->prefix}fluentform_forms WHERE id = %d",
                                    $gscfff_form_id
                                )
                            );

                            $gscfff_sheet_details = array();
                            if (isset($gscfff_feed_row['sheet_details']) && '' !== $gscfff_feed_row['sheet_details']) {
                                $gscfff_maybe = maybe_unserialize($gscfff_feed_row['sheet_details']);
                                if (is_array($gscfff_maybe)) {
                                    $gscfff_sheet_details = $gscfff_maybe;
                                } else {
                                    $gscfff_json = json_decode($gscfff_feed_row['sheet_details'], true);
                                    $gscfff_sheet_details = is_array($gscfff_json) ? $gscfff_json : array();
                                }
                            }

                            $gscfff_sheet_id   = isset($gscfff_sheet_details['sheet-id']) ? esc_attr($gscfff_sheet_details['sheet-id']) : '';
                            $gscfff_tab_id     = isset($gscfff_sheet_details['tab-id']) ? esc_attr($gscfff_sheet_details['tab-id']) : '';
                            $gscfff_sheet_name = isset($gscfff_sheet_details['sheet-name']) ? esc_html($gscfff_sheet_details['sheet-name']) : '';

                            $gscfff_edit_url = add_query_arg(
                                array(
                                    'page'    => 'fluentform-google-sheet-config',
                                    'tab'     => 'google-sheet',
                                    'form_id' => $gscfff_form_id,
                                    'feed_id' => $gscfff_feed_id,
                                ),
                                admin_url('admin.php')
                            );

                            // edit-feed.php rejects the request without this nonce.
                            $gscfff_edit_url = wp_nonce_url(
                                $gscfff_edit_url,
                                'gscfff-ajax-nonce-feed',
                                'gscfff-ajax-nonce-feed'
                            );
                        ?>
                            <tr>
                                <td>
                                    <?php echo !empty($gscfff_form_name)
                                        ? esc_html($gscfff_form_name)
                                        : esc_html__("Untitled Form", 'gsheetconnector-for-fluentform'); ?>
                                </td>
                                <td>
                                    <a href="<?php echo esc_url($gscfff_edit_url); ?>" target="_blank">
                                        <?php echo esc_html($gscfff_feed_name); ?>
                                    </a>
                                </td>
                                <td>
                                    <?php if (!empty($gscfff_sheet_id)) { ?>
                                        <a href="https://docs.google.com/spreadsheets/d/<?php echo esc_attr($gscfff_sheet_id); ?>/edit#gid=<?php echo esc_attr($gscfff_tab_id); ?>" target="_blank">
                                            <?php echo !empty($gscfff_sheet_name) ? esc_html($gscfff_sheet_name) : esc_html__("Sheetlink", 'gsheetconnector-for-fluentform'); ?>
                                        </a>
                                    <?php } else { ?>
                                        <span class="gscfff-not-connected"><?php echo esc_html__("Not connected", 'gsheetconnector-for-fluentform'); ?></span>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            <?php } else { ?>
                <p>
                    <?php echo esc_html__("No Fluent Forms are connected with Google Sheets", 'gsheetconnector-for-fluentform'); ?>
                </p>
            <?php } ?>
        </div>
    </div>
</div>
<style type="text/css">
    .postbox-header .hndle {
        justify-content: flex-start !important;
    }
</style>