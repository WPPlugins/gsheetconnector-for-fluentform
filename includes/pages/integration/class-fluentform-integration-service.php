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
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
 */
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

        // AJAX actions for admin notice management.
        add_action('wp_ajax_gscfff_dismiss_notice', array($this, 'gscfff_dismiss_notice_callback'));

        // AJAX actions for admin notice management.
        add_action('wp_ajax_gscfff_snooze_notice', array($this, 'gscfff_snooze_notice_callback'));

        // AJAX actions for admin notice management.
        add_action('wp_ajax_gscfff_dismiss_header_notice', array($this,  'gscfff_dismiss_header_notice_handler'));

        // AJAX call to clear debug logs
        add_action('wp_ajax_gscfff_clear_logs', array($this, 'gscfff_clear_logs'));

        add_action('wp_ajax_gsff_clear_logs', array($this, 'clear_logs_ajax'));
    }

    /**
     * dismiss an admin notice.
     *
     * Stores the dismissed status for the specified notice.
     *
     * @return void
     */


    public function gscfff_dismiss_header_notice_handler()
    {
        check_ajax_referer('gscfff-ajax-nonce', 'security');

        if (! current_user_can('manage_options')) {
            wp_send_json_error('Permission denied', 403);
        }

        $user_id = get_current_user_id();
        if (! $user_id) {
            wp_send_json_error();
        }

        // 1 day future timestamp save karo
        $hide_until = time() + DAY_IN_SECONDS;
        update_user_meta($user_id, 'gscfff_header_notice_hide_until', $hide_until);

        wp_send_json_success();
    }

    /**
     * Dismiss an admin notice permanently.
     *
     * Stores the dismissed status for the specified notice.
     *
     * @return void
     */

    public function gscfff_dismiss_notice_callback()
    {
        check_ajax_referer('gscfff-ajax-nonce', 'security');
        if (! current_user_can('manage_options')) {
            wp_send_json_error('Permission denied', 403);
        }
        if (! isset($_POST['key'])) {
            wp_send_json_error('Missing key');
            return;
        }
        $key = sanitize_text_field(wp_unslash($_POST['key']));
        update_option('gscfff_free_notice_' . $key, 'dismissed');
        wp_send_json_success();
    }
    /**
     * AJAX function - clear log file for system status tab
     *
     * @since 1.0.9
     */
    public function clear_logs_ajax()
    {
        check_ajax_referer('gscfff-ajax-nonce', 'security');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permission denied.', 'gsheetconnector-for-fluentform')), 403);
        }

        global $wpdb;
        $table = $wpdb->prefix . 'gsff_error_logs';

        // DELETE, not TRUNCATE: TRUNCATE requires the DROP privilege, which many
        // managed/staging hosts withhold. There it failed silently and the logs
        // stayed on screen. DELETE only needs the DELETE privilege.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $deleted = $wpdb->query("DELETE FROM `" . esc_sql($table) . "`");

        wp_cache_delete('gsff_error_logs_count', 'gsff_logs_group');
        wp_cache_delete('gsff_error_logs_all', 'gsff_logs_group');

        // Never report success for a query that did not run.
        if (false === $deleted) {
            wp_send_json_error(
                array(
                    'message' => __('Could not clear the logs.', 'gsheetconnector-for-fluentform')
                        . ($wpdb->last_error ? ' ' . $wpdb->last_error : ''),
                ),
                500
            );
        }

        wp_send_json_success(array('message' => __('Logs cleared.', 'gsheetconnector-for-fluentform')));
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

        if (! current_user_can('manage_options')) {
            wp_send_json_error('Permission denied', 403);
        }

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
                GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log('Clear debug log failed: debug.log is not writable.');
                wp_send_json_error(array('message' => __('Debug log is not writable.', 'gsheetconnector-for-fluentform')), 403);
            }
        } else {
            // Create the file if it doesn’t exist
            $result = $wp_filesystem->put_contents($debug_file, '', FS_CHMOD_FILE);
        }

        if (false === $result) {
            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log('Clear debug log failed: could not write to debug.log.');
            wp_send_json_error(array('message' => __('Failed to clear the debug log.', 'gsheetconnector-for-fluentform')), 500);
        }

        wp_send_json_success(array('message' => __('Logs cleared successfully.', 'gsheetconnector-for-fluentform')));
    }

    /**
     * Snooze an admin notice temporarily.
     *
     * Stores the current timestamp to delay redisplaying
     * the specified notice.
     *
     * @return void
     */

    public function gscfff_snooze_notice_callback()
    {
        check_ajax_referer('gscfff-ajax-nonce', 'security');
        if (! current_user_can('manage_options')) {
            wp_send_json_error('Permission denied', 403);
        }
        if (! isset($_POST['key'])) {
            wp_send_json_error('Missing key');
            return;
        }
        $key = sanitize_text_field(wp_unslash($_POST['key']));
        update_option('gscfff_free_notice_' . $key . '_time', time());
        wp_send_json_success();
    }
    /* =========================
     * LOGGER
     * ========================= */

    public function logger($message)
    {
        if (defined('WP_DEBUG') && WP_DEBUG === true) {
            if (is_object($message) && method_exists($message, 'getMessage')) {
                gsff_error_logs::log_from_debug($message->getMessage());
            } else {
                gsff_error_logs::log_from_debug($message);
            }
        }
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
            $method = isset($_POST['auth_method']) ? sanitize_text_field(wp_unslash($_POST['auth_method'])) : '0';
            update_option('gscfff_fluentform_manual_setting', $method);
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
            // nonce check
            check_ajax_referer('gscfff-ajax-nonce', 'security');

            if (! current_user_can('manage_options')) {
                wp_send_json_error('Permission denied', 403);
            }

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
                update_option('gscfff_validation_manual_setting', 0);
                wp_send_json_success();
            } else {
                update_option('gscfff_fluentform_verify', 'invalid');
                wp_send_json_error();
            }
        } catch (Exception $e) {
            gsff_error_logs::log_from_debug('Auth, Error fetching OAuth2 access token, message: ' . $e->getMessage());
            wp_send_json_error('Error fetching OAuth2 access token.');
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

        if (! current_user_can('manage_options')) {
            wp_send_json_error('Permission denied', 403);
        }

        if (get_option('gscfff_fluentform_token') != '') {
            delete_option('gscfff_fluentform_token');
            delete_option('gscfff_fluentform_access_code');
            delete_option('gscfff_fluentform_verify');
            // Clear the cached connected email so the UI reflects disconnection (P1).
            delete_transient('gscfff_connected_email');
            delete_option('gscfff_fluentform_email_account');
            wp_send_json_success();
        } else {
            wp_send_json_error();
        }
    }
}
$GSCFFF_Integration_Service = new GSCFFF_Integration_Service();
/**
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
 */
