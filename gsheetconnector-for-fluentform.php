<?php

/**
 * Plugin Name: GSheetConnector for FluentForm
 * Plugin URI: https://www.gsheetconnector.com/fluent-forms-google-sheet-connector-pro
 * Description: Send your Fluent Forms data to your Google Sheets.
 * Version: 1.1.3
 * Requires at least: 6.7
 * Requires PHP: 7.4
 * Author: GSheetConnector
 * Author URI: https://www.gsheetconnector.com/
 * License:      GPLv2
 * License URI:  http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gsheetconnector-for-fluentform
 * Requires Plugins: fluentform 
 * Domain Path:       /languages
 */

if (!defined('ABSPATH')) {
    exit;
}
/**
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
 */
if (function_exists('is_plugin_active') && is_plugin_active('gsheetconnector-for-fluentform/gsheetconnector-for-fluentform.php')) {

    if (! function_exists('gscfff_ff')) {

        // Create a helper function for easy SDK access.

        function gscfff_ff()
        {
            global $gscfff_ff;

            if (! isset($gscfff_ff)) {
                // Activate multisite network integration.
                if (! defined('WP_FS__PRODUCT_20928_MULTISITE')) {
                    define('WP_FS__PRODUCT_20928_MULTISITE', true);
                }
                // Include Freemius SDK.
                require_once dirname(__FILE__) . '/lib/vendor/freemius/start.php';
                $gscfff_ff = fs_dynamic_init(array(
                    'id'                  => '20928',
                    'slug'                => 'gsheetconnector-for-fluentform',
                    'type'                => 'plugin',
                    'public_key'          => 'pk_aec51fceb5febbc08b0a0d651a6de',
                    'is_premium'          => false,
                    'has_addons'          => false,
                    'has_paid_plans'      => false,
                    'is_org_compliant'    => true,
                    'menu'                => array(
                        'slug'           => 'fluentform-google-sheet-config',
                        'first-path' => (!is_multisite() ? 'admin.php?page=fluentform-google-sheet-config' : 'plugins.php'),
                        'account'        => false,
                        'support'        => false,
                    ),
                ));
            }
            return $gscfff_ff;
        }
        // Init Freemius.
        gscfff_ff();
        // Signal that SDK was initiated.
        do_action('gscfff_ff_loaded');
    }
}

