<?php
/**
 * Webhook feeds: storage, AJAX handlers (create, edit, test, enable / disable, delete)
 * and sending the Fluent Forms submission to the webhook URL.
 *
 * Webhook feeds are kept in one option. The free version allows one webhook feed.
 *
 * @since 1.1.5
 */

defined('ABSPATH') || exit;

/**
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
 */
// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonces are verified in the request guard methods below.

class GSCFFF_Webhook
{
    const FREE_FEED_LIMIT = 1;

    const OPTION = 'gscfff_webhooks';
    const NEXT_ID_OPTION = 'gscfff_webhook_next_id';

    private static $instance = null;

    /**
     * Retrieve the singleton instance of the class.
     * Create a new instance if one does not already exist and return the existing instance otherwise.
     */

    public static function instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        // Handle AJAX requests to save a new webhook.
        add_action('wp_ajax_gscfff_save_webhook', array($this, 'save_webhook'));

        // Handle AJAX requests to update an existing webhook.
        add_action('wp_ajax_gscfff_update_webhook', array($this, 'update_webhook'));

        // Handle AJAX requests to test webhook connectivity.
        add_action('wp_ajax_gscfff_test_webhook', array($this, 'test_webhook'));

        // Handle AJAX requests to enable or disable a webhook.
        add_action('wp_ajax_gscfff_toggle_webhook', array($this, 'toggle_webhook'));

        // Handle AJAX requests to delete an existing webhook.
        add_action('wp_ajax_gscfff_delete_webhook', array($this, 'delete_webhook'));

