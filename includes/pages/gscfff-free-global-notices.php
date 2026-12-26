<?php

/**
 * Global admin notices (Google authentication + review) for GSheetConnector Fluent Forms.
 *
 * - Auth notice: shows on every admin screen except the plugin's own page,
 *   until the Google account is authenticated. Closing it hides it for 3 days.
 * - Review notice: shows only once authenticated. "Maybe Later" / close hides it
 *   for 7 days; "I already did" / review link dismisses it permanently.
 *
 * @since 1.1.3
 */

if (!defined('ABSPATH')) {
    exit;
}

// Display global plugin notices in the WordPress admin dashboard.
add_action('admin_notices', 'gscfff_free_global_notices');

// Enqueue styles and scripts for global admin notices.
add_action('admin_enqueue_scripts', 'gscfff_free_global_enqueue_assets');

// Handle AJAX requests for global admin notice actions.
add_action('wp_ajax_gscfff_free_global_notice_action', 'gscfff_free_global_notice_ajax');

/**
 * Clear the cached auth state whenever an auth-related option changes.
 */
function gscfff_free_global_clear_auth_cache()
{
    delete_transient('gscfff_free_global_auth_state');
}

$gscfff_free_global_auth_options = array(
    'gscfff_fluentform_manual_setting',
    'gscfff_fluentform_token',
    'gscfff_fluentform_verify',
);

foreach ($gscfff_free_global_auth_options as $gscfff_free_global_opt) {
    add_action('add_option_' . $gscfff_free_global_opt, 'gscfff_free_global_clear_auth_cache');
    add_action('update_option_' . $gscfff_free_global_opt, 'gscfff_free_global_clear_auth_cache');
    add_action('delete_option_' . $gscfff_free_global_opt, 'gscfff_free_global_clear_auth_cache');
}

/**
 * Same logic as the plugin's own settings page, cached so Google
 * is not called on every admin page load.
 */

function gscfff_free_global_is_authenticated()
{
    $cached = get_transient('gscfff_free_global_auth_state');
    if ($cached !== false) {
        return $cached === 'yes';
    }

    $method = (string) get_option('gscfff_fluentform_manual_setting');
    $verify = get_option('gscfff_fluentform_verify');
    $is_authenticated = false;

    if (
        ('' === $method || '0' === $method)
        && !empty(get_option('gscfff_fluentform_token'))
        && 'valid' === $verify
        && class_exists('GSC_FluentForm_GoogleSheet')
    ) {
        $google_sheet = new GSC_FluentForm_GoogleSheet();
        $email = $google_sheet->gsheet_print_google_account_email();
        $is_authenticated = !empty($email);
    }

    set_transient('gscfff_free_global_auth_state', $is_authenticated ? 'yes' : 'no', 10 * MINUTE_IN_SECONDS);

    return $is_authenticated;
}

/**
 * Check whether a global admin notice is currently snoozed.
 * Compare the stored dismissal timestamp against the specified number of days.
 */

function gscfff_free_global_is_snoozed($key, $days = 3)
{
    $time = get_option('gscfff_free_notice_' . $key . '_time');
    return $time && (time() - (int) $time < absint($days) * DAY_IN_SECONDS);
}

/**
 * Which notice should show on this request: 'auth', 'review' or ''.
 */

function gscfff_free_global_get_active_notice()
{
    if (!current_user_can('manage_options')) {
        return '';
    }

    // The plugin shows its own notices on its settings page.
    $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ('fluentform-google-sheet-config' === $page) {
        return '';
    }

    // 1) Auth notice has priority.
    if (!gscfff_free_global_is_authenticated()) {
        return gscfff_free_global_is_snoozed('auth') ? '' : 'auth';
    }

    delete_option('gscfff_free_notice_auth_time');

    // 2) Review notice, only once the user is authenticated.
    if (get_option('gscfff_free_notice_review_dismissed')) {
        return '';
    }

    if (gscfff_free_global_is_snoozed('review', 7)) {
        return '';
    }

    return 'review';
}

/**
 * Whether any notice must show on this request.
 */

function gscfff_free_global_should_show()
{
    return '' !== gscfff_free_global_get_active_notice();
}

/**
 * Load CSS and JS only when a notice is going to be printed.
 */

function gscfff_free_global_enqueue_assets($hook = '')
{
    if (!gscfff_free_global_should_show()) {
        return;
    }

    $css_path = GSCFFF_FLUENTFORM_CONNECTOR_PATH . 'assets/css/gscfff-free-notices.css';
    $js_path = GSCFFF_FLUENTFORM_CONNECTOR_PATH . 'assets/js/gscfff-free-notices.js';

    wp_enqueue_style(
        'gscfff-free-global-notices',
        GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/css/gscfff-free-notices.css',
        array(),
        GSCFFF_FLUENTFORM_CONNECTOR_VERSION . (file_exists($css_path) ? '.' . filemtime($css_path) : '')
    );

    // Margin only on Dashboard and Plugins pages.
    if (in_array($hook, array('index.php', 'plugins.php', 'themes.php'), true)) {
        wp_add_inline_style(
            'gscfff-free-global-notices',
            '.gscfff-global-notice .gscfff-activate-banner,.gscfff-global-notice .gscfff-upgrade-banner { margin: 40px 20px 20px 20px !important; }'
        );
    }

    wp_enqueue_script(
        'gscfff-free-global-notices',
        GSCFFF_FLUENTFORM_CONNECTOR_URL . 'assets/js/gscfff-free-notices.js',
        array(),
        GSCFFF_FLUENTFORM_CONNECTOR_VERSION . (file_exists($js_path) ? '.' . filemtime($js_path) : ''),
        true
    );

    wp_localize_script(
        'gscfff-free-global-notices',
        'gscfffFreeGlobal',
        array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('gscfff_free_global_notice'),
        )
    );
}

