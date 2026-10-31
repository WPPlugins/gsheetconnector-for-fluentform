<?php

/*
 * Utilities class for Google Sheet Connector
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 *  Utilities class - singleton class
 *
 * @since 1.0.0
 */

class GSCFFF_Fluentform_Connector_Utility
{
    /**
     * Private constructor to prevent direct instantiation of the class.
     *
     * Ensures the class follows the singleton pattern or controlled instantiation.
     *
     * @access private
     * @since 1.0.0 Initial version
     */

    private function __construct()
    {
        // Do Nothing
    }

    /**
     * Add Sub Menu in Formidable Forms
     *
     * @return singleton instance of GSCFFF_Fluentform_Connector_Utility
     */

    public static function instance()
    {
        static $instance = null;
        if (is_null($instance)) {
            $instance = new GSCFFF_Fluentform_Connector_Utility();
        }
        return $instance;
    }

    /**
     * Prints message (string or array) in the debug.log file
     *
     * @param mixed $message
     */

    public function logger($message)
    {
        if (WP_DEBUG === true) {

            if (is_array($message) || is_object($message)) {
                $message = wp_json_encode($message); // safer than print_r
            }

            // Use your custom logger instead of error_log
            if (class_exists('GSCFFF_Fluentform_Connector_Utility')) {
                GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log($message);
            }
        }
    }



    /**
     * Display error or success message in the admin section
     *
     * @param array $data containing type and message
     * @return string with html containing the error message
     *
     * @since 1.0.0 initial version
     */

    public function admin_notice($data = array())
    {
        // extract message and type from the $data array
        $message = isset($data['message']) ? $data['message'] : '';
        $message_type = isset($data['type']) ? $data['type'] : '';
        switch ($message_type) {
            case 'error':
                $admin_notice = '<div id="message" class="error notice is-dismissible">';
                break;
            case 'update':
                $admin_notice = '<div id="message" class="updated notice is-dismissible">';
                break;
            case 'update-nag':
                $admin_notice = '<div id="message" class="update-nag">';
                break;
            case 'auth-expired-notice':
                $admin_notice = '<div id="message" class="error notice gscfff-auth-expired-adds is-dismissible">';
                break;
            case 'upgrade':
                $admin_notice = '<div id="message" class="error notice gsc-upgrade is-dismissible">';
                break;
            default:
                $message = __('There\'s something wrong with your code...', 'gsheetconnector-for-fluentform');
                $admin_notice = "<div id=\"message\" class=\"error\">\n";
                break;
        }
        $admin_notice .= "    <p>" . esc_html($message) . "</p>\n";
        $admin_notice .= "</div>\n";
        return $admin_notice;
    }

    /**
     * Get the current logged-in user's role.
     *
     * - Iterates through all available roles.
     * - Returns the first role that the current user has capability for.
     *
     * @access public
     * @return string|null Role slug of the current user or null if none found.
     * @since 1.0.0 Initial version
     */

    public function get_current_user_role()
    {
        // P8: memoize per user for the request so we don't re-scan every role on
        // each call (e.g. repeated menu/permission checks in one render).
        static $role_cache = array();

        $user_id = get_current_user_id();
        if (array_key_exists($user_id, $role_cache)) {
            return $role_cache[$user_id];
        }

        $found = null;
        global $wp_roles;
        if (isset($wp_roles->role_names) && is_array($wp_roles->role_names)) {
            foreach ($wp_roles->role_names as $role => $name) {
                if (current_user_can($role)) {
                    $found = $role;
                    break;
                }
            }
        }

        $role_cache[$user_id] = $found;
        return $found;
    }

