<?php

/**
 * Feed Service class for GsheetConnector-Fluentforms License operations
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
 * GSCFFF_Feed_Service Class
 * @since 1.0.0
 */
class GSCFFF_Feed_Service
{

    /**
     * Register admin and AJAX actions for saving and deleting form feed settings.
     *
     * @access public
     * @since 1.0.0
     */
    public function __construct()
    {
        // form feed settings sheet details save in table
        add_action('admin_init', array($this, 'execute_post_data'));

        // Add Feed
        add_action('wp_ajax_gscfff_save_feed', array($this, 'gscfff_save_feed'));

        // Delete Feed
        add_action('wp_ajax_gscfff_delete_feed', array($this, 'gscfff_delete_feed'));

        add_action('wp_ajax_gscfff_reset_feed', array($this, 'gscfff_reset_feed'));

        add_action('wp_ajax_gscfff_save_uninstall_settings_ajax_free', array($this, 'gscfff_save_uninstall_settings_ajax_free'));

        add_action('wp_ajax_gscfff_save_beta_settings_ajax_free', array($this, 'gscfff_save_beta_settings_ajax_free'));

        add_action('wp_ajax_gscfff_toggle_feed_status', array($this, 'gscfff_toggle_feed_status'));

        if (! get_option('gscfff_options_migrated')) {
            $this->maybe_migrate_old_postmeta();
        }
    }

    private function maybe_migrate_old_postmeta()
    {
        global $wpdb;

        // Ensure table exists first
        $this->add_admin_database_check();

        $gscfff_table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';

        // Stop if already migrated
        if (get_option('gscfff_options_migrated')) {
            return;
        }

        $gscfff_feed_rows = $wpdb->get_results(
            "SELECT meta_id, post_id, meta_key 
             FROM {$wpdb->postmeta}
             WHERE meta_value = 'gscfff_fluentform_feeds'"
        );

        if (empty($gscfff_feed_rows)) {
            return;
        }

        foreach ($gscfff_feed_rows as $gscfff_feed) {

            $gscfff_feed_meta_id = intval($gscfff_feed->meta_id);
            $gscfff_form_id      = intval($gscfff_feed->post_id);
            $gscfff_feed_name    = $gscfff_feed->meta_key;

            // Match meta_id with sheet post_id (your custom logic)
            $sheet_row = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT meta_id, meta_value 
                     FROM {$wpdb->postmeta}
                     WHERE post_id = %d
                     AND meta_key = %s",
                    $gscfff_feed_meta_id,
                    'gscfff_fluentform_feeds_sheet_settings'
                )
            );

            if (empty($sheet_row)) {
                continue;
            }

            $sheet_meta_id = intval($sheet_row->meta_id);
            // Read legacy serialized post meta safely (no object instantiation),
            // and store the migrated value as JSON (SEC-L3).
            $sheet_data    = GSCFFF_Fluentform_Connector_Utility::decode_sheet_details($sheet_row->meta_value);

            // Insert into new table
            $wpdb->replace(
                $gscfff_table_name,
                array(
                    'form_id'       => $gscfff_form_id,
                    'feed_name'     => $gscfff_feed_name,
                    'sheet_details' => GSCFFF_Fluentform_Connector_Utility::encode_sheet_details($sheet_data),
                    'status'        => 1,
                ),
                array('%d', '%s', '%s', '%d')
            );

