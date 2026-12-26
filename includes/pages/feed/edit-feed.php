<?php

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
 */

$gscfff_feed_integration = new GSCFFF_FluentForm_Connector_Init();
if (
    !isset($_GET['gscfff-ajax-nonce-feed']) ||
    !wp_verify_nonce(
        sanitize_text_field(wp_unslash($_GET['gscfff-ajax-nonce-feed'])),
        'gscfff-ajax-nonce-feed'
    )
) {
    wp_die(esc_html__('Security check failed.', 'gsheetconnector-for-fluentform'));
}

$gscfff_feed_id = isset($_GET['feed_id'])
    ? absint(wp_unslash($_GET['feed_id']))
    : 0;

$gscfff_form_id = isset($_GET['form_id'])
    ? absint(wp_unslash($_GET['form_id']))
    : 0;
global $wpdb;
$gscfff_table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';

$gscfff_feed_row = $wpdb->get_row(
    $wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}gscfff_fluentforms_db_settings WHERE id = %d AND form_id = %d",
        $gscfff_feed_id,
        $gscfff_form_id
    ),
    ARRAY_A
);


$gscfff_sheet_details = array();
if (isset($gscfff_feed_row['sheet_details']) && '' !== $gscfff_feed_row['sheet_details']) {
    $gscfff_sheet_details = GSCFFF_Fluentform_Connector_Utility::decode_sheet_details($gscfff_feed_row['sheet_details']);
}

