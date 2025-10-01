<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit();
}
$active_tab = isset($_GET['tab']) ? sanitize_text_field(wp_unslash($_GET['tab'])) : 'integration';


$active_tab_name = '';
if ($active_tab == 'gsc_fluentform_settings') {
    $active_tab_name = 'Settings';
}
$sub_tab = isset($_GET['sub_tab']) ? sanitize_text_field(wp_unslash($_GET['sub_tab'])) : 'general_settings';


?>

<?php
switch ($active_tab) {
    case 'gsc_fluentform_settings':
        // Render sub-navigation
        echo '</div><div class="sub-nav-bar">';
        $sub_tabs = array(
            'general_settings' => esc_html('General Settings', 'gsheetconnector-for-fluentform'),
            'role_settings' => esc_html('Role Settings', 'gsheetconnector-for-fluentform'),
            'beta_version' => esc_html('Beta Version Controls', 'gsheetconnector-for-fluentform'),
            'system_status' => esc_html('System Status', 'gsheetconnector-for-fluentform'),
        );

        foreach ($sub_tabs as $sub => $label) {
            $class = ($sub === $sub_tab) ? 'sub-nav-tab sub-nav-tab-active' : 'sub-nav-tab';
            echo '<a class="' . esc_attr($class) . '" href="' . esc_url(admin_url('admin.php?page=fluentform-google-sheet-config&tab=gsc_fluentform_settings&sub_tab=' . urlencode($sub))) . '">' . esc_html($label) . '</a>';
        }
        echo '</div> <div class="wrap">';

        // Load correct sub-tab content
        switch ($sub_tab) {
            case 'general_settings':
                include GSCFFF_FLUENTFORM_CONNECTOR_PATH . "includes/pages/gs-fluentform-general-setting.php";
                break;
            case 'role_settings':
                $role_settings = new GSCFFF_Fluentform_role_settings();
                $role_settings->add_role_setting_page();
                break;
            case 'beta_version':
                include(GSCFFF_FLUENTFORM_CONNECTOR_PATH . "includes/pages/gs-fluentform-beta-version.php");
                break;
            case 'system_status':
                include(GSCFFF_FLUENTFORM_CONNECTOR_PATH . "includes/pages/gs-fluentform-system-info.php");
                break;
        }
        break;
}
?>