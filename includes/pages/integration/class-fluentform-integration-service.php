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

        // Display widget to dashboard
        add_action('wp_dashboard_setup', array($this, 'gscfff_fluentform_summary_widget'));


        add_action('wp_ajax_gscfff_paginate_feed_list', [$this, 'gscfff_paginate_feed_list']);

        add_action('wp_ajax_gsff_clear_logs', array($this, 'clear_logs_ajax'));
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
    /**
     * Retrieves all feed records that are connected to Google Sheets.
     *
     * Queries the plugin's feed settings table and returns the stored feed rows
     * so the admin UI can list the forms currently linked to a sheet.
     *
     * @since 1.1.1
     * @return object[]|null Feed rows from the database.
     */

    public function gscfff_get_forms_connected_to_sheet()
    {
        global $wpdb;

        $query = $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}gscfff_fluentforms_db_settings"
        );
        return $query;
    }
    /**
     * Renders feed rows + pagination for a given page number.
     * Returns an array with 'rows_html' and 'pagination_html'.
     */
    public function gscfff_render_feed_page($gscfff_forms_list, $gscfff_paged, $gscfff_per_page)
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(esc_html__('You do not have permission to perform this action.', 'gsheetconnector-for-fluentform'));
        }
        $gscfff_total_rows  = is_array($gscfff_forms_list) ? count($gscfff_forms_list) : 0;
        $gscfff_total_pages = (int) ceil($gscfff_total_rows / $gscfff_per_page);
        $gscfff_paged       = max(1, min($gscfff_paged, max(1, $gscfff_total_pages)));
        $gscfff_offset      = ($gscfff_paged - 1) * $gscfff_per_page;

        $gscfff_forms_list_paged = array_slice($gscfff_forms_list, $gscfff_offset, $gscfff_per_page);

        ob_start();
        foreach ($gscfff_forms_list_paged as $gscfff_value) {
            $gscfff_form_id   = $gscfff_value->form_id;
            $gscfff_feed_id   = $gscfff_value->id;
            $gscfff_feed_name = $gscfff_value->feed_name;

            global $wpdb;
            $gscfff_feed_row = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}gscfff_fluentforms_db_settings WHERE id = %d",
                    $gscfff_feed_id
                ),
                ARRAY_A
            );

            if (empty($gscfff_feed_id) || empty($gscfff_feed_name)) {
                continue;
            }

            $gscfff_form_name = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT title FROM {$wpdb->prefix}fluentform_forms WHERE id = %d",
                    $gscfff_form_id
                )
            );

            $gscfff_sheet_details = array();
            if (isset($gscfff_feed_row['sheet_details']) && '' !== $gscfff_feed_row['sheet_details']) {
                $gscfff_maybe = maybe_unserialize($gscfff_feed_row['sheet_details']);
                if (is_array($gscfff_maybe)) {
                    $gscfff_sheet_details = $gscfff_maybe;
                } else {
                    $gscfff_json = json_decode($gscfff_feed_row['sheet_details'], true);
                    $gscfff_sheet_details = is_array($gscfff_json) ? $gscfff_json : array();
                }
            }

            $gscfff_sheet_id   = isset($gscfff_sheet_details['sheet-id']) ? esc_attr($gscfff_sheet_details['sheet-id']) : '';
            $gscfff_tab_id     = isset($gscfff_sheet_details['tab-id']) ? esc_attr($gscfff_sheet_details['tab-id']) : '';
            $gscfff_sheet_name = isset($gscfff_sheet_details['sheet-name']) ? esc_html($gscfff_sheet_details['sheet-name']) : '';

            $gscfff_edit_url = add_query_arg(
                array(
                    'page'    => 'fluentform-google-sheet-config',
                    'tab'     => 'google-sheet',
                    'form_id' => $gscfff_form_id,
                    'feed_id' => $gscfff_feed_id,
                ),
                admin_url('admin.php')
            );

            // edit-feed.php rejects the request without this nonce.
            $gscfff_edit_url = wp_nonce_url(
                $gscfff_edit_url,
                'gscfff-ajax-nonce-feed',
                'gscfff-ajax-nonce-feed'
            );
?>
            <tr>
                <td>
                    <?php echo !empty($gscfff_form_name)
                        ? esc_html($gscfff_form_name)
                        : esc_html__("Untitled Form", 'gsheetconnector-for-fluentform'); ?>
                </td>
                <td>
                    <a href="<?php echo esc_url($gscfff_edit_url); ?>" target="_blank">
                        <?php echo esc_html($gscfff_feed_name); ?>
                    </a>
                </td>
                <td>
                    <?php if (!empty($gscfff_sheet_id)) { ?>
                        <a href="https://docs.google.com/spreadsheets/d/<?php echo esc_attr($gscfff_sheet_id); ?>/edit#gid=<?php echo esc_attr($gscfff_tab_id); ?>" target="_blank">
                            <?php echo !empty($gscfff_sheet_name) ? esc_html($gscfff_sheet_name) : esc_html__("Sheetlink", 'gsheetconnector-for-fluentform'); ?>
                        </a>
                    <?php } else { ?>
                        <span class="gscfff-not-connected"><?php echo esc_html__("Not connected", 'gsheetconnector-for-fluentform'); ?></span>
                    <?php } ?>
                </td>
            </tr>
            <?php }
        $gscfff_rows_html = ob_get_clean();

        ob_start();
        if ($gscfff_total_pages > 1) {
            for ($i = 1; $i <= $gscfff_total_pages; $i++) { ?>
                <a href="javascript:void(0);"
                    class="text-decoration-none gscfff-page-link <?php echo ($i === $gscfff_paged) ? 'active' : ''; ?>"
                    data-page="<?php echo esc_attr($i); ?>">
                    <?php echo esc_html($i); ?>
                </a>
<?php }
        }
        $gscfff_pagination_html = ob_get_clean();

        return [
            'rows_html'       => $gscfff_rows_html,
            'pagination_html' => $gscfff_pagination_html,
        ];
    }

    public function gscfff_paginate_feed_list()
    {
        check_ajax_referer('gscfff-pagination-nonce', 'security');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(esc_html__('You do not have permission to perform this action.', 'gsheetconnector-for-fluentform'));
        }
        $gscfff_paged    = isset($_POST['paged']) ? absint($_POST['paged']) : 1;
        $gscfff_per_page = 3;

        $gscfff_forms_list = $this->gscfff_get_forms_connected_to_sheet();

        $gscfff_result = $this->gscfff_render_feed_page($gscfff_forms_list, $gscfff_paged, $gscfff_per_page);

        wp_send_json_success($gscfff_result);
    }
}
$GSCFFF_Integration_Service = new GSCFFF_Integration_Service();
/**
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
 */
