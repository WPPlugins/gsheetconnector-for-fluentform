<?php

/**
 * Extension class for GS Fluent Forms Google Sheet Connector extensions operations
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * GS_Extension Class
 * @since 1.0.0
 */

class GSCFFF_FluentForm_Extensions
{

    /**
     * Approved list of first-party plugin slugs that may be installed from
     * wordpress.org via the Extensions tab. Client-supplied download URLs are
     * never used; this allowlist is the single source of truth.
     *
     * @since 1.1.1
     * @return string[] Allowed wordpress.org plugin slugs.
     */

    public static function get_installable_plugin_slugs()
    {
        return array(
            'fluentform',
            'cf7-google-sheets-connector',
            'gsheetconnector-wpforms',
            'gsheetconnector-gravity-forms',
            'gsheetconnector-ninja-forms',
            'gsheetconnector-forminator',
            'gsheetconnector-formidable-forms',
            'gsheetconnector-for-fluentform',
            'gsheetconnector-for-elementor-forms',
            'gsheetconnector-easy-digital-downloads',
            'wc-gsheetconnector',
        );
    }

    /**
     * Approved list of plugin basenames (folder/file.php) that the Extensions
     * tab is allowed to activate or deactivate. This is limited to the Fluent
     * Forms parent and the first-party GSheetConnector connector family (free +
     * pro). Host plugins (WooCommerce, Divi, Elementor, etc.) are intentionally
     * excluded — this add-on must not toggle unrelated plugins.
     *
     * @since 1.1.2
     * @return string[] Allowed plugin basenames.
     */

    public static function get_manageable_plugin_basenames()
    {
        return array(
            'fluentform/fluentform.php',
            'cf7-google-sheets-connector/google-sheet-connector.php',
            'cf7-google-sheets-connector-pro/google-sheet-connector-pro.php',
            'gsheetconnector-wpforms/gsheetconnector-wpforms.php',
            'gsheetconnector-wpforms-pro/gsheetconnector-wpforms-pro.php',
            'gsheetconnector-wpform-pro/gsheetconnector-wpforms-pro.php',
            'gsheetconnector-gravityforms/gsheetconnector-gravityforms.php',
            'gsheetconnector-gravity-forms-pro/gsheetconnector-gravity-forms-pro.php',
            'gsheetconnector-ninja-forms/gsheetconnector-ninjaforms.php',
            'gsheetconnector-ninja-forms-pro/gsheetconnector-ninjaform-pro.php',
            'gsheetconnector-ninja-forms-pro/gsheetconnector-ninjaforms-pro.php',
            'gsheetconnector-forminator/gsheetconnector-forminator.php',
            'gsheetconnector-forminator-pro/gsheetconnector-forminator-pro.php',
            'gsheetconnector-formidable-forms/gsheetconnector-formidable-forms.php',
            'gsheetconnector-formidable-forms-pro/gsheetconnector-formidable-forms-pro.php',
            'gsheetconnector-for-fluentform/gsheetconnector-for-fluentform.php',
            'gsheetconnector-for-fluentform-pro/gsheetconnector-for-fluentform-pro.php',
            'gsheetconnector-for-elementor-forms/gsheetconnector-for-elementor-forms.php',
            'gsheetconnector-for-elementor-forms-pro/gsheetconnector-for-elementor-forms-pro.php',
            'gsheetconnector-easy-digital-downloads/gsheetconnector-easy-digital-downloads.php',
            'gsheetconnector-easy-digital-downloads-pro/gsheetconnector-easy-digital-downloads-pro.php',
            'gsheetconnector-for-wp-core/gsheetconnector-for-wp-core.php',
            'wc-gsheetconnector/wc-gsheetconnector.php',
            'wc-gsheetconnector-pro/wc-gsheetconnector-pro.php',
            'avada-gsheetconnector-pro/avada-gsheetconnector-pro.php',
            'divi-db-gsheetconnector-pro/divi-db-gsheetconnector-pro.php',
        );
    }

    /**
     * Validate and normalize a requested plugin basename against the allowlist.
     *
     * @since 1.1.2
     * @param string $raw Raw `plugin_slug` POST value.
     * @return string|false The safe basename, or false if not allowed.
     */

    private static function validate_manageable_basename($raw)
    {

        $basename = sanitize_text_field(wp_unslash($raw));
        $basename = ltrim(str_replace('\\', '/', $basename), '/');

        if ('' === $basename || false !== strpos($basename, '..') || substr_count($basename, '/') !== 1) {
            return false;
        }

        return in_array($basename, self::get_manageable_plugin_basenames(), true) ? $basename : false;
    }

    public function __construct()
    {
        // Install Fluent Forms plugin
        add_action('wp_ajax_gscfff_install_plugin', array($this, 'gscfff_install_plugin'));

        // Activate Fluent Forms plugin
        add_action('wp_ajax_gscfff_activate_plugin', array($this, 'gscfff_activate_plugin'));

        // Deactivate Fluent Forms plugin
        add_action('wp_ajax_gscfff_deactivate_plugin', array($this, 'gscfff_deactivate_plugin'));
    }

    /**
     * Deactivate Fluent Forms plugin
     *
     * @since 1.0.0
     */

