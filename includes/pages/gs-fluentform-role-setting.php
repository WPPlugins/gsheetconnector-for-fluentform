<?php

/**
 * Settings class for Gogglesheet Role settings
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
   exit;
}

/**
 * GSCFFF_Fluentform_role_settings Class
 * @since 1.0.0
 */

class GSCFFF_Fluentform_role_settings
{

   /**
    * @var string group name
    */

   protected $gsc_group_name = 'gscfff-fluentform-settings';

   /**
    * @var string roles that can access Google Sheet page
    *@since 1.0.0
    */

   protected $gsc_fluentform_page_roles_setting_option_name = 'gscfff_fluentform_tab_roles_setting';

   /**
    * Set things up.
    * @since 1.0.0
    */

   public function __construct()
   {
      add_action('admin_init', array($this, 'init_settings'));
   }

   /**
    * Register settings for FluentForm Google Sheets access roles with validation.
    *
    * NOTE (SEC-I3 / Free vs Pro): In the free build, access to the Google Sheet
    * admin area is intentionally gated on the standard `manage_options`
    * capability (see GSCFFF_FluentForm_Connector_Init::add_admin_menu()).
    * Fine-grained, role-based access control driven by this option is a Pro
    * feature; in the free build this screen is an informational upsell and the
    * saved roles are stored/validated but not used to widen access. This is a
    * deliberate product boundary, not a missing authorization check.
    */

   public function init_settings()
   {
      register_setting('gscfff-fluentform-settings', $this->gsc_fluentform_page_roles_setting_option_name, array($this, 'gscfff_validate_fluentform_access_roles'));
   }

   /**
    * do validate and sanitize selected participants
    * @param array $selected_roles
    * @return array $roles
    * @since 1.0.0
    */

   public function gscfff_validate_fluentform_access_roles($selected_roles)
   {
      $roles = array();
      $system_roles = GSCFFF_Fluentform_Connector_Utility::instance()->get_system_roles();


      if ($selected_roles && count($selected_roles) > 0) {

         foreach ($system_roles as $role => $display_name) {
            if (is_array($selected_roles) && in_array(esc_attr($role), $selected_roles)) {
               // preselect specified role
               $roles[$role] = $display_name;
            }
         }
      }
      return $roles;
   }

   /**
    * Display the Roles Settings page for managing which user roles
    * have access to the Google Sheet integration page.
    * Only accessible by administrators.
    */

