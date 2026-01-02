<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
	exit();
}
// 🔒 Prevent Subscribers from seeing sensitive info
if ( ! current_user_can( 'manage_options' ) ) {
    wp_die( __( 'You do not have permission to access this page.', 'gsheetconnector-for-fluentform' ) );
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

<div class="system-error">
	<div class="error-container">
		<h2 class="system-error"><?php esc_html_e('Error Log', 'gsheetconnector-for-fluentform'); ?></h2>
		<p>
			<?php esc_html_e('If you have', 'gsheetconnector-for-fluentform'); ?>
			<a href="https://www.gsheetconnector.com/how-to-enable-debugging-in-wordpress" target="_blank">
				<?php esc_html_e('WP_DEBUG_LOG', 'gsheetconnector-for-fluentform'); ?>
			</a>
			<?php esc_html_e('enabled, errors are stored in a log file. Here you can find the last 100 lines in reversed order so that you or the GSheetConnector support team can view it easily. The file cannot be edited here.', 'gsheetconnector-for-fluentform'); ?>
		</p>
		<button onclick="copyErrorLog()"
			class="copy"><?php esc_html_e('Copy Error Log to Clipboard', 'gsheetconnector-for-fluentform'); ?></button>
		<button class="gscfff-clear-content-logs"><?php esc_html_e('Clear', 'gsheetconnector-for-fluentform'); ?></button>

		<span class="gscfff-clear-loading-sign-logs">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>

		<div class="gscfff-clear-content-logs-msg"></div>
		<input type="hidden" name="gscfff-ajax-nonce" id="gscfff-ajax-nonce"
			value="<?php echo esc_attr(wp_create_nonce('gscfff-ajax-nonce')); ?>" />
		<div class="copy-message" style="display: none;">
			<?php esc_html_e('Copied', 'gsheetconnector-for-fluentform'); ?>
		</div>
		<!-- Add a hidden div for the copy message -->
		<?php
		/* phpcs:disable */
		echo wp_kses_post($gscfff_free_system_log->gscfff_display_error_log());
		/* phpcs:enable */
		?>
	</div>
</div>