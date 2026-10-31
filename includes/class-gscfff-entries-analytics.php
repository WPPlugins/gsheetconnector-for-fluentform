<?php

/**
 * Entries Dashboard analytics (stat cards + charts) for Fluent Forms submissions.
 *
 * stat cards, "Entries Over Time"
 * line/area/bar chart with period selector, and "Entries by Status" doughnut.
 *
 * @since 1.1.3
 */

if (!defined('ABSPATH')) {
    exit();
}
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter
class GSCFFF_Entries_Analytics
{
    const PERIODS = array('daily', 'weekly', 'monthly', 'last_month', 'yearly', 'custom');

    public function __construct()
    {
        add_action('wp_ajax_gscfff_dashboard_stats_query', array($this, 'gscfff_dashboard_stats_query'));
    }

    /**
     * Submissions table name.
     */
    private function table()
    {
        global $wpdb;
        return $wpdb->prefix . 'fluentform_submissions';
    }

    /**
     * Whether the Fluent Forms submissions table exists.
     */
    private function table_exists()
    {
        global $wpdb;
        $table = $this->table();
        return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table;
    }

    /**
     * Shared WHERE clause: live submissions only (trashed/spam excluded),
     * optionally scoped to one form.
     *
     * @param int $form_id 0 = every form.
     * @return string Prepared SQL fragment (no leading WHERE).
     */
    private function where($form_id)
    {
        global $wpdb;
        $sql = "status NOT IN ('trashed','spam')";
        if ($form_id > 0) {
            $sql .= $wpdb->prepare(' AND form_id = %d', $form_id);
        }
        return $sql;
    }

    /**
     * @param int $form_id 0 = every form.
     * @return array{all:int,unread:int,read:int}
     */
    public function gscfff_get_status_counts($form_id = 0)
    {
        global $wpdb;

        $counts = array('all' => 0, 'unread' => 0, 'read' => 0);
        if (! $this->table_exists()) {
            return $counts;
        }

        $table = $this->table();
        $where = $this->where((int) $form_id); // Already prepared in where().

        $sql  = "SELECT status, COUNT(*) AS c FROM {$table} WHERE {$where} GROUP BY status";
        $rows = $wpdb->get_results($sql, OBJECT); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

        foreach ((array) $rows as $row) {
            $counts['all'] += (int) $row->c;
            if ('read' === $row->status) {
                $counts['read'] += (int) $row->c;
            }
        }

        // Anything not explicitly read counts as unread.
        $counts['unread'] = max(0, $counts['all'] - $counts['read']);

        return $counts;
    }

    /**
     * @param int $form_id 0 = every form.
     * @return int
     */
    public function gscfff_get_new_today_count($form_id = 0)
    {
        global $wpdb;

        if (!$this->table_exists()) {
            return 0;
        }

        $table = $this->table();
        $where = $this->where((int) $form_id);
        $sql   = "SELECT COUNT(*) FROM {$table} WHERE {$where} AND DATE(created_at) = %s";

        return (int) $wpdb->get_var(
            $wpdb->prepare($sql, current_time('Y-m-d')) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        );
    }

    /**
     * Forms for the "Form" filter, each with its entry count.
     *
     * @return array<int, array{id:int,title:string,count:int}>
     */
    public function gscfff_get_forms_with_entries()
    {
        global $wpdb;

        if (!$this->table_exists()) {
            return array();
        }
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $table = $this->table();
        $rows  = $wpdb->get_results(
            "SELECT f.id, f.title, COUNT(s.id) AS total
            FROM {$wpdb->prefix}fluentform_forms f
            LEFT JOIN {$table} s ON s.form_id = f.id AND s.status NOT IN ('trashed','spam')
            GROUP BY f.id, f.title
            ORDER BY f.title ASC",
            OBJECT
        );
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $forms = array();
        foreach ((array) $rows as $row) {
            $forms[] = array(
                'id'    => (int) $row->id,
                'title' => '' !== (string) $row->title ? $row->title : '#' . (int) $row->id,
                'count' => (int) $row->total,
            );
        }
        return $forms;
    }

