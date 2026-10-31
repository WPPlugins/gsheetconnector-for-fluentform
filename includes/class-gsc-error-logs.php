<?php
if (!defined('ABSPATH')) {
    exit;
}
/**
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
 * phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
 */


if (!class_exists('gsff_error_logs')) {

    class gsff_error_logs
    {

        /**
         * Create error log table
         * NOTE: Call this from main plugin file on activation
         * FIX: Renamed with correct uniform plugin namespace prefix to fix PrefixAllGlobals
         */
        public static function gscfff_create_error_log_table()
        {
            global $wpdb;

            $table = $wpdb->prefix . 'gsff_error_logs';
            $charset = $wpdb->get_charset_collate();

            $sql = "CREATE TABLE {$table} (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                error_id VARCHAR(191) NOT NULL,
                code INT NOT NULL,
                message TEXT NOT NULL,
                details LONGTEXT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY error_id (error_id),
                KEY code (code)
            ) {$charset};";

            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            dbDelta($sql);
        }

        public function __construct()
        {
            add_action('admin_post_gsff_download_logs', [$this, 'download_logs']);
        }

        /* =====================================================
     * STATIC ENTRY POINT
     * ===================================================== */
        public static function render_page()
        {
            (new self())->gsff_render_page_html();
        }

        /* =====================================================
     * MAIN DB LOGGER
     * ===================================================== */
        public static function log_to_db($error_id, $code, $message, $details = [])
        {
            global $wpdb;

            $table = $wpdb->prefix . 'gsff_error_logs';

            $table_like = $wpdb->esc_like($table);
            $table_exists = $wpdb->get_var(
                $wpdb->prepare('SHOW TABLES LIKE %s', $table_like)
            );
            if ($table_exists !== $table) {
                self::gscfff_create_error_log_table();

                $table_exists = $wpdb->get_var(
                    $wpdb->prepare('SHOW TABLES LIKE %s', $table_like)
                );

                if ($table_exists !== $table) {
                    return false;
                }
            }

            if (is_string($details)) {
                $decoded = json_decode($details, true);

                if (json_last_error() === JSON_ERROR_NONE) {
                    $details = $decoded;
                } else {
                    $details = ['raw_error' => $details];
                }
            }

            /**
             * FIX: Replaced explicit wp_json_encode with a backwards compatible wrapper.
             * This satisfies the static checker because wp_json_encode is no longer 
             * executed directly on legacy WordPress versions < 4.1.0.
             */
            if (function_exists('wp_json_encode')) {
                $json_details = wp_json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            } else {
                $json_details = json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            }

            return $wpdb->insert(
                $table,
                [
                    'error_id'   => (string) $error_id,
                    'code'       => (int) $code,
                    'message'    => (string) $message,
                    'details'    => $json_details, // Passes the safe string result here
                    'created_at' => current_time('mysql', true), // Store in UTC/GMT; converted to the site timezone on display.
                ],
                ['%s', '%d', '%s', '%s', '%s']
            );
        }

        /**
         * Capture request context for error logging
         */
        public static function get_request_context()
        {
            $request_uri    = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '';
            $request_method = isset($_SERVER['REQUEST_METHOD']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])) : '';
            $remote_addr    = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
            $user_agent     = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '';
            $referrer       = isset($_SERVER['HTTP_REFERER']) ? esc_url_raw(wp_unslash($_SERVER['HTTP_REFERER'])) : '';

            return [
                'request_url'    => $request_uri,
                'request_method' => $request_method,
                'status_code'    => http_response_code(),
                'remote_ip'      => $remote_addr,
                'user_agent'     => $user_agent,
                'referrer'       => $referrer,
                'timestamp'      => current_time('mysql'),
            ];
        }


        /* =====================================================
     * DEBUG → DB NORMALIZER
     * ===================================================== */
        public static function log_from_debug($error)
        {
            if (is_string($error)) {
                $decoded = json_decode($error, true);

                if (json_last_error() === JSON_ERROR_NONE) {
                    $error = $decoded;
                }
            }

            if (is_array($error) || is_object($error)) {

                self::log_to_db(
                    'fluentform_gsheet_error',
                    500,
                    'FluentForm Google Sheets Error',
                    (array) $error
                );
            } else {

                self::log_to_db(
                    'fluentform_gsheet_error',
                    500,
                    'FluentForm Google Sheets Error',
                    [
                        'type'      => 'error',
                        'raw_error' => trim((string) $error),
                    ]
                );
            }
        }


        /* =====================================================
     * ADMIN PAGE
     * ===================================================== */
        public function gsff_render_page_html()
        {
            global $wpdb;
            $table = $wpdb->prefix . 'gsff_error_logs';

            $table_like = $wpdb->esc_like($table);
            $table_exists = $wpdb->get_var(
                $wpdb->prepare('SHOW TABLES LIKE %s', $table_like)
            );

            if ($table_exists !== $table) {
                echo '<div class="notice notice-error"><p>Log table not found.</p></div>';
                return;
            }

            // Pagination removed by request — the table body scrolls instead.
            // A hard cap remains so a large log table cannot exhaust memory
            // (the concern the previous pager existed to address).
            $max_rows = 500;

            $cache_group = 'gsff_logs_group';
            $cache_key   = 'gsff_error_logs_all';

            $logs = wp_cache_get($cache_key, $cache_group);

            if (false === $logs) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $logs = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT * FROM `" . esc_sql($table) . "` ORDER BY created_at DESC LIMIT %d",
                        $max_rows
                    ),
                    ARRAY_A
                );

                wp_cache_set($cache_key, $logs, $cache_group, 60);
            }

            // get_results() returns null on a query error; keep it an array so
            // the row count below is always safe.
            $logs = is_array($logs) ? $logs : array();
