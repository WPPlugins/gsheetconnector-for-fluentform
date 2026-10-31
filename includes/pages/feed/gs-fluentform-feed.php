<?php
/*
 * Google Sheet configuration and settings page
 * @since 1.0.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit();
}
/**
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
 */

global $wpdb;

// Use Fluent Forms' built-in query builder
$gscfff_forms = wpFluent()->table('fluentform_forms')
    ->select(['id', 'title'])
    ->get();
// Custom table
$gscfff_table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';

// P3: legacy post-meta back-fill runs only until the one-time migration has
// completed (GSCFFF_Feed_Service::maybe_migrate_old_postmeta on init). It no
// longer executes on every Feeds-list render.
if (! get_option('gscfff_options_migrated')) {

    $gscfff_feedList = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT post_id, meta_key, meta_value
             FROM {$wpdb->postmeta}
             WHERE meta_key = %s",
            'gscfff_fluentform_feeds'
        )
    );

    foreach ((array) $gscfff_feedList as $gscfff_row) {

        $gscfff_form_id   = (int) $gscfff_row->post_id;
        $gscfff_feed_name = sanitize_text_field($gscfff_row->meta_key);

        //  Check if already exists
        $gscfff_exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}gscfff_fluentforms_db_settings WHERE form_id = %d AND feed_name = %s",
                $gscfff_form_id,
                $gscfff_feed_name
            )
        );

        if (!$gscfff_exists) {
            // Insert
            $wpdb->insert(
                $gscfff_table_name,
                array(
                    'form_id'   => $gscfff_form_id,
                    'feed_name' => $gscfff_feed_name,
                    'status'    => 1,
                ),
                array('%d', '%s', '%d')
            );
        }
    }
}


// Check if the user is authenticated
$gscfff_authenticated = get_option('gscfff_fluentform_token');
$gscfff_fluentform_manual_setting = get_option('gscfff_fluentform_manual_setting');
$gscfff_is_valid = get_option('gscfff_fluentform_verify');
$gscfff_show_setting = 0;
$gscfff_selected_method = '';

if ($gscfff_fluentform_manual_setting === '0') {
    $gscfff_selected_method = esc_html__('Existing Client / Secret Key (Auto Setup)', 'gsheetconnector-for-fluentform');
}

