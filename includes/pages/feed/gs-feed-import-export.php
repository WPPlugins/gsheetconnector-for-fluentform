<?php

/**
 * Feed Import / Export.
 *
 * Export downloads one feed as a JSON file. Import recreates it on a form the
 * admin selects, after checking that the form name and fields match.
 *
 * @since 1.1.5
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
/**
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
 */
class GSCFFF_Feed_Import_Export
{
    /** Identifies export files written by this plugin. */
    const FILE_SIGNATURE = 'gsheetconnector-for-fluentform';

    /** Largest import file accepted, in bytes. */
    const MAX_FILE_SIZE = 1048576;

    public function __construct()
    {
        // Export: normal request, because the response is a file download.
        add_action('admin_post_gscfff_export_feed', array($this, 'export_feed'));

        // Import: AJAX call, returns a JSON response.
        add_action('wp_ajax_gscfff_import_feed', array($this, 'import_feed'));
    }

    /**
     * Nonce protected download URL for one feed.
     *
     * @param int $feed_id Feed ID.
     * @return string
     */

    public static function export_url($feed_id)
    {
        return wp_nonce_url(
            admin_url('admin-post.php?action=gscfff_export_feed&feed_id=' . (int) $feed_id),
            'gscfff_export_feed'
        );
    }

    /**
     * Send one feed to the browser as a JSON file.
     */

