<?php
/**
 * Plugin Name: GSheetConnector for FluentForm
 * Plugin URI: https://www.gsheetconnector.com/fluent-forms-google-sheet-connector-pro
 * Description: Send your Fluent Forms data to your Google Sheets.
 * Version: 1.1.0
 * Author: GSheetConnector
 * Author URI: https://www.gsheetconnector.com/
 * License:      GPLv2
 * License URI:  http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gsheetconnector-for-fluentform
 * Requires Plugins: fluentform 
 * Domain Path:       /languages
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}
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
                    'menu'                => array(
                        'slug'           => 'fluentform-google-sheet-config',
                        'first-path'     => 'admin.php?page=fluentform-google-sheet-config',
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

define('GSCFFF_FLUENTFORM_CONNECTOR_VERSION', '1.1.0');
define('GSCFFF_FLUENTFORM_CONNECTOR_DB_VERSION', '1.1.0');
define('GSCFFF_FLUENTFORM_CONNECTOR_ROOT', __DIR__);
define('GSCFFF_FLUENTFORM_CONNECTOR_BASE_NAME', plugin_basename(__FILE__));
define('GSCFFF_FLUENTFORM_CONNECTOR_PATH', plugin_dir_path(__FILE__));
define('GSCFFF_FLUENTFORM_CONNECTOR_URL', plugins_url('/', __FILE__));
define('GSCFFF_FLUENTFORM_CONNECTOR_AUTH_URL', 'https://oauth.gsheetconnector.com/auth-api.php');
define('GSCFFF_FLUENTFORM_CONNECTOR_AUTH_REDIRECT_URI', admin_url('admin.php?page=fluentform-google-sheet-config'));
define('GSCFFF_FLUENTFORM_CONNECTOR_AUTH_PLUGIN_NAME', 'fluentgsheetconnector');
define('GSCFFF_FLUENTFORM_CONNECTOR_API_URL', 'https://oauth.gsheetconnector.com/api-cred-old-api.php');
define('GSCFFF_FLUENTFORM_CONNECTOR_VERSION_API_URL', 'https://oauth.gsheetconnector.com/api-cred.php');

if (!class_exists('GSCFFF_Fluentform_Connector_Utility')) {
    include GSCFFF_FLUENTFORM_CONNECTOR_ROOT . '/includes/class-gs-utility.php';
}


// Include Library Files
require_once GSCFFF_FLUENTFORM_CONNECTOR_ROOT . '/lib/vendor/autoload.php';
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

        // Add admin menu page
        add_action('admin_menu', array($this, 'add_admin_menu'), 99);

        // Load CSS and JS files
        add_action('init', array($this, 'load_css_and_js_files'));

        // Load required PHP classes
        add_action('init', array($this, 'load_all_classes'));

        // Send form data to Google Sheets on submission
        add_action('fluentform_submission_inserted', array($this, 'send_form_fields_to_google_sheets_feed'), 10, 3);

        // AJAX call to clear debug logs
        add_action('wp_ajax_gscfff_clear_logs', array($this, 'gscfff_clear_logs'));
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
            if (isset($_GET['activate'])) {
                // Do not sanitize it because we are destroying the variables from URL
                unset($_GET['activate']);
            }
        }
    }

    /**
     * Add custom link for the plugin beside activate/deactivate links
     * @param array $links Array of links to display below our plugin listing.
     * @return array Amended array of links.    * 
     * @since 1.0.0
     */

    public function gscfff_connector_plugin_action_links($links)
    {
        // We shouldn't encourage editing our plugin directly.
        unset($links['edit']);
        // Add our custom links to the returned array value.
        return array_merge(
            array(
                '<a href="' . admin_url('admin.php?page=fluentform-google-sheet-config&tab=integration') . '">' . __('Settings', 'gsheetconnector-for-fluentform') . '</a>',
            ),
            $links
        );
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
     * @param array $formData  The form data submitted.
     * @param object $form     The Fluent Forms form object.
     */

    public function send_form_fields_to_google_sheets_feed($entry_id, $formData, $form)
    {
        global $wpdb;

        try {
            $form_id = $form->id;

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

            // Fetch form structure to get field labels
            $form_row = $wpdb->get_row(
                $wpdb->prepare("SELECT form_fields FROM {$wpdb->prefix}fluentform_forms WHERE id = %d", $form_id)
            );
            if (!$form_row) {
                return;
            }
            $form_config = json_decode($form_row->form_fields, true);

            // Step 1: Map field labels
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


            // Step 2: Flatten form + response data
            $data = array_merge($formData, $responseData);
            $flat_data = [];
            foreach ($data as $key => $value) {
                if (is_array($value)) {
                    $flat_data[$key] = self::is_assoc($value) ? implode(' ', array_values($value)) : implode(', ', $value);
                } else {
                    $flat_data[$key] = trim((string) $value);
                }
            }


            // Add meta fields
            $flat_data['Submission ID'] = $entry_id;
            $flat_data['User Name'] = $submission->user_id ? get_userdata($submission->user_id)->display_name : '';
            $flat_data['Status'] = $submission->status ?? '';
            $flat_data['Created At'] = $submission->created_at ?? '';
            $flat_data['Ip'] = $submission->ip ?? '';
            $flat_data['Source Url'] = $submission->source_url ?? '';
            $flat_data['Browser'] = $submission->browser ?? '';
            $flat_data['Device'] = $submission->device ?? '';

            // Step 3: Map to human-readable labels
            $mapped_data = [];
            foreach ($flat_data as $key => $value) {
                $label = $field_labels[$key] ?? ucwords(str_replace(['_', '-'], ' ', $key));
                $clean_value = str_replace(',', '', $value);
                $mapped_data[$label] = ($clean_value === '' || $clean_value === null) ? 'null' : $clean_value;
            }

            global $wpdb;

            $table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';

            // Current Fluent Form ID
            $form_id = $form->id;

            // 🔎 Get ONLY active feeds for this form
            $feeds = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$table_name} WHERE form_id = %d AND status = %d",
                    $form_id,
                    1
                )
            );

            if (empty($feeds)) {
                error_log('[GSCFFF] No active feeds found for form_id: ' . $form_id);
                return;
            }

            include_once GSCFFF_FLUENTFORM_CONNECTOR_ROOT . '/lib/google-sheets.php';

            foreach ($feeds as $feed) {

                // 🔹 Unserialize sheet details
                $spreadsheetData = maybe_unserialize($feed->sheet_details);

                if (!is_array($spreadsheetData)) {
                    error_log('[GSCFFF] Invalid sheet_details for feed ID: ' . $feed->id);
                    continue;
                }

                $spreadsheet_id = $spreadsheetData['sheet-id'] ?? '';
                $tab_name       = $spreadsheetData['sheet-tab-name'] ?? '';
                $tab_id         = $spreadsheetData['tab-id'] ?? '';

                if (!$spreadsheet_id || !$tab_name) {
                    error_log('[GSCFFF] Missing spreadsheet info for feed ID: ' . $feed->id);
                    continue;
                }

                // 🔹 Send data to Google Sheet
                $doc = new GSC_FluentForm_GoogleSheet();
                $doc->auth();
                $doc->setSpreadsheetId($spreadsheet_id);
                $doc->setWorkTabId($tab_id);

                $doc->add_row_feed($spreadsheet_id, $tab_name, $mapped_data, false);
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
     * Register the Google Sheet submenu under the Fluent Forms menu in the WordPress admin.
     */

    public function add_admin_menu()
    {
        $current_role = GSCFFF_Fluentform_Connector_Utility::instance()->get_current_user_role();
        if ($current_role === "administrator" || current_user_can('manage_shop_settings')) {
            add_submenu_page('fluent_forms', __('Google Sheet', 'gsheetconnector-for-fluentform'), __('Google Sheet', 'gsheetconnector-for-fluentform'), $current_role, 'fluentform-google-sheet-config', array($this, 'gscfff_google_sheet_configuration'));
        }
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
        global $wpdb;
        $this->run_on_activation();
        if (function_exists('is_multisite') && is_multisite()) {
            // check if it is a network activation - if so, run the activation function for each blog id
            if ($network_wide) {
                // Get all blog ids
                $blogids = $wpdb->get_col("SELECT blog_id FROM {$wpdb->base_prefix}blogs");
                foreach ($blogids as $blog_id) {
                    switch_to_blog($blog_id);
                    $this->run_for_site();
                    restore_current_blog();
                }
                return;
            }
        }
        // for non-network sites only
        $this->run_for_site();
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
        // register_deactivation_hook(__FILE__, 'clear_cron_job');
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
        global $wpdb;
        // self::run_on_uninstall();
        if (function_exists('is_multisite') && is_multisite()) {
            // Get all blog ids; foreach of them call the uninstall procedure
            $blog_ids = $wpdb->get_col("SELECT blog_id FROM {$wpdb->base_prefix}blogs");

            // Get all blog ids; foreach them and call the install procedure on each of them if the plugin table is found
            foreach ($blog_ids as $blog_id) {
                switch_to_blog($blog_id);
                GSCFFF_FluentForm_Connector_Init::delete_for_site();
                restore_current_blog();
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

            // db version
            delete_site_option('gscfff_google_sheet_info');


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
            delete_option('gscfff_fluentform_service_account_json');

            // Debug Log
            delete_option('gscfff_debug_log_file');

            // Delete API Credentials   
            delete_option('gscfff_fluentform_pro_api_creds');
            delete_site_option('gscfff_fluentform_pro_api_creds');

            // Drop the table if it exists
            global $wpdb;

            $wpdb->query(
                "DROP TABLE IF EXISTS {$wpdb->prefix}gscfff_fluentforms_db_settings"
            );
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
     * Enqueue admin JavaScript files and pass localized variables.
     *
     * Loads main and pro extension scripts, and passes AJAX URL and nonce.
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    public function add_js_files()
    {
        if (is_admin()) {
            wp_enqueue_script(
                'gsc-connector-js-free',
                GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/js/gs-connector.js',
                array(),
                GSCFFF_FLUENTFORM_CONNECTOR_VERSION,
                true
            );
        }

        wp_localize_script('gsc-connector-js', 'gsc_vars', [
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('gscfff-ajax-nonce')
        ]);

        if (is_admin()) {
            wp_enqueue_script(
                'gsc-connector-extensions-pro-free',
                GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/js/gs-connector-extensions.js',
                array(),
                GSCFFF_FLUENTFORM_CONNECTOR_VERSION,
                true
            );
        }

        if (is_admin()) {
            wp_enqueue_script(
                'gsc-connector-systeminfo-free',
                GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/js/gs-connector-systeminfo.js',
                array(),
                GSCFFF_FLUENTFORM_CONNECTOR_VERSION,
                true
            );
        }
    }

    /**
     * Enqueue css
     *
     * @since 1.0.0
     */

    public function add_css_files()
    {
        if (is_admin() && (isset($_GET['page']) && ($_GET['page'] == 'fluentform-google-sheet-config'))) {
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
        if (!class_exists('GSCFFF_Feed_Service')) {
            include GSCFFF_FLUENTFORM_CONNECTOR_PATH . 'includes/pages/feed/gs-feed-service.php';
        }
        if (!class_exists('GSCFFF_Fluentform_role_settings')) {
            include(GSCFFF_FLUENTFORM_CONNECTOR_PATH . 'includes/pages/gs-fluentform-role-setting.php');
        }
        if (!class_exists('GSCFFF_FluentForm_Extensions')) {
            include(GSCFFF_FLUENTFORM_CONNECTOR_PATH . 'includes/pages/extensions/gs-fluentform-extension-service.php');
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
    }
    public function upgrade_database_20()
    {
        global $wpdb;

        // look through each of the blogs and upgrade the DB
        if (function_exists('is_multisite') && is_multisite()) {
            //Get all blog ids;
            $blog_ids = $wpdb->get_col("SELECT blog_id FROM {$wpdb->base_prefix}blogs");
            foreach ($blog_ids as $blog_id) {
                switch_to_blog($blog_id);
                $this->upgrade_helper_20();
                restore_current_blog();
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

        $table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';
        $charset_collate = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE $table_name (
        id BIGINT(20) NOT NULL AUTO_INCREMENT,
        form_id BIGINT(20) NOT NULL,
        feed_name VARCHAR(500) NOT NULL,
        sheet_details LONGTEXT NULL,
        sheet_data_feed LONGTEXT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        status TINYINT(1) NOT NULL DEFAULT 1,
        PRIMARY KEY (id)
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
     * 
     * System information.
     * @since 1.0.0
     */

    public function gscfff_system_info()
    {

        global $wpdb;

        // Get WordPress version.
        $wp_version = get_bloginfo('version');

        // Get theme info.
        $theme_data = wp_get_theme();
        $theme_name_version = $theme_data->get('Name') . ' ' . $theme_data->get('Version');
        $parent_theme = $theme_data->get('Template');

        if (!empty($parent_theme)) {
            $parent_theme_data = wp_get_theme($parent_theme);
            $parent_theme_name_version = $parent_theme_data->get('Name') . ' ' . $parent_theme_data->get('Version');
        } else {
            $parent_theme_name_version = 'N/A';
        }

        // Check plugin version and subscription plan.
        $plugin_version = defined('GSCFFF_FLUENTFORM_CONNECTOR_VERSION') ? GSCFFF_FLUENTFORM_CONNECTOR_VERSION : 'N/A';
        $plugin_data = get_plugin_data(__FILE__);
        $plugin_name = $plugin_data['Name'];
        $subscription_plan = 'FREE';

        $api_token_auto = get_option('gscfff_fluentform_token');
        $auth_method = get_option('gscfff_fluentform_manual_setting');
        $auth = "";


        if ($auth_method === '0') {
            $gscfff_google_sheet_auto = new GSC_FluentForm_GoogleSheet();
            $email_account_auto = $gscfff_google_sheet_auto->gsheet_print_google_account_email();
            $connected_email = !empty($email_account_auto) ? esc_html($email_account_auto) : 'Not Connected';
            $auth = 'Authenticated Using Existing Method';
        } else {
            // Auto authentication is the  method available.
            $connected_email = 'Not Connected';
            $auth = 'No Method';
        }

        // Check Google Permission.
        $gsc_verify_status = get_option('gscfff_fluentform_verify');
        $search_permission = ($gsc_verify_status === 'valid') ? 'Granted' : 'Denied';

        // Create the system info HTML.
        $system_info  = '<div class="system-statuswc">';
        $system_info .= '<div class="mb-20 mt-20">
    <button id="show-info-button" class="info-button">'
            . esc_html__('GSheetConnector Status', 'gsheetconnector-for-fluentform') .
            '<span class="dashicons dashicons-arrow-down"></span>
    </button>
</div>';

        $system_info .= '<div id="info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30" style="display:none;">';
        $system_info .= '<table>';

        $system_info .= '<tr>
    <td>' . esc_html__('Plugin Name', 'gsheetconnector-for-fluentform') . '</td>
    <td class="fw-600 common-badge-table info-name-blue">' . esc_html($plugin_name) . '</td>
</tr>';

        $system_info .= '<tr>
    <td>' . esc_html__('Plugin Version', 'gsheetconnector-for-fluentform') . '</td>
    <td class="fw-600 common-badge-table info-name-blue">' . esc_html($plugin_version) . '</td>
</tr>';

        $system_info .= '<tr>
    <td>' . esc_html__('Plugin Subscription Plan', 'gsheetconnector-for-fluentform') . '</td>
    <td class="fw-600 common-badge-table pro-badge">' . esc_html($subscription_plan) . '</td>
</tr>';

        $system_info .= '<tr>
    <td>' . esc_html__('Connected Email Account', 'gsheetconnector-for-fluentform') . '</td>
    <td class="fw-600">' . esc_html($connected_email) . '</td>
</tr>';

        $system_info .= '<tr>
    <td>' . esc_html__('Authentication method for connecting to Google Sheets', 'gsheetconnector-for-fluentform') . '</td>
    <td class="fw-600">' . esc_html($auth) . '</td>
</tr>';    //if ($search_permission == "Given") {
        //$gscpclass = 'permission-given';
        //} else {
        //$gscpclass = 'permission-not-given';
        //}
        $permission_class = ($search_permission === 'Granted') ? 'permission-given' : 'permission-not-given';

        //$system_info .= '<tr><td>Google Drive Permission</td><td class="' . $gscpclass . '">' . esc_html($search_permission) . '</td></tr>';
        //$system_info .= '<tr><td>Google Sheet Permission</td><td class="' . $gscpclass . '">' . esc_html($search_permission) . '</td></tr>';
        $system_info .= '<tr>
    <td>' . esc_html__('Google Drive Permission', 'gsheetconnector-for-fluentform') . '</td>
    <td class="fw-700 permission-badge ' . esc_attr($permission_class) . '">
        ' . esc_html($search_permission) . '
    </td>
</tr>';

        $system_info .= '<tr>
    <td>' . esc_html__('Google Sheet Permission', 'gsheetconnector-for-fluentform') . '</td>
    <td class="fw-700 permission-badge ' . esc_attr($permission_class) . '">
        ' . esc_html($search_permission) . '
    </td>
</tr>';

        //$system_info .= '<tr><td>Google Drive Permission</td><td>' . esc_html( $search_permission ) . '</td></tr>';
        //$system_info .= '<tr><td>Google Sheet Permission</td><td>' . esc_html( $search_permission ) . '</td></tr>';
        $system_info .= '</table>';
        $system_info .= '</div>';
        // Add WordPress info.
        // Create a button for WordPress info.


        $system_info .= '<div class="mb-20 mt-20">
    <button id="show-wordpress-info-button" class="info-button">'
            . esc_html__('WordPress', 'gsheetconnector-for-fluentform') .
            '<span class="dashicons dashicons-arrow-down"></span>
    </button>
</div>';

        $system_info .= '<div id="wordpress-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30" style="display:none;">';
        $system_info .= '<table>';

        $system_info .= '<tr><td>' . esc_html__('Version', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600 common-badge-table info-name-blue">' . esc_html(get_bloginfo('version')) . '</td></tr>';

        $system_info .= '<tr><td>' . esc_html__('Site Language', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html(get_bloginfo('language')) . '</td></tr>';

        $system_info .= '<tr><td>' . esc_html__('Debug Mode', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600 common-badge-table info-name-yellow">' . esc_html(WP_DEBUG ? __('Enabled', 'gsheetconnector-for-fluentform') : __('Disabled', 'gsheetconnector-for-fluentform')) . '</td></tr>';

        $system_info .= '<tr><td>' . esc_html__('Home URL', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600 common-badge-table info-name-blue">' . esc_url(get_home_url()) . '</td></tr>';

        $system_info .= '<tr><td>' . esc_html__('Site URL', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600 common-badge-table info-name-blue">' . esc_url(get_site_url()) . '</td></tr>';

        $system_info .= '<tr><td>' . esc_html__('Permalink structure', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html(get_option('permalink_structure')) . '</td></tr>';

        $system_info .= '<tr><td>' . esc_html__('Is this site using HTTPS?', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html(is_ssl() ? __('Yes', 'gsheetconnector-for-fluentform') : __('No', 'gsheetconnector-for-fluentform')) . '</td></tr>';

        $system_info .= '<tr><td>' . esc_html__('Is this a multisite?', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html(is_multisite() ? __('Yes', 'gsheetconnector-for-fluentform') : __('No', 'gsheetconnector-for-fluentform')) . '</td></tr>';

        $system_info .= '<tr><td>' . esc_html__('Can anyone register on this site?', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html(get_option('users_can_register') ? __('Yes', 'gsheetconnector-for-fluentform') : __('No', 'gsheetconnector-for-fluentform')) . '</td></tr>';

        $system_info .= '<tr><td>' . esc_html__('Is this site discouraging search engines?', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html(get_option('blog_public') ? __('No', 'gsheetconnector-for-fluentform') : __('Yes', 'gsheetconnector-for-fluentform')) . '</td></tr>';

        $system_info .= '<tr><td>' . esc_html__('Default comment status', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html(get_option('default_comment_status')) . '</td></tr>';

        $server_ip = isset($_SERVER['REMOTE_ADDR']) ? filter_var(wp_unslash($_SERVER['REMOTE_ADDR']), FILTER_VALIDATE_IP) : '';

        if (filter_var($server_ip, FILTER_VALIDATE_IP) === false) {
            $environment_type = __('Unknown', 'gsheetconnector-for-fluentform');
        } else {
            $known_local_ips = array('127.0.0.1', '::1');
            $isLocalhost = in_array($server_ip, $known_local_ips, true);
            $environment_type = $isLocalhost
                ? __('Localhost', 'gsheetconnector-for-fluentform')
                : __('Production', 'gsheetconnector-for-fluentform');
        }

        // Environment Type Row
        $system_info .= '<tr><td>' . esc_html__('Environment type', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600 common-badge-table info-name-yellow">' . esc_html($environment_type) . '</td></tr>';

        // User Count
        $user_count  = count_users();
        $total_users = isset($user_count['total_users']) ? (int) $user_count['total_users'] : 0;

        $system_info .= '<tr><td>' . esc_html__('User Count', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html($total_users) . '</td></tr>';

        // Communication with WordPress.org
        $system_info .= '<tr><td>' . esc_html__('Communication with WordPress.org', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html(get_option('blog_publicize') ? __('Yes', 'gsheetconnector-for-fluentform') : __('No', 'gsheetconnector-for-fluentform')) . '</td></tr>';

        // Close WordPress Info Table
        $system_info .= '</table>';
        $system_info .= '</div>';



        /* ===============================
   Active Theme Information
================================= */

        $active_theme = wp_get_theme();

        $system_info .= '<div class="mb-20 mt-20">
    <button id="show-active-info-button" class="info-button">'
            . esc_html__('Active Theme', 'gsheetconnector-for-fluentform') .
            '<span class="dashicons dashicons-arrow-down"></span>
    </button>
</div>';

        $system_info .= '<div id="active-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30" style="display:none;">';
        $system_info .= '<table>';

        $system_info .= '<tr><td>' . esc_html__('Name', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600 common-badge-table info-name-blue">' . esc_html($active_theme->get('Name')) . '</td></tr>';

        $system_info .= '<tr><td>' . esc_html__('Version', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600 common-badge-table info-name-blue">' . esc_html($active_theme->get('Version')) . '</td></tr>';

        $system_info .= '<tr><td>' . esc_html__('Author', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . wp_kses_post($active_theme->get('Author')) . '</td></tr>';

        $system_info .= '<tr><td>' . esc_html__('Author website', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_url($active_theme->get('AuthorURI')) . '</td></tr>';

        $system_info .= '<tr><td>' . esc_html__('Theme directory location', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html($active_theme->get_template_directory()) . '</td></tr>';

        $system_info .= '</table>';
        $system_info .= '</div>';

        // Get a list of other plugins you want to check compatibility with.
        $other_plugins = array(
            'plugin-folder/plugin-file.php', // Replace with the actual plugin slug
            // Add more plugins as needed.
        );
        $active_plugins = get_option('active_plugins', array());
        // Network Active Plugins.
        if (is_multisite()) {
            $network_active_plugins = get_site_option('active_sitewide_plugins', array());
            if (!empty($network_active_plugins)) {
                $system_info .= '<div class="mb-20 mt-20"><button id="show-netplug-info-button" class="info-button">Network Active plugins<span class="dashicons dashicons-arrow-down"></span></div>';
                $system_info .= '<div id="netplug-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30" style="display:none;">';
                $system_info .= '<table>';
                foreach ($network_active_plugins as $plugin => $plugin_data) {
                    $plugin_data = get_plugin_data(WP_PLUGIN_DIR . '/' . $plugin);
                    $system_info .= '<tr><td>' . $plugin_data['Name'] . '</td><td>' . $plugin_data['Version'] . '</td></tr>';
                }
                // Add more network active plugin statuses here...
                $system_info .= '</table>';
                $system_info .= '</div>';
            }
        }
        // Active plugins.
        // Total active plugins count
        $total_active_plugins = is_array($active_plugins) ? count($active_plugins) : 0;

        $system_info .= '<div class="mb-20 mt-20">
    <button id="show-acplug-info-button" class="info-button">'
            . esc_html__('Active Plugins', 'gsheetconnector-for-fluentform') .
            ' (' . esc_html($total_active_plugins) . ')
    <span class="dashicons dashicons-arrow-down"></span>
    </button>
</div>';

        $system_info .= '<div id="acplug-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30" style="display:none;">';
        $system_info .= '<table>';

        // Retrieve all active plugins data.
        $active_plugins_data = array();
        $active_plugins = get_option('active_plugins', array());

        // Include the necessary WordPress file.
        require_once ABSPATH . 'wp-admin/includes/plugin.php';

        $all_plugins = get_plugins();
        foreach ($active_plugins as $plugin) {
            if (isset($all_plugins[$plugin])) {
                $plugin_data = $all_plugins[$plugin];
                $active_plugins_data[$plugin] = array(
                    'name' => $plugin_data['Name'],
                    'version' => $plugin_data['Version'],
                    'count' => 0, // Initialize the count to zero.
                );
            }
        }

        // Count the number of active installations for each plugin.
        foreach ($all_plugins as $plugin_file => $plugin_data) {
            if (array_key_exists($plugin_file, $active_plugins_data)) {
                ++$active_plugins_data[$plugin_file]['count'];
            }
        }

        // Sort plugins based on the number of active installations (descending order).
        uasort(
            $active_plugins_data,
            function ($a, $b) {
                return $b['count'] - $a['count'];
            }
        );

        // Display the top 5 most used plugins.
        $counter = 0;
        foreach ($active_plugins_data as $plugin_data) {
            $system_info .= '<tr><td>' . $plugin_data['name'] . '</td><td class="fw-600 common-badge-table info-name-blue">' . $plugin_data['version'] . '</td></tr>';
            // ++$counter;
            // if ( $counter >= 5 ) {
            // break;
            // }
        }

        $system_info .= '</table>';
        $system_info .= '</div>';

        /* ===============================
   Webserver Configuration
================================= */

        $system_info .= '<div class="mb-20 mt-20">
    <button id="show-server-info-button" class="info-button">'
            . esc_html__('Server', 'gsheetconnector-for-fluentform') .
            '<span class="dashicons dashicons-arrow-down"></span>
    </button>
</div>';

        $system_info .= '<div id="server-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30" style="display:none;">';

        $system_info .= '<p class="text-dark"><b>' .
            esc_html__(
                'The options shown below relate to your server setup. If changes are required, you may need your web host’s assistance.',
                'gsheetconnector-for-fluentform'
            ) .
            '</b></p>';

        $system_info .= '<table>';
        // Add Server information.
        $system_info .= '<tr>
<td>' . esc_html__('Server Architecture', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html(php_uname('s')) . '</td>
</tr>';

        $server_software = isset($_SERVER['SERVER_SOFTWARE'])
            ? sanitize_text_field(wp_unslash($_SERVER['SERVER_SOFTWARE']))
            : '';

        $system_info .= '<tr>
<td>' . esc_html__('Web Server', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html($server_software) . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('PHP Version', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600 common-badge-table info-name-blue">' . esc_html(PHP_VERSION) . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('PHP SAPI', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html(php_sapi_name()) . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('PHP Max Input Variables', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html(ini_get('max_input_vars')) . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('PHP Time Limit', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html(ini_get('max_execution_time')) . ' ' . esc_html__('seconds', 'gsheetconnector-for-fluentform') . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('PHP Memory Limit', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html(ini_get('memory_limit')) . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('Max Input Time', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html(ini_get('max_input_time')) . ' ' . esc_html__('seconds', 'gsheetconnector-for-fluentform') . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('Upload Max Filesize', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html(ini_get('upload_max_filesize')) . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('PHP Post Max Size', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html(ini_get('post_max_size')) . '</td>
</tr>';

        /* cURL Safe Check */
        $curl_version = function_exists('curl_version') ? curl_version() : array();
        $curl_display = isset($curl_version['version']) ? $curl_version['version'] : esc_html__('Not Installed', 'gsheetconnector-for-fluentform');

        $system_info .= '<tr>
<td>' . esc_html__('cURL Version', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html($curl_display) . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('Is SUHOSIN Installed?', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' .
            esc_html(extension_loaded('suhosin') ? __('Yes', 'gsheetconnector-for-fluentform') : __('No', 'gsheetconnector-for-fluentform')) .
            '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('Is the Imagick Library Available?', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' .
            esc_html(extension_loaded('imagick') ? __('Yes', 'gsheetconnector-for-fluentform') : __('No', 'gsheetconnector-for-fluentform')) .
            '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('Are Pretty Permalinks Supported?', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' .
            esc_html(get_option('permalink_structure') ? __('Yes', 'gsheetconnector-for-fluentform') : __('No', 'gsheetconnector-for-fluentform')) .
            '</td>
</tr>';

        global $wp_filesystem;

        if (empty($wp_filesystem)) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
        }

        $htaccess_path = ABSPATH . '.htaccess';

        $is_writable = (isset($wp_filesystem) && $wp_filesystem->exists($htaccess_path) && $wp_filesystem->is_writable($htaccess_path));

        $system_info .= '<tr>
<td>' . esc_html__('.htaccess Rules', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' .
            esc_html($is_writable ? __('Writable', 'gsheetconnector-for-fluentform') : __('Not Writable', 'gsheetconnector-for-fluentform')) .
            '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('Current Time', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html(current_time('mysql')) . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('Current UTC Time', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html(current_time('mysql', true)) . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('Current Server Time', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html(gmdate('Y-m-d H:i:s')) . '</td>
</tr>';

        $system_info .= '</table>';
        $system_info .= '</div>';


        /* ===============================
   Database Configuration
================================= */

        $system_info .= '<div class="mb-20 mt-20">
<button id="show-database-info-button" class="info-button">'
            . esc_html__('Database', 'gsheetconnector-for-fluentform') .
            '<span class="dashicons dashicons-arrow-down"></span>
</button>
</div>';

        $system_info .= '<div id="database-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30" style="display:none;">';
        $system_info .= '<table>';
        $database_extension = 'mysqli';
        $database_server_version = $wpdb->get_var('SELECT VERSION() as version');
        $database_client_version = $wpdb->db_version();
        $database_username = DB_USER;
        $database_host = DB_HOST;
        $database_name = DB_NAME;
        $table_prefix = $wpdb->prefix;
        $database_charset = $wpdb->charset;
        $database_collation = $wpdb->collate;
        $max_allowed_packet_size = $wpdb->get_var("SHOW VARIABLES LIKE 'max_allowed_packet'");
        $max_connections_number = $wpdb->get_var("SHOW VARIABLES LIKE 'max_connections'");

        $system_info .= '<tr>
<td>' . esc_html__('Extension', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html($database_extension) . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('Server Version', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600 common-badge-table info-name-blue">' . esc_html($database_server_version) . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('Client Version', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600 common-badge-table info-name-blue">' . esc_html($database_client_version) . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('Database Username', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html($database_username) . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('Database Host', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600 common-badge-table info-name-yellow">' . esc_html($database_host) . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('Database Name', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600 common-badge-table info-name-blue">' . esc_html($database_name) . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('Table Prefix', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html($table_prefix) . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('Database Charset', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html($database_charset) . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('Database Collation', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html($database_collation) . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('Max Allowed Packet Size', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html($max_allowed_packet_size) . '</td>
</tr>';

        $system_info .= '<tr>
<td>' . esc_html__('Max Connections Number', 'gsheetconnector-for-fluentform') . '</td>
<td class="fw-600">' . esc_html($max_connections_number) . '</td>
</tr>';

        $system_info .= '</table>';
        $system_info .= '</div>';
        // WordPress constants.
        $system_info .= '<div class="mb-20 mt-20">
    <button id="show-wrcons-info-button" class="info-button">'
            . esc_html__('WordPress Constants', 'gsheetconnector-for-fluentform') .
            '<span class="dashicons dashicons-arrow-down"></span>
    </button>
</div>';

        $system_info .= '<div id="wrcons-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30" style="display:none;">';
        $system_info .= '<table>';

        $system_info .= '<tr><td>ABSPATH</td><td class="fw-600">' . esc_html(ABSPATH) . '</td></tr>';

        $system_info .= '<tr><td>WP_HOME</td><td class="fw-600 common-badge-table info-name-blue">' . esc_url(home_url()) . '</td></tr>';

        $system_info .= '<tr><td>WP_SITEURL</td><td class="fw-600">' . esc_url(site_url()) . '</td></tr>';

        $system_info .= '<tr><td>WP_CONTENT_DIR</td><td class="fw-600">' . esc_html(WP_CONTENT_DIR) . '</td></tr>';

        $system_info .= '<tr><td>WP_PLUGIN_DIR</td><td class="fw-600">' . esc_html(WP_PLUGIN_DIR) . '</td></tr>';

        $system_info .= '<tr><td>WP_MEMORY_LIMIT</td><td class="fw-600">' . esc_html(WP_MEMORY_LIMIT) . '</td></tr>';

        $system_info .= '<tr><td>WP_MAX_MEMORY_LIMIT</td><td class="fw-600">' . esc_html(WP_MAX_MEMORY_LIMIT) . '</td></tr>';

        $system_info .= '<tr><td>WP_DEBUG</td><td class="fw-600">' .
            esc_html((defined('WP_DEBUG') && WP_DEBUG) ? __('Yes', 'gsheetconnector-for-fluentform') : __('No', 'gsheetconnector-for-fluentform')) .
            '</td></tr>';

        $system_info .= '<tr><td>WP_DEBUG_DISPLAY</td><td class="fw-600">' .
            esc_html((defined('WP_DEBUG_DISPLAY') && WP_DEBUG_DISPLAY) ? __('Yes', 'gsheetconnector-for-fluentform') : __('No', 'gsheetconnector-for-fluentform')) .
            '</td></tr>';

        $system_info .= '<tr><td>SCRIPT_DEBUG</td><td class="fw-600">' .
            esc_html((defined('SCRIPT_DEBUG') && SCRIPT_DEBUG) ? __('Yes', 'gsheetconnector-for-fluentform') : __('No', 'gsheetconnector-for-fluentform')) .
            '</td></tr>';

        $system_info .= '<tr><td>WP_CACHE</td><td class="fw-600">' .
            esc_html((defined('WP_CACHE') && WP_CACHE) ? __('Yes', 'gsheetconnector-for-fluentform') : __('No', 'gsheetconnector-for-fluentform')) .
            '</td></tr>';

        $system_info .= '<tr><td>CONCATENATE_SCRIPTS</td><td class="fw-600">' .
            esc_html((defined('CONCATENATE_SCRIPTS') && CONCATENATE_SCRIPTS) ? __('Yes', 'gsheetconnector-for-fluentform') : __('No', 'gsheetconnector-for-fluentform')) .
            '</td></tr>';

        $system_info .= '<tr><td>COMPRESS_SCRIPTS</td><td class="fw-600">' .
            esc_html((defined('COMPRESS_SCRIPTS') && COMPRESS_SCRIPTS) ? __('Yes', 'gsheetconnector-for-fluentform') : __('No', 'gsheetconnector-for-fluentform')) .
            '</td></tr>';

        $system_info .= '<tr><td>COMPRESS_CSS</td><td class="fw-600">' .
            esc_html((defined('COMPRESS_CSS') && COMPRESS_CSS) ? __('Yes', 'gsheetconnector-for-fluentform') : __('No', 'gsheetconnector-for-fluentform')) .
            '</td></tr>';

        /* Proper Environment Type (WordPress way) */
        $environment_type = function_exists('wp_get_environment_type')
            ? wp_get_environment_type()
            : 'production';

        $system_info .= '<tr><td>WP_ENVIRONMENT_TYPE</td><td class="fw-600">' .
            esc_html($environment_type) .
            '</td></tr>';

        $system_info .= '<tr><td>WP_DEVELOPMENT_MODE</td><td class="fw-600">' .
            esc_html((defined('WP_DEVELOPMENT_MODE') && WP_DEVELOPMENT_MODE) ? __('Yes', 'gsheetconnector-for-fluentform') : __('No', 'gsheetconnector-for-fluentform')) .
            '</td></tr>';

        $system_info .= '<tr><td>DB_CHARSET</td><td class="fw-600">' . esc_html(DB_CHARSET) . '</td></tr>';

        $system_info .= '<tr><td>DB_COLLATE</td><td class="fw-600">' . esc_html(DB_COLLATE) . '</td></tr>';

        $system_info .= '</table>';
        $system_info .= '</div>';

        /* ===============================
   Filesystem Permission
================================= */

        $system_info .= '<div class="mb-20 mt-20">
    <button id="show-ftps-info-button" class="info-button">'
            . esc_html__('Filesystem Permission', 'gsheetconnector-for-fluentform') .
            ' <span class="dashicons dashicons-arrow-down"></span>
    </button>
</div>';

        $system_info .= '<div id="ftps-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30" style="display:none;">';

        $system_info .= '<p class="text-dark"><b>' .
            esc_html__(
                'Shows whether WordPress is able to write to the directories it needs access to.',
                'gsheetconnector-for-fluentform'
            ) .
            '</b></p>';

        $system_info .= '<table>';

        global $wp_filesystem;

        if (empty($wp_filesystem)) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
        }

        /* Safer uploads directory */
        $upload_dir = wp_get_upload_dir();
        $uploads_path = isset($upload_dir['basedir']) ? $upload_dir['basedir'] : '';

        $paths = array(
            __('The main WordPress directory', 'gsheetconnector-for-fluentform') => ABSPATH,
            __('The wp-content directory', 'gsheetconnector-for-fluentform')     => WP_CONTENT_DIR,
            __('The uploads directory', 'gsheetconnector-for-fluentform')        => $uploads_path,
            __('The plugins directory', 'gsheetconnector-for-fluentform')        => WP_PLUGIN_DIR,
            __('The themes directory', 'gsheetconnector-for-fluentform')         => get_theme_root(),
        );

        foreach ($paths as $label => $path) {

            $writable = (
                isset($wp_filesystem) &&
                $wp_filesystem->exists($path) &&
                $wp_filesystem->is_writable($path)
            );

            $system_info .= '<tr>
        <td>' . esc_html($label) . '</td>
        <td>' . esc_html($path) . '</td>
        <td class="fw-600">' .
                esc_html(
                    $writable
                        ? __('Writable', 'gsheetconnector-for-fluentform')
                        : __('Not Writable', 'gsheetconnector-for-fluentform')
                ) .
                '</td>
    </tr>';
        }

        $system_info .= '</table>';
        $system_info .= '</div>';

        return $system_info;
    }

    /**
     * Display the last 100 lines from the WordPress debug.log file in a textarea.
     *
     * @since 1.0.9
     */

    public function gscfff_display_error_log()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $debug_log_file = WP_CONTENT_DIR . '/debug.log';

        if (!file_exists($debug_log_file)) {
            echo '<p>Debug log file not found.</p>';
            return;
        }

        $log_lines = file($debug_log_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        // Reverse and limit to last 100
        $log_lines = array_slice(array_reverse($log_lines), 0, 100);

        echo '<div style="max-height:500px; overflow:auto;">';
        echo '<table class="widefat striped mt-30">';
        echo '<thead>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Message</th>
                <th>File</th>
            </tr>
          </thead>';
        echo '<tbody>';

        foreach ($log_lines as $line) {

            if (preg_match('/\[(.*?)\]\s(.*?):\s(.*)/', $line, $matches)) {

                $date    = str_replace(' UTC', '', $matches[1]);
                $type    = str_replace('PHP ', '', $matches[2]);
                $message = $matches[3];

                $file = '-';
                if (preg_match('/in (.*?) on line/', $message, $file_match)) {
                    $file = $file_match[1];
                }

                echo '<tr>';
                echo '<td>' . esc_html($date) . '</td>';
                echo '<td>' . esc_html($type) . '</td>';
                echo '<td>' . esc_html($message) . '</td>';
                echo '<td>' . esc_html($file) . '</td>';
                echo '</tr>';
            }
        }

        echo '</tbody>';
        echo '</table>';
        echo '</div>';
    }

    /**
     * AJAX function - clear log file for system status tab
     *
     * @since 1.0.9
     */

    public function gscfff_clear_logs()
    {
        // nonce check
        check_ajax_referer('gscfff-ajax-nonce', 'security');

        // Initialize the WP_Filesystem global
        global $wp_filesystem;
        if (empty($wp_filesystem)) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
        }

        // Define log path
        $debug_file = WP_CONTENT_DIR . '/debug.log';

        // If file exists and is writable, clear it; otherwise create an empty file
        if ($wp_filesystem->exists($debug_file)) {
            if ($wp_filesystem->is_writable($debug_file)) {
                $result = $wp_filesystem->put_contents($debug_file, '', FS_CHMOD_FILE);
            } else {
                wp_send_json_error('Debug log is not writable', 403);
            }
        } else {
            // Create the file if it doesn’t exist
            $result = $wp_filesystem->put_contents($debug_file, '', FS_CHMOD_FILE);
        }

        if (false === $result) {
            wp_send_json_error('Failed to clear debug log', 500);
        }

        wp_send_json_success();
    }
}
// Initialize the google sheet connector class
$init = new GSCFFF_FluentForm_Connector_Init();
