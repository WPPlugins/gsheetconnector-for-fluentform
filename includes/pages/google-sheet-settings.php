<?php
/*
 * Google Sheet configuration and settings page
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit();
}
$active_tab = isset($_GET['tab']) ? sanitize_text_field(wp_unslash($_GET['tab'])) : 'integration';


$active_tab_name = '';
if ($active_tab == 'integration') {
    $active_tab_name = 'Integration';
} elseif ($active_tab == 'gsc_fluentform_settings') {
    $active_tab_name = 'Settings';
} elseif ($active_tab == 'extension') {
    $active_tab_name = 'Extension';
} elseif ($active_tab == 'google-sheet') {
    $active_tab_name = 'Form Feeds';
}

// Check plugin version and subscription plan
$plugin_version = defined('GSCFFF_FLUENTFORM_CONNECTOR_VERSION') ? GSCFFF_FLUENTFORM_CONNECTOR_VERSION : 'N/A';

?>
<div class="gsheet-header">
    <div class="gsheet-logo">
        <a href="https://www.gsheetconnector.com/"><i></i></a>
    </div>
    <h1 class="gsheet-logo-text">
        <span class="title">
            <?php echo esc_html(__('GSheetConnector for FluentForm', 'gsheetconnector-for-fluentform')); ?>
        </span>
        <small>
            <?php echo esc_html(__('Version :', 'gsheetconnector-for-fluentform')); ?>
            <?php echo esc_html($plugin_version, 'gsheetconnector-for-fluentform'); ?>
        </small>
    </h1>
    <ul>
        <li><a href="https://support.gsheetconnector.com" title="Document" target="_blank"><i
                    class="fa-regular fa-file-lines"></i></a></li>
        <li><a href="https://www.gsheetconnector.com/support" title="Support" target="_blank"><i
                    class="fa-regular fa-life-ring"></i></a></li>
        <li><a href="https://www.gsheetconnector.com/changelog" title="Changelog" target="_blank"><i
                    class="fa-solid fa-bullhorn"></i></a></li>

    </ul>
</div>
<div class="breadcrumb">
    <span class="dashboard-gsc">
        <?php echo esc_html(__('DASHBOARD', 'gsheetconnector-for-fluentform')); ?>
    </span>

    <span class="divider-gsc"> / </span>

    <span class="modules-gsc">
        <?php echo wp_kses($active_tab_name, 'gsheetconnector-for-fluentform'); ?>
    </span>
</div>

<?php
$tabs = array(
    'integration' => esc_html('Integration', 'gsheetconnector-for-fluentform'),
    'google-sheet' => esc_html('Form Feeds', 'gsheetconnector-for-fluentform'),
    'gsc_fluentform_settings' => esc_html('Settings', 'gsheetconnector-for-fluentform'),
    'extension' => esc_html('Extensions', 'gsheetconnector-for-fluentform'),
);

echo '<div id="icon-themes" class="icon32"><br></div>';
echo '<div class="nav-tab-wrapper ">';

foreach ($tabs as $tab => $name) {
    $class = ($tab == $active_tab) ? ' nav-tab-active' : '';

    echo '<a class="nav-tab ' . esc_attr($class) . '" 
    href="' . esc_url('?page=fluentform-google-sheet-config&tab=' . urlencode($tab)) . '" 
    style="box-shadow: 0 0 0 0px #fff !important; outline: 0px solid transparent !important;">' .
        esc_html($name) .
        '</a>';
}
echo '</div><div class="wrap">';
switch ($active_tab) {
    case 'integration':
        include GSCFFF_FLUENTFORM_CONNECTOR_PATH . 'includes/pages/integration/class-fluentform-integration-settings.php';
        break;
    case 'google-sheet':
        if (isset($_GET['form_id']) && isset($_GET['feed_id'])) {
            $form_id_raw = sanitize_text_field(wp_unslash($_GET['form_id']));
            $feed_id_raw = sanitize_text_field(wp_unslash($_GET['feed_id']));

            $form_id = intval($form_id_raw);
            $feed_id = intval($feed_id_raw);
            include(GSCFFF_FLUENTFORM_CONNECTOR_PATH . "includes/pages/feed/edit-feed.php");
        } else {
            include(GSCFFF_FLUENTFORM_CONNECTOR_PATH . "includes/pages/feed/gs-fluentform-feed.php");
        }
        break;
    case 'gsc_fluentform_settings':
        include(GSCFFF_FLUENTFORM_CONNECTOR_PATH . "includes/pages/gs-fluentform-sheet-setting.php");
        break;
    case 'extension':
        include(GSCFFF_FLUENTFORM_CONNECTOR_PATH . "includes/pages/extensions/extensions.php");
        break;
}
?>
</div>
<?php include(GSCFFF_FLUENTFORM_CONNECTOR_PATH . "/includes/pages/gs-fluentform-footer.php"); ?>