    /**
     * Submission counts bucketed for the selected period.
     *
     * daily = today (1 point); weekly = last 8 weeks; monthly = last 12 months;
     * yearly = last 10 years; last_month / custom = per day (custom capped at 366 days).
     *
     * @return array{labels:array,values:array}
     */
    public function gscfff_get_period_counts($form_id = 0, $period = 'monthly', $date_from = '', $date_to = '')
    {
        global $wpdb;

        if (!in_array($period, self::PERIODS, true)) {
            $period = 'monthly';
        }

        $labels = array();
        $values = array();

        if (!$this->table_exists()) {
            return array('labels' => $labels, 'values' => $values);
        }

        $table = $this->table();
        $where = $this->where((int) $form_id);
        $today = current_time('Y-m-d');

        if ('monthly' === $period || 'yearly' === $period) {
            $is_year = 'yearly' === $period;
            $format  = $is_year ? '%Y' : '%Y-%m';
            $rows    = $wpdb->get_results(
                "SELECT DATE_FORMAT(created_at, '{$format}') AS d, COUNT(*) AS c FROM {$table}
                WHERE {$where} AND created_at >= DATE_SUB(CURDATE(), INTERVAL " . ($is_year ? '10 YEAR' : '13 MONTH') . ")
                GROUP BY d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                OBJECT
            );
            $counts = array();
            foreach ((array) $rows as $row) {
                $counts[$row->d] = (int) $row->c;
            }

            if ($is_year) {
                $year = (int) current_time('Y');
                for ($i = 9; $i >= 0; $i--) {
                    $labels[] = (string) ($year - $i);
                    $values[] = isset($counts[(string) ($year - $i)]) ? $counts[(string) ($year - $i)] : 0;
                }
            } else {
                for ($i = 11; $i >= 0; $i--) {
                    $month    = gmdate('Y-m', strtotime("-{$i} months", strtotime(gmdate('Y-m-01', strtotime($today)))));
                    $labels[] = mysql2date('M Y', $month . '-01');
                    $values[] = isset($counts[$month]) ? $counts[$month] : 0;
                }
            }

            return array('labels' => $labels, 'values' => $values);
        }

        if ('daily' === $period) {
            return array(
                'labels' => array(mysql2date('M j', $today)),
                'values' => array($this->gscfff_get_new_today_count($form_id)),
            );
        }

        // Day-level range for the remaining periods.
        if ('weekly' === $period) {
            $end   = $today;
            $start = gmdate('Y-m-d', strtotime('-55 days', strtotime($end)));
        } elseif ('last_month' === $period) {
            $start = gmdate('Y-m-01', strtotime('first day of last month', strtotime($today)));
            $end   = gmdate('Y-m-t', strtotime('last day of last month', strtotime($today)));
        } else { // custom
            $start = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date_from) ? $date_from : gmdate('Y-m-d', strtotime('-29 days', strtotime($today)));
            $end   = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date_to) ? $date_to : $today;
            if (strtotime($start) > strtotime($end)) {
                list($start, $end) = array($end, $start);
            }
            if ((strtotime($end) - strtotime($start)) > (366 * DAY_IN_SECONDS)) {
                $start = gmdate('Y-m-d', strtotime('-366 days', strtotime($end)));
            }
        }

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT DATE(created_at) AS d, COUNT(*) AS c FROM {$table}
                WHERE {$where} AND DATE(created_at) BETWEEN %s AND %s
                GROUP BY d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $start,
                $end
            ),
            OBJECT
        );
        $counts = array();
        foreach ((array) $rows as $row) {
            $counts[$row->d] = (int) $row->c;
        }

        $days = (int) round((strtotime($end) - strtotime($start)) / DAY_IN_SECONDS) + 1;

        if ('weekly' === $period) {
            for ($w = 7; $w >= 0; $w--) {
                $w_end   = gmdate('Y-m-d', strtotime('-' . ($w * 7) . ' days', strtotime($end)));
                $w_start = gmdate('Y-m-d', strtotime('-6 days', strtotime($w_end)));
                $sum     = 0;
                for ($d = 0; $d < 7; $d++) {
                    $day = gmdate('Y-m-d', strtotime("+{$d} days", strtotime($w_start)));
                    $sum += isset($counts[$day]) ? $counts[$day] : 0;
                }
                $labels[] = mysql2date('M j', $w_start) . ' – ' . mysql2date('M j', $w_end);
                $values[] = $sum;
            }
            return array('labels' => $labels, 'values' => $values);
        }

        for ($i = 0; $i < $days; $i++) {
            $day      = gmdate('Y-m-d', strtotime("+{$i} days", strtotime($start)));
            $labels[] = mysql2date('M j', $day);
            $values[] = isset($counts[$day]) ? $counts[$day] : 0;
        }

        return array('labels' => $labels, 'values' => $values);
    }

    /**
     * AJAX: stat counts + chart data for the Form filter / period selector.
     */
    public function gscfff_dashboard_stats_query()
    {
        check_ajax_referer('gscfff-dashboard-stats', 'security');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permission denied.', 'gsheetconnector-for-fluentform')));
        }

        $form_id   = isset($_POST['form_id']) ? absint($_POST['form_id']) : 0;
        $period    = isset($_POST['period']) ? sanitize_key(wp_unslash($_POST['period'])) : 'monthly';
        $date_from = isset($_POST['date_from']) ? sanitize_text_field(wp_unslash($_POST['date_from'])) : '';
        $date_to   = isset($_POST['date_to']) ? sanitize_text_field(wp_unslash($_POST['date_to'])) : '';

        $status = $this->gscfff_get_status_counts($form_id);
        $series = $this->gscfff_get_period_counts($form_id, $period, $date_from, $date_to);

        wp_send_json_success(array(
            'total'     => $status['all'],
            'unread'    => $status['unread'],
            'read'      => $status['read'],
            'new_today' => $this->gscfff_get_new_today_count($form_id),
            'labels'    => $series['labels'],
            'values'    => $series['values'],
        ));
    }

    /**
     * Chart JSON payload shared by the plugin dashboard.
     */
    private function chart_payload($status, $series)
    {
        return wp_json_encode(array(
            'labels' => $series['labels'],
            'values' => $series['values'],
            'read'   => $status['read'],
            'unread' => $status['unread'],
            'i18n'   => array(
                'entries' => __('Entries', 'gsheetconnector-for-fluentform'),
                'read'    => __('Read', 'gsheetconnector-for-fluentform'),
                'unread'  => __('Unread', 'gsheetconnector-for-fluentform'),
                'total'   => __('Total', 'gsheetconnector-for-fluentform'),
            ),
        ));
    }

    /**
     * Render the full "Entries Dashboard" block (header, form filter, stat cards, charts).
     */
    public function gscfff_render_entries_dashboard()
    {
        $status    = $this->gscfff_get_status_counts(0);
        $new_today = $this->gscfff_get_new_today_count(0);
        $forms     = $this->gscfff_get_forms_with_entries();
        $series    = $this->gscfff_get_period_counts(0, 'monthly');
        $base_url  = admin_url('admin.php?page=fluent_forms&route=entries');

        $periods = array(
            'daily'      => __('Today', 'gsheetconnector-for-fluentform'),
            'weekly'     => __('Weekly', 'gsheetconnector-for-fluentform'),
            'monthly'    => __('Monthly', 'gsheetconnector-for-fluentform'),
            'last_month' => __('Last Month', 'gsheetconnector-for-fluentform'),
            'yearly'     => __('Yearly', 'gsheetconnector-for-fluentform'),
            'custom'     => __('Date Wise', 'gsheetconnector-for-fluentform'),
        );

        $cards = array(
            array('total', 'gscfff-stat-icon-total', 'dashicons-list-view', __('Total Entries', 'gsheetconnector-for-fluentform'), $status['all'], true),
            array('unread', 'gscfff-stat-icon-unread', 'dashicons-email-alt', __('Unread', 'gsheetconnector-for-fluentform'), $status['unread'], true),
            array('read', 'gscfff-stat-icon-read', 'dashicons-yes', __('Read', 'gsheetconnector-for-fluentform'), $status['read'], true),
            array('new-today', 'gscfff-stat-icon-new', 'dashicons-plus-alt2', __('New Today', 'gsheetconnector-for-fluentform'), $new_today, false),
        );
?>
        <div class="welcome-wrapper w-100 p-40 mb-30 mt-30">
            <div class="gscfff-entries-dashboard">
                <div class="welcome-heading mb-20">
                    <span><?php esc_html_e('Entries Dashboard', 'gsheetconnector-for-fluentform'); ?></span>
                </div>
                <p class="mb-30"><?php esc_html_e('Track how your Fluent Forms submissions are coming in and which ones still need attention.', 'gsheetconnector-for-fluentform'); ?></p>

                <div class="gscfff-filter-form mb-20">
                    <label for="gscfff-entries-filter-form"><?php esc_html_e('Form', 'gsheetconnector-for-fluentform'); ?></label>
                    <select id="gscfff-entries-filter-form" class="gsc-select">
                        <option value="0">
                            <?php
                            /* translators: %s: total entry count across every form. */
                            echo esc_html(sprintf(__('All Forms (%s)', 'gsheetconnector-for-fluentform'), number_format_i18n($status['all'])));
                            ?>
                        </option>
                        <?php foreach ($forms as $form) : ?>
                            <option value="<?php echo esc_attr($form['id']); ?>">
                                <?php
                                /* translators: 1: form title, 2: entry count. */
                                echo esc_html(sprintf(__('%1$s (%2$s)', 'gsheetconnector-for-fluentform'), $form['title'], number_format_i18n($form['count'])));
                                ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span id="gscfff-entries-loader" class="loading d-none" aria-hidden="true"></span>
                </div>

                <input type="hidden" id="gscfff-dashboard-stats-nonce" value="<?php echo esc_attr(wp_create_nonce('gscfff-dashboard-stats')); ?>">

                <div class="gscfff-stat-grid mb-30">
                    <?php foreach ($cards as $card) : ?>
                        <?php if ($card[5]) : ?>
                            <a target="_blank" href="<?php echo esc_url($base_url); ?>" class="text-decoration-none">
                            <?php endif; ?>
                            <div class="gscfff-stat-card">
                                <div class="gscfff-stat-icon <?php echo esc_attr($card[1]); ?>">
                                    <span class="dashicons <?php echo esc_attr($card[2]); ?>"></span>
                                </div>
                                <div class="gscfff-stat-body">
                                    <div class="gscfff-stat-label"><?php echo esc_html($card[3]); ?></div>
                                    <div class="gscfff-stat-number" id="gscfff-stat-<?php echo esc_attr($card[0]); ?>"><?php echo esc_html(number_format_i18n($card[4])); ?></div>
                                </div>
                            </div>
                            <?php if ($card[5]) : ?>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                <div class="gscfff-chart-grid mb-30">
                    <div class="gscfff-chart-card inner-wrap p-20">
                        <div class="d-flex justify-between align-center flex-wrap gap-10 mb-20">
                            <div class="para-heading fw-600" id="gscfff-chart-line-title"><?php esc_html_e('Entries Over Time (Last 12 Months)', 'gsheetconnector-for-fluentform'); ?></div>
                        </div>
                        <div class="gscfff-chart-canvas-wrap">
                            <canvas id="gscfff-entries-line-chart" height="110"></canvas>
                            <div class="gscfff-chart-loading" id="gscfff-line-chart-loading" aria-hidden="true"><span class="gscfff-chart-spinner"></span></div>
                        </div>
                    </div>

                    <div class="gscfff-chart-card gscfff-chart-card-pie inner-wrap p-20">
                        <div class="d-flex justify-between align-center flex-wrap gap-10 mb-20">
                            <div class="para-heading fw-600"><?php esc_html_e('Entries by Status', 'gsheetconnector-for-fluentform'); ?></div>
                        </div>
                        <div class="gscfff-chart-canvas-wrap">
                            <canvas id="gscfff-entries-pie-chart" height="180"></canvas>
                            <div class="gscfff-chart-loading" id="gscfff-pie-chart-loading" aria-hidden="true"><span class="gscfff-chart-spinner"></span></div>
                        </div>
                    </div>
                </div>

                <script type="application/json" id="gscfff-dashboard-chart-data">
                    <?php echo $this->chart_payload($status, $series); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
                    ?>
                </script>

                <div class="text-right">
                    <a href="<?php echo esc_url($base_url); ?>" target="_blank" class="button gscfff-view-all-entries"><?php esc_html_e('View All Entries', 'gsheetconnector-for-fluentform'); ?></a>
                </div>
            </div>
        </div>
<?php
    }
}

$GLOBALS['gscfff_entries_analytics'] = new GSCFFF_Entries_Analytics();
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter