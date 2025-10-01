<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
	exit();
}
$gscfff_free_system_log = new GSCFFF_FluentForm_Connector_Init();
?>
<div class="system-statuswc">
	<div class="info-container">
		<h2 class="system-info"><?php esc_html_e('System Info', 'gsheetconnector-for-fluentform'); ?></h2>
		<button onclick="copySystemInfo()"
			class="copy"><?php esc_html_e('Copy System Info to Clipboard', 'gsheetconnector-for-fluentform'); ?></button>
		<?php
		echo wp_kses_post($gscfff_free_system_log->gscfff_system_info());
		?>
	</div>
</div>