$gscfff_sheet_name = isset($gscfff_sheet_details['sheet-name']) ? esc_attr($gscfff_sheet_details['sheet-name']) : '';
$gscfff_sheet_id = isset($gscfff_sheet_details['sheet-id']) ? esc_attr($gscfff_sheet_details['sheet-id']) : '';
$gscfff_tab_name = isset($gscfff_sheet_details['sheet-tab-name']) ? esc_attr($gscfff_sheet_details['sheet-tab-name']) : '';
$gscfff_tab_id = isset($gscfff_sheet_details['tab-id']) ? esc_attr($gscfff_sheet_details['tab-id']) : '';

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
                <input type="hidden" id="feed-id" name="feed_id" value="<?php echo esc_attr($gscfff_feed_id); ?>">
                <input type="hidden" id="form-id" name="form_id" value="<?php echo esc_attr($gscfff_form_id); ?>">
                <input type="hidden" name="gscfff-ajax-nonce"
                    value="<?php echo esc_attr(wp_create_nonce('gscfff-ajax-nonce')); ?>">
                <input type="hidden" id="feed-name" name="feed-name"
                    value="<?php echo esc_attr($gscfff_feed_row['feed_name']); ?>">
                <!-- MANUAL METHOD OF 1st DiV -->
                <div class="gscfff-manual-section">
                    <div class="gscfff-bread-crumb">
                        <?php
                        $gscfff_back_url = add_query_arg(
                            array(
                                'page' => 'fluentform-google-sheet-config',
                                'tab' => 'google-sheet',
                            ),
                            admin_url('admin.php')
                        );
                        ?>

                        <a href="<?php echo esc_url($gscfff_back_url); ?>"
                            class="back-btn btn-spacer btn btn-primary text-decoration-none d-inline-flex align-center gap-10">
                            <svg width="10" height="10" viewBox="0 0 6 8" fill="#fff" xmlns="http://www.w3.org/2000/svg"
                                class="back-icon">
                                <path
                                    d="M5.27203 0.94L4.33203 0L0.332031 4L4.33203 8L5.27203 7.06L2.2187 4L5.27203 0.94Z"
                                    fill="#fff"></path>
                            </svg>
                            <?php echo esc_html__('Back to Feeds List', 'gsheetconnector-for-fluentform'); ?>
                        </a>
                    </div>


                    <?php
                    $gscfff_is_authenticated = false;
                    $gscfff_selected_method = '';
                    $gscfff_authenticated = get_option('gscfff_fluentform_manual_setting');

                    $gscfff_auth_method = get_option('gs_cf7_auth_method');
                    $gscfff_per = get_option('gscfff_fluentform_verify');
                    $gscfff_email_account = "";


                    // Check if the user is authenticated when saving existing API method
                    if (($gscfff_per == 'valid' && $gscfff_authenticated == 0)) {
                        $gscfff_google_sheet = new GSC_FluentForm_GoogleSheet();
                        $gscfff_email_account = $gscfff_google_sheet->gsheet_print_google_account_email();
                        if ($gscfff_email_account) {
                            $gscfff_is_authenticated = true;
                            $gscfff_selected_method = esc_html(__('Existing Client / Secret Key (Auto Setup)', 'gsheetconnector-for-fluentform'));
                        } else {
                            $gscfff_selected_method = esc_html(__('Auth Required', 'gsheetconnector-for-fluentform'));
                        }
                    } else {
                        $gscfff_selected_method = esc_html(__('Auth Required', 'gsheetconnector-for-fluentform'));
                    } ?>
                    <div class="gscfff-integration-box">
                        <div class="gsc-google-auth-card mt-30 mb-30">
                            <div>
                                <div class="heading mt-0 mb-30">
                                    <?php echo esc_html(__('Google Account Connection', 'gsheetconnector-for-fluentform')); ?>
                                    <span class="badge"><?php echo esc_attr($gscfff_selected_method); ?></span>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-20 justify-between align-center">

                                <div class="gsc-google-auth-left d-flex flex-wrap align-center gap-15">

                                    <div class="gsc-google-icon">G</div>

                                    <div class="connected-account">

                                        <div class="gsc-connected-left d-flex">

                                            <span class="gsc-connected-label">
                                                <?php echo esc_html(__('Connected Email Account', 'gsheetconnector-for-fluentform')); ?>
                                            </span>
                                            <span class="connected-account-manual gsc-connected-email">
                                                <?php echo esc_attr($gscfff_email_account); ?> </span>

                                        </div>

                                    </div>

                                </div>

                                <div class="gsc-google-auth-right">

                                    <div class="gsc-connected-pill">

                                        <span class="dot"></span>
                                        <?php echo esc_html(__('Connected', 'gsheetconnector-for-fluentform')); ?>

                                    </div>

                                </div>
                            </div>

                        </div>
                    </div>
                    <div class="feed-informtion-inner shadow-box mt-40 p-30">
                        <div class="heading mt-0">
                            <?php echo esc_html(__('Feed Details', 'gsheetconnector-for-fluentform')); ?>
                        </div>
                        <p><?php echo esc_html(__("Displays the form and feed information used for Google Sheets synchronization.", 'gsheetconnector-for-fluentform')); ?>

                        <div class="gsc-info-grid mt-20">
                            <div>
                                <div class="feed-info-heading mt-20" for="edit-sheet-name">
                                    <?php echo esc_html(__('Form ID', 'gsheetconnector-for-fluentform')); ?>
                                </div>
                                <div class="feed-info-sub-head fw-700">
                                    <?php echo isset($gscfff_feed_row['form_id']) ? esc_attr($gscfff_feed_row['form_id']) : ''; ?>
                                </div>
                            </div>
                            <div>
                                <div class="feed-info-heading mt-20" for="edit-sheet-name">
                                    <?php echo esc_html(__('Feed Name', 'gsheetconnector-for-fluentform')); ?>
                                </div>
                                <div class="feed-info-sub-head fw-700">
                                    <?php echo isset($gscfff_feed_row['feed_name']) ? esc_attr($gscfff_feed_row['feed_name']) : ''; ?>
                                </div>
                            </div>
                            <div>

                                <?php
                                $gscfff_form_name = '';

                                if (!empty($gscfff_feed_row['form_id'])) {
                                    $gscfff_form = wpFluent()
                                        ->table('fluentform_forms')
                                        ->where('id', intval($gscfff_feed_row['form_id']))
                                        ->first();

                                    if ($gscfff_form && !empty($gscfff_form->title)) {
                                        $gscfff_form_name = $gscfff_form->title;
                                    }
                                }
                                ?>

                                <div>
                                    <div class="feed-info-heading mt-20" for="edit-sheet-name">
                                        <?php echo esc_html__('Form Name', 'gsheetconnector-for-fluentform'); ?>
                                    </div>
                                    <div class="form-name-value feed-info-sub-head fw-700">
                                        <?php echo esc_html($gscfff_form_name); ?>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <div class="feed-info-heading mt-20" for="edit-sheet-name">
                                    <?php echo esc_html__('Timestamp', 'gsheetconnector-for-fluentform'); ?>

                                    <div class="form-name-value feed-info-sub-head fw-700">
                                        <?php
                                        $gscfff_date_format = get_option('date_format') . ' ' . get_option('time_format');
                                        $gscfff_timezone = wp_timezone_string();
                                        // created_at is stored in UTC; convert to the site's configured timezone.
                                        $gscfff_created_ts = strtotime($gscfff_feed_row['created_at'] . ' UTC');

                                        echo esc_html(
                                            ($gscfff_created_ts
                                                ? wp_date($gscfff_date_format, $gscfff_created_ts)
                                                : $gscfff_feed_row['created_at'])
                                            . ' (' . $gscfff_timezone . ')'
                                        );
                                        ?>
                                    </div>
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
                                        for="edit-sheet-name"><?php echo esc_html(__('Google Spreadsheet name', 'gsheetconnector-for-fluentform')); ?>
                                        <span class="tooltip"
                                            data-tooltip="<?php echo esc_html(__("Enter the exact name of your Google Spreadsheet (as shown in Google Sheets).", "gsheetconnector-for-fluentform")); ?>"
                                            data-tooltip-pos="right" data-tooltip-length="medium">
                                            <i class="fa-solid fa-circle-question help-icon"></i>
                                        </span>
                                    </label>
                                    <input type="text" class="form-control" id="edit-sheet-name"
                                        name="gscf-ff[sheet-name-custom]"
                                        value="<?php echo esc_attr($gscfff_sheet_name); ?>">
                                </div>
                            </div>
                            <div class="col-6 res-top-20">
                                <div class="form-group field-row mr-10">
                                    <label
                                        for="edit-sheet-id"><?php echo esc_html(__('Google Spreadsheet ID', 'gsheetconnector-for-fluentform')); ?>
                                        <span class="tooltip"
                                            data-tooltip="<?php echo esc_html(__("Paste the Spreadsheet ID from your Google Sheet URL. (Example: ", "gsheetconnector-for-fluentform")); ?> https://docs.google.com/spreadsheets/d/**SPREADSHEET_ID**/edit)"
                                            data-tooltip-pos="right" data-tooltip-length="medium">
                                            <i class="fa-solid fa-circle-question help-icon"></i>
                                        </span>
                                    </label>
                                    <input type="text" class="form-control" id="edit-sheet-id"
                                        name="gscf-ff[sheet-id-custom]"
                                        value="<?php echo esc_attr($gscfff_sheet_id); ?>">
                                </div>
                            </div>
                            <div class="col-6 mt-20">
                                <div class="form-group field-row mr-10">
                                    <label
                                        for="edit-tab-name"><?php echo esc_html(__('Google Spreadsheet Tab Name', 'gsheetconnector-for-fluentform')); ?>
                                        <span class="tooltip"
                                            data-tooltip="<?php echo esc_html(__("Enter the exact sheet tab name (e.g., Sheet1) from the bottom of your Google Spreadsheet.", "gsheetconnector-for-fluentform")); ?>"
                                            data-tooltip-pos="right" data-tooltip-length="medium">
                                            <i class="fa-solid fa-circle-question help-icon"></i>
                                        </span>
                                    </label>
                                    <input type="text" class="form-control" id="edit-tab-name"
                                        name="gscf-ff[sheet-tab-name-custom]"
                                        value="<?php echo esc_attr($gscfff_tab_name); ?>">
                                </div>
                            </div>
                            <div class="col-6 mt-20">
                                <div class="form-group field-row mr-10">
                                    <label
                                        for="edit-tab-id"><?php echo esc_html(__('Google Spreadsheet Tab ID', 'gsheetconnector-for-fluentform')); ?>
                                        <span class="tooltip"
                                            data-tooltip="<?php echo esc_html(__("Get the Tab ID from your sheet URL after gid=.", "gsheetconnector-for-fluentform")); ?>"
                                            data-tooltip-pos="right" data-tooltip-length="medium">
                                            <i class="fa-solid fa-circle-question help-icon"></i>
                                        </span>
                                    </label>
                                    <input type="text" class="form-control" id="edit-tab-id"
                                        name="gscf-ff[tab-id-custom]" value="<?php echo esc_attr($gscfff_tab_id); ?>">
                                </div> <!-- field row #end -->
                            </div>

                            <?php if ((isset($gscfff_sheet_id) && $gscfff_sheet_id != "") && (isset($gscfff_tab_id) && $gscfff_tab_id != "")) { ?>
                                <div class="sheet-url field-row mt-30 mr-20">
                                    <a class="sheet-url-fluentform  common-sheet-url text-decoration-none ml-ten-btn"
                                        href="https://docs.google.com/spreadsheets/d/<?php echo esc_attr($gscfff_sheet_id); ?>/edit#gid=<?php echo esc_attr($gscfff_tab_id); ?>"
                                        target="_blank"
                                        hover-tooltip="<?php echo esc_attr__('View Spreadsheet', 'gsheetconnector-for-fluentform'); ?>">
                                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none"
                                            xmlns="http://www.w3.org/2000/svg">
                                            <path
                                                d="M12 5C6.5 5 2 12 2 12C2 12 6.5 19 12 19C17.5 19 22 12 22 12C22 12 17.5 5 12 5Z"
                                                stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                                stroke-linejoin="round" />
                                            <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="2" />
                                        </svg>
                                    </a>
                                    <span
                                        class="sheet-url-fluentform common-sheet-url text-dark fw-700 download-spreadsheet ml-20"
                                        hover-tooltip="Spreadsheet Download (PRO)">
                                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none"
                                            xmlns="http://www.w3.org/2000/svg">
                                            <path d="M12 4V15" stroke="currentColor" stroke-width="2"
                                                stroke-linecap="round"></path>
                                            <path d="M7 10L12 15L17 10" stroke="currentColor" stroke-width="2"
                                                stroke-linecap="round" stroke-linejoin="round"></path>
                                            <path d="M5 20H19" stroke="currentColor" stroke-width="2"
                                                stroke-linecap="round"></path>
                                        </svg>
                                    </span>
                                </div>
                                <?php
                            }
                            ?>

                            <?php $gscfff_auth_method = get_option('gscfff_fluentform_manual_setting', '0'); ?>
                            <div class="sheet-url field-row mt-30" id="sheet-url">
                                <input type="submit" name="execute-edit-feed-fluentform" id="execute-save"
                                    class="btn btn-primary common-disable"
                                    value="<?php echo esc_html('Save Settings'); ?>">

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
                                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#28a745"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M5 19c-1 1-2 1-3 1 0-1 0-2 1-3l4-4"></path>
                                        <path d="M14 3l7 7"></path>
                                        <path d="M9 18l-4 4"></path>
                                        <path d="M15 3c2 0 6 4 6 6-2 2-6 6-8 8l-6-6c2-2 6-8 8-8z"></path>
                                        <circle cx="15" cy="9" r="1.5"></circle>
                                    </svg>

                                </div>

                                <div>
                                    <div class="unlock-header">
                                        <?php echo esc_html(__('Unlock Advanced Features with Form Feeds', 'gsheetconnector-for-fluentform')); ?>
                                    </div>
                                    <span class="gsc-pro-badge">
                                        <?php echo esc_html(__('FREE users get special upgrade pricing', 'gsheetconnector-for-fluentform')); ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Feature Tabs -->
                            <div class="gsc-pro-tabs pt-20 pb-20 pl-20 pr-20">
                                <div>
                                    <div class="mb-20"><a
                                            href="#auto-googlesheet-configuration"><?php echo esc_html(__('Automatically Google Sheet Configuration', 'gsheetconnector-for-fluentform')); ?></a>
                                    </div>
                                    <div class="gsc-pro-grid">
                                        <ul>
                                            <li><?php esc_html_e('Auto fetch Google Sheets list', 'gsheetconnector-for-fluentform'); ?>
                                            </li>
                                            <li><?php esc_html_e('Auto detect sheet tabs', 'gsheetconnector-for-fluentform'); ?>
                                            </li>
                                            <li><?php esc_html_e('One-click configuration', 'gsheetconnector-for-fluentform'); ?>
                                            </li>
                                            <li><?php esc_html_e('Real-time entry sync', 'gsheetconnector-for-fluentform'); ?>
                                            </li>
                                        </ul>
                                    </div>
                                </div>

                                <div>
                                    <div class="mb-20"><a
                                            href="#field-mapping"><?php echo esc_html(__('Select Fields to Sync', 'gsheetconnector-for-fluentform')); ?></a>
                                    </div>
                                    <div class="gsc-pro-grid">
                                        <ul>
                                            <li><?php esc_html_e('Drag & drop field reordering', 'gsheetconnector-for-fluentform'); ?>
                                            </li>
                                            <li><?php esc_html_e('Rename column headers', 'gsheetconnector-for-fluentform'); ?>
                                            </li>
                                            <li><?php esc_html_e('Select specific fields to sync', 'gsheetconnector-for-fluentform'); ?>
                                            </li>
                                        </ul>
                                    </div>
                                </div>

                                <div>
                                    <div class="mb-20"><a
                                            href="#header-settings-sheet-sorting"><?php echo esc_html(__('Header Settings & Sheet Sorting', 'gsheetconnector-for-fluentform')); ?></a>
                                    </div>
                                    <div class="gsc-pro-grid">
                                        <ul>
                                            <li><?php esc_html_e('Freeze header row', 'gsheetconnector-for-fluentform'); ?>
                                            </li>
                                            <li><?php esc_html_e('Custom font styling', 'gsheetconnector-for-fluentform'); ?>
                                            </li>
                                            <li><?php esc_html_e('Header & row color control', 'gsheetconnector-for-fluentform'); ?>
                                            </li>
                                            <li><?php esc_html_e('Sort by any column', 'gsheetconnector-for-fluentform'); ?>
                                            </li>
                                        </ul>
                                    </div>
                                </div>

                                <div>
                                    <div class="mb-20"><a
                                            href="#spreadsheet-download-sync"><?php echo esc_html(__('Spreadsheet Download & Google Sheets Sync', 'gsheetconnector-for-fluentform')); ?></a>
                                    </div>
                                    <div class="gsc-pro-grid">
                                        <ul>
                                            <li><?php esc_html_e('Download spreadsheet as file', 'gsheetconnector-for-fluentform'); ?>
                                            </li>
                                            <li><?php esc_html_e('Bulk sync past entries', 'gsheetconnector-for-fluentform'); ?>
                                            </li>
                                            <li><?php esc_html_e('Date range sync', 'gsheetconnector-for-fluentform'); ?>
                                            </li>
                                            <li><?php esc_html_e('Real-time entry updates', 'gsheetconnector-for-fluentform'); ?>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- CTA -->
                            <div class="gsc-pro-footer text-center">
                                <a href="https://www.gsheetconnector.com/fluent-forms-google-sheet-connector-pro"
                                    target="_blank" class="btn btn-primary text-decoration-none link-hover-white">
                                    <?php echo esc_html(__('Upgrade to Unlock', 'gsheetconnector-for-fluentform')); ?>
                                </a>
                            </div>

                        </div>
                        <!----End Pro Feed Setting Features----->


                        <div class="system-debug-logs" id="opener">
                            <a href="https://www.gsheetconnector.com/fluent-forms-google-sheet-connector-pro"
                                class="pro-link" target="_blank" style="text-decoration: none;"></a>
                            <div class="auto-section shadow-box mt-40 p-30" id="auto-googlesheet-configuration"
                                name="auto-googlesheet-configuration" style="display:block;">
                                <div class="gsc-fields">
                                    <div class="sheet-details">
                                        <div class="heading mt-0">
                                            <?php echo esc_html(__('Automatic Google Sheets Configuration', 'gsheetconnector-for-fluentform')); ?>
                                            <span class="pro-ver">
                                                <?php esc_html_e('PRO', 'gsheetconnector-for-fluentform'); ?>
                                            </span>
                                        </div>
                                        <p>
                                            <?php echo esc_html(__("Automatically configure your Google Sheets and start syncing form submissions in real time.", 'gsheetconnector-for-fluentform')); ?>
                                        </P>
                                        <div class="row">
                                            <div class="col-4">
                                                <div class="mr-10">
                                                    <label>
                                                        <?php echo esc_html(__('Google Spreadsheet name', 'gsheetconnector-for-fluentform')); ?>
                                                    </label>
                                                    <select name="gscf-ff[gsc-fluentform-sheet-id]"
                                                        class="auto-select-display w-100 mt-5"
                                                        id="gsc-fluentform-sheet-id">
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
                                                <label>
                                                    <?php echo esc_html(__('Google Spreadsheet Tab Name', 'gsheetconnector-for-fluentform')); ?>
                                                </label>
                                                <select name="gscf-ff[gs-sheet-tab-name]"
                                                    class="auto-select-display w-100 mt-5" id="gscfff-sheet-tab-name">
                                                    <option value="">
                                                        <?php echo esc_html(__('Select', 'gsheetconnector-for-fluentform')); ?>
                                                    </option>

                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="gsc-sheet-actions flex-wrap gap-12 gsc-sheet-card-status">
                                    <div>
                                        <div class="heading mt-0 mb-0">
                                            <?php echo esc_html__('Fetch Sheets', 'gsheetconnector-for-fluentform'); ?>
                                        </div>

                                        <p class="gscelementorform-sync-row mt-20">
                                            <?php esc_html_e('Spreadsheet Name and URL not showing?', 'gsheetconnector-for-fluentform'); ?>
                                            <a id="gscelementorform-sync" data-init="yes" class="sync-button">
                                                <?php esc_html_e('Click Here', 'gsheetconnector-for-fluentform'); ?>
                                            </a>
                                            <?php esc_html_e('to fetch sheets.', 'gsheetconnector-for-fluentform'); ?>
                                            <span class="loading-sign">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <?php
                            global $wpdb;
                            $gscfff_form_row = $wpdb->get_row(
                                $wpdb->prepare("SELECT form_fields FROM {$wpdb->prefix}fluentform_forms WHERE id = %d", $gscfff_form_id)
                            );
                            $gscfff_form_config = json_decode($gscfff_form_row->form_fields, true);
                            // Start with system fields
                            $gscfff_field_labels = ['Submission ID' => 'Submission ID'];
                            foreach ($gscfff_form_config['fields'] as $gscfff_field) {
                                // 1. Handle direct field
                                $gscfff_name = $gscfff_field['attributes']['name'] ?? '';
                                $gscfff_admin_label = $gscfff_field['settings']['admin_field_label'] ?? '';
                                $gscfff_label = $gscfff_field['settings']['label'] ?? '';
                                $gscfff_title = $gscfff_field['editor_options']['title'] ?? '';
                                $gscfff_final_label = $gscfff_admin_label ?: ($gscfff_label ?: $gscfff_title ?: $gscfff_name);

                                if ($gscfff_name) {
                                    $gscfff_field_labels[$gscfff_name] = $gscfff_final_label;
                                }
                                // Handle if subfields exist inside "fields"
                                if (!empty($gscfff_field['fields']) && is_array($gscfff_field['fields'])) {
                                    foreach ($gscfff_field['fields'] as $gscfff_sub_field) {
                                        $gscfff_sub_name = $gscfff_sub_field['attributes']['name'] ?? '';
                                        $gscfff_sub_admin_label = $gscfff_sub_field['settings']['admin_field_label'] ?? '';
                                        $gscfff_sub_label = $gscfff_sub_field['settings']['label'] ?? '';
                                        $gscfff_sub_title = $gscfff_sub_field['editor_options']['title'] ?? '';
                                        $gscfff_final_sub_label = $gscfff_sub_admin_label ?: ($gscfff_sub_label ?: $gscfff_sub_title ?: $gscfff_sub_name);

                                        if ($gscfff_sub_name) {
                                            $gscfff_field_labels[$gscfff_sub_name] = $gscfff_final_sub_label;
                                        }
                                    }
                                }
                                // 3. Handle fields nested inside columns
                                if (!empty($gscfff_field['columns']) && is_array($gscfff_field['columns'])) {
                                    foreach ($gscfff_field['columns'] as $gscfff_column) {
                                        if (!empty($gscfff_column['fields']) && is_array($gscfff_column['fields'])) {
                                            foreach ($gscfff_column['fields'] as $gscfff_col_field) {
                                                $gscfff_col_name = $gscfff_col_field['attributes']['name'] ?? '';

                                                $gscfff_col_label = $gscfff_col_field['settings']['label'] ?? '';

                                                $gscfff_final_col_label = $gscfff_col_label ?: ($gscfff_col_label ?: $gscfff_col_name ?: $gscfff_col_name);

                                                if ($gscfff_col_name) {
                                                    $gscfff_field_labels[$gscfff_col_name] = $gscfff_final_col_label;
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                            ?>
                            <div class="feed-setting-pro-wrapper">
                                <div class="form-fields-list gscfff-list-set shadow-box mt-40 p-30" id="field-mapping"
                                    name="field-mapping">
                                    <div class="gscfff-color-code">
                                        <div class="color-ffgs">
                                            <div class="heading mt-0 ">
                                                <?php echo esc_html__('Select Fields to Sync', 'gsheetconnector-for-fluentform'); ?>
                                                <span class="pro-ver">
                                                    <?php esc_html_e('PRO', 'gsheetconnector-for-fluentform'); ?>
                                                </span>
                                            </div>
                                            <p class="gsc-pro-desc">
                                                <?php echo esc_html(__('Enable the fields you want to send to Google Sheets and rename columns if needed.', 'gsheetconnector-for-fluentform')); ?>
                                            </p>

                                        </div>
                                        <div class="gscfff-color-code d-flex align-center gap-20 pt-10">
                                            <div class="color-ffgs field-type-form">
                                                <span class="field-list-pill align-center fw-700">
                                                    <?php echo esc_html(__('Field List', 'gsheetconnector-for-fluentform')); ?>
                                                </span>

                                            </div>
                                            <div class="color-ffgs field-type-system">
                                                <span class="align-center fw-700">
                                                    <?php echo esc_html(__('Submission Info', 'gsheetconnector-for-fluentform')); ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="toggle-button select-all-toggle gsc-pro-content">
                                        <div class="pt-30 select-all-field">
                                            <label class="switch">
                                                <input type="checkbox" id="select-all-checkbox" checked>
                                                <span class="slider round button-toggle"></span>
                                            </label>
                                            <span class="label-text">
                                                <?php echo esc_html__('Select All Fields', 'gsheetconnector-for-fluentform'); ?>
                                            </span>
                                        </div>
                                        <div id="gscfff-sortable" class="ui-sortable">
                                            <?php
                                            global $wpdb;
                                            $gscfff_form_row = $wpdb->get_row(
                                                $wpdb->prepare("SELECT form_fields FROM {$wpdb->prefix}fluentform_forms WHERE id = %d", $gscfff_form_id)
                                            );
                                            $gscfff_form_config = array();
                                            if ($gscfff_form_row && !empty($gscfff_form_row->form_fields)) {
                                                $gscfff_form_config = json_decode($gscfff_form_row->form_fields, true);
                                            }
                                            $gscfff_Submission_tags = array(
                                                'Submission ID' => 'Submission ID',
                                                'Client IP' => 'Client IP',
                                                'Source URL' => 'Source URL',
                                                'User Agent' => 'User Agent',
                                                'Device' => 'Device',
                                                'User' => 'User',
                                                'Date & Time' => 'Date & Time',
                                            );
                                            // Start with submission tags
                                            $gscfff_field_labels = array();
                                            // Then add form fields
                                            if (!empty($gscfff_form_config['fields']) && is_array($gscfff_form_config['fields'])) {
                                                foreach ($gscfff_form_config['fields'] as $gscfff_field) {
                                                    $gscfff_admin_label = $gscfff_field['settings']['admin_field_label'] ?? '';
                                                    $gscfff_label = $gscfff_field['settings']['label'] ?? '';
                                                    $gscfff_final_label = !empty($gscfff_label) ? $gscfff_label : $gscfff_admin_label;
                                                    if (!empty($gscfff_final_label)) {
                                                        $gscfff_field_labels[$gscfff_final_label] = $gscfff_final_label;
                                                    }
                                                }
                                            }
                                            // Merge both arrays — default fields first, then form fields
                                            $gscfff_form_merged_array = array_merge($gscfff_Submission_tags, $gscfff_field_labels);
                                            $gscfff_final_array = array();
                                            if (!empty($gscfff_saved_header_names)) {

                                                // Loop through $gscfff_saved_header_names and keep its order
                                                foreach ($gscfff_saved_header_names as $gscfff_key => $gscfff_value) {
                                                    if (isset($gscfff_form_merged_array[$gscfff_key])) {
                                                        $gscfff_final_array[$gscfff_key] = $gscfff_saved_header_names[$gscfff_key];
                                                    }
                                                }

                                                foreach ($gscfff_form_merged_array as $gscfff_key => $gscfff_value) {
                                                    if (!isset($gscfff_final_array[$gscfff_key])) {
                                                        $gscfff_final_array[$gscfff_key] = $gscfff_form_merged_array[$gscfff_key];
                                                    }
                                                }
                                            }
                                            if (!empty($gscfff_final_array)) {
                                                $gscfff_form_merged_array = $gscfff_final_array;
                                            } else {
                                                $gscfff_form_merged_array = $gscfff_form_merged_array;
                                            }
                                            foreach ($gscfff_form_merged_array as $gscfff_key => $gscfff_label) {
                                                $gscfff_field_label = $gscfff_key;
                                                $gscfff_is_selected = $gscfff_header_name_value = $gscfff_header_name = "";
                                                $gscfff_is_disabled = '';
                                                $gscfff_cursor_not_allow = '';

                                                if (!empty($gscfff_saved_header_names) && array_key_exists($gscfff_field_label, $gscfff_saved_header_names)) {
                                                    $gscfff_header_name_value = $gscfff_saved_header_names[$gscfff_field_label];
                                                }

                                                if (!empty($gscfff_header_name_value)) {
                                                    $gscfff_header_name = $gscfff_header_name_value;
                                                } else {
                                                    $gscfff_header_name = $gscfff_field_label;
                                                }
                                                if ($gscfff_key == "Submission ID") {
                                                    $gscfff_cursor_not_allow = 'disable-cursor';
                                                }

                                                $gscfff_non_sortable_class = ($gscfff_key == "Submission ID") ? ' non-sortable disable-submission-id ui-sortable-handle' : '';
                                                echo '<div class="card form-field-toggle non-sortable disable-submission-id ui-sortable-handle">';
                                                echo '<div class="card-content">';

                                                $gscfff_is_special_tag = in_array(
                                                    $gscfff_key,
                                                    array(
                                                        'Submission ID',
                                                        'User ID',
                                                        'Client IP',
                                                        'Source URL',
                                                        'User Agent',
                                                        'Device',
                                                        'User',
                                                        'Date & Time',
                                                    ),
                                                    true
                                                );

                                                if ($gscfff_is_special_tag) {
                                                    echo '<div class="toggle-button special_mail_tags_bg justify-between">';
                                                    $gscfff_is_selected = 'unchecked';
                                                } else {
                                                    echo '<div class="toggle-button field_list_bg justify-between">';
                                                    $gscfff_is_selected = 'checked';
                                                }
                                                echo '<span class="drag-icon">
                                                <svg width="14" height="14" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <circle cx="6" cy="5" r="1.5" fill="currentColor"></circle>
                                                <circle cx="14" cy="5" r="1.5" fill="currentColor"></circle>
                                                <circle cx="6" cy="10" r="1.5" fill="currentColor"></circle>
                                                <circle cx="14" cy="10" r="1.5" fill="currentColor"></circle>
                                                <circle cx="6" cy="15" r="1.5" fill="currentColor"></circle>
                                                <circle cx="14" cy="15" r="1.5" fill="currentColor"></circle>
                                                </svg>
                                            </span>';
                                                echo '<div class="form-field-toggle">';

                                                echo '<span class="label-text card-label">' . esc_attr($gscfff_key) . '</span>';
                                                echo '<span class="card-sublabel">' . esc_html($gscfff_key) . '</span></div>';

                                                echo '<div class="info-row">';
                                                echo '<input type="text" class="field-input" value="' . esc_attr($gscfff_field_label) . '">';
                                                echo '</div>';

                                                echo '<input type="text"
                                                class="field-input  d-none"
                                                name="sheet_header_names[' . esc_attr($gscfff_field_label) . ']"
                                                value="' . esc_attr($gscfff_header_name) . '"
                                                >';

                                                if ($gscfff_key !== 'Submission ID') {
                                                    echo '<i class="dashicons dashicons-edit field-edit-icon" role="button" tabindex="0" aria-label="' . esc_attr__('Edit label', 'gsheetconnector-for-fluentform') . '"></i>';
                                                }

                                                if ($gscfff_key === 'Submission ID') {

                                                    echo '<input type="hidden" name="sheet_header[' . esc_attr($gscfff_key) . ']" value="1">';
                                                    echo '<label class="switch">';
                                                    echo '<input type="checkbox" class="toggle-input" checked disabled>';
                                                    echo '<span class="slider round button-toggle"></span>';
                                                    echo '</label>';
                                                } elseif ($gscfff_is_special_tag) {

                                                    echo '<input type="hidden" name="sheet_header[' . esc_attr($gscfff_key) . ']" value="0">';
                                                    echo '<label class="switch">';
                                                    echo '<input type="checkbox" class="toggle-input" disabled>';
                                                    echo '<span class="slider round button-toggle"></span>';
                                                    echo '</label>';
                                                } else {

                                                    echo '<input type="hidden" name="sheet_header[' . esc_attr($gscfff_key) . ']" value="1">';
                                                    echo '<label class="switch">';
                                                    echo '<input type="checkbox" class="toggle-input" checked disabled>';
                                                    echo '<span class="slider round button-toggle"></span>';
                                                    echo '</label>';
                                                }
                                                echo '</div></div></div>';
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </div>
                                <!-- conditional local start  -->
                                <div class="card-gs misc-card shadow-box mt-40 p-30">
                                    <div class="cd-faq-items">
                                        <ul id="basics" class="cd-faq-group">
                                            <li class="">
                                                <div class="cd-faq-content" style="display: block">
                                                    <div class="gs-demo-fields gs-third-block">
                                                        <div class="misc-conditional-row">
                                                            <div class="misc-options-wrapper">

                                                                <div class="d-flex align-items-center justify-between">


                                                                    <div class="heading mt-0 mb-0">
                                                                        <?php echo esc_html(__('Conditional Logic', 'gsheetconnector-for-fluentform')); ?>
                                                                        <span
                                                                            class="pro-ver"><?php esc_html_e('PRO', 'gsheetconnector-for-fluentform'); ?></span>
                                                                    </div>
                                                                    <label for="enable-conditional-logic"
                                                                        class="switch">
                                                                        <input type="checkbox"
                                                                            class="gscfrmd-conditional-toggle"
                                                                            name="gscf-frmn[enable_conditional_logic]"
                                                                            id="enable-conditional-logic" value="1"
                                                                            checked disabled>
                                                                        <span class="slider round button-toggle"></span>
                                                                    </label>
                                                                </div>
                                                                <div class="gscfrmd-misc-conditional-inner" style="">
                                                                    <p class="mb-30 mt-20">
                                                                        <?php esc_html_e('The Enable Conditional Logic option in the field settings allows you to create rules to dynamically display or hide the submission to google sheet based on values.', 'gsheetconnector-for-fluentform'); ?>
                                                                    </p>
                                                                    <div>
                                                                        <?php esc_html_e('Process this feed if', 'gsheetconnector-for-fluentform'); ?>
                                                                        <select
                                                                            name="gscf-frmn[enable_conditional_logic_type]"
                                                                            class="enableConditionalLogic conditional-logic"
                                                                            disabled>
                                                                            <option value="all" selected="selected">
                                                                                All</option>
                                                                            <option value="any">
                                                                                Any </option>
                                                                        </select>
                                                                        <?php esc_html_e('of the following match:', 'gsheetconnector-for-fluentform'); ?>
                                                                    </div>
                                                                    <div class="conditional-logic-container mt-30">
                                                                        <div
                                                                            class="conditional-logic-row d-flex flex-wrap gap-10 mb-10">
                                                                            <select
                                                                                name="gscf-frmn[conditional][0][enable_conditional_logic_field_name]"
                                                                                class="enableConditionalLogic conditional-field"
                                                                                disabled>

                                                                            </select>
                                                                            <select
                                                                                name="gscf-frmn[conditional][0][enable_conditional_logic_rule_select]"
                                                                                class="enableConditionalLogic conditional-operator"
                                                                                disabled>
                                                                                <option value="is" selected="selected">
                                                                                    is </option>
                                                                                <option value="isnot">
                                                                                    is not </option>
                                                                                <option value="greaterthan">
                                                                                    greater than </option>
                                                                                <option value="lessthan">
                                                                                    less than </option>
                                                                                <option value="contains">
                                                                                    contains </option>
                                                                                <option value="starts_with">
                                                                                    starts with </option>
                                                                                <option value="ends_with">
                                                                                    ends with </option>
                                                                            </select>

                                                                            <input type="text"
                                                                                name="gscf-frmn[conditional][0][enable_conditional_logic_rule_value]"
                                                                                value="" placeholder="Enter a value"
                                                                                class="enableConditionalLogic conditional-value"
                                                                                readonly>

                                                                            <button type="button"
                                                                                class="add_field_choice circle-plus"
                                                                                title="Add rule" disabled>+</button>
                                                                            <button type="button"
                                                                                class="remove_field_choice circle-minus"
                                                                                title="Remove rule"
                                                                                style="display: none;">−</button>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </li>
                                        </ul>
                                    </div>
                                </div>

                                <!-- conditional local end -->
                                <div class="freez_order_sort form-fields-list gscfff-list-set shadow-box mt-40 p-30">
                                    <div id="header-settings-sheet-sorting" name="header-settings-sheet-sorting">
                                        <div class="heading mt-0">
                                            <?php echo esc_html(__('Header Settings', 'gsheetconnector-for-fluentform')); ?>
                                            <span
                                                class="pro-ver"><?php esc_html_e('PRO', 'gsheetconnector-for-fluentform'); ?></span>
                                        </div>
                                        <p><?php echo esc_html(__('Customize the appearance and behavior of your sheet headers and rows for better readability and organization.', 'gsheetconnector-for-fluentform')); ?>
                                        </p>
                                        <!-- SECTION 1: Header Behavior -->

                                        <div class="header-styling-sheet d-flex gap-20">
                                            <div class="settings-card mb-20 w-100 bg-white">
                                                <div class="mt-0 header-settings-ineer-size fw-600 mb-20">
                                                    <?php echo esc_html(__('Header Behavior', 'gsheetconnector-for-fluentform')); ?>
                                                </div>
                                                <div class="gscfrmnt-cards gscfrmnt-card setting-row">
                                                    <div
                                                        class="toggle-button freeze-header-toggle d-flex align-items-center justify-between mb-15">
                                                        <span
                                                            class="label-text fw-400"><?php echo esc_html(__('Freeze Header', 'gsheetconnector-for-fluentform')); ?></span>
                                                        <label class="switch">
                                                            <input type="checkbox" id="freeze-header-checkbox"
                                                                name="gscf-ff[freeze_header]" value="true" checked
                                                                disabled>
                                                            <span class="slider round button-toggle"></span>
                                                        </label>
                                                    </div>
                                                </div>
                                                <div class="gscfrmnt-cards gscfrmnt-card setting-row">
                                                    <div
                                                        class="toggle-button freeze-column-toggle d-flex align-items-center justify-between mb-15">
                                                        <span
                                                            class="label-text fw-400"><?php echo esc_html(__('Freeze Column', 'gsheetconnector-for-fluentform')); ?></span>
                                                        <label class="switch">
                                                            <input type="checkbox" id="freeze-column-checkbox"
                                                                name="gscf-ff[freeze_column]" value="true" checked
                                                                disabled>
                                                            <span class="slider round button-toggle"></span>
                                                        </label>
                                                    </div>
                                                </div>
                                                <div class="sheet_sorting sheet_formatting">
                                                    <div class="gscfrmnt-cards">
                                                        <div
                                                            class="toggle-button sheet-sorting-toggle d-flex align-items-center justify-between">
                                                            <span
                                                                class="label-text fw-400"><?php echo esc_html(__('Sheet Sorting', 'gsheetconnector-for-fluentform')); ?></span>
                                                            <label class="switch" for="sheet-sorting-checkbox">
                                                                <input type="checkbox" id="sheet-sorting-checkbox"
                                                                    name="gscf-ff[sheet_sorting]" value="1" checked
                                                                    disabled>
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
                                                                <select id="sort-column-name"
                                                                    name="gscf-ff[sort_column]" disabled>
                                                                </select>
                                                            </div>
                                                            <div class="gscfrmnt-row form-group">
                                                                <label
                                                                    for="sort-order"><?php echo esc_html__('Sort Order', 'gsheetconnector-for-fluentform'); ?></label>
                                                                <select id="sort-order" name="gscf-ff[sort_order]"
                                                                    disabled>
                                                                    <option value="ASCENDING">
                                                                        <?php echo esc_html__('Ascending', 'gsheetconnector-for-fluentform'); ?>
                                                                    </option>
                                                                    <option value="DESCENDING">
                                                                        <?php echo esc_html__('Descending', 'gsheetconnector-for-fluentform'); ?>
                                                                    </option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="mt-0 header-settings-ineer-size fw-600 mb-20">
                                                    <?php echo esc_html__('Header Style', 'gsheetconnector-for-fluentform'); ?>
                                                </div>
                                                <div class="sheet_formatting setting-row">
                                                    <div class="gscfrmnt-sheet_formatting gscfrmnt-sheet_formatting">
                                                        <div
                                                            class="toggle-button sheet_formatting-header-toggle d-flex align-items-center justify-between mb-15">
                                                            <span
                                                                class="label-texts  fw-400"><?php echo esc_html(__('Header Appearance', 'gsheetconnector-for-fluentform')); ?>
                                                            </span>
                                                            <label class="switch"
                                                                for="sheet_formatting-header-checkbox">
                                                                <input type="checkbox"
                                                                    id="sheet_formatting-header-checkbox"
                                                                    name="gscf-ff[sheet_formatting_header]" value="1"
                                                                    checked disabled>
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
                                                                    <label class="style-btn active"><input
                                                                            type="checkbox" name="font_styles[]"
                                                                            class="toggle-input active" value="normal"
                                                                            disabled>
                                                                        <?php echo esc_html__('Normal', 'gsheetconnector-for-fluentform'); ?></label>
                                                                    <label class="style-btn"><input type="checkbox"
                                                                            name="font_styles[]" value="italic">
                                                                        <?php echo esc_html__('Italic', 'gsheetconnector-for-fluentform'); ?></label>
                                                                    <label class="style-btn"><input type="checkbox"
                                                                            name="font_styles[]" value="bold">
                                                                        <?php echo esc_html__('Bold', 'gsheetconnector-for-fluentform'); ?></label>
                                                                </div>
                                                            </div>

                                                            <div class="font-size row-format form-group">
                                                                <label
                                                                    for="font-size"><?php echo esc_html__('Font Size', 'gsheetconnector-for-fluentform'); ?></label>
                                                                <input type="number" id="font-size"
                                                                    name="gscf-ff[font_size]" value="" disabled> px
                                                            </div>
                                                            <div class="font-color row-format form-group">
                                                                <label
                                                                    for="font-color"><?php echo esc_html__('Font Color', 'gsheetconnector-for-fluentform'); ?></label>
                                                                <input type="color" id="font-color"
                                                                    name="gscf-ff[font_color]"
                                                                    class="bg-color-set-input" value="" disabled>
                                                            </div>

                                                            <div
                                                                class="gscfrmnt-cards-sbg gscfrmnt-cards-sbg form-group">

                                                                <label for="gscfrmnt-header-color"
                                                                    class="button-gscfrmnt-toggle-color"></label>
                                                                <label>
                                                                    <?php echo esc_html__('Header Background', 'gsheetconnector-for-fluentform'); ?>
                                                                </label>
                                                                <input type="color" id="header-color"
                                                                    name="gscf-ff[header-color]"
                                                                    class="bg-color-set-input" value="" disabled>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <!-- SECTION 2: Header Appearance -->
                                            <div class="settings-card  mb-20 w-100 bg-white">
                                                <div class="mt-0 header-settings-ineer-size fw-600 mb-20">
                                                    <?php echo esc_html__('Row Style', 'gsheetconnector-for-fluentform'); ?>
                                                </div>

                                                <!-- SECTION 3: Row Appearance -->
                                                <div class="sheet_formatting">
                                                    <div
                                                        class="gscfrmnt-sheet_formatting_row gscfrmnt-sheet_formatting_row">
                                                        <div
                                                            class="toggle-button sheet_formatting-row-toggle d-flex align-items-center justify-between">
                                                            <span
                                                                class="label-texts  fw-400"><?php echo esc_html__('Row Appearance', 'gsheetconnector-for-fluentform'); ?>
                                                            </span>
                                                            <label class="switch" for="sheet_formatting-row-checkbox">
                                                                <input type="checkbox"
                                                                    id="sheet_formatting-row-checkbox"
                                                                    name="gscf-ff[sheet_formatting_row]" value="1"
                                                                    checked disabled>
                                                                <span class="slider round button-toggle"></span>
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <div class="font-styling-settings-row"
                                                        id="font-styling-settings-row">
                                                        <div class="settings-grid">
                                                            <div class="font-style row-format form-group">
                                                                <label><?php echo esc_html__('Font Style', 'gsheetconnector-for-fluentform'); ?></label>
                                                                <div class="d-flex gap-5">
                                                                    <label class="style-btn active"><input
                                                                            type="checkbox" name="font_styles[]"
                                                                            class="toggle-input active" value="normal"
                                                                            disabled>
                                                                        <?php echo esc_html__('Normal', 'gsheetconnector-for-fluentform'); ?></label>
                                                                    <label class="style-btn"><input type="checkbox"
                                                                            name="font_styles[]" value="italic"
                                                                            disabled>
                                                                        <?php echo esc_html__('Italic', 'gsheetconnector-for-fluentform'); ?></label>
                                                                    <label class="style-btn"><input type="checkbox"
                                                                            name="font_styles[]" value="bold">
                                                                        <?php echo esc_html__('Bold', 'gsheetconnector-for-fluentform'); ?></label>
                                                                </div>
                                                            </div>

                                                            <div class="font-size row-format form-group">
                                                                <label
                                                                    for="font-size-row"><?php echo esc_html__('Font Size', 'gsheetconnector-for-fluentform'); ?></label>
                                                                <input type="number" id="font-size-row"
                                                                    name="gscf-ff[font_size_row]" value="" disabled> px
                                                            </div>
                                                            <div class="font-color row-format form-group">
                                                                <label
                                                                    for="font-color-row"><?php echo esc_html__('Font Color', 'gsheetconnector-for-fluentform'); ?></label>
                                                                <input type="color" id="font-color-row"
                                                                    name="gscf-ff[font_color_row]"
                                                                    class="bg-color-set-input" value="" disabled>
                                                            </div>
                                                            <div
                                                                class="gscfrmnt-cards-sbg gscfrmnt-cards-sbg form-group">

                                                                <label for="gscfrmnt-odd-color"
                                                                    class="button-gscfrmnt-toggle-color"></label>
                                                                <label>
                                                                    <?php echo esc_html__('Odd Row Color', 'gsheetconnector-for-fluentform'); ?>
                                                                </label>
                                                                <input type="color" id="odd-color"
                                                                    name="gscf-ff[odd-color]" class="bg-color-set-input"
                                                                    disabled value="" disabled>
                                                            </div>
                                                            <div
                                                                class="gscfrmnt-cards-sbg gscfrmnt-cards-sbg form-group">
                                                                <label for="gscfrmnt-even-color"
                                                                    class="button-gscfrmnt-toggle-color"></label>
                                                                <label>
                                                                    <?php echo esc_html__('Even Row Color', 'gsheetconnector-for-fluentform'); ?>
                                                                </label>
                                                                <input type="color" id="even-color"
                                                                    name="gscf-ff[even-color]"
                                                                    class="bg-color-set-input" value="" disabled>
                                                            </div>
                                                        </div>
                                                    </div>


                                                </div>
                                            </div>
                                        </div>

                                        <div class="google-sheet-sync shadow-box current-toggle-wrapper mb-20"
                                            name="spreadsheet-download-sync">

                                            <div class="d-flex justify-between align-center mb-20">

                                                <div class="heading mt-0">
                                                    <?php echo esc_html(__('Google Sheets Data Sync', 'gsheetconnector-for-fluentform')); ?><span
                                                        class="pro-ver"><?php esc_html_e('PRO', 'gsheetconnector-for-fluentform'); ?></span>
                                                </div>
                                                <div class="custom-check d-flex align-center gap-10">
                                                    <input type="checkbox" id="gscfff-enable-sync-options" checked
                                                        disabled>
                                                    <label for="gscfff-enable-sync-options"
                                                        class="button-toggle"></label>
                                                    <label for="gscfff-enable-sync-options">
                                                    </label>
                                                </div>
                                            </div>
                                            <p><?php echo esc_html(__('Easily sync past form submissions to your connected Google Sheet. Choose a date range and ensure your spreadsheet stays complete and up to date.', 'gsheetconnector-for-fluentform')); ?>
                                            </p>
                                            <form method="post" action="">
                                                <div class="gs-wpcore-sync-entries">
                                                    <div class="radio-group d-flex gap-20 mb-20">
                                                        <label>
                                                            <input type="radio" name="sync_type" value="all" disabled>
                                                            <?php echo esc_html__('Sync All Submissions', 'gsheetconnector-for-fluentform'); ?>
                                                        </label>
                                                        <label>
                                                            <input type="radio" name="sync_type" value="date_range"
                                                                checked disabled>
                                                            <?php echo esc_html__('Sync by Date Range', 'gsheetconnector-for-fluentform'); ?>
                                                        </label>
                                                    </div>
                                                    <div class="d-flex gap-10">
                                                        <div class="form-group w-100">
                                                            <label
                                                                for="sync-from-date"><?php echo esc_html__('From Date', 'gsheetconnector-for-fluentform'); ?></label>
                                                            <input type="date" id="sync-from-date" name="sync_from_date"
                                                                value="" class="wpgs-date-picker" disabled>
                                                        </div>

                                                        <div class="form-group w-100">
                                                            <label
                                                                for="sync-to-date"><?php echo esc_html__('To Date', 'gsheetconnector-for-fluentform'); ?></label>
                                                            <input type="date" id="sync-to-date" name="sync_to_date"
                                                                value="" class="wpgs-date-picker" disabled>
                                                        </div>
                                                    </div>

                                                    <a id="gs-sync-entries" data-init="yes"
                                                        class="sync-button-entries back-btn btn btn-primary text-decoration-none mt-20"
                                                        disabled>
                                                        <?php echo esc_html__('Sync Entries', 'gsheetconnector-for-fluentform'); ?>
                                                    </a>
                                                    <span class="loading-sign">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
                                                    <input type="hidden" name="gscfff-ajax-nonce" id="gscfff-ajax-nonce"
                                                        value="<?php echo esc_attr(wp_create_nonce('gscfff-ajax-nonce')); ?>" />

                                                    <div id="gs-message-popup" style="display:none;">
                                                        <div class="popup-content">
                                                            <p id="popup-message"></p>
                                                            <button
                                                                id="popup-close"><?php echo esc_html__('Close', 'gsheetconnector-for-fluentform'); ?></button>
                                                        </div>
                                                    </div>

                                                </div>
                                            </form>
                                        </div>
                                        <div class="google-sheet-sync shadow-box mt-40 p-30">
                                            <div
                                                class="current-toggle-wrapper d-flex justify-between align-center mb-20">
                                                <div class="heading mt-0 mb-0">
                                                    <?php esc_html_e('Cron Schedule', 'gsheetconnector-for-fluentform'); ?><span
                                                        class="pro-ver"><?php esc_html_e('PRO', 'gsheetconnector-for-fluentform'); ?></span>
                                                </div>
                                                <label class="switch" for="sheet_cron-checkbox">
                                                    <input type="checkbox" id="sheet_cron-checkbox"
                                                        name="gscf-ff[sheet_cron]" value="1" checked="checked" disabled>
                                                    <span class="slider round button-toggle"></span>
                                                </label>
                                            </div>
                                            <p><?php esc_html_e('Enable automatic background sync to insert any entries that failed to reach your connected Google Sheet, without clicking Sync manually.', 'gsheetconnector-for-fluentform'); ?>
                                            </p>

                                            <div class="cron-settings-row mt-20" id="cron-settings-row">
                                                <div class="radio-group d-flex gap-20 mb-20">
                                                    <label><input type="radio" name="gscf-ff[schedule_type]"
                                                            value="auto" checked="checked">
                                                        <?php esc_html_e('Automatic Scheduling', 'gsheetconnector-for-fluentform'); ?></label>
                                                    <label><input type="radio" name="gscf-ff[schedule_type]"
                                                            value="none" disabled>
                                                        <?php esc_html_e('Not Scheduled', 'gsheetconnector-for-fluentform'); ?></label>
                                                </div>

                                                <div class="sub-section">
                                                    <div class="sub-radio-group d-flex gap-20 mb-20 flex-wrap">
                                                        <label><input type="radio" name="gscf-ff[auto_option]"
                                                                value="recurrence" checked="checked" checked disabled>
                                                            <?php esc_html_e('Schedule Recurrence', 'gsheetconnector-for-fluentform'); ?></label>
                                                        <label><input type="radio" name="gscf-ff[auto_option]"
                                                                value="weekly" disabled>
                                                            <?php esc_html_e('Every week on…', 'gsheetconnector-for-fluentform'); ?></label>
                                                        <label><input type="radio" name="gscf-ff[auto_option]"
                                                                value="once" disabled>
                                                            <?php esc_html_e('One time run at…', 'gsheetconnector-for-fluentform'); ?></label>
                                                    </div>

                                                    <div class="form-group ">
                                                        <label></label>
                                                        <select name="gscf-ff[recurrence_frequency]" disabled
                                                            class="select-cron">
                                                            <option value="10min" selected="selected">
                                                                <?php esc_html_e('Every Ten Minutes', 'gsheetconnector-for-fluentform'); ?>
                                                            </option>
                                                            <option value="30min">
                                                                <?php esc_html_e('Every Thirty Minutes', 'gsheetconnector-for-fluentform'); ?>
                                                            </option>
                                                            <option value="daily">
                                                                <?php esc_html_e('Once Daily', 'gsheetconnector-for-fluentform'); ?>
                                                            </option>
                                                            <option value="twicedaily">
                                                                <?php esc_html_e('Twice Daily', 'gsheetconnector-for-fluentform'); ?>
                                                            </option>
                                                            <option value="15days">
                                                                <?php esc_html_e('Every Fifteen Days', 'gsheetconnector-for-fluentform'); ?>
                                                            </option>
                                                            <option value="monthly">
                                                                <?php esc_html_e('Monthly', 'gsheetconnector-for-fluentform'); ?>
                                                            </option>
                                                        </select>
                                                    </div>

                                                    <div id="weekly-options" class="form-group" style="display:none;">
                                                        <select name="gscf-ff[weekly_day]">
                                                            <option value="sun">
                                                                <?php esc_html_e('Sunday', 'gsheetconnector-for-fluentform'); ?>
                                                            </option>
                                                            <option value="mon" selected="selected">
                                                                <?php esc_html_e('Monday', 'gsheetconnector-for-fluentform'); ?>
                                                            </option>
                                                            <option value="tue">
                                                                <?php esc_html_e('Tuesday', 'gsheetconnector-for-fluentform'); ?>
                                                            </option>
                                                            <option value="wed">
                                                                <?php esc_html_e('Wednesday', 'gsheetconnector-for-fluentform'); ?>
                                                            </option>
                                                            <option value="thu">
                                                                <?php esc_html_e('Thursday', 'gsheetconnector-for-fluentform'); ?>
                                                            </option>
                                                            <option value="fri">
                                                                <?php esc_html_e('Friday', 'gsheetconnector-for-fluentform'); ?>
                                                            </option>
                                                            <option value="sat">
                                                                <?php esc_html_e('Saturday', 'gsheetconnector-for-fluentform'); ?>
                                                            </option>
                                                        </select>
                                                    </div>

                                                    <div id="once-options" class="form-group d-flex gap-10 flex-wrap"
                                                        style="display:none;">
                                                        <div class="d-flex align-center gap-10 cron-one-time-run">
                                                            <div class="form-group w-100">
                                                                <label
                                                                    for="gscfff-one-time-date"><?php esc_html_e('Pick Date', 'gsheetconnector-for-fluentform'); ?></label>
                                                                <input type="date" id="gscfff-one-time-date"
                                                                    name="gscf-ff[one_time_date]" value="2026-10-19"
                                                                    data-min="2026-10-19">
                                                            </div>
                                                            <div class="form-group w-100">
                                                                <label
                                                                    for="gscfff-one-time-time"><?php esc_html_e('Pick Time', 'gsheetconnector-for-fluentform'); ?></label>
                                                                <input type="time" id="gscfff-one-time-time"
                                                                    name="gscf-ff[one_time_time]" value="00:00">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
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