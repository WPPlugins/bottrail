<?php
// Removes the plugin's settings, counts and queue when it's deleted.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
delete_option( 'aiorank_aic' );
delete_option( 'aiorank_aic_queue' );
delete_option( 'aiorank_aic_stats' );
delete_option( 'aiorank_aic_llms' );
delete_option( 'aiorank_aic_last_flush' );
delete_transient( 'aiorank_aic_msg' );
delete_transient( 'aiorank_aic_state' );
delete_transient( 'aiorank_aic_summary' );
delete_transient( 'aiorank_aic_test_msg' );
wp_clear_scheduled_hook( 'aiorank_aic_cron' );
delete_option( 'aiorank_aic_robots_allow' );
delete_option( 'aiorank_aic_robots_watch' );
delete_option( 'aiorank_aic_robots_block' );
delete_option( 'aiorank_aic_llms_hits' );
delete_transient( 'aiorank_aic_llms_full' );
delete_option( 'aiorank_aic_engage' );
delete_option( 'aiorank_aic_404s' );
delete_option( 'aiorank_aic_redirects' );
delete_option( 'aiorank_aic_indexnow' );
wp_clear_scheduled_hook( 'aiorank_aic_ix_send' );
delete_post_meta_by_key( '_aiorank_aic_question' );
wp_clear_scheduled_hook( 'aiorank_aic_watch' );
delete_option( 'aiorank_aic_db' );
delete_transient( 'aiorank_aic_ready' );
delete_transient( 'aiorank_aic_ready_score' );
delete_transient( 'aiorank_aic_woo' );
global $wpdb;
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'aiorank_aic_visits' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared -- removing the plugin's own table on delete.