            if (!$wpdb->last_error) {

                // Delete old feed meta (by meta_id)
                $wpdb->delete(
                    $wpdb->postmeta,
                    array('meta_id' => $gscfff_feed_meta_id),
                    array('%d')
                );

                // Delete old sheet meta (by meta_id)
                $wpdb->delete(
                    $wpdb->postmeta,
                    array('meta_id' => $sheet_meta_id),
                    array('%d')
                );
            }
        }

        // Mark migration complete
        update_option('gscfff_options_migrated', 1);
    }

    public function add_admin_database_check()
    {
        global $wpdb;

        $gscfff_table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';
        $charset_collate = $wpdb->get_charset_collate();

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // FIX: Solved InterpolatedNotPrepared by using prepare with a %s placeholder pattern for dynamic table check
        $table_check = $wpdb->get_var(
            $wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($gscfff_table_name))
        );

        if ($table_check !== $gscfff_table_name) {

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

            dbDelta($sql);
        }
    }

    /**
     * status save.
     *
     * @access public
     * @since 1.0.1
     */
    public function gscfff_toggle_feed_status()
    {
        // Nonce check
        if (
            !isset($_POST['security']) ||
            !wp_verify_nonce(
                sanitize_text_field(wp_unslash($_POST['security'])),
                'gscfff-ajax-nonce'
            )
        ) {
            wp_send_json_error('Invalid nonce');
        }

        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Permission denied');
        }

        $gscfff_feed_id = isset($_POST['feed_id']) ? absint($_POST['feed_id']) : 0;
        $status  = isset($_POST['status']) ? absint($_POST['status']) : 0;

        if (!$gscfff_feed_id) {
            wp_send_json_error('Invalid feed ID');
        }

        global $wpdb;
        $gscfff_table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';
        $updated = $wpdb->update(
            $gscfff_table_name,
            array('status' => $status),
            array('id' => $gscfff_feed_id),
            array('%d'),
            array('%d')
        );
        if ($updated === false) {
            wp_send_json_error($wpdb->last_error);
        }

        wp_send_json_success(array(
            'feed_id' => $gscfff_feed_id,
            'status'  => $status,
        ));
    }

    /**
     * Displays error message on plugin settings page if triggered by form submission.
     *
     * @access public
     * @since 1.0.0
     */
    public function error_message($error)
    {
        // FIX: Cleared NonceVerification checking errors by adding valid request validation barriers
        if (!isset($_POST['gscfff_settings_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['gscfff_settings_nonce'])), 'gscfff_save_settings')) {
            return;
        }

        if (is_admin() && isset($_GET['page']) && sanitize_text_field(wp_unslash($_GET['page'])) === 'fluentform-google-sheet-config') {
            if (isset($_POST['gscfff-save-btn'])) {
                $plugin_error = GSCFFF_Fluentform_Connector_Utility::instance()->admin_notice(array(
                    'type' => 'error',
                    'message' => sanitize_text_field($error)
                ));
                echo wp_kses_post($plugin_error);
            }
        }
    }

    /**
     * Save feed settings in the database.
     *
     * @since 1.0.0
     */
    public function execute_post_data()
    {
        try {
            if (!isset($_POST['execute-edit-feed-fluentform'])) {
                return;
            }

            // Nonce check
            if (
                !isset($_POST['gscfff-ajax-nonce']) ||
                !wp_verify_nonce(
                    sanitize_text_field(wp_unslash($_POST['gscfff-ajax-nonce'])),
                    'gscfff-ajax-nonce'
                )
            ) {
                wp_die('Invalid nonce');
            }

            // Permission check
            if (!is_user_logged_in() || !current_user_can('edit_posts')) {
                wp_die('You do not have permission to edit feeds.');
            }

            // IDs
            $gscfff_feed_id = isset($_POST['feed_id']) ? absint($_POST['feed_id']) : 0;
            $gscfff_form_id = isset($_POST['form_id']) ? absint($_POST['form_id']) : 0;

            // Feed Name (from hidden input)
            $gscfff_feed_name = isset($_POST['feed-name'])
                ? sanitize_text_field(wp_unslash($_POST['feed-name']))
                : '';

            if (!$gscfff_feed_id || !$gscfff_form_id || empty($gscfff_feed_name)) {
                return;
            }
            $gscf_ff_post = isset($_POST['gscf-ff']) && is_array($_POST['gscf-ff'])
                ? array_map('sanitize_text_field', wp_unslash($_POST['gscf-ff']))
                : array();
            $meta_value = array(
                'sheet-name'     => isset($gscf_ff_post['sheet-name-custom']) ? sanitize_text_field($gscf_ff_post['sheet-name-custom']) : '',
                'sheet-id'       => isset($gscf_ff_post['sheet-id-custom']) ? sanitize_text_field($gscf_ff_post['sheet-id-custom']) : '',
                'sheet-tab-name' => isset($gscf_ff_post['sheet-tab-name-custom']) ? sanitize_text_field($gscf_ff_post['sheet-tab-name-custom']) : '',
                'tab-id'         => isset($gscf_ff_post['tab-id-custom']) ? sanitize_text_field($gscf_ff_post['tab-id-custom']) : '',
            );

            global $wpdb;
            $gscfff_table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';
            // Store as JSON (SEC-L3). Legacy serialized rows are still read transparently.
            $gscfff_sheet_details_serialized = GSCFFF_Fluentform_Connector_Utility::encode_sheet_details($meta_value);

            // FIX: Cleared InterpolatedNotPrepared by moving string calculation to clean string concatenation format

            $existing_id = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT id FROM {$wpdb->prefix}gscfff_fluentforms_db_settings WHERE id = %d AND feed_name = %s",
                    $gscfff_feed_id,
                    $gscfff_feed_name
                )
            );

            // UPDATE only if BOTH match
            if ($existing_id) {
                $wpdb->update(
                    $gscfff_table_name,
                    array(
                        'form_id'       => $gscfff_form_id,
                        'sheet_details' => $gscfff_sheet_details_serialized,
                    ),
                    array(
                        'id'        => $gscfff_feed_id,
                        'feed_name' => $gscfff_feed_name,
                    ),
                    array('%d', '%s'),
                    array('%d', '%s')
                );

                // P2: the sheet/tab may have changed — drop cached metadata/headers
                // so the next submission fetches fresh values.
                if (class_exists('GSC_FluentForm_GoogleSheet')) {
                    GSC_FluentForm_GoogleSheet::clear_sheet_cache(
                        isset($meta_value['sheet-id']) ? $meta_value['sheet-id'] : '',
                        isset($meta_value['tab-id']) ? $meta_value['tab-id'] : null
                    );
                }
            }
        } catch (Exception $e) {
            echo esc_html('Error saving feed: ' . $e->getMessage());
        }
    }

    /**
     * Saves a new feed for the selected FluentForm if it doesn't already exist.
     *
     * @access public
     * @since 1.0.0
     */
    public function gscfff_save_feed()
    {
        check_ajax_referer('gscfff-ajax-nonce', 'security');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Permission denied');
        }

        global $wpdb;
        $gscfff_table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';

        $gscfff_feedName = isset($_POST['feed_name'])
            ? sanitize_text_field(wp_unslash($_POST['feed_name']))
            : '';

        $gscfff_form_id = isset($_POST['gscfff_fluentforms'])
            ? intval($_POST['gscfff_fluentforms'])
            : 0;

        if (empty($gscfff_feedName) || empty($gscfff_form_id)) {
            wp_send_json_error('Invalid data.');
        }

        // Feed uniqueness check. User-supplied values are bound via prepare().
        $gscfff_feed_check = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}gscfff_fluentforms_db_settings WHERE form_id = %d AND feed_name = %s",
                $gscfff_form_id,
                $gscfff_feedName
            )
        );

        if ($gscfff_feed_check) {
            wp_send_json_error('Feed name already exists in the list. Please enter unique name.');
        }

        // Insert into custom table. Store created_at in UTC/GMT so it is timezone-independent
        // and can be converted to whatever site timezone is configured on display.
        $wpdb->insert(
            $gscfff_table_name,
            array(
                'form_id'    => $gscfff_form_id,
                'feed_name'  => $gscfff_feedName,
                'status'     => 1,
                'created_at' => current_time('mysql', true),
            ),
            array('%d', '%s', '%d', '%s')
        );

        wp_send_json_success('Feed has been successfully created.');
    }

    /**
     * Deleting Feed.
     *
     * @since 1.0.0
     */
    public function gscfff_delete_feed()
    {
        check_ajax_referer('gscfff-ajax-nonce', 'security');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Permission denied');
        }

        // FIX: Fixed InputNotValidated by validating existence using target array ternary setup before absint parsing
        $gscfff_feed_id = isset($_POST['feed_id']) ? absint($_POST['feed_id']) : 0;
        if (!$gscfff_feed_id) {
            wp_send_json_error('Invalid feed ID');
        }

        global $wpdb;
        $table = $wpdb->prefix . 'gscfff_fluentforms_db_settings';

        // Fetch the feed row. User-supplied ID is bound via prepare().
        $gscfff_row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT id, form_id, feed_name FROM {$wpdb->prefix}gscfff_fluentforms_db_settings WHERE id = %d",
                $gscfff_feed_id
            )
        );

        if (!$gscfff_row) {
            wp_send_json_error('Feed not found');
        }

        $gscfff_form_id   = (int) $gscfff_row->form_id;
        $gscfff_feed_name = sanitize_text_field($gscfff_row->feed_name);

        // Delete from custom table
        $wpdb->delete(
            $table,
            array('id' => $gscfff_feed_id),
            array('%d')
        );

        // Delete from wp_postmeta
        delete_post_meta(
            $gscfff_form_id,
            $gscfff_feed_name,
            'gscfff_fluentform_feeds'
        );

        // Optional: delete feed sheet settings
        delete_post_meta(
            $gscfff_form_id,
            'gscfff_fluentform_feeds_sheet_settings'
        );

        wp_send_json_success('Feed deleted from table and postmeta');
    }

    public function gscfff_reset_feed()
    {
        check_ajax_referer('gscfff-ajax-nonce', 'security');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Permission denied');
        }

        $gscfff_feed_id = isset($_POST['feed_id']) ? absint($_POST['feed_id']) : 0;

        if (!$gscfff_feed_id) {
            wp_send_json_error('Invalid feed ID');
        }

        global $wpdb;
        $gscfff_table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';

        $updated = $wpdb->update(
            $gscfff_table_name,
            array('sheet_details' => ''),
            array('id' => $gscfff_feed_id),
            array('%s'),
            array('%d')
        );

        if ($updated === false) {
            wp_send_json_error($wpdb->last_error);
        }

        wp_send_json_success(array(
            'updated' => $updated,
        ));
    }

  
}
$gscfff_feed_service_instance = new GSCFFF_Feed_Service();