/**
 * Print the active notice.
 */

function gscfff_free_global_notices()
{
    $notice = gscfff_free_global_get_active_notice();

    if ('auth' === $notice) {
        gscfff_free_global_render_auth_notice();
    } elseif ('review' === $notice) {
        gscfff_free_global_render_review_notice();
    }
}

/**
 * Auth notice markup.
 */

function gscfff_free_global_render_auth_notice()
{
    ?>
    <div class="gscfff-global-notice">
        <div class="gscfff-activate-banner">
            <div class="gscfff-activate-logo">
                <img src="<?php echo esc_url(GSCFFF_FLUENTFORM_CONNECTOR_URL); ?>assets/img/pro-fluent-forms-gsc.webp"
                    alt="<?php esc_attr_e('GSheetConnector', 'gsheetconnector-for-fluentform'); ?>" />
            </div>
            <div class="gscfff-activate-content">
                <div class="gscfff-activate-content-header">
                    <?php esc_html_e('Authenticate with Your Google Account', 'gsheetconnector-for-fluentform'); ?>
                </div>
                <p><?php esc_html_e('Your connection has expired or hasn’t been set up yet.', 'gsheetconnector-for-fluentform'); ?>
                </p>
                <p>
                    <?php
                    echo wp_kses_post(
                        __('Your Google connection for <strong>GSheetConnector for FluentForm</strong> is missing or expired. Please authenticate to continue syncing data without interruptions.', 'gsheetconnector-for-fluentform')
                    );
                    ?>
                </p>
                <div class="gscfff-activate-actions">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=fluentform-google-sheet-config&tab=integration')); ?>"
                        class="gscfff-btn-activate">
                        <?php esc_html_e('Authenticate Now', 'gsheetconnector-for-fluentform'); ?>
                    </a>
                    <a href="<?php echo esc_url('https://www.gsheetconnector.com/docs/fluent-forms-gsheetconnector'); ?>"
                        target="_blank" rel="noopener noreferrer" class="gscfff-btn-secondary">
                        <?php esc_html_e('Learn How', 'gsheetconnector-for-fluentform'); ?>
                    </a>
                </div>
            </div>
            <button type="button" class="gscfff-upgrade-close" data-do="snooze" data-notice="auth">✕</button>
        </div>
    </div>
    <?php
}

/**
 * Review notice markup.
 */

function gscfff_free_global_render_review_notice()
{
    ?>
    <div class="gscfff-global-notice">
        <div class="gscfff-upgrade-banner" id="gscfff-review-notice">
            <div class="gscfff-activate-logo">
                <img src="<?php echo esc_url(GSCFFF_FLUENTFORM_CONNECTOR_URL); ?>assets/img/pro-fluent-forms-gsc.webp"
                    alt="<?php esc_attr_e('GSheetConnector', 'gsheetconnector-for-fluentform'); ?>" />
            </div>
            <div class="gscfff-upgrade-content">
                <div class="gscfff-upgrade-heading">
                    <?php esc_html_e('Enjoying the Plugin?', 'gsheetconnector-for-fluentform'); ?>
                </div>
                <p>
                    <?php
                    echo wp_kses_post(
                        __('If you are enjoying <strong>GSheetConnector for FluentForm</strong>, please consider leaving a 5-star review. Your support helps us improve and grow.', 'gsheetconnector-for-fluentform')
                    );
                    ?>
                </p>
                <div class="gscfff-upgrade-actions">
                    <a href="<?php echo esc_url('https://wordpress.org/support/plugin/gsheetconnector-for-fluentform/reviews/#new-post'); ?>"
                        target="_blank" rel="noopener noreferrer" class="gscfff-btn-upgrade gscfff-review-btn"
                        data-do="dismiss" data-notice="review">
                        <?php esc_html_e('Ok, you deserve it!', 'gsheetconnector-for-fluentform'); ?>
                    </a>
                    <button type="button" class="gscfff-dismiss-btn" data-do="dismiss" data-notice="review">
                        <?php esc_html_e('I already did', 'gsheetconnector-for-fluentform'); ?>
                    </button>
                    <a href="<?php echo esc_url('https://www.gsheetconnector.com/docs/fluent-forms-gsheetconnector'); ?>"
                        target="_blank" rel="noopener noreferrer" class="gscfff-btn-secondary">
                        <?php esc_html_e('I need help', 'gsheetconnector-for-fluentform'); ?>
                    </a>
                    <button type="button" class="gscfff-btn-later" data-do="snooze" data-notice="review">
                        <?php esc_html_e('Maybe Later', 'gsheetconnector-for-fluentform'); ?>
                    </button>
                </div>
            </div>
            <button type="button" class="gscfff-upgrade-close" data-do="snooze" data-notice="review">✕</button>
        </div>
    </div>
    <?php
}

/**
 * AJAX: snooze (auth 3 days / review 7 days) or permanently dismiss (review only).
 */

function gscfff_free_global_notice_ajax()
{
    check_ajax_referer('gscfff_free_global_notice', 'nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error();
    }

    $notice = isset($_POST['notice']) ? sanitize_key(wp_unslash($_POST['notice'])) : '';
    $do = isset($_POST['do']) ? sanitize_key(wp_unslash($_POST['do'])) : 'snooze';

    if (!in_array($notice, array('auth', 'review'), true)) {
        wp_send_json_error();
    }

    if ('dismiss' === $do && 'review' === $notice) {
        update_option('gscfff_free_notice_review_dismissed', 1, false);
    } else {
        update_option('gscfff_free_notice_' . $notice . '_time', time(), false);
    }

    wp_send_json_success();
}