   public function add_role_setting_page()
   {
      if (!current_user_can('administrator')) {
         ?>
         <span class="per_not_allo"><?php echo esc_html__("Permission Not Allowed", 'gsheetconnector-for-fluentform'); ?></span>
         <?php
         return;
      }
      $gscfff_fluentform_page_roles = get_option($this->gsc_fluentform_page_roles_setting_option_name);

      ?>
      <form id="gsc_fluentform_settings_form" method="post" action="options.php">
         <?php
         // adds nonce and option_page fields for the settings page
         settings_fields('gscfff-fluentform-settings');
         settings_errors();
         ?>

         <!--Start Pro Setting(Roll Permissions)-->
         <div class="gsc-pro-promo ml-15 mr-pro-15">

            <div class="gsc-pro-header">
               <div class="gsc-pro-icon">
                  <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#28a745" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round">
                     <path d="M5 19c-1 1-2 1-3 1 0-1 0-2 1-3l4-4"></path>
                     <path d="M14 3l7 7"></path>
                     <path d="M9 18l-4 4"></path>
                     <path d="M15 3c2 0 6 4 6 6-2 2-6 6-8 8l-6-6c2-2 6-8 8-8z"></path>
                     <circle cx="15" cy="9" r="1.5"></circle>
                  </svg>

               </div>

               <div>
                  <div class="unlock-header">
                     <?php echo esc_html(__('Unlock Role-Based Access Control', 'gsheetconnector-for-fluentform')); ?>
                  </div>
                  <span
                     class="gsc-pro-badge"><?php echo esc_html(__('Advanced options are available in PRO', 'gsheetconnector-for-fluentform')); ?></span>
               </div>
            </div>

            <!-- Feature Tabs -->
            <div class="gsc-pro-tabs pt-20 pb-20 pl-20 pr-20">
               <div>
                  <div class="mb-20 fw-600 text-dark pro-roll-sub-header">
                     <?php echo esc_html(__('Role Permissions', 'gsheetconnector-for-fluentform')); ?>
                  </div>
                  <div class="gsc-pro-grid">
                     <ul>
                        <li><?php esc_html_e('Allow specific WordPress roles', 'gsheetconnector-for-fluentform'); ?></li>
                        <li><?php esc_html_e('Enable/disable integration access', 'gsheetconnector-for-fluentform'); ?></li>
                        <li><?php esc_html_e('Control form feed visibility', 'gsheetconnector-for-fluentform'); ?></li>
                        <li><?php esc_html_e('Restrict settings management', 'gsheetconnector-for-fluentform'); ?></li>
                     </ul>
                  </div>
               </div>

               <div>
                  <div class="mb-20 fw-600 text-dark pro-roll-sub-header">
                     <?php echo esc_html(__('Security Control', 'gsheetconnector-for-fluentform')); ?>
                  </div>
                  <div class="gsc-pro-grid">
                     <ul>
                        <li><?php esc_html_e('Prevent unauthorized changes', 'gsheetconnector-for-fluentform'); ?></li>
                        <li><?php esc_html_e('Secure Google Sheet credentials', 'gsheetconnector-for-fluentform'); ?></li>
                        <li><?php esc_html_e('Role-based configuration control', 'gsheetconnector-for-fluentform'); ?></li>
                        <li><?php esc_html_e('Protect integration settings', 'gsheetconnector-for-fluentform'); ?></li>
                     </ul>
                  </div>
               </div>

               <div>
                  <div class="mb-20 fw-600 text-dark pro-roll-sub-header">
                     <?php echo esc_html(__('Management Benefits', 'gsheetconnector-for-fluentform')); ?>
                  </div>
                  <div class="gsc-pro-grid">
                     <ul>
                        <li><?php esc_html_e('Grant access to trusted editors', 'gsheetconnector-for-fluentform'); ?></li>
                        <li><?php esc_html_e('Hide settings from subscribers', 'gsheetconnector-for-fluentform'); ?></li>
                        <li><?php esc_html_e('Team-based permission structure', 'gsheetconnector-for-fluentform'); ?></li>
                        <li><?php esc_html_e('Improved dashboard security', 'gsheetconnector-for-fluentform'); ?></li>
                     </ul>
                  </div>
               </div>

               <div>
                  <div class="mb-20 fw-600 text-dark pro-roll-sub-header">
                     <?php echo esc_html(__('Audit & Monitoring', 'gsheetconnector-for-fluentform')); ?>
                  </div>
                  <div class="gsc-pro-grid">
                     <ul>
                        <li><?php esc_html_e('Track role-based changes', 'gsheetconnector-for-fluentform'); ?></li>
                        <li><?php esc_html_e('Monitor integration access', 'gsheetconnector-for-fluentform'); ?></li>
                        <li><?php esc_html_e('Review permission updates', 'gsheetconnector-for-fluentform'); ?></li>
                        <li><?php esc_html_e('Maintain admin accountability', 'gsheetconnector-for-fluentform'); ?></li>
                     </ul>
                  </div>
               </div>
            </div>

            <!-- CTA -->
            <div class="gsc-pro-footer text-center">
               <a href="https://www.gsheetconnector.com/fluent-forms-google-sheet-connector-pro" target="_blank"
                  class="btn btn-primary text-decoration-none link-hover-white">
                  <?php echo esc_html(__('Upgrade to Unlock', 'gsheetconnector-for-fluentform')); ?>
               </a>
            </div>

         </div>
         <!--End Pro Setting(Roll Permissions)-->

         <div class="gscfff-role-settings" id="gsc-googlesheet">
            <div class="wrap w-100 m-0">
               <div class="inner-wrap w-100 bg-white p-40 blur-pro-feature">
                  <div class="heading mt-0"><?php echo esc_html__('Access Control', 'gsheetconnector-for-fluentform'); ?>
                  </div>
                  <p><?php echo esc_html__('Control which user roles are allowed to access and manage the Google Sheets integration for your forms.', 'gsheetconnector-for-fluentform'); ?>
                  </p>
                  <div class="gscfff_fluentform-card">
                     <?php
                     GSCFFF_Fluentform_Connector_Utility::instance()->gscfff_fluentform_checkbox_roles_multi(
                        $this->gsc_fluentform_page_roles_setting_option_name,
                        $gscfff_fluentform_page_roles
                     );
                     ?>
                  </div>
                  <div class="gsc-access-info">
                     <div class="para-heading fw-600 mb-20">
                        <?php echo esc_html__('Permission Guidelines', 'gsheetconnector-for-fluentform'); ?>
                     </div>
                     <ul>
                        <li>
                           <?php echo esc_html__('Control which user roles can access the GSheetConnector plugin', 'gsheetconnector-for-fluentform'); ?>
                        </li>
                        <li>
                           <?php echo esc_html__('Allow selected users to manage Google Sheets integration settings', 'gsheetconnector-for-fluentform'); ?>
                        </li>
                        <li>
                           <?php echo esc_html__('Restrict access to sensitive features like feeds, logs, and configurations', 'gsheetconnector-for-fluentform'); ?>
                        </li>
                        <li>
                           <?php echo esc_html__('Only enabled roles will see the plugin menu in the admin panel', 'gsheetconnector-for-fluentform'); ?>
                        </li>
                        <li>
                           <?php echo esc_html__('Recommended: Allow only Administrators and trusted Editors', 'gsheetconnector-for-fluentform'); ?>
                        </li>
                     </ul>
                  </div>
               </div>
               <div class="">
                  <div class="select-info text-right mt-30">
                     <input type="submit" class="btn btn-primary button-large" name="gscfff_fluentform_settings"
                        value="<?php echo esc_html__("Save Settings", 'gsheetconnector-for-fluentform'); ?>" />
                  </div>
               </div>
            </div>
         </div>
      </form>
      </div>
      </div>
      <?php
   }
}

$GSCFFF_Fluentform_role_settings = new GSCFFF_Fluentform_role_settings();