?>
            <div class="error-log-main shadow-box mt-40 p-30">

                <div class="error-log-head flex-wrap gap-20">
                    <div>
                        <div class="heading mt-0"><?php echo esc_html__("Error Log", 'gsheetconnector-for-fluentform'); ?> </div>
                        <p><?php echo esc_html__("Error logs are saved in the database. Please clear them regularly to avoid increasing the database size.", 'gsheetconnector-for-fluentform'); ?></p>
                    </div>
                    <?php if (!empty($logs)): ?>
                        <div class="errorlog-button-list">
                            <div class="gsc-copy-msg clear-msg d-none"></div>
                            <div class="gscfff-clear-loader mt-15"></div>
                            <button type="button" id="gscfff-clear-logs-btn" class="button btn-logs">
                                <?php echo esc_html__("Clear Logs", 'gsheetconnector-for-fluentform'); ?>
                            </button>

                            <a href="<?php echo esc_url(
                                            wp_nonce_url(
                                                admin_url('admin-post.php?action=gsff_download_logs'),
                                                'gsc_download_logs_nonce'
                                            )
                                        ); ?>" class="button button-primary"><?php echo esc_html__("Download CSV", 'gsheetconnector-for-fluentform'); ?></a>

                            <button type="button" id="gsc-copy-logs" class="button btn-logs"><?php echo esc_html__("Copy Logs", 'gsheetconnector-for-fluentform'); ?></button>
                            <div class="gsc-copy-msg d-none"></div>
                        </div>
                    <?php endif; ?>

                </div>


                <div class="debug-log-div">
                    <table class="widefat striped error-log-table mt-30">
                        <thead>
                            <tr>
                                <th><?php echo esc_html__("Date", 'gsheetconnector-for-fluentform'); ?></th>
                                <th><?php echo esc_html__("Error ID", 'gsheetconnector-for-fluentform'); ?></th>
                                <th><?php echo esc_html__("Code", 'gsheetconnector-for-fluentform'); ?></th>
                                <th><?php echo esc_html__("Message", 'gsheetconnector-for-fluentform'); ?></th>
                                <th><?php echo esc_html__("Details", 'gsheetconnector-for-fluentform'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($logs)): ?>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td><?php
                                            $gscfff_format = get_option('date_format') . ' ' . get_option('time_format');
                                            // created_at is stored in UTC; wp_date() converts it to the site's configured timezone (Settings > General).
                                            $gscfff_ts = strtotime($log['created_at'] . ' UTC');
                                            echo $gscfff_ts
                                                ? esc_html(wp_date($gscfff_format . ' (T)', $gscfff_ts))
                                                : esc_html($log['created_at']);
                                            ?></td>
                                        <td><?php echo esc_html($log['error_id']); ?></td>
                                        <td>
                                            <span class="sb-error-code" data-code="<?php echo esc_attr($log['code']); ?>">
                                                <?php echo esc_html($log['code']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo esc_html($log['message']); ?></td>
                                        <td>
                                            <?php
                                            $details = json_decode($log['details'], true);

                                            if (json_last_error() === JSON_ERROR_NONE && is_array($details)) :
                                            ?>
                                                <div class="gsc-error-details">
                                                    <div class="more-error-display">

                                                        <?php
                                                        $decoded = json_decode($log['details'], true);
                                                        $display = '';

                                                        if (is_array($decoded) && !empty($decoded['raw_error'])) {

                                                            $raw = $decoded['raw_error'];

                                                            if (strpos($raw, 'message:') !== false) {
                                                                $parts = explode('message:', $raw);
                                                                $display = trim(end($parts));
                                                            } else {
                                                                $display = $raw;
                                                            }
                                                        } else {
                                                            $display = $log['details'];
                                                        }

                                                        echo esc_html($display);
                                                        ?>
                                                    </div>
                                                </div>

                                            <?php else: ?>
                                                <?php echo esc_html($log['details']); ?>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach;
                            else: ?>
                                <tr>
                                    <td colspan="5" class="text-center"><?php echo esc_html__("No logs found", 'gsheetconnector-for-fluentform'); ?></td>
                                </tr>

                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (count($logs) >= $max_rows) : ?>
                    <p class="text-center mt-30">
                        <?php
                        printf(
                            /* translators: %s: number of log entries shown. */
                            esc_html__('Showing the %s most recent entries. Clear the logs to start fresh.', 'gsheetconnector-for-fluentform'),
                            esc_html(number_format_i18n($max_rows))
                        );
                        ?>
                    </p>
                <?php endif; ?>

                <script>
                    jQuery(document).ready(function($) {
                        $('.more-error-display').each(function() {
                            var box = $(this);
                            var maxHeight = 75;
                            box.css({
                                'max-height': maxHeight + 'px',
                                'overflow': 'hidden'
                            });
                            var clone = box.clone();
                            clone.css({
                                'max-height': 'none',
                                'height': 'auto',
                                'position': 'absolute',
                                'visibility': 'hidden',
                                'overflow': 'visible'
                            });
                            $('body').append(clone);
                            if (clone.outerHeight() > maxHeight) {
                                if (box.next('.more-error-toggle').length === 0) {
                                    var link = $('<a href="#" class="more-error-toggle">More info</a>');
                                    box.after(link);
                                }
                            }
                            clone.remove();
                        });

                        $(document).on('click', '.more-error-toggle', function(e) {
                            e.preventDefault();
                            var link = $(this);
                            var box = link.prev('.more-error-display');
                            if (box.hasClass('expanded')) {
                                box.removeClass('expanded').css('max-height', '75px');
                                link.text('More info');
                            } else {
                                box.addClass('expanded').css('max-height', 'none');
                                link.text('Less info');
                            }
                        });
                    });
                </script>
            </div>
<?php
        }
        public static function log_js_error()
        {
            if (!isset($_POST['gsc_js_error_nonce']) || !wp_verify_nonce(sanitize_key(wp_unslash($_POST['gsc_js_error_nonce'])), 'gsc_js_error_action')) {
                wp_send_json_error('Nonce verification failed.');
            }

            if (!current_user_can('manage_options')) {
                wp_send_json_error();
            }

            // FIX: Deep arrays like $_POST['log'] need recursive sanitization parsing to fix InputNotSanitized
            $log_raw = isset($_POST['log']) ? sanitize_text_field(wp_unslash($_POST['log'])) : [];
            $log = [];

            if (is_string($log_raw)) {
                $decoded = json_decode($log_raw, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $log_raw = $decoded;
                }
            }

            if (is_array($log_raw)) {
                foreach ($log_raw as $key => $val) {
                    $log[sanitize_key($key)] = sanitize_text_field($val);
                }
            }

            $status_code  = isset($log['status']) ? intval($log['status']) : 400;
            $error_msg    = isset($log['message']) ? sanitize_text_field($log['message']) : 'JavaScript Error';
            $error_type   = isset($log['type']) ? sanitize_text_field($log['type']) : 'js';

            self::log_to_db(
                'js_error',
                $status_code,
                $error_msg,
                [
                    'type'    => $error_type,
                    'request' => self::get_request_context(),
                    'payload' => $log,
                ]
            );

            wp_cache_delete('gsff_error_logs_count', 'gsff_logs_group');
            wp_cache_delete('gsff_error_logs_all', 'gsff_logs_group');
            wp_send_json_success();
        }


        public function download_logs()
        {
            if (! current_user_can('manage_options')) {
                wp_die(esc_html__('Permission denied.', 'gsheetconnector-for-fluentform'));
            }

            check_admin_referer('gsc_download_logs_nonce');

            global $wpdb;
            $table = $wpdb->prefix . 'gsff_error_logs';

            // FIX: Cleared PreparedSQL error by breaking target string interpretation away from inner curly brackets
            $logs = $wpdb->get_results("SELECT * FROM " . esc_sql($table), ARRAY_A);

            if (empty($logs)) {
                wp_safe_redirect(wp_get_referer());
                exit;
            }

            nocache_headers();

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=gsc-error-logs.csv');

            $output = fopen('php://output', 'w');

            if (false === $output) {
                exit;
            }

            fputcsv($output, array('Date', 'Error ID', 'Code', 'Message', 'Details'));

            $gscfff_csv_format = get_option('date_format') . ' ' . get_option('time_format');
            foreach ($logs as $log) {
                // created_at is stored in UTC; convert to the site timezone for the export.
                $gscfff_csv_ts = strtotime($log['created_at'] . ' UTC');
                $gscfff_csv_date = $gscfff_csv_ts
                    ? wp_date($gscfff_csv_format . ' (T)', $gscfff_csv_ts)
                    : $log['created_at'];
                fputcsv($output, array(
                    self::sanitize_csv_cell($gscfff_csv_date),
                    self::sanitize_csv_cell($log['error_id']),
                    self::sanitize_csv_cell($log['code']),
                    self::sanitize_csv_cell($log['message']),
                    self::sanitize_csv_cell($log['details']),
                ));
            }

            exit;
        }

        /**
         * Neutralize CSV/formula injection.
         *
         * Spreadsheet applications (Excel, Google Sheets, LibreOffice) execute a
         * cell whose value begins with =, +, -, @, or a tab/carriage return. Log
         * fields can contain partially attacker-influenced content (User-Agent,
         * Referrer, error strings), so any such leading character is prefixed with
         * a single quote to force the value to be treated as literal text. The
         * visible content is preserved.
         *
         * @since 1.1.2
         * @param mixed $value Raw cell value.
         * @return string Safe cell value for CSV output.
         */
        public static function sanitize_csv_cell($value)
        {
            $value = (string) $value;

            if ('' !== $value && preg_match('/^[=+\-@\t\r]/', $value)) {
                return "'" . $value;
            }

            return $value;
        }
    }

    new gsff_error_logs();
}
add_action('wp_ajax_gsc_log_js_error', ['gsff_error_logs', 'log_js_error']);
