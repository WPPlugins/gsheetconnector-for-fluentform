<?php

/**
 * Integration Service class for GsheetConnector-Fluentforms License operations
 * @since 1.0.0 
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * GSCFFF_Integration_Service Class
 * @since 1.0.0
 */

class GSCFFF_Integration_Service
{
    /**
     * Register AJAX actions for FluentForm Google Sheets integration.
     *
     * @access public
     * @since 1.0.0
     */

    public function __construct()
    {
        // Verify integration
        add_action('wp_ajax_gscfff_verify_integration', array($this, 'gscfff_verify_integration'));

        // Deactivate integration
        add_action('wp_ajax_gscfff_deactivate_integration', array($this, 'gscfff_deactivate_integration'));

        //Save auth method
        add_action('wp_ajax_gscfff_save_auth_method', array($this, 'gscfff_save_auth_method'));

        //Save service account json
        add_action('wp_ajax_gscfff_save_service_account_json', array($this, 'gscfff_save_service_account_json'));

        //Deactivate service account
        add_action('wp_ajax_gscfff_deactivate_service_account', array($this, 'gscfff_deactivate_service_account'));

    }

    /**
     * Deactivates the service account by deleting related options.
     *
     * @access public
     * @since 1.0.0
     */

    public function gscfff_deactivate_service_account()
    {
        check_ajax_referer('gscfff-ajax-nonce', 'security');
        if (current_user_can('manage_options')) {
            delete_option('gscfff_fluentform_service_account_json');
            delete_option('gscfff_fluentform_verify');
            wp_send_json_success(['removed' => true]);
        }
        wp_send_json_error(['error' => 'Permission denied']);
    }

    /**
     * Saves the selected authentication method for Google Sheets.
     *
     * @access public
     * @since 1.0.0
     */

    public function gscfff_save_auth_method()
    {
        check_ajax_referer('gscfff-ajax-nonce', 'security');
        if (current_user_can('manage_options')) {
            $method = isset($_POST['auth_method']) ? sanitize_text_field(wp_unslash($_POST['auth_method'])) : 'auto';
            update_option('gscfff_fluentform_auth_method', $method);

            wp_send_json_success(['saved' => true]);
        }
        wp_send_json_error(['error' => 'Permission denied']);
    }

    /**
     * Saves and validates the service account JSON for Google Sheets.
     *
     * @access public
     * @since 1.0.0
     */

    public function gscfff_save_service_account_json()
    {
        check_ajax_referer('gscfff-ajax-nonce', 'security');
        if (current_user_can('manage_options')) {
            $json = isset($_POST['json']) ? sanitize_text_field(wp_unslash($_POST['json'])) : '';
            $clean = wp_kses($json, []);
            update_option('gscfff_fluentform_service_account_json', $clean);
            update_option('gscfff_fluentform_verify', 'valid');
            wp_send_json_success(['saved' => true]);
        }
        wp_send_json_error(['error' => 'Permission denied']);
    }

    /**
     * AJAX function - verifies the token
     *
     * @param string $Code The code to be verified.
     *
     * @since 1.0.0
     */

    public function gscfff_verify_integration($Code = '')
    {
        try {
            // nonce checksave_gs_settings
            check_ajax_referer('gscfff-ajax-nonce', 'security');

            /* sanitize incoming data */
            $Code = isset($_POST['code']) ? sanitize_text_field(wp_unslash($_POST['code'])) : '';

            if (!empty($Code)) {
                update_option('gscfff_fluentform_access_code', $Code);
            } else {
                return;
            }

            if (get_option('gscfff_fluentform_access_code') != '') {
                include_once GSCFFF_FLUENTFORM_CONNECTOR_ROOT . '/lib/google-sheets.php';
                GSC_FluentForm_GoogleSheet::preauth(get_option('gscfff_fluentform_access_code'));
                update_option('gscfff_validation_manual_setting', 'valid');
                wp_send_json_success();
            } else {
                update_option('gscfff_fluentform_verify', 'invalid');
                wp_send_json_error();
            }
        } catch (Exception $e) {
            throw new LogicException("Auth, Error fetching OAuth2 access token, message: " . esc_html($e->getMessage()));
            exit();
        }
    }

    /**
     * AJAX function - deactivate activation
     *
     * @since 1.0.0
     */

    public function gscfff_deactivate_integration()
    {
        check_ajax_referer('gscfff-ajax-nonce', 'security');

        if (get_option('gscfff_fluentform_token') != '') {
            delete_option('gscfff_fluentform_token');
            delete_option('gscfff_fluentform_access_code');
            delete_option('gscfff_fluentform_verify');
            wp_send_json_success();
        } else {
            wp_send_json_error();
        }
    }
}
$GSCFFF_Integration_Service = new GSCFFF_Integration_Service();