        // Send form submission data to the configured webhook.
        add_action('fluentform_submission_inserted', array($this, 'send_submission'), 110, 3);
    }

    /**
     * Retrieve all saved Fluent Forms feed configurations.
     * Return an empty array if the stored feed data is invalid.
     */

    public static function get_all()
    {
        $feeds = get_option(self::OPTION, array());
        return is_array($feeds) ? $feeds : array();
    }

    /**
     * Retrieve a specific feed configuration by its ID.
     * Return the feed data if found, otherwise return null.
     */

    public static function get($id)
    {
        $feeds = self::get_all();
        return isset($feeds[$id]) && is_array($feeds[$id]) ? $feeds[$id] : null;
    }

    /**
     * Save or update a feed configuration.
     * Store the feed data in the WordPress options table.
     */

    private static function save($feed)
    {
        $feeds = self::get_all();
        $feeds[$feed['id']] = $feed;
        update_option(self::OPTION, $feeds, false);
    }

    /**
     * Check whether a feed is enabled and has a valid URL.
     * Return true only when the feed is active and its URL is not empty.
     */

    public static function is_enabled($feed)
    {
        return '' !== trim((string) $feed['url']) && !empty($feed['enabled']);
    }

    /**
     * Retrieve all Fluent Forms from the database.
     * Return form IDs and titles ordered by the latest entries first.
     */

    public static function get_forms()
    {
        global $wpdb;
        return (array) $wpdb->get_results("SELECT id, title FROM {$wpdb->prefix}fluentform_forms ORDER BY id DESC");
    }

    /**
     * Retrieve the title of a specific Fluent Form.
     * Fetch the form title using its unique form ID.
     */

    public static function get_form_title($form_id)
    {
        global $wpdb;
        return (string) $wpdb->get_var(
            $wpdb->prepare("SELECT title FROM {$wpdb->prefix}fluentform_forms WHERE id = %d", $form_id)
        );
    }

    /**
     * Retrieve the field configuration of a specific Fluent Form.
     * Decode the stored form fields JSON and return the available fields.
     */

    private static function get_form_fields($form_id)
    {
        global $wpdb;

        $json = $wpdb->get_var(
            $wpdb->prepare("SELECT form_fields FROM {$wpdb->prefix}fluentform_forms WHERE id = %d", $form_id)
        );
        $config = json_decode((string) $json, true);

        return isset($config['fields']) && is_array($config['fields']) ? $config['fields'] : array();
    }

    /**
     * Every input of a form, keyed by id. Composite fields (name, address) are
     * offered one input at a time, with the id "field-name.input".
     *
     * @return array id => array('label' => string, 'options' => value => label)
     */

    private static function collect_inputs($fields)
    {
        $skip = array(
            'custom_html',
            'section_break',
            'form_step',
            'shortcode',
            'action_hook',
            'recaptcha',
            'hcaptcha',
            'turnstile',
            'button',
            'custom_submit_button',
            'save_progress_button',
            'input_password',
            'payment_method',
            'gdpr_agreement',
        );
        $out = array();

        foreach ($fields as $field) {
            $element = isset($field['element']) ? $field['element'] : '';

            /* Layout containers: the inputs sit inside their columns. */
            if (!empty($field['columns']) && is_array($field['columns'])) {
                foreach ($field['columns'] as $column) {
                    if (!empty($column['fields']) && is_array($column['fields'])) {
                        $out += self::collect_inputs($column['fields']);
                    }
                }
                continue;
            }

            $name = isset($field['attributes']['name']) ? (string) $field['attributes']['name'] : '';
            if ('' === $name || in_array($element, $skip, true)) {
                continue;
            }

            if (in_array($element, array('input_name', 'address'), true) && !empty($field['fields'])) {
                foreach ($field['fields'] as $sub_field) {
                    $sub = isset($sub_field['attributes']['name']) ? (string) $sub_field['attributes']['name'] : '';
                    if ('' === $sub || (isset($sub_field['settings']['visible']) && !$sub_field['settings']['visible'])) {
                        continue;
                    }
                    $out[$name . '.' . $sub] = array(
                        'label' => self::field_label($field, $name) . ' (' . self::field_label($sub_field, $sub) . ')',
                        'options' => self::field_options($sub_field),
                    );
                }
                continue;
            }

            $out[$name] = array(
                'label' => self::field_label($field, $name),
                'options' => self::field_options($field),
            );
        }

        return $out;
    }

    /**
     * Retrieve the display label of a Fluent Form field.
     * Check available field settings and return the field name as a fallback.
     */

    private static function field_label($field, $name)
    {
        foreach (array(array('settings', 'admin_field_label'), array('settings', 'label'), array('editor_options', 'title')) as $path) {
            if (!empty($field[$path[0]][$path[1]])) {
                return wp_strip_all_tags($field[$path[0]][$path[1]]);
            }
        }
        return $name;
    }

    /**
     * Retrieve available options for a Fluent Form field.
     * Extract option values and labels from the field configuration.
     */

    private static function field_options($field)
    {
        $options = array();

        if (!empty($field['settings']['advanced_options']) && is_array($field['settings']['advanced_options'])) {
            foreach ($field['settings']['advanced_options'] as $option) {
                if (isset($option['value'], $option['label'])) {
                    $options[(string) $option['value']] = $option['label'];
                }
            }
        } elseif (!empty($field['options']) && is_array($field['options'])) {
            $options = $field['options'];
        }

        return $options;
    }

    /**
     * Retrieve available field choices for a specific Fluent Form.
     * Collect field IDs and their corresponding display labels.
     */

    public static function get_form_field_choices($form_id)
    {
        return array_map(
            static function ($input) {
                return $input['label'];
            },
            self::collect_inputs(self::get_form_fields($form_id))
        );
    }

    /**
     * Generate default webhook field mappings for a Fluent Form.
     * Create unique webhook keys based on field labels and IDs.
     */

    public static function get_default_mapping($form_id)
    {
        $mapping = array();
        $keys = array();

        foreach (self::get_form_field_choices($form_id) as $id => $label) {
            $key = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $label), '_'));
            if ('' === $key) {
                $key = str_replace(array('.', '-'), '_', $id);
            }
            $base = $key;
            $n = 1;
            while (isset($keys[$key])) {
                $key = $base . '_' . str_replace(array('.', '-'), '_', $id) . ($n > 1 ? '_' . $n : '');
                $n++;
            }
            $keys[$key] = true;
            $mapping[] = array('field_id' => (string) $id, 'key' => $key);
        }

        return $mapping;
    }

    /**
     * Retrieve field and mapping data for a specific Fluent Form.
     * Return available fields along with their default webhook mappings.
     */

    public static function get_mapping_data($form_id)
    {
        $fields = array();
        foreach (self::get_form_field_choices($form_id) as $id => $label) {
            $fields[] = array('id' => (string) $id, 'label' => $label, 'group' => '');
        }
        return array('fields' => $fields, 'mapping' => self::get_default_mapping($form_id));
    }

    /**
     * Verify whether the current user has permission to manage webhooks.
     * Restrict webhook management operations to users with administrator capabilities.
     */

    private function check_permission()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('You do not have permission to manage webhooks.', 'gsheetconnector-for-fluentform')));
        }
    }

    /**
     * Retrieve and sanitize a text value from the POST request.
     * Return an empty string when the requested value is missing or invalid.
     */

    private function post_text($key)
    {
        return isset($_POST[$key]) && is_scalar($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
    }

    /**
     * Retrieve a webhook feed using its submitted ID.
     * Verify the AJAX nonce and user permissions before returning the feed.
     */

    private function get_listed_webhook()
    {
        check_ajax_referer('gscfff_webhook_list', 'security');
        $this->check_permission();

        $feed = self::get(absint($this->post_text('webhook_id')));
        if (!$feed) {
            wp_send_json_error(array('message' => __('Webhook feed not found.', 'gsheetconnector-for-fluentform')));
        }
        return $feed;
    }

    /**
     * Validate and prepare webhook feed data submitted through the editor.
     * Sanitize input values and validate webhook URL, format, and field mappings.
     */

    private function get_editor_data()
    {
        $webhook_id = absint($this->post_text('webhook_id'));
        if (!$webhook_id) {
            wp_send_json_error(array('message' => __('Invalid webhook ID.', 'gsheetconnector-for-fluentform')));
        }

        check_ajax_referer('gscfff_edit_webhook_' . $webhook_id, 'security');
        $this->check_permission();

        $feed = self::get($webhook_id);
        if (!$feed) {
            wp_send_json_error(array('message' => __('Webhook feed not found.', 'gsheetconnector-for-fluentform')));
        }

        $form_id = absint($this->post_text('form_id'));
        $form_id = $form_id ? $form_id : (int) $feed['form_id'];
        $available = self::get_form_field_choices($form_id);
        if (!$available) {
            wp_send_json_error(array('message' => __('The selected form could not be loaded.', 'gsheetconnector-for-fluentform')));
        }

        $name = $this->post_text('feed_name');
        $url = isset($_POST['webhook_url']) && is_scalar($_POST['webhook_url']) ? esc_url_raw(wp_unslash($_POST['webhook_url'])) : '';
        $format = sanitize_key($this->post_text('format'));
        $enabled = '1' === $this->post_text('enabled');
        $raw_mapping = isset($_POST['field_mapping']) && is_array($_POST['field_mapping'])
            ? wp_unslash($_POST['field_mapping']) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value is sanitized below.
            : array();

        if ('' === $name || '' === $url) {
            wp_send_json_error(array('message' => __('Webhook Feed name and URL are required.', 'gsheetconnector-for-fluentform')));
        }
        if ('https' !== wp_parse_url($url, PHP_URL_SCHEME) || !wp_http_validate_url($url)) {
            wp_send_json_error(array('message' => __('Enter a valid public HTTPS URL.', 'gsheetconnector-for-fluentform')));
        }
        if (!in_array($format, array('json', 'wordwrap'), true)) {
            wp_send_json_error(array('message' => __('Choose a supported webhook format.', 'gsheetconnector-for-fluentform')));
        }

        $mapping = array();
        $keys = array();
        $fields = array();
        foreach ($raw_mapping as $row) {
            if (!is_array($row)) {
                wp_send_json_error(array('message' => __('Invalid field mapping data.', 'gsheetconnector-for-fluentform')));
            }
            $field_id = isset($row['field_id']) && is_scalar($row['field_id']) ? sanitize_text_field((string) $row['field_id']) : '';
            $key = isset($row['key']) && is_scalar($row['key']) ? sanitize_text_field((string) $row['key']) : '';

            if ('' === $field_id && '' === $key) {
                continue;
            }
            if (!isset($available[$field_id]) || '' === $key) {
                wp_send_json_error(array('message' => __('Choose a form field and enter a webhook key for each mapping.', 'gsheetconnector-for-fluentform')));
            }
            if (isset($keys[strtolower($key)])) {
                wp_send_json_error(array('message' => __('Each webhook key must be unique.', 'gsheetconnector-for-fluentform')));
            }
            if (isset($fields[$field_id])) {
                wp_send_json_error(array('message' => __('Each form field can only be mapped once.', 'gsheetconnector-for-fluentform')));
            }
            $keys[strtolower($key)] = true;
            $fields[$field_id] = true;
            $mapping[] = array('field_id' => $field_id, 'key' => $key);
        }
        if (empty($mapping)) {
            wp_send_json_error(array('message' => __('Add at least one form field mapping.', 'gsheetconnector-for-fluentform')));
        }

        $feed = array_merge($feed, array(
            'name' => $name,
            'url' => $url,
            'format' => $format,
            'enabled' => $enabled ? 1 : 0,
            'form_id' => $form_id,
            'field_mapping' => $mapping,
        ));

        return array('feed' => $feed, 'fields' => $available);
    }

    /**
     * Create and save a new webhook feed configuration.
     * Validate the submitted form and enforce the free version webhook feed limit.
     */

    public function save_webhook()
    {
        check_ajax_referer('gscfff_webhook_create', 'security');
        $this->check_permission();

        $name = $this->post_text('webhook_name');
        $form_id = absint($this->post_text('form_id'));

        if ('' === $name || !$form_id) {
            wp_send_json_error(__('Please enter a Webhook name and select a Fluent Form.', 'gsheetconnector-for-fluentform'));
        }
        if (!self::get_form_field_choices($form_id)) {
            wp_send_json_error(__('The selected form does not exist or has no fields.', 'gsheetconnector-for-fluentform'));
        }

        $feeds = self::get_all();
        if (count($feeds) >= self::FREE_FEED_LIMIT) {
            wp_send_json_error(__('The free version supports only one webhook feed. Upgrade to the Pro version to create multiple webhook feeds.', 'gsheetconnector-for-fluentform'));
        }

        $id = max(1, absint(get_option(self::NEXT_ID_OPTION, 1)), $feeds ? max(array_map('intval', array_keys($feeds))) + 1 : 1);

        self::save(array(
            'id' => $id,
            'name' => $name,
            'form_id' => $form_id,
            'url' => '',
            'format' => 'json',
            'enabled' => 0,
            'field_mapping' => self::get_default_mapping($form_id),
            'created' => time(),
        ));
        update_option(self::NEXT_ID_OPTION, $id + 1, false);

        wp_send_json_success(array(
            'webhook_id' => $id,
            'message' => __('Webhook feed saved successfully.', 'gsheetconnector-for-fluentform'),
        ));
    }

    /**
     * Update an existing webhook feed configuration.
     * Validate the submitted editor data and save the updated feed settings.
     */

    public function update_webhook()
    {
        $data = $this->get_editor_data();
        self::save($data['feed']);
        wp_send_json_success(array('message' => __('Webhook Feed updated successfully.', 'gsheetconnector-for-fluentform')));
    }

    /**
     * Send sample form data to test the configured webhook endpoint.
     * Validate the webhook configuration and report the delivery result.
     */

    public function test_webhook()
    {
        $data = $this->get_editor_data();
        $feed = $data['feed'];

        if (empty($feed['enabled'])) {
            wp_send_json_error(array('message' => __('Turn on Enable Webhook Feed to send test data.', 'gsheetconnector-for-fluentform')));
        }

        $payload = array();
        foreach ($feed['field_mapping'] as $row) {
            $key = array_key_exists($row['key'], $payload) ? $row['key'] . '_' . $row['field_id'] : $row['key'];
            /* translators: %s: form field label. */
            $payload[$key] = sprintf(__('Sample value for %s', 'gsheetconnector-for-fluentform'), $data['fields'][$row['field_id']]);
        }

        $result = $this->send_webhook($feed['url'], $feed['format'], $payload, self::get_form_title($feed['form_id']));
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }

        wp_send_json_success(array('message' => __('Test data sent successfully.', 'gsheetconnector-for-fluentform')));
    }

    /**
     * Enable or disable an existing webhook feed.
     * Validate the webhook URL before enabling and save the updated status.
     */

    public function toggle_webhook()
    {
        $feed = $this->get_listed_webhook();

        $feed['enabled'] = '1' === $this->post_text('enabled') ? 1 : 0;
        if ($feed['enabled'] && '' === trim((string) $feed['url'])) {
            wp_send_json_error(array('message' => __('Set the webhook URL before enabling this webhook.', 'gsheetconnector-for-fluentform')));
        }

        self::save($feed);
        wp_send_json_success();
    }

    /**
     * Delete an existing webhook feed configuration.
     * Remove the selected feed from the saved webhook settings.
     */

    public function delete_webhook()
    {
        $feed = $this->get_listed_webhook();
        $feeds = self::get_all();
        unset($feeds[$feed['id']]);
        update_option(self::OPTION, $feeds, false);
        wp_send_json_success();
    }

    /**
     * Sends a new submission to every enabled webhook of the form.
     *
     * @param int    $entry_id  Submission ID.
     * @param array  $form_data Submitted data, keyed by field name.
     * @param object $form      Fluent Forms form.
     */

    public function send_submission($entry_id, $form_data, $form)
    {
        try {
            $form_id = isset($form->id) ? (int) $form->id : 0;
            $inputs = null;

            foreach (self::get_all() as $feed) {
                if ((int) $feed['form_id'] !== $form_id || !self::is_enabled($feed)) {
                    continue;
                }

                if (null === $inputs) {
                    $inputs = self::collect_inputs(self::get_form_fields($form_id));
                }
                $mapping = !empty($feed['field_mapping']) ? $feed['field_mapping'] : self::get_default_mapping($form_id);
                $payload = $this->build_payload($mapping, (array) $form_data, $inputs);

                $result = $this->send_webhook($feed['url'], $feed['format'], $payload, self::get_form_title($form_id));
                if (is_wp_error($result)) {
                    GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log('Webhook failed (Entry ID: ' . (int) $entry_id . '): ' . $result->get_error_message());
                }
            }
        } catch (Exception $e) {
            GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log('Webhook error: ' . $e->getMessage());
        }
    }

    /**
     * Build the webhook payload using the configured field mappings.
     * Extract submitted form values, resolve field options, and generate unique payload keys.
     */

    private function build_payload($mapping, $form_data, $inputs)
    {
        $payload = array();
        foreach ($mapping as $row) {
            $parts = explode('.', $row['field_id'], 2);
            $name = $parts[0];

            if (!isset($form_data[$name])) {
                continue;
            }

            $value = $form_data[$name];
            if (isset($parts[1])) {
                $value = is_array($value) && isset($value[$parts[1]]) ? $value[$parts[1]] : '';
            }

            $options = isset($inputs[$row['field_id']]['options']) ? $inputs[$row['field_id']]['options'] : array();

            $key = array_key_exists($row['key'], $payload) ? $row['key'] . '_' . $row['field_id'] : $row['key'];
            $payload[$key] = $this->resolve_value($value, $options);
        }

        return $payload;
    }

    /**
     * Convert submitted form values into readable text.
     * Resolve option values into their corresponding labels and combine multiple values into a string.
     */

    private function resolve_value($value, $options)
    {
        $flat = array();
        $items = (array) $value;

        array_walk_recursive($items, static function ($v) use (&$flat, $options) {
            if (is_scalar($v) && '' !== (string) $v) {
                $flat[] = isset($options[(string) $v]) ? (string) $options[(string) $v] : (string) $v;
            }
        });

        return implode(', ', $flat);
    }

    /**
     * Sends the data to a webhook. Used for submissions and for "Send Test Data".
     *
     * @return true|WP_Error
     */

    public function send_webhook($url, $format, $body, $form_title = '')
    {
        if (0 === strpos($url, 'https://hooks.slack.com/services/')) {
            $text = 'New submission: ' . $form_title . "\n" . $this->build_wordwrap_body($body);
            $body = array('text' => str_replace(array('&', '<', '>'), array('&amp;', '&lt;', '&gt;'), $text));
            $format = 'json';
        }

        $is_wordwrap = 'wordwrap' === $format;

        $response = wp_safe_remote_post(
            $url,
            array(
                'headers' => array('Content-Type' => $is_wordwrap ? 'text/plain; charset=utf-8' : 'application/json; charset=utf-8'),
                'body' => $is_wordwrap ? $this->build_wordwrap_body($body) : wp_json_encode($body),
                'timeout' => 15,
            )
        );

        if (is_wp_error($response)) {
            return $response;
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        if ($code < 200 || $code >= 300) {
            /* translators: %d: HTTP status code. */
            return new WP_Error('webhook_http_error', sprintf(__('The webhook URL returned HTTP status %d.', 'gsheetconnector-for-fluentform'), $code));
        }

        return true;
    }

    /**
     * Format webhook payload data into a readable text body.
     * Convert complex values to JSON and arrange each key-value pair on a separate line.
     */

    private function build_wordwrap_body($body)
    {
        $lines = array();
        foreach ($body as $key => $value) {
            if (is_array($value) || is_object($value)) {
                $value = wp_json_encode($value);
            }
            $lines[] = $key . ': ' . (string) $value;
        }
        return implode("\n", $lines);
    }
}
