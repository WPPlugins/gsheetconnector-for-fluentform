<?php

/*
 * GS Fluent Form Google sheet connector Dashboard Widget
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
?>
<div class="dashboard-content">
    <div class="main-content">
        <div>
            <h3><?php echo esc_html__("Feed List with Connected Sheets", 'gsheetconnector-for-fluentform'); ?></h3>
            <?php echo GSCFFF_Free_Feed_Table::render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped 
            ?>
        </div>
    </div>
</div>
<style type="text/css">
    .postbox-header .hndle {
        justify-content: flex-start !important;
    }

    .gscfff-scrolling {
        max-height: 210px;
        overflow-y: auto;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
    }

    .gscfff-feed-table-wrap thead th {
        position: sticky;
        top: 0;
        z-index: 1;
        background: #fff;
    }
</style>