    public function gscfff_deactivate_plugin()
    {
        // nonce check
        check_ajax_referer('gscfff-ajax-nonce', 'security');

        if (!current_user_can('activate_plugins')) {
            wp_send_json_error('You do not have permission to deactivate plugins.');
        }

        if (!isset($_POST['plugin_slug'])) {
            wp_send_json_error('Plugin slug is missing.');
        }

        $plugin_slug = self::validate_manageable_basename(sanitize_text_field(wp_unslash($_POST['plugin_slug'])));

        if (false === $plugin_slug) {
            wp_send_json_error('This plugin is not on the approved management list.');
        }

        if (!file_exists(WP_PLUGIN_DIR . '/' . $plugin_slug)) {
            wp_send_json_error('Plugin not found.');
        }

        deactivate_plugins($plugin_slug);

        if (is_plugin_active($plugin_slug)) {
            wp_send_json_error('Failed to deactivate plugin.');
        }

        wp_send_json_success('Plugin deactivated successfully.');
    }

    /**
     * Installs or upgrades a plugin via AJAX using provided slug and download URL.
     *
     * @access public
     * @since 1.0.0
     */

    public function gscfff_install_plugin()
    {


        if (!check_ajax_referer('gscfff-ajax-nonce', 'security', false)) {
            wp_send_json_error([
                'message' => __('Invalid security token', 'gsheetconnector-for-fluentform')
            ]);
        }

        if (!current_user_can('install_plugins')) {
            wp_send_json_error([
                'message' => __('You do not have permission to install plugin', 'gsheetconnector-for-fluentform')
            ]);
        }

        $plugin_slug = sanitize_key(wp_unslash($_POST['plugin_slug'])); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated
        $download_url = esc_url_raw(wp_unslash($_POST['download_url'])); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated

        if (empty($plugin_slug) || empty($download_url)) {
            wp_send_json_error([
                'message' => __('Invalid plugin data', 'gsheetconnector-for-fluentform')
            ]);
        }

        // Only plugin packages hosted on WordPress.org can be installed from here.
        if (!preg_match('#^https://downloads\.wordpress\.org/plugin/[A-Za-z0-9._-]+\.zip$#', $download_url)) {
            wp_send_json_error([
                'message' => __('Invalid download URL', 'gsheetconnector-for-fluentform')
            ]);
        }

        // Required files
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/update.php';
        require_once ABSPATH . 'wp-admin/includes/plugin.php';

        $upgrader = new Plugin_Upgrader(new WP_Ajax_Upgrader_Skin());

        $installed_plugins = get_plugins();
        $plugin_path = '';

        //  Find installed plugin
        foreach ($installed_plugins as $path => $details) {
            if (strpos($path, $plugin_slug . '/') === 0) {
                $plugin_path = $path;
                break;
            }
        }

        if ($plugin_path) {

            $update_plugins = get_site_transient('update_plugins');

            if (isset($update_plugins->response[$plugin_path])) {

                if (!current_user_can('update_plugins')) {
                    wp_send_json_error([
                        'message' => __('You do not have permission to update plugins', 'gsheetconnector-for-fluentform')
                    ]);
                }

                $result = $upgrader->upgrade($plugin_path);

                if (is_wp_error($result)) {
                    wp_send_json_error([
                        'message' => __('Upgrade failed: ', 'gsheetconnector-for-fluentform') . $result->get_error_message()
                    ]);
                }

                wp_send_json_success([
                    'message' => __('Plugin upgraded successfully', 'gsheetconnector-for-fluentform')
                ]);
            } else {

                wp_send_json_success([
                    'message' => __('Plugin already installed and up to date', 'gsheetconnector-for-fluentform')
                ]);
            }
        }

        $result = $upgrader->install($download_url);

        if (is_wp_error($result)) {
            wp_send_json_error([
                'message' => __('Installation failed: ', 'gsheetconnector-for-fluentform') . $result->get_error_message()
            ]);
        }

        wp_send_json_success([
            'message' => __('Plugin installed successfully', 'gsheetconnector-for-fluentform')
        ]);
    }

    /**
     * Activates a plugin via AJAX using the provided plugin slug.
     *
     * @access public
     * @since 1.0.0
     */

    public function gscfff_activate_plugin()
    {

        //  Verify nonce
        if (!check_ajax_referer('gscfff-ajax-nonce', 'security', false)) {
            wp_send_json_error(array(
                'message' => __('Invalid security token', 'gsheetconnector-for-fluentform')
            ));
        }

        //  Permission check
        if (!current_user_can('activate_plugins')) {
            wp_send_json_error(array(
                'message' => __('You do not have permission to activate plugin', 'gsheetconnector-for-fluentform')
            ));
        }

        //  Check plugin slug
        if (empty($_POST['plugin_slug'])) {
            wp_send_json_error(array(
                'message' => __('Plugin slug is missing', 'gsheetconnector-for-fluentform')
            ));
        }

        $plugin_slug = self::validate_manageable_basename(sanitize_text_field(wp_unslash($_POST['plugin_slug'])));

        if (false === $plugin_slug) {
            wp_send_json_error(array(
                'message' => __('This plugin is not on the approved management list.', 'gsheetconnector-for-fluentform')
            ));
        }

        // Load required file
        if (!function_exists('activate_plugin')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        //  Check if already active
        if (is_plugin_active($plugin_slug)) {
            wp_send_json_success(array(
                'message' => __('Plugin is already activated', 'gsheetconnector-for-fluentform')
            ));
        }

        //  Activate plugin
        $result = activate_plugin($plugin_slug);

        if (is_wp_error($result)) {
            wp_send_json_error(array(
                'message' => $result->get_error_message()
            ));
        }

        wp_send_json_success(array(
            'message' => __('Plugin activated successfully', 'gsheetconnector-for-fluentform')
        ));
    }
}
$GSCFFF_FluentForm_Extensions = new GSCFFF_FluentForm_Extensions();
