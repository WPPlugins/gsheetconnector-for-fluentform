<?php

/**
 * Customize the WordPress admin footer text.
 *
 * Replaces the default footer text with a custom message encouraging users
 * to rate the "Fluent Forms GSheetConnector" plugin on WordPress.org.
 *
 * @return void
 * @since 1.0.0 Initial version
 */

function remove_footer_admin()
{
  ?>
  <p id="footer-left" class="alignleft">
    <?php echo esc_html("Please rate ", "gsheetconnector-for-fluentform"); ?><strong><?php echo esc_html('GSheetConnector for FluentForm', 'gsheetconnector-for-fluentform'); ?></strong>
    <a href="https://wordpress.org/support/plugin/gsheetconnector-for-fluentform/reviews/" target="_blank" rel="noopener noreferrer">★★★★★</a> on <a href="https://wordpress.org/support/plugin/gsheetconnector-for-fluentform/reviews/" target="_blank"
      rel="noopener"><?php echo esc_html("WordPress.org", 'gsheetconnector-for-fluentform'); ?></a>
    <?php echo esc_html(__('to help us spread the word.', 'gsheetconnector-for-fluentform')); ?>
  </p>
  <?php
}
add_filter('admin_footer_text', 'remove_footer_admin');

?>
<div class="gsheetconnect-footer-promotion">
  <p><?php echo esc_html(__('Made with ♥ by the GSheetConnector Team', 'gsheetconnector-for-fluentform')); ?></p>
  <ul class="gsheetconnect-footer-promotion-links">
    <li> <a href="https://www.gsheetconnector.com/support"
        target="_blank"><?php echo esc_html(__('Support', 'gsheetconnector-for-fluentform')); ?></a> </li>
    <li> <a href="https://www.gsheetconnector.com/docs/fluent-forms-gsheetconnector"
        target="_blank"><?php echo esc_html(__('Docs', 'gsheetconnector-for-fluentform')); ?></a> </li>
    <li> <a href="https://www.facebook.com/gsheetconnectorofficial"
        target="_blank"><?php echo esc_html(__('VIP Circle', 'gsheetconnector-for-fluentform')); ?> </a> </li>
    <li> <a
        href="https://profiles.wordpress.org/westerndeal/#content-plugins"><?php echo esc_html(__('Free Plugins', 'gsheetconnector-for-fluentform')); ?></a>
    </li>
  </ul>
  <ul class="gsheetconnect-footer-promotion-social">
    <li> <a href="https://www.facebook.com/gsheetconnectorofficial" target="_blank"> <i class="fa-brands fa-facebook"
          aria-hidden="true"></i> </a> </li>
    <li> <a href="https://www.instagram.com/gsheetconnector/" target="_blank"> <i class="fa-brands fa-instagram"
          aria-hidden="true"></i> </a> </li>
    <li> <a href="https://www.linkedin.com/in/abdullah17/" target="_blank"> <i class="fa-brands fa-linkedin"
          aria-hidden="true"></i> </a> </li>
    <li> <a href="https://twitter.com/gsheetconnector?lang=en" target="_blank"> <i class="fa-brands fa-x-twitter"
          aria-hidden="true"></i> </a> </li>
    <li> <a href="https://www.youtube.com/@GSheetConnector" target="_blank"> <i class="fa-brands fa-youtube"
          aria-hidden="true"></i> </a> </li>
  </ul>
</div>