<?php if (! defined('ABSPATH')) {
	exit; // Exit if accessed directly
}
/**
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
 */
$gscfff_privacy_settings = get_option('gscfff_free_privacy_settings', array(
	'privacy'  => array('enabled' => 1, 'text' => '', 'page_id' => 0),
	'gdpr'     => array('enabled' => 1, 'text' => '', 'page_id' => 0),
	'branding' => array('enabled' => 1, 'display' => 'visible', 'nofollow' => 1),
));

$gscfff_privacy = wp_parse_args($gscfff_privacy_settings['privacy'] ?? array(), array(
	'enabled' => 1,
	'text'    => '',
	'page_id' => 0,
));

$gscfff_gdpr = wp_parse_args($gscfff_privacy_settings['gdpr'] ?? array(), array(
	'enabled' => 1,
	'text'    => '',
	'page_id' => 0,
));

$gscfff_branding = wp_parse_args(
	isset($gscfff_privacy_settings['branding']) && is_array($gscfff_privacy_settings['branding'])
		? $gscfff_privacy_settings['branding']
		: array(),
	array('enabled' => 1, 'display' => 'visible', 'nofollow' => 1)
);

$gscfff_google_link = '<a href="' . esc_url('https://policies.google.com/privacy') . '" target="_blank" rel="noopener noreferrer">'
	. esc_html__('Privacy Policy', 'gsheetconnector-for-fluentform') . '</a>';

$gscfff_gsc_link = '<a href="' . esc_url('https://www.gsheetconnector.com/privacy-policy') . '" target="_blank" rel="noopener noreferrer">'
	. esc_html__('GSheetConnector Privacy Policy', 'gsheetconnector-for-fluentform') . '</a>';

$gscfff_default_privacy_text  = '<p><strong>' . esc_html__('Contact Form Submissions and Google Sheets Integration', 'gsheetconnector-for-fluentform') . '</strong></p>';
$gscfff_default_privacy_text .= '<p>' . esc_html__('When you submit an inquiry through our website\'s contact forms, we collect the personal information you provide, such as your name, email address, phone number, and message details, for the purpose of processing your submission, responding to your inquiry, and providing relevant support.', 'gsheetconnector-for-fluentform') . '</p>';

$gscfff_default_privacy_text .= '<p><strong>' . esc_html__('Use of Third-Party Services', 'gsheetconnector-for-fluentform') . '</strong></p>';
$gscfff_default_privacy_text .= '<p>' . esc_html__('To manage and process form submissions, we may use the following third-party services:', 'gsheetconnector-for-fluentform') . '</p>';
$gscfff_default_privacy_text .= '<ul>';
$gscfff_default_privacy_text .= '<li><strong>' . esc_html__('Google Sheets (Google LLC):', 'gsheetconnector-for-fluentform') . '</strong> '
	. esc_html__('When a form is connected to Google Sheets, the submitted information may be transmitted to and stored in the connected Google spreadsheet. This allows us to organize submissions, manage inquiries, and follow up on requests. Google\'s handling of personal information is described in its', 'gsheetconnector-for-fluentform')
	. ' ' . $gscfff_google_link . '.</li>';
$gscfff_default_privacy_text .= '<li><strong>' . esc_html__('GSheetConnector:', 'gsheetconnector-for-fluentform') . '</strong> '
	. esc_html__('We use GSheetConnector to integrate supported website forms with Google Sheets. The integration facilitates the transfer of form submission data between the website and the connected Google services. For more information about GSheetConnector\'s data handling practices, please review the', 'gsheetconnector-for-fluentform')
	. ' ' . $gscfff_gsc_link . '.</li>';
$gscfff_default_privacy_text .= '</ul>';

$gscfff_default_privacy_text .= '<p><strong>' . esc_html__('Data Sharing and Retention', 'gsheetconnector-for-fluentform') . '</strong></p>';
$gscfff_default_privacy_text .= '<p>' . esc_html__('We do not sell personal information collected through our contact forms. Access to submitted information is limited to authorized personnel and service providers as necessary for the purposes described in this policy.', 'gsheetconnector-for-fluentform') . '</p>';
$gscfff_default_privacy_text .= '<p>' . esc_html__('We retain personal information only for as long as reasonably necessary to fulfill the purpose for which it was collected, provide support, maintain relevant records, or comply with applicable legal obligations. When the information is no longer required, we take appropriate steps to delete it, subject to applicable retention requirements.', 'gsheetconnector-for-fluentform') . '</p>';

