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

        add_action('wp_ajax_gscfff_toggle_feed_status', array($this, 'gscfff_toggle_feed_status'));

        if (! get_option('gscfff_options_migrated')) {
            $this->maybe_migrate_old_postmeta();
        }
    }

    private function maybe_migrate_old_postmeta()
    {
        global $wpdb;

        // ✅ Ensure table exists first
        $this->add_admin_database_check();

        $table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';

        // ✅ Stop if already migrated
        if (get_option('gscfff_options_migrated')) {
            return;
        }
        $feed_rows = $wpdb->get_results(
            "SELECT meta_id, post_id, meta_key 
         FROM {$wpdb->postmeta}
         WHERE meta_value = 'gscfff_fluentform_feeds'"
        );

        if (empty($feed_rows)) {
            return;
        }

        foreach ($feed_rows as $feed) {

            $feed_meta_id = intval($feed->meta_id);
            $form_id      = intval($feed->post_id);
            $feed_name    = $feed->meta_key;

            // Match meta_id with sheet post_id (your custom logic)
            $sheet_row = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT meta_id, meta_value 
                 FROM {$wpdb->postmeta}
                 WHERE post_id = %d
                 AND meta_key = %s",
                    $feed_meta_id,
                    'gscfff_fluentform_feeds_sheet_settings'
                )
            );

            if (empty($sheet_row)) {
                continue;
            }

            $sheet_meta_id = intval($sheet_row->meta_id);
            $sheet_data    = maybe_unserialize($sheet_row->meta_value);

            // Insert into new table
            $wpdb->replace(
                $table_name,
                array(
                    'form_id'       => $form_id,
                    'feed_name'     => $feed_name,
                    'sheet_details' => maybe_serialize($sheet_data),
                    'status'        => 1,
                ),
                array('%d', '%s', '%s', '%d')
            );

            if (!$wpdb->last_error) {

                // ✅ Delete old feed meta (by meta_id)
                $wpdb->delete(
                    $wpdb->postmeta,
                    array('meta_id' => $feed_meta_id),
                    array('%d')
                );

                // ✅ Delete old sheet meta (by meta_id)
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

        $table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';
        $charset_collate = $wpdb->get_charset_collate();

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // ✅ Only create if table not exists
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") !== $table_name) {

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

            dbDelta($sql);
        }
    }
    /**
     * status save.
     *
     * @access public
     * @since 1.0.1
     */


    function gscfff_toggle_feed_status()
    {
        // 🔐 Nonce check
        if (
            !isset($_POST['security']) ||
            !wp_verify_nonce(
                sanitize_text_field(wp_unslash($_POST['security'])),
                'gscfff-ajax-nonce'
            )
        ) {

            wp_send_json_error('Invalid nonce');
        }

        $feed_id = isset($_POST['feed_id']) ? absint($_POST['feed_id']) : 0;
        $status  = isset($_POST['status']) ? absint($_POST['status']) : 0;
        if (!$feed_id) {

            wp_send_json_error('Invalid feed ID');
        }
        global $wpdb;
        $table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';
        $updated = $wpdb->update(
            $table_name,
            array('status' => $status),
            array('id' => $feed_id),
            array('%d'),
            array('%d')
        );
        if ($updated === false) {
            wp_send_json_error($wpdb->last_error);
        }

        wp_send_json_success(array(
            'feed_id' => $feed_id,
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
        if (is_admin() && isset($_GET['page']) && sanitize_text_field(wp_unslash($_GET['page'])) === 'fluentform-google-sheet-config') {
            if (isset($_POST['gscfff-save-btn'])) {
                $plugin_error = GSCFFF_Fluentform_Connector_Utility::instance()->admin_notice(array(
                    'type' => 'error',
                    'message' => esc_html($error, 'gsheetconnector-for-fluentform')
                ));
                echo esc_html($plugin_error, 'gsheetconnector-for-fluentform');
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

            // 🔐 Nonce check
            if (
                !isset($_POST['gscfff-ajax-nonce']) ||
                !wp_verify_nonce(
                    sanitize_text_field(wp_unslash($_POST['gscfff-ajax-nonce'])),
                    'gscfff-ajax-nonce'
                )
            ) {

                wp_die('Invalid nonce');
            }

            // 🔒 Permission check
            if (!is_user_logged_in() || !current_user_can('edit_posts')) {

                wp_die('You do not have permission to edit feeds.');
            }

            // 📌 IDs
            $feed_id = isset($_POST['feed_id']) ? absint($_POST['feed_id']) : 0;
            $form_id = isset($_POST['form_id']) ? absint($_POST['form_id']) : 0;

            // 📌 Feed Name (from hidden input)
            $feed_name = isset($_POST['feed-name'])
                ? sanitize_text_field(wp_unslash($_POST['feed-name']))
                : '';



            if (!$feed_id || !$form_id || empty($feed_name)) {

                return;
            }

            // 📄 Sheet data
            $meta_value = array(
                'sheet-name'     => isset($_POST['gscf-ff']['sheet-name-custom']) ? sanitize_text_field(wp_unslash($_POST['gscf-ff']['sheet-name-custom'])) : '',
                'sheet-id'       => isset($_POST['gscf-ff']['sheet-id-custom']) ? sanitize_text_field(wp_unslash($_POST['gscf-ff']['sheet-id-custom'])) : '',
                'sheet-tab-name' => isset($_POST['gscf-ff']['sheet-tab-name-custom']) ? sanitize_text_field(wp_unslash($_POST['gscf-ff']['sheet-tab-name-custom'])) : '',
                'tab-id'         => isset($_POST['gscf-ff']['tab-id-custom']) ? sanitize_text_field(wp_unslash($_POST['gscf-ff']['tab-id-custom'])) : '',
            );

            global $wpdb;
            $table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';
            $sheet_details_serialized = maybe_serialize($meta_value);

            // 🔎 Check if feed_id + feed_name exists
            $existing_id = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT id FROM {$table_name} WHERE id = %d AND feed_name = %s",
                    $feed_id,
                    $feed_name
                )
            );




            // 🔁 UPDATE only if BOTH match
            if ($existing_id) {

                $updated = $wpdb->update(
                    $table_name,
                    array(
                        'form_id'       => $form_id,
                        'sheet_details' => $sheet_details_serialized,
                    ),
                    array(
                        'id'        => $feed_id,
                        'feed_name' => $feed_name,
                    ),
                    array('%d', '%s'),
                    array('%d', '%s')
                );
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

    // public function gscfff_save_feed()
    // {

    //     // 🔐 1️⃣ Nonce Check
    //     check_ajax_referer('gscfff-ajax-nonce', 'security');

    //     // 📥 2️⃣ Sanitize Inputs
    //     $feed_name = isset($_POST['feed_name'])
    //         ? sanitize_text_field(wp_unslash($_POST['feed_name']))
    //         : '';

    //     $form_id = isset($_POST['gscfff_fluentforms'])
    //         ? absint($_POST['gscfff_fluentforms'])
    //         : 0;

    //     if (empty($feed_name) || empty($form_id)) {
    //         wp_send_json_error('Required data missing');
    //     }

    //     // 🔍 3️⃣ Check duplicate feed name
    //     $existing_feed = get_post_meta($form_id, $feed_name, true);

    //     if (!empty($existing_feed)) {
    //         wp_send_json_error(
    //             'Feed name already exists in the list, please enter a unique feed name'
    //         );
    //     }

    //     /* =====================================================
    //  * 4️⃣ Get Sheet Details From Post Meta (CORRECTED)
    //  * ===================================================== */

    //     $feed_data = get_post_meta(
    //         $form_id,
    //         'gscfff_fluentform_feeds_sheet_settings',
    //         true
    //     );

    //     $sheet_name = isset($feed_data['sheet-name'])
    //         ? sanitize_text_field($feed_data['sheet-name'])
    //         : '';

    //     $sheet_id = isset($feed_data['sheet-id'])
    //         ? sanitize_text_field($feed_data['sheet-id'])
    //         : '';

    //     $tab_name = isset($feed_data['sheet-tab-name'])
    //         ? sanitize_text_field($feed_data['sheet-tab-name'])
    //         : '';

    //     $tab_id = isset($feed_data['tab-id'])
    //         ? sanitize_text_field($feed_data['tab-id'])
    //         : '';

    //     /* =====================================================
    //  * 5️⃣ Prepare Serialized Sheet Details
    //  * ===================================================== */

    //     $sheet_details_array = array(
    //         'sheet-name'     => $sheet_name,
    //         'sheet-tab-name' => $tab_name,
    //         'sheet-id'       => $sheet_id,
    //         'tab-id'         => $tab_id,
    //     );

    //     $sheet_details_serialized = maybe_serialize($sheet_details_array);

    //     /* =====================================================
    //  * 6️⃣ Save Feed Mapping to Post Meta
    //  * ===================================================== */

    //     update_post_meta(
    //         $form_id,
    //         $feed_name,
    //         'gscfff_fluentform_feeds'
    //     );

    //     /* =====================================================
    //  * 7️⃣ Save to Custom Table
    //  * ===================================================== */

    //     global $wpdb;

    //     $table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';

    //     $inserted = $wpdb->insert(
    //         $table_name,
    //         array(
    //             'form_id'      => $form_id,
    //             'feed_name'    => $feed_name,
    //             'sheet_details' => $sheet_details_serialized,
    //             'status'       => 1,
    //             'created_at'   => current_time('mysql'),
    //         ),
    //         array(
    //             '%d',
    //             '%s',
    //             '%s',
    //             '%d',
    //             '%s'
    //         )
    //     );

    //     // ❌ DB insert error
    //     if ($inserted === false) {
    //         wp_send_json_error($wpdb->last_error);
    //     }

    //     wp_send_json_success('Feed has been successfully created');
    // }
    public function gscfff_save_feed()
    {
        check_ajax_referer('gscfff-ajax-nonce', 'security');

        global $wpdb;

        $table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';

        $feedName = isset($_POST['feed_name'])
            ? sanitize_text_field(wp_unslash($_POST['feed_name']))
            : '';

        $form_id = isset($_POST['gscfff_fluentforms'])
            ? intval($_POST['gscfff_fluentforms'])
            : 0;

        if (empty($feedName) || empty($form_id)) {
            wp_send_json_error('Invalid data.');
        }

        // ✅ Check duplicate from custom table
        $feed_check = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM $table_name 
             WHERE form_id = %d 
             AND feed_name = %s",
                $form_id,
                $feedName
            )
        );

        if ($feed_check) {
            wp_send_json_error('Feed name already exists in the list. Please enter unique name');
        }

        // Insert into custom table
        $wpdb->insert(
            $table_name,
            array(
                'form_id'   => $form_id,
                'feed_name' => $feedName,
                'status'    => 1,
            ),
            array('%d', '%s', '%d')
        );

        wp_send_json_success('Feed has been successfully created');
    }

    /**
     * Deleting Feed.
     *
     * @since 1.0.0
     */

    function gscfff_delete_feed()
    {
        check_ajax_referer('gscfff-ajax-nonce', 'security');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Permission denied');
        }

        $feed_id = absint($_POST['feed_id']);
        if (!$feed_id) {
            wp_send_json_error('Invalid feed ID');
        }

        global $wpdb;
        $table = $wpdb->prefix . 'gscfff_fluentforms_db_settings';

        // 1️⃣ Get feed row
        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT id, form_id, feed_name FROM $table WHERE id = %d",
                $feed_id
            )
        );

        if (!$row) {
            wp_send_json_error('Feed not found');
        }

        $form_id   = (int) $row->form_id;
        $feed_name = sanitize_text_field($row->feed_name);

        // 2️⃣ Delete from custom table
        $wpdb->delete(
            $table,
            array('id' => $feed_id),
            array('%d')
        );

        // 3️⃣ Delete from wp_postmeta (THIS is what you asked)
        delete_post_meta(
            $form_id,
            $feed_name,
            'gscfff_fluentform_feeds'
        );

        // 4️⃣ Optional: delete feed sheet settings
        delete_post_meta(
            $form_id,
            'gscfff_fluentform_feeds_sheet_settings'
        );

        wp_send_json_success('Feed deleted from table and postmeta');
    }

    function gscfff_reset_feed()
    {
        check_ajax_referer('gscfff-ajax-nonce', 'security');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error('Permission denied');
        }

        $feed_id = isset($_POST['feed_id']) ? absint($_POST['feed_id']) : 0;

        if (!$feed_id) {
            wp_send_json_error('Invalid feed ID');
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';

        $updated = $wpdb->update(
            $table_name,
            array('sheet_details' => ''),
            array('id' => $feed_id),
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

    function gscfff_save_uninstall_settings_ajax_free()
    {

        check_ajax_referer('gscfff-fluentform-setting-ajax-nonce', 'security');

        $value = isset($_POST['uninstall_setting']) ? intval($_POST['uninstall_setting']) : 0;

        update_option('gscfff_uninstall_setting', $value);

        wp_send_json_success();
    }
}
$GSCFFF_Feed_Service = new GSCFFF_Feed_Service();
