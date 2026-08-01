<?php

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}
$gsc_frmd_integration = new GSCFFF_FluentForm_Connector_Init();
// Get the feed ID and form ID from the form
$feed_id = isset($_GET['feed_id'])
    ? absint(wp_unslash($_GET['feed_id']))
    : 0;

$form_id = isset($_GET['form_id'])
    ? absint(wp_unslash($_GET['form_id']))
    : 0;

if (!$feed_id || !$form_id) {
    return;
}

global $wpdb;
$table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';

$feed_row = $wpdb->get_row(
    $wpdb->prepare(
        "SELECT * FROM {$table_name} WHERE id = %d AND form_id = %d",
        $feed_id,
        $form_id
    ),
    ARRAY_A
);


$sheet_details = array();
if (isset($feed_row['sheet_details']) && '' !== $feed_row['sheet_details']) {
    $maybe = maybe_unserialize($feed_row['sheet_details']);
    if (is_array($maybe)) {
        $sheet_details = $maybe;
    } else {
        $json = json_decode($feed_row['sheet_details'], true);
        if (is_array($json)) {
            $sheet_details = $json;
        } else {
            $sheet_details = array();
        }
    }
}

$sheet_name = isset($sheet_details['sheet-name']) ? esc_attr($sheet_details['sheet-name']) : '';
$sheet_id = isset($sheet_details['sheet-id']) ? esc_attr($sheet_details['sheet-id']) : '';
$tab_name = isset($sheet_details['sheet-tab-name']) ? esc_attr($sheet_details['sheet-tab-name']) : '';
$tab_id = isset($sheet_details['tab-id']) ? esc_attr($sheet_details['tab-id']) : '';