$gscfff_default_privacy_text .= '<p><strong>' . esc_html__('Your Privacy Rights', 'gsheetconnector-for-fluentform') . '</strong></p>';
$gscfff_default_privacy_text .= '<p>' . esc_html__('Depending on your location and applicable data protection laws, you may have the right to request access to, correction of, or deletion of your personal information, or to object to or restrict certain processing activities. To exercise applicable rights or ask questions about how your information is handled, please contact us using the contact details provided on this website.', 'gsheetconnector-for-fluentform') . '</p>';

$gscfff_default_gdpr_text = esc_html__('Your form submission will be securely sent to and stored in Google Sheets to help us process your request and respond to your inquiry.', 'gsheetconnector-for-fluentform');



$gscfff_privacy_text = $gscfff_privacy['text'] ?: $gscfff_default_privacy_text;
$gscfff_gdpr_text    = $gscfff_gdpr['text'] ?: $gscfff_default_gdpr_text;

?>
<div class="wrap w-100 m-0 gs-form" id="opener">
	<div class="system-general_setting inner-wrap w-100 bg-white p-40" id="googlesheet">
		<div class="gs-form opacity-down">
			<div class="gsc-access-wrapper">
				<div>
					<div class="heading mt-0">
						<?php echo esc_html__('GDPR & Privacy Policy', 'gsheetconnector-for-fluentform'); ?>
					</div>
					<p><?php echo esc_html__('Manage the notices displayed on your connected forms and your website’s Privacy Policy page. Customize the messages to explain how submitted information may be used and stored.', 'gsheetconnector-for-fluentform'); ?></p>


					<div class="gsc-setting-text justify-between align-center pt-15 pb-15 mt-30 bg-white">
						<div class="d-flex justify-between">
							<div>
								<div class="systemifo fw-600 text-dark">
									<?php echo esc_html__('Enable GDPR Notice', 'gsheetconnector-for-fluentform'); ?>
								</div>
								<label for="gscfff_gdpr_enable" class="fw-400">
									<?php echo esc_html__('Display a notice below Fluent forms connected to Google Sheets through GSheetConnector.', 'gsheetconnector-for-fluentform'); ?>
								</label>
							</div>
							<div>
								<input type="hidden" name="gscfff_gdpr_enable" value="0">
								<div class="custom-check">
									<input type="checkbox"
										class="check-toggle"
										id="gscfff_gdpr_enable"
										name="gscfff_gdpr_enable"
										value="1"
										<?php checked((int) $gscfff_gdpr['enabled'], 1); ?>>
									<label for="gscfff_gdpr_enable" class="button-toggle"></label>
								</div>
							</div>

						</div>
						<div class="gdpr-section">

							<!-- GDPR Notice Text -->
							<div class="mb-30 mt-30">
								<?php
								wp_editor(
									$gscfff_gdpr_text,
									'gscfffgdprtext',
									array(
										'textarea_name' => 'gscfff_gdpr_text',
										'textarea_rows' => 6,

										'media_buttons' => false,
										'teeny'         => false,
										'quicktags'     => false,
										'tinymce'       => array(
											'toolbar1' => 'bold,italic,underline,link,unlink',
											'toolbar2' => '',
										),
									)
								);
								?>

								<p class="gsc-hint mt-10">
									<?php echo esc_html__('You can customize this message using the text editor below. The notice is displayed only when this setting is enabled.', 'gsheetconnector-for-fluentform'); ?>
								</p>
							</div>
						</div>

					</div>
					<div class="gsc-setting-text justify-between align-center pt-15 pb-15 mt-30 bg-white">
						<div class="d-flex justify-between">
							<div>
								<div class="systemifo fw-600 text-dark">
									<?php esc_html_e('Enable “Powered by GSheetConnector” credit', 'gsheetconnector-for-fluentform'); ?>
								</div>
								<label for="gscfff_branding_enable" class="fw-400">
									<?php esc_html_e('Show a small credit link below your Fluent forms.', 'gsheetconnector-for-fluentform'); ?>
								</label>
							</div>
							<div>
								<div class="custom-check">
									<input type="checkbox"
										class="check-toggle"
										id="gscfff_branding_enable"
										name="gscfff_branding_enable"
										value="1"
										<?php checked((int) $gscfff_branding['enabled'], 1); ?>>
									<label for="gscfff_branding_enable" class="button-toggle"></label>
								</div>
							</div>
						</div>

						<div class="gsc-branding-section <?php echo empty($gscfff_branding['enabled']) ? 'd-none' : ''; ?>">

							<!-- Preview -->
							<div class="mb-30 mt-30 msg-inner gs-info-box-blue text-dark fw-600 mt-10 mb-10">
								<div class="gsc-branding-preview">
									<?php esc_html_e('Powered by', 'gsheetconnector-for-fluentform'); ?>
									<a href="https://www.gsheetconnector.com/" target="_blank" rel="noopener noreferrer">GSheetConnector ↗</a>
								</div>
								<p class="gsc-hint mt-10 mb-0">
									<?php esc_html_e('Preview of the branding credit', 'gsheetconnector-for-fluentform'); ?>
								</p>
							</div>

							<!-- Display -->
							<div class="mb-30 mt-30">
								<div class="systemifo fw-600 text-dark mb-10">
									<?php esc_html_e('Display', 'gsheetconnector-for-fluentform'); ?>
								</div>
								<label class="d-block mb-10">
									<input type="radio" name="gscfff_branding_display" value="visible"
										<?php checked($gscfff_branding['display'], 'visible'); ?>>
									<?php esc_html_e('Visible beneath the form notice', 'gsheetconnector-for-fluentform'); ?>
								</label>
								<label class="d-block">
									<input type="radio" name="gscfff_branding_display" value="hidden"
										<?php checked($gscfff_branding['display'], 'hidden'); ?>>
									<?php esc_html_e('Hidden', 'gsheetconnector-for-fluentform'); ?>
								</label>
							</div>

							<!-- nofollow -->
							<div class="mb-30 mt-30">
								<label class="d-block">
									<input type="checkbox" name="gscfff_branding_nofollow" value="1"
										<?php checked((int) $gscfff_branding['nofollow'], 1); ?>>
									<?php esc_html_e('Add rel="nofollow" to the branding link', 'gsheetconnector-for-fluentform'); ?>
								</label>
							</div>

						</div>
					</div>
					<div class="gsc-setting-text justify-between align-center pt-15 pb-15 mt-30 bg-white">
						<div class="d-flex justify-between">
							<div>
								<div class="systemifo fw-600 text-dark">
									<?php echo esc_html__('Enable Privacy Policy Notice', 'gsheetconnector-for-fluentform'); ?>
								</div>
								<label for="gscfff_privacy_enable" class="fw-400">
									<?php echo esc_html__('Choose where to display a privacy notice on your website’s designated Privacy Policy page.', 'gsheetconnector-for-fluentform'); ?>
								</label>
							</div>
							<div>
								<input type="hidden" name="gscfff_privacy_enable" value="0">
								<div class="custom-check">
									<input type="checkbox"
										class="check-toggle"
										id="gscfff_privacy_enable"
										name="gscfff_privacy_enable"
										value="1"
										<?php checked((int) $gscfff_privacy['enabled'], 1); ?>>
									<label for="gscfff_privacy_enable" class="button-toggle"></label>
								</div>
							</div>
						</div>
						<div class="gdpr-privacy-section">
							<div class="mb-30 mt-30">
								<div class="gsc-privacy-policy-display">
									<div class="systemifo fw-600 text-dark mb-10">
										<?php esc_html_e('Display On', 'gsheetconnector-for-fluentform'); ?>
									</div>
									<?php
									$gscfff_privacy_page_id  = (int) get_option('wp_page_for_privacy_policy');
									$gscfff_privacy_page_url = $gscfff_privacy_page_id
										? get_permalink($gscfff_privacy_page_id)
										: '';
									?>
									<?php if ($gscfff_privacy_page_url) : ?>
										<div class="d-flex justify-between">
											<p class="gsc-description">
												<?php esc_html_e(
													'Shown on your website’s designated Privacy Policy page.',
													'gsheetconnector-for-fluentform'
												); ?>
											</p>
											<a
												href="<?php echo esc_url($gscfff_privacy_page_url); ?>"
												target="_blank"
												rel="noopener noreferrer"
												class="gsc-privacy-policy-link">
												<?php esc_html_e('View Privacy Policy Page', 'gsheetconnector-for-fluentform'); ?>
											</a>
										</div>
									<?php else : ?>
										<p class="gsc-description">
											<?php esc_html_e(
												'No Privacy Policy page has been selected. Please configure one in Settings → Privacy.',
												'gsheetconnector-for-fluentform'
											); ?>
										</p>

									<?php endif; ?>
								</div>
							</div>
							<div class="mb-30 mt-30">
								<?php
								wp_editor(
									$gscfff_privacy_text,
									'gscfffprivacytext',
									array(
										'textarea_name' => 'gscfff_privacy_text',
										'textarea_rows' => 6,
										'media_buttons' => false,
										'teeny'         => false,
										'quicktags'     => false,
										'tinymce'       => array(
											'toolbar1' => 'bold,italic,underline,link,unlink',
											'toolbar2' => '',
										),
									)
								);
								?>
								<p class="gsc-hint mt-10">
									<?php echo esc_html__('Customize this message to match your website’s data practices. The notice is displayed according to the setting selected above.', 'gsheetconnector-for-fluentform'); ?>
								</p>
							</div>
						</div>
					</div>

				</div>
				<div class="gsc-access-info">
					<div class='para-heading fw-700 mb-20'><?php esc_html_e('GDPR Notices', 'gsheetconnector-for-fluentform'); ?></div>
					<div class="gsc-preview-wrap">

						<div class="mb-10">

							<label class="mb-10">
								<?php esc_html_e('Form Preview', 'gsheetconnector-for-fluentform'); ?>
							</label>

							<select id="gscfff_preview_form" class="gsc-select">
								<?php
								global $wpdb;

								$gscfff_forms = $wpdb->get_results(
									"SELECT id, title FROM {$wpdb->prefix}fluentform_forms WHERE status = 'published' ORDER BY id ASC"
								);

								if (! empty($gscfff_forms)) :
									foreach ($gscfff_forms as $gscfff_index => $gscfff_form) :
								?>
										<option
											value="<?php echo esc_attr($gscfff_form->id); ?>"
											<?php selected(0, $gscfff_index); ?>>
											<?php echo esc_html($gscfff_form->title); ?>
										</option>
									<?php
									endforeach;
								else :
									?>
									<option value=""><?php echo esc_html__('No forms found', 'gsheetconnector-for-fluentform'); ?></option>
								<?php
								endif;
								?>
							</select>
						</div>
						<div id="gscfff_form_preview">
							<div class="gscfff-loader-preview"></div>
							<?php
							if (! empty($gscfff_forms)) {
								$gscfff_form_html = do_shortcode(
									'[fluentform id="' . absint($gscfff_forms[0]->id) . '"]'
								);

								// Remove the "Basic Fields" heading from the preview.
								$gscfff_form_html = preg_replace(
									'/<h[1-6][^>]*>\s*Basic Fields\s*<\/h[1-6]>/i',
									'',
									$gscfff_form_html
								);

								// Form markup is generated and escaped by Fluent Forms; kses would strip form controls.
								echo $gscfff_form_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							} else {
							?>
								<p>
									<?php
									esc_html_e(
										'No Fluent forms found.',
										'gsheetconnector-for-fluentform'
									);
									?>
								</p>
							<?php
							}
							?>
						</div>
					</div>
				</div>
			</div>
			<div class="text-right mt-30">
				<span class="gscfff_privacy_loder"></span>
				<input type="button" class="btn btn-primary"
					name="gscfff_privacy_save" id="gscfff_privacy_save"
					value="<?php echo esc_html__('Save Settings', 'gsheetconnector-for-fluentform'); ?>" />
				<div id="gscfff-privacy-popup" class="gsc-msg gsc-success d-none fw-400 text-dark text-center pt-10 pb-10 manual-margin">
					<?php echo esc_html__('Save Settings successfully.', 'gsheetconnector-for-fluentform'); ?>
				</div>
			</div>
			<input type="hidden" name="gscfff-privacy-setting-ajax-nonce" id="gscfff-privacy-setting-ajax-nonce"
				value="<?php echo esc_attr(wp_create_nonce('gscfff-privacy-setting-ajax-nonce')); ?>" />
		</div>
	</div>
</div>