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
         <span class="per_not_allo">Permission Not Allowed </span>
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

         <div class="gscfff-role-settings" id="gsc-googlesheet">
            <a href="https://www.gsheetconnector.com/fluent-forms-google-sheet-connector-pro" class="pro-link" target="_blank"
               style="text-decoration: none;"></a>
            <h2><?php echo esc_html('Roles Settings', 'gsheetconnector-for-fluentform'); ?></h2>
            <div class="gscfff_fluentform-card">
               <div style="margin-bottom: 20px;">
                  <label><strong><?php echo esc_html('Roles that can access Google Sheet Page', 'gsheetconnector-for-fluentform'); ?></strong></label>
               </div>
               <?php
               GSCFFF_Fluentform_Connector_Utility::instance()->gscfff_fluentform_checkbox_roles_multi(
                  $this->gsc_fluentform_page_roles_setting_option_name,
                  $gscfff_fluentform_page_roles
               );
               ?>
               <div class="select-info">
                  <input type="submit" class="button button-primary button-large" name="gscfff_fluentform_settings"
                     value="<?php echo esc_html("Save", 'gsheetconnector-for-fluentform'); ?>" />
               </div>
            </div>
         </div>

      </form>
      <?php
   }
}

$GSCFFF_Fluentform_role_settings = new GSCFFF_Fluentform_role_settings();
