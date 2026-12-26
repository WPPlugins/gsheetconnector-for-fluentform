<?php
if (!defined('ABSPATH')) {
	exit();
}
if (!function_exists('gscfff_format_debug_log_date')) {
	/**
	 * Format a debug.log timestamp (always written in UTC by WordPress) in the
	 * site's configured timezone, matching the plugin error log's date style.
	 *
	 * @param string $gscfff_raw_date Timestamp captured from the log line, e.g. "28-Jul-2026 12:17:05 UTC".
	 * @return string
	 */
	function gscfff_format_debug_log_date($gscfff_raw_date)
	{
		$gscfff_raw_date = trim(str_replace(' UTC', '', (string) $gscfff_raw_date));

		if ('' === $gscfff_raw_date) {
			return '';
		}

		$gscfff_timestamp = strtotime($gscfff_raw_date . ' UTC');

		if (false === $gscfff_timestamp) {
			return $gscfff_raw_date;
		}

		return wp_date(get_option('date_format') . ' ' . get_option('time_format'), $gscfff_timestamp)
			. ' (' . wp_timezone_string() . ')';
	}
}
if (!current_user_can('manage_options')) {
	wp_die(esc_html__('You do not have permission to access this page.', 'gsheetconnector-for-fluentform'));
}

// =========================
// AUTH METHOD & EMAIL
// =========================
$gscfff_plugin_version = defined('GSCFFF_FLUENTFORM_CONNECTOR_VERSION') ? GSCFFF_FLUENTFORM_CONNECTOR_VERSION : 'N/A';
$gscfff_subscription = 'FREE';
$gscfff_auth_method = get_option('gscfff_fluentform_manual_setting');
$gscfff_verify_status = get_option('gscfff_fluentform_verify');
$gscfff_selected_method = '';
$gscfff_connected_email = 'Not Connected';
$gscfff_search_permission = '';
$gscfff_gscpclass = 'permission-not-given';
$gscfff_plugin_name = esc_html__('GSheetConnector for FluentForm', 'gsheetconnector-for-fluentform');