?>
<div class="wrap w-100 m-0">
    <div class="inner-wrap  w-100 bg-white p-40">
        <div class="gscfff-main-div">
            <div class="gsc-msg gsc-success d-none fw-400 text-dark text-center pt-10 pb-10"></div>
            <div class="gsc-msg gsc-error fw-400 d-none text-dark text-center pt-10 pb-10"></div>
            <!-- form feed sheet settigns -->
            <form id="edit-feed-form" method="post" action="">
                <?php esc_attr(wp_nonce_field('gsc_edit_feed_action', 'gsc_edit_feed_nonce')); ?>
                <?php if (isset($_POST['execute-edit-feed-fluentform']) && !empty($success_message)): ?>
                    <div class="notice notice-success is-dismissible">
                        <p><?php echo esc_html($success_message); ?></p>
                    </div>
                <?php endif; ?>
                <input type="hidden" id="feed-id" name="feed_id" value="<?php echo esc_attr($feed_id); ?>">
                <input type="hidden" id="form-id" name="form_id" value="<?php echo esc_attr($form_id); ?>">
                <input type="hidden"
                    id="feed-name"
                    name="feed-name"
                    value="<?php echo esc_attr($feed_row['feed_name']); ?>">
                <!-- MANUAL METHOD OF 1st DiV -->
                <div class="gscfff-manual-section <?php echo esc_html($class); ?>">
                    <div class="gscfff-bread-crumb">
                        <a href="?page=fluentform-google-sheet-config&tab=google-sheet" class="back-btn btn-spacer btn btn-primary text-decoration-none d-inline-flex align-center gap-10">
                            <svg width="10" height="10" viewBox="0 0 6 8" fill="#fff" xmlns="http://www.w3.org/2000/svg" class="back-icon">
                                <path d="M5.27203 0.94L4.33203 0L0.332031 4L4.33203 8L5.27203 7.06L2.2187 4L5.27203 0.94Z" fill="#fff"></path>
                            </svg>
                            <?php echo esc_html__('Back to Feeds List', 'gsheetconnector-for-fluentform'); ?>
                        </a>
                    </div>
                    <div class="feed-informtion-inner shadow-box mt-40 p-30">
                        <div class="heading mt-0"><?php echo esc_html(__('Feed Details', 'gsheetconnector-for-fluentform')); ?></div>
                        <p><?php echo esc_html(__("Displays the form and feed information used for Google Sheets synchronization.", 'gsheetconnector-for-fluentform')); ?>

                        <div class="gsc-info-grid mt-20">
                            <div>
                                <div class="feed-info-heading mt-20" for="edit-sheet-name"><?php echo esc_html(__('Form ID', 'gsheetconnector-for-fluentform')); ?></div>
                                <div class="feed-info-sub-head fw-700">
                                    <?php echo isset($feed_row['form_id']) ? esc_attr($feed_row['form_id']) : ''; ?>
                                </div>
                            </div>
                            <div>
                                <div class="feed-info-heading mt-20" for="edit-sheet-name"><?php echo esc_html(__('Feed Name', 'gsheetconnector-for-fluentform')); ?></div>
                                <div class="feed-info-sub-head fw-700">
                                    <?php echo isset($feed_row['feed_name']) ? esc_attr($feed_row['feed_name']) : ''; ?>
                              </div>
                            </div>
                            <div>

                                <?php
                                $form_name = '';

                                if (!empty($feed_row['form_id'])) {
                                    $form = wpFluent()
                                        ->table('fluentform_forms')
                                        ->where('id', intval($feed_row['form_id']))
                                        ->first();

                                    if ($form && !empty($form->title)) {
                                        $form_name = $form->title;
                                    }
                                }
                                ?>

                                <div>
                                    <div class="feed-info-heading mt-20" for="edit-sheet-name">
                                        <?php echo esc_html__('Form Name', 'gsheetconnector-for-fluentform'); ?>
                                    </div>
                                    <div class="form-name-value feed-info-sub-head fw-700">
                                        <?php echo esc_html($form_name); ?>
                                    </div>
                                </div>



                            </div>
                            <?php $fetch_date = get_option('gscfff_sheet_fetch_date');

                            if ($fetch_date) {
                                esc_html(
                                    date_i18n(
                                        get_option('date_format') . ' ' . get_option('time_format'),
                                        strtotime($fetch_date)
                                    )
                                );
                            }

                            $timezone_string = get_option('timezone_string');

                            if (!empty($timezone_string)) {

                                // City timezone selected (e.g. Asia/Kolkata)
                                $display_timezone = $timezone_string;
                            } else {

                                // UTC offset selected (e.g. UTC-7, UTC+5:30)
                                $offset = get_option('gmt_offset');

                                $hours   = (int) $offset;
                                $minutes = abs(($offset - $hours) * 60);

                                $sign = ($offset < 0) ? '-' : '+';

                                $display_timezone = 'UTC' . $sign . abs($hours);

                                if ($minutes > 0) {
                                    $display_timezone .= ':' . str_pad($minutes, 2, '0', STR_PAD_LEFT);
                                }
                            }
                            ?>
                            <div>
                                <div class="feed-info-heading mt-20" for="edit-sheet-name">
                                    <?php echo esc_html__('Timestamp', 'gsheetconnector-for-fluentform'); ?>
                                </div>
                                <div class="form-name-value feed-info-sub-head fw-700">
                                    <?php echo esc_attr($fetch_date) . " (" . esc_html($display_timezone) . ")"; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="shadow-box mt-40 p-30">
                        <div class="heading">
                            <?php echo esc_html(__('Manually Google Sheets Configuration', 'gsheetconnector-for-fluentform')); ?>
                        </div>
                        <p><?php echo esc_html(__("Connect your Google Sheet by entering the required sheet information.", 'gsheetconnector-for-fluentform')); ?>
                        <div class="row">
                            <div class="col-6 res-top-20">
                                <div class="form-group field-row mr-10">
                                    <label
                                        for="edit-sheet-name"><?php echo esc_html(__('Sheet Name', 'gsheetconnector-for-fluentform')); ?>
                                        <span class="tooltip"
                                            data-tooltip="<?php echo esc_html(__("Enter the exact name of your Google Spreadsheet (as shown in Google Sheets).", "gsheetconnector-for-fluentform")); ?>"
                                            data-tooltip-pos="right" data-tooltip-length="medium">
                                            <i class="fa-solid fa-circle-question help-icon"></i>
                                        </span>
                                    </label>
                                    <input type="text" class="form-control" id="edit-sheet-name" name="gscf-ff[sheet-name-custom]"
                                        value="<?php echo esc_attr($sheet_name); ?>">
                                </div>
                            </div>
                            <div class="col-6 res-top-20">
                                <div class="form-group field-row mr-10">
                                    <label
                                        for="edit-sheet-id"><?php echo esc_html(__('Sheet ID', 'gsheetconnector-for-fluentform')); ?>
                                        <span class="tooltip"
                                            data-tooltip="<?php echo esc_html(__("Paste the Spreadsheet ID from your Google Sheet URL. (Example: ", "gsheetconnector-for-fluentform")); ?> https://docs.google.com/spreadsheets/d/**SPREADSHEET_ID**/edit)"
                                            data-tooltip-pos="right" data-tooltip-length="medium">
                                            <i class="fa-solid fa-circle-question help-icon"></i>
                                        </span>
                                    </label>
                                    <input type="text" class="form-control" id="edit-sheet-id" name="gscf-ff[sheet-id-custom]"
                                        value="<?php echo esc_attr($sheet_id); ?>">
                                </div>
                            </div>
                            <div class="col-6 mt-20">
                                <div class="form-group field-row mr-10">
                                    <label
                                        for="edit-tab-name"><?php echo esc_html(__('Tab Name', 'gsheetconnector-for-fluentform')); ?>
                                        <span class="tooltip"
                                            data-tooltip="<?php echo esc_html(__("Enter the exact sheet tab name (e.g., Sheet1) from the bottom of your Google Spreadsheet.", "gsheetconnector-for-fluentform")); ?>"
                                            data-tooltip-pos="right" data-tooltip-length="medium">
                                            <i class="fa-solid fa-circle-question help-icon"></i>
                                        </span>
                                    </label>
                                    <input type="text" class="form-control" id="edit-tab-name" name="gscf-ff[sheet-tab-name-custom]"
                                        value="<?php echo esc_attr($tab_name); ?>">
                                </div>
                            </div>
                            <div class="col-6 mt-20">
                                <div class="form-group field-row mr-10">
                                    <label
                                        for="edit-tab-id"><?php echo esc_html(__('Tab ID', 'gsheetconnector-for-fluentform')); ?>
                                        <span class="tooltip"
                                            data-tooltip="<?php echo esc_html(__("Get the Tab ID from your sheet URL after gid=.", "gsheetconnector-for-fluentform")); ?>"
                                            data-tooltip-pos="right" data-tooltip-length="medium">
                                            <i class="fa-solid fa-circle-question help-icon"></i>
                                        </span>
                                    </label>
                                    <input type="text" class="form-control" id="edit-tab-id" name="gscf-ff[tab-id-custom]"
                                        value="<?php echo esc_attr($tab_id); ?>">
                                </div> <!-- field row #end -->
                            </div>

                            <div class="sheet-url field-row" id="sheet-url">
                                <?php if ((isset($sheet_id) && $sheet_id != "") && (isset($tab_id) && $tab_id != "")) {
                                ?>
                                    <a class="sheet-url-fluentform common-sheet-url btn mr-10 text-dark text-decoration-none mt-30 blinking-button"
                                        href="https://docs.google.com/spreadsheets/d/<?php echo esc_html($sheet_id); ?>/edit#gid=<?php echo esc_html($tab_id); ?>"
                                        target="_blank"><?php echo esc_html__('Get Sheet URL', 'gsheetconnector-for-fluentform'); ?></a>
                                <?php
                                }
                                ?>
                            </div>
                            <?php $auth_method = get_option('gscfff_fluentform_manual_setting', '0'); ?>
                            <div class="sheet-url field-row" id="sheet-url">
                                <input type="submit"
                                    name="execute-edit-feed-fluentform"
                                    id="execute-save"
                                    class="btn btn-primary mt-30 common-disable"
                                    value="<?php echo esc_attr__('Save'); ?>">
                                <?php if ((isset($sheet_id) && $sheet_id != "") && (isset($tab_id) && $tab_id != "")) { ?>
                                    <input type="submit"
                                        name="execute-reset"
                                        id="execute-reset-free"
                                        class="gscfff-reset btn btn-reset ml-5"
                                        value="<?php echo esc_attr__('Reset', 'gsheetconnector-for-fluentform'); ?>">
                                    <div class="loading-sign-reset"></div>
                                <?php } ?>
                                <input type="hidden" name="gscfff-ajax-nonce" id="gscfff-ajax-nonce"
                                    value="<?php echo esc_attr(wp_create_nonce('gscfff-ajax-nonce')); ?>" />
                            </div>
                        </div>
                    </div>

                    <div class="feed-informtion-inner shadow-box mt-40 p-30">
                        <!-- Free setting End -->



                        <!----Start Pro Feed Setting Features----->

                        <div class="gsc-pro-promo">

                            <div class="gsc-pro-header">
                                <div class="gsc-pro-icon">
                                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#28a745" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M5 19c-1 1-2 1-3 1 0-1 0-2 1-3l4-4"></path>
                                        <path d="M14 3l7 7"></path>
                                        <path d="M9 18l-4 4"></path>
                                        <path d="M15 3c2 0 6 4 6 6-2 2-6 6-8 8l-6-6c2-2 6-8 8-8z"></path>
                                        <circle cx="15" cy="9" r="1.5"></circle>
                                    </svg>

                                </div>

                                <div>
                                    <div class="unlock-header"><?php echo esc_html(__('Unlock Advanced Features with Form Feeds', 'gsheetconnector-for-fluentform')); ?></div>
                                    <span class="gsc-pro-badge"><?php echo esc_html(__('FREE users get special upgrade pricing', 'gsheetconnector-for-fluentform')); ?></span>
                                </div>
                            </div>

                            <!-- Feature Tabs -->
                            <div class="gsc-pro-tabs pt-20 pb-20 pl-20 pr-20">
                                <div>
                                    <div class="mb-20"><a href="#auto-googlesheet-configuration"><?php echo esc_html(__('Automatically Google Sheet Configuration', 'gsheetconnector-for-fluentform')); ?></a></div>
                                    <div class="gsc-pro-grid">
                                        <ul>
                                            <li><?php esc_html_e('Auto fetch Google Sheets list', 'gsheetconnector-for-fluentform'); ?></li>
                                            <li><?php esc_html_e('Auto detect sheet tabs', 'gsheetconnector-for-fluentform'); ?> </li>
                                            <li><?php esc_html_e('One-click configuration', 'gsheetconnector-for-fluentform'); ?></li>
                                            <li><?php esc_html_e('Real-time entry sync', 'gsheetconnector-for-fluentform'); ?></li>
                                        </ul>
                                    </div>
                                </div>

                                <div>
                                    <div class="mb-20"><a href="#field-mapping"><?php echo esc_html(__('Select Fields to Sync', 'gsheetconnector-for-fluentform')); ?></a></div>
                                    <div class="gsc-pro-grid">
                                        <ul>
                                            <li><?php esc_html_e('Drag & drop field reordering', 'gsheetconnector-for-fluentform'); ?></li>
                                            <li><?php esc_html_e('Rename column headers', 'gsheetconnector-for-fluentform'); ?></li>
                                            <li><?php esc_html_e('Select specific fields to sync', 'gsheetconnector-for-fluentform'); ?></li>
                                        </ul>
                                    </div>
                                </div>

                                <div>
                                    <div class="mb-20"><a href="#header-settings-sheet-sorting"><?php echo esc_html(__('Header Settings & Sheet Sorting', 'gsheetconnector-for-fluentform')); ?></a></div>
                                    <div class="gsc-pro-grid">
                                        <ul>
                                            <li><?php esc_html_e('Freeze header row', 'gsheetconnector-for-fluentform'); ?></li>
                                            <li><?php esc_html_e('Custom font styling', 'gsheetconnector-for-fluentform'); ?></li>
                                            <li><?php esc_html_e('Header & row color control', 'gsheetconnector-for-fluentform'); ?></li>
                                            <li><?php esc_html_e('Sort by any column', 'gsheetconnector-for-fluentform'); ?></li>
                                        </ul>
                                    </div>
                                </div>

                                <div>
                                    <div class="mb-20"><a href="#spreadsheet-download-sync"><?php echo esc_html(__('Spreadsheet Download & Google Sheets Sync', 'gsheetconnector-for-fluentform')); ?></a></div>
                                    <div class="gsc-pro-grid">
                                        <ul>
                                            <li><?php esc_html_e('Download spreadsheet as file', 'gsheetconnector-for-fluentform'); ?></li>
                                            <li><?php esc_html_e('Bulk sync past entries', 'gsheetconnector-for-fluentform'); ?></li>
                                            <li><?php esc_html_e('Date range sync', 'gsheetconnector-for-fluentform'); ?></li>
                                            <li><?php esc_html_e('Real-time entry updates', 'gsheetconnector-for-fluentform'); ?></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- CTA -->
                            <div class="gsc-pro-footer text-center">
                                <a href="https://www.gsheetconnector.com/fluent-forms-google-sheet-connector-pro"
                                    target="_blank"
                                    class="btn btn-primary text-decoration-none link-hover-white">
                                    <?php echo esc_html(__('Upgrade to Unlock', 'gsheetconnector-for-fluentform')); ?>
                                </a>
                            </div>

                        </div>
                        <!----End Pro Feed Setting Features----->


                        <div class="system-debug-logs blur-pro-feature" id="opener">
                            <a href="https://www.gsheetconnector.com/fluent-forms-google-sheet-connector-pro" class="pro-link"
                                target="_blank" style="text-decoration: none;"></a>
                            <div class="auto-section shadow-box mt-40 p-30" id="auto-googlesheet-configuration" name="auto-googlesheet-configuration" style="display:block;">
                                <div class="gsc-fields">
                                    <div class="sheet-details <?php echo esc_html($class); ?>">
                                        <div class="heading mt-0"> <?php echo esc_html(__('Automatically Google Sheet Configuration', 'gsheetconnector-for-fluentform')); ?></div>
                                        <p><?php echo esc_html(__("Automatically configure your Google Sheet and start syncing form submissions in real time.", 'gsheetconnector-for-fluentform')); ?></P>
                                        <div class="row">
                                            <div class="col-4">
                                                <div class="mr-10">
                                                    <label><?php echo esc_html(__('Sheet Name', 'gsheetconnector-for-fluentform')); ?></label>
                                                    <select name="gscf-ff[gsc-fluentform-sheet-id]" class="auto-select-display w-100 mt-5" id="gsc-fluentform-sheet-id">
                                                        <option value="">
                                                            <?php echo esc_html(__('Select', 'gsheetconnector-for-fluentform')); ?>
                                                        </option>
                                                        <option value="create_new">
                                                            <?php echo esc_html(__('Create New', 'gsheetconnector-for-fluentform')); ?>
                                                        </option>
                                                    </select>
                                                </div>
                                            </div>
                                            <span class="error_msg" id="error_spread"></span>
                                            <span class="loading-sign">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
                                            <i class="errorSelect errorSelectsheet"></i>
                                            <div class="col-4">
                                                <label><?php echo esc_html(__('Sheet Tab Name', 'gsheetconnector-for-fluentform')); ?></label>
                                                <select name="gscf-ff[gs-sheet-tab-name]" class="auto-select-display w-100 mt-5" id="gscfff-sheet-tab-name">
                                                    <option value="">
                                                        <?php echo esc_html(__('Select', 'gsheetconnector-for-fluentform')); ?>
                                                    </option>

                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php
                            global $wpdb;
                            $form_row = $wpdb->get_row(
                                $wpdb->prepare("SELECT form_fields FROM {$wpdb->prefix}fluentform_forms WHERE id = %d", $form_id)
                            );
                            $form_config = json_decode($form_row->form_fields, true);
                            // Start with system fields
                            $field_labels = ['Submission ID' => 'Submission ID'];
                            foreach ($form_config['fields'] as $field) {
                                // 🔹 1. Handle direct field
                                $name = $field['attributes']['name'] ?? '';
                                $admin_label = $field['settings']['admin_field_label'] ?? '';
                                $label = $field['settings']['label'] ?? '';
                                $title = $field['editor_options']['title'] ?? '';
                                $final_label = $admin_label ?: ($label ?: $title ?: $name);

                                if ($name) {
                                    $field_labels[$name] = $final_label;
                                }
                                // 🔹 2. Handle if subfields exist inside "fields"
                                if (!empty($field['fields']) && is_array($field['fields'])) {
                                    foreach ($field['fields'] as $sub_field) {
                                        $sub_name = $sub_field['attributes']['name'] ?? '';
                                        $sub_admin_label = $sub_field['settings']['admin_field_label'] ?? '';
                                        $sub_label = $sub_field['settings']['label'] ?? '';
                                        $sub_title = $sub_field['editor_options']['title'] ?? '';
                                        $final_sub_label = $sub_admin_label ?: ($sub_label ?: $sub_title ?: $sub_name);

                                        if ($sub_name) {
                                            $field_labels[$sub_name] = $final_sub_label;
                                        }
                                    }
                                }
                                // 🔹 3. Handle fields nested inside columns
                                if (!empty($field['columns']) && is_array($field['columns'])) {
                                    foreach ($field['columns'] as $column) {
                                        if (!empty($column['fields']) && is_array($column['fields'])) {
                                            foreach ($column['fields'] as $col_field) {
                                                $col_name = $col_field['attributes']['name'] ?? '';
                                                // $col_admin_label = $col_field['settings']['admin_field_label'] ?? '';
                                                $col_label = $col_field['settings']['label'] ?? '';
                                                // $col_title = $col_field['editor_options']['title'] ?? '';
                                                $final_col_label = $col_label ?: ($col_label ?: $col_name ?: $col_name);

                                                if ($col_name) {
                                                    $field_labels[$col_name] = $final_col_label;
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                            ?>
                            <div class="feed-setting-pro-wrapper">
                                <div class="form-fields-list gscfff-list-set shadow-box mt-40 p-30" id="field-mapping" name="field-mapping">
                                    <div class="gscfff-color-code">
                                        <div class="color-ffgs">
                                            <div class="heading gsc-pro-header"><?php echo esc_html('Select Fields to Sync', 'gsheetconnector-for-fluentform'); ?>
                                            </div>
                                            <p class="gsc-pro-desc"><?php echo esc_html(__('Enable the fields you want to send to Google Sheets and rename columns if needed.', 'gsheetconnector-for-fluentform')); ?></p>

                                        </div>
                                        <div class="gscfff-color-code d-flex align-center gap-20 pt-10">
                                            <div class="color-ffgs field-type-form">
                                                <span class="field-list-pill align-center fw-700"><?php echo esc_html(__('Field List', 'gsheetconnector-for-fluentform')); ?></span>

                                            </div>
                                            <div class="color-ffgs field-type-system">
                                                <span class="align-center fw-700"><?php echo esc_html(__('Submission Info', 'gsheetconnector-for-fluentform')); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="toggle-button select-all-toggle gsc-pro-content">
                                        <div class="pt-30 select-all-field">
                                            <label class="switch">
                                                <input type="checkbox" id="select-all-checkbox" checked>
                                                <span class="slider round button-toggle"></span>
                                            </label>
                                            <span
                                                class="label-text"><?php echo esc_html('Select All Fields', 'gsheetconnector-for-fluentform'); ?></span>
                                        </div>
                                        <div id="gscfff-sortable" class="ui-sortable">
                                            <?php
                                            global $wpdb;
                                            $form_row = $wpdb->get_row(
                                                $wpdb->prepare("SELECT form_fields FROM {$wpdb->prefix}fluentform_forms WHERE id = %d", $form_id)
                                            );
                                            $form_config = array();
                                            if ($form_row && !empty($form_row->form_fields)) {
                                                $form_config = json_decode($form_row->form_fields, true);
                                            }
                                            $Submission_tags = array(
                                                'Submission ID' => 'Submission ID',
                                                'Client IP' => 'Client IP',
                                                'Source URL' => 'Source URL',
                                                'User Agent' => 'User Agent',
                                                'Device' => 'Device',
                                                'User' => 'User',
                                                'Date & Time' => 'Date & Time',
                                            );
                                            // Start with submission tags
                                            $field_labels =  array();
                                            // Then add form fields
                                            if (!empty($form_config['fields']) && is_array($form_config['fields'])) {
                                                foreach ($form_config['fields'] as $field) {
                                                    $admin_label = $field['settings']['admin_field_label'] ?? '';
                                                    $label = $field['settings']['label'] ?? '';
                                                    $final_label = !empty($label) ? $label : $admin_label;
                                                    if (!empty($final_label)) {
                                                        $field_labels[$final_label] = $final_label;
                                                    }
                                                }
                                            }
                                            // Merge both arrays — default fields first, then form fields
                                            $form_merged_array = array_merge($Submission_tags, $field_labels);
                                            $final_array = array();
                                            if (!empty($saved_header_names)) {

                                                // Loop through $saved_header_names and keep its order
                                                foreach ($saved_header_names as $key => $value) {
                                                    if (isset($form_merged_array[$key])) {
                                                        $final_array[$key] = $saved_header_names[$key];
                                                    }
                                                }

                                                // Add any additional fields from $form_merged_array that are not in $saved_header_names
                                                foreach ($form_merged_array as $key => $value) {
                                                    if (!isset($final_array[$key])) {
                                                        $final_array[$key] = $form_merged_array[$key];
                                                    }
                                                }
                                            }
                                            if (!empty($final_array)) {
                                                $form_merged_array = $final_array;
                                            } else {
                                                $form_merged_array = $form_merged_array;
                                            }
                                            foreach ($form_merged_array as $key => $label) {
                                                $field_label = $key;
                                                $is_selected = $header_name_value = $header_name = "";
                                                $is_disabled = '';
                                                $cursor_not_allow = '';

                                                if (!empty($saved_header) && array_key_exists($key, $saved_header) && $saved_header[$key] == 1) {
                                                    $is_selected = 'checked';
                                                }

                                                if (!empty($saved_header_names) && array_key_exists($field_label, $saved_header_names)) {
                                                    $header_name_value = $saved_header_names[$field_label];
                                                }

                                                if (!empty($header_name_value)) {
                                                    $header_name = $header_name_value;
                                                } else {
                                                    $header_name = $field_label;
                                                }
                                                if ($key == "Submission ID") {
                                                    $cursor_not_allow = 'disable-cursor';
                                                }
                                                $non_sortable_class = ($key == "Submission ID") ? ' non-sortable disable-submission-id ui-sortable-handle' : '';
                                                echo '<div class="card form-field-toggle non-sortable disable-submission-id ui-sortable-handle">';
                                                echo '<div class="card-content">';

                                                if ($key == "Submission ID" || $key == "User ID" || $key == "Client IP" || $key == "Source URL" || $key == "User Agent" || $key == "Device" || $key == "User" || $key == "Date & Time") {
                                                    echo '<div class="toggle-button special_mail_tags_bg">';
                                                } else {
                                                    echo '<div class="toggle-button field_list_bg">';
                                                }
                                                echo '<label class="switch">';
                                                echo '<input type="checkbox" name="sheet_header[' . esc_attr($key) . ']" class="toggle-input" value="1" ' . esc_attr($is_selected) . ' checked >';
                                                echo '<span class="slider round button-toggle"></span>';
                                                echo '</label>';

                                                echo '<span class="label-text card-label">' . esc_attr($key) . '</span>';

                                                echo '<div class="info-row">';
                                                echo '<input type="text" class="field-input" value="' . esc_attr($field_label) . '">';
                                                echo '</div>';

                                                echo '<input type="text"
                                class="field-input ' . esc_attr($cursor_not_allow) . '"
                                name="sheet_header_names[' . esc_attr($field_label) . ']"
                                value="' . esc_attr($header_name) . '"
                                >';
                                                echo '</div></div></div>';
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="freez_order_sort form-fields-list gscfff-list-set shadow-box mt-40 p-30">
                                    <div id="header-settings-sheet-sorting" name="header-settings-sheet-sorting">
                                        <div class="heading mt-0"><?php echo esc_html(__('Header Settings', 'gsheetconnector-for-fluentform')); ?></div>
                                        <p><?php echo esc_html(__('Customize the appearance and behavior of your sheet headers and rows for better readability and organization.', 'gsheetconnector-for-fluentform')); ?></p>
                                        <!-- SECTION 1: Header Behavior -->
                                        <div class="header-styling-sheet">
                                            <div class="settings-card mb-20 w-100 bg-white">
                                                <div class="mt-0 header-settings-ineer-size fw-600 mb-20"><?php echo esc_html(__('Header Behavior', 'gsheetconnector-for-fluentform')); ?></div>
                                                <div class="gscfrmnt-cards gscfrmnt-card setting-row">
                                                    <div class="toggle-button freeze-header-toggle d-flex align-items-center justify-between mb-15">
                                                        <span class="label-text fw-400"><?php echo esc_html(__('Freeze Header', 'gsheetconnector-for-fluentform')); ?></span>
                                                        <label class="switch">
                                                            <input type="checkbox" id="freeze-header-checkbox" name="gscf-ff[freeze_header]"
                                                                value="true" checked>
                                                            <span class="slider round button-toggle"></span>
                                                        </label>
                                                    </div>
                                                </div>
                                                <div class="sheet_sorting sheet_formatting">
                                                    <div class="gscfrmnt-cards">
                                                        <div class="toggle-button sheet-sorting-toggle d-flex align-items-center justify-between">
                                                            <span class="label-text fw-400"><?php echo esc_html(__('Sheet Sorting', 'gsheetconnector-for-fluentform')); ?></span>
                                                            <label class="switch" for="sheet-sorting-checkbox">
                                                                <input type="checkbox" id="sheet-sorting-checkbox"
                                                                    name="gscf-ff[sheet_sorting]" value="1" checked>
                                                                <span class="slider round button-toggle"></span>
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <div class="sheet-sorting-settings" id="sheet-sorting-settings">
                                                        <div class="settings-grid">
                                                            <div class="gscfrmnt-row form-group">
                                                                <label for="sort-column-name">
                                                                    <?php echo esc_html__('Sort Column', 'gsheetconnector-for-fluentform'); ?>
                                                                </label>
                                                                <select id="sort-column-name" name="gscf-ff[sort_column]">
                                                                </select>
                                                            </div>
                                                            <div class="gscfrmnt-row form-group">
                                                                <label for="sort-order"><?php echo esc_html__('Sort Order', 'gsheetconnector-for-fluentform'); ?></label>
                                                                <select id="sort-order" name="gscf-ff[sort_order]">
                                                                    <option value="ASCENDING"><?php echo esc_html__('Ascending', 'gsheetconnector-for-fluentform'); ?></option>
                                                                    <option value="DESCENDING"><?php echo esc_html__('Descending', 'gsheetconnector-for-fluentform'); ?></option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <!-- SECTION 2: Header Appearance -->
                                            <div class="settings-card  mb-20 w-100 bg-white">
                                                <div class="mt-0 header-settings-ineer-size fw-600 mb-20"><?php echo esc_html__('Header Styling', 'gsheetconnector-for-fluentform'); ?></div>
                                                <div class="sheet_formatting setting-row">
                                                    <div class="gscfrmnt-sheet_formatting gscfrmnt-sheet_formatting">
                                                        <div class="toggle-button sheet_formatting-header-toggle d-flex align-items-center justify-between mb-15">
                                                            <span
                                                                class="label-texts  fw-400"><?php echo esc_html(__('Header Appearance', 'gsheetconnector-for-fluentform')); ?>
                                                            </span>
                                                            <label class="switch" for="sheet_formatting-header-checkbox">
                                                                <input type="checkbox" id="sheet_formatting-header-checkbox"
                                                                    name="gscf-ff[sheet_formatting_header]" value="1" checked>
                                                                <span class="slider round button-toggle"></span>
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <div class="font-styling-settings" id="font-styling-settings">
                                                        <div class="settings-grid">
                                                            <div class="font-style row-format form-group">
                                                                <label
                                                                    for="font-size"><?php echo esc_html__('Font Style', 'gsheetconnector-for-fluentform'); ?></label>
                                                                <div class="d-flex gap-5">
                                                                    <label class="style-btn active"><input type="checkbox" name="font_styles[]" class="toggle-input active" value="normal">
                                                                        <?php echo esc_html__('Normal', 'gsheetconnector-for-fluentform'); ?></label>
                                                                    <label class="style-btn"><input type="checkbox" name="font_styles[]" value="italic">
                                                                        <?php echo esc_html__('Italic', 'gsheetconnector-for-fluentform'); ?></label>
                                                                    <label class="style-btn"><input type="checkbox" name="font_styles[]" value="bold"> <?php echo esc_html__('Bold', 'gsheetconnector-for-fluentform'); ?></label>
                                                                </div>
                                                            </div>

                                                            <div class="font-size row-format form-group">
                                                                <label
                                                                    for="font-size"><?php echo esc_html__('Font Size', 'gsheetconnector-for-fluentform'); ?></label>
                                                                <input type="number" id="font-size" name="gscf-ff[font_size]"
                                                                    value=""> px
                                                            </div>
                                                            <div class="font-color row-format form-group">
                                                                <label
                                                                    for="font-color"><?php echo esc_html__('Font Color', 'gsheetconnector-for-fluentform'); ?></label>
                                                                <input type="color" id="font-color" name="gscf-ff[font_color]" class="bg-color-set-input"
                                                                    value="">
                                                            </div>
                                                            <div class="gscfrmnt-cards-sbg gscfrmnt-cards-sbg form-group">

                                                                <label for="gscfrmnt-header-color" class="button-gscfrmnt-toggle-color"></label>
                                                                <label>
                                                                    <?php echo esc_html__('Header Background', 'gsheetconnector-for-fluentform'); ?>
                                                                </label>
                                                                <input type="color" id="header-color" name="gscf-ff[header-color]" class="bg-color-set-input"
                                                                    value="< ?php echo esc_attr($header_color); ?>">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <!-- SECTION 3: Row Appearance -->
                                                <div class="sheet_formatting">
                                                    <div class="gscfrmnt-sheet_formatting_row gscfrmnt-sheet_formatting_row">
                                                        <div class="toggle-button sheet_formatting-row-toggle d-flex align-items-center justify-between">
                                                            <span
                                                                class="label-texts  fw-400"><?php echo esc_html__('Row Appearance', 'gsheetconnector-for-fluentform'); ?>
                                                            </span>
                                                            <label class="switch" for="sheet_formatting-row-checkbox">
                                                                <input type="checkbox" id="sheet_formatting-row-checkbox"
                                                                    name="gscf-ff[sheet_formatting_row]" value="1" checked>
                                                                <span class="slider round button-toggle"></span>
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <div class="font-styling-settings-row" id="font-styling-settings-row">
                                                        <div class="settings-grid">
                                                            <div class="font-style row-format form-group">
                                                                <label><?php echo esc_html__('Font Style', 'gsheetconnector-for-fluentform'); ?></label>
                                                                <div class="d-flex gap-5">
                                                                    <label class="style-btn active"><input type="checkbox" name="font_styles[]" class="toggle-input active" value="normal">
                                                                        <?php echo esc_html__('Normal', 'gsheetconnector-for-fluentform'); ?></label>
                                                                    <label class="style-btn"><input type="checkbox" name="font_styles[]" value="italic">
                                                                        <?php echo esc_html__('Italic', 'gsheetconnector-for-fluentform'); ?></label>
                                                                    <label class="style-btn"><input type="checkbox" name="font_styles[]" value="bold"> <?php echo esc_html__('Bold', 'gsheetconnector-for-fluentform'); ?></label>
                                                                </div>
                                                            </div>

                                                            <div class="font-size row-format form-group">
                                                                <label
                                                                    for="font-size-row"><?php echo esc_html__('Font Size', 'gsheetconnector-for-fluentform'); ?></label>
                                                                <input type="number" id="font-size-row" name="gscf-ff[font_size_row]"
                                                                    value=""> px
                                                            </div>
                                                            <div class="font-color row-format form-group">
                                                                <label
                                                                    for="font-color-row"><?php echo esc_html__('Font Color', 'gsheetconnector-for-fluentform'); ?></label>
                                                                <input type="color" id="font-color-row" name="gscf-ff[font_color_row]" class="bg-color-set-input"
                                                                    value="">
                                                            </div>
                                                            <div class="gscfrmnt-cards-sbg gscfrmnt-cards-sbg form-group">

                                                                <label for="gscfrmnt-odd-color" class="button-gscfrmnt-toggle-color"></label>
                                                                <label>
                                                                    <?php echo esc_html__('Odd Row Color', 'gsheetconnector-for-fluentform'); ?>
                                                                </label>
                                                                <input type="color" id="odd-color" name="gscf-ff[odd-color]" class="bg-color-set-input"
                                                                    value="< ?php echo esc_attr($odd_color); ?>">
                                                            </div>
                                                            <div class="gscfrmnt-cards-sbg gscfrmnt-cards-sbg form-group">
                                                                <label for="gscfrmnt-even-color" class="button-gscfrmnt-toggle-color"></label>
                                                                <label>
                                                                    <?php echo esc_html__('Even Row Color', 'gsheetconnector-for-fluentform'); ?>
                                                                </label>
                                                                <input type="color" id="even-color" name="gscf-ff[even-color]" class="bg-color-set-input"
                                                                    value="< ?php echo esc_attr($even_color); ?>">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- SECTION 4: Spreadsheet Download -->
                                    <div id="spreadsheet-download-sync" name="spreadsheet-download-sync">
                                        <div class="settings-card mb-20 w-100 bg-white">
                                            <div class="toggle-button sheet-sorting-toggle d-flex align-items-center justify-between" id="downloads-toggle-checkbox">
                                                <span class="label-text  fw-400"><?php echo esc_html(__('Spreadsheet Download', 'gsheetconnector-for-fluentform')); ?></span>
                                                <label class="switch" for="download-toggle-checkbox">
                                                    <input type="checkbox"
                                                        id="download-toggle-checkbox"
                                                        name="gscf-ff[download_spreadsheet]"
                                                        value="1" checked>
                                                    <span class="slider round button-toggle"></span>
                                                </label>
                                            </div>
                                            <div id="download-button-wrapper" class="mt-15">
                                                <!-- style="display:none;"> -->
                                                <a href="#"
                                                    class="sheet-url-fluentform common-sheet-url text-dark fw-700 download-spreadsheet"
                                                    hover-tooltip="Spreadsheet Download">
                                                    <i class="fa-regular fa-file-zipper text-dark fw-500 mr-5"></i><?php echo esc_html(__('Download', 'gsheetconnector-for-fluentform')); ?>
                                                </a>
                                            </div>
                                        </div>

                                        <div class="settings-card mb-20 w-100 bg-white">
                                            <div class="heading mt-0"><?php echo esc_html(__('Google Sheets Data Sync', 'gsheetconnector-for-fluentform')); ?></div>
                                            <p><?php echo esc_html(__('Easily sync past form submissions to your connected Google Sheet. Choose a date range and ensure your spreadsheet stays complete and up to date.', 'gsheetconnector-for-fluentform')); ?></p>
                                            <form method="post" action="">
                                                <div class="gs-wpcore-sync-entries">
                                                    <div class="d-flex gap-10">
                                                        <div class="form-group w-100">
                                                            <label for="sync-from-date"><?php echo esc_html__('From Date', 'gsheetconnector-for-fluentform'); ?></label>
                                                            <input type="date" id="sync-from-date" name="sync_from_date" value="" class="wpgs-date-picker">
                                                        </div>

                                                        <div class="form-group w-100">
                                                            <label for="sync-to-date"><?php echo esc_html__('To Date', 'gsheetconnector-for-fluentform'); ?></label>
                                                            <input type="date" id="sync-to-date" name="sync_to_date" value="" class="wpgs-date-picker">
                                                        </div>
                                                    </div>

                                                    <a id="gs-sync-entries" data-init="yes" class="sync-button-entries back-btn btn btn-primary text-decoration-none mt-20">
                                                        <?php echo esc_html__('Sync Entries', 'gsheetconnector-for-fluentform'); ?>
                                                    </a>
                                                    <span class="loading-sign">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
                                                    <input type="hidden" name="gscfff-ajax-nonce" id="gscfff-ajax-nonce"
                                                        value="<?php echo esc_attr(wp_create_nonce('gscfff-ajax-nonce')); ?>" />

                                                    <div id="gs-message-popup" style="display:none;">
                                                        <div class="popup-content">
                                                            <p id="popup-message"></p>
                                                            <button id="popup-close"><?php echo esc_html__('Close', 'gsheetconnector-for-fluentform'); ?></button>
                                                        </div>
                                                    </div>

                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
            </form>
        </div>
    </div>
</div>
</div>
</div>