    public function export_feed()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Permission denied.', 'gsheetconnector-for-fluentform'), '', array('response' => 403));
        }
        check_admin_referer('gscfff_export_feed');

        global $wpdb;

        $feed_id = isset($_GET['feed_id']) ? absint($_GET['feed_id']) : 0;
        $feed = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$wpdb->prefix}gscfff_fluentforms_db_settings WHERE id = %d", $feed_id)
        );
        if (!$feed) {
            wp_die(esc_html__('Feed not found.', 'gsheetconnector-for-fluentform'), '', array('response' => 404));
        }

        $form = $this->get_form((int) $feed->form_id);
        if (!$form) {
            wp_die(esc_html__('The form for this feed could not be found.', 'gsheetconnector-for-fluentform'), '', array('response' => 404));
        }

        $feed_data = maybe_unserialize($feed->sheet_data_feed);

        $export = array(
            'plugin' => self::FILE_SIGNATURE,
            'feeds' => array(
                array(
                    'form_id' => (int) $feed->form_id,
                    'form_name' => $form->title,
                    'feed_name' => $feed->feed_name,
                    'status' => (int) $feed->status,
                    'form_fields' => $this->form_field_labels($form),
                    'sheet_details' => GSCFFF_Fluentform_Connector_Utility::decode_sheet_details($feed->sheet_details),
                    'data' => is_array($feed_data) ? $feed_data : array(),
                )
            ),
        );

        $filename = sanitize_file_name('gsheet-feed-' . $feed->feed_name . '.json');

        while (ob_get_level()) {
            ob_end_clean();
        }
        nocache_headers();
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo wp_json_encode($export, JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * Create feeds on the selected form from an uploaded export file.
     */

    public function import_feed()
    {
        check_ajax_referer('gscfff_import_feed', '_wpnonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Permission denied.', 'gsheetconnector-for-fluentform'), 403);
        }

        $form_id = isset($_POST['gscfff_target_form']) ? absint($_POST['gscfff_target_form']) : 0;
        $form = $this->get_form($form_id);
        if (!$form) {
            wp_send_json_error(__('Please select a form.', 'gsheetconnector-for-fluentform'));
        }

        $feeds = $this->read_uploaded_feeds();
        if (empty($feeds)) {
            wp_send_json_error(__('The import file is invalid or could not be uploaded.', 'gsheetconnector-for-fluentform'));
        }

        $target_labels = $this->form_field_labels($form);
        $imported = 0;
        $skipped = 0;
        $form_mismatch = false;
        $missing = array();

        foreach ($feeds as $feed) {
            $name = is_array($feed) ? $this->clean_string($feed, 'feed_name') : '';
            $source_form = is_array($feed) ? $this->clean_string($feed, 'form_name') : '';

            if ('' === $name || '' === $source_form) {
                $skipped++;
                continue;
            }

            if (0 !== strcasecmp(trim($source_form), trim(sanitize_text_field($form->title)))) {
                $form_mismatch = true;
                $skipped++;
                continue;
            }

            // Every field of the source form must exist on the selected form.
            $source_labels = isset($feed['form_fields']) && is_array($feed['form_fields']) ? $feed['form_fields'] : array();
            $source_labels = array_map('sanitize_text_field', array_filter($source_labels, 'is_string'));
            $not_found = array_diff($source_labels, array_map('sanitize_text_field', $target_labels));
            if (!empty($not_found)) {
                $missing = array_unique(array_merge($missing, $not_found));
                $skipped++;
                continue;
            }

            if ($this->insert_feed($form_id, $name, $feed)) {
                $imported++;
            } else {
                $skipped++;
            }
        }

        if ($imported > 0) {
            $message = sprintf(
                /* translators: %d: number of imported feeds */
                _n('%d feed imported.', '%d feeds imported.', $imported, 'gsheetconnector-for-fluentform'),
                $imported
            );
            if ($skipped > 0) {
                $message .= ' ' . sprintf(
                    /* translators: %d: number of skipped feeds */
                    _n('%d feed skipped.', '%d feeds skipped.', $skipped, 'gsheetconnector-for-fluentform'),
                    $skipped
                );
            }
            wp_send_json_success($message);
        }

        if ($form_mismatch) {
            wp_send_json_error(__('The selected form name does not match the form this feed was exported from.', 'gsheetconnector-for-fluentform'));
        }
        if (!empty($missing)) {
            wp_send_json_error(sprintf(
                /* translators: %s: list of missing field names */
                __('Your fields do not match this form. Missing on the selected form: %s', 'gsheetconnector-for-fluentform'),
                implode(', ', $missing)
            ));
        }
        wp_send_json_error(__('The import file is invalid or could not be uploaded.', 'gsheetconnector-for-fluentform'));
    }

    /**
     * Read and validate the uploaded file.
     *
     * @return array List of feeds, empty when the file is not a valid export.
     */

    private function read_uploaded_feeds()
    {
        // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- nonce is checked by the caller; tmp_name is verified with is_uploaded_file().
        if (
            empty($_FILES['gscfff_import_file']['tmp_name'])
            || !is_uploaded_file($_FILES['gscfff_import_file']['tmp_name'])
            || (int) $_FILES['gscfff_import_file']['size'] > self::MAX_FILE_SIZE
        ) {
            return array();
        }

        $file = json_decode((string) file_get_contents($_FILES['gscfff_import_file']['tmp_name']), true);
        // phpcs:enable

        if (
            !is_array($file)
            || !isset($file['plugin'], $file['feeds'])
            || self::FILE_SIGNATURE !== $file['plugin']
            || !is_array($file['feeds'])
        ) {
            return array();
        }

        return $file['feeds'];
    }

    /**
     * Insert one feed, renaming it "Name (2)" when the name is already taken.
     *
     * @param int    $form_id Target form ID.
     * @param string $name    Feed name from the file.
     * @param array  $feed    Feed entry from the file.
     * @return bool
     */

    private function insert_feed($form_id, $name, $feed)
    {
        global $wpdb;

        $base = $name;
        $number = 1;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table; uniqueness check must be live.
        while (
            $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}gscfff_fluentforms_db_settings WHERE form_id = %d AND feed_name = %s",
                $form_id,
                $name
            ))
        ) {
            $name = $base . ' (' . ++$number . ')';
        }

        $source_details = isset($feed['sheet_details']) && is_array($feed['sheet_details']) ? $feed['sheet_details'] : array();
        $details = array();
        foreach (array('sheet-name', 'sheet-id', 'sheet-tab-name', 'tab-id') as $key) {
            $details[$key] = $this->clean_string($source_details, $key);
        }

        $data = isset($feed['data']) && is_array($feed['data']) ? $this->clean_array($feed['data']) : array();
        $data['manual-field'] = 'on';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom plugin table insert.
        return (bool) $wpdb->insert(
            $wpdb->prefix . 'gscfff_fluentforms_db_settings',
            array(
                'form_id' => $form_id,
                'feed_name' => $name,
                'sheet_details' => maybe_serialize($details),
                'sheet_data_feed' => maybe_serialize($data),
                'status' => empty($feed['status']) ? 0 : 1,
                'created_at' => current_time('mysql', true),
            ),
            array('%d', '%s', '%s', '%s', '%d', '%s')
        );
    }

    /**
     * @param int $form_id Fluent Forms form ID.
     * @return object|null Row with title and form_fields.
     */

    private function get_form($form_id)
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fluent Forms table; fresh read needed.
        return $wpdb->get_row(
            $wpdb->prepare("SELECT title, form_fields FROM {$wpdb->prefix}fluentform_forms WHERE id = %d", $form_id)
        );
    }

    /**
     * Field labels of a form, as used for the sheet column names.
     *
     * @param object $form Row returned by get_form().
     * @return array
     */

    private function form_field_labels($form)
    {
        $labels = GSCFFF_Fluentform_Connector_Utility::build_field_label_map(json_decode((string) $form->form_fields, true));
        unset($labels['Submission ID']);

        return array_values(array_unique($labels));
    }

    /** 
     * Sanitized string value of $source[$key], or '' when missing. 
     */

    private function clean_string($source, $key)
    {
        return isset($source[$key]) && is_scalar($source[$key]) ? sanitize_text_field((string) $source[$key]) : '';
    }

    /**
     *  Recursively sanitize the keys and string values of imported settings. 
     */

    private function clean_array($values)
    {
        $clean = array();
        foreach ($values as $key => $value) {
            $key = is_string($key) ? sanitize_text_field($key) : $key;
            if (is_array($value)) {
                $clean[$key] = $this->clean_array($value);
            } else {
                $clean[$key] = is_string($value) ? sanitize_text_field($value) : $value;
            }
        }
        return $clean;
    }
}
new GSCFFF_Feed_Import_Export();
