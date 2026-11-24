<?php
/**
 * Plugin Name:       BotTrail – AI Crawler Tracker, robots.txt Fix & llms.txt
 * Plugin URI:        https://www.aiorank.io/wordpress
 * Description:       See which AI crawlers (GPTBot, ClaudeBot, PerplexityBot…) visit your site, whether your robots.txt blocks them, build an llms.txt — and, with a free AIORank account, whether AI assistants recommend you.
 * Version:           2.8.1
 * Requires at least: 5.6
 * Requires PHP:      7.2
 * Author:            AIORank
 * Author URI:        https://www.aiorank.io
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bottrail
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// An older copy (before 2.6.0, one file) is active too: if it loaded after
// this one it would crash the site, so this copy stays off until it's
// deactivated. Newer copies are handled by the check below.
$aiorank_aic_active = (array) get_option( 'active_plugins', array() );
if ( is_multisite() ) {
	$aiorank_aic_active = array_merge( $aiorank_aic_active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
}
$aiorank_aic_old = '';
foreach ( array( 'aiorank-ai-crawlers' => 'AIORank', 'bottrail' => 'BotTrail', 'crawlsight' => 'Crawlsight', 'aiorank' => 'AIORank' ) as $aiorank_aic_dir => $aiorank_aic_name ) {
	if ( basename( __DIR__ ) !== $aiorank_aic_dir && in_array( $aiorank_aic_dir . '/' . $aiorank_aic_dir . '.php', $aiorank_aic_active, true ) && ! file_exists( WP_PLUGIN_DIR . '/' . $aiorank_aic_dir . '/includes/plugin.php' ) ) {
		$aiorank_aic_old = $aiorank_aic_name;
	}
}
unset( $aiorank_aic_active, $aiorank_aic_dir, $aiorank_aic_name );
if ( '' !== $aiorank_aic_old ) {
	add_action(
		'admin_notices',
		function () use ( $aiorank_aic_old ) {
			if ( current_user_can( 'activate_plugins' ) ) {
				echo '<div class="notice notice-warning"><p><strong>BotTrail is waiting:</strong> an older copy of this plugin (' . esc_html( $aiorank_aic_old ) . ') is still active, and running both would break your site. Deactivate ' . esc_html( $aiorank_aic_old ) . ' on the Plugins screen and BotTrail starts on its own. Your counts and settings carry over.</p></div>';
			}
		}
	);
	return;
}
unset( $aiorank_aic_old );
// Another copy of this code is already loaded — the other build (AIORank
// from aiorank.io / BotTrail from WordPress.org) is active. Say so instead of
// a fatal error; only one of the two should be active.
if ( defined( 'AIORANK_AIC_VERSION' ) ) {
	add_action(
		'admin_notices',
		function () {
			if ( current_user_can( 'activate_plugins' ) ) {
				echo '<div class="notice notice-error"><p><strong>BotTrail:</strong> another copy of this plugin is already active (AIORank or BotTrail — they are the same plugin). Deactivate one of them; your counts and settings are shared and stay as they are.</p></div>';
			}
		}
	);
	return;
}
define( 'AIORANK_AIC_FILE', __FILE__ );
require_once __DIR__ . '/includes/plugin.php';
