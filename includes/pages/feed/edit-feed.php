<?php

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

$gsc_frmd_integration = new GSCFFF_FluentForm_Connector_Init();

// Get the feed ID and form ID from the form
$feed_id = isset($_GET['feed_id']) ? (int) filter_var(wp_unslash($_GET['feed_id']), FILTER_SANITIZE_NUMBER_INT) : 0;
$form_id = isset($_GET['form_id']) ? filter_var(wp_unslash($_GET['form_id']), FILTER_SANITIZE_NUMBER_INT) : '';

// Get the saved feed data from the database
$feed_data = get_post_meta($feed_id, 'gscfff_fluentform_feeds_sheet_settings', true);
$sheet_name = isset($feed_data['sheet-name']) ? esc_attr($feed_data['sheet-name']) : '';
$sheet_id = isset($feed_data['sheet-id']) ? esc_attr($feed_data['sheet-id']) : '';
$tab_name = isset($feed_data['sheet-tab-name']) ? esc_attr($feed_data['sheet-tab-name']) : '';
$tab_id = isset($feed_data['tab-id']) ? esc_attr($feed_data['tab-id']) : '';

?>
<div class="gscfff-main-div">

    <!-- form feed sheet settigns -->
    <form id="edit-feed-form" method="post" action="">
        <?php esc_attr(wp_nonce_field('gsc_edit_feed_action', 'gsc_edit_feed_nonce')); ?>
        <?php if (isset($_POST['execute-edit-feed-fluentform']) && !empty($success_message)): ?>
            <div class="notice notice-success is-dismissible">
                <p><?php echo esc_html($success_message); ?></p>
            </div>
        <?php endif; ?>

        <input type="hidden" id="feed-id" name="feed_id" value="<?php echo esc_html($feed_id); ?>">
        <input type="hidden" id="form-id" name="form_id" value="<?php echo esc_html($form_id); ?>">

        <!-- MANUAL METHOD OF 1st DiV -->
        <div class="gscfff-manual-section <?php echo esc_html($class); ?>">

            <a href="?page=fluentform-google-sheet-config&tab=google-sheet" class="back-btn btn-spacer">
                <span class="back-icon">&#8592;</span>
                <?php echo esc_html('Back to Feeds List', 'gsheetconnector-for-fluentform'); ?>
            </a>
            <h2 class="info-headers">
                <?php echo esc_html(__('Edit Feed and Integrate with Google Sheets', 'gsheetconnector-for-fluentform')); ?>
            </h2>
            <div class="field-row">
                <label
                    for="edit-sheet-name"><?php echo esc_html(__('Sheet Name:', 'gsheetconnector-for-fluentform')); ?></label>
                <input type="text" id="edit-sheet-name" name="gscf-ff[sheet-name-custom]"
                    value="<?php echo esc_attr($sheet_name); ?>">
                <span class="tooltip"
                    data-tooltip="<?php echo esc_html(__("Go to your google account and click on Google apps icon and than click Sheet, Select the name of the appropriate sheet you want to link your contact form or create new sheet.", "gsheetconnector-for-fluentform")); ?>"
                    data-tooltip-pos="right" data-tooltip-length="medium">
                    <i class="fa-solid fa-circle-question help-icon"></i>
                </span>
            </div> <!-- field row #end -->

            <div class="field-row">
                <label
                    for="edit-sheet-id"><?php echo esc_html(__('Sheet ID:', 'gsheetconnector-for-fluentform')); ?></label>
                <input type="text" id="edit-sheet-id" name="gscf-ff[sheet-id-custom]"
                    value="<?php echo esc_attr($sheet_id); ?>">
                <span class="tooltip"
                    data-tooltip="<?php echo esc_html(__("you can get sheet id from your sheet URL", "gsheetconnector-for-fluentform")); ?>"
                    data-tooltip-pos="right" data-tooltip-length="medium">
                    <i class="fa-solid fa-circle-question help-icon"></i>
                </span>
            </div> <!-- field row #end -->

            <div class="field-row">
                <label
                    for="edit-tab-name"><?php echo esc_html(__('Tab Name:', 'gsheetconnector-for-fluentform')); ?></label>
                <input type="text" id="edit-tab-name" name="gscf-ff[sheet-tab-name-custom]"
                    value="<?php echo esc_attr($tab_name); ?>">
                <span class="tooltip"
                    data-tooltip="<?php echo esc_html(__("Open your Google Sheet with which you want to link your contact form . You will notice a tab names at bottom of the screen. Copy the tab name where you want to have an entry of contact form.", "gsheetconnector-for-fluentform")); ?>"
                    data-tooltip-pos="right" data-tooltip-length="medium">
                    <i class="fa-solid fa-circle-question help-icon"></i>
                </span>
            </div> <!-- field row #end -->

            <div class="field-row">

                <label
                    for="edit-tab-id"><?php echo esc_html(__('Tab ID:', 'gsheetconnector-for-fluentform')); ?></label>
                <input type="text" id="edit-tab-id" name="gscf-ff[tab-id-custom]"
                    value="<?php echo esc_attr($tab_id); ?>">
                <span class="tooltip"
                    data-tooltip="<?php echo esc_html(__("you can get tab id from your sheet URL", "gsheetconnector-for-fluentform")); ?>"
                    data-tooltip-pos="right" data-tooltip-length="medium">
                    <i class="fa-solid fa-circle-question help-icon"></i>
                </span>
            </div> <!-- field row #end -->

            <div class="sheet-url field-row" id="sheet-url" style="display: flex;">

                <?php if ((isset($sheet_id) && $sheet_id != "") && (isset($tab_id) && $tab_id != "")) {
                ?>
                    <label><?php echo esc_html('Google Sheet URL:', 'gsheetconnector-for-fluentform'); ?>
                    </label>
                    <a class="sheet-url-fluentform"
                        href="https://docs.google.com/spreadsheets/d/<?php echo esc_html($sheet_id); ?>/edit#gid=<?php echo esc_html($tab_id); ?>"
                        target="_blank"><?php echo esc_html('View Spreadsheet', 'gsheetconnector-for-fluentform'); ?></a>
                <?php

                }
                ?>
            </div>
            <?php $auth_method = get_option('gscfff_fluentform_auth_method', 'auto');
            if ((isset($sheet_id) && $sheet_id != "") && (isset($tab_id) && $tab_id != "")) {
                if ($auth_method === 'service') { ?>
                    <div class="sheet-email notes notes2" id="sheet-email">
                        <p>
                            <strong>Note</strong> :
                            <?php echo esc_html('Share your Google spreadsheet with this email address :', 'gsheetconnector-for-fluentform'); ?>

                            <?php
                            $gscfff_google_sheet_auto = new GSC_FluentForm_GoogleSheet();
                            $email_account_auto = $gscfff_google_sheet_auto->gsheet_print_google_account_email();
                            $connected_email = !empty($email_account_auto) ? esc_html($email_account_auto) : 'Not Auth';

                            include_once(GSCFFF_FLUENTFORM_CONNECTOR_PATH . 'lib/google-sheets.php');
                            $doc = new GSC_FluentForm_GoogleSheet();
                            $doc->auth(); // must run before any Google API call
                            $sheet_id = trim($sheet_id);
                            $sheet_name = trim($sheet_name);
                            $result = $doc->check_sheet_access($sheet_id);
                            if ($result['status']) {
                                echo '<span class="email-share">' . esc_html($connected_email) . '</span>';
                            } else {
                                echo '<span class="email-not-share">' . esc_html($connected_email) . '</span>';
                            }
                            ?>
                        </p>
                    <?php } ?>

                    <?php
                    if ($auth_method === 'service') { ?>
                        <ul>
                            <li>🟢
                                <?php echo esc_html(__('Green email means the sheet is shared correctly.', 'gsheetconnector-for-fluentform')); ?>
                            </li>
                            <li>🔴
                                <?php echo esc_html(__('Red email means the sheet is not yet shared — please grant acces', 'gsheetconnector-for-fluentform')); ?>
                            </li>
                        </ul>
                    </div> <!-- sheet-email #end -->
                <?php } ?>
            <?php } ?>

            <div class="sheet-url field-row" id="sheet-url" style="display: flex;">
                <label></label>
                <input type="submit" name="execute-edit-feed-fluentform" id="execute-save" class="button button-primary"
                    value="Save Changes">

                <input type="hidden" name="gscfff-ajax-nonce" id="gscfff-ajax-nonce"
                    value="<?php echo esc_attr(wp_create_nonce('gscfff-ajax-nonce')); ?>" />
            </div>
        </div>

        <!-- Free setting End -->

        <div class="system-debug-logs" id="opener">
            <a href="https://www.gsheetconnector.com/fluent-forms-google-sheet-connector-pro" class="pro-link"
                target="_blank" style="text-decoration: none;"></a>


            <div class="auto-section" style="display:block;">

                <h2 class="title oneoforall">
                    <span><?php echo esc_html(__('Auto Google Sheet Settings  ', 'gsheetconnector-for-fluentform')); ?></span>
                    <span class="pro-ver"><?php echo esc_html(__('PRO', 'gsheetconnector-for-fluentform')); ?></span>
                </h2>

                <div class="gsc-fields">
                    <div class="sheet-details <?php echo esc_html($class); ?>">
                        <p class="gsc-fluentform-p">
                            <label><?php echo esc_html(__('Google Spreadsheet Name:', 'gsheetconnector-for-fluentform')); ?></label>
                            <select name="gscf-ff[gsc-fluentform-sheet-id]" id="gsc-fluentform-sheet-id">
                                <option value="">
                                    <?php echo esc_html(__('Select', 'gsheetconnector-for-fluentform')); ?>
                                </option>

                                <option value="create_new">
                                    <?php echo esc_html(__('Create New', 'gsheetconnector-for-fluentform')); ?>
                                </option>
                            </select>

                            <span class="tooltip"
                                data-tooltip="<?php echo esc_html(__("Not fetching sheet details to the dropdown than add sheet and tab name manually.", "gsheetconnector-for-fluentform")); ?>"
                                data-tooltip-pos="right" data-tooltip-length="medium">
                                <i class="fa-solid fa-circle-question help-icon"></i>
                            </span>

                            <span class="error_msg" id="error_spread"></span>
                            <span class="loading-sign">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>

                        </p>
                        <i class="errorSelect errorSelectsheet"></i>

                        <p class="gsc-fluentform-p">
                            <label><?php echo esc_html(__('Google Sheet Tab Name:', 'gsheetconnector-for-fluentform')); ?></label>
                            <select name="gscf-ff[gs-sheet-tab-name]" id="gscfff-sheet-tab-name">
                                <option value="">
                                    <?php echo esc_html(__('Select', 'gsheetconnector-for-fluentform')); ?>
                                </option>

                            </select>
                            <span class="tooltip"
                                data-tooltip="<?php echo esc_html(__("Not fetching sheet Tab details to the dropdown than add sheet and tab name manually.", "gsheetconnector-for-fluentform")); ?>"
                                data-tooltip-pos="right" data-tooltip-length="medium">
                                <i class="fa-solid fa-circle-question help-icon"></i>
                            </span>
                        </p>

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
            $field_labels = [
                'Submission ID' => 'Submission ID',
            ];

            foreach ($form_config['fields'] as $field) {
                $name = $field['attributes']['name'] ?? '';
                $admin_label = $field['settings']['admin_field_label'] ?? '';
                $label = $field['settings']['label'] ?? '';

                if ($name) {
                    // Prefer admin_field_label, fallback to label
                    $field_labels[$name] = !empty($admin_label) ? $admin_label : $label;
                }
            }
            ?>

            <div class="form-fields-list gscfff-list-set">
                <div class="gscfff-color-code">
                    <div class="color-ffgs">
                        <h2><?php echo esc_html('Field List ', 'gsheetconnector-for-fluentform'); ?>
                            <span
                                class="pro-ver"><?php echo esc_html('PRO', 'gsheetconnector-for-fluentform'); ?></span>
                        </h2>
                    </div>
                </div>

                <div class="toggle-button select-all-toggle">
                    <label class="switch">
                        <input type="checkbox" id="select-all-checkbox">
                        <span class="slider round"></span>
                    </label>
                    <span
                        class="label-text"><?php echo esc_html('Select All', 'gsheetconnector-for-fluentform'); ?></span>
                </div>

                <div id="sortable">
                    <?php
                    foreach ($field_labels as $key => $label) {
                        // If submitted already, use that header name
                        $header_name = isset($_POST['sheet_header'][$key]) ? sanitize_text_field(wp_unslash($_POST['sheet_header'][$key])) : $label;
                        $is_selected = isset($_POST['sheet_header'][$key]) ? 'checked' : '';
                        echo '<div class="field-item submission_tags_bg non-sortable">';
                        echo '<span class="label-text">' . esc_html($label) . '</span>';
                        echo '<input type="text" name="sheet_header[' . esc_attr($key) . ']" placeholder="' . esc_attr($key) . '" value="' . esc_attr($header_name) . '">';
                        echo '<span class="space-add"></span><i class="fa fa-pencil editcolIcon"></i>';
                        echo '<label class="switch">';
                        echo '<input type="checkbox" name="sheet_header_checkbox[' . esc_attr($key) . ']" value="1" ' . esc_attr($is_selected) . '>';
                        echo '<span class="slider round"></span>';
                        echo '</label>';
                        echo '</div>';
                    }
                    ?>
                </div>
            </div>

            <!-- start3 -->
            <div class="form-fields-list gscfff-list-set">
                <div class="gscfff-color-code">
                    <div class="color-ffgs">
                        <h2><?php echo esc_attr('Submission List ', 'gsheetconnector-for-fluentform'); ?>
                            <span
                                class="pro-ver"><?php echo esc_attr('PRO', 'gsheetconnector-for-fluentform'); ?></span>
                        </h2>
                    </div>
                </div>

                <div class="toggle-button select-all-toggle">
                    <label class="switch">
                        <input type="checkbox" id="select-all-checkbox">
                        <span class="slider round"></span>
                    </label>
                    <span
                        class="label-text"><?php echo esc_attr('Select All', 'gsheetconnector-for-fluentform'); ?></span>
                </div>

                <div id="sortable">
                    <?php
                    $Submission_tags = array(
                        'Created At' => 'Submission Date',
                        'User Name' => 'User Name',
                        'Ip' => 'User IP',
                        'Source Url' => 'Source URL',
                        'Browser' => 'Browser',
                        'Device' => 'Device',
                        'Status' => 'Status'
                        // Add more default mail tags as needed
                    );
                    // Initialize variables to prevent warnings
                    $header_name = ''; // Default value for header name
                    $is_selected = ''; // Default value for checkbox status
                    $non_sortable_class = ''; // Default value for non-sortable class

                    foreach ($Submission_tags as $key => $field) {
                        $field_label = $key;
                        $non_sortable_class = ' non-sortable';
                        echo '<div class="field-item ' . esc_attr($non_sortable_class) . '">';
                        echo '<span class="label-text">' . esc_html($key) . '</span>';
                        echo '<input type="text" name="sheet_header[' . esc_attr($key) . ']" placeholder="' . esc_attr($key) . '" value="' . esc_attr($key) . '">';

                        // Example logic for checkbox selection (you may modify based on actual logic)
                        $is_selected = isset($_POST['sheet_header'][$key]) ? 'checked' : '';
                        echo '<span class="space-add"></span><i class="fa fa-pencil editcolIcon"></i>';
                        echo '<label class="switch">';
                        echo '<input type="checkbox   " name="sheet_header[' . esc_attr($key) . ']" value="1" ' . esc_attr($is_selected) . '>';
                        echo '<span class="slider round"></span>';
                        echo '</label>';
                        // Placeholder and value logic for header name
                        $header_name = isset($_POST['sheet_header'][$key]) ? sanitize_text_field(wp_unslash($_POST['sheet_header'][$key])) : $key;
                        echo '</div>';
                    }
                    ?>
                </div>
            </div>
            <!-- Field List #end -->

            <div class="form-fields-list gscfff-list-set">

                <div class="header-manage field-list">

                    <h2 class="gscfff-title lbl_heading">
                        <?php echo esc_html(__('Header Management  ', 'gsheetconnector-for-fluentform')); ?>
                    </h2>

                    <!-- Freeze header START-->
                    <div class="misc-head">

                        <div class="toggle-button sheet_formatting-header-toggle">
                            <label for="freeze-header-option" class="switch">
                                <input type="checkbox" name="gscf-ff[freeze_header]" id="freeze-header-option"
                                    class="check-toggle-ffgsc" value="">

                                <span class="slider round"></span>
                            </label>
                            <span
                                class="label-text"><?php echo esc_html('Freeze Header Row:', 'gsheetconnector-for-fluentform'); ?></span>
                            <span
                                class="pro-ver"><?php echo esc_html('PRO', 'gsheetconnector-for-fluentform'); ?></span>
                        </div>
                        <span class="tooltip"
                            data-tooltip="<?php echo esc_html("Freeze First Header Row.", "gsheetconnector-for-fluentform"); ?>"
                            data-tooltip-pos="right" data-tooltip-length="medium">&nbsp;
                            <i class="fa-solid fa-circle-question help-icon"></i>
                        </span>

                    </div>
                    <!-- Freeze header END-->

                    <!-- Colors START-->
                    <div class="sheet_formatting">
                        <div class="gscfff-sheet_formatting gscfff-sheet_formatting">
                            <div class="toggle-button sheet_formatting-header-toggle">
                                <label class="switch" for="sheet_formatting-header-checkbox">
                                    <input type="checkbox" id="sheet_formatting-header-checkbox"
                                        name="gscf-ff[sheet_formatting_header]" value="1">
                                    <span class="slider round"></span>
                                </label>
                                <span
                                    class="label-text"><?php echo esc_html('Header - Font Settings:', 'gsheetconnector-for-fluentform'); ?></span>
                                <span
                                    class="pro-ver"><?php echo esc_html('PRO', 'gsheetconnector-for-fluentform'); ?></span>
                                <span class="tooltip"
                                    data-tooltip="<?php echo esc_html("This feature locks the top row in your selected sheet, providing a consistent reference point as you scroll through your data.", "gsheetconnector-for-fluentform"); ?>"
                                    data-tooltip-pos="right" data-tooltip-length="medium">&nbsp;
                                    <i class="fa-solid fa-circle-question help-icon"></i>
                                </span>

                            </div>
                        </div>
                    </div>
                    <!-- Colors END-->

                    <!-- 4th Div OF PRO Sheet Background Colors -->
                    <div class="back-formating">

                        <div class="toggle-button sheet-bg-toggle">
                            <label class="switch">
                                <input type="checkbox" id="sheet-bg-toggle-checkbox" name="gscf-ff[sheet_bg]" value="1">
                                <span class="slider round"></span>
                            </label>
                            <span
                                class="label-text"><?php echo esc_html('Sheet Background Color:', 'gsheetconnector-for-fluentform'); ?></span>
                            <span
                                class="pro-ver"><?php echo esc_html('PRO', 'gsheetconnector-for-fluentform'); ?></span>
                            <span class="tooltip"
                                data-tooltip="<?php echo esc_html(__("Apply colors to the entire sheet, distinguishing odd and even rows for enhanced readability.", 'gsheetconnector-for-fluentform')); ?>"
                                data-tooltip-pos="right" data-tooltip-length="medium">&nbsp;
                                <i class="fa-solid fa-circle-question help-icon"></i>
                            </span>
                        </div>
                    </div>

                    <!--Row Font Setings 4th div of header settigns  -->
                    <!-- FOR DATA OF FORM STYLES -->
                    <div class="sheet_formatting">
                        <div class="gscfff-sheet_formatting_row gscfff-sheet_formatting_row">
                            <div class="toggle-button sheet_formatting-row-toggle">
                                <label class="switch" for="sheet_formatting-row-checkbox">
                                    <input type="checkbox" id="sheet_formatting-row-checkbox"
                                        name="gscf-ff[sheet_formatting_row]" value="1">
                                    <span class="slider round"></span>
                                </label>
                                <span
                                    class="label-text"><?php echo esc_html('Row - Font Settings:', 'gsheetconnector-for-fluentform'); ?></span>
                                <span
                                    class="pro-ver"><?php echo esc_html('PRO', 'gsheetconnector-for-fluentform'); ?></span>
                                <span class="tooltip"
                                    data-tooltip="<?php echo esc_html(__("This feature locks the top row in your selected sheet, providing a consistent reference point as you scroll through your data.", 'gsheetconnector-for-fluentform')); ?>"
                                    data-tooltip-pos="right" data-tooltip-length="medium">&nbsp;
                                    <i class="fa-solid fa-circle-question help-icon"></i>
                                </span>

                            </div>
                        </div>
                    </div>
                </div>

            </div> <!-- header management #end -->

            <div class="form-fields-list gscfff-list-set">
                <!-- HTML for Sync Section -->
                <div class="header-ev-od-sec div-all-sec" style="margin-top:10px;">
                    <h2>
                        <?php echo esc_html(__('Sync fluentform Forms entries to Google Sheet ', 'gsheetconnector-for-fluentform')); ?>

                        <span class="pro-ver"><?php echo esc_html('PRO', 'gsheetconnector-for-fluentform'); ?></span>
                    </h2>
                    <span class="sync-fluentform-msg"></span>

                    <!-- Progress Bar -->
                    <div class="progress-bar-container" style="display: none;">
                        <div class="progress-bar" style="width: 0%; background-color: #4caf50; height: 20px;"></div>
                    </div>

                    <div class="sync_div_design syncronous_fluentform_entry_gsheet">
                        <?php echo esc_html('Sync Entries with Connected Sheet', 'gsheetconnector-for-fluentform'); ?>

                        <span class="sync-fluentform-load">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
                    </div>
                </div>
            </div>

            <div class="form-fields-list gscfff-list-set">
                <!-- Sync Orders -->
                <div class="gsc-fluentform-syn-btn-data">
                    <!-- <span class="fluentform-pointer"></span> -->
                    <h2>
                        <span class="title"><?php echo esc_html(
                                                'Sync Order',
                                                'gsheetconnector-for-fluentform'
                                            ); ?></span>
                        <span class="tooltip" data-tooltip="<?php esc_html(
                                                                'Initiate the synchronization of your ★ fluentform orders ★  seamlessly with a
                                                single click. This ensures that your Google Sheet stays up-to-date with the latest
                                                order information, based on your configuration done above, providing you with
                                                real-time insights and streamlined data management. Optimize your workflow with the
                                                convenience of synchronized orders.',
                                                                'gsheetconnector-for-fluentform'
                                                            ); ?>" data-tooltip-pos="right" data-tooltip-length="medium"><i
                                class="fa-solid fa-circle-question help-icon"></i></span>

                    </h2>

                    <div class="row">
                        <label><?php echo esc_html(
                                    'Orders :',
                                    'gsheetconnector-for-fluentform'
                                ); ?></label>
                        <select name="asc_desc_order" id="asc_desc_order" class="design-syn-ff">
                            <option value="ASC" selected="">
                                Ascending</option>
                            <option value="DESC">
                                Descending</option>
                        </select>
                    </div> <!-- row #end -->

                    <div class="row">
                        <label>From Date :</label>
                        <input type="date" name="sync_all_fromdate" id="sync_all_fromdate" class="design-syn-ff">
                        <label
                            class="design-syn-ff"><?php echo esc_html('To Date :', 'gsheetconnector-for-fluentform'); ?></label>
                        <input type="date" name="sync_all_todate" id="sync_all_todate" class="design-syn-ff">
                    </div> <!-- row #end -->

                    <div class="row">
                        <label><?php echo esc_html('Select Order Status :', 'gsheetconnector-for-fluentform'); ?></label>
                        <select name="sync_order_status" id="sync_order_status" class="design-syn-ff">
                            <option value=""><?php echo esc_html('All', 'gsheetconnector-for-fluentform'); ?>
                            </option>
                            <option value="All">
                                All
                            </option>
                        </select>
                    </div> <!-- row #end -->

                    <div class="row">
                        <label></label>
                        <button type="button" class="button-primary" data-type="all">Sync Orders</button>

                    </div> <!-- row #end -->
                    <span id="synctext"></span>
                    <span class="sync-message-orders sync-message" style="display:block"></span>

                </div>
            </div>
        </div>
    </form>
</div>