    /**
     * Save API credentials from remote server.
     *
     * - Creates a secure nonce and prepares API request params.
     * - Makes a GET request to remote API endpoint.
     * - On success, decodes the response and saves credentials to DB.
     * - Supports both single site and multisite WordPress.
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    public function save_api_credentials()
    {
        // Create a nonce
        $nonce = wp_create_nonce('gscfff_fluentform_free_api_creds');

        // Prepare parameters for the API call
        $params = array(
            'action' => 'get_data',
            'nonce' => $nonce,
            'plugin' => 'CF7GSC',
            'method' => 'get',
        );

        // Add nonce and any other security parameters to the API request
        $api_url = add_query_arg($params, GSCFFF_FLUENTFORM_CONNECTOR_API_URL);

        // Make the API call using wp_remote_get
        $response = wp_remote_get($api_url);

        // Check for errors
        if (is_wp_error($response)) {
            // Handle error
            self::gscfff_debug_log(__METHOD__ . ' Error: ' . $response->get_error_message());
        } else {
            // API call was successful, process the data
            $response = wp_remote_retrieve_body($response);


            $decoded_response = json_decode($response);

            if (isset($decoded_response->api_creds) && (!empty($decoded_response->api_creds))) {

                $api_creds = GSCFFF_Credential_Crypto::encrypt_array(wp_parse_args($decoded_response->api_creds));
                if (is_multisite()) {
                    // If it's a multisite, update the site option (network-wide)
                    update_site_option('gscfff_fluentform_free_api_creds', $api_creds);
                } else {
                    // If it's not a multisite, update the regular option
                    update_option('gscfff_fluentform_free_api_creds', $api_creds);
                }
            }
        }
    }


    /**
     * Live email option => option keeping the last connected email, which
     * survives disconnects so the user knows which account to sign in with.
     *
     * @since 1.1.3
     */
    const LAST_EMAIL_OPTIONS = array(
        'gscfff_fluentform_email_account' => 'gscfff_free_last_connected_email',
    );

    /**
     * Hooks the live email option so its value is kept before it is cleared.
     *
     * @since 1.1.3
     * @return void
     */
    public static function register_last_email_hooks()
    {
        foreach (array_keys(self::LAST_EMAIL_OPTIONS) as $option_name) {
            add_filter('pre_update_option_' . $option_name, array(__CLASS__, 'keep_email_on_update'), 10, 3);
        }

        add_action('delete_option', array(__CLASS__, 'keep_email_on_delete'));
    }

    /**
     * @since 1.1.3
     * @param mixed  $value       New value.
     * @param mixed  $old_value   Current value.
     * @param string $option_name Option name.
     * @return mixed Unchanged new value.
     */
    public static function keep_email_on_update($value, $old_value, $option_name)
    {
        self::remember_connected_email($option_name, is_string($value) && '' !== trim($value) ? $value : $old_value);

        return $value;
    }

    /**
     * @since 1.1.3
     * @param string $option_name Option about to be deleted.
     * @return void
     */
    public static function keep_email_on_delete($option_name)
    {
        if (isset(self::LAST_EMAIL_OPTIONS[$option_name])) {
            self::remember_connected_email($option_name, get_option($option_name));
        }
    }

    /**
     * @since 1.1.3
     * @param string $option_name Live email option name.
     * @param mixed  $email       Email address.
     * @return void
     */
    private static function remember_connected_email($option_name, $email)
    {
        $email = is_string($email) ? sanitize_email($email) : '';

        if ('' === $email || !isset(self::LAST_EMAIL_OPTIONS[$option_name])) {
            return;
        }

        $last_option = self::LAST_EMAIL_OPTIONS[$option_name];

        if (get_option($last_option) !== $email) {
            update_option($last_option, $email, false);
        }
    }

    /**
     * Email of the Google account connected (or last connected).
     *
     * @since 1.1.3
     * @return string Email, or an empty string when none is known.
     */
    public static function gscfff_get_connected_email()
    {
        $email = trim((string) get_option('gscfff_fluentform_email_account', ''));

        // Fall back to the account last connected, which survives disconnects.
        if ('' === $email) {
            $email = trim((string) get_option(self::LAST_EMAIL_OPTIONS['gscfff_fluentform_email_account'], ''));
        }

        return $email;
    }

