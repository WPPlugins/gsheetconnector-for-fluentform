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
            if (isset($_POST['edd-save-btn'])) {
                $plugin_error = GSCFFF_Fluentform_Connector_Utility::instance()->admin_notice(array(
                    'type' => 'error',
                    'message' => esc_html($error, 'gsheetconnector-for-fluentform')
                ));
                echo esc_html($plugin_error, 'gsheetconnector-for-fluentform');
            }
        }
    }

    /**
     * Displays success notice after uninstall plugin settings are saved.
     *
     * @access public
     * @since 1.0.0
     */

    public function gscfff_fluentform_uninstall_plugin_notice()
    {
        $success_msg = GSCFFF_Fluentform_Connector_Utility::instance()->admin_notice(array(
            'type' => 'update',
            'message' => esc_html('Uninstall Plugin Settings saved successfully.', 'gsheetconnector-for-fluentform')
        ));
        echo wp_kses_post($success_msg);
    }

    /**
     * Save feed settings in the database.
     *
     * @since 1.0.0
     */

    public function execute_post_data()
    {
        try {
            // Save Uninstall Plugin Settings Start
            if (isset($_POST['gscfff_fluentform_uninstall_settings'])) {

                // Verify nonce
                $nonce = isset($_POST['gscfff-fluentform-setting-ajax-nonce'])
                    ? sanitize_text_field(wp_unslash($_POST['gscfff-fluentform-setting-ajax-nonce']))
                    : '';

                if (!wp_verify_nonce($nonce, 'gscfff-fluentform-setting-ajax-nonce')) {

                    add_action('admin_notices', array($this, 'error_message'));
                    return;
                }
                $uninstall_settings = isset($_POST['gscfff_fluentform_uninstall_settings'])
                    ? sanitize_text_field(wp_unslash($_POST['gscfff_fluentform_uninstall_settings']))
                    : 'No';

                update_option('gscfff_fluentform_uninstall_plugin_settings', $uninstall_settings);
                // Verify if the option was successfully saved
                $saved_value = get_option('gscfff_fluentform_uninstall_plugin_settings');

                if ($saved_value === $uninstall_settings) {
                    // Show success notice
                    add_action('admin_notices', array($this, 'gscfff_fluentform_uninstall_plugin_notice'));
                } else {
                    // Show error notice if saving failed

                    add_action('admin_notices', array($this, 'error_message'));
                }
            }
            if (isset($_POST['execute-edit-feed-fluentform'])) {
                // Nonce check
                if (! isset($_POST['gscfff-ajax-nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['gscfff-ajax-nonce'])), 'gscfff-ajax-nonce')) {
                    wp_die('Invalid nonce');
                }

                // Check if the user is logged in and has permissions to edit feeds
                if (!is_user_logged_in() || !current_user_can('edit_posts')) {
                    echo 'You do not have permission to edit feeds.';
                    exit;
                }

                // Get the feed ID and form ID from the form

                $feed_id = isset($_POST['feed_id']) ? sanitize_text_field(wp_unslash($_POST['feed_id'])) : "";
                $form_id = isset($_POST['form_id']) ? sanitize_text_field(wp_unslash($_POST['form_id'])) : "";

                // Get custom sheet name and tab name as per manual checkbox selection
                $sheet_name_custom = isset($_POST['gscf-ff']['sheet-name-custom'])
                    ? sanitize_text_field(wp_unslash($_POST['gscf-ff']['sheet-name-custom']))
                    : '';
                $tab_name_custom = isset($_POST['gscf-ff']['sheet-tab-name-custom'])
                    ? sanitize_text_field(wp_unslash($_POST['gscf-ff']['sheet-tab-name-custom']))
                    : '';
                $sheet_id_custom = isset($_POST['gscf-ff']['sheet-id-custom'])
                    ? sanitize_text_field(wp_unslash($_POST['gscf-ff']['sheet-id-custom']))
                    : '';
                $tab_id_custom = isset($_POST['gscf-ff']['tab-id-custom'])
                    ? sanitize_text_field(wp_unslash($_POST['gscf-ff']['tab-id-custom']))
                    : '';


                if ($feed_id !== "" && $sheet_name_custom !== "" && $sheet_id_custom !== "" && $tab_name_custom !== "" && $tab_id_custom !== "") {
                    $meta_key = 'gscfff_fluentform_feeds_sheet_settings';
                    $meta_value = array(
                        'sheet-name' => $sheet_name_custom,
                        'sheet-id' => $sheet_id_custom,
                        'sheet-tab-name' => $tab_name_custom,
                        'tab-id' => $tab_id_custom,
                    );

                    update_post_meta($feed_id, $meta_key, $meta_value);

                    $success_message = esc_html('Settings saved successfully.', 'gsheetconnector-for-fluentform');
                }
            }
        } catch (Exception $e) {
            echo esc_html("Error saving feed: " . $e->getMessage());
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

        // nonce checksave_avadaforms_gs_settings
        check_ajax_referer('gscfff-ajax-nonce', 'security');

        /* sanitize incoming data */
        $feedName = isset($_POST['feed_name']) ? sanitize_text_field(wp_unslash($_POST['feed_name'])) : '';
        $gscfff_fluentforms = isset($_POST['gscfff_fluentforms']) ? sanitize_text_field(wp_unslash($_POST['gscfff_fluentforms'])) : '';

        $message = '';
        if (isset($feedName) && isset($gscfff_fluentforms) && !empty($feedName) && !empty($gscfff_fluentforms)) {

            /*check same name feed exist or not */
            $feed_check = get_post_meta($gscfff_fluentforms, $feedName, 'gscfff_fluentform_feeds');

            if (empty($feed_check)) {
                if (isset($_POST['gscfff_fluentforms'], $_POST['feed_name'])) {
                    $gscfff_fluentforms = sanitize_text_field(wp_unslash($_POST['gscfff_fluentforms']));
                    $feed_name = sanitize_text_field(wp_unslash($_POST['feed_name']));
                    update_post_meta($gscfff_fluentforms, $feed_name, 'gscfff_fluentform_feeds');
                }

                $message .= 'Feed has been successfully created.';
            } else {
                $message .= 'Feed name already exists in the list, Please enter unique name of feed.';
            }
            wp_send_json_success($message);
        }
    }

    /**
     * Deleting Feed.
     *
     * @since 1.0.0
     */

    public function gscfff_delete_feed()
    {

        try {
            check_ajax_referer('gscfff-ajax-nonce', 'security');

            // Ensure feed_id exists in the POST data

            if (isset($_POST['feed_id'])) {
                $feedId = intval($_POST['feed_id']);

                if ($feedId) {
                    // Delete the metadata associated with the feed
                    $deleted = delete_metadata('post', $feedId, 'gscfff_fluentform_feeds');
                    $deleted1 = delete_metadata_by_mid('post', $feedId);

                    if ($deleted1) {
                        echo 'success';
                    } else {
                        echo 'error';
                    }
                }
            } else {
                echo 'No feed_id provided';
            }

            wp_die();
        } catch (Exception $e) {
        }
    }
}
$GSCFFF_Feed_Service = new GSCFFF_Feed_Service();
