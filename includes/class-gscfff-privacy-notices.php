<?php

/**
 * GDPR & Privacy Policy notices for Fluent Forms.
 *
 * The admin tab ("GDPR & Privacy Policy") saves the notice settings; on the front
 * end the GDPR notice and optional "Powered by" credit are printed below every
 * Fluent form, and the Privacy Policy notice is added to the site's designated
 * Privacy Policy page.
 *
 * Option and AJAX names carry a "free" marker so they cannot collide with the
 * Pro add-on, which uses the same "gscfff_" prefix.
 *
 * @since 1.1.3
 */

if (!defined('ABSPATH')) {
    exit();
}

class GSCFFF_Privacy_Notices
{
    const OPTION = 'gscfff_free_privacy_settings';

    private static $rendered = array();

    public function __construct()
    {
        // Handle AJAX requests to save privacy settings.
        add_action('wp_ajax_gscfff_free_save_privacy_setting', array($this, 'save_settings'));

        // Handle AJAX requests to preview the Fluent Form.
        add_action('wp_ajax_gscfff_free_preview_form', array($this, 'preview_form'));

        // Register and enqueue frontend styles.
        add_action('wp_enqueue_scripts', array($this, 'register_frontend_style'));

        // Append privacy notices after the Fluent Form is rendered.
        add_action('fluentform/after_form_render', array($this, 'append_frontend_notices'), 10, 1);

        // Fallback for the Privacy Policy page when it has no Fluent form of its own.
        add_filter('the_content', array($this, 'append_page_notice_fallback'), 20);
    }

    /**
     * Register the plugin's frontend stylesheet.
     * Define the CSS file path and plugin version for frontend style management.
     */

    public function register_frontend_style()
    {
        wp_register_style(
            'gscfff-frontend',
            GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/css/gscfff-frontend.css',
            array(),
            GSCFFF_FLUENTFORM_CONNECTOR_VERSION
        );
    }

    /**
     * Print the notices below a rendered Fluent form.
     *
     * @param object $form Fluent form object.
     */

