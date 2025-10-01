<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
   exit();
}

// Get the saved value from the options table
$uninstall_settings_saved_value = get_option('gscfff_fluentform_uninstall_plugin_settings', 'No'); // Default to 'No' if option is not set

?>


<!-- uninstall plugin settings -->
<div class="system-general_setting">
   <div class="info-container">
      <h2 class="systemifo">
         <?php echo esc_html("General Settings", "gsheetconnector-for-fluentform"); ?>
      </h2>
      <h3 class="systemifo">
         <?php echo esc_html("Uninstall Plugin Settings", "gsheetconnector-for-fluentform"); ?>
      </h3>
      <form method="post">
         <!-- Hidden field ensures a value is always submitted -->
         <input type="hidden" name="gscfff_fluentform_uninstall_settings" value="No">


         <!-- Checkbox (conditionally checked based on saved value) -->
         <input type="checkbox" id="gscfff_fluentform_uninstall_settings" name="gscfff_fluentform_uninstall_settings"
            value="Yes" <?php echo ($uninstall_settings_saved_value === 'Yes') ? 'checked' : ''; ?>>
         <label for="gscfff_fluentform_uninstall_settings">
            <?php echo esc_html("Enable to Delete all the settings while deleting the plugin (meta data, options, etc. created by this plugin.)", "gsheetconnector-for-fluentform"); ?>
         </label>

         <br /><br />
         <input type="submit" class="button button-primary  uninstall-settings-save"
            name="gscfff_fluentform_save_uninstall_settings"
            value="<?php echo esc_html("Save", "gsheetconnector-for-fluentform"); ?>" />

         <input type="hidden" name="gscfff-fluentform-setting-ajax-nonce" id="gscfff-fluentform-setting-ajax-nonce"
            value="<?php echo esc_attr(wp_create_nonce('gscfff-fluentform-setting-ajax-nonce')); ?>" />
      </form>
   </div>
</div>