// Check if the user is authenticated when saving existing API method
if ((!empty($gscfff_authenticated) && $gscfff_is_valid == 'valid' && $gscfff_fluentform_manual_setting == 0)) {
    $gscfff_show_setting = 1;
} else {
?>
    <?php
    if ($gscfff_fluentform_manual_setting == 0) {
        $gscfff_selected_method = esc_html__('Existing Client / Secret Key (Auto Setup).', 'gsheetconnector-for-fluentform'); ?>
        <div class="wrap w-100 m-0">
            <div class="inner-wrap  w-100 bg-white p-40">
                <div class="gsc-setup-alert">
                    <div class="gsc-alert-icon">
                        <svg width="30px" height="30px" viewBox="-0.5 0 25 25" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M18.2202 21.25H5.78015C5.14217 21.2775 4.50834 21.1347 3.94373 20.8364C3.37911 20.5381 2.90402 20.095 2.56714 19.5526C2.23026 19.0101 2.04372 18.3877 2.02667 17.7494C2.00963 17.111 2.1627 16.4797 2.47015 15.92L8.69013 5.10999C9.03495 4.54078 9.52077 4.07013 10.1006 3.74347C10.6804 3.41681 11.3346 3.24518 12.0001 3.24518C12.6656 3.24518 13.3199 3.41681 13.8997 3.74347C14.4795 4.07013 14.9654 4.54078 15.3102 5.10999L21.5302 15.92C21.8376 16.4797 21.9907 17.111 21.9736 17.7494C21.9566 18.3877 21.7701 19.0101 21.4332 19.5526C21.0963 20.095 20.6211 20.5381 20.0565 20.8364C19.4919 21.1347 18.8581 21.2775 18.2202 21.25V21.25Z" stroke="#9a3412" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                            <path d="M10.8809 17.15C10.8809 17.0021 10.9102 16.8556 10.9671 16.7191C11.024 16.5825 11.1074 16.4586 11.2125 16.3545C11.3175 16.2504 11.4422 16.1681 11.5792 16.1124C11.7163 16.0567 11.8629 16.0287 12.0109 16.03C12.2291 16.034 12.4413 16.1021 12.621 16.226C12.8006 16.3499 12.9398 16.5241 13.0211 16.7266C13.1023 16.9292 13.122 17.1512 13.0778 17.3649C13.0335 17.5786 12.9272 17.7745 12.7722 17.9282C12.6172 18.0818 12.4203 18.1863 12.2062 18.2287C11.9921 18.2711 11.7703 18.2494 11.5685 18.1663C11.3666 18.0833 11.1938 17.9426 11.0715 17.7618C10.9492 17.5811 10.8829 17.3683 10.8809 17.15ZM11.2409 14.42L11.1009 9.20001C11.0876 9.07453 11.1008 8.94766 11.1398 8.82764C11.1787 8.70761 11.2424 8.5971 11.3268 8.5033C11.4112 8.40949 11.5144 8.33449 11.6296 8.28314C11.7449 8.2318 11.8697 8.20526 11.9959 8.20526C12.1221 8.20526 12.2469 8.2318 12.3621 8.28314C12.4774 8.33449 12.5805 8.40949 12.6649 8.5033C12.7493 8.5971 12.8131 8.70761 12.852 8.82764C12.8909 8.94766 12.9042 9.07453 12.8909 9.20001L12.7609 14.42C12.7609 14.6215 12.6808 14.8149 12.5383 14.9574C12.3957 15.0999 12.2024 15.18 12.0009 15.18C11.7993 15.18 11.606 15.0999 11.4635 14.9574C11.321 14.8149 11.2409 14.6215 11.2409 14.42Z" fill="#9a3412" />
                        </svg>
                    </div>
                    <div class="gsc-alert-content">
                        <div class="feed-alert-header"><?php esc_html_e('Google Sheets Setup Required', 'gsheetconnector-for-fluentform'); ?></div>
                        <p><?php esc_html_e('your selected Method is : ', 'gsheetconnector-for-fluentform'); ?><?php echo esc_html($gscfff_selected_method); ?></p>
                        <p><?php esc_html_e('To start sending form entries to Google Sheets, please connect your Google account first.', 'gsheetconnector-for-fluentform'); ?></p>
                        <ul>
                            <li><?php esc_html_e('✔ Click on the Sign in with Google button', 'gsheetconnector-for-fluentform'); ?></li>
                            <li><?php esc_html_e('✔ Log in using your Google account', 'gsheetconnector-for-fluentform'); ?></li>
                            <li><?php esc_html_e('✔ Select the Google account where your Sheets are stored', 'gsheetconnector-for-fluentform'); ?></li>
                            <li><?php esc_html_e('✔ Grant access to: Google Drive & Google Sheets', 'gsheetconnector-for-fluentform'); ?></li>
                            <li><?php esc_html_e('✔ Save the authentication code if prompted', 'gsheetconnector-for-fluentform'); ?></li>
                        </ul>
                        <a href="admin.php?page=fluentform-google-sheet-config&tab=integration" class="gsc-alert-btn link-hover-white">
                            <?php esc_html_e('Go to Integration Setup', 'gsheetconnector-for-fluentform'); ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php
    }
    ?>
<?php
}

