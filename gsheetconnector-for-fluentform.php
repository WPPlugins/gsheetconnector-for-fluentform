<?php
/**
 * Plugin Name: GSheetConnector for FluentForm
 * Plugin URI: https://www.gsheetconnector.com/fluent-forms-google-sheet-connector-pro
 * Description: Send your Fluent Forms data to your Google Sheets.
 * Version: 1.0.11
 * Author: GSheetConnector
 * Author URI: https://www.gsheetconnector.com/
 * License:      GPLv2
 * License URI:  http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gsheetconnector-for-fluentform
 * Requires Plugins: fluentform 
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

define('GSCFFF_FLUENTFORM_CONNECTOR_VERSION', '1.0.11');
define('GSCFFF_FLUENTFORM_CONNECTOR_DB_VERSION', '1.0.11');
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

            // Step 4: Get GSheet feed settings
            $feeds = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$wpdb->postmeta} WHERE meta_value = %s AND post_id = %d",
                    'gscfff_fluentform_feeds',
                    $form_id
                )
            );

            foreach ($feeds as $feed) {
                $feed_id = $feed->meta_id;
                $spreadsheetData = maybe_unserialize(get_post_meta($feed_id, 'gscfff_fluentform_feeds_sheet_settings', true));
                $spreadsheet_id = $spreadsheetData['sheet-id'] ?? '';
                $tab_name = $spreadsheetData['sheet-tab-name'] ?? '';
                $tab_id = $spreadsheetData['tab-id'] ?? '';

                if (!$spreadsheet_id || !$tab_name) {
                    continue;
                }

                include_once GSCFFF_FLUENTFORM_CONNECTOR_ROOT . '/lib/google-sheets.php';
                $doc = new GSC_FluentForm_GoogleSheet();
                $doc->auth();
                $doc->setSpreadsheetId($spreadsheet_id);
                $doc->setWorkTabId($tab_id);
                $doc->add_row_feed($spreadsheet_id, $tab_name, $mapped_data, false);
                // error_log("mapped_data".print_r($mapped_data,true));

           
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
                'gsc-connector-js',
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
                'gsc-connector-extensions-pro',
                GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/js/gs-connector-extensions.js',
                array(),
                GSCFFF_FLUENTFORM_CONNECTOR_VERSION,
                true
            );
        }

        if (is_admin()) {
            wp_enqueue_script(
                'gsc-connector-systeminfo',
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
                'gsc-fluentform.css',
                GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/css/gs-fluentform.css',
                [],
                GSCFFF_FLUENTFORM_CONNECTOR_VERSION,
                'all'
            );

            wp_enqueue_style(
                'gsc-connector-font-awesome',
                GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/css/fontawesome.css',
                [],
                '6.5.0',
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

    public function run_on_upgrade() {}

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




        if ($auth_method === '0') {
            $gscfff_google_sheet_auto = new GSC_FluentForm_GoogleSheet();
            $email_account_auto = $gscfff_google_sheet_auto->gsheet_print_google_account_email();
            $connected_email = !empty($email_account_auto) ? esc_html($email_account_auto) : 'Not Auth';
        } else {
            // Auto authentication is the  method available.
            $connected_email = 'Not Auth';
        }

        // Check Google Permission.
        $gsc_verify_status = get_option('gscfff_fluentform_verify');
        $search_permission = ($gsc_verify_status === 'valid') ? 'Given' : 'Not Given';

        // Create the system info HTML.
        $system_info = '<div class="system-statuswc">';
        $system_info .= '<h4><button id="show-info-button" class="info-button">GSheetConnector<span class="dashicons dashicons-arrow-down"></span></h4>';
        $system_info .= '<div id="info-container" class="info-content" style="display:none;">';
        $system_info .= '<h3>GSheetConnector</h3>';
        $system_info .= '<table>';
        $system_info .= '<tr><td>Plugin Name</td><td>' . esc_html($plugin_name) . '</td></tr>';
        $system_info .= '<tr><td>Plugin Version</td><td>' . esc_html($plugin_version) . '</td></tr>';
        $system_info .= '<tr><td>Plugin Subscription Plan</td><td>' . esc_html($subscription_plan) . '</td></tr>';
        $system_info .= '<tr><td>Connected Email Account</td><td>' . $connected_email . '</td></tr>';

        if ($search_permission == "Given") {
            $gscpclass = 'gscpermission-given';
        } else {
            $gscpclass = 'gscpermission-notgiven';
        }

        $system_info .= '<tr><td>Google Drive Permission</td><td class="' . $gscpclass . '">' . esc_html($search_permission) . '</td></tr>';
        $system_info .= '<tr><td>Google Sheet Permission</td><td class="' . $gscpclass . '">' . esc_html($search_permission) . '</td></tr>';

        //$system_info .= '<tr><td>Google Drive Permission</td><td>' . esc_html( $search_permission ) . '</td></tr>';
        //$system_info .= '<tr><td>Google Sheet Permission</td><td>' . esc_html( $search_permission ) . '</td></tr>';
        $system_info .= '</table>';
        $system_info .= '</div>';
        // Add WordPress info.
        // Create a button for WordPress info.
        $system_info .= '<h4><button id="show-wordpress-info-button" class="info-button">WordPress Info<span class="dashicons dashicons-arrow-down"></span></h4>';
        $system_info .= '<div id="wordpress-info-container" class="info-content" style="display:none;">';
        $system_info .= '<h3>WordPress Info</h3>';
        $system_info .= '<table>';
        $system_info .= '<tr><td>Version</td><td>' . get_bloginfo('version') . '</td></tr>';
        $system_info .= '<tr><td>Site Language</td><td>' . get_bloginfo('language') . '</td></tr>';
        $system_info .= '<tr><td>Debug Mode</td><td>' . (WP_DEBUG ? 'Enabled' : 'Disabled') . '</td></tr>';
        $system_info .= '<tr><td>Home URL</td><td>' . get_home_url() . '</td></tr>';
        $system_info .= '<tr><td>Site URL</td><td>' . get_site_url() . '</td></tr>';
        $system_info .= '<tr><td>Permalink structure</td><td>' . get_option('permalink_structure') . '</td></tr>';
        $system_info .= '<tr><td>Is this site using HTTPS?</td><td>' . (is_ssl() ? 'Yes' : 'No') . '</td></tr>';
        $system_info .= '<tr><td>Is this a multisite?</td><td>' . (is_multisite() ? 'Yes' : 'No') . '</td></tr>';
        $system_info .= '<tr><td>Can anyone register on this site?</td><td>' . (get_option('users_can_register') ? 'Yes' : 'No') . '</td></tr>';
        $system_info .= '<tr><td>Is this site discouraging search engines?</td><td>' . (get_option('blog_public') ? 'No' : 'Yes') . '</td></tr>';
        $system_info .= '<tr><td>Default comment status</td><td>' . get_option('default_comment_status') . '</td></tr>';

        $server_ip = isset($_SERVER['REMOTE_ADDR']) ? filter_var(wp_unslash($_SERVER['REMOTE_ADDR']), FILTER_VALIDATE_IP) : '';

        if (filter_var($server_ip, FILTER_VALIDATE_IP) === false) {
            // Invalid IP address, handle this error (you might want to set a default value).
            $environment_type = 'unknown';
        } else {
            // Validate against known local addresses.
            $known_local_ips = array('127.0.0.1', '::1'); // Add more if needed.

            $isLocalhost = in_array($server_ip, $known_local_ips);

            $environment_type = $isLocalhost ? 'localhost' : 'production';
        }

        $system_info .= '<tr><td>Environment type</td><td>' . esc_html($environment_type) . '</td></tr>';

        $user_count = count_users();
        $total_users = $user_count['total_users'];
        $system_info .= '<tr><td>User Count</td><td>' . esc_html($total_users) . '</td></tr>';

        $system_info .= '<tr><td>Communication with WordPress.org</td><td>' . (get_option('blog_publicize') ? 'Yes' : 'No') . '</td></tr>';
        $system_info .= '</table>';
        $system_info .= '</div>';

        // info about active theme.
        $active_theme = wp_get_theme();

        $system_info .= '<h4><button id="show-active-info-button" class="info-button">Active Theme<span class="dashicons dashicons-arrow-down"></span></h4>';
        $system_info .= '<div id="active-info-container" class="info-content" style="display:none;">';
        $system_info .= '<h3>Active Theme</h3>';
        $system_info .= '<table>';
        $system_info .= '<tr><td>Name</td><td>' . $active_theme->get('Name') . '</td></tr>';
        $system_info .= '<tr><td>Version</td><td>' . $active_theme->get('Version') . '</td></tr>';
        $system_info .= '<tr><td>Author</td><td>' . $active_theme->get('Author') . '</td></tr>';
        $system_info .= '<tr><td>Author website</td><td>' . $active_theme->get('AuthorURI') . '</td></tr>';
        $system_info .= '<tr><td>Theme directory location</td><td>' . $active_theme->get_template_directory() . '</td></tr>';
        $system_info .= '</table>';
        $system_info .= '</div>';

        // Get a list of other plugins you want to check compatibility with.
        $other_plugins = array(
            'plugin-folder/plugin-file.php', // Replace with the actual plugin slug
            // Add more plugins as needed.
        );

        // Network Active Plugins.
        if (is_multisite()) {
            $network_active_plugins = get_site_option('active_sitewide_plugins', array());
            if (!empty($network_active_plugins)) {
                $system_info .= '<h4><button id="show-netplug-info-button" class="info-button">Network Active plugins<span class="dashicons dashicons-arrow-down"></span></h4>';
                $system_info .= '<div id="netplug-info-container" class="info-content" style="display:none;">';
                $system_info .= '<h3>Network Active plugins</h3>';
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
        $system_info .= '<h4><button id="show-acplug-info-button" class="info-button">Active plugins<span class="dashicons dashicons-arrow-down"></span></h4>';
        $system_info .= '<div id="acplug-info-container" class="info-content" style="display:none;">';
        $system_info .= '<h3>Active plugins</h3>';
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
            $system_info .= '<tr><td>' . $plugin_data['name'] . '</td><td>' . $plugin_data['version'] . '</td></tr>';
            // ++$counter;
            // if ( $counter >= 5 ) {
            // break;
            // }
        }

        $system_info .= '</table>';
        $system_info .= '</div>';
        // Webserver Configuration.
        $system_info .= '<h4><button id="show-server-info-button" class="info-button">Server<span class="dashicons dashicons-arrow-down"></span></h4>';
        $system_info .= '<div id="server-info-container" class="info-content" style="display:none;">';
        $system_info .= '<h3>Server</h3>';
        $system_info .= '<table>';
        $system_info .= '<p>The options shown below relate to your server setup. If changes are required, you may need your web host`s assistance.</p>';
        // Add Server information.
        $system_info .= '<tr><td>Server Architecture</td><td>' . esc_html(php_uname('s')) . '</td></tr>';
        $server_software = isset($_SERVER['SERVER_SOFTWARE']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_SOFTWARE'])) : '';
        $system_info .= '<tr><td>Web Server</td><td>' . esc_html(wp_kses(esc_attr($server_software), 'post')) . '</td></tr>';
        $system_info .= '<tr><td>PHP Version</td><td>' . esc_html(phpversion()) . '</td></tr>';
        $system_info .= '<tr><td>PHP SAPI</td><td>' . esc_html(php_sapi_name()) . '</td></tr>';
        $system_info .= '<tr><td>PHP Max Input Variables</td><td>' . esc_html(ini_get('max_input_vars')) . '</td></tr>';
        $system_info .= '<tr><td>PHP Time Limit</td><td>' . esc_html(ini_get('max_execution_time')) . ' seconds</td></tr>';
        $system_info .= '<tr><td>PHP Memory Limit</td><td>' . esc_html(ini_get('memory_limit')) . '</td></tr>';
        $system_info .= '<tr><td>Max Input Time</td><td>' . esc_html(ini_get('max_input_time')) . ' seconds</td></tr>';
        $system_info .= '<tr><td>Upload Max Filesize</td><td>' . esc_html(ini_get('upload_max_filesize')) . '</td></tr>';
        $system_info .= '<tr><td>PHP Post Max Size</td><td>' . esc_html(ini_get('post_max_size')) . '</td></tr>';
        $system_info .= '<tr><td>cURL Version</td><td>' . esc_html(curl_version()['version']) . '</td></tr>';
        $system_info .= '<tr><td>Is SUHOSIN Installed?</td><td>' . esc_html(extension_loaded('suhosin') ? 'Yes' : 'No') . '</td></tr>';
        $system_info .= '<tr><td>Is the Imagick Library Available?</td><td>' . esc_html(extension_loaded('imagick') ? 'Yes' : 'No') . '</td></tr>';
        $system_info .= '<tr><td>Are Pretty Permalinks Supported?</td><td>' . esc_html(get_option('permalink_structure') ? 'Yes' : 'No') . '</td></tr>';

        global $wp_filesystem;

        if (empty($wp_filesystem)) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
        }

        $htaccess_path = ABSPATH . '.htaccess';

        $is_writable = $wp_filesystem->exists($htaccess_path) && $wp_filesystem->is_writable($htaccess_path);

        $system_info .= '<tr><td>.htaccess Rules</td><td>' . esc_html($is_writable ? 'Writable' : 'Non Writable') . '</td></tr>';

        $system_info .= '<tr><td>Current Time</td><td>' . esc_html(current_time('mysql')) . '</td></tr>';
        $system_info .= '<tr><td>Current UTC Time</td><td>' . esc_html(current_time('mysql', true)) . '</td></tr>';
        $system_info .= '<tr><td>Current Server Time</td><td>' . esc_html(gmdate('Y-m-d H:i:s')) . '</td></tr>';
        $system_info .= '</table>';
        $system_info .= '</div>';

        // Database Configuration.
        $system_info .= '<h4><button id="show-database-info-button" class="info-button">Database<span class="dashicons dashicons-arrow-down"></span></h4>';
        $system_info .= '<div id="database-info-container" class="info-content" style="display:none;">';
        $system_info .= '<h3>Database</h3>';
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

        $system_info .= '<tr><td>Extension</td><td>' . esc_html($database_extension) . '</td></tr>';
        $system_info .= '<tr><td>Server Version</td><td>' . esc_html($database_server_version) . '</td></tr>';
        $system_info .= '<tr><td>Client Version</td><td>' . esc_html($database_client_version) . '</td></tr>';
        $system_info .= '<tr><td>Database Username</td><td>' . esc_html($database_username) . '</td></tr>';
        $system_info .= '<tr><td>Database Host</td><td>' . esc_html($database_host) . '</td></tr>';
        $system_info .= '<tr><td>Database Name</td><td>' . esc_html($database_name) . '</td></tr>';
        $system_info .= '<tr><td>Table Prefix</td><td>' . esc_html($table_prefix) . '</td></tr>';
        $system_info .= '<tr><td>Database Charset</td><td>' . esc_html($database_charset) . '</td></tr>';
        $system_info .= '<tr><td>Database Collation</td><td>' . esc_html($database_collation) . '</td></tr>';
        $system_info .= '<tr><td>Max Allowed Packet Size</td><td>' . esc_html($max_allowed_packet_size) . '</td></tr>';
        $system_info .= '<tr><td>Max Connections Number</td><td>' . esc_html($max_connections_number) . '</td></tr>';
        $system_info .= '</table>';
        $system_info .= '</div>';

        // WordPress constants.
        $system_info .= '<h4><button id="show-wrcons-info-button" class="info-button">WordPress Constants<span class="dashicons dashicons-arrow-down"></span></h4>';
        $system_info .= '<div id="wrcons-info-container" class="info-content" style="display:none;">';
        $system_info .= '<h3>WordPress Constants</h3>';
        $system_info .= '<table>';
        // Add WordPress Constants information.
        $system_info .= '<tr><td>ABSPATH</td><td>' . esc_html(ABSPATH) . '</td></tr>';
        $system_info .= '<tr><td>WP_HOME</td><td>' . esc_html(home_url()) . '</td></tr>';
        $system_info .= '<tr><td>WP_SITEURL</td><td>' . esc_html(site_url()) . '</td></tr>';
        $system_info .= '<tr><td>WP_CONTENT_DIR</td><td>' . esc_html(WP_CONTENT_DIR) . '</td></tr>';
        $system_info .= '<tr><td>WP_PLUGIN_DIR</td><td>' . esc_html(WP_PLUGIN_DIR) . '</td></tr>';
        $system_info .= '<tr><td>WP_MEMORY_LIMIT</td><td>' . esc_html(WP_MEMORY_LIMIT) . '</td></tr>';
        $system_info .= '<tr><td>WP_MAX_MEMORY_LIMIT</td><td>' . esc_html(WP_MAX_MEMORY_LIMIT) . '</td></tr>';
        $system_info .= '<tr><td>WP_DEBUG</td><td>' . (defined('WP_DEBUG') && WP_DEBUG ? 'Yes' : 'No') . '</td></tr>';
        $system_info .= '<tr><td>WP_DEBUG_DISPLAY</td><td>' . (defined('WP_DEBUG_DISPLAY') && WP_DEBUG_DISPLAY ? 'Yes' : 'No') . '</td></tr>';
        $system_info .= '<tr><td>SCRIPT_DEBUG</td><td>' . (defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ? 'Yes' : 'No') . '</td></tr>';
        $system_info .= '<tr><td>WP_CACHE</td><td>' . (defined('WP_CACHE') && WP_CACHE ? 'Yes' : 'No') . '</td></tr>';
        $system_info .= '<tr><td>CONCATENATE_SCRIPTS</td><td>' . (defined('CONCATENATE_SCRIPTS') && CONCATENATE_SCRIPTS ? 'Yes' : 'No') . '</td></tr>';
        $system_info .= '<tr><td>COMPRESS_SCRIPTS</td><td>' . (defined('COMPRESS_SCRIPTS') && COMPRESS_SCRIPTS ? 'Yes' : 'No') . '</td></tr>';
        $system_info .= '<tr><td>COMPRESS_CSS</td><td>' . (defined('COMPRESS_CSS') && COMPRESS_CSS ? 'Yes' : 'No') . '</td></tr>';
        // Manually define the environment type (example values: 'development', 'staging', 'production').
        $environment_type = 'development';

        // Display the environment type.
        $system_info .= '<tr><td>WP_ENVIRONMENT_TYPE</td><td>' . esc_html($environment_type) . '</td></tr>';

        $system_info .= '<tr><td>WP_DEVELOPMENT_MODE</td><td>' . (defined('WP_DEVELOPMENT_MODE') && WP_DEVELOPMENT_MODE ? 'Yes' : 'No') . '</td></tr>';
        $system_info .= '<tr><td>DB_CHARSET</td><td>' . esc_html(DB_CHARSET) . '</td></tr>';
        $system_info .= '<tr><td>DB_COLLATE</td><td>' . esc_html(DB_COLLATE) . '</td></tr>';

        $system_info .= '</table>';
        $system_info .= '</div>';

        // Filesystem Permission.
        $system_info .= '<h4><button id="show-ftps-info-button" class="info-button">Filesystem Permission <span class="dashicons dashicons-arrow-down"></span></button></h4>';
        $system_info .= '<div id="ftps-info-container" class="info-content" style="display:none;">';
        $system_info .= '<h3>Filesystem Permission</h3>';
        $system_info .= '<p>Shows whether WordPress is able to write to the directories it needs access to.</p>';
        $system_info .= '<table>';
        // Filesystem Permission information.
        global $wp_filesystem;

        if (empty($wp_filesystem)) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
        }

        // Define the paths
        $paths = array(
            'The main WordPress directory' => ABSPATH,
            'The wp-content directory' => WP_CONTENT_DIR,
            'The uploads directory' => wp_upload_dir()['basedir'],
            'The plugins directory' => WP_PLUGIN_DIR,
            'The themes directory' => get_theme_root(),
        );

        // Loop through and check writability using WP_Filesystem
        foreach ($paths as $label => $path) {
            $writable = $wp_filesystem->exists($path) && $wp_filesystem->is_writable($path);
            $system_info .= '<tr><td>' . esc_html($label) . '</td><td>' . esc_html($path) . '</td><td>' . esc_html($writable ? 'Writable' : 'Not Writable') . '</td></tr>';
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
        // Define the path to your debug log file in uploads
        $debug_log_file = WP_CONTENT_DIR . '/debug.log';

        // Check if the debug log file exists.
        if (file_exists($debug_log_file)) {
            // Read the contents of the debug log file.
            $debug_log_contents = file_get_contents($debug_log_file);

            // Split the log content into an array of lines.
            $log_lines = explode("\n", $debug_log_contents);

            // Get the last 100 lines in reversed order.
            $last_100_lines = array_slice(array_reverse($log_lines), 0, 100);

            // Join the lines back together with line breaks.
            $last_100_log = implode("\n", $last_100_lines);

            // Output the last 100 lines in reversed order in a textarea.
?>
            <textarea class="errorlog" rows="20" cols="80"><?php echo esc_textarea($last_100_log); ?></textarea>
<?php
        } else {
            echo 'Debug log file not found.';
        }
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

        $ffexistDebugFile = get_option('gscfff_debug_log_file');
        $clear_file_msg = '';
        // check if debug unique log file exist or not then exists to clear file
        if (!empty($ffexistDebugFile) && file_exists($ffexistDebugFile)) {

            // $handle = fopen($ffexistDebugFile, 'w');
            // fclose($handle);

            global $wp_filesystem;
            if (empty($wp_filesystem)) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
                WP_Filesystem();
            }
            // $wp_filesystem->put_contents($ffexistDebugFile, '', FS_CHMOD_FILE);
            if ($wp_filesystem->exists($ffexistDebugFile)) {
                $wp_filesystem->delete($ffexistDebugFile);
            }
            delete_option('gscfff_debug_log_file');

            $clear_file_msg = 'Logs are cleared.';
        } else {
            $clear_file_msg = 'No log file exists as no clear logs.';
        }

        wp_send_json_success($clear_file_msg);
    }
}
// Initialize the google sheet connector class
$init = new GSCFFF_FluentForm_Connector_Init();
