<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit();
}

$gscfff_fluentform_beta_setting = get_option('gscfff_fluentform_beta_setting');
$beta_checked = '';
if ($gscfff_fluentform_beta_setting == 1) {
    $beta_checked = 'checked';
}
?>


<div id="gsc-googlesheet">
    <div class="gscfff-form">
        <div class="gsc-beta-block">
            <a href="https://www.gsheetconnector.com/fluent-forms-google-sheet-connector-pro" class="pro-link"
                target="_blank" style="text-decoration: none;"></a>
            <label>
                <h2><?php echo esc_html('Beta Opt-in', 'gsheetconnector-for-fluentform'); ?></h2>
            </label>
            <p><?php echo esc_html('Turn on the Beta Version feature to get notified about new beta releases. The beta version will not install automatically and you always have the option to ignore it.', 'gsheetconnector-for-fluentform'); ?>
            </p>

            <label class="switch">
                <input type="checkbox" name="beta-version-setting" value="" class="beta-version-setting" <?php echo esc_html($beta_checked); ?>>
                <span class="slider round"></span>
            </label>
            <label><strong
                    style="font-size: 16px;"><?php echo esc_html('Enable Beta Version', 'gsheetconnector-for-fluentform'); ?></strong></label>
            <p><?php echo esc_html('Get updates for pre-release versions', 'gsheetconnector-for-fluentform'); ?></p>
            <input type="hidden" name="gscfff-ajax-nonce" id="gscfff-ajax-nonce"
                value="<?php echo esc_attr(wp_create_nonce('gscfff-ajax-nonce')); ?>" />
            <div class="select-info" style="margin-top:10px;">
                <p class="beta-content-msg-ffgsc" style="color:#479C4B;"></p>
                <input type="button" class="button button-primary button-large beta-save"
                    name="gscfff_fluentform_beta_setting" id="gscfff_fluentform_beta_setting"
                    value="<?php echo esc_html("Save", "gsheetconnector-for-fluentform"); ?>" />
                <span class="beta-loading-sign-ffgsc">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>

            </div>
        </div>
    </div>
</div>