if ($gscfff_show_setting == 1) { ?>
    <div class="wrap w-100 m-0">
        <div class="inner-wrap  w-100 bg-white p-40">
            <!-- Feed message display block -->
            <div class="feed-error-message feed-error-message gsc-msg gsc-error d-block fw-400 text-dark text-center pt-10 pb-10 d-none"></div>
           <div class="feed-success-message gsc-msg gsc-success d-block fw-400 text-dark text-center pt-10 pb-10 d-none"></div>
             <div class="card-wp">
                <div class="gscfff-main">
                    <div class="heading mt-0"> <?php echo esc_html(__('Sheet Sync Feeds', 'gsheetconnector-for-fluentform')); ?></div>
                    <p><?php echo esc_html(__("Create, connect, manage, and monitor how your form submissions are automatically synced to Google Sheets in real time.", 'gsheetconnector-for-fluentform')); ?>
                    <div class="gscfff-row">
                        <div>
                            <button class="gscfff-btn btn btn-primary gscfff-btn mt-20" id="add-new-feed">
                                <?php echo esc_html__('+ Add Form Feed', 'gsheetconnector-for-fluentform'); ?>
                            </button>
                            <button class="gscfff-close-btn btn btn-primary mt-20" id="close-feed" style="display:none">
                                <?php echo esc_html__('- Close Form Feed', 'gsheetconnector-for-fluentform'); ?>
                            </button>
                        </div>
                        <div class="gsc-fluent-feed shadow-box mt-50 p-30">
                            <div class="heading"> <?php echo esc_html(__('Create Sheet Sync Feeds', 'gsheetconnector-for-fluentform')); ?></div>
                            <p><?php echo esc_html(__("Select a form and give your feed a name to start syncing form submissions with Google Sheets in real time.", 'gsheetconnector-for-fluentform')); ?>
                            <div class="add-feed-form">
                                <form method="post">
                                    <div class="row">
                                        <div class="col-4">
                                            <div class="mr-10">
                                                <label
                                                    for="feed_name"><?php echo esc_html__('Feed Name', 'gsheetconnector-for-fluentform'); ?></label>
                                                <input type="text" id="feed_name" class="feedName form-control mt-5" name="feed_name" />
                                                <div class="input-msg d-none"><?php echo esc_html('Please fill out this field', 'gsheetconnector-for-fluentform'); ?></div>
                                            </div>
                                        </div>

                                        <div class="col-4">
                                            <div class="mr-10">
                                                <label
                                                    for="gsc-fluentform_form_select"><?php echo esc_html__('Select Form', 'gsheetconnector-for-fluentform'); ?></label>
                                                <div class="auto-select mt-5 w-100">
                                                    <select id="gsc-fluentform_form_select" name="gsc-fluentforms" class="gsc-fluentforms auto-select-display w-100">
                                                        <option value=""><?php echo esc_html('Select Form', 'gsheetconnector-for-fluentform'); ?>
                                                        </option>

                                                        <?php
                                                        // Display fetched fluentform Forms
                                                        if (!empty($gscfff_forms)) {
                                                            foreach ($gscfff_forms as $gscfff_form) { ?>
                                                                <option value="<?php echo esc_attr($gscfff_form->id); ?>">
                                                                    <?php echo esc_html($gscfff_form->title); ?>
                                                                </option>
                                                        <?php }
                                                        }
                                                        ?>
                                                    </select>
                                                    <div class="input-msg d-none"><?php echo esc_html('Please Select Form field
', 'gsheetconnector-for-fluentform'); ?></div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-4 mt-25">
                                            <div class="mr-10">
                                                <input type="hidden" name="gscfff-ajax-nonce" id="gscfff-ajax-nonce"
                                                    value="<?php echo esc_attr(wp_create_nonce('gscfff-ajax-nonce')); ?>" />
                                                <input type="button" name="execute-submit-feed-fluentform" class="gsc-fluentform-sub-btn btn btn-primary"
                                                    value="<?php echo esc_html__('Submit', 'gsheetconnector-for-fluentform'); ?>">
                                                <span class="gscfff-fetch-load">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="gscfff-fluentform-feeds-list form-feed-table-common mt-30">
                        <?php
                        $paged = 1;

                        if (
                            isset($_GET['_wpnonce']) &&
                            wp_verify_nonce(
                                sanitize_text_field(wp_unslash($_GET['_wpnonce'])),
                                'gscfff-ajax-nonce-feed'
                            )
                        ) {
                            $paged = isset($_GET['paged'])
                                ? max(1, absint(wp_unslash($_GET['paged'])))
                                : 1;
                        }
                        $per_page = 10;
                        $gscfff_offset = ($paged - 1) * $per_page;
                        global $wpdb;

                        $gscfff_table_name = $wpdb->prefix . 'gscfff_fluentforms_db_settings';
                        $gscfff_total_items = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}gscfff_fluentforms_db_settings");
                        $gscfff_total_pages = ceil($gscfff_total_items / $per_page);

                        $gscfff_feedList = $wpdb->get_results(
                            $wpdb->prepare(
                                "SELECT * FROM {$wpdb->prefix}gscfff_fluentforms_db_settings ORDER BY id DESC LIMIT %d OFFSET %d",
                                $per_page,
                                $gscfff_offset
                            )
                        );

                        $gscfff_form_titles = array();
                        if (!empty($gscfff_feedList)) {
                            $gscfff_form_ids = array_filter(array_unique(array_map(
                                static function ($gscfff_r) {
                                    return (int) $gscfff_r->form_id;
                                },
                                $gscfff_feedList
                            )));

                            if (!empty($gscfff_form_ids)) {
                                $gscfff_ph = implode(', ', array_fill(0, count($gscfff_form_ids), '%d'));
                                $gscfff_title_rows = $wpdb->get_results(
                                    $wpdb->prepare(
                                        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $gscfff_ph is a list of %d placeholders built dynamically for a variable-length IN() clause; all values are passed to prepare().
                                        "SELECT id, title FROM {$wpdb->prefix}fluentform_forms WHERE id IN ($gscfff_ph)",
                                        $gscfff_form_ids
                                    )
                                );
                                foreach ((array) $gscfff_title_rows as $gscfff_tr) {
                                    $gscfff_form_titles[(int) $gscfff_tr->id] = $gscfff_tr->title;
                                }
                            }
                        }

                        ?>

                        <table id="gsc-fluentformformtable" class="full-table">

                            <?php if (!empty($gscfff_feedList)) : ?>

                                <tr>
                                    <th scope="col" class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600"><?php echo esc_html__('Form ID', 'gsheetconnector-for-fluentform'); ?></th>
                                    <th scope="col" class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600"><?php echo esc_html__('Feed Name', 'gsheetconnector-for-fluentform'); ?></th>
                                    <th scope="col" class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600"><?php echo esc_html__('Form Name', 'gsheetconnector-for-fluentform'); ?></th>
                                    <th scope="col" class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600"><?php echo esc_html__('Timestamp', 'gsheetconnector-for-fluentform'); ?></th>
                                    <th scope="col" class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600"><?php echo esc_html__('Actions', 'gsheetconnector-for-fluentform'); ?></th>
                                    <th scope="col" class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600">
                                        <?php echo esc_html__('Spreadsheet Connected', 'gsheetconnector-for-fluentform'); ?>
                                    </th>

                                    <th scope="col" class="pt-15 pb-15 pl-20 pr-20 text-left bg-white text-dark fw-600"><?php echo esc_html__('Status', 'gsheetconnector-for-fluentform'); ?></th>
                                </tr>

                                <?php foreach ($gscfff_feedList as $gscfff_value) :

                                    $gscfff_feed_id = (int) $gscfff_value->id;
                                    $gscfff_form_id = (int) $gscfff_value->form_id;

                                    // P3: use the pre-fetched batch map (no per-row query).
                                    $gscfff_form_name = isset($gscfff_form_titles[$gscfff_form_id])
                                        ? $gscfff_form_titles[$gscfff_form_id]
                                        : '';
                                ?>

                                    <tr id="feed-<?php echo esc_attr($gscfff_feed_id); ?>"
                                        class="<?php echo ((int) $gscfff_value->status === 0) ? 'gscfffrow-disabled' : ''; ?>">

                                        <td class="pt-15 pb-15 pl-20 pr-20 text-left"><?php echo esc_html($gscfff_form_id); ?></td>

                                        <td class="pt-15 pb-15 pl-20 pr-20 text-left"><?php echo esc_html($gscfff_value->feed_name); ?></td>

                                        <td class="pt-15 pb-15 pl-20 pr-20 text-left"><?php echo esc_html($gscfff_form_name); ?></td>

                                        <td class="pt-15 pb-15 pl-20 pr-20 text-left">
                                            <?php
                                            $gscfff_date_format = get_option('date_format') . ' ' . get_option('time_format');
                                            $gscfff_timezone    = wp_timezone_string();
                                            // created_at is stored in UTC; convert to the site's configured timezone.
                                            $gscfff_created_ts  = strtotime($gscfff_value->created_at . ' UTC');

                                            echo esc_html(
                                                ($gscfff_created_ts
                                                    ? wp_date($gscfff_date_format, $gscfff_created_ts)
                                                    : $gscfff_value->created_at)
                                                    . ' (' . $gscfff_timezone . ')'
                                            );
                                            ?>
                                        </td>


                                        <td class="gscfff-actions pt-15 pb-15 pl-20 pr-20 d-flex align-center text-left">
                                            <a href="<?php echo esc_url(
                                                            home_url('/?fluent_forms_pages=1&design_mode=1&preview_id=' . $gscfff_form_id)
                                                        ); ?>" target="_blank" aria-label="<?php echo esc_attr__('Preview form', 'gsheetconnector-for-fluentform'); ?>"><i class="fa-regular fa-eye" aria-hidden="true"></i></a>

                                            <?php
                                            $gscfff_edit_url = add_query_arg(
                                                array(
                                                    'page'    => 'fluentform-google-sheet-config',
                                                    'tab'     => 'google-sheet',
                                                    'form_id' => $gscfff_form_id,
                                                    'feed_id' => $gscfff_feed_id,
                                                ),
                                                admin_url('admin.php')
                                            );

                                            $gscfff_edit_url = wp_nonce_url(
                                                $gscfff_edit_url,
                                                'gscfff-ajax-nonce-feed',
                                                'gscfff-ajax-nonce-feed'
                                            );
                                            ?>

                                            <a href="<?php echo esc_url($gscfff_edit_url); ?>" aria-label="<?php echo esc_attr__('Edit feed', 'gsheetconnector-for-fluentform'); ?>">
                                                <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                                            </a>
                                            <a href="#"
                                                class="delete gscfff-gs-btn delete-feed"
                                                aria-label="<?php echo esc_attr__('Delete feed', 'gsheetconnector-for-fluentform'); ?>"
                                                data-feed-id="<?php echo esc_attr($gscfff_feed_id); ?>"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></a>
                                                <div class="gscfff-delete"></div>
                                        </td>
                                        <td class="pt-15 pb-15 pl-20 pr-20 text-left">
                                            <?php
                                            $gscfff_sheet_details = GSCFFF_Fluentform_Connector_Utility::decode_sheet_details($gscfff_value->sheet_details);
                                            $gscfff_sheet_name    = '';
                                            $gscfff_sheet_id      = '';

                                            if (is_array($gscfff_sheet_details)) {
                                                $gscfff_sheet_name = $gscfff_sheet_details['sheet-name'] ?? '';
                                                $gscfff_sheet_id   = $gscfff_sheet_details['sheet-id'] ?? '';
                                                $gscfff_tab_id = $gscfff_sheet_details['tab-id'] ?? '';
                                            }

                                            if (!empty($gscfff_sheet_name) && !empty($gscfff_sheet_id)) {

                                                echo '<div class="d-flex align-center gap-5">';
                                                echo '<span class="gsc-status-dot connected"></span>';
                                                echo '<a href="https://docs.google.com/spreadsheets/d/' . esc_attr($gscfff_sheet_id) . '/edit?usp=sharing&gid=' . esc_attr($gscfff_tab_id) . '" target="_blank" class="text-decoration-none">' . esc_html($gscfff_sheet_name) . '</a>';
                                                echo '</div>';
                                            } else {

                                                echo '<div class="d-flex align-center gap-5">';
                                                echo '<span class="gsc-status-dot not-connected"></span>';
                                                echo '<span class="text-gray">' . esc_html__('Not Connected', 'gsheetconnector-for-fluentform') . '</span>';
                                                echo '</div>';
                                            }
                                            ?>
                                        </td>

                                        <!-- STATUS COLUMN (ALWAYS ACTIVE) -->
                                        <td class="gscfff-status-col pt-15 pb-15 pl-20 pr-20 text-left">
                                            <div class="custom-check">
                                                <input
                                                    type="checkbox"
                                                    class="check-toggle"
                                                    id="gscfff_fluentform_status_<?php echo esc_attr($gscfff_feed_id); ?>"
                                                    value="1"
                                                    aria-label="<?php echo esc_attr__('Toggle feed active status', 'gsheetconnector-for-fluentform'); ?>"
                                                    <?php checked((int) $gscfff_value->status, 1); ?>>

                                                <label
                                                    for="gscfff_fluentform_status_<?php echo esc_attr($gscfff_feed_id); ?>"
                                                    class="button-toggle"></label>
                                            </div>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>



                            <?php endif; ?>

                        </table>
                    </div>

                    <?php if ($gscfff_total_pages > 1) : ?>

                        <?php
                        $paged = filter_input(INPUT_GET, 'paged', FILTER_VALIDATE_INT);
                        $paged = $paged ? absint($paged) : 1;

                        $page = filter_input(INPUT_GET, 'page', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
                        $page = $page ? sanitize_key($page) : 'fluentform-google-sheet-config';

                        $gscfff_base_url = add_query_arg(
                            array(
                                'page'  => $page,
                                'paged' => '%#%',
                            ),
                            admin_url('admin.php')
                        );

                        $gscfff_pagination = paginate_links(
                            array(
                                'base'      => $gscfff_base_url,
                                'format'    => '',
                                'prev_text' => esc_html__('« Prev', 'gsheetconnector-for-fluentform'),
                                'next_text' => esc_html__('Next »', 'gsheetconnector-for-fluentform'),
                                'total'     => (int) $gscfff_total_pages,
                                'current'   => (int) $paged,
                                'type'      => 'array',
                            )
                        );
                        $gscfff_base_url = wp_nonce_url(
                            add_query_arg(
                                array(
                                    'page'  => $page,
                                    'paged' => '%#%',
                                ),
                                admin_url('admin.php')
                            ),
                            'gscfff_pagination',
                            'gscfff-ajax-nonce'
                        );
                        ?>
                        <div class="gscfff-pagination mt-40 text-center">
                            <ul class="gsc-pagination-list">
                                <?php if (!empty($gscfff_pagination)) : ?>
                                    <?php foreach ($gscfff_pagination as $gscfff_page_link) : ?>
                                        <li><?php echo wp_kses_post($gscfff_page_link); ?></li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </div>

                    <?php endif; ?>

                </div>
            </div>
            <div id="gscfff-confirm-delete-popup-free" class="gscfff-popup-overlay d-none">
                <div class="gscfff-popup text-center">
                    <div class="gsc-modal-icon">
                        <svg width="30px" height="30px" viewBox="-0.5 0 25 25" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M18.2202 21.25H5.78015C5.14217 21.2775 4.50834 21.1347 3.94373 20.8364C3.37911 20.5381 2.90402 20.095 2.56714 19.5526C2.23026 19.0101 2.04372 18.3877 2.02667 17.7494C2.00963 17.111 2.1627 16.4797 2.47015 15.92L8.69013 5.10999C9.03495 4.54078 9.52077 4.07013 10.1006 3.74347C10.6804 3.41681 11.3346 3.24518 12.0001 3.24518C12.6656 3.24518 13.3199 3.41681 13.8997 3.74347C14.4795 4.07013 14.9654 4.54078 15.3102 5.10999L21.5302 15.92C21.8376 16.4797 21.9907 17.111 21.9736 17.7494C21.9566 18.3877 21.7701 19.0101 21.4332 19.5526C21.0963 20.095 20.6211 20.5381 20.0565 20.8364C19.4919 21.1347 18.8581 21.2775 18.2202 21.25V21.25Z" stroke="#d97706" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                            <path d="M10.8809 17.15C10.8809 17.0021 10.9102 16.8556 10.9671 16.7191C11.024 16.5825 11.1074 16.4586 11.2125 16.3545C11.3175 16.2504 11.4422 16.1681 11.5792 16.1124C11.7163 16.0567 11.8629 16.0287 12.0109 16.03C12.2291 16.034 12.4413 16.1021 12.621 16.226C12.8006 16.3499 12.9398 16.5241 13.0211 16.7266C13.1023 16.9292 13.122 17.1512 13.0778 17.3649C13.0335 17.5786 12.9272 17.7745 12.7722 17.9282C12.6172 18.0818 12.4203 18.1863 12.2062 18.2287C11.9921 18.2711 11.7703 18.2494 11.5685 18.1663C11.3666 18.0833 11.1938 17.9426 11.0715 17.7618C10.9492 17.5811 10.8829 17.3683 10.8809 17.15ZM11.2409 14.42L11.1009 9.20001C11.0876 9.07453 11.1008 8.94766 11.1398 8.82764C11.1787 8.70761 11.2424 8.5971 11.3268 8.5033C11.4112 8.40949 11.5144 8.33449 11.6296 8.28314C11.7449 8.2318 11.8697 8.20526 11.9959 8.20526C12.1221 8.20526 12.2469 8.2318 12.3621 8.28314C12.4774 8.33449 12.5805 8.40949 12.6649 8.5033C12.7493 8.5971 12.8131 8.70761 12.852 8.82764C12.8909 8.94766 12.9042 9.07453 12.8909 9.20001L12.7609 14.42C12.7609 14.6215 12.6808 14.8149 12.5383 14.9574C12.3957 15.0999 12.2024 15.18 12.0009 15.18C11.7993 15.18 11.606 15.0999 11.4635 14.9574C11.321 14.8149 11.2409 14.6215 11.2409 14.42Z" fill="#d97706"></path>
                        </svg>
                    </div>
                    <div class="gsc-modal-title"><?php echo esc_html__('Delete Feed', 'gsheetconnector-for-fluentform'); ?></div>
                    <p class="gsc-modal-text"><?php echo esc_html__('Are you sure you want to delete this feed? This action cannot be undone.', 'gsheetconnector-for-fluentform'); ?></p>
                    <div class="popup-actions d-flex justify-center gap-10">
                        <button type="button" class="btn deactivate-btn" id="gscfff-delete-popup-cancel-free">
                            <?php echo esc_html__('Cancel', 'gsheetconnector-for-fluentform'); ?>
                        </button>
                        <button type="button" class="btn btn-primary" id="gscfff-delete-popup-confirm-free">
                            <?php echo esc_html__('Delete', 'gsheetconnector-for-fluentform'); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php
} ?>

<?php

/**
 * Get all pages and posts containing the specific FluentForm shortcode.
 *
 * @param int $gscfff_form_id The ID of the FluentForm.
 * @return array List of posts/pages containing the shortcode.
 */

function gscfff_get_pages_with_fluentform_shortcode($gscfff_form_id)
{
    $shortcode = '[fluentform id="' . $gscfff_form_id . '"]';
    $pages = get_posts([
        'post_type' => ['page', 'post'], // Include more post types if needed
        'post_status' => 'publish',
        'posts_per_page' => -1,
        's' => $shortcode, // Search content for the shortcode
    ]);
    return $pages;
}

?>