if (!function_exists('is_plugin_active')) {
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

if (is_plugin_active('gsheetconnector-for-fluentform-pro/gsheetconnector-for-fluentform-pro.php')) {
    return;
}

// Declare some global constants

define('GSCFFF_FLUENTFORM_CONNECTOR_VERSION', '1.1.3');
define('GSCFFF_FLUENTFORM_CONNECTOR_DB_VERSION', '1.1.3');
define('GSCFFF_FLUENTFORM_CONNECTOR_ROOT', __DIR__);
define('GSCFFF_FLUENTFORM_CONNECTOR_BASE_NAME', plugin_basename(__FILE__));
define('GSCFFF_FLUENTFORM_CONNECTOR_PATH', plugin_dir_path(__FILE__));
define('GSCFFF_FLUENTFORM_CONNECTOR_URL', plugins_url('/', __FILE__));
define('GSCFFF_FLUENTFORM_CONNECTOR_AUTH_URL', 'https://oauth.gsheetconnector.com/auth-api.php');
define('GSCFFF_FLUENTFORM_CONNECTOR_AUTH_REDIRECT_URI', admin_url('admin.php?page=fluentform-google-sheet-config'));
define('GSCFFF_FLUENTFORM_CONNECTOR_AUTH_PLUGIN_NAME', 'cf7gsheetconnector');
define('GSCFFF_FLUENTFORM_CONNECTOR_API_URL', 'https://oauth.gsheetconnector.com/api-cred-old-api.php');
define('GSCFFF_FLUENTFORM_CONNECTOR_VERSION_API_URL', 'https://oauth.gsheetconnector.com/api-cred.php');

if (!class_exists('GSCFFF_Fluentform_Connector_Utility')) {
    include GSCFFF_FLUENTFORM_CONNECTOR_ROOT . '/includes/class-gs-utility.php';
}
GSCFFF_Fluentform_Connector_Utility::register_last_email_hooks();

if (!class_exists('GSCFFF_Credential_Crypto')) {
    include GSCFFF_FLUENTFORM_CONNECTOR_ROOT . '/includes/class-gscfff-credential-crypto.php';
}

// Include Library Files
include_once GSCFFF_FLUENTFORM_CONNECTOR_ROOT . '/lib/google-sheets.php';
require_once GSCFFF_FLUENTFORM_CONNECTOR_ROOT . '/includes/class-gsc-error-logs.php';

class GSCFFF_FluentForm_Connector_Init
{

    /**
     * Constructor to register hooks and initialize plugin functionality.
     *
     * - Handles activation, deactivation, and uninstall hooks
     * - Adds admin menu and plugin action links
     * - Loads scripts, styles, and necessary classes
     * - Sets up integration with Fluent Forms submissions
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    public function __construct()
    {
        // Run on plugin activation
        register_activation_hook(__FILE__, array($this, 'gscfff_fluentform_connector_activate'));

        // Run on plugin deactivation
        register_deactivation_hook(__FILE__, array($this, 'gscfff_fluentform_connector_deactivate'));

        // Run on plugin uninstall
        register_uninstall_hook(__FILE__, array('GSCFFF_FluentForm_Connector_Init', 'gscfff_fluentform_connector_uninstall'));


        // Run upgrade tasks
        add_action('admin_init', array($this, 'run_on_upgrade'));

        // Check if Fluent Forms plugin is active
        add_action('admin_init', array($this, 'validate_parent_plugin_exists'));

        // Add custom action links (like settings) on plugin page
        add_filter('plugin_action_links_' . GSCFFF_FLUENTFORM_CONNECTOR_BASE_NAME, array($this, 'gscfff_connector_plugin_action_links'));

        add_filter('plugin_action_links_' . GSCFFF_FLUENTFORM_CONNECTOR_BASE_NAME, array($this, 'gscfff_connector_settings_plugin_action_links'));

        // Add admin menu page
        add_action('admin_menu', array($this, 'add_admin_menu'), 99);

        // Load CSS and JS files
        add_action('init', array($this, 'load_css_and_js_files'));

        // Load required PHP classes
        add_action('init', array($this, 'load_all_classes'));

        // Send form data to Google Sheets on submission
        add_action('fluentform_submission_inserted', array($this, 'send_form_fields_to_google_sheets_feed'), 10, 3);

        // Scheduled retry for submissions that failed to reach Google Sheets.
        add_action('gscfff_retry_failed_rows', array($this, 'process_failed_row_queue'));

        // Invalidate the cached form-field map whenever a Fluent Form is saved.
        add_action('fluentform_after_form_update', array($this, 'flush_form_fields_cache'), 10, 1);
        // redirect plugin after activation
        add_action('admin_init', array($this, 'gscfff_maybe_redirect_after_activation'));

        add_action('admin_init', array($this, 'gscfff_ensure_site_setup'));
        add_action('wp_initialize_site', array($this, 'gscfff_setup_new_site'), 99, 1);

        // Display widget to dashboard
        add_action('wp_dashboard_setup', array($this, 'gscfff_fluentform_summary_widget'));
    }
    /**
     * Called on activation.
     * Creates the options and DB (required by per site)
     */
    private function gscfff_setup_current_site()
    {
        $this->add_admin_database();

        if (class_exists('gsff_error_logs')) {
            gsff_error_logs::gscfff_create_error_log_table();
        }

        $this->run_for_site();
        update_option('gscfff_site_db_version', GSCFFF_FLUENTFORM_CONNECTOR_DB_VERSION, false);
    }

    public function gscfff_ensure_site_setup()
    {
        if (is_network_admin()) {
            return;
        }
        if (get_option('gscfff_site_db_version') === GSCFFF_FLUENTFORM_CONNECTOR_DB_VERSION) {
            return;
        }
        $this->gscfff_setup_current_site();
    }

    public function gscfff_setup_new_site($new_site)
    {
        if (!is_plugin_active_for_network(GSCFFF_FLUENTFORM_CONNECTOR_BASE_NAME)) {
            return;
        }
        switch_to_blog((int) $new_site->blog_id);
        $this->gscfff_setup_current_site();
        restore_current_blog();
    }

    /**
     * Add widget to the dashboard
     *
     * @since 1.0.0
     */

    public function gscfff_fluentform_summary_widget()
    {
        $title = "<img style='width:30px;margin-right: 10px;' src='" . GSCFFF_FLUENTFORM_CONNECTOR_URL . "assets/img/fluent-forms-gsc.png'>";
        $title .= '<span>' . __('Fluent Forms - GSheetConnector', 'gsheetconnector-for-fluentform') . '</span>';

        wp_add_dashboard_widget(
            'gscfff_dashboard',
            $title,
            array($this, 'gscfff_fluentform_summary_dashboard')
        );
    }

    /**
     * Display widget contents
     *
     * @since 1.0.0
     */

    public function gscfff_fluentform_summary_dashboard()
    {
        include_once GSCFFF_FLUENTFORM_CONNECTOR_PATH . '/includes/pages/gs-fluentform-dashboard-widget.php';
    }
    /**
     * Adds a settings link to the plugin action row on the WordPress plugins page.
     *
     * @param array $links Existing plugin action links.
     * @return array Updated list of links including the connector settings entry.
     */

    public function gscfff_connector_settings_plugin_action_links($links)
    {
        // We shouldn't encourage editing our plugin directly.
        unset($links['edit']);
        // Add our custom links to the returned array value.
        return array_merge(
            array(
                '<a href="' . admin_url('admin.php?page=fluentform-google-sheet-config&tab=dashboard') . '">' . __('Settings', 'gsheetconnector-for-fluentform') . '</a>',
            ),
            $links
        );
    }

    /**
     * Flush the cached Fluent Form field configuration when a form changes,
     * so submission label mapping never uses stale field data.
     *
     * @since 1.1.1
     * @param int $form_id The Fluent Form ID that was updated.
     * @return void
     */
    public function flush_form_fields_cache($form_id)
    {
        $form_id = absint($form_id);
        if ($form_id) {
            wp_cache_delete('gscfff_form_fields_' . $form_id);
        }
    }

    /**
     * If Fluent Form  plugin is not installed or activated then throw the error
     *
     * @access public
     * @return mixed error_message, an array containing the error message
     *
     * @since 1.0.0 initial version
     */

    public function gscfff_fluent_form_missing_notice()
    {
        $plugin_error = GSCFFF_Fluentform_Connector_Utility::instance()->admin_notice(array(
            'type' => 'error',
            'message' => __('Google Sheet Connector Add-on requires fluent form plugin to be installed and activated.', 'gsheetconnector-for-fluentform')
        ));
        echo esc_attr($plugin_error);
    }

    /**
     * Validate parent Plugin fluent Form  exist and activated
     * @access public
     * @since 1.0.0
     */

    public function validate_parent_plugin_exists()
    {
        $plugin = plugin_basename(__FILE__);
        if ((!is_plugin_active('fluentform/fluentform.php')) || (!file_exists(plugin_dir_path(__DIR__) . 'fluentform/fluentform.php'))) {
            add_action('admin_notices', array($this, 'gscfff_fluent_form_missing_notice'));
            add_action('network_admin_notices', array($this, 'gscfff_fluent_form_missing_notice'));
            deactivate_plugins($plugin);
            if (
                isset($_GET['activate'], $_GET['_wpnonce']) &&
                wp_verify_nonce(
                    sanitize_text_field(wp_unslash($_GET['_wpnonce'])),
                    'activate-plugin_' . $plugin
                )
            ) {
                unset($_GET['activate']);
            }
        }
    }



    /**
     * Send Fluent Forms form submission data to connected Google Sheets feed.
     *
     * This function:
     *  - Retrieves the latest submission data from Fluent Forms.
     *  - Flattens and formats field data.
     *  - Adds additional metadata (e.g. IP, user info, time).
     *  - Maps field names to user-friendly labels.
     *  - Sends the structured data to the appropriate connected Google Sheet tabs.
     *
     * @param int   $entry_id  The ID of the Fluent Forms entry.
     * @param array $gscfff_formData  The form data submitted.
     * @param object $gscfff_form     The Fluent Forms form object.
     */

    public function send_form_fields_to_google_sheets_feed($entry_id, $gscfff_formData, $gscfff_form)
    {
        global $wpdb;

        try {
            $gscfff_form_id = $gscfff_form->id;

            // Get submission object using FluentForm model
            $submission = \FluentForm\App\Models\Submission::find($entry_id);
            if (!$submission) {
                return;
            }

            // Decode response data from JSON
            $response_raw = $submission->response;

            $responseData = json_decode($response_raw, true);
            if (!is_array($responseData)) {
                $responseData = [];
            }

            $gscfff_cache_key = 'gscfff_form_fields_' . $gscfff_form_id;
            $gscfff_form_config = wp_cache_get($gscfff_cache_key);

            if (false === $gscfff_form_config) {
                global $wpdb;

                // Fetch form structure to get field labels
                $gscfff_form_row = $wpdb->get_row(
                    $wpdb->prepare("SELECT form_fields FROM {$wpdb->prefix}fluentform_forms WHERE id = %d", $gscfff_form_id)
                );

                if (! $gscfff_form_row) {
                    return;
                }

                $gscfff_form_config = json_decode($gscfff_form_row->form_fields, true);

                // Cache the final array for 1 day
                wp_cache_set($gscfff_cache_key, $gscfff_form_config, '', DAY_IN_SECONDS);
            }

            $field_labels = GSCFFF_Fluentform_Connector_Utility::build_field_label_map($gscfff_form_config);
            $data = array_merge($gscfff_formData, $responseData);
            $flat_data = [];
            foreach ($data as $key => $gscfff_value) {
                if (is_array($gscfff_value)) {
                    $flat_data[$key] = self::is_assoc($gscfff_value) ? implode(' ', array_values($gscfff_value)) : implode(', ', $gscfff_value);
                } else {
                    $flat_data[$key] = trim((string) $gscfff_value);
                }
            }
            if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
                $user_ip = sanitize_text_field(wp_unslash($_SERVER['HTTP_CLIENT_IP']));
            } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
                $user_ip = sanitize_text_field(wp_unslash($_SERVER['HTTP_X_FORWARDED_FOR']));
            } else {
                $user_ip = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''));
            }

            $source_url = isset($_SERVER['_wp_http_referer']) ? sanitize_text_field(wp_unslash($_SERVER['_wp_http_referer'])) : '';
            $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '';


            $user = strtolower($user_agent);
            if (strpos($user, 'windows') !== false) {
                $device_type = 'Windows';
            } elseif (strpos($user, 'macintosh') !== false || strpos($user, 'mac os') !== false) {
                $device_type = 'Mac';
            } elseif (strpos($user, 'linux') !== false && strpos($user, 'android') === false) {
                $device_type = 'Linux';
            } else {
                $device_type = 'Unknown';
            }

            $flat_data['Submission ID'] = $entry_id;
            $flat_data['User Name'] = $submission->user_id ? get_userdata($submission->user_id)->display_name : '';
            $flat_data['Status'] = $submission->status ?? '';
            $flat_data['Created At'] = $submission->created_at ?? '';
            $flat_data['Ip'] = $user_ip;
            $flat_data['Source Url'] = $source_url;
            $flat_data['Browser'] = $user_agent;
            $flat_data['Device'] = $device_type;


            $mapped_data = [];
            foreach ($flat_data as $key => $gscfff_value) {
                $label = $field_labels[$key] ?? ucwords(str_replace(['_', '-'], ' ', $key));
                $mapped_data[$label] = ($gscfff_value === null) ? '' : (string) $gscfff_value;
            }

            global $wpdb;

            $gscfff_table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';

            // Current Fluent Form ID
            $gscfff_form_id = $gscfff_form->id;



            // 2. Concatenate the query string instead of interpolating it inside braces
            $gscfff_feeds = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM " . esc_sql($gscfff_table_name) . " WHERE form_id = %d AND status = %d",
                    $gscfff_form_id,
                    1
                )
            );

            if (empty($gscfff_feeds)) {

                return;
            }

            include_once GSCFFF_FLUENTFORM_CONNECTOR_ROOT . '/lib/google-sheets.php';

            foreach ($gscfff_feeds as $gscfff_feed) {

                //  Decode sheet details (JSON, with legacy serialized fallback).
                $spreadsheetData = GSCFFF_Fluentform_Connector_Utility::decode_sheet_details($gscfff_feed->sheet_details);

                if (empty($spreadsheetData)) {
                    continue;
                }

                $spreadsheet_id = $spreadsheetData['sheet-id'] ?? '';
                $gscfff_tab_name       = $spreadsheetData['sheet-tab-name'] ?? '';
                $gscfff_tab_id         = $spreadsheetData['tab-id'] ?? '';

                if (!$spreadsheet_id || !$gscfff_tab_name) {

                    continue;
                }

                //  Send data to Google Sheet. (add_row_feed() resolves the token
                //  itself, so no separate auth() call is needed — P6.)
                $doc = new GSC_FluentForm_GoogleSheet();
                $doc->setSpreadsheetId($spreadsheet_id);
                $doc->setWorkTabId($gscfff_tab_id);

                $gscfff_success = $doc->add_row_feed($spreadsheet_id, $gscfff_tab_name, $mapped_data, false);

                // Record the outcome in the activity log.
                $this->log_sync_activity($gscfff_form, $entry_id, $spreadsheet_id, $gscfff_success);

                // Never lose a submission: queue any failure for a scheduled retry.
                if (!$gscfff_success) {
                    $this->enqueue_failed_row(array(
                        'spreadsheet_id' => $spreadsheet_id,
                        'tab_name'       => $gscfff_tab_name,
                        'tab_id'         => $gscfff_tab_id,
                        'data'           => $mapped_data,
                        'form_id'        => (int) $gscfff_form_id,
                        'entry_id'       => (int) $entry_id,
                        'attempts'       => 0,
                    ));
                }
            }
        } catch (Exception $e) {
            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log('FluentForms GSheetConnector Error (Entry ID: ' . $entry_id . '): ' . $e->getMessage());
        }
    }
    /**
     * Check if the given array is associative.
     *
     * Returns true if the array has string keys.
     *
     * @access private
     * @since 1.0.0 Initial version
     */

    private static function is_assoc(array $arr)
    {
        return array_keys($arr) !== range(0, count($arr) - 1);
    }

    /**
     * Record the outcome of a single feed sync in the activity log table.
     *
     * This populates {prefix}gsc_fluentform_activity_log so administrators can
     * audit which submissions reached Google Sheets and which failed.
     *
     * @since 1.1.1
     * @param object $form     Fluent Forms form object.
     * @param int    $entry_id Submission entry ID.
     * @param string $sheet_id Target spreadsheet ID.
     * @param bool   $success  Whether the row was appended successfully.
     * @return void
     */
    private function log_sync_activity($form, $entry_id, $sheet_id, $success)
    {
        global $wpdb;

        $table = $wpdb->prefix . 'gsc_fluentform_activity_log';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->insert(
            $table,
            array(
                'date'       => current_time('mysql'),
                'form_id'    => isset($form->id) ? (int) $form->id : 0,
                'form_name'  => isset($form->title) ? sanitize_text_field($form->title) : '',
                'entry_id'   => (int) $entry_id,
                'status'     => $success ? 'success' : 'failed',
                'error_type' => $success ? '' : 'sheet_append_failed',
                'message'    => $success
                    ? 'Row appended to Google Sheet.'
                    : 'Failed to append row; queued for retry.',
                'sheet_id'   => sanitize_text_field((string) $sheet_id),
                'user_id'    => get_current_user_id(),
                'ip_address' => isset($_SERVER['REMOTE_ADDR'])
                    ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']))
                    : '',
            ),
            array('%s', '%d', '%s', '%d', '%s', '%s', '%s', '%s', '%d', '%s')
        );
    }

    /**
     * Persist a failed Google Sheets append so it is never lost, and ensure a
     * one-off retry is scheduled. The queue is capped to avoid unbounded growth.
     *
     * @since 1.1.1
     * @param array $payload Row payload (spreadsheet_id, tab_name, tab_id, data, ...).
     * @return void
     */
    public function enqueue_failed_row($payload)
    {
        $queue = get_option('gscfff_failed_row_queue', array());
        if (!is_array($queue)) {
            $queue = array();
        }

        // Cap the queue so a persistent outage cannot bloat the options table.
        if (count($queue) >= 200) {
            array_shift($queue);
        }

        $queue[] = $payload;
        update_option('gscfff_failed_row_queue', $queue, false);

        if (!wp_next_scheduled('gscfff_retry_failed_rows')) {
            wp_schedule_single_event(time() + 300, 'gscfff_retry_failed_rows');
        }
    }

    /**
     * Scheduled handler that reprocesses queued failed rows with a bounded
     * number of attempts. Successful rows are removed; still-failing rows are
     * retried later (up to 5 attempts) before being dropped and logged.
     *
     * @since 1.1.1
     * @return void
     */
    public function process_failed_row_queue()
    {
        $queue = get_option('gscfff_failed_row_queue', array());
        if (empty($queue) || !is_array($queue)) {
            return;
        }

        include_once GSCFFF_FLUENTFORM_CONNECTOR_ROOT . '/lib/google-sheets.php';

        $remaining = array();

        foreach ($queue as $item) {
            if (empty($item['spreadsheet_id']) || empty($item['data'])) {
                continue;
            }

            $doc = new GSC_FluentForm_GoogleSheet();
            $doc->setSpreadsheetId($item['spreadsheet_id']);
            $doc->setWorkTabId(isset($item['tab_id']) ? $item['tab_id'] : '');

            $success = $doc->add_row_feed(
                $item['spreadsheet_id'],
                isset($item['tab_name']) ? $item['tab_name'] : '',
                $item['data'],
                false
            );

            if ($success) {
                continue;
            }

            $item['attempts'] = isset($item['attempts']) ? (int) $item['attempts'] + 1 : 1;

            if ($item['attempts'] < 5) {
                $remaining[] = $item;
            } else {
                GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log(
                    '[GSheet] Dropping submission ' . (isset($item['entry_id']) ? $item['entry_id'] : '?') .
                        ' after 5 failed retry attempts.'
                );
            }
        }

        update_option('gscfff_failed_row_queue', $remaining, false);

        // Reschedule if work remains.
        if (!empty($remaining) && !wp_next_scheduled('gscfff_retry_failed_rows')) {
            wp_schedule_single_event(time() + 600, 'gscfff_retry_failed_rows');
        }
    }

    /**
     * Register the Google Sheet submenu under the Fluent Forms menu in the WordPress admin.
     */

    public function add_admin_menu()
    {

        if (! current_user_can('manage_options')) {
            return;
        }

        add_submenu_page(
            'fluent_forms',
            __('Google Sheets', 'gsheetconnector-for-fluentform'),
            __('Google Sheets', 'gsheetconnector-for-fluentform'),
            'manage_options',
            'fluentform-google-sheet-config',
            array($this, 'gscfff_google_sheet_configuration')
        );
    }

    /**
     * Render the Google Sheet configuration page.
     * Loads the settings template from the includes/pages directory.
     */

    public function gscfff_google_sheet_configuration()
    {
        include(GSCFFF_FLUENTFORM_CONNECTOR_PATH . "includes/pages/google-sheet-settings.php");
    }


    /**
     * Called on activation.
     * Creates the site_options (required for all the sites in a multi-site setup)
     * If the current version doesn't match the new version, runs the upgrade
     *
     * @since 1.0.0
     */

    private function run_on_activation()
    {
        // Save plugin version.
        $plugin_options = get_site_option('gscfff_google_sheet_info');

        if (false === $plugin_options) {
            $gscfff_google_sheet_info = array(
                'version' => GSCFFF_FLUENTFORM_CONNECTOR_VERSION,
                'db_version' => GSCFFF_FLUENTFORM_CONNECTOR_DB_VERSION,
            );
            update_site_option('gscfff_google_sheet_info', $gscfff_google_sheet_info);
        } elseif (GSCFFF_FLUENTFORM_CONNECTOR_DB_VERSION != $plugin_options['version']) {
            $this->run_on_upgrade();
        }

        // Fetch and save the API credentails.
        GSCFFF_Fluentform_Connector_Utility::instance()->save_api_credentials();
        $this->add_admin_database();
    }

    /**
     * Do things on plugin activation
     *
     * @since 1.0.0
     */

    public function gscfff_fluentform_connector_activate($network_wide)
    {
        $this->run_on_activation();

        if (function_exists('is_multisite') && is_multisite()) {
            // check if it is a network activation - if so, run the activation function for each blog id
            if ($network_wide) {
                // Get all blog IDs using native WP core function to bypass $wpdb
                $sites = get_sites([
                    'fields' => 'ids',
                    'number' => 0, // 0 retrieves all sites across the network
                ]);

                if (!empty($sites)) {
                    foreach ($sites as $blog_id) {
                        switch_to_blog($blog_id);
                        $this->run_for_site();
                        restore_current_blog();
                    }
                }
                return;
            }
        }

        // for non-network sites only
        $this->run_for_site();
        set_transient('gscfff_activation_redirect', true, 30);
    }

    /**
     * Redirect to the plugin settings page after activation.
     *
     * Hooked into admin_init so it runs on the first admin page load
     * following activation, once WordPress has finished the
     * activation request itself.
     *
     * @return void
     */

    public function gscfff_maybe_redirect_after_activation()
    {
        if (!get_transient('gscfff_activation_redirect')) {
            return;
        }

        delete_transient('gscfff_activation_redirect');

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Safe: core bulk-activation flag, no sensitive action taken
        if (isset($_GET['activate-multi'])) {
            return;
        }


        if (!current_user_can('manage_options')) {
            return;
        }

        wp_safe_redirect(admin_url('admin.php?page=fluentform-google-sheet-config&tab=dashboard'));
        exit;
    }
    /**
     * Called on activation.
     * Creates the options and DB (required by per site)
     *
     * @since 1.0.0
     */

    private function run_for_site()
    {
        try {
            if (!get_option('gscfff_fluentform_token')) {
                update_option('gscfff_fluentform_token', '');
            }
            if (!get_option('gscfff_fluentform_verify')) {
                update_option('gscfff_fluentform_verify', '');
            }
            if (!get_option('gscfff_fluentform_access_code')) {
                update_option('gscfff_fluentform_access_code', '');
            }
            if (!get_option('gscfff_fluentform_tab_roles_setting')) {
                update_option("gscfff_fluentform_tab_roles_setting", array());
            }
            if (!get_option('gscfff_fluentform_manual_setting')) {
                update_option('gscfff_fluentform_manual_setting', '0');
            }

            if (!get_option('gscfff_free_install_time')) {
                update_option('gscfff_free_install_time', time());
            }
            // GDPR notice, "Powered by" credit and Privacy Policy notice start enabled.
            // Only seeded when nothing is saved, so a choice made by the admin is kept.
            if (false === get_option('gscfff_free_privacy_settings')) {
                add_option('gscfff_free_privacy_settings', array(
                    'privacy'  => array('enabled' => 1, 'text' => '', 'page_id' => 0),
                    'gdpr'     => array('enabled' => 1, 'text' => '', 'page_id' => 0),
                    'branding' => array('enabled' => 1, 'display' => 'visible', 'nofollow' => 1),
                ));
            }
        } catch (Exception $e) {
            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log('Something Wrong : - ' . $e->getMessage());
        }
    }

    /**
     * Deactivate the plugin
     *
     * @since 1.0.0
     */

    public function gscfff_fluentform_connector_deactivate($network_wide)
    {
        // Clear the scheduled retry event so no orphaned cron job remains.
        $timestamp = wp_next_scheduled('gscfff_retry_failed_rows');
        if ($timestamp) {
            wp_unschedule_event($timestamp, 'gscfff_retry_failed_rows');
        }
        wp_clear_scheduled_hook('gscfff_retry_failed_rows');
    }

    /**
     * Called on uninstall - deletes site_options
     *
     * @since 1.0.0
     */

    private static function run_on_uninstall_free()
    {
        if (!defined('ABSPATH') && !defined('WP_UNINSTALL_PLUGIN')) {
            exit();
        }

        delete_site_option('gscfff_google_sheet_info');
    }

    /**
     *  Runs on plugin uninstall.
     *  a static class method or function can be used in an uninstall hook
     *
     *  @since 1.0.0
     */

    public static function gscfff_fluentform_connector_uninstall()
    {
        if (function_exists('is_multisite') && is_multisite()) {
            // Get all blog IDs using native WP core function to bypass $wpdb and handle caching
            $blog_ids = get_sites([
                'fields' => 'ids',
                'number' => 0, // 0 retrieves all sites across the network
            ]);

            $all_opted_in = true; // NEW

            if (!empty($blog_ids)) {
                foreach ($blog_ids as $blog_id) {
                    switch_to_blog($blog_id);

                    // NEW: read this BEFORE delete_for_site(), which removes the setting.
                    if (get_option('gscfff_uninstall_setting') !== '1') {
                        $all_opted_in = false;
                    }

                    GSCFFF_FluentForm_Connector_Init::delete_for_site();
                    restore_current_blog();
                }
            }

            // NEW: shared network data is removed only if every site chose to delete its data.
            if ($all_opted_in) {
                delete_site_option('gscfff_google_sheet_info');
                delete_site_option('gscfff_fluentform_free_api_creds');
            }
            return;
        }

        GSCFFF_FluentForm_Connector_Init::delete_for_site();
    }
    /**
     * Called on uninstall - deletes site_options
     *
     * @since 1.0.0
     */

    private static function run_on_uninstall()
    {
        if (!defined('ABSPATH') && !defined('WP_UNINSTALL_PLUGIN')) {
            exit();
        }

        delete_site_option('gscfff_google_sheet_info');
    }

    /**
     * Called on uninstall - deletes site specific options
     *
     * @since 1.0.0
     */

    private static function delete_for_site()
    {

        $saved_value = get_option('gscfff_uninstall_setting');
        if ($saved_value === '1') {
            delete_option('gscfff_fluentform_uninstall_plugin_settings');

            if (!is_multisite()) {
                delete_site_option('gscfff_google_sheet_info');
            }

            //Sheet Details
            delete_option('gscfff_sheetId');
            delete_option('gscfff_sync_feeds');
            delete_option('gscfff_sheet_feeds');

            // Method Save
            delete_option('gscfff_fluentform_manual_setting');
            delete_option('gscfff_sheet_fetch_date');
            delete_option('gscfff_fluentform_tab_roles_setting');
            delete_option('gscfff_fluentform_beta_setting');

            // Auto Method
            delete_option('gscfff_fluentform_access_code');
            delete_option('gscfff_fluentform_verify');
            delete_option('gscfff_fluentform_token');
            delete_option('gscfff_is_new_client_secret_fluentform_gscfree');
            delete_option('gscfff_fluentform_email_account');

            // Debug Log
            delete_option('gscfff_debug_log_file');

            // Failed-row retry queue
            delete_option('gscfff_failed_row_queue');

            // Performance migration flag
            delete_option('gscfff_feed_index_v1');

            // GDPR & Privacy Policy notices and last connected Google account.
            delete_option('gscfff_free_privacy_settings');
            delete_option('gscfff_free_last_connected_email');

            // Migration flags, install time and manual-method leftovers.
            delete_option('gscfff_options_migrated');
            delete_option('gscfff_feed_fields_migrated');
            delete_option('gscfff_credentials_encrypted_v1');
            delete_option('gscfff_free_install_time');
            delete_option('gscfff_validation_manual_setting');

            // API credentials (this site; the network copy is removed after the site loop on multisite).
            delete_option('gscfff_fluentform_free_api_creds');
            if (!is_multisite()) {
                delete_site_option('gscfff_fluentform_free_api_creds');
            }

            // Transients and scheduled events.
            delete_transient('gscfff_activation_redirect');
            delete_transient('gscfff_connected_email');
            delete_transient('gscfff_free_global_auth_state');
            wp_unschedule_hook('gscfff_retry_failed_rows');

            global $wpdb;

            // Dismissible notices ("gscfff_free_notice_<key>" and "..._<key>_time").
            // The "free" sub-prefix keeps the Pro add-on's notices untouched.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-time uninstall cleanup.
            $gscfff_notice_options = $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
                    $wpdb->esc_like('gscfff_free_notice_') . '%'
                )
            );
            foreach ((array) $gscfff_notice_options as $gscfff_notice_option) {
                delete_option($gscfff_notice_option);
            }

            // 1. Clear any cached references to this table or its structure to satisfy NoCaching
            wp_cache_delete('gscfff_db_settings_table', 'time_to_live');

            // 2. Run the drop operation
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange
            $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}gscfff_fluentforms_db_settings");

            // Activity log table (free plugin only).
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange
            $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}gsc_fluentform_activity_log");

           
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange
            $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}gsff_error_logs");
        

            // The preference itself goes last, once everything else is cleaned up.
            delete_option('gscfff_uninstall_setting');

            // 3. Clear the main object cache after modifying structural database parameters
            wp_cache_flush();
        }
        try {
        } catch (Exception $e) {
            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log('Something Wrong : - ' . $e->getMessage());
        }
    }

    /**
     * Google Sheets page action.
     * This method is called when the menu item "Google Sheets" is clicked.
     * @since 1.0.0
     */

    public function load_css_and_js_files()
    {
        add_action('admin_print_styles', array($this, 'add_css_files'));
        add_action('admin_print_scripts', array($this, 'add_js_files'));
    }

    /**
     * Enqueue Chart.js and the Entries Dashboard chart script.
     *
     * @since 1.1.3
     */
    private function gscfff_enqueue_chart_assets()
    {
        wp_enqueue_script(
            'gscfff-chart-js',
            GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/js/chart.umd.min.js',
            array(),
            '4.4.0',
            true
        );

        wp_enqueue_script(
            'gscfff-charts-js',
            GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/js/gs-fluentform-charts.js',
            array('gscfff-chart-js'),
            GSCFFF_FLUENTFORM_CONNECTOR_VERSION,
            true
        );
    }

    /**
     * Enqueue admin JavaScript files and pass localized variables.
     *
     * Loads main and pro extension scripts, and passes AJAX URL and nonce.
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    public function add_js_files()
    {
        if (! is_admin()) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';

        if ('fluentform-google-sheet-config' !== $page) {
            return;
        }

        $this->gscfff_enqueue_chart_assets();

        wp_enqueue_script(
            'gsc-connector-js-free',
            GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/js/gs-connector.js',
            array('jquery'),
            GSCFFF_FLUENTFORM_CONNECTOR_VERSION,
            true
        );

        wp_localize_script(
            'gsc-connector-js-free',
            'gsc_vars',
            array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce'   => wp_create_nonce('gscfff-ajax-nonce'),
            )
        );

        wp_enqueue_script(
            'gsc-connector-extensions-pro-free',
            GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/js/gs-connector-extensions.js',
            array('jquery'),
            GSCFFF_FLUENTFORM_CONNECTOR_VERSION,
            true
        );

        wp_enqueue_script(
            'gsc-connector-systeminfo-free',
            GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/js/gs-connector-systeminfo.js',
            array('jquery'),
            GSCFFF_FLUENTFORM_CONNECTOR_VERSION,
            true
        );

        // P7: defer these non-critical admin scripts (WP 6.3+ loading strategy;
        // ignored gracefully on older cores). They already load in the footer
        // with a jQuery dependency, so execution order is preserved.
        if (function_exists('wp_script_add_data')) {
            foreach (
                array(
                    'gsc-connector-js-free',
                    'gsc-connector-extensions-pro-free',
                    'gsc-connector-systeminfo-free',
                ) as $gscfff_handle
            ) {
                wp_script_add_data($gscfff_handle, 'strategy', 'defer');
            }
        }
    }

    /**
     * Enqueue css
     *
     * @since 1.0.0
     */

    public function add_css_files()
    {

        if (! is_admin()) {
            return;
        }

        $page = filter_input(INPUT_GET, 'page', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        if ('fluentform-google-sheet-config' !== $page) {
            return;
        }
        wp_enqueue_style(
            'gsc-fluentform-css-free',
            GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/css/gs-fluentform.css',
            [],
            GSCFFF_FLUENTFORM_CONNECTOR_VERSION,
            'all'
        );

        wp_enqueue_style(
            'gsc-connector-header-free',
            GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/css/header.css',
            [],
            GSCFFF_FLUENTFORM_CONNECTOR_VERSION,
            'all'
        );

        wp_enqueue_style(
            'gsc-connector-footer-free',
            GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/css/footer.css',
            [],
            GSCFFF_FLUENTFORM_CONNECTOR_VERSION,
            'all'
        );

        wp_enqueue_style(
            'gsc-connector-extra-style-free',
            GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/css/extra-style.css',
            [],
            GSCFFF_FLUENTFORM_CONNECTOR_VERSION,
            'all'
        );

        wp_enqueue_style(
            'gsc-connector-global-free',
            GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/css/global.css',
            [],
            GSCFFF_FLUENTFORM_CONNECTOR_VERSION,
            'all'
        );

        wp_enqueue_style(
            'gsc-connector-responsive-free',
            GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/css/responsive.css',
            [],
            GSCFFF_FLUENTFORM_CONNECTOR_VERSION,
            'all'
        );

        wp_enqueue_style(
            'gsc-connector-pro-feature',
            GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/css/pro-feature.css',
            [],
            GSCFFF_FLUENTFORM_CONNECTOR_VERSION,
            'all'
        );

        wp_enqueue_style(
            'gsc-connector-font-awesome-free',
            GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/css/fontawesome.css',
            [],
            GSCFFF_FLUENTFORM_CONNECTOR_VERSION,
            'all'
        );
    }

    /**
     * 
     * Load all the classes - as part of init action hook
     *
     * @since 1.0.0
     */

    public function load_all_classes()
    {
        if (!class_exists('GSCFFF_Integration_Service')) {
            include GSCFFF_FLUENTFORM_CONNECTOR_PATH . 'includes/pages/integration/class-fluentform-integration-service.php';
        }
        if (!class_exists('GSCFFF_Free_Feed_Table')) {
            include GSCFFF_FLUENTFORM_CONNECTOR_PATH . 'includes/pages/gs-fluentform-feed-table.php';
        }
        if (!class_exists('GSCFFF_Entries_Analytics')) {
            include GSCFFF_FLUENTFORM_CONNECTOR_PATH . 'includes/class-gscfff-entries-analytics.php';
        }
        if (!class_exists('GSCFFF_Privacy_Notices')) {
            include GSCFFF_FLUENTFORM_CONNECTOR_PATH . 'includes/class-gscfff-privacy-notices.php';
        }
        if (!class_exists('GSCFFF_Feed_Service')) {
            include GSCFFF_FLUENTFORM_CONNECTOR_PATH . 'includes/pages/feed/gs-feed-service.php';
        }
        if (!class_exists('GSCFFF_Fluentform_role_settings')) {
            include(GSCFFF_FLUENTFORM_CONNECTOR_PATH . 'includes/pages/gs-fluentform-role-setting.php');
        }
        if (!class_exists('GSCFFF_FluentForm_Extensions')) {
            include(GSCFFF_FLUENTFORM_CONNECTOR_PATH . 'includes/pages/extensions/gs-fluentform-extension-service.php');
        }
        if (is_admin()) {
            include_once GSCFFF_FLUENTFORM_CONNECTOR_PATH . 'includes/pages/gscfff-free-global-notices.php';
        }
    }

    /**
     * called on upgrade.
     * checks the current version and applies the necessary upgrades from that version onwards
     * @since 1.0.0
     */

    public function run_on_upgrade()
    {
        $plugin_options = get_site_option('gscfff_google_sheet_info');

        if (!empty($plugin_options) && $plugin_options['version'] == "1.0.11") {
            $this->upgrade_database_20();
        }
        // update the version value
        $gscfff_GS_info = array(
            'version' => GSCFFF_FLUENTFORM_CONNECTOR_VERSION,
            'db_version' => GSCFFF_FLUENTFORM_CONNECTOR_DB_VERSION
        );
        update_site_option('gscfff_google_sheet_info', $gscfff_GS_info);
        $this->run_for_site();

        // Encrypt Existing Method credentials saved in plaintext by older versions (runs once).
        $this->maybe_migrate_credentials_encryption();

        // P4: ensure the feed table has the (form_id, status) index (runs once).
        $this->ensure_feed_table_indexes();
    }

    /**
     * Encrypt the Existing Method credentials that older versions saved in plaintext.
     *
     * Covers the OAuth token (gscfff_fluentform_token) and the API client
     * credentials (gscfff_fluentform_free_api_creds, a site option on multisite).
     * Each value is only replaced after the encrypted copy decrypts back to the
     * exact original, so a failed conversion never loses a saved credential.
     * The done flag is set only when every credential was converted (or was
     * already encrypted/empty); otherwise it runs again on a later request.
     * Nothing is read or written when OpenSSL is unavailable or the flag is set.
     *
     * @since 1.1.3
     * @return void
     */
    private function maybe_migrate_credentials_encryption()
    {
        if (get_option('gscfff_credentials_encrypted_v1') || ! GSCFFF_Credential_Crypto::is_available()) {
            return;
        }

        $all_done = true;

        // OAuth token.
        $token = get_option('gscfff_fluentform_token');
        if (is_string($token) && '' !== $token && ! GSCFFF_Credential_Crypto::is_encrypted($token)) {
            $encrypted = GSCFFF_Credential_Crypto::encrypt($token);

            if (GSCFFF_Credential_Crypto::is_encrypted($encrypted) && GSCFFF_Credential_Crypto::decrypt($encrypted) === $token) {
                update_option('gscfff_fluentform_token', $encrypted, false);
                $all_done = $all_done && get_option('gscfff_fluentform_token') === $encrypted;
            } else {
                $all_done = false;
            }
        }

        // API client credentials.
        $creds = is_multisite()
            ? get_site_option('gscfff_fluentform_free_api_creds')
            : get_option('gscfff_fluentform_free_api_creds');

        if (is_array($creds)) {
            $encrypted_creds = $creds;
            $changed         = false;

            foreach ($creds as $creds_key => $creds_value) {
                if (! is_string($creds_value) || '' === $creds_value || GSCFFF_Credential_Crypto::is_encrypted($creds_value)) {
                    continue;
                }

                $encrypted = GSCFFF_Credential_Crypto::encrypt($creds_value);

                if (GSCFFF_Credential_Crypto::is_encrypted($encrypted) && GSCFFF_Credential_Crypto::decrypt($encrypted) === $creds_value) {
                    $encrypted_creds[$creds_key] = $encrypted;
                    $changed                     = true;
                } else {
                    $all_done = false;
                }
            }

            if ($changed) {
                if (is_multisite()) {
                    update_site_option('gscfff_fluentform_free_api_creds', $encrypted_creds);
                    $stored = get_site_option('gscfff_fluentform_free_api_creds');
                } else {
                    update_option('gscfff_fluentform_free_api_creds', $encrypted_creds);
                    $stored = get_option('gscfff_fluentform_free_api_creds');
                }
                $all_done = $all_done && $stored === $encrypted_creds;
            }
        }

        if ($all_done) {
            update_option('gscfff_credentials_encrypted_v1', 1);
        }
    }

    /**
     * Ensure the feed table has a composite index on (form_id, status).
     *
     * The submission sync queries feeds by form_id + status, so this index
     * avoids a full table scan on large sites. Idempotent and guarded by a
     * one-time option flag; safe on existing installations.
     *
     * @since 1.1.2
     * @return void
     */
    public function ensure_feed_table_indexes()
    {
        if (get_option('gscfff_feed_index_v1')) {
            return;
        }

        global $wpdb;
        $table = $wpdb->prefix . 'gscfff_fluentforms_db_settings';

        // Only touch the table if it exists.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));
        if ($exists !== $table) {
            return;
        }

        // Add the index only if it is not already present (avoids duplicates).
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $has_index = $wpdb->get_var(
            $wpdb->prepare(
                'SHOW INDEX FROM `' . esc_sql($table) . '` WHERE Key_name = %s',
                'form_status'
            )
        );

        if (null === $has_index) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
            $wpdb->query('ALTER TABLE `' . esc_sql($table) . '` ADD INDEX form_status (form_id, status)');
        }

        update_option('gscfff_feed_index_v1', 1, false);
    }

    public function upgrade_database_20()
    {
        // global $wpdb; // No longer needed as we bypass direct SQL execution

        // look through each of the blogs and upgrade the DB
        if (function_exists('is_multisite') && is_multisite()) {
            // Fetch all network site IDs using the standard core API to ensure caching and compliance
            $blog_ids = get_sites([
                'fields' => 'ids',
                'number' => 0, // Retrieves all sites across the network safely
            ]);

            if (!empty($blog_ids)) {
                foreach ($blog_ids as $blog_id) {
                    switch_to_blog($blog_id);
                    $this->upgrade_helper_20();
                    restore_current_blog();
                }
            }
            return;
        }

        $this->upgrade_helper_20();
    }

    public function upgrade_helper_20()
    {
        // Add the transient to redirect.
        $this->add_admin_database();
    }
    /**
     * Function for creating database table
     * @since 1.0.0
     */

    public function add_admin_database()
    {
        global $wpdb;

        $gscfff_table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';
        $charset_collate = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE $gscfff_table_name (
        id BIGINT(20) NOT NULL AUTO_INCREMENT,
        form_id BIGINT(20) NOT NULL,
        feed_name VARCHAR(500) NOT NULL,
        sheet_details LONGTEXT NULL,
        sheet_data_feed LONGTEXT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        status TINYINT(1) NOT NULL DEFAULT 1,
        PRIMARY KEY (id),
        KEY form_status (form_id, status)
        ) ENGINE=InnoDB $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);

        //  global $wpdb;
        $table = $wpdb->prefix . 'gsff_error_logs';
        $charset = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE {$table} (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        error_id VARCHAR(191) NOT NULL,
        code INT NOT NULL,
        message TEXT NOT NULL,
        details LONGTEXT NULL,
        created_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        KEY error_id (error_id),
        KEY code (code)
    ) {$charset};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
        $table = $wpdb->prefix . 'gsc_fluentform_activity_log';

        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            date DATETIME NOT NULL,
            form_id BIGINT NOT NULL,
            form_name VARCHAR(255),
            entry_id BIGINT,
            status VARCHAR(20),
            error_type VARCHAR(50),
            message TEXT,
            sheet_id VARCHAR(255),
            user_id BIGINT,
            ip_address VARCHAR(45),
            PRIMARY KEY (id)
        ) $charset;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    /**
     * Add custom link for the plugin beside activate/deactivate links
     * @param array $links Array of links to display below our plugin listing.
     * @return array Amended array of links.    * 
     * @since 1.5
     */
    public function gscfff_connector_plugin_action_links($links)
    {
        // Define the text for the "Get Pro" link
        $go_pro_text = esc_html__('Upgrade to Pro', 'gsheetconnector-for-fluentform');

        // Check if the Pro version of the plugin is installed and activated
        if (is_plugin_active('gsheetconnector-for-fluentform-pro/gsheetconnector-for-fluentform-pro')) {
            // If Pro version is active, return the links without adding the "Get Pro" link
            return $links;
        }

        // Add the action link to the plugin page with green color styling
        $links['go_pro'] = sprintf(
            '<a href="%s" target="_blank" class="gsheetconnector-pro-link" style="color: green;">%s</a>',
            esc_url('https://www.gsheetconnector.com/fluent-forms-google-sheet-connector-pro'),
            $go_pro_text
        );

        return $links;
    }
}
// Initialize the google sheet connector class
$gscfff_init = new GSCFFF_FluentForm_Connector_Init();