    /**
     * Prints a line naming the connected Google account, if one is known.
     *
     * @since 1.1.3
     *
     * @param string $message Translated message with one %s for the email.
     * @param string $class   Extra CSS classes.
     * @return void
     */
    public static function gscfff_render_connected_email($message, $class = '')
    {
        $email = self::gscfff_get_connected_email();

        if ('' === $email) {
            return;
        }

        printf(
            '<p class="gscfff-connected-email %1$s">%2$s</p>',
            esc_attr($class),
            wp_kses(sprintf($message, '<strong>' . esc_html($email) . '</strong>'), array('strong' => array()))
        );
    }
    public static function gscfff_debug_log($error)
    {

        // DATABASE LOG
        if (class_exists('gsff_error_logs')) {
            gsff_error_logs::log_from_debug($error);
        }
    }

    /**
     * Build a machine-name => human-label map from a Fluent Forms field config.
     *
     * Handles direct fields, composite sub-fields, and fields nested inside
     * container columns. Centralizing this avoids duplicating the traversal
     * logic across the submission sync and the feed editor.
     *
     * @since 1.1.1
     * @param array $form_config Decoded `form_fields` config (with a 'fields' key).
     * @return array Map of field name => label (always includes 'Submission ID').
     */
    public static function build_field_label_map($form_config)
    {
        $field_labels = array('Submission ID' => 'Submission ID');

        if (empty($form_config['fields']) || !is_array($form_config['fields'])) {
            return $field_labels;
        }

        foreach ($form_config['fields'] as $field) {
            self::extract_field_label($field, $field_labels);

            // Composite sub-fields (e.g. name / address).
            if (!empty($field['fields']) && is_array($field['fields'])) {
                foreach ($field['fields'] as $sub_field) {
                    self::extract_field_label($sub_field, $field_labels);
                }
            }

            // Fields nested inside container columns.
            if (!empty($field['columns']) && is_array($field['columns'])) {
                foreach ($field['columns'] as $column) {
                    if (!empty($column['fields']) && is_array($column['fields'])) {
                        foreach ($column['fields'] as $col_field) {
                            self::extract_field_label($col_field, $field_labels);
                        }
                    }
                }
            }
        }

        return $field_labels;
    }

    /**
     * Resolve and store a single field's label into the provided map.
     *
     * Label priority: admin_field_label > label > editor title > machine name.
     *
     * @since 1.1.1
     * @param array $field  A single Fluent Forms field definition.
     * @param array $labels Label map passed by reference.
     * @return void
     */
    private static function extract_field_label($field, &$labels)
    {
        $name = isset($field['attributes']['name']) ? $field['attributes']['name'] : '';
        if (!$name) {
            return;
        }

        $admin_label = isset($field['settings']['admin_field_label']) ? $field['settings']['admin_field_label'] : '';
        $label       = isset($field['settings']['label']) ? $field['settings']['label'] : '';
        $title       = isset($field['editor_options']['title']) ? $field['editor_options']['title'] : '';

        $labels[$name] = $admin_label ?: ($label ?: ($title ?: $name));
    }

    /**
     * Decode a stored feed `sheet_details` value into an array.
     *
     * New values are stored as JSON. For backward compatibility, legacy
     * PHP-serialized values are still read, but with object instantiation
     * disabled (`allowed_classes => false`) to remove any object-injection
     * risk. Anything unrecognized decodes to an empty array.
     *
     * @since 1.1.2
     * @param mixed $raw Stored value (JSON string, legacy serialized string, or array).
     * @return array Decoded details.
     */
    public static function decode_sheet_details($raw)
    {
        if (is_array($raw)) {
            return $raw;
        }

        if (!is_string($raw) || '' === $raw) {
            return array();
        }

        // Preferred (new) format: JSON.
        $json = json_decode($raw, true);
        if (is_array($json)) {
            return $json;
        }

        // Legacy format: PHP-serialized (read-only). Never instantiate objects.
        if (function_exists('is_serialized') && is_serialized($raw)) {
            $data = @unserialize($raw, array('allowed_classes' => false));
            return is_array($data) ? $data : array();
        }

        return array();
    }