    public function append_frontend_notices($form)
    {
        wp_enqueue_style('gscfff-frontend');

        $settings = $this->get_notice_settings();

        $privacy = $this->build_notice_markup($settings['privacy'], 'gscfff-frontend-privacy-notice', 'privacy');
        $gdpr = $this->build_notice_markup($settings['gdpr'], 'gscfff-frontend-gdpr-notice', 'gdpr');
        echo $privacy . $gdpr . $this->get_branding_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /**
     * Append the privacy notice to pages when no Fluent Form has rendered it.
     * Check page context and existing notices before generating and appending the notice markup.
     */

    public function append_page_notice_fallback($content)
    {
        if (!is_page() || !in_the_loop() || !is_main_query()) {
            return $content;
        }
        if (!empty(self::$rendered['privacy'])) {
            return $content;
        }

        $settings = $this->get_notice_settings();
        $notice = $this->build_notice_markup($settings['privacy'], 'gscfff-frontend-privacy-notice', 'privacy');

        return $notice ? $content . $notice : $content;
    }

    /**
     * Generate the GSheetConnector branding HTML.
     * Check branding settings and return the formatted attribution link when enabled and visible.
     */

    public function get_branding_html()
    {
        $all = get_option(self::OPTION, array());
        $branding = wp_parse_args(
            isset($all['branding']) && is_array($all['branding']) ? $all['branding'] : array(),
            array('enabled' => 0, 'display' => 'visible', 'nofollow' => 1)
        );

        if (empty($branding['enabled']) || 'visible' !== $branding['display']) {
            return '';
        }

        $rel = !empty($branding['nofollow']) ? 'nofollow' : '';

        return '<p class="gscfff-branding">'
            . esc_html__('Powered by', 'gsheetconnector-for-fluentform') . ' '
            . '<a href="' . esc_url('https://www.gsheetconnector.com/') . '" target="_blank" rel="' . esc_attr($rel) . '">GSheetConnector</a>'
            . '</p>';
    }

    /**
     * Return the default Privacy Policy notice text.
     *
     * @return string
     */

    public function default_privacy_text()
    {
        $google_link = '<a href="' . esc_url('https://policies.google.com/privacy') . '" target="_blank" rel="noopener noreferrer">'
            . esc_html__('Privacy Policy', 'gsheetconnector-for-fluentform') . '</a>';

        $gsc_link = '<a href="' . esc_url('https://www.gsheetconnector.com/privacy-policy') . '" target="_blank" rel="noopener noreferrer">'
            . esc_html__('GSheetConnector Privacy Policy', 'gsheetconnector-for-fluentform') . '</a>';

        $html = '<p><strong>' . esc_html__('Contact Form Submissions and Google Sheets Integration', 'gsheetconnector-for-fluentform') . '</strong></p>';
        $html .= '<p>' . esc_html__('When you submit an inquiry through our website\'s contact forms, we collect the personal information you provide, such as your name, email address, phone number, and message details, for the purpose of processing your submission, responding to your inquiry, and providing relevant support.', 'gsheetconnector-for-fluentform') . '</p>';

        $html .= '<p><strong>' . esc_html__('Use of Third-Party Services', 'gsheetconnector-for-fluentform') . '</strong></p>';
        $html .= '<p>' . esc_html__('To manage and process form submissions, we may use the following third-party services:', 'gsheetconnector-for-fluentform') . '</p>';
        $html .= '<ul>';
        $html .= '<li><strong>' . esc_html__('Google Sheets (Google LLC):', 'gsheetconnector-for-fluentform') . '</strong> '
            . esc_html__('When a form is connected to Google Sheets, the submitted information may be transmitted to and stored in the connected Google spreadsheet. This allows us to organize submissions, manage inquiries, and follow up on requests. Google\'s handling of personal information is described in its', 'gsheetconnector-for-fluentform')
            . ' ' . $google_link . '.</li>';
        $html .= '<li><strong>' . esc_html__('GSheetConnector:', 'gsheetconnector-for-fluentform') . '</strong> '
            . esc_html__('We use GSheetConnector to integrate supported website forms with Google Sheets. The integration facilitates the transfer of form submission data between the website and the connected Google services. For more information about GSheetConnector\'s data handling practices, please review the', 'gsheetconnector-for-fluentform')
            . ' ' . $gsc_link . '.</li>';
        $html .= '</ul>';

        $html .= '<p><strong>' . esc_html__('Data Sharing and Retention', 'gsheetconnector-for-fluentform') . '</strong></p>';
        $html .= '<p>' . esc_html__('We do not sell personal information collected through our contact forms. Access to submitted information is limited to authorized personnel and service providers as necessary for the purposes described in this policy.', 'gsheetconnector-for-fluentform') . '</p>';
        $html .= '<p>' . esc_html__('We retain personal information only for as long as reasonably necessary to fulfill the purpose for which it was collected, provide support, maintain relevant records, or comply with applicable legal obligations. When the information is no longer required, we take appropriate steps to delete it, subject to applicable retention requirements.', 'gsheetconnector-for-fluentform') . '</p>';

        $html .= '<p><strong>' . esc_html__('Your Privacy Rights', 'gsheetconnector-for-fluentform') . '</strong></p>';
        $html .= '<p>' . esc_html__('Depending on your location and applicable data protection laws, you may have the right to request access to, correction of, or deletion of your personal information, or to object to or restrict certain processing activities. To exercise applicable rights or ask questions about how your information is handled, please contact us using the contact details provided on this website.', 'gsheetconnector-for-fluentform') . '</p>';

        return $html;
    }

    /**
     * Return the default GDPR notice text.
     *
     * @return string
     */

    public function default_gdpr_text()
    {
        return '<span>' . esc_html__('Your form submission will be securely sent to and stored in Google Sheets to help us process your request and respond to your inquiry.', 'gsheetconnector-for-fluentform') . '</span>';
    }

    /**
     * Generate the privacy or GDPR notice HTML markup.
     * Validate notice settings, apply default text when needed, and return sanitized notice content.
     */

    private function build_notice_markup($settings, $css_class, $type)
    {
        if (empty($settings['enabled']) || 1 !== (int) $settings['enabled']) {
            return '';
        }

        if ('privacy' === $type) {
            if (is_admin() || !function_exists('is_privacy_policy') || !is_privacy_policy()) {
                return '';
            }
        }

        $text = (string) ($settings['text'] ?? '');
        if ('' === trim(wp_strip_all_tags($text))) {
            $text = 'privacy' === $type ? $this->default_privacy_text() : $this->default_gdpr_text();
        }
        if ('' === trim(wp_strip_all_tags($text))) {
            return '';
        }

        self::$rendered[$type] = true;

        return sprintf('<div class="%s">%s</div>', esc_attr($css_class), wp_kses_post($text));
    }

    /**
     * Retrieve privacy and GDPR notice settings.
     * Merge saved options with default values to ensure all required settings are available.
     */

    private function get_notice_settings()
    {
        $settings = get_option(self::OPTION, array());
        $defaults = array('enabled' => 0, 'text' => '', 'page_id' => 0);

        return array(
            'privacy' => wp_parse_args($settings['privacy'] ?? array(), $defaults),
            'gdpr' => wp_parse_args($settings['gdpr'] ?? array(), $defaults),
        );
    }

    /**
     * AJAX: save the Privacy Policy, GDPR and branding settings together.
     */

    public function save_settings()
    {
        check_ajax_referer('gscfff-privacy-setting-ajax-nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permission denied.', 'gsheetconnector-for-fluentform')));
        }

        $branding_display = isset($_POST['gscfff_branding_display'])
            ? sanitize_key(wp_unslash($_POST['gscfff_branding_display']))
            : 'visible';

        $settings = array(
            'privacy' => array(
                'enabled' => isset($_POST['gscfff_privacy_enable']) && 1 === (int) $_POST['gscfff_privacy_enable'] ? 1 : 0,
                'text' => isset($_POST['gscfff_privacy_text']) ? wp_kses_post(wp_unslash($_POST['gscfff_privacy_text'])) : '',
                'page_id' => 0,
            ),
            'gdpr' => array(
                'enabled' => isset($_POST['gscfff_gdpr_enable']) && 1 === (int) $_POST['gscfff_gdpr_enable'] ? 1 : 0,
                'text' => isset($_POST['gscfff_gdpr_text']) ? wp_kses_post(wp_unslash($_POST['gscfff_gdpr_text'])) : '',
                'page_id' => 0,
            ),
            'branding' => array(
                'enabled' => isset($_POST['gscfff_branding_enable']) && 1 === (int) $_POST['gscfff_branding_enable'] ? 1 : 0,
                'display' => 'hidden' === $branding_display ? 'hidden' : 'visible',
                'nofollow' => isset($_POST['gscfff_branding_nofollow']) && 1 === (int) $_POST['gscfff_branding_nofollow'] ? 1 : 0,
            ),
        );

        update_option(self::OPTION, $settings);
        wp_send_json_success(array('message' => __('Privacy, GDPR & Branding settings saved successfully.', 'gsheetconnector-for-fluentform')));
    }

    /**
     * AJAX: render a live preview of a Fluent form for the admin screen.
     */

    public function preview_form()
    {
        check_ajax_referer('gscfff-privacy-setting-ajax-nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permission denied.', 'gsheetconnector-for-fluentform')));
        }

        $form_id = isset($_POST['form_id']) ? absint($_POST['form_id']) : 0;
        if (!$form_id) {
            wp_send_json_error(array('message' => __('Invalid form ID.', 'gsheetconnector-for-fluentform')));
        }

        global $wpdb;
        $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}fluentform_forms WHERE id = %d", $form_id)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        if (!$exists) {
            wp_send_json_error(array('message' => __('Fluent Form not found.', 'gsheetconnector-for-fluentform')));
        }

        wp_send_json_success(array('html' => do_shortcode('[fluentform id="' . $form_id . '"]')));
    }
}

new GSCFFF_Privacy_Notices();
