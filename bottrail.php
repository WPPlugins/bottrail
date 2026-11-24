<?php
/**
 * Plugin Name:       BotTrail – AI Crawler Tracker, robots.txt Fix & llms.txt
 * Plugin URI:        https://www.aiorank.io/wordpress
 * Description:       See which AI crawlers (GPTBot, ClaudeBot, PerplexityBot…) visit your site, whether your robots.txt blocks them, build an llms.txt — and, with a free AIORank account, whether AI assistants recommend you.
 * Version:           2.7.0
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
