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
        if (defined('WP_DEBUG') && WP_DEBUG === true) {
            if (is_array($message) || is_object($message)) {
                GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log($message->getMessage());
            } else {
                GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log($message->getMessage());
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
        $admin_notice .= "    <p>" . esc_html($message, 'gsheetconnector-for-fluentform') . "</p>\n";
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
        global $wp_roles;
        foreach ($wp_roles->role_names as $role => $name):
            if (current_user_can($role)) {
                return $role;
            }
        endforeach;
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

                $api_creds = wp_parse_args($decoded_response->api_creds);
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
     * Write debug logs for FluentForm Google Sheet Connector.
     *
     * - Initializes WP Filesystem if not already.
     * - Creates `logs` directory if missing.
     * - Deletes default log file (`log.txt`) if it exists.
     * - Appends error to existing unique log file, or creates a new one.
     * - Supports logging arrays and plain strings.
     *
     * @param mixed $error Error data to log (string or array).
     *
     * @access public
     * @since 1.0.0 Initial version
     */

    // public static function gscfff_debug_log($error)
    // {
    //     if (!function_exists('WP_Filesystem')) {
    //         require_once ABSPATH . 'wp-admin/includes/file.php';
    //     }
    //     global $wp_filesystem;
    //     if (!WP_Filesystem()) {
    //         return;
    //     }
    //     $upload_dir = wp_upload_dir();
    //     $log_dir = trailingslashit($upload_dir['basedir']) . 'gsc-fluent-logs/';
    //     $log_file = get_option('gscfff_debug_log_file');
    //     $timestamp = gmdate('Y-m-d H:i:s') . "\t PHP " . phpversion() . "\t";
    //     try {
    //         if (!$wp_filesystem->is_dir($log_dir)) {
    //             $wp_filesystem->mkdir($log_dir, FS_CHMOD_DIR);
    //         }
    //         // Protect directory with .htaccess
    //         $wp_filesystem->put_contents($log_dir . '.htaccess', "Deny from all\n", FS_CHMOD_FILE);
    //         $old_file = $log_dir . 'log.txt';
    //         if ($wp_filesystem->exists($old_file)) {
    //             $wp_filesystem->delete($old_file);
    //         }
    //         $log_message = is_array($error) || is_object($error)
    //             ? $timestamp . wp_json_encode($error) . "\r\n"
    //             : $timestamp . $error . "\r\n";
    //         if (!empty($log_file) && $wp_filesystem->exists($log_file)) {
    //             $existing = $wp_filesystem->get_contents($log_file);
    //             $wp_filesystem->put_contents($log_file, $existing . $log_message, FS_CHMOD_FILE);
    //         } else {
    //             $new_log_file = $log_dir . 'log-' . uniqid() . '.txt';
    //             $log_content = "Log created at " . gmdate('Y-m-d H:i:s') . "\r\n" . $log_message;
    //             if ($wp_filesystem->put_contents($new_log_file, $log_content, FS_CHMOD_FILE)) {
    //                 update_option('gscfff_debug_log_file', $new_log_file);
    //             }
    //         }
    //     } catch (Exception $e) {
    //         GSCFFF_Fluentform_Connector_Utility::gscfff_debug_log(" Exception in gscfff_debug_log: " . $e);
    //     }
    // }
    public static function gscfff_debug_log($error)
    {
        // ===============================
        // FILE LOG (ORIGINAL CODE)
        // ===============================
        if (!function_exists('WP_Filesystem')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        global $wp_filesystem;
        if (!WP_Filesystem()) {
            return;
        }

        $upload_dir = wp_upload_dir();
        $log_dir = trailingslashit($upload_dir['basedir']) . 'gsc-fluent-logs/';
        $log_file = get_option('gscfff_debug_log_file');
        $timestamp = gmdate('Y-m-d H:i:s') . "\t PHP " . phpversion() . "\t";


        try {
            if (!$wp_filesystem->is_dir($log_dir)) {
                $wp_filesystem->mkdir($log_dir, FS_CHMOD_DIR);
            }

            $wp_filesystem->put_contents(
                $log_dir . '.htaccess',
                "Deny from all\n",
                FS_CHMOD_FILE
            );

            $old_file = $log_dir . 'log.txt';
            if ($wp_filesystem->exists($old_file)) {
                $wp_filesystem->delete($old_file);
            }

            $log_message = (is_array($error) || is_object($error))
                ? $timestamp . wp_json_encode($error) . "\r\n"
                : $timestamp . (string) $error . "\r\n";

            if (!empty($log_file) && $wp_filesystem->exists($log_file)) {
                $existing = $wp_filesystem->get_contents($log_file);
                $wp_filesystem->put_contents(
                    $log_file,
                    $existing . $log_message,
                    FS_CHMOD_FILE
                );
            } else {
                $new_log_file = $log_dir . 'log-' . uniqid() . '.txt';
                $log_content  = "Log created at " . gmdate('Y-m-d H:i:s') . "\r\n" . $log_message;

                if ($wp_filesystem->put_contents($new_log_file, $log_content, FS_CHMOD_FILE)) {
                    update_option('gscfff_debug_log_file', $new_log_file);
                }
            }
        } catch (Exception $e) {
            error_log('Exception in gscfff_debug_log: ' . $e->getMessage());
        }

        // ===============================
        // 🔥 DATABASE LOG (ADD ONLY THIS)
        // ===============================
        if (class_exists('gsff_error_logs')) {
            gsff_error_logs::log_from_debug($error);
        }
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

        $selected_row = '';
        $selected_row  .= "<div class='gsc-access-wrapper mt-30'>";
        $selected_row .= "<div class='gsc-access-box bg-white pt-15 pb-15 pl-15 pr-15'> 
        <div class='para-heading fw-600 mb-20'>" . esc_html__('Allowed Roles', 'gsheetconnector-for-fluentform') . "</div>";


        $selected_row .= "<div class='gsc-role-card mb-10'>
        <div class='custom-check d-flex justify-between alien-center'>
        <label class='role-label gsc-switch'> ";
        $selected_row .= __("Administrator", 'gsheetconnector-for-fluentform');
        $selected_row .= "</label>";
        $selected_row .= "<input type='checkbox' class='check-toggle' disabled='disabled' checked='checked'/><label class='button-toggle'></label>";
        $selected_row .= "</div>";
        $selected_row .= "</div>";
        foreach ($system_roles as $role => $display_name) {
            if ($role === "administrator") {
                continue;
            }
            if (!empty($roles) && is_array($roles) && in_array(esc_attr($role), $roles)) { // preselect specified role
                $checked = " checked='checked'";
            } else {
                $checked = '';
            }

            $selected_row .= "<div class='gsc-role-card mb-10'><div class='custom-check d-flex justify-between alien-center'><label class='role-label gsc-switch'>";
            $selected_row .= esc_html($display_name, 'gsheetconnector-for-fluentform');
            $selected_row .= "</label><input type='checkbox' class=''check-toggle'
            name='" . esc_attr($setting_name) . "[]' value='" . esc_attr($role) . "'" . $checked . "/>";
            $selected_row .= "<label class='button-toggle'></label>";
            $selected_row .= "</div></div>";
        }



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