if ($gscfff_auth_method === '0') {
	$gscfff_google_sheet_auto = new GSC_FluentForm_GoogleSheet();
	$gscfff_email_account_auto = $gscfff_google_sheet_auto->gsheet_print_google_account_email();
	$gscfff_selected_method = esc_html__('Existing Client / Secret Key (Auto Setup)', 'gsheetconnector-for-fluentform');
	$gscfff_search_permission = ($gscfff_verify_status === 'valid') ? 'Granted' : 'Denied';
	$gscfff_connected_email = (!empty($gscfff_email_account_auto) && $gscfff_verify_status === 'valid') ? esc_html($gscfff_email_account_auto) : 'Not Connected';
	if ($gscfff_search_permission === 'Granted') {
		$gscfff_gscpclass = 'permission-given';
	}
} else {
	$gscfff_selected_method = esc_html__('No Method', 'gsheetconnector-for-fluentform');
	$gscfff_search_permission = 'Denied';
}
?>
<div class="gsc-settings-card">
	<div class="wrap w-100 m-0">
		<div class="gscff-info-container inner-wrap w-100 bg-white p-40">
			<div class="gscff-info-container">
				<div class="heading mt-0"><?php esc_html_e('System Information', 'gsheetconnector-for-fluentform'); ?>
				</div>
				<p><?php esc_html_e('View detailed information about your plugin, server, and WordPress setup for troubleshooting and support.', 'gsheetconnector-for-fluentform'); ?>
				</p>
				<div class="text-right d-flex justify-end">
					<button class="btn btn-primary d-flex align-center gap-10 gsdf-copy-icon"
						id="gscfff-copy-system-info-free">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
							<rect x="9" y="9" width="13" height="13" rx="2" stroke="currentColor" stroke-width="2">
							</rect>
							<rect x="2" y="2" width="13" height="13" rx="2" stroke="currentColor" stroke-width="2">
							</rect>
						</svg>
						<?php esc_html_e('Copy System Info', 'gsheetconnector-for-fluentform'); ?>
					</button>
				</div>

				<div class="system-statuswc" id="gscfff-info">

					<!-- ===== GSheetConnector ===== -->
					<div class="mb-20 mt-20">
						<button id="gscfff-show-info-button" class="info-button">
							<?php esc_html_e('GSheetConnector', 'gsheetconnector-for-fluentform'); ?>
							<span class="dashicons dashicons-arrow-down"></span>
						</button>
					</div>
					<div id="gscfff-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30 d-none">
						<table>
							<tr>
								<td><?php esc_html_e('Plugin name', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600 common-badge-table info-name-blue">
									<?php echo esc_html($gscfff_plugin_name); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Plugin Version', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600 common-badge-table info-name-blue">
									<?php echo esc_html($gscfff_plugin_version); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Plugin Subscription Plan', 'gsheetconnector-for-fluentform'); ?>
								</td>
								<td class="fw-600 common-badge-table pro-badge">
									<?php echo esc_html($gscfff_subscription); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Integration Method', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php echo esc_html($gscfff_selected_method); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Connected Email Account', 'gsheetconnector-for-fluentform'); ?>
								</td>
								<td class="fw-600"><?php echo esc_html($gscfff_connected_email); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Google Drive Permission', 'gsheetconnector-for-fluentform'); ?>
								</td>
								<td class="<?php echo esc_attr($gscfff_gscpclass); ?>">
									<?php echo esc_html($gscfff_search_permission); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Google Sheet Permission', 'gsheetconnector-for-fluentform'); ?>
								</td>
								<td class="<?php echo esc_attr($gscfff_gscpclass); ?>">
									<?php echo esc_html($gscfff_search_permission); ?></td>
							</tr>
						</table>
					</div>

					<!-- ===== WordPress Info ===== -->
					<div class="mb-20 mt-20">
						<button id="gscfff-show-wordpress-info-button" class="info-button">
							<?php esc_html_e('WordPress Info', 'gsheetconnector-for-fluentform'); ?>
							<span class="dashicons dashicons-arrow-down"></span>
						</button>
					</div>
					<div id="gscfff-wordpress-info-container"
						class="info-content shadow-box pt-20 pb-20 pl-30 pr-30 d-none">
						<table>
							<tr>
								<td><?php esc_html_e('Version', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600 common-badge-table info-name-blue">
									<?php echo esc_html(get_bloginfo('version')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Site Language', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php echo esc_html(get_bloginfo('language')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Debug Mode', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600 common-badge-table info-name-yellow">
									<?php echo WP_DEBUG ? esc_html__('Enabled', 'gsheetconnector-for-fluentform') : esc_html__('Disabled', 'gsheetconnector-for-fluentform'); ?>
								</td>
							</tr>
							<tr>
								<td><?php esc_html_e('Home URL', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600 common-badge-table info-name-blue">
									<?php echo esc_html(get_home_url()); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Site URL', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600 common-badge-table info-name-blue">
									<?php echo esc_html(get_site_url()); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Permalink Structure', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php echo esc_html(get_option('permalink_structure')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Is this site using HTTPS?', 'gsheetconnector-for-fluentform'); ?>
								</td>
								<td class="fw-600">
									<?php echo is_ssl() ? esc_html__('Yes', 'gsheetconnector-for-fluentform') : esc_html__('No', 'gsheetconnector-for-fluentform'); ?>
								</td>
							</tr>
							<tr>
								<td><?php esc_html_e('Is this a multisite?', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600">
									<?php echo is_multisite() ? esc_html__('Yes', 'gsheetconnector-for-fluentform') : esc_html__('No', 'gsheetconnector-for-fluentform'); ?>
								</td>
							</tr>
							<tr>
								<td><?php esc_html_e('Can anyone register on this site?', 'gsheetconnector-for-fluentform'); ?>
								</td>
								<td class="fw-600">
									<?php echo get_option('users_can_register') ? esc_html__('Yes', 'gsheetconnector-for-fluentform') : esc_html__('No', 'gsheetconnector-for-fluentform'); ?>
								</td>
							</tr>
							<tr>
								<td><?php esc_html_e('Is this site discouraging search engines?', 'gsheetconnector-for-fluentform'); ?>
								</td>
								<td class="fw-600">
									<?php echo get_option('blog_public') ? esc_html__('No', 'gsheetconnector-for-fluentform') : esc_html__('Yes', 'gsheetconnector-for-fluentform'); ?>
								</td>
							</tr>
							<tr>
								<td><?php esc_html_e('Default Comment Status', 'gsheetconnector-for-fluentform'); ?>
								</td>
								<td class="fw-600"><?php echo esc_html(get_option('default_comment_status')); ?></td>
							</tr>
							<?php
							$gscfff_server_ip = '';
							if (isset($_SERVER['REMOTE_ADDR'])) {
								$gscfff_server_ip = filter_var(wp_unslash($_SERVER['REMOTE_ADDR']), FILTER_VALIDATE_IP) ?: '';
							}
							$gscfff_environment_type = ('127.0.0.1' === $gscfff_server_ip || '::1' === $gscfff_server_ip) ? 'localhost' : 'production';
							$gscfff_user_count = count_users();
							?>
							<tr>
								<td><?php esc_html_e('Environment Type', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600 common-badge-table info-name-yellow">
									<?php echo esc_html($gscfff_environment_type); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('User Count', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php echo esc_html((string) $gscfff_user_count['total_users']); ?>
								</td>
							</tr>
							<tr>
								<td><?php esc_html_e('Communication with WordPress.org', 'gsheetconnector-for-fluentform'); ?>
								</td>
								<td class="fw-600">
									<?php echo get_option('blog_publicize') ? esc_html__('Yes', 'gsheetconnector-for-fluentform') : esc_html__('No', 'gsheetconnector-for-fluentform'); ?>
								</td>
							</tr>
						</table>
					</div>

					<!-- ===== Active Theme ===== -->
					<?php $gscfff_active_theme = wp_get_theme(); ?>
					<div class="mb-20 mt-20">
						<button id="gscfff-show-active-info-button" class="info-button">
							<?php esc_html_e('Active Theme', 'gsheetconnector-for-fluentform'); ?>
							<span class="dashicons dashicons-arrow-down"></span>
						</button>
					</div>
					<div id="gscfff-active-info-container"
						class="info-content shadow-box pt-20 pb-20 pl-30 pr-30 d-none">
						<table>
							<tr>
								<td><?php esc_html_e('Name', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600 common-badge-table info-name-blue">
									<?php echo esc_html($gscfff_active_theme->get('Name')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Version', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600 common-badge-table info-name-blue">
									<?php echo esc_html($gscfff_active_theme->get('Version')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Author', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php echo esc_html($gscfff_active_theme->get('Author')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Author Website', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php echo esc_html($gscfff_active_theme->get('AuthorURI')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Theme Directory Location', 'gsheetconnector-for-fluentform'); ?>
								</td>
								<td class="fw-600">
									<?php echo esc_html($gscfff_active_theme->get_template_directory()); ?></td>
							</tr>
						</table>
					</div>

					<!-- ===== Network Active Plugins (Multisite only) ===== -->
					<?php
					if (is_multisite()):
						$gscfff_network_active_plugins = (array) get_site_option('active_sitewide_plugins', array());

						// Keep only plugins whose files still exist
						$gscfff_network_list = array();
						foreach ($gscfff_network_active_plugins as $gscfff_plugin => $gscfff_time) {
							$gscfff_plugin_path = WP_PLUGIN_DIR . '/' . $gscfff_plugin;
							if (file_exists($gscfff_plugin_path)) {
								$gscfff_network_list[] = get_plugin_data($gscfff_plugin_path);
							}
						}
						$gscfff_network_count = count($gscfff_network_list);
						?>
						<div class="mb-20 mt-20">
							<button id="gscfff-show-netplug-info-button" class="info-button">
								<?php esc_html_e('Network Active Plugins', 'gsheetconnector-for-fluentform'); ?>
								(<?php echo esc_html($gscfff_network_count); ?>)
								<span class="dashicons dashicons-arrow-down"></span>
							</button>
						</div>

						<div id="netplug-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30 d-none">
							<?php if ($gscfff_network_count > 0): ?>
								<table>
									<?php foreach ($gscfff_network_list as $gscfff_plugin_data): ?>
										<tr>
											<td><?php echo esc_html($gscfff_plugin_data['Name']); ?></td>
											<td class="fw-600 common-badge-table info-name-blue">
												<?php echo esc_html($gscfff_plugin_data['Version']); ?></td>
										</tr>
									<?php endforeach; ?>
								</table>
							<?php else: ?>
								<p class="mb-0">
									<?php esc_html_e('No plugins are network active.', 'gsheetconnector-for-fluentform'); ?>
								</p>
							<?php endif; ?>
						</div>
					<?php endif; ?>
					<!-- ===== Active Plugins ===== -->
					<div class="mb-20 mt-20">
						<button id="gscfff-show-acplug-info-button" class="info-button">
							<?php
							$gscfff_active_plugins_count = count(get_option('active_plugins', array()));
							esc_html_e('Active Plugins', 'gsheetconnector-for-fluentform');
							?>
							(<?php echo esc_html($gscfff_active_plugins_count); ?>)
							<span class="dashicons dashicons-arrow-down"></span>
						</button>
					</div>
					<div id="gscfff-acplug-info-container"
						class="info-content shadow-box pt-20 pb-20 pl-30 pr-30 d-none">
						<?php
						$gscfff_server_software = '';
						if (isset($_SERVER['SERVER_SOFTWARE'])) {
							$gscfff_server_software = sanitize_text_field(wp_unslash($_SERVER['SERVER_SOFTWARE']));
						}
						$gscfff_active_plugins_data = array();
						$gscfff_active_plugins = get_option('active_plugins', array());
						foreach ($gscfff_active_plugins as $gscfff_plugin) {
							$gscfff_plugin_info = get_plugin_data(WP_PLUGIN_DIR . '/' . $gscfff_plugin);
							$gscfff_active_plugins_data[$gscfff_plugin] = array(
								'name' => $gscfff_plugin_info['Name'],
								'version' => $gscfff_plugin_info['Version'],
								'count' => 0,
							);
						}
						$gscfff_all_plugins = get_plugins();
						foreach ($gscfff_all_plugins as $gscfff_plugin_file => $gscfff_plugin_info) {
							if (array_key_exists($gscfff_plugin_file, $gscfff_active_plugins_data)) {
								$gscfff_active_plugins_data[$gscfff_plugin_file]['count']++;
							}
						}
						uasort($gscfff_active_plugins_data, function ($a, $b) {
							return $b['count'] - $a['count'];
						});
						?>
						<table>

							<?php foreach ($gscfff_active_plugins_data as $gscfff_plugin_info): ?>
								<tr>
									<td><?php echo esc_html($gscfff_plugin_info['name']); ?></td>
									<td class="fw-600 common-badge-table info-name-blue">
										<?php echo esc_html($gscfff_plugin_info['version']); ?></td>
								</tr>
							<?php endforeach; ?><?php
							  if ($gscfff_active_plugins_count == 0) {
								  echo esc_html__('No one plugins Activated', 'gsheetconnector-for-fluentform');
							  } ?>
						</table>
					</div>

					<!-- ===== Inactive Plugins ===== -->
					<?php
					$gscfff_inactive_plugins = array();
					$gscfff_active_list = (array) get_option('active_plugins', array());
					$gscfff_network_list = is_multisite() ? array_keys((array) get_site_option('active_sitewide_plugins', array())) : array();

					foreach (get_plugins() as $gscfff_plugin_file => $gscfff_plugin_info) {
						if (in_array($gscfff_plugin_file, $gscfff_active_list, true) || in_array($gscfff_plugin_file, $gscfff_network_list, true)) {
							continue;
						}
						$gscfff_inactive_plugins[$gscfff_plugin_file] = array(
							'name' => $gscfff_plugin_info['Name'],
							'version' => $gscfff_plugin_info['Version'],
						);
					}

					uasort(
						$gscfff_inactive_plugins,
						function ($a, $b) {
							return strcasecmp($a['name'], $b['name']);
						}
					);
					?>
					<div class="mb-20 mt-20">
						<button id="gscfff-show-inplug-info-button" class="info-button">
							<?php esc_html_e('Inactive Plugins', 'gsheetconnector-for-fluentform'); ?>
							(<?php echo esc_html(count($gscfff_inactive_plugins)); ?>)
							<span class="dashicons dashicons-arrow-down"></span>
						</button>
					</div>
					<div id="gscfff-inplug-info-container"
						class="info-content shadow-box pt-20 pb-20 pl-30 pr-30 d-none">
						<table>
							<?php if (empty($gscfff_inactive_plugins)): ?>
								<tr>
									<td><?php esc_html_e('No inactive plugins found.', 'gsheetconnector-for-fluentform'); ?>
									</td>
								</tr>
							<?php else: ?>
								<?php foreach ($gscfff_inactive_plugins as $gscfff_plugin_info): ?>
									<tr>
										<td><?php echo esc_html($gscfff_plugin_info['name']); ?></td>
										<td class="fw-600 common-badge-table info-name-blue">
											<?php echo esc_html($gscfff_plugin_info['version']); ?></td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</table>
					</div>
					<!-- ===== Server ===== -->
					<div class="mb-20 mt-20">
						<button id="gscfff-show-server-info-button" class="info-button">
							<?php esc_html_e('Server', 'gsheetconnector-for-fluentform'); ?>
							<span class="dashicons dashicons-arrow-down"></span>
						</button>
					</div>
					<div id="gscfff-server-info-container"
						class="info-content shadow-box pt-20 pb-20 pl-30 pr-30 d-none">
						<p><?php esc_html_e("The options shown below relate to your server setup. If changes are required, you may need your web host's assistance.", 'gsheetconnector-for-fluentform'); ?>
						</p>
						<table>
							<tr>
								<td><?php esc_html_e('Server Architecture', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php echo esc_html(php_uname('s')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Web Server', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php echo esc_html($gscfff_server_software); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('PHP Version', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600 common-badge-table info-name-blue">
									<?php echo esc_html(phpversion()); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('PHP SAPI', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php echo esc_html(php_sapi_name()); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('PHP Max Input Variables', 'gsheetconnector-for-fluentform'); ?>
								</td>
								<td class="fw-600"><?php echo esc_html(ini_get('max_input_vars')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('PHP Time Limit', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php echo esc_html(ini_get('max_execution_time')); ?> seconds</td>
							</tr>
							<tr>
								<td><?php esc_html_e('PHP Memory Limit', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php echo esc_html(ini_get('memory_limit')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Max Input Time', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php echo esc_html(ini_get('max_input_time')); ?> seconds</td>
							</tr>
							<tr>
								<td><?php esc_html_e('Upload Max Filesize', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php echo esc_html(ini_get('upload_max_filesize')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('PHP Post Max Size', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php echo esc_html(ini_get('post_max_size')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('cURL Version', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php
								$gscfff_curl_version = function_exists('curl_version') ? curl_version() : array();
								echo esc_html(isset($gscfff_curl_version['version']) ? $gscfff_curl_version['version'] : 'Not Installed');
								?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Is SUHOSIN Installed?', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600">
									<?php echo extension_loaded('suhosin') ? esc_html__('Yes', 'gsheetconnector-for-fluentform') : esc_html__('No', 'gsheetconnector-for-fluentform'); ?>
								</td>
							</tr>
							<tr>
								<td><?php esc_html_e('Is the Imagick Library Available?', 'gsheetconnector-for-fluentform'); ?>
								</td>
								<td class="fw-600">
									<?php echo extension_loaded('imagick') ? esc_html__('Yes', 'gsheetconnector-for-fluentform') : esc_html__('No', 'gsheetconnector-for-fluentform'); ?>
								</td>
							</tr>
							<tr>
								<td><?php esc_html_e('Are Pretty Permalinks Supported?', 'gsheetconnector-for-fluentform'); ?>
								</td>
								<td class="fw-600">
									<?php echo get_option('permalink_structure') ? esc_html__('Yes', 'gsheetconnector-for-fluentform') : esc_html__('No', 'gsheetconnector-for-fluentform'); ?>
								</td>
							</tr>
							<?php
							global $gscfff_wp_filesystem;
							if (!function_exists('WP_Filesystem')) {
								require_once ABSPATH . 'wp-admin/includes/file.php';
							}
							WP_Filesystem();
							$gscfff_htaccess_writable = false;
							if ($gscfff_wp_filesystem) {
								$gscfff_htaccess_writable = $gscfff_wp_filesystem->is_writable(ABSPATH . '.htaccess');
							}
							?>
							<tr>
								<td><?php esc_html_e('.htaccess Rules', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600">
									<?php echo esc_html($gscfff_htaccess_writable ? 'Writable' : 'Non Writable'); ?>
								</td>
							</tr>
							<tr>
								<td><?php esc_html_e('Current Time', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php echo esc_html(current_time('mysql')); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Current UTC Time', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php echo esc_html(current_time('mysql', true)); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Current Server Time', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600">
									<?php
									echo esc_html(
										date_i18n(
											get_option('date_format') . ' ' . get_option('time_format'),
											current_time('timestamp')
										)
									);
									?>
								</td>
							</tr>
						</table>
					</div>

					<!-- ===== Database ===== -->
					<div class="mb-20 mt-20">
						<button id="gscfff-show-database-info-button" class="info-button">
							<?php esc_html_e('Database', 'gsheetconnector-for-fluentform'); ?>
							<span class="dashicons dashicons-arrow-down"></span>
						</button>
					</div>
					<div id="database-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30 d-none">
						<?php
						global $wpdb;
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
						$gscfff_db_server_version = $wpdb->get_var('SELECT VERSION()');
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
						$gscfff_max_allowed_packet = $wpdb->get_var($wpdb->prepare("SHOW VARIABLES LIKE %s", 'max_allowed_packet'));
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
						$gscfff_max_connections = $wpdb->get_var($wpdb->prepare("SHOW VARIABLES LIKE %s", 'max_connections'));
						?>
						<table>
							<tr>
								<td><?php esc_html_e('Extension', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600">mysqli</td>
							</tr>
							<tr>
								<td><?php esc_html_e('Server Version', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600 common-badge-table info-name-blue">
									<?php echo esc_html($gscfff_db_server_version); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Client Version', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600 common-badge-table info-name-blue">
									<?php echo esc_html($wpdb->db_version()); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Database Username', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php echo esc_html(DB_USER); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Database Host', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600 common-badge-table info-name-yellow"><?php echo esc_html(DB_HOST); ?>
								</td>
							</tr>
							<tr>
								<td><?php esc_html_e('Database Name', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600 common-badge-table info-name-blue"><?php echo esc_html(DB_NAME); ?>
								</td>
							</tr>
							<tr>
								<td><?php esc_html_e('Table Prefix', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php echo esc_html($wpdb->prefix); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Database Charset', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php echo esc_html($wpdb->charset); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Database Collation', 'gsheetconnector-for-fluentform'); ?></td>
								<td class="fw-600"><?php echo esc_html($wpdb->collate); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Max Allowed Packet Size', 'gsheetconnector-for-fluentform'); ?>
								</td>
								<td class="fw-600"><?php echo esc_html($gscfff_max_allowed_packet); ?></td>
							</tr>
							<tr>
								<td><?php esc_html_e('Max Connections Number', 'gsheetconnector-for-fluentform'); ?>
								</td>
								<td class="fw-600"><?php echo esc_html($gscfff_max_connections); ?></td>
							</tr>
						</table>
					</div>

					<!-- ===== WordPress Constants ===== -->
					<div class="mb-20 mt-20">
						<button id="gscfff-show-wrcons-info-button" class="info-button">
							<?php esc_html_e('WordPress Constants', 'gsheetconnector-for-fluentform'); ?>
							<span class="dashicons dashicons-arrow-down"></span>
						</button>
					</div>
					<div id="gscfff-wrcons-info-container"
						class="info-content shadow-box pt-20 pb-20 pl-30 pr-30 d-none">
						<table>
							<tr>
								<td>ABSPATH</td>
								<td class="fw-600"><?php echo esc_html(ABSPATH); ?></td>
							</tr>
							<tr>
								<td>WP_HOME</td>
								<td class="fw-600 common-badge-table info-name-blue"><?php echo esc_html(home_url()); ?>
								</td>
							</tr>
							<tr>
								<td>WP_SITEURL</td>
								<td class="fw-600"><?php echo esc_html(site_url()); ?></td>
							</tr>
							<tr>
								<td>WP_CONTENT_DIR</td>
								<td class="fw-600"><?php echo esc_html(WP_CONTENT_DIR); ?></td>
							</tr>
							<tr>
								<td>WP_PLUGIN_DIR</td>
								<td class="fw-600"><?php echo esc_html(WP_PLUGIN_DIR); ?></td>
							</tr>
							<tr>
								<td>WP_MEMORY_LIMIT</td>
								<td class="fw-600"><?php echo esc_html(WP_MEMORY_LIMIT); ?></td>
							</tr>
							<tr>
								<td>WP_MAX_MEMORY_LIMIT</td>
								<td class="fw-600"><?php echo esc_html(WP_MAX_MEMORY_LIMIT); ?></td>
							</tr>
							<tr>
								<td>WP_DEBUG</td>
								<td class="fw-600"><?php echo (defined('WP_DEBUG') && WP_DEBUG) ? 'Yes' : 'No'; ?></td>
							</tr>
							<tr>
								<td>WP_DEBUG_DISPLAY</td>
								<td class="fw-600">
									<?php echo (defined('WP_DEBUG_DISPLAY') && WP_DEBUG_DISPLAY) ? 'Yes' : 'No'; ?></td>
							</tr>
							<tr>
								<td>SCRIPT_DEBUG</td>
								<td class="fw-600">
									<?php echo (defined('SCRIPT_DEBUG') && SCRIPT_DEBUG) ? 'Yes' : 'No'; ?></td>
							</tr>
							<tr>
								<td>WP_CACHE</td>
								<td class="fw-600"><?php echo (defined('WP_CACHE') && WP_CACHE) ? 'Yes' : 'No'; ?></td>
							</tr>
							<tr>
								<td>CONCATENATE_SCRIPTS</td>
								<td class="fw-600">
									<?php echo (defined('CONCATENATE_SCRIPTS') && CONCATENATE_SCRIPTS) ? 'Yes' : 'No'; ?>
								</td>
							</tr>
							<tr>
								<td>COMPRESS_SCRIPTS</td>
								<td class="fw-600">
									<?php echo (defined('COMPRESS_SCRIPTS') && COMPRESS_SCRIPTS) ? 'Yes' : 'No'; ?></td>
							</tr>
							<tr>
								<td>COMPRESS_CSS</td>
								<td class="fw-600">
									<?php echo (defined('COMPRESS_CSS') && COMPRESS_CSS) ? 'Yes' : 'No'; ?></td>
							</tr>
							<tr>
								<td>WP_ENVIRONMENT_TYPE</td>
								<td class="fw-600">
									<?php echo esc_html(defined('WP_ENVIRONMENT_TYPE') ? WP_ENVIRONMENT_TYPE : 'development'); ?>
								</td>
							</tr>
							<tr>
								<td>WP_DEVELOPMENT_MODE</td>
								<td class="fw-600">
									<?php echo (defined('WP_DEVELOPMENT_MODE') && WP_DEVELOPMENT_MODE) ? 'Yes' : 'No'; ?>
								</td>
							</tr>
							<tr>
								<td>DB_CHARSET</td>
								<td class="fw-600"><?php echo esc_html(DB_CHARSET); ?></td>
							</tr>
							<tr>
								<td>DB_COLLATE</td>
								<td class="fw-600"><?php echo esc_html(DB_COLLATE); ?></td>
							</tr>
						</table>
					</div>

					<!-- ===== Filesystem Permission ===== -->
					<div class="mb-20 mt-20">
						<button id="gscfff-show-ftps-info-button" class="info-button">
							<?php esc_html_e('Filesystem Permission', 'gsheetconnector-for-fluentform'); ?>
							<span class="dashicons dashicons-arrow-down"></span>
						</button>
					</div>
					<div id="gscfff-ftps-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30 d-none">
						<p><?php esc_html_e('Shows whether WordPress is able to write to the directories it needs access to.', 'gsheetconnector-for-fluentform'); ?>
						</p>

						<?php
						global $gscfff_wp_filesystem;

						if (!function_exists('WP_Filesystem')) {
							require_once ABSPATH . 'wp-admin/includes/file.php';
						}

						if (!function_exists('wp_is_writable')) {
							require_once ABSPATH . WPINC . '/functions.php';
						}

						// Get upload directory.
						$gscfff_upload_dir = wp_upload_dir();

						// Define directories to check.
						$gscfff_directories = array(
							'abspath' => array(
								'label' => __('The main WordPress directory', 'gsheetconnector-for-fluentform'),
								'path' => ABSPATH,
							),
							'content' => array(
								'label' => __('The wp-content directory', 'gsheetconnector-for-fluentform'),
								'path' => WP_CONTENT_DIR,
							),
							'uploads' => array(
								'label' => __('The uploads directory', 'gsheetconnector-for-fluentform'),
								'path' => $gscfff_upload_dir['basedir'],
							),
							'plugins' => array(
								'label' => __('The plugins directory', 'gsheetconnector-for-fluentform'),
								'path' => WP_PLUGIN_DIR,
							),
							'themes' => array(
								'label' => __('The themes directory', 'gsheetconnector-for-fluentform'),
								'path' => get_theme_root(),
							),
						);

						// Check directory existence and write permissions.
						$gscfff_directory_status = array();

						foreach ($gscfff_directories as $gscfff_key => $gscfff_directory) {
							$gscfff_path = $gscfff_directory['path'];

							clearstatcache(true, $gscfff_path);

							$gscfff_exists = is_dir($gscfff_path);

							$gscfff_directory_status[$gscfff_key] = array(
								'exists' => $gscfff_exists,
								'writable' => $gscfff_exists && wp_is_writable($gscfff_path),
							);
						}

						// Maintain the existing status variables.
						$gscfff_abspath_writable = $gscfff_directory_status['abspath']['writable'];
						$gscfff_content_writable = $gscfff_directory_status['content']['writable'];
						$gscfff_uploads_writable = $gscfff_directory_status['uploads']['writable'];
						$gscfff_plugins_writable = $gscfff_directory_status['plugins']['writable'];
						$gscfff_themes_writable = $gscfff_directory_status['themes']['writable'];

						?>
						<table>
							<tr>
								<td><?php esc_html_e('The main WordPress directory', 'gsheetconnector-for-fluentform'); ?>
								</td>
								<td><?php echo esc_html(ABSPATH); ?></td>
								<td class="fw-600">
									<?php
									if (!$gscfff_directory_status['abspath']['exists']) {
										esc_html_e('Directory Not Found', 'gsheetconnector-for-fluentform');
									} else {
										echo $gscfff_abspath_writable
											? esc_html__('Writable', 'gsheetconnector-for-fluentform')
											: esc_html__('Not Writable', 'gsheetconnector-for-fluentform');
									}
									?>
								</td>
							</tr>

							<tr>
								<td><?php esc_html_e('The wp-content directory', 'gsheetconnector-for-fluentform'); ?>
								</td>
								<td><?php echo esc_html(WP_CONTENT_DIR); ?></td>
								<td class="fw-600">
									<?php
									if (!$gscfff_directory_status['content']['exists']) {
										esc_html_e('Directory Not Found', 'gsheetconnector-for-fluentform');
									} else {
										echo $gscfff_content_writable
											? esc_html__('Writable', 'gsheetconnector-for-fluentform')
											: esc_html__('Not Writable', 'gsheetconnector-for-fluentform');
									}
									?>
								</td>
							</tr>

							<tr>
								<td><?php esc_html_e('The uploads directory', 'gsheetconnector-for-fluentform'); ?></td>
								<td><?php echo esc_html($gscfff_upload_dir['basedir']); ?></td>
								<td class="fw-600">
									<?php
									if (!$gscfff_directory_status['uploads']['exists']) {
										esc_html_e('Directory Not Found', 'gsheetconnector-for-fluentform');
									} else {
										echo $gscfff_uploads_writable
											? esc_html__('Writable', 'gsheetconnector-for-fluentform')
											: esc_html__('Not Writable', 'gsheetconnector-for-fluentform');
									}
									?>
								</td>
							</tr>

							<tr>
								<td><?php esc_html_e('The plugins directory', 'gsheetconnector-for-fluentform'); ?></td>
								<td><?php echo esc_html(WP_PLUGIN_DIR); ?></td>
								<td class="fw-600">
									<?php
									if (!$gscfff_directory_status['plugins']['exists']) {
										esc_html_e('Directory Not Found', 'gsheetconnector-for-fluentform');
									} else {
										echo $gscfff_plugins_writable
											? esc_html__('Writable', 'gsheetconnector-for-fluentform')
											: esc_html__('Not Writable', 'gsheetconnector-for-fluentform');
									}
									?>
								</td>
							</tr>

							<tr>
								<td><?php esc_html_e('The themes directory', 'gsheetconnector-for-fluentform'); ?></td>
								<td><?php echo esc_html(get_theme_root()); ?></td>
								<td class="fw-600">
									<?php
									if (!$gscfff_directory_status['themes']['exists']) {
										esc_html_e('Directory Not Found', 'gsheetconnector-for-fluentform');
									} else {
										echo $gscfff_themes_writable
											? esc_html__('Writable', 'gsheetconnector-for-fluentform')
											: esc_html__('Not Writable', 'gsheetconnector-for-fluentform');
									}
									?>
								</td>
							</tr>
						</table>

					</div>

				</div><!-- .system-statuswc -->

				<div class="gsc-copy-msg d-none">
					<?php esc_html_e('Copied successfully.', 'gsheetconnector-for-fluentform'); ?></div>
			</div>
		</div>

		<!-- ===== Debug Log ===== -->
		<?php
		$gscfff_debug_log_file = WP_CONTENT_DIR . '/debug.log';
		$gscfff_log_lines = file_exists($gscfff_debug_log_file)
			? file($gscfff_debug_log_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)
			: array();
		$gscfff_log_rows = array();

		if (!empty($gscfff_log_lines)) {
			foreach (array_reverse($gscfff_log_lines) as $gscfff_line) {
				if (count($gscfff_log_rows) >= 100) {
					break;
				}

				if (!preg_match('/\[(.*?)\]\s(.*?):\s(.*)/', $gscfff_line, $gscfff_matches)) {
					continue;
				}

				$gscfff_message = $gscfff_matches[3];
				$gscfff_file = '-';

				if (preg_match('/in (.*?) on line/', $gscfff_message, $gscfff_file_match)) {
					$gscfff_file = $gscfff_file_match[1];
				}

				$gscfff_log_rows[] = array(
					
					'date' => gscfff_format_debug_log_date($gscfff_matches[1]),
					'type' => str_replace('PHP ', '', $gscfff_matches[2]),
					'message' => $gscfff_message,
					'file' => $gscfff_file,
				);
			}
		}
		?>
		<div class="system-error shadow-box mt-40 p-30">
			<div class="error-container">
				<div class="error-log-head flex-wrap gap-20">


					<div class="heading mt-0 mb-0"><?php esc_html_e('Debug Log', 'gsheetconnector-for-fluentform'); ?>
					</div>
					<?php
					$gscfff_debug_log_file = WP_CONTENT_DIR . '/debug.log';

					$gscfff_log_lines = file($gscfff_debug_log_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
					if (!empty($gscfff_log_lines)): ?>

						<div class="errorlog-button-list">
							<span class="errorlog-loading"></span>
							<button type="button" id="gsc-clear-logs" class="button btn-logs gscfff-clear-content-logs">
								<?php esc_html_e('Clear Logs', 'gsheetconnector-for-fluentform'); ?>
							</button>
							<button type="button" class="button button-primary" id="gscfff-csv-info">
								<?php esc_html_e('Download CSV', 'gsheetconnector-for-fluentform'); ?>
							</button>
							<button type="button" class="button btn-logs" id="gscfff-copy-logs-info">
								<?php esc_html_e('Copy Logs', 'gsheetconnector-for-fluentform'); ?>
							</button>
							<div class="gsc-copy-msg gsdf-gsc-copy-msg d-none">
								<?php esc_html_e('Copied successfully.', 'gsheetconnector-for-fluentform'); ?></div>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<!-- Nonce used by all AJAX log actions (clear, copy, CSV export). -->
			<input type="hidden" name="gscfff-ajax-nonce" id="gscfff-ajax-nonce"
				value="<?php echo esc_attr(wp_create_nonce('gscfff-ajax-nonce')); ?>" />

			<div style="max-height:500px; overflow:auto;">
				<table class="widefat striped mt-30">
					<thead>
						<tr>
							<th><?php esc_html_e('Date', 'gsheetconnector-for-fluentform'); ?></th>
							<th><?php esc_html_e('Type', 'gsheetconnector-for-fluentform'); ?></th>
							<th><?php esc_html_e('Message', 'gsheetconnector-for-fluentform'); ?></th>
							<th><?php esc_html_e('File', 'gsheetconnector-for-fluentform'); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if (!empty($gscfff_log_rows)): ?>
							<?php foreach ($gscfff_log_rows as $gscfff_log_row): ?>
								<tr>
									<td><?php echo esc_html($gscfff_log_row['date']); ?></td>
									<td><?php echo esc_html($gscfff_log_row['type']); ?></td>
									<td><?php echo esc_html($gscfff_log_row['message']); ?></td>
									<td><?php echo esc_html($gscfff_log_row['file']); ?></td>
								</tr>
							<?php endforeach; ?>
						<?php else: ?>
							<tr>
								<td colspan="4" class="text-center">
									<?php esc_html_e('No error logs found.', 'gsheetconnector-for-fluentform'); ?></td>
							</tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

	</div>
</div>