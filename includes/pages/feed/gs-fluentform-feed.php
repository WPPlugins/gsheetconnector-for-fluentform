<?php
/*
 * Google Sheet configuration and settings page
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit();
}

global $wpdb;

// Fetch fluentform Forms from the frm_forms table
$gsc_ff_forms = $wpdb->get_results("SELECT id, title FROM {$wpdb->prefix}fluentform_forms", OBJECT);
$feed = $wpdb->prefix . 'postmeta';
$feedList = $wpdb->get_results(
    $wpdb->prepare(
        "SELECT * 
         FROM {$wpdb->postmeta}
         WHERE meta_value = %s",
        'gscfff_fluentform_feeds'
    ),
    OBJECT
);

// Check if the user is authenticated
$authenticated = get_option('gscfff_fluentform_token');
// $authenticatedManual = get_option('fluentform_token_manual');
$gscfff_fluentform_manual_setting = get_option('gscfff_fluentform_manual_setting');
$gsc_ff_is_valid = get_option('gscfff_fluentform_verify');
$show_setting = 0;
$selected_method = '';

if ($gscfff_fluentform_manual_setting == 0) {
    $selected_method = esc_html('Use Existing Client/Secret Key (Auto Google API Configuration)', 'gsheetconnector-for-fluentform');
} elseif ($gscfff_fluentform_manual_setting == 1) {
    $selected_method = esc_html('Use Manual Client/Secret Key (Use Your Google API Configuration)', 'gsheetconnector-for-fluentform');
} elseif ($gscfff_fluentform_manual_setting == 2) {
    $selected_method = esc_html('Service Account (Recommended)', 'gsheetconnector-for-fluentform');
}

// Check if the user is authenticated when saving existing API method
if ((!empty($authenticated) && $gsc_ff_is_valid == 'valid' && $gscfff_fluentform_manual_setting == 0)) {
    $show_setting = 1;
}

// Check if the user is authenticated when saving manual API method
elseif (!empty($authenticatedManual) && $gsc_ff_is_valid == 'valid' && $gscfff_fluentform_manual_setting == 1) {
    $show_setting = 1;
} elseif ($gscfff_fluentform_manual_setting == 2 && $gsc_ff_is_valid == 'valid') {
    $show_setting = 1;
} else {
    ?>
    <?php
    if ($gscfff_fluentform_manual_setting == 0) {
        $selected_method = __('Use Existing Client/Secret Key (Recommended if handling small data sets).', 'gsheetconnector-for-fluentform'); ?>
        <div class="msg warning-msg">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <p>
                <strong><?php esc_html_e('Make Sure, your selected Method is:', 'gsheetconnector-for-fluentform'); ?></strong>
                <?php echo esc_html($selected_method); ?>
                <br><br>
                <strong><?php esc_html_e('Important:', 'gsheetconnector-for-fluentform'); ?></strong>
                <?php esc_html_e("It looks like you haven't configured this yet.", 'gsheetconnector-for-fluentform'); ?>
                <a href="admin.php?page=gf_googlesheet&tab=integration" target="_blank">
                    <?php esc_html_e('Click here to configure it now.', 'gsheetconnector-for-fluentform'); ?>
                </a>
                <br>
                <strong><?php esc_html_e('Please', 'gsheetconnector-for-fluentform'); ?></strong>
                <?php esc_html_e('refer to', 'gsheetconnector-for-fluentform'); ?>
                <a href="#" target="_blank">
                    <?php esc_html_e('this guide', 'gsheetconnector-for-fluentform'); ?>
                </a>
                <?php esc_html_e('for setup instructions.', 'gsheetconnector-for-fluentform'); ?>
                <br>
                <?php esc_html_e('You must authenticate using your Google Account with', 'gsheetconnector-for-fluentform'); ?>
                <strong><?php esc_html_e('Google Drive and Google Sheets', 'gsheetconnector-for-fluentform'); ?></strong>
                <?php esc_html_e('permissions to enable and complete the configuration settings.', 'gsheetconnector-for-fluentform'); ?>
            </p>
        </div>
        <?php
    } elseif ($gscfff_fluentform_manual_setting == 1) {
        $selected_method = __('Use Manual Client/Secret Key (Recommended if using Google Workspace).', 'gsheetconnector-for-fluentform'); ?>
        <div class="msg warning-msg">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <p>
                <strong><?php esc_html_e('Make Sure, your selected Method is:', 'gsheetconnector-for-fluentform'); ?></strong>
                <?php echo esc_html($selected_method); ?>
                <br><br>
                <strong><?php esc_html_e('Important:', 'gsheetconnector-for-fluentform'); ?></strong>
                <?php esc_html_e("It looks like you haven't configured this yet.", 'gsheetconnector-for-fluentform'); ?>
                <a href="admin.php?page=gf_googlesheet&tab=integration" target="_blank">
                    <?php esc_html_e('Click here to configure it now.', 'gsheetconnector-for-fluentform'); ?>
                </a>
                <br>
                <strong><?php esc_html_e('Please', 'gsheetconnector-for-fluentform'); ?></strong>
                <?php esc_html_e('refer to', 'gsheetconnector-for-fluentform'); ?>
                <a href="#" target="_blank">
                    <?php esc_html_e('this guide', 'gsheetconnector-for-fluentform'); ?>
                </a>
                <?php esc_html_e('for setup instructions.', 'gsheetconnector-for-fluentform'); ?>
                <br>
                <?php esc_html_e('You must authenticate using your Google Account with', 'gsheetconnector-for-fluentform'); ?>
                <strong><?php esc_html_e('Google Drive and Google Sheets', 'gsheetconnector-for-fluentform'); ?></strong>
                <?php esc_html_e('permissions to enable and complete the configuration settings.', 'gsheetconnector-for-fluentform'); ?>
            </p>
        </div>
        <?php
    } elseif ($gscfff_fluentform_manual_setting == 2) {
        $selected_method = __('Service Account (Recommended if using a personal Google Account).', 'gsheetconnector-for-fluentform'); ?>
        <div class="msg warning-msg">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <p>
                <strong><?php esc_html_e('Make Sure, your selected Method is:', 'gsheetconnector-for-fluentform'); ?></strong>
                <?php echo esc_html($selected_method); ?>
                <br><br>
                <strong><?php esc_html_e('Please', 'gsheetconnector-for-fluentform'); ?></strong>
                <?php esc_html_e('refer to', 'gsheetconnector-for-fluentform'); ?>
                <a href="#" target="_blank">
                    <?php esc_html_e('this guide', 'gsheetconnector-for-fluentform'); ?>
                </a>
                <?php esc_html_e('for setup instructions.', 'gsheetconnector-for-fluentform'); ?>
                <br>
                <strong><?php esc_html_e('Important:', 'gsheetconnector-for-fluentform'); ?></strong>
                <?php esc_html_e("It looks like you haven't configured this yet.", 'gsheetconnector-for-fluentform'); ?>
                <a href="admin.php?page=gf_googlesheet&tab=integration" target="_blank">
                    <?php esc_html_e('Click here to configure it now.', 'gsheetconnector-for-fluentform'); ?>
                </a>
            </p>
        </div>
        <?php
    }
?>
<?php
}

if ($show_setting == 1) { ?>

    <!-- Feed message display block -->
    <div class="feed-error-message" style="display:none;"></div>
    <div class="feed-success-message" style="display:none;"></div>
    <div class="card-wp">
        <div class="gscfff-main">
            <div class="gscfff-row">
                <div>
                    <button class="gscfff-btn" id="add-new-feed">
                        <?php echo esc_html('Add Feeds', 'gsheetconnector-for-fluentform'); ?>
                    </button>
                    <button class="gscfff-close-btn" id="close-feed" style="display:none">
                        <?php echo esc_html('Close Feeds', 'gsheetconnector-for-fluentform'); ?>
                    </button>
                </div>
                <div class="gsc-fluent-feed">
                    <div class="add-feed-form">
                        <form method="post">
                            <label
                                for="feed_name"><?php echo esc_html('Feed Name', 'gsheetconnector-for-fluentform'); ?></label>
                            <input type="text" id="feed_name" class="feedName" name="feed_name" />

                            <label
                                for="gsc-fluentform_form_select"><?php echo esc_html('Select Form:', 'gsheetconnector-for-fluentform'); ?></label>
                            <select id="gsc-fluentform_form_select" name="gsc-fluentforms" class="gsc-fluentforms">
                                <option value=""><?php echo esc_html('Select Form', 'gsheetconnector-for-fluentform'); ?>
                                </option>

                                <?php
                                // Display fetched fluentform Forms
                                if (!empty($gsc_ff_forms)) {
                                    foreach ($gsc_ff_forms as $gsc_ff_form) { ?>
                                        <option value="<?php echo esc_attr($gsc_ff_form->id); ?>">
                                            <?php echo esc_html($gsc_ff_form->title); ?>
                                        </option>
                                    <?php }
                                }
                                ?>
                            </select>

                            <input type="hidden" name="gscfff-ajax-nonce" id="gscfff-ajax-nonce"
                                value="<?php echo esc_attr(wp_create_nonce('gscfff-ajax-nonce')); ?>" />
                            <input type="button" name="execute-submit-feed-fluentform" class="gsc-fluentform-sub-btn"
                                value="<?php echo esc_html('Submit', 'gsheetconnector-for-fluentform'); ?>">
                            <span class="gscfff-fetch-load">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
                        </form>
                    </div>
                </div>
            </div>
            <div class="gscfff-fluentform-feeds-list">
                <table style="border:'0'" id="gsc-fluentformformtable">
                    <?php
                    if (!empty($feedList)) {
                        ?>
                        <tr>
                            <th><?php echo esc_html('Sr No', 'gsheetconnector-for-fluentform'); ?></th>
                            <th><?php echo esc_html('Form ID', 'gsheetconnector-for-fluentform'); ?></th>
                            <th><?php echo esc_html('Feed Name', 'gsheetconnector-for-fluentform'); ?></th>
                            <th><?php echo esc_html('Form Name', 'gsheetconnector-for-fluentform'); ?></th>
                            <th><?php echo esc_html('Edit', 'gsheetconnector-for-fluentform'); ?></th>
                            <th><?php echo esc_html('Delete', 'gsheetconnector-for-fluentform'); ?></th>
                            <th><?php echo esc_html('View', 'gsheetconnector-for-fluentform'); ?></th>
                        </tr>

                        <?php
                        foreach ($feedList as $key => $value) {
                            // Fetch the post title (page name)
                            $post_title = get_the_title($value->post_id);
                            // Fetch the form name from the frm_forms table
                            $form_id = $value->post_id;
                            $form_name = $wpdb->get_var($wpdb->prepare("SELECT title FROM {$wpdb->prefix}fluentform_forms WHERE id = %d", $form_id));
                            $embed_pages = get_pages_with_fluentform_shortcode($form_id);
                            ?>
                            <tr id="feed-<?php echo esc_attr($value->meta_id); ?>">
                                <td><?php echo esc_html($key + 1); ?></td>
                                <td><?php echo esc_html($value->post_id); ?></td>
                                <td>
                                    <div class="feed-info">
                                        <div class="feed-title"><?php echo esc_html($value->meta_key); ?></div>
                                    </div>
                    </div> <!-- Feed Info #end -->
                    </td>
                    <td><?php echo esc_html($form_name); ?></td> <!-- New Column for Form Name -->
                    <td><a
                            href="?page=fluentform-google-sheet-config&tab=google-sheet&form_id=<?php echo esc_attr($value->post_id); ?>&feed_id=<?php echo esc_attr($value->meta_id); ?>"><i
                                class="fa-regular fa-pen-to-square"></i></a></td>
                    <td>
                        <a href="#" data-feed-id="<?php echo esc_attr($value->meta_id); ?>" class="delete gscfff-gs-btn delete-feed">
                            <i class="fa-regular fa-trash-can"></i></a>
                    </td>
                    <td><a href="<?php echo esc_url(home_url('/?fluent_forms_pages=1&design_mode=1&preview_id=' . $form_id . '#gscfff_preview')); ?>"
                            target="_blank">

                            <i class="fa-regular fa-eye"></i></a></td>
                    </tr>
                    <?php
                        }
                    } else {
                        ?>
                <tr>
                    <td colspan="4">
                        <h3><?php echo esc_html('No feeds found', 'gsheetconnector-for-fluentform'); ?></h3>
                    </td>
                </tr>
                <?php
                    }
                    ?>
            </table>
        </div>
    </div>
    </div>
    <?php
}

/**
 * Get all pages and posts containing the specific FluentForm shortcode.
 *
 * @param int $form_id The ID of the FluentForm.
 * @return array List of posts/pages containing the shortcode.
 */

function get_pages_with_fluentform_shortcode($form_id)
{
    $shortcode = '[fluentform id="' . $form_id . '"]';
    $pages = get_posts([
        'post_type' => ['page', 'post'], // Include more post types if needed
        'post_status' => 'publish',
        'posts_per_page' => -1,
        's' => $shortcode, // Search content for the shortcode
    ]);
    return $pages;
}

?>