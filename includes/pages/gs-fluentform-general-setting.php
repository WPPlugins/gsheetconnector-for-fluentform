<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
   exit();
}
?>
<!-- uninstall plugin settings -->
<div class="wrap w-100 m-0">
   <div class="system-general_setting  inner-wrap w-100 bg-white p-40">
      <div class="info-container">
         <form method="post">
            <div class="gsc-access-wrapper">
               <div>
                  <div class="heading mt-0">
                     <?php echo esc_html__('Plugin Preferences', 'gsheetconnector-for-fluentform'); ?>
                  </div>
                  <p><?php echo esc_html(__('Manage how plugin settings and data are handled when the plugin is uninstalled.', 'gsheetconnector-for-fluentform')); ?>
                  <div class="gsc-setting-text d-flex justify-between align-center pt-15 pb-15 mt-30 bg-white">
                     <div>
                        <div class="systemifo fw-600 text-dark">
                           <?php echo esc_html__("Delete Plugin Data on Uninstall", 'gsheetconnector-for-fluentform'); ?>
                        </div>
                        <label for="gscfff_fluentform_uninstall_settings_free" class="fw-400">
                           <?php echo esc_html__("Removes all plugin data (options, metadata) when the plugin is deleted.", 'gsheetconnector-for-fluentform'); ?>
                        </label>
                     </div>
                     <div>

                        <?php $gscfff_uninstall_checked = (int) get_option('gscfff_uninstall_setting', 0); ?>
                        <input type="hidden" name="gscfff_fluentform_uninstall_settings_free" value="No">
                        <div class="custom-check">
                           <input type="checkbox"
                              class="check-toggle"
                              id="gscfff_fluentform_uninstall_settings_free"
                              name="gscfff_fluentform_uninstall_settings_free"
                              value="Yes"
                              <?php checked($gscfff_uninstall_checked, 1); ?>>

                           <label for="gscfff_fluentform_uninstall_settings_free" class="button-toggle"></label>
                        </div>
                     </div>
                  </div>
               </div>

               <div class="gsc-access-info">
                  <div class='para-heading fw-600 mb-20'><?php esc_html_e('Uninstall Data Notice', 'gsheetconnector-for-fluentform'); ?></div>

                  <ul>
                     <li><?php echo esc_html__("Enable this option only if you want a complete cleanup", 'gsheetconnector-for-fluentform'); ?></li>
                     <li><?php echo esc_html__("All plugin settings and data will be permanently removed", 'gsheetconnector-for-fluentform'); ?></li>
                     <li><?php echo esc_html__("Incorrect settings can delete all sensitive form and user data", 'gsheetconnector-for-fluentform'); ?></li>
                  </ul>

               </div>
            </div>

            <div class="text-right mt-30">
               <span class="loading-uninstall-free"></span>
               <input type="button" class="btn btn-primary uninstall-settings-save-free common-disable"
                  name="gscfff_fluentform_save_uninstall_settings_free"
                  value="<?php echo esc_html__("Save Settings", "gsheetconnector-for-fluentform"); ?>" disabled />
               <div id="gscfff-uninstall-msg-free" class="gsc-msg gsc-success d-none fw-400 text-dark text-center pt-10 pb-10 manual-margin"><?php echo esc_html__('Plugin preferences updated successfully', 'gsheetconnector-for-fluentform'); ?></div>
               <input type="hidden" name="gscfff-fluentform-setting-ajax-nonce" id="gscfff-fluentform-setting-ajax-nonce"
                  value="<?php echo esc_attr(wp_create_nonce('gscfff-fluentform-setting-ajax-nonce')); ?>" />
            </div>
         </form>
      </div>
   </div>
   <div id="gscff_uninstall-free" class="gscfff-popup-overlay d-none">
      <div class="gscfff-popup text-center free-to-pro-data">

         <div class="gsc-modal-title  gsc-uninstall-modal-title"><?php echo esc_html__('Confirm Data Deletion', 'gsheetconnector-for-fluentform'); ?></div>
         <p class="gsc-modal-text"><?php echo esc_html__('Enabling this option will permanently delete all plugin data, including settings and integrations, when the plugin is uninstalled.', 'gsheetconnector-for-fluentform'); ?>
         </p>
         <p class="gsc-modal-text"><?php echo esc_html__('If you plan to upgrade from Free to Pro, you may lose your existing configuration data.', 'gsheetconnector-for-fluentform'); ?>
         </p>

         <p class="gsc-modal-text"><?php echo esc_html__('Proceed only if you want a complete cleanup. This action cannot be undone.', 'gsheetconnector-for-fluentform'); ?>
         </p>
         <div class="popup-actions d-flex justify-center gap-10">
            <button class="btn deactivate-btn uninstall-cancel">
               <?php esc_html_e('Cancel', 'gsheetconnector-for-fluentform'); ?>
            </button>
            <button class="btn btn-primary uninstall-confirm">
               <?php esc_html_e('Enable Deletion', 'gsheetconnector-for-fluentform'); ?>
            </button>
         </div>
      </div>
   </div>
</div>