    /**
     * Encode feed `sheet_details` for storage as JSON.
     *
     * @since 1.1.2
     * @param array $data Details to store.
     * @return string JSON string ('[]'/'{}' safe default on bad input).
     */
    public static function encode_sheet_details($data)
    {
        return wp_json_encode(is_array($data) ? $data : array());
    }
    /**
     * Get all editable system roles.
     *
     * - Returns an array of role slugs and their display names.
     *
     * @return array List of editable roles
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    public function get_system_roles()
    {
        $participating_roles = array();
        $editable_roles = get_editable_roles();
        foreach ($editable_roles as $role => $details) {
            $participating_roles[$role] = $details['name'];
        }
        return $participating_roles;
    }

    /**
     * Render a list of role-based checkboxes for access control settings.
     *
     * - Administrator role is shown as always checked and disabled.
     * - Other roles are listed with checkboxes and pre-selected if in $selected_roles.
     *
     * @param string $setting_name   Name attribute for checkboxes.
     * @param array  $selected_roles Array of selected role slugs.
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    public function gscfff_fluentform_checkbox_roles_multi($setting_name, $selected_roles)
    {
        $selected_row = '';
        $checked = '';
        $roles = array();
        $system_roles = $this->get_system_roles();

        if (!empty($selected_roles)) {
            foreach ($selected_roles as $role => $display_name) {
                array_push($roles, $role);
            }
        }

        // Whitelist: only these roles will be displayed, in this order
        $allowed_roles = array(
            'editor'      => __('Editor', 'gsheetconnector-for-fluentform'),
            'author'      => __('Author', 'gsheetconnector-for-fluentform'),
            'contributor' => __('Contributor', 'gsheetconnector-for-fluentform'),
        );

        $selected_row = '';
        $selected_row .= "<div class='gsc-access-wrapper mt-30'>";
        $selected_row .= "<div class='gsc-access-box bg-white pt-15 pb-15 pl-15 pr-15'> 
    <div class='para-heading fw-600 mb-20'>" . esc_html__('Allowed Roles', 'gsheetconnector-for-fluentform') . "</div>";

        // Administrator - always checked, disabled
        $selected_row .= "<div class='gsc-role-card mb-10'>
    <div class='custom-check d-flex justify-between alien-center'>
    <label class='role-label gsc-switch'> ";
        $selected_row .= __("Administrator", 'gsheetconnector-for-fluentform');
        $selected_row .= "</label>";
        $selected_row .= "<input type='checkbox' class='check-toggle' disabled='disabled' checked='checked'/><label class='button-toggle'></label>";
        $selected_row .= "</div>";
        $selected_row .= "</div>";

        // Only loop through whitelisted roles, and only if they actually exist in the system
        foreach ($allowed_roles as $role => $display_name) {

            // Make sure the role actually exists on this site
            if (!array_key_exists($role, $system_roles)) {
                continue;
            }

            if (!empty($roles) && in_array($role, $roles, true)) {
                $checked = " checked='checked'";
            } else {
                $checked = '';
            }

            $selected_row .= "<div class='gsc-role-card mb-10'><div class='custom-check d-flex justify-between alien-center'><label class='role-label gsc-switch'>";
            $selected_row .= esc_html($display_name);
            $selected_row .= "</label><input type='checkbox' class='check-toggle'
    name='" . esc_attr($setting_name) . "[]'
    value='" . esc_attr($role) . "'" . $checked . " />";
            $selected_row .= "<label class='button-toggle'></label>";
            $selected_row .= "</div></div>";
        }

        $selected_row .= "";

        echo wp_kses($selected_row, array(
            'div' => array('class' => array()),
            'label' => array('class' => array(), 'for' => array()),
            'input' => array(
                'type' => array(),
                'class' => array(),
                'name' => array(),
                'value' => array(),
                'checked' => array(),
                'disabled' => array()
            ),
            'span' => array('class' => array())
        ));
    }
}
