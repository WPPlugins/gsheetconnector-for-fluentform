<?php

/**
 * Fluent Forms 
 * This file handles the Google authentication UI and integration settings
 * specific to Fluent Forms inside the GSheetConnector plugin.
 *
 * @package     GSheetConnector - Fluent Forms Addon
 * @since       1.0.0
 * 
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

$gsc_fluentform_code_db = get_option('gscfff_fluentform_access_code');
$gsc_ff_validation_manual_setting = get_option('gscfff_validation_manual_setting');
$gscfff_fluentform_verify = get_option('gscfff_fluentform_verify');
$auth_method = get_option('gscfff_fluentform_manual_setting', '0');

$gsc_fluentform_code = "";
$header = "";
if (isset($_GET['code'])) {
    if (is_string($_GET['code'])) {
        $gsc_fluentform_code = sanitize_text_field(wp_unslash($_GET['code']));
    }
    update_option('gscfff_is_new_client_secret_fluentform_gscfree', 1);
    $header = esc_url_raw(admin_url('admin.php?page=fluentform-google-sheet-config'));
}

?>

<input type="hidden" name="gscfff-ajax-nonce" id="gscfff-ajax-nonce"
    value="<?php echo esc_attr(wp_create_nonce('gscfff-ajax-nonce')); ?>" />
<div class="wrap">
    <div class="card-wp">
        <h2><?php echo esc_html("Fluent Forms - Google Sheet Integration", "gsheetconnector-for-fluentform"); ?></h2>
        <p><?php echo esc_html("Choose your Google API Setting from the dropdown. You can select Use Existing Client/Secret Key (Auto Google API Configuration). After saving, the related integration settings will appear, and you can complete the setup.", "gsheetconnector-for-fluentform"); ?></p>


        <div class="card-wp dropdownoption-fluent row">
            <input type="hidden" name="redirect_auth_fluentform" id="redirect_auth_fluentform"
                value="<?php echo esc_attr(isset($header)) ? esc_attr($header) : ''; ?>">
            <label for="gsc_ff_dropdown_option">
                <?php echo esc_html__('Choose Google API Setting', 'gsheetconnector-for-fluentform'); ?>
            </label>
            <select id="gscfff_fluentform_auth_method" name="gscfff_fluentform_auth_method">
                <option value="0" <?php selected($auth_method, '0'); ?>>
                    <?php echo esc_html__('Use Existing Client/Secret Key (Auto Google API Configuration)', 'gsheetconnector-for-fluentform'); ?>
                </option>
                <option value="1" disabled="">
                    <?php echo esc_html__('Use Manual Client/Secret Key (Use Your Google API Configuration) (Upgrade To PRO)', 'gsheetconnector-for-fluentform'); ?>
                </option>
                <option value="2" disabled="">
                    <?php echo esc_html__('Service Account (Recommended) (Upgrade To PRO)', 'gsheetconnector-for-fluentform'); ?>
                </option>
            </select>
            <a href="https://www.gsheetconnector.com/fluent-forms-google-sheet-connector-pro"
                target="_blank"><input type="button" name="save-method-api-fluentgs" id="save-method-api-fluentgs"
                    value="<?php esc_attr_e('Upgrade To PRO', 'gsheetconnector-for-fluentform'); ?>" class="save-btn" /></a>
        </div>
    </div>
    <?php
    if ($auth_method == 0) {
        update_option('gscfff_fluentform_manual_setting', 0); ?>
        <div class="gsc-form">
            <div class="gsc-parts">
                <div class="card-wp" id="gscfff-googlesheet">
                    <div class="inside">
                        <h2>
                            <?php echo esc_html(__('Google Sheet Integration - Use Existing Client/Secret Key (Auto Google API Configuration)', 'gsheetconnector-for-fluentform')); ?>
                        </h2>

                        <p><?php echo esc_html(__('Automatic integration allows you to connect Fluent Forms with Google Sheets using built-in Google API configuration. By authorizing your Google account, the plugin will handle API setup and authentication automatically, enabling seamless form data sync. Learn more in the documentation', 'gsheetconnector-for-fluentform')); ?> <a href="https://www.gsheetconnector.com/docs/fluent-forms-gsheetconnector/integration-with-google-existing-method"><?php echo esc_html(__('click here', 'gsheetconnector-for-fluentform')); ?></a>.</p>



                        <?php if (empty(get_option('gscfff_fluentform_token'))) { ?>
                            <?php //echo esc_html(__('Click on "Sign in with Google" button to retrieve your code from Google Drive to allow us to access your spreadsheets. ', 'gsheetconnector-for-fluentform')); 
                            ?>
                            <div class="gscfff-alert-kk" id="gsc-google-drive-msg">
                                <p class="gscfff-alert-heading">
                                    <?php echo esc_html__('To Authenticate with your Google account, follow these steps:', 'gsheetconnector-for-fluentform'); ?>
                                </p>
                                <ol class="gscfff-alert-steps">
                                    <li>
                                        <?php echo esc_html__('Click on the "Sign In With Google" button.', 'gsheetconnector-for-fluentform'); ?>
                                    </li>
                                    <li>
                                        <?php echo esc_html__('Grant permissions for the following:', 'gsheetconnector-for-fluentform'); ?>
                                        <ul class="gscfff-alert-permissions">
                                            <li>
                                                <?php echo esc_html__('Google Drive', 'gsheetconnector-for-fluentform'); ?>
                                            </li>
                                            <li>
                                                <?php echo esc_html__('Google Sheets', 'gsheetconnector-for-fluentform'); ?>
                                                <span>
                                                    <?php echo esc_html__('* Ensure that you enable the checkbox for each of these services.', 'gsheetconnector-for-fluentform'); ?>
                                                </span>
                                            </li>
                                        </ul>
                                    </li>
                                    <li>
                                        <?php echo esc_html__('This will allow the integration to access your Google Drive and Google Sheets.', 'gsheetconnector-for-fluentform'); ?>
                                    </li>
                                </ol>
                            </div>
                        <?php } ?>
                        <div class="gscfff-integration-box">
                            <div class="gscfff-btn-input row">
                                <label>
                                    <?php echo esc_html(__('Google Access Code ', 'gsheetconnector-for-fluentform')); ?>
                                </label>
                                <?php if (!empty(get_option('gscfff_fluentform_token')) && get_option('gscfff_fluentform_token') !== "") { ?>
                                    <input type="text" name="gsc-fluent-code" id="gsc-fluent-code" value="" disabled
                                        placeholder="<?php echo esc_html(__('Currently Active', 'gsheetconnector-for-fluentform')); ?>" />
                                    <input type="button" name="deactivate-log" id="deactivate-log"
                                        value="<?php echo esc_html('Deactivate', 'gsheetconnector-for-fluentform'); ?>"
                                        class="button button-primary" />

                                    <span class="loading-sign-deactive">
                                        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                    </span>
                                <?php
                                } else {
                                    $gsc_fluentform_auth_url = GSCFFF_FLUENTFORM_CONNECTOR_AUTH_URL . "?client_admin_url=" . GSCFFF_FLUENTFORM_CONNECTOR_AUTH_REDIRECT_URI . "&plugin=" . GSCFFF_FLUENTFORM_CONNECTOR_AUTH_PLUGIN_NAME;
                                ?>
                                    <input type="text" name="gscfff-code" id="gscfff-code"
                                        value="<?php echo esc_attr($gsc_fluentform_code); ?>"
                                        placeholder="<?php echo esc_html(__('Click on Sign in with Google button', 'gsheetconnector-for-fluentform')); ?>"
                                        disabled />
                                    <?php if ($gsc_fluentform_code == "") { ?>
                                        <a href="<?php echo esc_html($gsc_fluentform_auth_url); ?>" target="_blank"
                                            class="button-fluentpro">
                                            <img src="<?php echo esc_url(GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/img/btn_google_signin_dark_pressed_web.gif'); ?>"
                                                class="button_fluentformgsc"
                                                alt="<?php esc_attr_e('Sign in with Google', 'gsheetconnector-for-fluentform'); ?>"
                                                loading="lazy">
                                        </a>
                                    <?php } ?>
                                <?php } ?>
                                <?php if ($gsc_fluentform_code != "") { ?>
                                    <input type="button" name="gscfff-save-code" id="gscfff-save-code"
                                        value="<?php echo esc_html('Click here to Save Authentication Code', 'gsheetconnector-for-fluentform'); ?>"
                                        class="button button-primary blinking-button-ff" />
                                <?php } ?>
                                <span class="loading-sign">
                                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                                </span>
                            </div>
                        </div>
                        <?php
                        //resolved - google sheet permission issues - START
                        if (!empty(get_option('gscfff_fluentform_verify')) && (get_option('gscfff_fluentform_verify') == "invalid-auth")) {
                        ?>
                            <p>
                                <?php echo esc_html(__('Something went wrong! It looks you have not given the permission of Google Drive and Google Sheets from your google account.Please Deactivate Auth and Re-Authenticate again with the permissions.', 'gsheetconnector-for-fluentform')); ?>
                            </p>

                            <p>
                                <?php echo esc_html(__('Also,', 'gsheetconnector-for-fluentform')); ?>
                                <a href="https://myaccount.google.com/permissions" target="_blank">
                                    <?php echo esc_html(__('Click Here ', 'gsheetconnector-for-fluentform')); ?>
                                </a>
                                <?php echo esc_html(__('and if it displays "GSheetConnector for Fluent Forms" under Third-party apps with account access then remove it.', 'gsheetconnector-for-fluentform')); ?>
                            </p>
                            <?php
                        }
                        //resolved - google sheet permission issues - END
                        else {
                            // connected-email-account
                            $token = get_option('gscfff_fluentform_token');
                            if (!empty($token) && $token !== "") {
                                $gscfff_google_sheet = new GSC_FluentForm_GoogleSheet();
                                $email_account = $gscfff_google_sheet->gsheet_print_google_account_email();

                                if ($email_account) {
                                    update_option('gscfff_fluentform_auth_expired_free', 'false');
                            ?>
                                    <div class="connected-account row">
                                        <label><?php printf(esc_html('Connected Email Account', 'gsheetconnector-for-fluentform'), esc_attr($email_account)); ?></label>
                                        <?php printf(wp_kses('<u>%s </u>', 'gsheetconnector-for-fluentform'), esc_attr($email_account)); ?>
                                    </div>
                                <?php } else {
                                    update_option('gscfff_fluentform_auth_expired_free', 'true');
                                ?>
                                    <p style="color:red">
                                        <?php echo esc_html(__('Something wrong ! Your Auth Code may be wrong or expired. Please deactivate and do Re-Authentication again. ', 'gsheetconnector-for-fluentform')); ?>
                                    </p>
                        <?php
                                }
                            }
                        }
                        ?>
                        <span id="gsc-validation-message"></span>
                        <span id="gsc-validation-deactivate-message"></span>
                    </div>
                </div>
            </div>
        </div>
    <?php } ?>
</div>
<!-- display error logs -->
<p class="card-wp">
    <label><?php echo esc_html__('Debug Log', 'gsheetconnector-for-fluentform'); ?></label>
    <button class="gscfff-logs" style="margin:0 10px;">
        <?php echo esc_html__('View', 'gsheetconnector-for-fluentform'); ?>
    </button>
    <label>
        <a class="debug-clear">
            <?php echo esc_html__('Clear', 'gsheetconnector-for-fluentform'); ?>
        </a>
    </label>
    <span class="clear-loading-sign">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
</p>

<!-- display content error logs -->
<div class="gscfff-system-error-logs" style="display:none;">
    <button id="copy-logs-btn"
        onclick="copyLogs()"><?php echo esc_html__("Copy Logs", 'gsheetconnector-for-fluentform'); ?></button>
    <div class="gscfff-display-logs" id="logs-container"> <!-- Add an ID for easier access -->
        <?php
        $ffexistDebugFile = get_option('gscfff_debug_log_file');
        // check if debug unique log file exists or not
        if (!empty($ffexistDebugFile) && file_exists($ffexistDebugFile)) {
            $displayffproLogs = nl2br(file_get_contents($ffexistDebugFile));
            if (!empty($displayffproLogs)) {
                echo esc_html($displayffproLogs);
            } else {
                echo esc_html__("No errors found.", 'gsheetconnector-for-fluentform');
            }
        } else {
            // check if debug unique log file does not exist
            echo esc_html__("No log file exists as no errors are generated", 'gsheetconnector-for-fluentform');
        }
        ?>
    </div>
</div>

<script>
    function copyLogs() {
        // Get the logs container
        const logsContainer = document.getElementById('logs-container');
        const range = document.createRange();
        range.selectNodeContents(logsContainer); // Select the contents of the logs container

        // Clear any existing selections
        const selection = window.getSelection();
        selection.removeAllRanges();
        selection.addRange(range); // Add the range to the selection

        // Copy the selected content to clipboard
        try {
            const successful = document.execCommand('copy'); // Execute the copy command
            const msg = successful ? 'Logs copied to clipboard!' : 'Unable to copy logs.';
            alert(msg); // Alert user of success or failure
        } catch (err) {
            console.error('Failed to copy: ', err);
        }

        // Clear the selection after copying
        selection.removeAllRanges();
    }
</script>