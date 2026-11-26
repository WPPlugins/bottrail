<?php
// BotTrail — everything except the start-up check in the main plugin file.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AIORANK_AIC_VERSION', '2.10.1' );
// AI agent pattern version 2026-10-06.
define( 'AIORANK_AIC_AGENTS', '~gptbot|oai-searchbot|chatgpt-user|claudebot|claude-searchbot|claude-user|perplexitybot|perplexity-user|google-cloudvertexbot|applebot|meta-externalagent|meta-webindexer|meta-externalfetcher|ccbot|bytespider|amazonbot|amzn-searchbot|amzn-user|duckassistbot|mistralai-user|mistralai-index|mistralai-training|aiorank-test~i' );
define( 'AIORANK_AIC_REFERRERS', '~^https?:\/\/([a-z0-9-]+\.)*(chatgpt\.com|chat\.openai\.com|perplexity\.ai|gemini\.google\.com|bard\.google\.com|copilot\.microsoft\.com|claude\.ai)(\/|:|$)~i' );
define( 'AIORANK_AIC_BASE', 'https://www.aiorank.io' );
define( 'AIORANK_AIC_ENDPOINT', AIORANK_AIC_BASE . '/api/agent-logs/ingest' );
define( 'AIORANK_AIC_TEST_AGENT', 'AIORank-Test' );
define( 'AIORANK_AIC_QUEUE', 'aiorank_aic_queue' );
define( 'AIORANK_AIC_STATS', 'aiorank_aic_stats' );
define( 'AIORANK_AIC_MAX_QUEUE', 500 );
define( 'AIORANK_AIC_BATCH', 25 );
define( 'AIORANK_AIC_PAGE', 'aiorank' );
define( 'AIORANK_AIC_EMAIL_REQUIRED', false );

function aiorank_aic_bots() {
	return array(
		'Google-CloudVertexBot' => array( 'Google-CloudVertexBot', 'search' ),
		'Meta-ExternalFetcher' => array( 'meta-externalfetcher', 'user' ),
		'Meta-ExternalAgent' => array( 'meta-externalagent', 'training' ),
		'MistralAI-Training' => array( 'MistralAI-Training', 'training' ),
		'Claude-SearchBot' => array( 'Claude-SearchBot', 'search' ),
		'Perplexity-User' => array( 'Perplexity-User', 'user' ),
		'Meta-WebIndexer' => array( 'meta-webindexer', 'search' ),
		'MistralAI-Index' => array( 'MistralAI-Index', 'search' ),
		'Amzn-SearchBot' => array( 'Amzn-SearchBot', 'search' ),
		'MistralAI-User' => array( 'MistralAI-User', 'user' ),
		'OAI-SearchBot' => array( 'OAI-SearchBot', 'search' ),
		'PerplexityBot' => array( 'PerplexityBot', 'search' ),
		'DuckAssistBot' => array( 'DuckAssistBot', 'search' ),
		'ChatGPT-User' => array( 'ChatGPT-User', 'user' ),
		'Claude-User' => array( 'Claude-User', 'user' ),
		'Bytespider' => array( 'Bytespider', 'training' ),
		'ClaudeBot' => array( 'ClaudeBot', 'training' ),
		'Amazonbot' => array( 'Amazonbot', 'training' ),
		'Amzn-User' => array( 'Amzn-User', 'user' ),
		'Applebot' => array( 'Applebot', 'search' ),
		'GPTBot' => array( 'GPTBot', 'training' ),
		'CCBot' => array( 'CCBot', 'training' ),
	);
}
function aiorank_aic_robot_tokens() {
	return array( 'GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User', 'Google-CloudVertexBot', 'Applebot', 'meta-externalagent', 'meta-webindexer', 'meta-externalfetcher', 'CCBot', 'Bytespider', 'Amazonbot', 'Amzn-SearchBot', 'Amzn-User', 'DuckAssistBot', 'MistralAI-User', 'MistralAI-Index', 'MistralAI-Training', 'Google-Extended', 'Applebot-Extended' );
}
// Crawlers that collect content to train AI models (2.9.0): the "Block AI
// training, keep AI search" choice blocks these and nothing else.
function aiorank_aic_training_tokens() {
	return array( 'GPTBot', 'ClaudeBot', 'meta-externalagent', 'CCBot', 'Bytespider', 'Amazonbot', 'MistralAI-Training', 'Google-Extended', 'Applebot-Extended' );
}

function aiorank_aic_opt( $key, $default = '' ) {
	$o = get_option( 'aiorank_aic', array() );
	return ( is_array( $o ) && isset( $o[ $key ] ) ) ? $o[ $key ] : $default;
}
// Internal writes skip the settings-form sanitizer below (WordPress runs it on
// every update_option of 'aiorank_aic', and it would put the old values back).
function aiorank_aic_set( $key, $value ) {
	$o = get_option( 'aiorank_aic', array() );
	$o = is_array( $o ) ? $o : array();
	$o[ $key ] = $value;
	$GLOBALS['aiorank_aic_internal'] = true;
	update_option( 'aiorank_aic', $o, false );
	$GLOBALS['aiorank_aic_internal'] = false;
}

function aiorank_aic_server( $key ) {
	if ( ! isset( $_SERVER[ $key ] ) ) {
		return '';
	}
	$v = wp_unslash( $_SERVER[ $key ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized just below, per field.
	// Paths keep their percent-encoding; everything else is plain text.
	return 'REQUEST_URI' === $key ? esc_url_raw( (string) $v ) : sanitize_text_field( (string) $v );
}

function aiorank_aic_ip() {
	if ( aiorank_aic_opt( 'proxy' ) ) {
		$cf = aiorank_aic_server( 'HTTP_CF_CONNECTING_IP' );
		if ( '' !== $cf ) {
			return substr( trim( $cf ), 0, 64 );
		}
		$xff = aiorank_aic_server( 'HTTP_X_FORWARDED_FOR' );
		if ( '' !== $xff ) {
			$parts = explode( ',', $xff );
			return substr( trim( $parts[0] ), 0, 64 );
		}
	}
	return substr( aiorank_aic_server( 'REMOTE_ADDR' ), 0, 64 );
}

function aiorank_aic_bot_label( $ua ) {
	foreach ( aiorank_aic_bots() as $label => $b ) {
		if ( false !== stripos( $ua, $b[0] ) ) {
			return $label;
		}
	}
	return '';
}

// ---- Local AI-visitor counter (never leaves the site) ----------------------
function aiorank_aic_count( $label, $path ) {
	$s = get_option( AIORANK_AIC_STATS, array() );
	$s = is_array( $s ) ? $s : array();
	$day = gmdate( 'Y-m-d' );
	if ( ! isset( $s['days'] ) || ! is_array( $s['days'] ) ) {
		$s['days'] = array();
	}
	if ( ! isset( $s['days'][ $day ] ) ) {
		$s['days'][ $day ] = array();
		// Keep 365 days (the site's own database).
		$keep = gmdate( 'Y-m-d', time() - 365 * DAY_IN_SECONDS );
		foreach ( array_keys( $s['days'] ) as $d ) {
			if ( $d < $keep ) {
				unset( $s['days'][ $d ] );
			}
		}
	}
	$s['days'][ $day ][ $label ] = ( isset( $s['days'][ $day ][ $label ] ) ? (int) $s['days'][ $day ][ $label ] : 0 ) + 1;
	if ( ! isset( $s['pages'] ) || ! is_array( $s['pages'] ) ) {
		$s['pages'] = array();
	}
	$path = substr( $path, 0, 200 );
	if ( ! isset( $s['pages'][ $path ] ) ) {
		if ( count( $s['pages'] ) >= 150 ) {
			asort( $s['pages'] );
			$s['pages'] = array_slice( $s['pages'], 50, null, true ); // drop the 50 least-visited
		}
		$s['pages'][ $path ] = 0;
	}
	$s['pages'][ $path ] = (int) $s['pages'][ $path ] + ( 'AI answers' === $label ? 0 : 1 );
	update_option( AIORANK_AIC_STATS, $s, false );
}

// Runs after the page has been generated, so the status code is known.
add_action( 'shutdown', 'aiorank_aic_capture', 0 );
function aiorank_aic_capture() {
	try {
		if ( ( defined( 'DOING_CRON' ) && DOING_CRON ) || ( defined( 'WP_CLI' ) && WP_CLI ) || is_admin() ) {
			return;
		}
		$ua     = aiorank_aic_server( 'HTTP_USER_AGENT' );
		$ref    = aiorank_aic_server( 'HTTP_REFERER' );
		$is_bot = '' !== $ua && preg_match( AIORANK_AIC_AGENTS, $ua );
		$is_ref = ! $is_bot && '' !== $ref && preg_match( AIORANK_AIC_REFERRERS, $ref );
		if ( ! $is_bot && ! $is_ref ) {
			return;
		}
		$uri  = aiorank_aic_server( 'REQUEST_URI' );
		$path = strtok( '' !== $uri ? $uri : '/', '?' );
		$path = false === $path ? '/' : $path;
		$label = $is_bot ? aiorank_aic_bot_label( $ua ) : 'AI answers';
		$status = http_response_code();
		if ( 404 === $status && false === stripos( $ua, AIORANK_AIC_TEST_AGENT ) ) {
			aiorank_aic_log_404( $path, $label );
		}
		// Count real responses only — a redirect hop isn't a page read.
		// With visit counting on, the visit script counts AI-answer visits (cached pages too).
		$by_script = $is_ref && ! aiorank_aic_opt( 'visits_off' ) && aiorank_aic_visits_ready();
		if ( '' !== $label && ! $by_script && false === stripos( $ua, AIORANK_AIC_TEST_AGENT ) && ! ( is_int( $status ) && $status >= 300 && $status < 400 ) ) {
			aiorank_aic_count( $label, $path );
		}
		// Server-side tracking only when connected AND the plan includes it.
		if ( '' === aiorank_aic_opt( 'token' ) || ! aiorank_aic_opt( 'ingest' ) ) {
			return;
		}
		$code  = http_response_code();
		$event = array(
			'timestamp'  => gmdate( 'c' ),
			'method'     => substr( aiorank_aic_server( 'REQUEST_METHOD' ), 0, 10 ),
			'host'       => substr( aiorank_aic_server( 'HTTP_HOST' ), 0, 255 ),
			'path'       => substr( $path, 0, 500 ),
			'status'     => is_int( $code ) ? $code : null,
			'user_agent' => substr( $ua, 0, 500 ),
			'ip'         => $is_bot ? aiorank_aic_ip() : '', // never a visitor's IP
			'referer'    => substr( $ref, 0, 500 ),
		);
		$queue = get_option( AIORANK_AIC_QUEUE, array() );
		if ( ! is_array( $queue ) ) {
			$queue = array();
		}
		$queue[] = $event;
		if ( count( $queue ) > AIORANK_AIC_MAX_QUEUE ) {
			$queue = array_slice( $queue, -AIORANK_AIC_MAX_QUEUE );
		}
		update_option( AIORANK_AIC_QUEUE, $queue, false );
		$first = isset( $queue[0]['timestamp'] ) ? strtotime( $queue[0]['timestamp'] ) : time();
		if ( count( $queue ) >= AIORANK_AIC_BATCH || time() - (int) $first >= 60 ) {
			aiorank_aic_flush( false );
		}
	} catch ( \Throwable $e ) {
		// Fail silently: the site must behave exactly as without the plugin.
	}
}

// Sends the queue. Non-blocking from page requests; blocking (10 s) from cron.
function aiorank_aic_flush( $blocking ) {
	try {
		$token = aiorank_aic_opt( 'token' );
		$queue = get_option( AIORANK_AIC_QUEUE, array() );
		if ( '' === $token || ! is_array( $queue ) || ! $queue ) {
			return;
		}
		$batch = array_slice( $queue, 0, 1000 );
		update_option( AIORANK_AIC_QUEUE, array_slice( $queue, count( $batch ) ), false );
		wp_remote_post(
			AIORANK_AIC_ENDPOINT,
			array(
				'blocking' => (bool) $blocking,
				'timeout'  => $blocking ? 10 : 0.01,
				'headers'  => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'     => wp_json_encode( $batch ),
			)
		);
		update_option( 'aiorank_aic_last_flush', time(), false );
	} catch ( \Throwable $e ) {
		// Fail silently.
	}
}

add_filter( 'cron_schedules', 'aiorank_aic_schedules' );
function aiorank_aic_schedules( $schedules ) {
	$schedules['aiorank_aic_5min'] = array(
		'interval' => 300,
		'display'  => 'Every 5 minutes (BotTrail)',
	);
	return $schedules;
}
add_action( 'aiorank_aic_cron', 'aiorank_aic_cron_flush' );
function aiorank_aic_cron_flush() {
	aiorank_aic_flush( true );
}
add_action( 'init', 'aiorank_aic_ensure_cron' );
function aiorank_aic_ensure_cron() {
	if ( ! wp_next_scheduled( 'aiorank_aic_watch' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'aiorank_aic_watch' );
	}
	if ( '' !== aiorank_aic_opt( 'token' ) && aiorank_aic_opt( 'ingest' ) ) {
		if ( ! wp_next_scheduled( 'aiorank_aic_cron' ) ) {
			wp_schedule_event( time() + 300, 'aiorank_aic_5min', 'aiorank_aic_cron' );
		}
	} elseif ( wp_next_scheduled( 'aiorank_aic_cron' ) ) {
		wp_clear_scheduled_hook( 'aiorank_aic_cron' );
	}
}
register_deactivation_hook( AIORANK_AIC_FILE, 'aiorank_aic_deactivate' );
function aiorank_aic_deactivate() {
	wp_clear_scheduled_hook( 'aiorank_aic_cron' );
	wp_clear_scheduled_hook( 'aiorank_aic_watch' );
	wp_clear_scheduled_hook( 'aiorank_aic_ix_send' );
	wp_clear_scheduled_hook( 'aiorank_aic_llms_rebuild' );
}

// ---- llms.txt ---------------------------------------------------------------
add_action( 'init', 'aiorank_aic_serve_llms', 1 );
function aiorank_aic_serve_llms() {
	if ( ! aiorank_aic_opt( 'llms_on' ) ) {
		return;
	}
	$path = strtok( aiorank_aic_server( 'REQUEST_URI' ), '?' );
	if ( wp_parse_url( home_url( '/llms.txt' ), PHP_URL_PATH ) === $path ) {
		$file = 'llms.txt';
		$text = (string) get_option( 'aiorank_aic_llms', '' );
	} elseif ( aiorank_aic_opt( 'llms_full_on' ) && wp_parse_url( home_url( '/llms-full.txt' ), PHP_URL_PATH ) === $path ) {
		$file = 'llms-full.txt';
		$text = aiorank_aic_llms_full();
	} else {
		return;
	}
	if ( '' === trim( $text ) ) {
		return;
	}
	aiorank_aic_llms_hit( $file );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' );
	// text/plain, not HTML: escaping would corrupt it (& → &amp;). The text was
	// sanitized with sanitize_textarea_field() when the admin saved it.
	echo $text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain-text response, sanitized on save.
	exit;
}

function aiorank_aic_build_llms() {
	$lines   = array();
	$lines[] = '# ' . wp_strip_all_tags( get_bloginfo( 'name' ) );
	$lines[] = '';
	$desc = wp_strip_all_tags( get_bloginfo( 'description' ) );
	if ( '' !== $desc ) {
		$lines[] = '> ' . $desc;
		$lines[] = '';
	}
	$excerpt = function ( $post ) {
		$t = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 25, '…' );
		return trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $t ), ENT_QUOTES, 'UTF-8' ) ) );
	};
	$pages = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 40, 'orderby' => 'menu_order title', 'order' => 'ASC', 'has_password' => false ) );
	if ( $pages ) {
		$lines[] = '## Pages';
		foreach ( $pages as $p ) {
			$e = $excerpt( $p );
			$lines[] = '- [' . wp_strip_all_tags( get_the_title( $p ) ) . '](' . get_permalink( $p ) . ')' . ( '' !== $e ? ': ' . $e : '' );
		}
		$lines[] = '';
	}
	$posts = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 20, 'has_password' => false ) );
	if ( $posts ) {
		$lines[] = '## Articles';
		foreach ( $posts as $p ) {
			$e = $excerpt( $p );
			$lines[] = '- [' . wp_strip_all_tags( get_the_title( $p ) ) . '](' . get_permalink( $p ) . ')' . ( '' !== $e ? ': ' . $e : '' );
		}
		$lines[] = '';
	}
	// WooCommerce products (2.9.0).
	$products = post_type_exists( 'product' ) ? get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => 40, 'has_password' => false ) ) : array();
	if ( $products ) {
		$lines[] = '## Products';
		foreach ( $products as $p ) {
			$e = $excerpt( $p );
			$lines[] = '- [' . wp_strip_all_tags( get_the_title( $p ) ) . '](' . get_permalink( $p ) . ')' . ( '' !== $e ? ': ' . $e : '' );
		}
		$lines[] = '';
	}
	return implode( "\n", $lines );
}

// llms-full.txt (2.9.0): the plain text of the site's pages, posts and
// products, for assistants that read a whole site at once. Built on request,
// kept 12 hours, dropped whenever something is published or updated.
function aiorank_aic_llms_full() {
	$cached = get_transient( 'aiorank_aic_llms_full' );
	if ( is_string( $cached ) && '' !== $cached ) {
		return $cached;
	}
	$out  = array( '# ' . wp_strip_all_tags( get_bloginfo( 'name' ) ), '' );
	$desc = wp_strip_all_tags( get_bloginfo( 'description' ) );
	if ( '' !== $desc ) {
		$out[] = '> ' . $desc;
		$out[] = '';
	}
	$size  = 0;
	$types = array( 'page' => 40, 'post' => 30 );
	if ( post_type_exists( 'product' ) ) {
		$types['product'] = 30;
	}
	foreach ( $types as $type => $n ) {
		foreach ( get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => $n, 'has_password' => false ) ) as $p ) {
			$body  = html_entity_decode( wp_strip_all_tags( strip_shortcodes( (string) $p->post_content ) ), ENT_QUOTES, 'UTF-8' );
			$body  = trim( preg_replace( '/\n\s*\n+/', "\n\n", preg_replace( '/[ \t]+/', ' ', $body ) ) );
			$chunk = '## ' . wp_strip_all_tags( get_the_title( $p ) ) . "\nURL: " . get_permalink( $p ) . "\n\n" . $body . "\n";
			if ( $size + strlen( $chunk ) > 400000 ) {
				break 2;
			}
			$out[] = $chunk;
			$size += strlen( $chunk );
		}
	}
	$text = implode( "\n", $out );
	set_transient( 'aiorank_aic_llms_full', $text, 12 * HOUR_IN_SECONDS );
	return $text;
}

// Which AI crawlers fetched llms.txt / llms-full.txt (2.9.0), per file:
// label => array( 'n' => count, 'last' => time ). Kept on this site only.
function aiorank_aic_llms_hit( $file ) {
	$ua = (string) aiorank_aic_server( 'HTTP_USER_AGENT' );
	if ( '' === $ua || false !== stripos( $ua, AIORANK_AIC_TEST_AGENT ) ) {
		return;
	}
	$label = aiorank_aic_bot_label( $ua );
	if ( '' === $label ) {
		return;
	}
	$h = get_option( 'aiorank_aic_llms_hits', array() );
	$h = is_array( $h ) ? $h : array();
	if ( ! isset( $h[ $file ][ $label ] ) ) {
		$h[ $file ][ $label ] = array( 'n' => 0, 'last' => 0 );
	}
	$h[ $file ][ $label ]['n']    = (int) $h[ $file ][ $label ]['n'] + 1;
	$h[ $file ][ $label ]['last'] = time();
	update_option( 'aiorank_aic_llms_hits', $h, false );
}
// Both files together, most-read first: label => array( 'n', 'last' ).
function aiorank_aic_llms_hits_list() {
	$h   = get_option( 'aiorank_aic_llms_hits', array() );
	$out = array();
	foreach ( is_array( $h ) ? $h : array() as $rows ) {
		foreach ( (array) $rows as $label => $r ) {
			if ( ! isset( $out[ $label ] ) ) {
				$out[ $label ] = array( 'n' => 0, 'last' => 0 );
			}
			$out[ $label ]['n']   += (int) $r['n'];
			$out[ $label ]['last'] = max( $out[ $label ]['last'], (int) $r['last'] );
		}
	}
	uasort(
		$out,
		function ( $a, $b ) {
			return $b['n'] - $a['n'];
		}
	);
	return $out;
}

// Keep llms.txt up to date (2.9.0): rebuilt a minute after a page, post or
// product is published, updated or unpublished. On by default only for a site
// that never saved its own llms.txt, so earlier hand edits are never replaced.
function aiorank_aic_llms_auto() {
	$v = aiorank_aic_opt( 'llms_auto', null );
	if ( null === $v ) {
		return '' === (string) get_option( 'aiorank_aic_llms', '' );
	}
	return (bool) $v;
}
add_action( 'transition_post_status', 'aiorank_aic_llms_changed', 10, 3 );
function aiorank_aic_llms_changed( $new_status, $old_status, $post ) {
	if ( ( 'publish' !== $new_status && 'publish' !== $old_status ) || ! in_array( $post->post_type, array( 'page', 'post', 'product' ), true ) ) {
		return;
	}
	delete_transient( 'aiorank_aic_llms_full' );
	if ( aiorank_aic_opt( 'llms_on' ) && aiorank_aic_llms_auto() && ! wp_next_scheduled( 'aiorank_aic_llms_rebuild' ) ) {
		wp_schedule_single_event( time() + 60, 'aiorank_aic_llms_rebuild' );
	}
}
add_action( 'aiorank_aic_llms_rebuild', 'aiorank_aic_llms_rebuild' );
function aiorank_aic_llms_rebuild() {
	if ( ! aiorank_aic_llms_auto() ) {
		return;
	}
	if ( null === aiorank_aic_opt( 'llms_auto', null ) ) {
		aiorank_aic_set( 'llms_auto', 1 );
	}
	update_option( 'aiorank_aic_llms', aiorank_aic_build_llms(), false );
}

// ---- robots.txt check -------------------------------------------------------
// Paths sites normally keep crawlers out of (WordPress's own default robots.txt
// has Disallow: /wp-admin/) — not a problem for AI visibility, so not flagged.
// WooCommerce adds Disallow lines for its log and upload folders (2.5.0).
function aiorank_aic_routine_path( $path ) {
	$p = strtolower( trim( $path ) );
	foreach ( array( '/wp-admin', '/wp-includes', '/wp-login', '/xmlrpc.php', '/wp-json', '/cgi-bin', '/trackback', '/feed', '/comments', '/?s=', '/search', '/cart', '/checkout', '/my-account', '/account', '/login', '/admin', '/*?', '/*.php', '/wp-content/uploads/wc-logs', '/wp-content/uploads/woocommerce_', '/wp-content/plugins', '/wp-content/cache' ) as $r ) {
		if ( 0 === strpos( $p, $r ) ) {
			return true;
		}
	}
	return false;
}
// → array( 'ok' => bool, 'status' => int, 'rows' => array( token => array( 'state', 'line' ) ) )
function aiorank_aic_robots() {
	$res     = wp_remote_get( home_url( '/robots.txt' ), array( 'timeout' => 8, 'redirection' => 3 ) );
	$status  = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
	$virtual = false;
	if ( 200 !== $status && 404 !== $status ) {
		// Some hosts can't fetch their own URL. Without a real file in the root
		// folder, robots.txt is what WordPress builds — read that instead.
		if ( aiorank_aic_robots_is_file() ) {
			return array( 'ok' => false, 'status' => $status, 'rows' => array(), 'virtual' => false );
		}
		$status  = 200;
		$virtual = true;
	}
	$body = 200 === $status ? ( $virtual ? aiorank_aic_virtual_robots() : (string) wp_remote_retrieve_body( $res ) ) : '';
	// Groups: consecutive User-agent lines, then their rules.
	$groups = array();
	$cur    = null;
	$in_ua  = false;
	foreach ( preg_split( '/\r\n|\r|\n/', $body ) as $raw ) {
		$line = trim( preg_replace( '/#.*$/', '', $raw ) );
		if ( '' === $line || false === strpos( $line, ':' ) ) {
			continue;
		}
		list( $k, $v ) = array_map( 'trim', explode( ':', $line, 2 ) );
		$k = strtolower( $k );
		if ( 'user-agent' === $k ) {
			if ( ! $in_ua || null === $cur ) {
				$groups[] = array( 'agents' => array(), 'rules' => array() );
				$cur      = count( $groups ) - 1;
			}
			$groups[ $cur ]['agents'][] = strtolower( $v );
			$in_ua = true;
		} elseif ( ( 'disallow' === $k || 'allow' === $k ) && null !== $cur ) {
			$groups[ $cur ]['rules'][] = array( $k, $v, $raw );
			$in_ua = false;
		} else {
			$in_ua = false;
		}
	}
	$rows = array();
	foreach ( aiorank_aic_robot_tokens() as $token ) {
		$match = null;
		$star  = null;
		foreach ( $groups as $g ) {
			if ( in_array( strtolower( $token ), $g['agents'], true ) ) {
				$match = $g;
			}
			if ( in_array( '*', $g['agents'], true ) ) {
				$star = $g;
			}
		}
		$g     = $match ? $match : $star;
		$state = 'allowed';
		$line  = '';
		if ( $g ) {
			$root_block = false;
			$root_allow = false;
			$partial    = false;
			foreach ( $g['rules'] as $r ) {
				if ( 'disallow' === $r[0] && '/' === $r[1] ) {
					$root_block = true;
					$line       = trim( $r[2] );
				} elseif ( 'allow' === $r[0] && '/' === $r[1] ) {
					$root_allow = true;
				} elseif ( 'disallow' === $r[0] && '' !== $r[1] && ! aiorank_aic_routine_path( $r[1] ) ) {
					$partial = true;
					if ( '' === $line ) {
						$line = trim( $r[2] );
					}
				}
			}
			if ( $root_block && ! $root_allow ) {
				$state = 'blocked';
			} elseif ( $partial ) {
				$state = 'partial';
			}
			if ( 'allowed' !== $state ) {
				$line = 'User-agent: ' . ( $match ? $token : '*' ) . ' → ' . $line;
			}
		}
		$rows[ $token ] = array( 'state' => $state, 'line' => $line );
	}
	// Crawlers the owner chose to keep out (Block AI training) aren't a problem.
	$optout = aiorank_aic_training_blocked();
	foreach ( $rows as $tok => $r ) {
		if ( 'allowed' !== $r['state'] && in_array( $tok, $optout, true ) ) {
			$rows[ $tok ]['state'] = 'optout';
		}
	}
	return array( 'ok' => 200 === $status || 404 === $status, 'status' => $status, 'rows' => $rows, 'virtual' => $virtual );
}
// 'optout' = blocked on purpose with Block AI training (2.9.0).
function aiorank_aic_state_ok( $state ) {
	return 'allowed' === $state || 'optout' === $state;
}
function aiorank_aic_training_blocked() {
	$b = get_option( 'aiorank_aic_robots_block', array() );
	return is_array( $b ) ? array_values( array_intersect( aiorank_aic_training_tokens(), $b ) ) : array();
}

// ---- robots.txt fix + watch (2.2.0) ---------------------------------------
// WordPress serves robots.txt itself (the robots_txt filter) unless a real
// robots.txt file sits in the site's root folder — then only the host can
// change it, and the plugin shows which lines to remove instead.
function aiorank_aic_robots_is_file() {
	return file_exists( ABSPATH . 'robots.txt' );
}
// What WordPress would serve (same base as core's do_robots(), then filters).
function aiorank_aic_virtual_robots() {
	$public = (string) get_option( 'blog_public' );
	$output = "User-agent: *\n";
	if ( '0' === $public ) {
		$output .= "Disallow: /\n";
	} else {
		$path    = (string) wp_parse_url( site_url(), PHP_URL_PATH );
		$output .= 'Disallow: ' . $path . "/wp-admin/\n";
		$output .= 'Allow: ' . $path . "/wp-admin/admin-ajax.php\n";
	}
	return (string) apply_filters( 'robots_txt', $output, $public ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core's own robots.txt filter, applied the way do_robots() does.
}
function aiorank_aic_allowed_bots() {
	$a = get_option( 'aiorank_aic_robots_allow', array() );
	return is_array( $a ) ? array_values( array_intersect( aiorank_aic_robot_tokens(), $a ) ) : array();
}
// Runs last, after SEO plugins have built their robots.txt. Each crawler the
// owner chose is taken out of every existing group (a group left with no
// user-agent is dropped with its rules, so they can't fall into another
// group) and given its own group that allows the site, minus WordPress admin.
add_filter( 'robots_txt', 'aiorank_aic_robots_filter', 999 );
function aiorank_aic_robots_filter( $output ) {
	$allow = aiorank_aic_allowed_bots();
	$block = aiorank_aic_training_blocked();
	if ( ! $allow && ! $block ) {
		return $output;
	}
	$lc     = array_map( 'strtolower', array_merge( $allow, $block ) );
	$blocks = array();
	$cur    = null;
	$in_ua  = false;
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $output ) as $line ) {
		$t = trim( preg_replace( '/#.*$/', '', $line ) );
		if ( preg_match( '/^user-agent\s*:\s*(.*)$/i', $t, $m ) ) {
			if ( ! $in_ua ) {
				$blocks[] = array( 'ua' => array(), 'lines' => array() );
				$cur      = count( $blocks ) - 1;
			}
			$blocks[ $cur ]['ua'][] = trim( $m[1] );
			$in_ua                  = true;
			continue;
		}
		$in_ua = false;
		if ( null !== $cur && preg_match( '/^(allow|disallow|crawl-delay)\s*:/i', $t ) ) {
			$blocks[ $cur ]['lines'][] = $line;
		} else {
			$blocks[] = array( 'ua' => null, 'lines' => array( $line ) );
		}
	}
	$out = array();
	foreach ( $blocks as $b ) {
		if ( null === $b['ua'] ) {
			$out[] = $b['lines'][0];
			continue;
		}
		$keep = array();
		foreach ( $b['ua'] as $ua ) {
			if ( ! in_array( strtolower( $ua ), $lc, true ) ) {
				$keep[] = $ua;
			}
		}
		if ( ! $keep ) {
			continue;
		}
		foreach ( $keep as $ua ) {
			$out[] = 'User-agent: ' . $ua;
		}
		foreach ( $b['lines'] as $l ) {
			$out[] = $l;
		}
	}
	$path  = (string) wp_parse_url( site_url(), PHP_URL_PATH );
	if ( $allow ) {
		$out[] = '';
		$out[] = '# Allowed by the BotTrail plugin';
		foreach ( $allow as $token ) {
			$out[] = 'User-agent: ' . $token;
			$out[] = 'Allow: /';
			$out[] = 'Disallow: ' . $path . '/wp-admin/';
			$out[] = 'Allow: ' . $path . '/wp-admin/admin-ajax.php';
			$out[] = '';
		}
	}
	if ( $block ) {
		$out[] = '';
		$out[] = '# AI training crawlers blocked by the BotTrail plugin (AI search crawlers stay allowed)';
		foreach ( $block as $token ) {
			$out[] = 'User-agent: ' . $token;
		}
		$out[] = 'Disallow: /';
		$out[] = '';
	}
	return implode( "\n", $out );
}

// Block AI training, keep AI search (2.9.0).
add_action( 'admin_post_aiorank_aic_training', 'aiorank_aic_training_save' );
function aiorank_aic_training_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}
	check_admin_referer( 'aiorank_aic_training' );
	if ( ! empty( $_POST['block_training'] ) ) {
		update_option( 'aiorank_aic_robots_block', aiorank_aic_training_tokens(), false );
		update_option( 'aiorank_aic_robots_allow', array_values( array_diff( aiorank_aic_allowed_bots(), aiorank_aic_training_tokens() ) ), false );
		$msg = 'AI training crawlers are now blocked. AI search and answer crawlers stay allowed.';
	} else {
		update_option( 'aiorank_aic_robots_block', array(), false );
		$msg = 'AI training crawlers are no longer blocked by BotTrail.';
	}
	aiorank_aic_watch_baseline();
	set_transient( 'aiorank_aic_msg', $msg, 120 );
	wp_safe_redirect( aiorank_aic_admin_url() . '#robots' );
	exit;
}

// "Share these numbers" (2.9.0): opens aiorank.io's card page with the last
// 30 days' counts. Nothing is sent unless the owner clicks.
function aiorank_aic_share_url( $local ) {
	$top = array();
	foreach ( $local['bots'] as $label => $b ) {
		if ( $b['month'] > 0 ) {
			$top[ $label ] = (int) $b['month'];
		}
	}
	arsort( $top );
	$args = array(
		'n'    => (string) array_sum( $top ),
		'bots' => (string) count( $top ),
		'top'  => implode( ',', array_slice( array_keys( $top ), 0, 3 ) ),
		'site' => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
		'from' => 'bottrail',
	);
	return add_query_arg( array_map( 'rawurlencode', $args ), AIORANK_AIC_BASE . '/crawler-card' );
}

add_action( 'admin_post_aiorank_aic_robots_fix', 'aiorank_aic_robots_fix' );
function aiorank_aic_robots_fix() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}
	check_admin_referer( 'aiorank_aic_robots_fix' );
	$picked = isset( $_POST['bots'] ) && is_array( $_POST['bots'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['bots'] ) ) : array();
	$picked = array_values( array_intersect( aiorank_aic_robot_tokens(), $picked ) );
	$now    = aiorank_aic_allowed_bots();
	if ( isset( $_POST['undo'] ) ) {
		update_option( 'aiorank_aic_robots_allow', array(), false );
		$msg = 'Removed the Allow lines BotTrail added. Your robots.txt is back to what your site or SEO plugin serves.';
	} elseif ( $picked ) {
		update_option( 'aiorank_aic_robots_allow', array_values( array_unique( array_merge( $now, $picked ) ) ), false );
		$msg = 'Now allowed: ' . implode( ', ', $picked ) . '. Re-checked below.';
		aiorank_aic_win( 'unblocked' );
	} else {
		$msg = 'Tick at least one crawler to allow.';
	}
	aiorank_aic_watch_baseline();
	set_transient( 'aiorank_aic_msg', $msg, 120 );
	wp_safe_redirect( aiorank_aic_admin_url() . '#robots' );
	exit;
}

// Daily watch: alert when an AI crawler becomes blocked (a security or SEO
// plugin, or a site change, can add a block without anyone noticing).
// Stored in its own option: blocked = tokens blocked at the last check,
// alert = newly blocked since the owner last looked, email = opted in.
function aiorank_aic_watch_get() {
	$w = get_option( 'aiorank_aic_robots_watch', array() );
	return array_merge( array( 'blocked' => null, 'alert' => array(), 'email' => 0, 'checked' => 0 ), is_array( $w ) ? $w : array() );
}
function aiorank_aic_blocked_now( $robots = null ) {
	$robots = $robots ? $robots : aiorank_aic_robots();
	if ( empty( $robots['ok'] ) ) {
		return null;
	}
	$out = array();
	foreach ( $robots['rows'] as $token => $r ) {
		if ( ! aiorank_aic_state_ok( $r['state'] ) ) {
			$out[] = $token;
		}
	}
	return $out;
}
// The owner has seen the current state: it becomes the baseline, alert cleared.
function aiorank_aic_watch_baseline( $robots = null ) {
	$now = aiorank_aic_blocked_now( $robots );
	if ( null === $now ) {
		return;
	}
	$w            = aiorank_aic_watch_get();
	$w['blocked'] = $now;
	$w['alert']   = array();
	$w['checked'] = time();
	update_option( 'aiorank_aic_robots_watch', $w, false );
}
add_action( 'aiorank_aic_watch', 'aiorank_aic_watch_run' );
function aiorank_aic_watch_run() {
	$now = aiorank_aic_blocked_now();
	if ( null === $now ) {
		return; // couldn't check — never alert on a failed fetch
	}
	$w   = aiorank_aic_watch_get();
	$new = null === $w['blocked'] ? array() : array_values( array_diff( $now, $w['blocked'] ) );
	if ( $new ) {
		$w['alert'] = array_values( array_unique( array_merge( $w['alert'], $new ) ) );
		if ( ! empty( $w['email'] ) ) {
			wp_mail(
				get_option( 'admin_email' ),
				'[' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . '] AI crawlers are now blocked by robots.txt',
				'Your robots.txt now blocks: ' . implode( ', ', $new ) . ".\n\nBlocked AI crawlers can't read your pages, so those AI assistants can't quote or recommend them.\n\nReview and fix it in WordPress: " . aiorank_aic_admin_url() . "#robots\n\n— AIORank plugin (stop these emails on the same page)"
			);
		}
	}
	$w['blocked'] = $now;
	$w['checked'] = time();
	update_option( 'aiorank_aic_robots_watch', $w, false );
}
add_action( 'admin_post_aiorank_aic_watch_email', 'aiorank_aic_watch_email' );
function aiorank_aic_watch_email() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}
	check_admin_referer( 'aiorank_aic_watch_email' );
	$w          = aiorank_aic_watch_get();
	$w['email'] = empty( $_POST['email_alerts'] ) ? 0 : 1;
	update_option( 'aiorank_aic_robots_watch', $w, false );
	set_transient( 'aiorank_aic_msg', $w['email'] ? 'We\'ll email ' . get_option( 'admin_email' ) . ' if an AI crawler gets blocked.' : 'Email alerts are off.', 120 );
	wp_safe_redirect( aiorank_aic_admin_url() . '#robots' );
	exit;
}
add_action( 'admin_post_aiorank_aic_digest', 'aiorank_aic_digest_toggle' );
function aiorank_aic_digest_toggle() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}
	check_admin_referer( 'aiorank_aic_digest' );
	$e           = aiorank_aic_engage_get();
	$e['digest'] = empty( $_POST['digest'] ) ? 0 : 1;
	aiorank_aic_engage_set( $e );
	set_transient( 'aiorank_aic_msg', $e['digest'] ? 'Weekly email on: ' . get_option( 'admin_email' ) . ' gets a short AI crawler summary once a week.' : 'Weekly email is off.', 120 );
	wp_safe_redirect( aiorank_aic_admin_url() . '#robots' );
	exit;
}
add_action( 'admin_post_aiorank_aic_watch_dismiss', 'aiorank_aic_watch_dismiss' );
function aiorank_aic_watch_dismiss() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}
	check_admin_referer( 'aiorank_aic_watch_dismiss' );
	$w          = aiorank_aic_watch_get();
	$w['alert'] = array();
	update_option( 'aiorank_aic_robots_watch', $w, false );
	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
	exit;
}
// Only on the Dashboard, Plugins and AIORank screens — not every admin page.
add_action( 'admin_notices', 'aiorank_aic_watch_notice' );
function aiorank_aic_watch_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins', 'toplevel_page_' . AIORANK_AIC_PAGE ), true ) ) {
		return;
	}
	$w = aiorank_aic_watch_get();
	if ( ! $w['alert'] ) {
		return;
	}
	$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=aiorank_aic_watch_dismiss' ), 'aiorank_aic_watch_dismiss' );
	echo '<div class="notice notice-warning"><p><strong>BotTrail:</strong> your robots.txt now blocks ' . esc_html( implode( ', ', $w['alert'] ) ) . ' — those AI assistants can\'t read your pages. <a href="' . esc_url( aiorank_aic_admin_url() . '#robots' ) . '">Review and fix</a> · <a href="' . esc_url( $dismiss ) . '">Dismiss</a></p></div>';
}

// ---- Weekly email, review ask, tip (2.6.0) -------------------------------------
// Weekly email: opt-in (off until ticked), sent by this site's own wp_mail to
// the admin email about once a week, from the counts already kept here —
// nothing is sent to AIORank. Review ask: shown on this plugin's own screen
// only, after a "win" (an AI crawler unblocked here, 14+ days with 50+ AI
// crawler visits in 30 days) or once the first two Get started steps (AI
// crawlers allowed, llms.txt on) are done (2.8.0).
// Each ask stays up for a day, then waits 2 days; "Maybe later" waits 2 days;
// at most AIORANK_AIC_MAX_ASKS asks, and "Don't ask again" ends it. One option
// holds all of it (removed on uninstall).
define( 'AIORANK_AIC_REVIEW_URL', 'https://wordpress.org/support/plugin/bottrail/reviews/#new-post' );
define( 'AIORANK_AIC_MAX_ASKS', 6 );
define( 'AIORANK_AIC_ASK_REVIEW', true );
function aiorank_aic_engage_get() {
	$e = get_option( 'aiorank_aic_engage', array() );
	return array_merge( array( 'installed' => 0, 'digest' => 0, 'digest_sent' => 0, 'win' => '', 'win_n' => 0, 'review' => '', 'snooze' => 0, 'asks' => 0, 'ask_at' => 0, 'guide_hidden' => 0, 'cache_ok' => 0 ), is_array( $e ) ? $e : array() );
}
function aiorank_aic_engage_set( $e ) {
	update_option( 'aiorank_aic_engage', $e, false );
}
add_action( 'admin_init', 'aiorank_aic_engage_init' );
function aiorank_aic_engage_init() {
	$e = aiorank_aic_engage_get();
	if ( ! $e['installed'] ) {
		$e['installed'] = time();
		aiorank_aic_engage_set( $e );
	}
}
// Records the first win only; later wins don't move the ask.
function aiorank_aic_win( $kind, $n = 0 ) {
	$e = aiorank_aic_engage_get();
	if ( '' === $e['win'] ) {
		$e['win']   = $kind;
		$e['win_n'] = (int) $n;
		aiorank_aic_engage_set( $e );
	}
}

// The last 7 days, from the counts this site keeps.
function aiorank_aic_week_numbers() {
	$s     = get_option( AIORANK_AIC_STATS, array() );
	$since = gmdate( 'Y-m-d', time() - 7 * DAY_IN_SECONDS );
	$bots  = array();
	$total = 0;
	$refs  = 0;
	foreach ( ( isset( $s['days'] ) && is_array( $s['days'] ) ) ? $s['days'] : array() as $day => $counts ) {
		if ( $day <= $since ) {
			continue;
		}
		foreach ( (array) $counts as $label => $n ) {
			$n = (int) $n;
			if ( 'AI answers' === $label ) {
				$refs += $n;
				continue;
			}
			$bots[ $label ] = ( isset( $bots[ $label ] ) ? $bots[ $label ] : 0 ) + $n;
			$total         += $n;
		}
	}
	arsort( $bots );
	$ai      = 0;
	$sources = array();
	if ( aiorank_aic_visits_ready() ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table; name from $wpdb->prefix.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT src, SUM(n) AS n FROM {$wpdb->prefix}aiorank_aic_visits WHERE day > %s AND src <> '' GROUP BY src ORDER BY n DESC", $since ), ARRAY_A );
		foreach ( (array) $rows as $r ) {
			$sources[ aiorank_aic_ai_label( $r['src'] ) ] = (int) $r['n'];
			$ai                                          += (int) $r['n'];
		}
	}
	return array( 'bots' => $bots, 'total' => $total, 'ai' => max( $ai, $refs ), 'sources' => $sources );
}

add_action( 'aiorank_aic_watch', 'aiorank_aic_digest_run' );
function aiorank_aic_digest_run() {
	$e = aiorank_aic_engage_get();
	if ( empty( $e['digest'] ) || time() - (int) $e['digest_sent'] < 6 * DAY_IN_SECONDS ) {
		return;
	}
	$w     = aiorank_aic_week_numbers();
	$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$watch = aiorank_aic_watch_get();
	$l     = array();
	$l[]   = 'AI crawlers read ' . $site . ' ' . number_format_i18n( $w['total'] ) . ' times in the last 7 days.';
	foreach ( array_slice( $w['bots'], 0, 6, true ) as $label => $n ) {
		$l[] = '  ' . $label . ': ' . number_format_i18n( $n );
	}
	$l[] = '';
	if ( $w['ai'] ) {
		$l[] = 'Visits from AI answers: ' . number_format_i18n( $w['ai'] ) . '.';
		foreach ( array_slice( $w['sources'], 0, 5, true ) as $label => $n ) {
			$l[] = '  ' . $label . ': ' . number_format_i18n( $n );
		}
	} else {
		$l[] = 'No visits from AI answers this week.';
	}
	if ( ! empty( $watch['blocked'] ) ) {
		$l[] = '';
		$l[] = 'Still blocked by your robots.txt: ' . implode( ', ', $watch['blocked'] ) . '. Fix it in one click: ' . aiorank_aic_admin_url() . '#robots';
	}
	$l[] = '';
	$l[] = 'Full report: ' . aiorank_aic_admin_url();
	$l[] = 'Does ChatGPT recommend your site? Free check: https://www.aiorank.io/tools/ai-mention-checker?utm_source=bottrail&utm_medium=weekly-email';
	$l[] = '';
	$l[] = '— BotTrail weekly email. Turn it off in WordPress: ' . aiorank_aic_admin_url() . '#robots';
	wp_mail( get_option( 'admin_email' ), '[' . $site . '] Your AI crawler week: ' . number_format_i18n( $w['total'] ) . ' visits', implode( "\n", $l ) );
	$e['digest_sent'] = time();
	aiorank_aic_engage_set( $e );
}

add_action( 'admin_post_aiorank_aic_review', 'aiorank_aic_review' );
function aiorank_aic_review() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}
	check_admin_referer( 'aiorank_aic_review' );
	$e      = aiorank_aic_engage_get();
	$choice = isset( $_POST['choice'] ) ? sanitize_key( wp_unslash( $_POST['choice'] ) ) : '';
	if ( 'rate' === $choice ) {
		$e['review'] = 'done';
		aiorank_aic_engage_set( $e );
		add_filter(
			'allowed_redirect_hosts',
			function ( $hosts ) {
				$hosts[] = 'wordpress.org';
				return $hosts;
			}
		);
		wp_safe_redirect( AIORANK_AIC_REVIEW_URL );
		exit;
	}
	if ( 'never' === $choice ) {
		$e['review'] = 'never';
	} else {
		$e['snooze'] = time() + 2 * DAY_IN_SECONDS;
		$e['ask_at'] = 0;
	}
	aiorank_aic_engage_set( $e );
	wp_safe_redirect( aiorank_aic_admin_url() );
	exit;
}
function aiorank_aic_tip_url() {
	return AIORANK_AIC_BASE . '/tip?from=bottrail';
}
// The review card, on this plugin's screen only.
function aiorank_aic_review_card( $done = 0, $all = 0, $first_two = false ) {
	if ( ! AIORANK_AIC_ASK_REVIEW ) {
		return;
	}
	$e = aiorank_aic_engage_get();
	if ( '' !== $e['review'] || ( '' === $e['win'] && ! $first_two ) || time() < (int) $e['snooze'] ) {
		return;
	}
	$since = time() - (int) $e['ask_at'];
	if ( ! $e['ask_at'] || $since >= DAY_IN_SECONDS ) {
		// No ask showing: start a new one, at most every 2 days.
		if ( (int) $e['asks'] >= AIORANK_AIC_MAX_ASKS || ( $e['ask_at'] && $since < 2 * DAY_IN_SECONDS ) ) {
			return;
		}
		$e['asks']   = (int) $e['asks'] + 1;
		$e['ask_at'] = time();
		aiorank_aic_engage_set( $e );
	}
	if ( '' === $e['win'] ) {
		/* translators: 1: steps done, 2: all steps */
		$title = sprintf( 'Nice work: %1$d of %2$d Get started steps done.', $done, $all );
	} elseif ( 'unblocked' === $e['win'] ) {
		$title = 'AI crawlers can read your site again.';
	} elseif ( 'ai_visits' === $e['win'] ) {
		/* translators: %s: number of visits */
		$title = sprintf( '%s visits came from AI answers this month.', number_format_i18n( $e['win_n'] ) );
	} else {
		/* translators: %s: number of crawler visits */
		$title = sprintf( 'BotTrail counted %s AI crawler visits this month.', number_format_i18n( $e['win_n'] ) );
	}
	$action = admin_url( 'admin-post.php' );
	?>
	<div class="aior-card aior-ask">
		<div>
			<b><?php echo esc_html( $title ); ?></b>
			<p>If BotTrail is useful, a short review on WordPress.org helps other site owners find it. It's free and we read every one.</p>
		</div>
		<div class="aior-row">
			<form method="post" action="<?php echo esc_url( $action ); ?>" target="_blank">
				<input type="hidden" name="action" value="aiorank_aic_review" />
				<input type="hidden" name="choice" value="rate" />
				<?php wp_nonce_field( 'aiorank_aic_review' ); ?>
				<button type="submit" class="aior-btn">&#9733; Leave a review</button>
			</form>
			<a class="aior-btn ghost" href="<?php echo esc_url( aiorank_aic_tip_url() ); ?>" target="_blank" rel="noopener">&#9749; Buy us a coffee</a>
			<form method="post" action="<?php echo esc_url( $action ); ?>">
				<input type="hidden" name="action" value="aiorank_aic_review" />
				<?php wp_nonce_field( 'aiorank_aic_review' ); ?>
				<button type="submit" name="choice" value="later" class="aior-link">Maybe later</button>
				<button type="submit" name="choice" value="never" class="aior-link">Don't ask again</button>
			</form>
		</div>
	</div>
	<?php
}

// ---- First days: Get started (2.8.0) ---------------------------------------------
// A new install has little to count yet, so the screen opens with what to do
// now (steps ticked off from the site's own settings) and when each number
// usually shows. Shown for the first 14 days, or until every step is done;
// "Hide" ends it. The times are typical, never promised.
define( 'AIORANK_AIC_GUIDE_DAYS', 14 );
add_action( 'admin_post_aiorank_aic_guide', 'aiorank_aic_guide_save' );
function aiorank_aic_guide_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}
	check_admin_referer( 'aiorank_aic_guide' );
	$e  = aiorank_aic_engage_get();
	$do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	if ( 'hide' === $do ) {
		$e['guide_hidden'] = 1;
	} elseif ( 'cache' === $do ) {
		$e['cache_ok'] = 1;
	}
	aiorank_aic_engage_set( $e );
	wp_safe_redirect( aiorank_aic_admin_url() . ( 'cache' === $do ? '#aior-start' : '' ) );
	exit;
}

// A page cache answers from saved copies, so PHP never runs and AI crawler
// visits aren't counted. → null, or array( name, where, excluded ) — excluded
// when its do-not-cache user agents (where they can be read) list GPTBot.
function aiorank_aic_page_cache() {
	$list = '';
	if ( defined( 'LSCWP_V' ) ) {
		$name  = 'LiteSpeed Cache';
		$where = 'LiteSpeed Cache → Cache → Excludes → Do Not Cache User Agents';
		$list  = wp_json_encode( get_option( 'litespeed.conf.cache-exc_useragents', '' ) );
	} elseif ( defined( 'WP_ROCKET_VERSION' ) ) {
		$name  = 'WP Rocket';
		$where = 'Settings → WP Rocket → Advanced Rules → Never Send Cache Pages For These User Agents';
		$r     = get_option( 'wp_rocket_settings', array() );
		$list  = wp_json_encode( is_array( $r ) && isset( $r['cache_reject_ua'] ) ? $r['cache_reject_ua'] : '' );
	} elseif ( defined( 'W3TC' ) ) {
		$name  = 'W3 Total Cache';
		$where = 'Performance → Page Cache → Advanced → Rejected user agents';
	} elseif ( defined( 'WPCACHEHOME' ) ) {
		$name  = 'WP Super Cache';
		$where = 'Settings → WP Super Cache → Advanced → Rejected User Agents';
		$list  = wp_json_encode( isset( $GLOBALS['cache_rejected_user_agent'] ) ? $GLOBALS['cache_rejected_user_agent'] : '' );
	} elseif ( defined( 'WP_CACHE' ) && WP_CACHE ) {
		$name  = 'Your page cache';
		$where = "your caching plugin's or host's cache settings (look for user agents not to cache)";
	} else {
		return null;
	}
	return array(
		'name'     => $name,
		'where'    => $where,
		'excluded' => false !== stripos( (string) $list, 'gptbot' ),
	);
}
function aiorank_aic_cache_agents() {
	$out = array();
	foreach ( aiorank_aic_bots() as $b ) {
		$out[] = $b[0];
	}
	return $out;
}

// The Get started steps, in order; each is done from the site's own state.
function aiorank_aic_steps( $robots, $blocked, $ready ) {
	$e      = aiorank_aic_engage_get();
	$hidden = '0' === (string) get_option( 'blog_public' );
	$open   = $robots['ok'] && ! $blocked && ! $hidden;
	if ( $open ) {
		$text = 'Every AI crawler is allowed by your robots.txt.';
	} elseif ( $hidden ) {
		$text = 'WordPress is set to discourage search engines, which turns AI crawlers away too.';
	} elseif ( $robots['ok'] ) {
		/* translators: %d: number of blocked crawlers */
		$text = sprintf( '%d AI crawlers are blocked by your robots.txt. Unblock them in one click.', count( $blocked ) );
	} else {
		$text = "Your robots.txt couldn't be read. Check it under Crawler access.";
	}
	$steps   = array();
	$steps[] = array(
		'done'  => $open,
		'title' => 'Let AI crawlers read your site',
		'text'  => $text,
		'href'  => $hidden ? admin_url( 'options-reading.php' ) : '#robots',
		'btn'   => $hidden ? 'Reading settings' : 'Crawler access',
	);
	$llms    = (bool) aiorank_aic_opt( 'llms_on' );
	$steps[] = array(
		'done'  => $llms,
		'title' => 'Turn on llms.txt',
		'text'  => $llms ? 'Your llms.txt is live at ' . home_url( '/llms.txt' ) . '.' : 'A short guide to your site that AI assistants can read, built from your pages in one click.',
		'href'  => '#llms',
		'btn'   => 'Set up llms.txt',
	);
	$cache = aiorank_aic_page_cache();
	if ( $cache ) {
		$ok      = $cache['excluded'] || ! empty( $e['cache_ok'] );
		$steps[] = array(
			'done'  => $ok,
			'title' => 'Let BotTrail count AI crawlers',
			'text'  => $ok ? $cache['name'] . ' sends AI crawlers your live pages, so their visits are counted.' : $cache['name'] . " serves saved copies of your pages, and visits to a saved copy aren't seen, so AI crawler counts can stay at 0. Tell it not to cache pages for AI crawlers:",
			'cache' => $ok ? null : $cache,
			'href'  => '',
			'btn'   => '',
		);
	}
	$other   = aiorank_aic_ix_other();
	$ix_on   = aiorank_aic_ix_get()['on'] || '' !== $other;
	$steps[] = array(
		'done'  => $ix_on,
		'title' => 'Turn on instant indexing',
		'text'  => $ix_on ? ( '' !== $other ? $other . ' already sends new pages to Bing.' : 'New and updated pages go to Bing within minutes.' ) : 'Send new and updated pages to Bing, whose index ChatGPT search answers from, within minutes.',
		'href'  => '#aior-indexnow',
		'btn'   => 'Instant indexing',
	);
	if ( $ready['rows'] ) {
		$top = $ready['rows'];
		usort(
			$top,
			function ( $a, $b ) {
				$x = ( isset( $a['reads'] ) ? $a['reads'] : 0 ) + ( isset( $a['ai'] ) ? $a['ai'] : 0 );
				$y = ( isset( $b['reads'] ) ? $b['reads'] : 0 ) + ( isset( $b['ai'] ) ? $b['ai'] : 0 );
				return $y - $x;
			}
		);
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- at most 20 ids, on this plugin's screen only.
		$with_q = get_posts( array( 'post_type' => array( 'post', 'page', 'product' ), 'post_status' => 'publish', 'numberposts' => 20, 'fields' => 'ids', 'no_found_rows' => true, 'meta_key' => AIORANK_AIC_Q_META ) );
		$with_q = array_values(
			array_filter(
				array_map( 'intval', $with_q ),
				function ( $id ) {
					return '' !== trim( (string) get_post_meta( $id, AIORANK_AIC_Q_META, true ) );
				}
			)
		);
		$need   = min( 3, count( $top ) );
		$q_next = 0;
		$faq    = false;
		$f_next = 0;
		foreach ( $top as $r ) {
			if ( ! $q_next && ! in_array( (int) $r['id'], $with_q, true ) ) {
				$q_next = (int) $r['id'];
			}
			if ( ! in_array( 'FAQ', $r['miss'], true ) ) {
				$faq = true;
			} elseif ( ! $f_next ) {
				$f_next = (int) $r['id'];
			}
		}
		$q_done  = count( $with_q ) >= $need;
		$steps[] = array(
			'done'  => $q_done,
			'title' => 'Add the buyer question to your main posts',
			/* translators: 1: posts done, 2: posts to do */
			'text'  => sprintf( 'Open a post, type the question buyers ask ChatGPT in the BotTrail panel, and see its AI score with what to fix. %1$d of %2$d done.', min( count( $with_q ), $need ), $need ),
			'href'  => $q_next ? (string) get_edit_post_link( $q_next, 'raw' ) : '',
			'btn'   => 'Open your most-read post',
		);
		$steps[] = array(
			'done'  => $faq,
			'title' => 'Add an FAQ to one page',
			'text'  => $faq ? 'At least one page has an FAQ, the format AI answers quote most.' : 'Questions with short answers are the format AI answers quote most. In the editor, add the "FAQ (AI-ready)" block.',
			'href'  => $f_next ? (string) get_edit_post_link( $f_next, 'raw' ) : '',
			'btn'   => 'Open your most-read page',
		);
	}
	return $steps;
}

function aiorank_aic_guide_card( $steps, $local, $visits, $woo ) {
	$e = aiorank_aic_engage_get();
	if ( ! empty( $e['guide_hidden'] ) ) {
		return;
	}
	$since = $e['installed'] ? (int) $e['installed'] : time();
	$day   = max( 1, (int) floor( ( time() - $since ) / DAY_IN_SECONDS ) + 1 );
	$done  = count( array_filter( array_column( $steps, 'done' ) ) );
	$all   = count( $steps );
	if ( $done >= $all && $day > AIORANK_AIC_GUIDE_DAYS ) {
		return;
	}
	$people = $visits && $visits['visits'];
	$ai     = ( $visits && $visits['ai'] ) || $local['refs'];
	$when   = array(
		array( true, 'Now', 'AI readiness score and a score for every page' ),
		array( true, 'Now', 'Which AI crawlers your robots.txt lets in' ),
	);
	if ( null !== $woo ) {
		$when[] = array( true, 'Now', 'Orders that came from AI answers, from your existing WooCommerce orders' );
	}
	$when[] = $local['since'] ? array( true, 'Since ' . date_i18n( 'M j', strtotime( $local['since'] ) ), 'AI crawler visits' ) : array( false, 'Usually a few days to a week, sooner on busy sites', 'First AI crawler visits' );
	$when[] = array( (bool) $people, $people ? 'Counting' : 'As people open your pages', 'What share of your visits come from AI' );
	$when[] = array( (bool) $ai, $ai ? 'Seen' : 'Weeks, and only once AI answers link to you', 'Visitors sent by ChatGPT, Perplexity and other AI answers' );
	if ( ! empty( $e['digest'] ) ) {
		$when[] = array( ! empty( $e['digest_sent'] ), ! empty( $e['digest_sent'] ) ? 'Sent' : 'Within a week', 'Your weekly email' );
	}
	$when[] = array( $day >= AIORANK_AIC_GUIDE_DAYS, $day >= AIORANK_AIC_GUIDE_DAYS ? 'Ready' : date_i18n( 'M j', $since + ( AIORANK_AIC_GUIDE_DAYS - 1 ) * DAY_IN_SECONDS ), 'Two weeks of numbers to compare' );
	$act = admin_url( 'admin-post.php' );
	?>
	<div id="aior-start" class="aior-grid aior-2">
		<div class="aior-card">
			<div class="aior-head">
				<div>
					<h2>Get started</h2>
					<p class="lead"><?php echo (int) $done; ?> of <?php echo (int) $all; ?> done · about 5 minutes · each step helps AI find and quote your site</p>
				</div>
				<form method="post" action="<?php echo esc_url( $act ); ?>">
					<input type="hidden" name="action" value="aiorank_aic_guide" />
					<?php wp_nonce_field( 'aiorank_aic_guide' ); ?>
					<button type="submit" name="do" value="hide" class="aior-btn link">Hide</button>
				</form>
			</div>
			<div class="aior-prog"><span style="width:<?php echo esc_attr( (string) round( $done / max( 1, $all ) * 100 ) ); ?>%"></span></div>
			<ol class="aior-steps">
				<?php foreach ( $steps as $st ) : ?>
					<li class="<?php echo $st['done'] ? 'done' : ''; ?>">
						<span class="ic"><?php echo $st['done'] ? '✓' : ''; ?></span>
						<div>
							<b><?php echo esc_html( $st['title'] ); ?></b>
							<p><?php echo esc_html( $st['text'] ); ?></p>
							<?php if ( ! empty( $st['cache'] ) ) : ?>
								<p>In <b><?php echo esc_html( $st['cache']['where'] ); ?></b>, add these lines and save:</p>
								<textarea class="aior-code" rows="4" readonly onclick="this.select()" aria-label="AI crawler user agents"><?php echo esc_textarea( implode( "\n", aiorank_aic_cache_agents() ) ); ?></textarea>
								<form method="post" action="<?php echo esc_url( $act ); ?>">
									<input type="hidden" name="action" value="aiorank_aic_guide" />
									<?php wp_nonce_field( 'aiorank_aic_guide' ); ?>
									<button type="submit" name="do" value="cache" class="aior-btn sm">I've done this</button>
								</form>
							<?php elseif ( ! $st['done'] && '' !== $st['href'] ) : ?>
								<a class="aior-btn sm" href="<?php echo esc_url( $st['href'] ); ?>"><?php echo esc_html( $st['btn'] ); ?> →</a>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
		<div class="aior-card">
			<h2>When your numbers show up</h2>
			<p class="lead">Day <?php echo (int) $day; ?> · counting since <?php echo esc_html( date_i18n( 'M j, Y', $since ) ); ?></p>
			<ul class="aior-when">
				<?php foreach ( $when as $w ) : ?>
					<li class="<?php echo $w[0] ? 'done' : ''; ?>"><span class="ic"><?php echo $w[0] ? '✓' : ''; ?></span><div><b><?php echo esc_html( $w[2] ); ?></b><span><?php echo esc_html( $w[1] ); ?></span></div></li>
				<?php endforeach; ?>
			</ul>
			<p class="aior-fine">Typical times, not promises: they depend on how often AI crawlers visit your site.</p>
		</div>
	</div>
	<?php
}

// Sections with nothing counted yet, as one card instead of empty ones.
function aiorank_aic_wait_card( $rows ) {
	if ( ! $rows ) {
		return;
	}
	?>
	<div class="aior-grid">
		<div class="aior-card aior-wait">
			<h2>Still counting</h2>
			<p class="lead">These fill in by themselves as AI crawlers and visitors arrive.</p>
			<?php foreach ( $rows as $r ) : ?>
				<div id="<?php echo esc_attr( $r[0] ); ?>" class="aior-wrow">
					<span class="ic"><?php echo aiorank_aic_icon( $r[1], 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
					<div><b><?php echo esc_html( $r[2] ); ?></b><p><?php echo esc_html( $r[3] ); ?></p></div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}

// ---- AI answer score per post (2.7.0) -------------------------------------------
// Like an SEO plugin's focus keyword, for AI: the writer types the question
// buyers ask AI assistants; the score adds four checks for that question to
// the eight page checks (aiorank_aic_check_html). The editor panel
// (aiorank_aic_editor_js) is the JS twin — same stop words (passed in), same
// thresholds. Computed on the fly, nothing stored but the question.
define( 'AIORANK_AIC_Q_META', '_aiorank_aic_question' );
add_action( 'init', 'aiorank_aic_register_meta' );
function aiorank_aic_register_meta() {
	foreach ( array( 'post', 'page', 'product' ) as $type ) {
		register_post_meta(
			$type,
			AIORANK_AIC_Q_META,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => function ( $allowed, $meta_key, $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
			)
		);
	}
}
function aiorank_aic_stopwords() {
	return array( 'a', 'an', 'the', 'is', 'are', 'was', 'were', 'be', 'to', 'of', 'in', 'on', 'for', 'and', 'or', 'with', 'what', 'how', 'why', 'when', 'where', 'which', 'who', 'can', 'does', 'do', 'should', 'will', 'i', 'my', 'me', 'you', 'your', 'it', 'its', 'vs', 'about', 'from', 'by', 'at', 'as', 'that', 'this', 'there', 'any', 'get', 'much', 'many', 'some', 'than', 'into', 'near' );
}
// Lower-case words, a trailing "s" dropped so "plugins" matches "plugin".
function aiorank_aic_tokens( $text ) {
	$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
	$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	preg_match_all( '/[\p{L}\p{N}]+/u', $text, $m );
	$out = array();
	foreach ( $m[0] as $w ) {
		$out[] = strlen( $w ) > 3 ? preg_replace( '/s$/', '', $w ) : $w;
	}
	return $out;
}
function aiorank_aic_terms( $question ) {
	$stop = array_flip( aiorank_aic_stopwords() );
	$out  = array();
	foreach ( aiorank_aic_tokens( $question ) as $w ) {
		if ( ! isset( $stop[ $w ] ) ) {
			$out[ $w ] = true;
		}
	}
	return array_keys( $out );
}
// Share of the question's terms found in $text (0..1).
function aiorank_aic_cover( $terms, $text ) {
	if ( ! $terms ) {
		return 0;
	}
	$have = array_flip( aiorank_aic_tokens( $text ) );
	$hit  = 0;
	foreach ( $terms as $t ) {
		$hit += isset( $have[ $t ] ) ? 1 : 0;
	}
	return $hit / count( $terms );
}
function aiorank_aic_question_checks( $question, $title, $slug, $html ) {
	$terms = aiorank_aic_terms( $question );
	if ( ! $terms ) {
		return array();
	}
	$first = '';
	preg_match_all( '#<p\b[^>]*>(.*?)</p>#is', (string) $html, $pm );
	foreach ( $pm[1] as $p ) {
		if ( aiorank_aic_words( $p ) > 0 ) {
			$first = $p;
			break;
		}
	}
	$head = 0;
	preg_match_all( '#<h[234]\b[^>]*>(.*?)</h[234]>#is', (string) $html, $hm );
	foreach ( $hm[1] as $h ) {
		$head = max( $head, aiorank_aic_cover( $terms, $h ) );
	}
	return array(
		array( 'ok' => aiorank_aic_cover( $terms, $title ) >= 0.6, 'q' => 'question in the title' ),
		array( 'ok' => $head >= 0.6, 'q' => 'question as a subheading' ),
		array( 'ok' => aiorank_aic_cover( $terms, $first ) >= 0.5, 'q' => 'answered in the opening' ),
		array( 'ok' => aiorank_aic_cover( $terms, str_replace( '-', ' ', urldecode( (string) $slug ) ) ) >= 0.5, 'q' => 'question words in the URL' ),
	);
}
function aiorank_aic_post_score( $post ) {
	$post     = get_post( $post );
	$question = $post ? (string) get_post_meta( $post->ID, AIORANK_AIC_Q_META, true ) : '';
	if ( ! $post ) {
		return null;
	}
	$checks = aiorank_aic_check_html( $post->post_content, (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$miss   = array();
	$pass   = 0;
	foreach ( array_merge( $checks, aiorank_aic_question_checks( $question, $post->post_title, $post->post_name, $post->post_content ) ) as $c ) {
		if ( $c['ok'] ) {
			$pass++;
		} else {
			$miss[] = isset( $c['short'] ) ? $c['short'] : $c['q'];
		}
	}
	$total = $pass + count( $miss );
	return array( 'score' => (int) round( $pass / $total * 100 ), 'miss' => $miss, 'question' => $question );
}
// "AI score" column in the Posts, Pages and Products lists.
add_action( 'admin_init', 'aiorank_aic_columns_init' );
function aiorank_aic_columns_init() {
	if ( aiorank_aic_locked() ) {
		return;
	}
	foreach ( array( 'post', 'page', 'product' ) as $type ) {
		add_filter( "manage_{$type}_posts_columns", 'aiorank_aic_add_column' );
		add_action( "manage_{$type}_posts_custom_column", 'aiorank_aic_show_column', 10, 2 );
	}
}
function aiorank_aic_add_column( $cols ) {
	$cols['aiorank_aic_score'] = 'AI score';
	return $cols;
}
function aiorank_aic_show_column( $col, $post_id ) {
	if ( 'aiorank_aic_score' !== $col ) {
		return;
	}
	$s = aiorank_aic_post_score( $post_id );
	if ( ! $s ) {
		return;
	}
	$tip = $s['miss'] ? 'To improve: ' . implode( ', ', $s['miss'] ) : 'Passes every AI check';
	$tip = ( '' !== $s['question'] ? 'Question: ' . $s['question'] . ' — ' : 'No question set (add one in the editor\'s AI check panel) — ' ) . $tip;
	$cls = $s['score'] >= 75 ? 'good' : ( $s['score'] >= 50 ? 'ok' : 'bad' );
	echo '<span class="aiorank-aic-score ' . esc_attr( $cls ) . '" title="' . esc_attr( $tip ) . '">' . (int) $s['score'] . '</span>';
}
add_action( 'admin_enqueue_scripts', 'aiorank_aic_list_style' );
function aiorank_aic_list_style( $hook ) {
	if ( 'edit.php' !== $hook ) {
		return;
	}
	wp_register_style( 'aiorank-aic-list', false, array(), AIORANK_AIC_VERSION );
	wp_enqueue_style( 'aiorank-aic-list' );
	wp_add_inline_style( 'aiorank-aic-list', '.column-aiorank_aic_score{width:74px}.aiorank-aic-score{display:inline-block;min-width:30px;padding:2px 7px;border-radius:99px;font-weight:600;text-align:center;cursor:help}.aiorank-aic-score.good{background:#e7f6ec;color:#0a6b2c}.aiorank-aic-score.ok{background:#fdf3dc;color:#7a5a06}.aiorank-aic-score.bad{background:#fbeaea;color:#a12a2a}' );
}

// ---- FAQ block (2.7.0) -----------------------------------------------------------
// A block-editor FAQ: question headings with short answers (the shape AI
// answers quote) plus FAQPage structured data. Rendered on the server, so the
// markup can change between versions without breaking saved posts. The block
// name stays "aiorank-aic/faq" in both builds. No structured data when the
// page also has Rank Math's or Yoast's FAQ block (one FAQPage per page).
add_action( 'init', 'aiorank_aic_faq_register' );
function aiorank_aic_faq_register() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}
	wp_register_script( 'aiorank-aic-faq', false, array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor' ), AIORANK_AIC_VERSION, true );
	wp_add_inline_script( 'aiorank-aic-faq', aiorank_aic_faq_js() );
	register_block_type(
		'aiorank-aic/faq',
		array(
			'api_version'     => 2,
			'editor_script'   => 'aiorank-aic-faq',
			'attributes'      => array(
				'heading' => array( 'type' => 'string', 'default' => 'Frequently asked questions' ),
				'items'   => array( 'type' => 'array', 'default' => array( array( 'q' => '', 'a' => '' ) ) ),
			),
			'render_callback' => 'aiorank_aic_faq_render',
		)
	);
}
function aiorank_aic_faq_items( $attrs ) {
	$out = array();
	foreach ( ( isset( $attrs['items'] ) && is_array( $attrs['items'] ) ) ? $attrs['items'] : array() as $it ) {
		$q = isset( $it['q'] ) ? trim( (string) $it['q'] ) : '';
		$a = isset( $it['a'] ) ? trim( (string) $it['a'] ) : '';
		if ( '' !== $q && '' !== $a ) {
			$out[] = array( 'q' => $q, 'a' => $a );
		}
	}
	return array_slice( $out, 0, 50 );
}
function aiorank_aic_faq_kses() {
	return array( 'a' => array( 'href' => true, 'rel' => true, 'target' => true ), 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'br' => array() );
}
function aiorank_aic_faq_render( $attrs ) {
	$items = aiorank_aic_faq_items( $attrs );
	if ( ! $items ) {
		return '';
	}
	$heading = isset( $attrs['heading'] ) ? trim( (string) $attrs['heading'] ) : '';
	$out     = '<div class="wp-block-aiorank-aic-faq">';
	if ( '' !== $heading ) {
		$out .= '<h2>' . esc_html( $heading ) . '</h2>';
	}
	foreach ( $items as $it ) {
		$out .= '<h3>' . esc_html( $it['q'] ) . '</h3>' . wpautop( wp_kses( $it['a'], aiorank_aic_faq_kses() ) );
	}
	return $out . '</div>';
}
function aiorank_aic_faq_blocks( $blocks ) {
	$out = array();
	foreach ( $blocks as $b ) {
		if ( 'aiorank-aic/faq' === $b['blockName'] ) {
			$out[] = $b['attrs'];
		}
		if ( ! empty( $b['innerBlocks'] ) ) {
			$out = array_merge( $out, aiorank_aic_faq_blocks( $b['innerBlocks'] ) );
		}
	}
	return $out;
}
add_action( 'wp_head', 'aiorank_aic_faq_schema', 30 );
function aiorank_aic_faq_schema() {
	if ( ! is_singular() ) {
		return;
	}
	$post = get_queried_object();
	if ( ! ( $post instanceof WP_Post ) || ! has_block( 'aiorank-aic/faq', $post ) || has_block( 'rank-math/faq-block', $post ) || has_block( 'yoast/faq-block', $post ) ) {
		return;
	}
	$qa = array();
	foreach ( aiorank_aic_faq_blocks( parse_blocks( $post->post_content ) ) as $attrs ) {
		foreach ( aiorank_aic_faq_items( $attrs ) as $it ) {
			$qa[] = array(
				'@type'          => 'Question',
				'name'           => wp_strip_all_tags( $it['q'] ),
				'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_kses( $it['a'], aiorank_aic_faq_kses() ) ),
			);
		}
	}
	if ( ! $qa ) {
		return;
	}
	$json = wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $qa ), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	echo '<script type="application/ld+json">' . $json . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-LD from wp_json_encode with JSON_HEX_TAG (no "<" can close the tag).
}
function aiorank_aic_faq_js() {
	return <<<'AIORANKFAQ'
(function (wp) {
	if (!wp || !wp.blocks || !wp.element || !wp.components || !wp.blockEditor) { return; }
	var el = wp.element.createElement, C = wp.components;
	wp.blocks.registerBlockType('aiorank-aic/faq', {
		apiVersion: 2,
		title: 'FAQ (AI-ready)',
		description: 'Questions with short, direct answers, plus FAQ structured data — the format AI assistants quote.',
		category: 'text',
		icon: 'editor-help',
		keywords: ['faq', 'questions', 'schema'],
		attributes: { heading: { type: 'string', default: 'Frequently asked questions' }, items: { type: 'array', default: [{ q: '', a: '' }] } },
		edit: function (props) {
			var items = props.attributes.items || [];
			function set(i, key, val) {
				var next = items.map(function (it, j) { return j === i ? Object.assign({}, it, (function () { var o = {}; o[key] = val; return o; })()) : it; });
				props.setAttributes({ items: next });
			}
			return el('div', wp.blockEditor.useBlockProps({ style: { border: '1px solid #e4e4e7', borderRadius: '8px', padding: '14px' } }),
				el(C.TextControl, { label: 'Heading (optional)', value: props.attributes.heading, onChange: function (v) { props.setAttributes({ heading: v }); } }),
				items.map(function (it, i) {
					return el('div', { key: i, style: { borderTop: '1px solid #f0f0f1', paddingTop: '10px', marginTop: '10px' } },
						el(C.TextControl, { label: 'Question ' + (i + 1), value: it.q, placeholder: 'e.g. How much does it cost?', onChange: function (v) { set(i, 'q', v); } }),
						el(C.TextareaControl, { label: 'Answer', value: it.a, rows: 3, help: 'Answer directly in the first sentence. Links, bold and italics allowed.', onChange: function (v) { set(i, 'a', v); } }),
						items.length > 1 ? el(C.Button, { isDestructive: true, variant: 'link', onClick: function () { props.setAttributes({ items: items.filter(function (x, j) { return j !== i; }) }); } }, 'Remove') : null);
				}),
				el(C.Button, { variant: 'secondary', style: { marginTop: '12px' }, onClick: function () { props.setAttributes({ items: items.concat([{ q: '', a: '' }]) }); } }, '+ Add question'));
		},
		save: function () { return null; }
	});
})(window.wp);
AIORANKFAQ;
}

// ---- AI crawler 404s + redirects (2.7.0) -----------------------------------------
// Pages AI crawlers (and visitors sent by AI answers) ask for that don't exist —
// often old URLs, or ones an AI assistant made up — kept here (200 paths max),
// with a one-click 301 to a page that does. Redirects are this site's own
// paths only (wp_safe_redirect).
function aiorank_aic_log_404( $path, $label ) {
	$path = substr( (string) $path, 0, 200 );
	if ( '' === $path || preg_match( '#\.(css|js|png|jpe?g|gif|svg|webp|avif|ico|woff2?|ttf|map)$#i', $path ) ) {
		return;
	}
	$log = get_option( 'aiorank_aic_404s', array() );
	$log = is_array( $log ) ? $log : array();
	if ( ! isset( $log[ $path ] ) ) {
		if ( count( $log ) >= 200 ) {
			uasort(
				$log,
				function ( $a, $b ) {
					return $a['last'] - $b['last'];
				}
			);
			$log = array_slice( $log, 50, null, true );
		}
		$log[ $path ] = array( 'n' => 0, 'last' => 0, 'by' => array() );
	}
	$log[ $path ]['n']++;
	$log[ $path ]['last']         = time();
	$log[ $path ]['by'][ $label ] = ( isset( $log[ $path ]['by'][ $label ] ) ? (int) $log[ $path ]['by'][ $label ] : 0 ) + 1;
	update_option( 'aiorank_aic_404s', $log, false );
}
function aiorank_aic_norm_path( $p ) {
	$p = '/' . ltrim( (string) strtok( trim( (string) $p ), '?#' ), '/' );
	return '/' === $p ? '/' : untrailingslashit( $p );
}
add_action( 'template_redirect', 'aiorank_aic_do_redirect', 1 );
function aiorank_aic_do_redirect() {
	$map = get_option( 'aiorank_aic_redirects', array() );
	if ( ! $map || ! is_array( $map ) ) {
		return;
	}
	$path = aiorank_aic_norm_path( aiorank_aic_server( 'REQUEST_URI' ) );
	if ( isset( $map[ $path ] ) ) {
		// Keep the query (utm_source=chatgpt.com etc.) so AI attribution survives the hop.
		$q  = (string) wp_parse_url( aiorank_aic_server( 'REQUEST_URI' ), PHP_URL_QUERY );
		$to = home_url( $map[ $path ] );
		wp_safe_redirect( '' === $q ? $to : $to . ( false === strpos( $to, '?' ) ? '?' : '&' ) . $q, 301, 'BotTrail' );
		exit;
	}
}
// A page that probably replaces a missing path: a published post whose
// slug or title matches the last part of it.
function aiorank_aic_guess( $path ) {
	$last  = basename( untrailingslashit( (string) $path ) );
	$words = trim( preg_replace( '/[^\p{L}\p{N}]+/u', ' ', preg_replace( '/\.[a-z0-9]+$/i', '', urldecode( $last ) ) ) );
	if ( '' === $words ) {
		return '';
	}
	$ids = get_posts(
		array(
			'post_type'     => array_values( get_post_types( array( 'public' => true ) ) ),
			'post_status'   => 'publish',
			's'             => $words,
			'numberposts'   => 1,
			'fields'        => 'ids',
			'no_found_rows' => true,
		)
	);
	return $ids ? (string) wp_parse_url( get_permalink( $ids[0] ), PHP_URL_PATH ) : '';
}
// Target: a path on this site, or a full URL on this site's host.
function aiorank_aic_clean_target( $to ) {
	$to = trim( (string) $to );
	if ( '' === $to ) {
		return '';
	}
	if ( preg_match( '#^https?://#i', $to ) ) {
		if ( strtolower( (string) wp_parse_url( $to, PHP_URL_HOST ) ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
			return '';
		}
		$q  = wp_parse_url( $to, PHP_URL_QUERY );
		$to = (string) wp_parse_url( $to, PHP_URL_PATH ) . ( $q ? '?' . $q : '' );
	}
	$home = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) );
	if ( '' !== $home && 0 === strpos( $to, $home . '/' ) ) {
		$to = substr( $to, strlen( $home ) );
	}
	return '/' . ltrim( sanitize_text_field( $to ), '/' );
}
add_action( 'admin_post_aiorank_aic_redirect', 'aiorank_aic_redirect_save' );
function aiorank_aic_redirect_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}
	check_admin_referer( 'aiorank_aic_redirect' );
	$do   = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	$from = isset( $_POST['from'] ) ? aiorank_aic_norm_path( sanitize_text_field( wp_unslash( $_POST['from'] ) ) ) : '';
	$map  = get_option( 'aiorank_aic_redirects', array() );
	$map  = is_array( $map ) ? $map : array();
	$log  = get_option( 'aiorank_aic_404s', array() );
	$log  = is_array( $log ) ? $log : array();
	$raw  = isset( $_POST['from'] ) ? sanitize_text_field( wp_unslash( $_POST['from'] ) ) : '';
	if ( 'add' === $do ) {
		$to = aiorank_aic_clean_target( isset( $_POST['to'] ) ? sanitize_text_field( wp_unslash( $_POST['to'] ) ) : '' );
		if ( '' === $to ) {
			$msg = 'Enter a page on this site to send it to (for example /pricing/).';
		} elseif ( aiorank_aic_norm_path( $to ) === $from ) {
			$msg = 'A page can\'t redirect to itself.';
		} else {
			$map[ $from ] = $to;
			unset( $log[ $raw ], $log[ $from ] );
			$msg = 'Redirect added: ' . $from . ' → ' . $to . ' (301).';
		}
	} elseif ( 'delete' === $do ) {
		unset( $map[ $from ] );
		$msg = 'Redirect removed: ' . $from . '.';
	} else {
		unset( $log[ $raw ] );
		$msg = 'Hidden: ' . $raw . '. It comes back if it\'s requested again.';
	}
	update_option( 'aiorank_aic_redirects', $map, false );
	update_option( 'aiorank_aic_404s', $log, false );
	set_transient( 'aiorank_aic_msg', $msg, 120 );
	wp_safe_redirect( aiorank_aic_admin_url() . '#aior-404' );
	exit;
}

// ---- Instant indexing: IndexNow (2.7.0) ------------------------------------------
// Opt-in. When a post, page or product is published or updated, its address
// is sent to IndexNow (api.indexnow.org), which shares it with Bing — whose
// index ChatGPT search and Copilot use — and the other IndexNow engines.
// Batched a minute after the save, never the same address twice in 10
// minutes, never for noindexed pages or when "Discourage search engines" is on.
function aiorank_aic_ix_get() {
	$x = get_option( 'aiorank_aic_indexnow', array() );
	return array_merge( array( 'on' => 0, 'key' => '', 'queue' => array(), 'sent' => array(), 'log' => array() ), is_array( $x ) ? $x : array() );
}
function aiorank_aic_ix_set( $x ) {
	update_option( 'aiorank_aic_indexnow', $x, false );
}
function aiorank_aic_ix_key_url( $key ) {
	return home_url( '/' . $key . '.txt' );
}
// Rank Math's own Instant Indexing module does the same — don't send twice.
function aiorank_aic_ix_other() {
	if ( class_exists( '\RankMath\Helper' ) && is_callable( array( '\RankMath\Helper', 'is_module_active' ) ) && \RankMath\Helper::is_module_active( 'instant-indexing' ) ) {
		return 'Rank Math';
	}
	return '';
}
function aiorank_aic_ix_local() {
	$h = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	return 'localhost' === $h || preg_match( '/\.(test|local|localhost|invalid|example)$/', $h ) || preg_match( '/^(127\.|10\.|192\.168\.|\[?::1)/', $h );
}
add_action( 'init', 'aiorank_aic_ix_serve_key', 1 );
function aiorank_aic_ix_serve_key() {
	$x = aiorank_aic_ix_get();
	if ( ! $x['on'] || '' === $x['key'] ) {
		return;
	}
	$want = wp_parse_url( aiorank_aic_ix_key_url( $x['key'] ), PHP_URL_PATH );
	if ( strtok( aiorank_aic_server( 'REQUEST_URI' ), '?' ) !== $want ) {
		return;
	}
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' );
	echo esc_html( $x['key'] );
	exit;
}
add_action( 'transition_post_status', 'aiorank_aic_ix_on_save', 10, 3 );
function aiorank_aic_ix_on_save( $new_status, $old_status, $post ) {
	$x = aiorank_aic_ix_get();
	if ( ! $x['on'] || 'publish' !== $new_status || '' !== aiorank_aic_ix_other() || '0' === (string) get_option( 'blog_public' ) || aiorank_aic_ix_local() ) {
		return;
	}
	if ( wp_is_post_revision( $post ) || wp_is_post_autosave( $post ) || '' !== $post->post_password ) {
		return;
	}
	$type = get_post_type_object( $post->post_type );
	if ( ! $type || ! $type->public ) {
		return;
	}
	$rm = get_post_meta( $post->ID, 'rank_math_robots', true );
	if ( ( is_array( $rm ) && in_array( 'noindex', $rm, true ) ) || '1' === (string) get_post_meta( $post->ID, '_yoast_wpseo_meta-robots-noindex', true ) ) {
		return;
	}
	$url = get_permalink( $post );
	if ( ! $url || ( isset( $x['sent'][ $url ] ) && time() - (int) $x['sent'][ $url ] < 10 * MINUTE_IN_SECONDS ) ) {
		return;
	}
	$x['queue'][ $url ] = time();
	aiorank_aic_ix_set( $x );
	if ( ! wp_next_scheduled( 'aiorank_aic_ix_send' ) ) {
		wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'aiorank_aic_ix_send' );
	}
}
add_action( 'aiorank_aic_ix_send', 'aiorank_aic_ix_send' );
function aiorank_aic_ix_send( $urls = null ) {
	$x    = aiorank_aic_ix_get();
	$urls = null === $urls ? array_keys( $x['queue'] ) : $urls;
	if ( ! $x['on'] || '' === $x['key'] || ! $urls || aiorank_aic_ix_local() ) {
		return null;
	}
	$res  = wp_remote_post(
		'https://api.indexnow.org/indexnow',
		array(
			'timeout' => 15,
			'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
			'body'    => wp_json_encode(
				array(
					'host'        => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
					'key'         => $x['key'],
					'keyLocation' => aiorank_aic_ix_key_url( $x['key'] ),
					'urlList'     => array_values( array_slice( $urls, 0, 1000 ) ),
				)
			),
		)
	);
	$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
	$x    = aiorank_aic_ix_get(); // re-read: a save may have queued more meanwhile
	foreach ( $urls as $u ) {
		unset( $x['queue'][ $u ] );
		$x['sent'][ $u ] = time();
	}
	foreach ( $x['sent'] as $u => $t ) {
		if ( time() - (int) $t > HOUR_IN_SECONDS ) {
			unset( $x['sent'][ $u ] );
		}
	}
	array_unshift( $x['log'], array( 't' => time(), 'n' => count( $urls ), 'url' => (string) reset( $urls ), 'code' => $code ) );
	$x['log'] = array_slice( $x['log'], 0, 15 );
	aiorank_aic_ix_set( $x );
	return $code;
}
function aiorank_aic_ix_code_text( $code ) {
	$t = array(
		0   => 'Couldn\'t reach IndexNow — will work on the next save',
		200 => 'Sent',
		202 => 'Sent — key being checked (normal the first time)',
		400 => 'Refused: bad request',
		403 => 'Refused: IndexNow couldn\'t read the key file',
		422 => 'Refused: address or key doesn\'t match this site',
		429 => 'Too many sends — IndexNow asked to slow down',
	);
	return isset( $t[ $code ] ) ? $t[ $code ] : 'Answer ' . (int) $code;
}
add_action( 'admin_post_aiorank_aic_indexnow', 'aiorank_aic_ix_save' );
function aiorank_aic_ix_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}
	check_admin_referer( 'aiorank_aic_indexnow' );
	$x  = aiorank_aic_ix_get();
	$do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	if ( 'test' === $do ) {
		$code = aiorank_aic_ix_send( array( home_url( '/' ) ) );
		$msg  = null === $code ? ( aiorank_aic_ix_local() ? 'This site address isn\'t public, so nothing was sent.' : 'Turn instant indexing on first.' ) : 'Homepage sent to IndexNow: ' . aiorank_aic_ix_code_text( $code ) . '.';
	} else {
		$x['on'] = empty( $_POST['on'] ) ? 0 : 1;
		if ( $x['on'] && '' === $x['key'] ) {
			$x['key'] = wp_generate_password( 32, false );
		}
		aiorank_aic_ix_set( $x );
		$msg = $x['on'] ? 'Instant indexing is on: new and updated pages are sent to IndexNow a minute after you save.' : 'Instant indexing is off.';
	}
	set_transient( 'aiorank_aic_msg', $msg, 120 );
	wp_safe_redirect( aiorank_aic_admin_url() . '#aior-indexnow' );
	exit;
}

// ---- AIORank connection -----------------------------------------------------
function aiorank_aic_admin_url() {
	return admin_url( 'admin.php?page=' . AIORANK_AIC_PAGE );
}
function aiorank_aic_connect_url( $where = 'plugin' ) {
	// One state per hour, so every Connect link on the page works.
	// utm_* say which button was clicked (AIORank's sign-up source report).
	$state = get_transient( 'aiorank_aic_state' );
	if ( ! $state ) {
		$state = wp_generate_password( 24, false );
		set_transient( 'aiorank_aic_state', $state, HOUR_IN_SECONDS );
	}
	return add_query_arg(
		array(
			'site'         => rawurlencode( home_url() ),
			'return'       => rawurlencode( aiorank_aic_admin_url() ),
			'state'        => $state,
			'name'         => rawurlencode( wp_strip_all_tags( get_bloginfo( 'name' ) ) ),
			'utm_source'   => 'bottrail',
			'utm_medium'   => 'plugin',
			'utm_campaign' => sanitize_key( $where ),
		),
		AIORANK_AIC_BASE . '/connect/wordpress'
	);
}

// Coming back from aiorank.io with ?aiorank_code=…&state=…
add_action( 'admin_init', 'aiorank_aic_handle_return' );
function aiorank_aic_handle_return() {
	// No nonce here on purpose: this is the return from aiorank.io, verified
	// below with the one-time state value we stored before sending the user.
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$page  = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	$code  = isset( $_GET['aiorank_code'] ) ? preg_replace( '/[^A-Za-z0-9_-]/', '', sanitize_text_field( wp_unslash( $_GET['aiorank_code'] ) ) ) : '';
	$state = isset( $_GET['state'] ) ? preg_replace( '/[^A-Za-z0-9_-]/', '', sanitize_text_field( wp_unslash( $_GET['state'] ) ) ) : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	if ( AIORANK_AIC_PAGE !== $page || '' === $code || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$want  = get_transient( 'aiorank_aic_state' );
	$msg   = 'This connect link has expired — click Connect again.';
	if ( $want && hash_equals( (string) $want, $state ) ) {
		delete_transient( 'aiorank_aic_state' );
		$res = wp_remote_post(
			AIORANK_AIC_BASE . '/api/wp/exchange',
			array(
				'timeout' => 15,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( array( 'code' => $code, 'site' => home_url() ) ),
			)
		);
		$body = is_wp_error( $res ) ? array() : json_decode( wp_remote_retrieve_body( $res ), true );
		if ( ! empty( $body['token'] ) ) {
			aiorank_aic_set( 'token', preg_replace( '/[^A-Za-z0-9_-]/', '', $body['token'] ) );
			delete_transient( 'aiorank_aic_summary' );
			aiorank_aic_summary( true );
			$msg = 'Connected to AIORank' . ( ! empty( $body['brand'] ) ? ' as ' . sanitize_text_field( $body['brand'] ) : '' ) . '.';
		} else {
			$msg = 'Couldn\'t connect: ' . ( isset( $body['error'] ) ? sanitize_text_field( $body['error'] ) : ( is_wp_error( $res ) ? $res->get_error_message() : 'unknown error' ) );
		}
	}
	set_transient( 'aiorank_aic_msg', $msg, 120 );
	wp_safe_redirect( aiorank_aic_admin_url() );
	exit;
}

// The brand's AI visibility from AIORank (cached 6 hours). null if not connected.
function aiorank_aic_summary( $refresh = false ) {
	$token = aiorank_aic_opt( 'token' );
	if ( '' === $token ) {
		return null;
	}
	$cached = get_transient( 'aiorank_aic_summary' );
	if ( ! $refresh && is_array( $cached ) ) {
		return $cached;
	}
	$res = wp_remote_get(
		AIORANK_AIC_BASE . '/api/wp/summary',
		array(
			'timeout' => 8,
			'headers' => array( 'Authorization' => 'Bearer ' . $token ),
		)
	);
	if ( is_wp_error( $res ) ) {
		return is_array( $cached ) ? $cached : array( 'error' => 'AIORank couldn\'t be reached right now.' );
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	$body = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( 401 === $code ) {
		aiorank_aic_set( 'token', '' );
		aiorank_aic_set( 'ingest', 0 );
		delete_transient( 'aiorank_aic_summary' );
		set_transient( 'aiorank_aic_msg', 'AIORank did not accept the saved connection key' . ( isset( $body['error'] ) ? ' (' . sanitize_text_field( $body['error'] ) . ')' : '' ) . ' — click Connect to link this site again.', 120 );
		return null;
	}
	if ( 200 !== $code || ! is_array( $body ) ) {
		return array( 'error' => isset( $body['error'] ) ? sanitize_text_field( $body['error'] ) : 'AIORank answered ' . $code . '.' );
	}
	aiorank_aic_set( 'ingest', ! empty( $body['crawlerTracking'] ) ? 1 : 0 );
	set_transient( 'aiorank_aic_summary', $body, 6 * HOUR_IN_SECONDS );
	return $body;
}

add_action( 'admin_post_aiorank_aic_disconnect', 'aiorank_aic_disconnect' );
function aiorank_aic_disconnect() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}
	check_admin_referer( 'aiorank_aic_disconnect' );
	aiorank_aic_set( 'token', '' );
	aiorank_aic_set( 'ingest', 0 );
	delete_transient( 'aiorank_aic_summary' );
	delete_option( AIORANK_AIC_QUEUE );
	set_transient( 'aiorank_aic_msg', 'Disconnected from AIORank. The free tools below keep working.', 120 );
	wp_safe_redirect( aiorank_aic_admin_url() );
	exit;
}

add_action( 'admin_post_aiorank_aic_llms', 'aiorank_aic_save_llms' );
function aiorank_aic_save_llms() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}
	check_admin_referer( 'aiorank_aic_llms' );
	if ( ! empty( $_POST['regenerate'] ) ) {
		update_option( 'aiorank_aic_llms', aiorank_aic_build_llms(), false );
		$msg = 'llms.txt rebuilt from your pages and posts.';
	} else {
		$text = isset( $_POST['llms'] ) ? sanitize_textarea_field( wp_unslash( $_POST['llms'] ) ) : '';
		update_option( 'aiorank_aic_llms', substr( $text, 0, 100000 ), false );
		aiorank_aic_set( 'llms_on', ! empty( $_POST['llms_on'] ) ? 1 : 0 );
		aiorank_aic_set( 'llms_auto', ! empty( $_POST['llms_auto'] ) ? 1 : 0 );
		aiorank_aic_set( 'llms_full_on', ! empty( $_POST['llms_full_on'] ) ? 1 : 0 );
		delete_transient( 'aiorank_aic_llms_full' );
		$msg = 'llms.txt saved.';
	}
	set_transient( 'aiorank_aic_msg', $msg, 120 );
	wp_safe_redirect( aiorank_aic_admin_url() . '#llms' );
	exit;
}

// ---- Required email (v2.1.0) -------------------------------------------------
define( 'AIORANK_AIC_CONSENT_TEXT', 'Send me tips to get recommended by AI, product news and offers from AIORank. Unsubscribe anytime.' );

// Registered = gave an email here, or already connected to an AIORank
// account (2.0.0 installs that connected before the email step existed).
function aiorank_aic_registered() {
	return (bool) aiorank_aic_opt( 'registered' ) || '' !== aiorank_aic_opt( 'token' );
}
// Locked = this build requires the email and it hasn't been given yet.
function aiorank_aic_locked() {
	return AIORANK_AIC_EMAIL_REQUIRED && ! aiorank_aic_registered();
}

// Sends the registration to AIORank. → true (saved), false (AIORank said no —
// message in $err), null (couldn't reach AIORank: unlock now, retry later).
function aiorank_aic_send_lead( &$err ) {
	global $wp_version;
	$res = wp_remote_post(
		AIORANK_AIC_BASE . '/api/wp/lead',
		array(
			'timeout' => 10,
			'headers' => array( 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode(
				array(
					'email'             => aiorank_aic_opt( 'email' ),
					'name'              => aiorank_aic_opt( 'name' ),
					'marketing_consent' => (bool) aiorank_aic_opt( 'consent' ),
					'consent_text'      => aiorank_aic_opt( 'consent' ) ? AIORANK_AIC_CONSENT_TEXT : '',
					'site'              => home_url(),
					'site_name'         => wp_strip_all_tags( get_bloginfo( 'name' ) ),
					'timezone'          => (string) get_option( 'timezone_string' ),
					'locale'            => get_locale(),
					'plugin_version'    => AIORANK_AIC_VERSION,
					'wp_version'        => (string) $wp_version,
				)
			),
		)
	);
	if ( is_wp_error( $res ) ) {
		return null;
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	if ( $code >= 200 && $code < 300 ) {
		return true;
	}
	if ( $code >= 500 || 429 === $code ) {
		return null;
	}
	$body = json_decode( wp_remote_retrieve_body( $res ), true );
	$err  = isset( $body['error'] ) ? sanitize_text_field( $body['error'] ) : 'AIORank answered ' . $code . '.';
	return false;
}

add_action( 'admin_post_aiorank_aic_register', 'aiorank_aic_register_email' );
function aiorank_aic_register_email() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}
	check_admin_referer( 'aiorank_aic_register' );
	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	if ( ! is_email( $email ) ) {
		set_transient( 'aiorank_aic_msg', 'Please enter a valid email address.', 120 );
		wp_safe_redirect( aiorank_aic_admin_url() );
		exit;
	}
	aiorank_aic_set( 'email', $email );
	aiorank_aic_set( 'name', isset( $_POST['name'] ) ? substr( sanitize_text_field( wp_unslash( $_POST['name'] ) ), 0, 120 ) : '' );
	aiorank_aic_set( 'consent', ! empty( $_POST['consent'] ) ? 1 : 0 );
	$err = '';
	$ok  = aiorank_aic_send_lead( $err );
	if ( false === $ok ) {
		set_transient( 'aiorank_aic_msg', $err, 120 );
	} else {
		aiorank_aic_set( 'registered', 1 );
		aiorank_aic_set( 'lead_pending', null === $ok ? time() : 0 );
		set_transient( 'aiorank_aic_msg', null === $ok ? 'Thanks — your free AI check will be emailed to ' . $email . ' shortly.' : 'Thanks — your free AI check is on its way to ' . $email . '. Check your inbox.', 120 );
	}
	wp_safe_redirect( aiorank_aic_admin_url() );
	exit;
}

add_action( 'admin_post_aiorank_aic_dismiss_email', 'aiorank_aic_dismiss_email' );
function aiorank_aic_dismiss_email() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}
	check_admin_referer( 'aiorank_aic_dismiss_email' );
	aiorank_aic_set( 'email_dismissed', 1 );
	wp_safe_redirect( aiorank_aic_admin_url() );
	exit;
}

// Couldn't reach AIORank at sign-up: retry at most hourly when an admin opens WordPress.
add_action( 'admin_init', 'aiorank_aic_retry_lead' );
function aiorank_aic_retry_lead() {
	if ( ! (int) aiorank_aic_opt( 'lead_pending', 0 ) || time() - (int) aiorank_aic_opt( 'lead_try', 0 ) < HOUR_IN_SECONDS || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	aiorank_aic_set( 'lead_try', time() );
	$err = '';
	if ( null !== aiorank_aic_send_lead( $err ) ) {
		aiorank_aic_set( 'lead_pending', 0 ); // saved, or refused for good
	}
}

function aiorank_aic_register_form( $optional = false ) {
	$user = wp_get_current_user();
	?>
	<div class="aior-card <?php echo $optional ? 'aior-optin' : 'aior-gate'; ?>">
		<?php if ( $optional ) : ?>
			<div class="aior-optin-row">
				<div>
					<h2>Is ChatGPT recommending <?php echo esc_html( wp_strip_all_tags( get_bloginfo( 'name' ) ) ); ?>?</h2>
					<p class="lead">Get your free AI visibility check by email: see whether ChatGPT, Gemini and Perplexity name your site, and what they say. Optional — everything here works without it.</p>
				</div>
			</div>
		<?php else : ?>
			<div class="aior-logo aior-logo-lg">A</div>
			<h2 class="aior-gate-title">See how AI sees <?php echo esc_html( wp_strip_all_tags( get_bloginfo( 'name' ) ) ); ?></h2>
			<p class="lead">Which AI crawlers (GPTBot, ClaudeBot, PerplexityBot…) read your site, whether robots.txt blocks them, your llms.txt — and a year of history. Free.</p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="aior-form">
			<input type="hidden" name="action" value="aiorank_aic_register" />
			<?php wp_nonce_field( 'aiorank_aic_register' ); ?>
			<div class="aior-fields">
				<label>Email <span class="req">*</span><input type="email" name="email" required value="<?php echo esc_attr( $user ? $user->user_email : '' ); ?>" /></label>
				<?php if ( ! $optional ) : ?>
					<label>Name<input type="text" name="name" value="<?php echo esc_attr( $user ? $user->display_name : '' ); ?>" /></label>
				<?php endif; ?>
			</div>
			<label class="aior-check"><input type="checkbox" name="consent" value="1" /> <?php echo esc_html( AIORANK_AIC_CONSENT_TEXT ); ?></label>
			<p class="aior-fine">We use your email to send your free AI check, for your AIORank plugin account and for service messages. Nothing is sent until you click the button. <a href="<?php echo esc_url( AIORANK_AIC_BASE . '/terms' ); ?>" target="_blank" rel="noopener">Terms</a> · <a href="<?php echo esc_url( AIORANK_AIC_BASE . '/privacy-policy' ); ?>" target="_blank" rel="noopener">Privacy Policy</a></p>
			<button type="submit" class="aior-btn gold"><?php echo $optional ? 'Email me my free AI check' : 'Get started — free'; ?></button>
		</form>
		<?php if ( $optional ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="aior-inline">
				<input type="hidden" name="action" value="aiorank_aic_dismiss_email" />
				<?php wp_nonce_field( 'aiorank_aic_dismiss_email' ); ?>
				<button type="submit" class="aior-btn link">No thanks</button>
			</form>
		<?php else : ?>
			<p class="aior-fine">AI crawler visits are already being counted on your site — they'll be waiting for you.</p>
		<?php endif; ?>
	</div>
	<?php
}

// ---- AI sources (2.5.0) -------------------------------------------------------
// Which AI assistant sent a visit or an order: the referrer's host (a full URL
// or a bare host), else the utm_source AI assistants add to links (ChatGPT adds
// utm_source=chatgpt.com). '' = not from AI. Same lists as lib/aiBots.mjs.
function aiorank_aic_ai_source( $referer, $utm = '' ) {
	$hosts   = array( 'chatgpt.com' => 'chatgpt', 'chat.openai.com' => 'chatgpt', 'perplexity.ai' => 'perplexity', 'gemini.google.com' => 'gemini', 'bard.google.com' => 'gemini', 'copilot.microsoft.com' => 'copilot', 'claude.ai' => 'claude' );
	$utms    = array( 'chatgpt.com' => 'chatgpt', 'chatgpt' => 'chatgpt', 'openai' => 'chatgpt', 'openai.com' => 'chatgpt', 'perplexity.ai' => 'perplexity', 'perplexity' => 'perplexity', 'gemini.google.com' => 'gemini', 'gemini' => 'gemini', 'copilot.microsoft.com' => 'copilot', 'copilot' => 'copilot', 'claude.ai' => 'claude', 'claude' => 'claude' );
	$referer = strtolower( trim( (string) $referer ) );
	$h       = false !== strpos( $referer, '/' ) ? (string) wp_parse_url( $referer, PHP_URL_HOST ) : $referer;
	$h       = preg_replace( '/^www\./', '', $h );
	if ( '' !== $h ) {
		foreach ( $hosts as $k => $v ) {
			if ( $h === $k || '.' . $k === substr( $h, -strlen( $k ) - 1 ) ) {
				return $v;
			}
		}
	}
	$u = strtolower( trim( (string) $utm ) );
	return isset( $utms[ $u ] ) ? $utms[ $u ] : '';
}
function aiorank_aic_ai_label( $src ) {
	$labels = array( 'chatgpt' => 'ChatGPT', 'perplexity' => 'Perplexity', 'gemini' => 'Gemini', 'copilot' => 'Copilot', 'claude' => 'Claude' );
	return isset( $labels[ $src ] ) ? $labels[ $src ] : (string) $src;
}

// ---- Site visits + AI share (2.5.0) -------------------------------------------
// Cookieless: a small script on public pages posts the page path and, when the
// visit came from an AI answer, which assistant. One row per day + page + AI
// source in the site's own table — no IP, no cookie, no referrer URL stored.
// The script runs in the browser, so pages served from a page cache count too.
define( 'AIORANK_AIC_DB_VERSION', '1' );
define( 'AIORANK_AIC_MAX_ROWS_PER_DAY', 3000 );
function aiorank_aic_visits_ready() {
	return AIORANK_AIC_DB_VERSION === get_option( 'aiorank_aic_db' );
}
add_action( 'admin_init', 'aiorank_aic_install_db' );
function aiorank_aic_install_db() {
	if ( aiorank_aic_visits_ready() ) {
		return;
	}
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$t = $wpdb->prefix . 'aiorank_aic_visits';
	dbDelta(
		"CREATE TABLE $t (
		day date NOT NULL,
		path varchar(150) NOT NULL,
		src varchar(16) NOT NULL DEFAULT '',
		n int(10) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (day,path,src)
		) " . $wpdb->get_charset_collate() . ';'
	);
	update_option( 'aiorank_aic_db', AIORANK_AIC_DB_VERSION, true );
	if ( ! aiorank_aic_opt( 'visits_since' ) ) {
		aiorank_aic_set( 'visits_since', gmdate( 'Y-m-d' ) );
	}
}

add_action( 'wp_enqueue_scripts', 'aiorank_aic_visit_script' );
function aiorank_aic_visit_script() {
	if ( aiorank_aic_opt( 'visits_off' ) || ! aiorank_aic_visits_ready() || is_preview() || is_404() || is_feed() || is_customize_preview() || current_user_can( 'edit_posts' ) ) {
		return;
	}
	wp_register_script( 'aiorank-aic-visit', false, array(), AIORANK_AIC_VERSION, true );
	wp_enqueue_script( 'aiorank-aic-visit' );
	wp_add_inline_script( 'aiorank-aic-visit', 'window.aiorankAicHit = ' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ';' . aiorank_aic_visit_js() );
}
function aiorank_aic_visit_js() {
	return <<<'AIORANKHIT'
(function (url) {
	try {
		if (!url || navigator.webdriver || !window.URLSearchParams) { return; }
		var ref = '';
		try { ref = document.referrer ? new URL(document.referrer).hostname : ''; } catch (e) {}
		if (ref === location.hostname) { ref = ''; }
		var utm = '';
		var m = /[?&]utm_source=([^&#]*)/.exec(location.search);
		if (m) { try { utm = decodeURIComponent(m[1].replace(/\+/g, ' ')).slice(0, 60); } catch (e) {} }
		var d = new URLSearchParams();
		d.append('action', 'aiorank_aic_hit');
		d.append('p', location.pathname);
		d.append('r', ref);
		d.append('u', utm);
		var send = function () {
			if (navigator.sendBeacon && navigator.sendBeacon(url, d)) { return; }
			if (window.fetch) { fetch(url, { method: 'POST', body: d, keepalive: true, credentials: 'same-origin' }); }
		};
		if (document.prerendering) { document.addEventListener('prerenderingchange', send, { once: true }); } else { send(); }
	} catch (e) {}
})(window.aiorankAicHit);
AIORANKHIT;
}

add_action( 'wp_ajax_aiorank_aic_hit', 'aiorank_aic_hit' );
add_action( 'wp_ajax_nopriv_aiorank_aic_hit', 'aiorank_aic_hit' );
function aiorank_aic_hit() {
	// No nonce on purpose: cached pages (and any nonce in them) are served for
	// days, and this only adds 1 to a counter. Bots, editors and requests from
	// other sites are ignored.
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	try {
		$ua     = aiorank_aic_server( 'HTTP_USER_AGENT' );
		$origin = strtolower( (string) wp_parse_url( aiorank_aic_server( 'HTTP_ORIGIN' ), PHP_URL_HOST ) );
		$home   = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$skip   = aiorank_aic_opt( 'visits_off' ) || ! aiorank_aic_visits_ready() || '' === $ua
			|| preg_match( AIORANK_AIC_AGENTS, $ua ) || preg_match( '~bot|crawl|spider|slurp|headless|lighthouse|pingdom|uptime|monitor|preview~i', $ua )
			|| current_user_can( 'edit_posts' )
			|| ( '' !== $origin && preg_replace( '/^www\./', '', $origin ) !== preg_replace( '/^www\./', '', $home ) );
		$path = isset( $_POST['p'] ) ? esc_url_raw( wp_unslash( $_POST['p'] ) ) : '';
		if ( ! $skip && '' !== $path && '/' === $path[0] ) {
			$src = aiorank_aic_ai_source(
				isset( $_POST['r'] ) ? sanitize_text_field( wp_unslash( $_POST['r'] ) ) : '',
				isset( $_POST['u'] ) ? sanitize_text_field( wp_unslash( $_POST['u'] ) ) : ''
			);
			$path = substr( $path, 0, 150 );
			aiorank_aic_visit_add( $path, $src );
			if ( '' !== $src ) {
				aiorank_aic_count( 'AI answers', $path );
			}
		}
	} catch ( \Throwable $e ) {
		// Fail silently.
	}
	// phpcs:enable WordPress.Security.NonceVerification.Missing
	wp_die( '', '', array( 'response' => 204 ) );
}
function aiorank_aic_visit_add( $path, $src ) {
	global $wpdb;
	$day = gmdate( 'Y-m-d' );
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table; name from $wpdb->prefix.
	if ( $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}aiorank_aic_visits SET n = n + 1 WHERE day = %s AND path = %s AND src = %s", $day, $path, $src ) ) ) {
		return;
	}
	// First visit to this page today. Cap rows per day so made-up paths can't grow the table.
	if ( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}aiorank_aic_visits WHERE day = %s", $day ) ) >= AIORANK_AIC_MAX_ROWS_PER_DAY ) {
		$path = '(other)';
	}
	$wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->prefix}aiorank_aic_visits (day, path, src, n) VALUES (%s, %s, %s, 1) ON DUPLICATE KEY UPDATE n = n + 1", $day, $path, $src ) );
	// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}
// Keep 400 days (runs with the daily robots.txt check).
add_action( 'aiorank_aic_watch', 'aiorank_aic_visits_prune' );
function aiorank_aic_visits_prune() {
	if ( ! aiorank_aic_visits_ready() ) {
		return;
	}
	global $wpdb;
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}aiorank_aic_visits WHERE day < %s", gmdate( 'Y-m-d', time() - 400 * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table.
}

// Last 30 days (today included) vs the 30 before.
// → null (table not there yet) or array( 'visits', 'ai', 'prev_visits', 'prev_ai',
// 'sources' => src => n, 'pages' => path => array( 'n', 'ai' ), 'ai_paths' => path => n, 'since' ).
function aiorank_aic_visit_totals() {
	if ( ! aiorank_aic_visits_ready() ) {
		return null;
	}
	global $wpdb;
	$from = gmdate( 'Y-m-d', time() - 29 * DAY_IN_SECONDS );
	$prev = gmdate( 'Y-m-d', time() - 59 * DAY_IN_SECONDS );
	$out  = array( 'visits' => 0, 'ai' => 0, 'prev_visits' => 0, 'prev_ai' => 0, 'sources' => array(), 'pages' => array(), 'ai_paths' => array(), 'since' => null );
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the plugin's own table; name from $wpdb->prefix.
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT day >= %s AS cur, src, SUM(n) AS n FROM {$wpdb->prefix}aiorank_aic_visits WHERE day >= %s GROUP BY cur, src", $from, $prev ), ARRAY_A );
	foreach ( (array) $rows as $r ) {
		$n   = (int) $r['n'];
		$cur = (int) $r['cur'];
		$out[ $cur ? 'visits' : 'prev_visits' ] += $n;
		if ( '' !== $r['src'] ) {
			$out[ $cur ? 'ai' : 'prev_ai' ] += $n;
			if ( $cur ) {
				$out['sources'][ $r['src'] ] = ( isset( $out['sources'][ $r['src'] ] ) ? $out['sources'][ $r['src'] ] : 0 ) + $n;
			}
		}
	}
	arsort( $out['sources'] );
	$pages = $wpdb->get_results( $wpdb->prepare( "SELECT path, SUM(n) AS n, SUM(CASE WHEN src <> '' THEN n ELSE 0 END) AS ai FROM {$wpdb->prefix}aiorank_aic_visits WHERE day >= %s GROUP BY path HAVING ai > 0 ORDER BY ai DESC, n DESC LIMIT 200", $from ), ARRAY_A );
	foreach ( (array) $pages as $i => $p ) {
		$out['ai_paths'][ $p['path'] ] = (int) $p['ai'];
		if ( $i < 10 ) {
			$out['pages'][ $p['path'] ] = array( 'n' => (int) $p['n'], 'ai' => (int) $p['ai'] );
		}
	}
	$out['since'] = $wpdb->get_var( "SELECT MIN(day) FROM {$wpdb->prefix}aiorank_aic_visits" );
	// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	if ( ! $out['since'] ) {
		$out['since'] = aiorank_aic_opt( 'visits_since' ) ? aiorank_aic_opt( 'visits_since' ) : null;
	}
	return $out;
}

// ---- AI readiness (2.5.0) ------------------------------------------------------
// The editor panel's "AI check" (aiorank_aic_editor_js) run on saved content —
// keep the two in step.
function aiorank_aic_words( $html ) {
	$t = (string) preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' ) );
	$t = trim( $t );
	return '' === $t ? 0 : count( explode( ' ', $t ) );
}
function aiorank_aic_check_html( $html, $host ) {
	$html = (string) $html;
	$first = 0;
	preg_match_all( '#<p\b[^>]*>(.*?)</p>#is', $html, $pm );
	foreach ( $pm[1] as $p ) {
		$w = aiorank_aic_words( $p );
		if ( $w > 0 ) {
			$first = $w;
			break;
		}
	}
	preg_match_all( '#<h[234]\b[^>]*>(.*?)</h[234]>#is', $html, $hm );
	$heads = count( $hm[1] );
	$q     = 0;
	$faq   = false;
	foreach ( $hm[1] as $h ) {
		$h = trim( html_entity_decode( wp_strip_all_tags( $h ), ENT_QUOTES, 'UTF-8' ) );
		if ( preg_match( '/\?$/', $h ) || preg_match( '/^(what|how|why|when|where|which|who|can|is|are|does|do|should|will)\b/i', $h ) ) {
			$q++;
		}
		if ( preg_match( '/faq|frequently asked/i', $h ) ) {
			$faq = true;
		}
	}
	$faq = $faq || preg_match_all( '#<details\b#i', $html ) >= 2 || $q >= 3 || preg_match( '#<!-- wp:(aiorank-aic/faq|rank-math/faq-block|yoast/faq-block)\b#', $html );
	preg_match_all( '#<img\b[^>]*>#i', $html, $im );
	$no_alt = 0;
	foreach ( $im[0] as $tag ) {
		if ( ! preg_match( '#\salt\s*=\s*(["\'])(.*?)\1#is', $tag, $am ) || '' === trim( $am[2] ) ) {
			$no_alt++;
		}
	}
	$self = preg_replace( '/^www\./', '', strtolower( (string) $host ) );
	$ext  = 0;
	preg_match_all( '#<a\b[^>]*\shref\s*=\s*(["\'])(.*?)\1#is', $html, $lm );
	foreach ( $lm[2] as $href ) {
		$h      = strtolower( (string) wp_parse_url( $href, PHP_URL_HOST ) );
		$scheme = strtolower( (string) wp_parse_url( $href, PHP_URL_SCHEME ) );
		if ( '' !== $h && in_array( $scheme, array( '', 'http', 'https' ), true ) && preg_replace( '/^www\./', '', $h ) !== $self ) {
			$ext++;
		}
	}
	$n = aiorank_aic_words( $html );
	return array(
		array( 'ok' => $first >= 15 && $first <= 80, 'short' => 'direct answer up top' ),
		array( 'ok' => $n >= 300, 'short' => '300+ words' ),
		array( 'ok' => $heads >= 2, 'short' => 'subheadings' ),
		array( 'ok' => $q >= 1, 'short' => 'question headings' ),
		array( 'ok' => (bool) preg_match( '#<(ul|ol|table)\b#i', $html ), 'short' => 'list or table' ),
		array( 'ok' => $faq, 'short' => 'FAQ' ),
		array( 'ok' => $ext >= 1, 'short' => 'sources' ),
		array( 'ok' => 0 === $no_alt, 'short' => 'image alt text' ),
	);
}

// Published posts, pages and products against the checks (the 300 most recently
// updated). Cached 12 hours; any post save clears it.
function aiorank_aic_ready_pages( $refresh = false ) {
	$cached = get_transient( 'aiorank_aic_ready' );
	if ( ! $refresh && is_array( $cached ) ) {
		return $cached;
	}
	$types = array_values( array_intersect( array( 'post', 'page', 'product' ), get_post_types( array( 'public' => true ) ) ) );
	$skip  = array();
	if ( function_exists( 'wc_get_page_id' ) ) {
		foreach ( array( 'shop', 'cart', 'checkout', 'myaccount' ) as $wc_page ) {
			$skip[] = (int) wc_get_page_id( $wc_page );
		}
	}
	$posts = get_posts(
		array(
			'post_type'      => $types,
			'post_status'    => 'publish',
			'numberposts'    => 300,
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'has_password'   => false,
			'no_found_rows'  => true,
		)
	);
	$total = 0;
	foreach ( $types as $type ) {
		$c      = wp_count_posts( $type );
		$total += isset( $c->publish ) ? (int) $c->publish : 0;
	}
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$rows = array();
	foreach ( $posts as $p ) {
		if ( in_array( (int) $p->ID, $skip, true ) ) {
			continue;
		}
		$pass = 0;
		$miss = array();
		foreach ( aiorank_aic_check_html( $p->post_content, $host ) as $c ) {
			if ( $c['ok'] ) {
				$pass++;
			} else {
				$miss[] = $c['short'];
			}
		}
		$title  = trim( wp_strip_all_tags( get_the_title( $p ) ) );
		$rows[] = array(
			'id'    => (int) $p->ID,
			'title' => '' !== $title ? $title : '(no title)',
			'type'  => $p->post_type,
			'pass'  => $pass,
			'miss'  => $miss,
			'path'  => (string) wp_parse_url( get_permalink( $p ), PHP_URL_PATH ),
		);
	}
	$out = array( 'rows' => $rows, 'of' => 8, 'total' => $total, 'at' => time() );
	set_transient( 'aiorank_aic_ready', $out, 12 * HOUR_IN_SECONDS );
	return $out;
}
add_action( 'save_post', 'aiorank_aic_ready_flush' );
add_action( 'deleted_post', 'aiorank_aic_ready_flush' );
function aiorank_aic_ready_flush() {
	delete_transient( 'aiorank_aic_ready' );
}

// SEO plugins that make an XML sitemap and add schema (structured data).
function aiorank_aic_seo_plugin() {
	$known = array(
		'WPSEO_VERSION'              => 'Yoast SEO',
		'RANK_MATH_VERSION'          => 'Rank Math',
		'AIOSEO_VERSION'             => 'All in One SEO',
		'SEOPRESS_VERSION'           => 'SEOPress',
		'THE_SEO_FRAMEWORK_VERSION'  => 'The SEO Framework',
		'SQ_VERSION'                 => 'Squirrly SEO',
	);
	foreach ( $known as $const => $name ) {
		if ( defined( $const ) ) {
			return $name;
		}
	}
	return '';
}
function aiorank_aic_sitemap_source() {
	$seo = aiorank_aic_seo_plugin();
	if ( '' !== $seo ) {
		return $seo;
	}
	if ( function_exists( 'wp_sitemaps_get_server' ) ) {
		$server = wp_sitemaps_get_server();
		if ( $server && method_exists( $server, 'sitemaps_enabled' ) && $server->sitemaps_enabled() ) {
			return 'WordPress';
		}
	}
	return '';
}

// Site score out of 100 from checks that need no account. A check that couldn't
// run (robots.txt unreadable, no published pages) is left out, not failed.
function aiorank_aic_readiness( $robots, $ready ) {
	$items = array();
	if ( ! empty( $robots['ok'] ) && $robots['rows'] ) {
		$total = count( $robots['rows'] );
		$bad   = 0;
		$lost  = 0.0;
		foreach ( $robots['rows'] as $r ) {
			if ( ! aiorank_aic_state_ok( $r['state'] ) ) {
				$bad++;
				$lost += 'blocked' === $r['state'] ? 1 : 0.5;
			}
		}
		$items[] = array(
			'w'      => 25,
			'got'    => 25 * ( 1 - $lost / $total ),
			'ok'     => 0 === $bad,
			'title'  => 'AI crawlers can read your site',
			'detail' => $bad ? $bad . ' of ' . $total . ' AI crawlers are blocked or limited by robots.txt' : ( aiorank_aic_training_blocked() ? 'robots.txt lets every AI search and answer crawler in (AI training blocked by your choice)' : 'robots.txt lets all ' . $total . ' AI crawlers in' ),
			'fix'    => $bad ? '#robots' : '',
			'fixl'   => 'Fix',
		);
	}
	$public  = '0' !== (string) get_option( 'blog_public' );
	$items[] = array(
		'w'      => 15,
		'got'    => $public ? 15 : 0,
		'ok'     => $public,
		'title'  => 'Crawlers are welcome',
		'detail' => $public ? '"Discourage search engines" is off' : '"Discourage search engines" is on — WordPress tells every crawler, AI ones included, to stay away',
		'fix'    => $public ? '' : admin_url( 'options-reading.php' ),
		'fixl'   => 'Reading settings',
	);
	if ( $ready['rows'] ) {
		$sum  = 0;
		$weak = 0;
		foreach ( $ready['rows'] as $r ) {
			$sum  += $r['pass'];
			$weak += $r['pass'] < $ready['of'] - 2 ? 1 : 0;
		}
		$avg     = $sum / ( count( $ready['rows'] ) * $ready['of'] );
		$items[] = array(
			'w'      => 25,
			'got'    => 25 * $avg,
			'ok'     => 0 === $weak,
			'title'  => 'Pages are easy for AI to quote',
			'detail' => 'Pages pass ' . round( $avg * $ready['of'], 1 ) . ' of ' . $ready['of'] . ' AI checks on average' . ( $weak ? ' · ' . $weak . ' need work' : '' ),
			'fix'    => $weak ? '#aior-pages' : '',
			'fixl'   => 'See pages',
		);
	}
	$llms    = ( aiorank_aic_opt( 'llms_on' ) && '' !== trim( (string) get_option( 'aiorank_aic_llms', '' ) ) ) || file_exists( ABSPATH . 'llms.txt' );
	$items[] = array(
		'w'      => 10,
		'got'    => $llms ? 10 : 0,
		'ok'     => $llms,
		'title'  => 'llms.txt published',
		'detail' => $llms ? 'AI assistants can read a summary of your site at /llms.txt' : 'A short file that tells AI assistants what your site is and which pages matter',
		'fix'    => $llms ? '' : '#llms',
		'fixl'   => 'Turn on',
	);
	$sitemap = aiorank_aic_sitemap_source();
	$items[] = array(
		'w'      => 10,
		'got'    => '' !== $sitemap ? 10 : 0,
		'ok'     => '' !== $sitemap,
		'title'  => 'XML sitemap',
		'detail' => '' !== $sitemap ? 'Made by ' . $sitemap . ' — crawlers find new pages from it' : 'No sitemap found — crawlers find new pages more slowly',
		'fix'    => '',
		'fixl'   => '',
	);
	$seo     = aiorank_aic_seo_plugin();
	$items[] = array(
		'w'      => 10,
		'got'    => '' !== $seo ? 10 : 0,
		'ok'     => '' !== $seo,
		'title'  => 'Structured data (schema)',
		'detail' => '' !== $seo ? $seo . ' adds schema that tells AI what each page is about' : 'No SEO plugin found that adds schema — it tells AI what each page is (article, product, business)',
		'fix'    => '' !== $seo ? '' : admin_url( 'plugin-install.php?s=schema&tab=search&type=term' ),
		'fixl'   => 'Find a plugin',
	);
	$https   = 0 === strpos( home_url(), 'https://' );
	$items[] = array(
		'w'      => 5,
		'got'    => $https ? 5 : 0,
		'ok'     => $https,
		'title'  => 'Secure address (HTTPS)',
		'detail' => $https ? 'Your site uses https://' : 'Your site address starts with http:// — ask your host for a free certificate',
		'fix'    => '',
		'fixl'   => '',
	);
	$w   = 0;
	$got = 0;
	foreach ( $items as $i ) {
		$w   += $i['w'];
		$got += $i['got'];
	}
	usort(
		$items,
		function ( $a, $b ) {
			return (int) $a['ok'] - (int) $b['ok'];
		}
	);
	$score = $w ? (int) round( $got / $w * 100 ) : null;
	$todo  = count(
		array_filter(
			$items,
			function ( $i ) {
				return ! $i['ok'];
			}
		)
	);
	set_transient( 'aiorank_aic_ready_score', array( 'score' => $score, 'todo' => $todo ), WEEK_IN_SECONDS );
	return array( 'score' => $score, 'items' => $items, 'todo' => $todo );
}

// ---- Revenue from AI — WooCommerce (2.5.0) -------------------------------------
// Reads WooCommerce's own order attribution (WooCommerce 8.5+): an order counts
// as "from AI" when its referrer or utm_source is an AI assistant. Last 30 days
// vs the 30 before, refunds taken off. Cached 1 hour. null without WooCommerce.
add_action( 'before_woocommerce_init', 'aiorank_aic_woo_compat' );
function aiorank_aic_woo_compat() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', AIORANK_AIC_FILE, true );
	}
}
function aiorank_aic_woo( $refresh = false ) {
	if ( ! function_exists( 'wc_get_orders' ) ) {
		return null;
	}
	$cached = get_transient( 'aiorank_aic_woo' );
	if ( ! $refresh && is_array( $cached ) ) {
		return $cached;
	}
	$cut  = time() - 30 * DAY_IN_SECONDS;
	$out  = array( 'revenue' => 0.0, 'orders' => 0, 'ai' => 0.0, 'ai_orders' => 0, 'prev_ai' => 0.0, 'prev_ai_orders' => 0, 'sources' => array(), 'products' => array(), 'seen' => 0, 'attributed' => 0, 'capped' => false );
	$page = 1;
	do {
		$orders = wc_get_orders(
			array(
				'type'         => 'shop_order',
				'status'       => array( 'wc-completed', 'wc-processing', 'wc-on-hold' ),
				'date_created' => '>' . ( time() - 60 * DAY_IN_SECONDS ),
				'orderby'      => 'date',
				'order'        => 'DESC',
				'limit'        => 200,
				'paged'        => $page,
			)
		);
		foreach ( (array) $orders as $o ) {
			if ( ! is_object( $o ) || ! method_exists( $o, 'get_total_refunded' ) ) {
				continue;
			}
			$out['seen']++;
			if ( '' !== (string) $o->get_meta( '_wc_order_attribution_source_type' ) ) {
				$out['attributed']++;
			}
			$src     = aiorank_aic_ai_source( (string) $o->get_meta( '_wc_order_attribution_referrer' ), (string) $o->get_meta( '_wc_order_attribution_utm_source' ) );
			$created = $o->get_date_created();
			$cur     = $created && $created->getTimestamp() >= $cut;
			$total   = (float) $o->get_total() - (float) $o->get_total_refunded();
			if ( $cur ) {
				$out['revenue'] += $total;
				$out['orders']++;
			}
			if ( '' === $src ) {
				continue;
			}
			if ( ! $cur ) {
				$out['prev_ai'] += $total;
				$out['prev_ai_orders']++;
				continue;
			}
			$out['ai'] += $total;
			$out['ai_orders']++;
			if ( ! isset( $out['sources'][ $src ] ) ) {
				$out['sources'][ $src ] = array( 'revenue' => 0.0, 'orders' => 0 );
			}
			$out['sources'][ $src ]['revenue'] += $total;
			$out['sources'][ $src ]['orders']++;
			foreach ( $o->get_items() as $item ) {
				$name                     = wp_strip_all_tags( $item->get_name() );
				$out['products'][ $name ] = ( isset( $out['products'][ $name ] ) ? $out['products'][ $name ] : 0 ) + (int) $item->get_quantity();
			}
		}
		$page++;
	} while ( is_array( $orders ) && 200 === count( $orders ) && $page <= 10 );
	$out['capped'] = is_array( $orders ) && 200 === count( $orders );
	uasort(
		$out['sources'],
		function ( $a, $b ) {
			return $b['revenue'] <=> $a['revenue'];
		}
	);
	arsort( $out['products'] );
	$out['products'] = array_slice( $out['products'], 0, 6, true );
	set_transient( 'aiorank_aic_woo', $out, HOUR_IN_SECONDS );
	return $out;
}
function aiorank_aic_money( $amount ) {
	if ( function_exists( 'wc_price' ) ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' );
	}
	return number_format_i18n( $amount, 2 );
}

// Suggested text for the site's privacy policy (Settings → Privacy).
add_action( 'admin_init', 'aiorank_aic_privacy_text' );
function aiorank_aic_privacy_text() {
	if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
		wp_add_privacy_policy_content( 'BotTrail', wp_kses_post( wpautop( 'This site counts page visits without cookies to see how many visits come from AI assistants such as ChatGPT. For each visit it stores only the page address, the day, and — when you arrived from an AI assistant — which one. No IP address, cookie or other information about you is stored, and nothing is shared with anyone.' ) ) );
	}
}

// ---- Admin page --------------------------------------------------------------
add_action( 'admin_menu', 'aiorank_aic_menu' );
function aiorank_aic_menu() {
	add_menu_page( 'BotTrail', 'BotTrail', 'manage_options', AIORANK_AIC_PAGE, 'aiorank_aic_page', 'dashicons-chart-area', 81 );
	// v1 linked to Settings → AIORank AI Crawlers; keep that address working,
	// but only as a redirect: it's hidden from the menu (it showed the plugin
	// twice) and the page there loaded without the plugin's styles.
	$old = add_options_page( 'BotTrail', 'BotTrail AI Crawlers', 'manage_options', 'bottrail', 'aiorank_aic_page' );
	remove_submenu_page( 'options-general.php', 'bottrail' );
	if ( $old ) {
		add_action( 'load-' . $old, 'aiorank_aic_old_settings_redirect' );
	}
}
function aiorank_aic_old_settings_redirect() {
	wp_safe_redirect( aiorank_aic_admin_url() );
	exit;
}

add_action( 'admin_init', 'aiorank_aic_register' );
function aiorank_aic_register() {
	register_setting( 'aiorank_aic', 'aiorank_aic', array( 'sanitize_callback' => 'aiorank_aic_sanitize' ) );
}
function aiorank_aic_sanitize( $input ) {
	if ( ! empty( $GLOBALS['aiorank_aic_internal'] ) ) {
		return $input; // aiorank_aic_set(): already clean
	}
	$input = is_array( $input ) ? $input : array();
	$token = isset( $input['token'] ) ? preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $input['token'] ) : '';
	if ( '' === $token ) {
		$token = aiorank_aic_opt( 'token' ); // blank field = keep the saved token
	} else {
		delete_transient( 'aiorank_aic_summary' );
	}
	// Keep everything the form doesn't edit (email registration, consent…) —
	// before 2.2.0 saving Advanced dropped those keys.
	$old = get_option( 'aiorank_aic', array() );
	return array_merge(
		is_array( $old ) ? $old : array(),
		array(
			'token'   => substr( $token, 0, 128 ),
			'proxy'      => ! empty( $input['proxy'] ) ? 1 : 0,
			'visits_off' => empty( $input['visits'] ) ? 1 : 0,
			'ingest'  => aiorank_aic_opt( 'ingest', 0 ),
			'llms_on' => aiorank_aic_opt( 'llms_on', 0 ),
		)
	);
}

// bots: label => array( 'month' => 30-day count, 'year' => 365-day count ),
// months: 'YYYY-MM' => array( 'bots' => n, 'refs' => n ) for the last 12.
function aiorank_aic_local_totals() {
	$s      = get_option( AIORANK_AIC_STATS, array() );
	$bots   = array();
	$months = array();
	for ( $i = 11; $i >= 0; $i-- ) {
		$months[ gmdate( 'Y-m', strtotime( gmdate( 'Y-m-01' ) . " -$i months" ) ) ] = array( 'bots' => 0, 'refs' => 0 );
	}
	$refs   = 0;
	$week   = gmdate( 'Y-m-d', time() - 7 * DAY_IN_SECONDS );
	$month  = gmdate( 'Y-m-d', time() - 30 * DAY_IN_SECONDS );
	$week_n = 0;
	$year_n = 0;
	foreach ( ( isset( $s['days'] ) && is_array( $s['days'] ) ) ? $s['days'] : array() as $day => $counts ) {
		$m = substr( $day, 0, 7 );
		foreach ( (array) $counts as $label => $n ) {
			$n = (int) $n;
			if ( 'AI answers' === $label ) {
				$refs += $n;
				if ( isset( $months[ $m ] ) ) {
					$months[ $m ]['refs'] += $n;
				}
				continue;
			}
			if ( ! isset( $bots[ $label ] ) ) {
				$bots[ $label ] = array( 'month' => 0, 'year' => 0 );
			}
			$bots[ $label ]['year']  += $n;
			$bots[ $label ]['month'] += $day > $month ? $n : 0;
			$year_n += $n;
			$week_n += $day > $week ? $n : 0;
			if ( isset( $months[ $m ] ) ) {
				$months[ $m ]['bots'] += $n;
			}
		}
	}
	uasort(
		$bots,
		function ( $a, $b ) {
			return $b['year'] - $a['year'];
		}
	);
	$pages = ( isset( $s['pages'] ) && is_array( $s['pages'] ) ) ? $s['pages'] : array();
	arsort( $pages );
	$first = ( isset( $s['days'] ) && is_array( $s['days'] ) && $s['days'] ) ? min( array_keys( $s['days'] ) ) : null;
	return array( 'bots' => $bots, 'refs' => $refs, 'week' => $week_n, 'year' => $year_n, 'months' => $months, 'since' => $first, 'pages' => array_slice( array_filter( $pages ), 0, 10, true ) );
}

// ---- Look (2.3.0) -------------------------------------------------------------
// AIORank's brand on the plugin's own screens: dark header with the gold
// wordmark, white cards, gold accents (#d4a853, darker #8a6508 for text on
// white). Scoped under .aior so it never touches the rest of wp-admin.
add_action( 'admin_enqueue_scripts', 'aiorank_aic_styles' );
function aiorank_aic_styles( $hook ) {
	if ( false === strpos( (string) $hook, 'aiorank' ) && 'index.php' !== $hook ) {
		return;
	}
	wp_register_style( 'aiorank-aic-admin', false, array(), AIORANK_AIC_VERSION );
	wp_enqueue_style( 'aiorank-aic-admin' );
	wp_add_inline_style( 'aiorank-aic-admin', aiorank_aic_css() );
}
function aiorank_aic_css() {
	return <<<'AIORANKCSS'
.aior,.aior-w{--g:#d4a853;--gd:#8a6508;--ink:#18181b;--dim:#71717a;--bd:#e4e4e7;--soft:#fafafa;--ok:#15803d;--okbg:#f0fdf4;--bad:#b91c1c;--badbg:#fef2f2;--warn:#b45309;--warnbg:#fffbeb}
.aior{max-width:1280px;margin:20px 20px 48px 0;color:var(--ink);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Inter,Roboto,"Helvetica Neue",sans-serif;font-size:14px;line-height:1.5}
.aior *{box-sizing:border-box}
.aior a{color:var(--gd)}
.aior code{background:#f4f4f5;border-radius:5px;padding:1px 6px;font-size:12px;color:var(--ink)}
.aior-notice{margin:0 0 16px;padding:10px 14px;border-radius:10px;background:var(--warnbg);border:1px solid #fde68a;color:#78350f;font-size:13px}
.aior-notice.info{background:#fffdf7;border-color:#f1dfb5;color:#5c4510}
.aior-hero{background:#09090b;border-radius:16px;padding:22px 26px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;position:relative;overflow:hidden}
.aior-hero:after{content:"";position:absolute;right:-70px;top:-110px;width:320px;height:320px;background:radial-gradient(circle,rgba(212,168,83,.26),transparent 65%);pointer-events:none}
.aior-brand{display:flex;align-items:center;gap:14px;position:relative;z-index:1}
.aior-logo{width:42px;height:42px;border-radius:11px;background:linear-gradient(135deg,#a8860c,#d4a853);display:flex;align-items:center;justify-content:center;color:#09090b;font-weight:800;font-size:19px;flex:none;box-shadow:0 0 0 1px rgba(255,255,255,.08),0 6px 18px rgba(212,168,83,.25)}
.aior-logo svg{display:block}
.aior-logo-lg{width:52px;height:52px;font-size:24px;margin:0 auto 14px}
.aior-word{font-size:22px;font-weight:700;letter-spacing:-.02em;line-height:1.1;background:linear-gradient(135deg,#c79a2e,#ecd08e);-webkit-background-clip:text;background-clip:text;color:transparent}
.aior-sub{color:#a1a1aa;font-size:13px;margin-top:3px;display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.aior-pill{display:inline-flex;align-items:center;gap:6px;padding:2px 10px;border-radius:999px;font-size:12px;font-weight:600;background:#f4f4f5;color:var(--dim)}
.aior-pill i{width:7px;height:7px;border-radius:50%;background:currentColor;display:inline-block}
.aior-hero .aior-pill{background:rgba(255,255,255,.07);color:#d4d4d8;border:1px solid rgba(255,255,255,.12)}
.aior-hero .aior-pill.on{color:#86efac}
.aior-pill.ok{background:var(--okbg);color:var(--ok)}.aior-pill.bad{background:var(--badbg);color:var(--bad)}.aior-pill.warn{background:var(--warnbg);color:var(--warn)}.aior-pill.gold{background:#fdf6e3;color:var(--gd)}
.aior-acts{display:flex;gap:8px;flex-wrap:wrap;position:relative;z-index:1}
.aior-btn{display:inline-flex;align-items:center;gap:6px;padding:8px 15px;border-radius:9px;font-weight:600;font-size:13px;text-decoration:none;border:1px solid var(--bd);background:#fff;color:var(--ink)!important;cursor:pointer;line-height:1.3;transition:border-color .15s,filter .15s}
.aior-btn:hover{border-color:var(--g)}
.aior-btn.gold{background:linear-gradient(135deg,#b8902f,#d4a853);border-color:#b8902f;color:#09090b!important}
.aior-btn.gold:hover{filter:brightness(1.06)}
.aior-hero .aior-btn:not(.gold){background:transparent;color:#e4e4e7!important;border-color:rgba(255,255,255,.2)}
.aior-hero .aior-btn:not(.gold):hover{border-color:var(--g)}
.aior-btn.link{border:0;background:none;padding:0;color:var(--gd)!important;font-weight:600}
.aior-btn.danger{color:var(--bad)!important}
.aior-btn.sm{padding:5px 11px;font-size:12px}
.aior-grid{display:grid;gap:16px;margin-top:16px}
.aior-grid>*{min-width:0}
.aior-k4{grid-template-columns:repeat(4,minmax(0,1fr))}
.aior-2{grid-template-columns:minmax(0,1.45fr) minmax(0,1fr)}
.aior-2e{grid-template-columns:repeat(2,minmax(0,1fr))}
.aior-card{background:#fff;border:1px solid var(--bd);border-radius:14px;padding:20px 22px;box-shadow:0 1px 2px rgba(16,16,20,.04)}
.aior-card h2{font-size:15px;font-weight:650;margin:0;color:var(--ink);line-height:1.35}
.aior-card h3{font-size:13px;font-weight:650;margin:18px 0 8px;color:var(--ink)}
.aior-card .lead{color:var(--dim);font-size:13px;margin:3px 0 16px}
.aior-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap}
.aior-kpi{padding:16px 18px}
.aior-kpi .lbl{font-size:12px;color:var(--dim);font-weight:500;display:flex;align-items:center;gap:6px}
.aior-kpi .val{font-size:28px;font-weight:700;letter-spacing:-.025em;margin-top:6px;line-height:1.1}
.aior-kpi .val small{font-size:14px;color:var(--dim);font-weight:500;letter-spacing:0}
.aior-kpi .foot{font-size:12px;color:var(--dim);margin-top:6px}
.aior-kpi .dot{width:8px;height:8px;border-radius:3px;background:var(--g);display:inline-block}
.aior-kpi .ico{width:26px;height:26px;border-radius:8px;background:#fdf6e3;color:var(--gd);display:inline-flex;align-items:center;justify-content:center;flex:none}
.aior-kpi .ico.ok{background:var(--okbg);color:var(--ok)}.aior-kpi .ico.bad{background:var(--badbg);color:var(--bad)}
.aior-kpi{transition:border-color .15s,box-shadow .15s}.aior-kpi:hover{border-color:#ecd08e;box-shadow:0 4px 14px rgba(16,16,20,.06)}
.aior-nav{position:sticky;top:32px;z-index:9;margin:14px 0 0;padding:6px;display:flex;gap:4px;flex-wrap:wrap;background:rgba(255,255,255,.92);-webkit-backdrop-filter:blur(8px);backdrop-filter:blur(8px);border:1px solid var(--bd);border-radius:12px;box-shadow:0 1px 2px rgba(16,16,20,.04)}
.aior-nav a{display:inline-flex;align-items:center;gap:7px;padding:6px 12px;border-radius:8px;font-size:13px;font-weight:600;color:#3f3f46!important;text-decoration:none}
.aior-nav a:hover,.aior-nav a:focus{background:#fdf6e3;color:var(--gd)!important;box-shadow:none;outline:0}
.aior-nav .n{min-width:18px;height:18px;padding:0 5px;border-radius:99px;font-size:11px;line-height:18px;text-align:center;background:#f4f4f5;color:var(--dim)}
.aior-nav .n.bad{background:var(--badbg);color:var(--bad)}.aior-nav .n.ok{background:var(--okbg);color:var(--ok)}
.aior [id^=aior-],.aior #robots,.aior #llms{scroll-margin-top:96px}
.aior-trend{display:grid;grid-template-columns:26px minmax(0,1fr);gap:8px;height:132px;margin-top:10px}
.aior-trend .ax{position:relative;font-size:11px;color:var(--dim);font-variant-numeric:tabular-nums}
.aior-trend .ax span{position:absolute;right:0;transform:translateY(-50%);line-height:1}
.aior-trend .plot{position:relative}
.aior-trend .gl{position:absolute;left:0;right:0;border-top:1px dashed #e9e9ec}
.aior-trend svg{position:absolute;inset:0;width:100%;height:100%;overflow:visible}
.aior-trend .pt{position:absolute;width:8px;height:8px;border-radius:50%;background:#fff;border:2px solid #b8902f;transform:translate(-50%,-50%);z-index:1}
.aior-trend .pt.last{width:11px;height:11px;background:#b8902f;box-shadow:0 0 0 4px rgba(212,168,83,.22)}
.aior-trend .pt:hover{background:#b8902f}
.aior-trend .pt:hover:after{content:attr(data-tip);position:absolute;bottom:14px;left:50%;transform:translateX(-50%);white-space:nowrap;background:#18181b;color:#fff;font-size:11px;font-weight:600;padding:4px 8px;border-radius:6px;pointer-events:none}
.aior-trend-x{display:flex;justify-content:space-between;margin:6px 0 0 34px;font-size:11px;color:var(--dim)}
.aior-split{display:flex;height:8px;border-radius:99px;overflow:hidden;background:var(--badbg);margin:2px 0 14px}
.aior-split span{display:block;height:100%;background:linear-gradient(90deg,#16a34a,#22c55e)}
.aior-legend{display:flex;gap:14px;font-size:12px;color:var(--dim);margin-top:-6px;margin-bottom:12px}
.aior-legend i{display:inline-block;width:8px;height:8px;border-radius:2px;margin-right:5px;vertical-align:0}
.aior-mini3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-top:16px}
.aior-mini3 div{background:var(--soft);border:1px solid #f0f0f2;border-radius:10px;padding:10px 12px}
.aior-mini3 b{display:block;font-size:18px;letter-spacing:-.02em;font-variant-numeric:tabular-nums}
.aior-mini3 span{font-size:11px;color:var(--dim)}
.aior-up{color:var(--ok)!important}.aior-down{color:var(--bad)!important}.aior-muted{color:var(--dim)}
.aior-score{display:flex;gap:22px;align-items:center;flex-wrap:wrap}
.aior-ring{position:relative;width:112px;height:112px;flex:none}
.aior-ring svg{transform:rotate(-90deg)}
.aior-ring .n{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center}
.aior-ring .n b{font-size:30px;font-weight:700;letter-spacing:-.03em;line-height:1}
.aior-ring .n span{font-size:11px;color:var(--dim);margin-top:3px}
.aior-score-body{flex:1;min-width:220px}
.aior-headline{font-size:14px;font-weight:550;margin:0 0 10px;line-height:1.45}
.aior-chips{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 4px}
.aior-chip{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:999px;font-size:12px;font-weight:600;border:1px solid}
.aior-chip.y{background:var(--okbg);color:var(--ok);border-color:#bbf7d0}.aior-chip.n{background:#fafafa;color:var(--dim);border-color:var(--bd)}
.aior-spark{margin-top:14px;padding-top:14px;border-top:1px solid #f4f4f5}
.aior-spark .row{display:flex;justify-content:space-between;font-size:12px;color:var(--dim);margin-bottom:4px}
.aior-quote{margin:14px 0 0;padding:12px 14px;border-left:3px solid var(--g);background:#fffdf7;border-radius:0 10px 10px 0;font-size:13px;color:#3f3f46}
.aior-quote b{display:block;font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:var(--gd);margin-bottom:3px}
.aior-bars{display:flex;flex-direction:column;gap:9px}
.aior-bar{display:grid;grid-template-columns:minmax(0,9rem) 1fr 3rem;gap:10px;align-items:center;font-size:13px}
.aior-bars.pg{gap:11px}.aior-bars.pg .aior-bar{grid-template-columns:minmax(0,1fr) minmax(60px,34%) 3.5rem}
.aior-bars.pg .fl{background:linear-gradient(90deg,#b8902f,#d4a853)}.aior-bars.pg code{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.aior-bar .nm{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.aior-bar .tr{display:block;height:8px;border-radius:99px;background:#f4f4f5;overflow:hidden}
.aior-bar .fl{display:block;height:100%;border-radius:99px;background:#a1a1aa}
.aior-bar.you .fl{background:linear-gradient(90deg,#b8902f,#d4a853)}
.aior-bar.you .nm{font-weight:650}
.aior-bar .pc{text-align:right;color:var(--dim);font-variant-numeric:tabular-nums}
.aior-todo{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:8px}
.aior-todo li{display:flex;gap:10px;align-items:flex-start;padding:10px 12px;border:1px solid var(--bd);border-radius:10px;font-size:13px}
.aior-todo .no{width:22px;height:22px;border-radius:7px;background:#fdf6e3;color:var(--gd);font-weight:700;font-size:12px;display:flex;align-items:center;justify-content:center;flex:none}
.aior-prompts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.aior-prompt{display:flex;gap:12px;align-items:flex-start;padding:11px 12px;border:1px solid #f0f0f2;border-radius:10px;font-size:13px;background:#fff}
.aior-prompt.miss{border-color:#fde2e2;background:#fffafa}
.aior-prompt .ic{width:22px;height:22px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex:none}
.aior-prompt .ic.y{background:var(--okbg);color:var(--ok)}.aior-prompt .ic.n{background:var(--badbg);color:var(--bad)}
.aior-prompt .q{flex:1;min-width:0}
.aior-prompt .inst{font-size:12px;color:var(--dim);margin-top:2px}
.aior-chart{display:flex;align-items:flex-end;gap:6px;height:150px;padding-top:8px}
.aior-col{flex:1;display:flex;flex-direction:column;align-items:center;gap:6px;height:100%;justify-content:flex-end;min-width:0}
.aior-col .stk{width:100%;max-width:34px;display:flex;flex-direction:column;justify-content:flex-end;flex:1}
.aior-col .b{width:100%;background:linear-gradient(180deg,#d4a853,#b8902f);border-radius:5px 5px 2px 2px;min-height:2px}
.aior-col .b.z{background:#f4f4f5}
.aior-col .m{font-size:11px;color:var(--dim);white-space:nowrap}
.aior-col .v{font-size:11px;font-weight:600;color:var(--ink)}
.aior-tbl{width:100%;border-collapse:collapse;font-size:13px}
.aior-tbl th{text-align:left;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:var(--dim);padding:8px 10px;border-bottom:1px solid var(--bd);background:var(--soft)}
.aior-tbl td{padding:10px;border-bottom:1px solid #f4f4f5;vertical-align:middle}
.aior-tbl tr:last-child td{border-bottom:0}
.aior-tbl .r{text-align:right;font-variant-numeric:tabular-nums}
.aior-tbl .mini{display:inline-block;height:6px;border-radius:99px;background:linear-gradient(90deg,#b8902f,#d4a853);vertical-align:middle;margin-left:8px}
.aior-tblwrap{border:1px solid var(--bd);border-radius:10px;overflow:auto}
.aior-pages{list-style:none;margin:0;padding:0;counter-reset:p}
.aior-pages li{display:flex;justify-content:space-between;gap:12px;padding:8px 0;border-top:1px solid #f4f4f5;font-size:13px}
.aior-pages li:first-child{border-top:0}
.aior-pages code{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:80%}
.aior-empty{padding:26px;text-align:center;color:var(--dim);font-size:13px;border:1px dashed var(--bd);border-radius:12px;background:var(--soft)}
.aior-empty b{display:block;color:var(--ink);font-size:14px;margin-bottom:4px}
.aior-status{display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:12px;font-size:13px;font-weight:550}
.aior-status.ok{background:var(--okbg);color:#14532d}.aior-status.bad{background:var(--badbg);color:#7f1d1d}.aior-status.warn{background:var(--warnbg);color:#78350f}
.aior-status .big{font-size:22px;line-height:1}
.aior-fine{font-size:12px;color:var(--dim);margin:10px 0 0}
.aior textarea{width:100%;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:12px;border:1px solid var(--bd);border-radius:10px;padding:12px;background:var(--soft);min-height:220px}
.aior textarea:focus,.aior input[type=email]:focus,.aior input[type=text]:focus,.aior input[type=password]:focus{border-color:var(--g);box-shadow:0 0 0 3px rgba(212,168,83,.18);outline:0}
.aior-form label{display:block;font-size:12px;font-weight:600;color:var(--ink)}
.aior-fields{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px}
.aior-fields input,.aior-adv input[type=password]{display:block;width:100%;margin-top:5px;padding:8px 11px;border:1px solid var(--bd);border-radius:9px;font-size:14px;background:#fff}
.aior-check{display:flex!important;gap:8px;align-items:flex-start;font-weight:400!important;font-size:13px!important;color:#3f3f46!important;margin:4px 0}
.aior-check input{margin-top:3px}
.aior .req{color:var(--bad)}
.aior-row{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:14px}
.aior-inline{display:inline}
.aior-gate{max-width:560px;margin:40px auto;text-align:center;padding:32px}
.aior-gate .aior-fields,.aior-gate .aior-check,.aior-gate .aior-fine{text-align:left}
.aior-gate-title{font-size:20px!important;margin-bottom:4px!important}
.aior-gate .aior-btn.gold{width:100%;justify-content:center;padding:11px;margin-top:14px;font-size:14px}
.aior-optin{border-color:#f1dfb5;background:#fffdf7;margin-top:16px}
.aior-connect{background:linear-gradient(135deg,#fffdf7,#fff);border-color:#f1dfb5}
.aior-benefits{list-style:none;margin:6px 0 18px;padding:0;display:grid;gap:8px}
.aior-benefits li{display:flex;gap:10px;font-size:13px}
.aior-benefits li:before{content:"\2713";color:var(--gd);font-weight:800}
.aior-adv summary{cursor:pointer;font-weight:650;font-size:14px;list-style:none;display:flex;justify-content:space-between}
.aior-adv summary:after{content:"+";color:var(--dim);font-size:18px;line-height:1}
.aior-adv[open] summary:after{content:"\2212"}
.aior-adv .opt{display:grid;grid-template-columns:200px 1fr;gap:16px;padding:14px 0;border-top:1px solid #f4f4f5;font-size:13px}
.aior-adv .opt:first-of-type{margin-top:12px}
.aior-prog{height:6px;border-radius:99px;background:#f4f4f5;overflow:hidden;margin:2px 0 6px}.aior-prog span{display:block;height:100%;border-radius:99px;background:linear-gradient(90deg,#b8902f,#d4a853)}
.aior-steps,.aior-when{list-style:none;margin:0;padding:0}
.aior-steps li,.aior-when li,.aior-wrow{display:flex;gap:12px;align-items:flex-start;padding:11px 0;margin:0;border-top:1px solid var(--bd)}
.aior-steps li:first-child,.aior-when li:first-child{border-top:0}
.aior-steps .ic,.aior-when .ic{flex:none;width:20px;height:20px;margin-top:1px;border-radius:50%;border:1.5px solid var(--bd);display:inline-flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;box-sizing:border-box}
.aior-steps li.done .ic,.aior-when li.done .ic{background:var(--okbg);border-color:#bbf7d0;color:var(--ok)}
.aior-steps li.done b{color:var(--dim);font-weight:600}
.aior-steps p,.aior-wrow p{margin:2px 0 8px;color:var(--dim);font-size:13px}
.aior-steps li.done p,.aior-wrow p{margin-bottom:0}
.aior-steps form{margin:0}
.aior-when b{display:block;font-weight:600}.aior-when div span{color:var(--dim);font-size:12px}
.aior-code{display:block;width:100%;max-width:440px;margin:0 0 8px;font:12px/1.5 ui-monospace,Menlo,Consolas,monospace}
.aior-wrow .ic{flex:none;width:28px;height:28px;border-radius:8px;background:var(--soft);border:1px solid var(--bd);display:inline-flex;align-items:center;justify-content:center;color:var(--dim)}
.aior-ask{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px 20px;margin:0 0 16px;border-color:#f1dfb5;background:#fffdf7}
.aior-ask p{margin:4px 0 0;color:var(--dim);font-size:13px}
.aior-ask form{margin:0;display:inline-flex;gap:10px;align-items:center}
.aior-link{border:0;background:none;padding:0;color:var(--dim);font-size:12px;cursor:pointer;text-decoration:underline}
.aior-foot{text-align:center;font-size:12px;color:var(--dim);margin-top:22px}
.aior-w{font-size:13px}
.aior-w .top{display:flex;gap:14px;align-items:center}
.aior-w .sc{font-size:30px;font-weight:700;letter-spacing:-.03em;line-height:1}
.aior-w .sc small{font-size:13px;color:#71717a;font-weight:500}
.aior-w .stats{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:12px 0}
.aior-w .stat{background:#fafafa;border:1px solid #e4e4e7;border-radius:10px;padding:9px 11px}
.aior-w .stat b{display:block;font-size:18px;letter-spacing:-.02em}
.aior-w .stat span{font-size:11px;color:#71717a}
.aior-w .lnk{display:flex;gap:14px;flex-wrap:wrap;margin-top:6px}
.aior-w .aior-trend{height:84px;grid-template-columns:22px minmax(0,1fr);margin-top:12px}
.aior-w .aior-trend-x{margin-left:30px}
.aior-w .aior-chips{margin-top:8px}
.aior-w a{color:#8a6508;font-weight:600;text-decoration:none}
.aior-checks{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:7px;flex:1;min-width:240px}
.aior-checks li{display:flex;gap:10px;align-items:flex-start;padding:9px 12px;border:1px solid #f0f0f2;border-radius:10px;font-size:13px}
.aior-checks .ic{width:22px;height:22px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex:none}
.aior-checks .ic.y{background:var(--okbg);color:var(--ok)}.aior-checks .ic.n{background:var(--badbg);color:var(--bad)}.aior-checks .ic.w{background:var(--warnbg);color:var(--warn)}
.aior-checks .t{flex:1;min-width:0}.aior-checks .t b{font-weight:600}.aior-checks .d{display:block;color:var(--dim);font-size:12px;margin-top:1px}
.aior-checks a{white-space:nowrap;font-weight:600;font-size:12px;text-decoration:none;margin-top:2px}
.aior-meter{display:inline-block;width:56px;height:6px;border-radius:99px;background:#f4f4f5;overflow:hidden;vertical-align:middle;margin-right:8px}.aior-meter span{display:block;height:100%}
.aior-miss{color:var(--dim);font-size:12px}
.aior-bars.money .aior-bar{grid-template-columns:minmax(0,7rem) 1fr auto}
a.aior-kpi:hover{color:inherit}
@media (max-width:1100px){.aior-k4{grid-template-columns:repeat(2,minmax(0,1fr))}.aior-2,.aior-2e,.aior-prompts{grid-template-columns:minmax(0,1fr)}}
@media (max-width:782px){.aior-nav{top:46px;flex-wrap:nowrap;overflow-x:auto;scrollbar-width:none}.aior-nav::-webkit-scrollbar{display:none}.aior-nav a{white-space:nowrap}}
@media (max-width:600px){.aior{margin-right:10px}.aior-k4,.aior-fields{grid-template-columns:minmax(0,1fr)}.aior-adv .opt{grid-template-columns:1fr}.aior-hero{padding:18px}.aior-mini3{grid-template-columns:minmax(0,1fr)}}
AIORANKCSS;
}

// Score ring (0–100), gold stroke. Prints itself so Plugin Check can see
// every part is escaped (a returned string echoed by the caller is flagged).
function aiorank_aic_ring( $score, $label ) {
	$c   = 263.89; // 2πr, r = 42
	$pct = null === $score ? 0 : max( 0, min( 100, (int) $score ) );
	$col = null === $score ? '#e4e4e7' : ( $pct >= 70 ? '#15803d' : ( $pct >= 40 ? '#d4a853' : '#b91c1c' ) );
	echo '<div class="aior-ring"><svg width="112" height="112" viewBox="0 0 112 112" aria-hidden="true"><circle cx="56" cy="56" r="42" fill="none" stroke="#f4f4f5" stroke-width="10"/><circle cx="56" cy="56" r="42" fill="none" stroke="' . esc_attr( $col ) . '" stroke-width="10" stroke-linecap="round" stroke-dasharray="' . esc_attr( (string) $c ) . '" stroke-dashoffset="' . esc_attr( (string) round( $c * ( 1 - $pct / 100 ), 2 ) ) . '"/></svg><div class="n"><b>' . esc_html( null === $score ? '–' : (string) (int) $score ) . '</b><span>' . esc_html( $label ) . '</span></div></div>';
}

// Score trend, last up to 12 runs. The axis fits the data (labelled, so a
// small range isn't misread), one dot per check with its score on hover.
function aiorank_aic_trend( $trend ) {
	$trend = array_values( (array) $trend );
	$n     = count( $trend );
	if ( $n < 2 ) {
		return '';
	}
	$vals = array();
	foreach ( $trend as $t ) {
		$vals[] = max( 0, min( 100, (int) $t['score'] ) );
	}
	$lo = (int) max( 0, floor( ( min( $vals ) - 5 ) / 10 ) * 10 );
	$hi = (int) min( 100, ceil( ( max( $vals ) + 5 ) / 10 ) * 10 );
	if ( $hi - $lo < 20 ) {
		$hi = min( 100, $lo + 20 );
		$lo = max( 0, $hi - 20 );
	}
	$mid  = (int) round( ( $lo + $hi ) / 2 );
	$pts  = array();
	$dots = '';
	foreach ( $vals as $i => $v ) {
		$x     = round( $i * 100 / ( $n - 1 ), 2 );
		$y     = round( ( $hi - $v ) * 100 / ( $hi - $lo ), 2 );
		$pts[] = $x . ',' . $y;
		$at    = ! empty( $trend[ $i ]['at'] ) ? date_i18n( 'M j', strtotime( $trend[ $i ]['at'] ) ) . ': ' : '';
		$dots .= '<span class="pt' . ( $i === $n - 1 ? ' last' : '' ) . '" style="left:' . esc_attr( (string) $x ) . '%;top:' . esc_attr( (string) $y ) . '%" data-tip="' . esc_attr( $at . $v ) . '"></span>';
	}
	$line  = esc_attr( implode( ' ', $pts ) );
	$ax    = '';
	$grid  = '';
	foreach ( array( $hi, $mid, $lo ) as $tick ) {
		$top   = round( ( $hi - $tick ) * 100 / ( $hi - $lo ), 2 );
		$ax   .= '<span style="top:' . esc_attr( (string) $top ) . '%">' . (int) $tick . '</span>';
		$grid .= '<i class="gl" style="top:' . esc_attr( (string) $top ) . '%"></i>';
	}
	$first = ! empty( $trend[0]['at'] ) ? date_i18n( 'M j', strtotime( $trend[0]['at'] ) ) : '';
	$last  = ! empty( $trend[ $n - 1 ]['at'] ) ? date_i18n( 'M j', strtotime( $trend[ $n - 1 ]['at'] ) ) : '';
	return '<div class="aior-trend" role="img" aria-label="' . esc_attr( 'Score over the last ' . $n . ' checks, from ' . $vals[0] . ' to ' . $vals[ $n - 1 ] ) . '"><div class="ax">' . $ax . '</div><div class="plot">' . $grid
		. '<svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"><defs><linearGradient id="aiorg" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#d4a853" stop-opacity=".28"/><stop offset="1" stop-color="#d4a853" stop-opacity="0"/></linearGradient></defs>'
		. '<polygon points="0,100 ' . $line . ' 100,100" fill="url(#aiorg)"/>'
		. '<polyline points="' . $line . '" fill="none" stroke="#b8902f" stroke-width="2.25" vector-effect="non-scaling-stroke" stroke-linejoin="round" stroke-linecap="round"/></svg>'
		. $dots . '</div></div>'
		. ( '' !== $first ? '<div class="aior-trend-x"><span>' . esc_html( $first ) . '</span><span>' . esc_html( $last ) . '</span></div>' : '' );
}

// Small line icons (stroke = currentColor).
function aiorank_aic_icon( $name, $size = 15 ) {
	$paths = array(
		'trend'  => '<polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>',
		'chat'   => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
		'bot'    => '<rect x="3" y="10" width="18" height="11" rx="3"/><circle cx="12" cy="5" r="2"/><path d="M12 7v3"/><path d="M8.5 15.5h.01M15.5 15.5h.01"/>',
		'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
		'file'   => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
		'gear'   => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
		'logo'   => '<path d="M5 19V13M10 19V9M15 19V11M20 19V5"/>',
		'cart'   => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>',
	);
	return '<svg width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( isset( $paths[ $name ] ) ? $paths[ $name ] : '' ) . '</svg>';
}

function aiorank_aic_kind( $kind ) {
	$map = array(
		'training' => array( 'Training', '' ),
		'search'   => array( 'AI search', 'gold' ),
		'user'     => array( 'Someone asked AI', 'ok' ),
	);
	return isset( $map[ $kind ] ) ? '<span class="aior-pill ' . esc_attr( $map[ $kind ][1] ) . '">' . esc_html( $map[ $kind ][0] ) . '</span>' : '';
}

// The site's AI readiness (2.5.0): score ring + each check with its fix.
function aiorank_aic_ready_card( $readiness, $connected ) {
	if ( null === $readiness['score'] ) {
		return;
	}
	?>
	<div id="aior-ready" class="aior-grid">
		<div class="aior-card">
			<div class="aior-head">
				<div>
					<h2>How ready is your site for AI?</h2>
					<p class="lead">Checked on this site just now · no account needed, nothing sent anywhere</p>
				</div>
				<span class="aior-pill <?php echo $readiness['todo'] ? 'warn' : 'ok'; ?>"><?php echo $readiness['todo'] ? (int) $readiness['todo'] . ' to fix' : 'All good'; ?></span>
			</div>
			<div class="aior-score">
				<?php aiorank_aic_ring( $readiness['score'], 'AI ready' ); ?>
				<ul class="aior-checks">
					<?php foreach ( $readiness['items'] as $i ) : ?>
						<li>
							<span class="ic <?php echo $i['ok'] ? 'y' : ( $i['got'] > 0 ? 'w' : 'n' ); ?>"><?php echo $i['ok'] ? '✓' : '!'; ?></span>
							<span class="t"><b><?php echo esc_html( $i['title'] ); ?></b><span class="d"><?php echo esc_html( $i['detail'] ); ?></span></span>
							<?php if ( $i['fix'] ) : ?>
								<a href="<?php echo esc_url( $i['fix'] ); ?>"><?php echo esc_html( $i['fixl'] ); ?> →</a>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
			<?php if ( ! $connected ) : ?>
				<p class="aior-fine">This is whether AI <i>can</i> read and quote your site. Whether ChatGPT and the others actually recommend you is the next question — <a href="<?php echo esc_url( aiorank_aic_connect_url( 'readiness' ) ); ?>">check it free with AIORank</a>.</p>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

function aiorank_aic_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$msg = get_transient( 'aiorank_aic_msg' );
	if ( $msg ) {
		delete_transient( 'aiorank_aic_msg' );
	}
	if ( aiorank_aic_locked() ) {
		echo '<div class="wrap aior"><h1 class="screen-reader-text">BotTrail</h1>';
		if ( $msg ) {
			echo '<div class="aior-notice">' . esc_html( $msg ) . '</div>';
		}
		aiorank_aic_register_form();
		echo '</div>';
		return;
	}
	$token   = aiorank_aic_opt( 'token' );
	$refresh = ! empty( $_GET['refresh'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: re-fetch the cached summary.
	$summary = '' !== $token ? aiorank_aic_summary( $refresh ) : null;
	$token   = aiorank_aic_opt( 'token' ); // a refused key is cleared by the summary call
	$local   = aiorank_aic_local_totals();
	$robots  = aiorank_aic_robots();
	aiorank_aic_watch_baseline( $robots );
	$cat = array();
	foreach ( aiorank_aic_bots() as $label => $b ) {
		$cat[ $label ] = $b[1];
	}
	$llms     = (string) get_option( 'aiorank_aic_llms', '' );
	$ok       = is_array( $summary ) && empty( $summary['error'] );
	$l        = $ok && ! empty( $summary['latest'] ) ? $summary['latest'] : null;
	$blocked  = $robots['ok'] ? array_filter(
		$robots['rows'],
		function ( $r ) {
			return ! aiorank_aic_state_ok( $r['state'] );
		}
	) : array();
	$n_bots   = $robots['ok'] ? count( $robots['rows'] ) : 0;
	$top_bot  = $local['bots'] ? array_keys( $local['bots'] ) : array();
	$site     = wp_strip_all_tags( get_bloginfo( 'name' ) );
	$change   = $ok && isset( $summary['change'] ) ? $summary['change'] : null;
	$recheck  = ! empty( $_GET['recheck'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: re-run the local checks.
	$ready    = aiorank_aic_ready_pages( $recheck );
	$readiness = aiorank_aic_readiness( $robots, $ready );
	$visits   = aiorank_aic_visit_totals();
	$woo      = aiorank_aic_woo( $recheck );
	$stats    = get_option( AIORANK_AIC_STATS, array() );
	$reads    = ( is_array( $stats ) && isset( $stats['pages'] ) && is_array( $stats['pages'] ) ) ? $stats['pages'] : array();
	$weak     = 0;
	foreach ( $ready['rows'] as $k => $r ) {
		$ready['rows'][ $k ]['reads'] = isset( $reads[ $r['path'] ] ) ? (int) $reads[ $r['path'] ] : 0;
		$ready['rows'][ $k ]['ai']    = $visits && isset( $visits['ai_paths'][ $r['path'] ] ) ? (int) $visits['ai_paths'][ $r['path'] ] : 0;
		$weak += $r['pass'] < $ready['of'] - 2 ? 1 : 0;
	}
	usort(
		$ready['rows'],
		function ( $a, $b ) {
			return $a['pass'] !== $b['pass'] ? $a['pass'] - $b['pass'] : ( $b['reads'] + $b['ai'] ) - ( $a['reads'] + $a['ai'] );
		}
	);
	$ai_share = $visits && $visits['visits'] ? $visits['ai'] / $visits['visits'] * 100 : null;
	$steps    = aiorank_aic_steps( $robots, $blocked, $ready );
	$steps_ok = count( array_filter( array_column( $steps, 'done' ) ) );
	$no_bots  = ! $local['bots'] && ! $local['refs'] && ! $local['pages'];
	$no_visit = ! aiorank_aic_opt( 'visits_off' ) && ( ! $visits || ! $visits['visits'] );
	$no_404   = ! get_option( 'aiorank_aic_404s', array() ) && ! get_option( 'aiorank_aic_redirects', array() );
	$wait     = array();
	if ( $no_bots ) {
		$cache  = aiorank_aic_page_cache();
		$e0     = aiorank_aic_engage_get();
		$wait[] = array(
			'aior-visitors',
			'bot',
			'AI crawler visits',
			'Counting since ' . date_i18n( 'M j', $e0['installed'] ? (int) $e0['installed'] : time() ) . '. GPTBot, ClaudeBot and PerplexityBot usually show up within a few days to a week.' . ( $cache && ! $cache['excluded'] && empty( $e0['cache_ok'] ) ? ' ' . $cache['name'] . ' may hide them: add AI crawlers to its list of user agents not to cache.' : '' ),
		);
	}
	if ( $no_visit ) {
		$wait[] = array( 'aior-traffic', 'trend', 'Share of your traffic from AI', "Counted without cookies as people open your pages. Visits by logged-in editors aren't counted." );
	}
	if ( $no_404 ) {
		$wait[] = array( 'aior-404', 'file', 'Broken pages AI asks for', "Shows when an AI crawler, or someone sent by an AI answer, asks for a page that doesn't exist, with a one-click redirect." );
	}
	$engage   = aiorank_aic_engage_get();
	if ( '' === $engage['win'] && $engage['installed'] && time() - (int) $engage['installed'] >= 14 * DAY_IN_SECONDS ) {
		$bot_month = 0;
		foreach ( $local['bots'] as $b ) {
			$bot_month += (int) $b['month'];
		}
		if ( $visits && $visits['ai'] >= 10 ) {
			aiorank_aic_win( 'ai_visits', $visits['ai'] );
		} elseif ( $bot_month >= 50 ) {
			aiorank_aic_win( 'crawlers', $bot_month );
		}
	}
	?>
	<div class="wrap aior">
		<h1 class="screen-reader-text">BotTrail — AI visibility</h1>
		<?php if ( $msg ) : ?>
			<div class="aior-notice info"><?php echo esc_html( $msg ); ?></div>
		<?php endif; ?>
		<?php aiorank_aic_review_card( $steps_ok, count( $steps ), count( $steps ) > 1 && $steps[0]['done'] && $steps[1]['done'] ); ?>

		<div class="aior-hero">
			<div class="aior-brand">
				<div class="aior-logo"><?php echo aiorank_aic_icon( 'logo', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></div>
				<div>
					<div class="aior-word">BotTrail</div>
					<div class="aior-sub">
						<span>AI visibility for <?php echo esc_html( '' !== $site ? $site : (string) wp_parse_url( home_url(), PHP_URL_HOST ) ); ?></span>
						<?php if ( $ok ) : ?>
							<span class="aior-pill on"><i></i>Connected<?php echo ! empty( $summary['planLabel'] ) ? esc_html( ' · ' . $summary['planLabel'] ) : ''; ?></span>
						<?php else : ?>
							<span class="aior-pill"><i></i>Not connected</span>
						<?php endif; ?>
					</div>
				</div>
			</div>
			<div class="aior-acts">
				<?php if ( $ok ) : ?>
					<a class="aior-btn" href="<?php echo esc_url( add_query_arg( 'refresh', 1, aiorank_aic_admin_url() ) ); ?>">Refresh</a>
					<a class="aior-btn gold" href="<?php echo esc_url( $summary['links']['dashboard'] ); ?>" target="_blank" rel="noopener">Open AIORank ↗</a>
				<?php else : ?>
					<a class="aior-btn gold" href="<?php echo esc_url( aiorank_aic_connect_url( 'header' ) ); ?>">Connect free account →</a>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( ! aiorank_aic_registered() && ! aiorank_aic_opt( 'email_dismissed' ) ) : ?>
			<?php aiorank_aic_register_form( true ); ?>
		<?php endif; ?>

		<nav class="aior-nav" aria-label="BotTrail sections">
			<a href="#aior-overview"><?php echo aiorank_aic_icon( 'trend', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>Overview</a>
			<?php if ( null !== $readiness['score'] ) : ?>
				<a href="#aior-ready"><?php echo aiorank_aic_icon( 'shield', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>AI readiness<span class="n <?php echo $readiness['score'] >= 70 ? 'ok' : 'bad'; ?>"><?php echo (int) $readiness['score']; ?></span></a>
			<?php endif; ?>
			<?php if ( $l && ! empty( $l['prompts'] ) ) : ?>
				<a href="#aior-questions"><?php echo aiorank_aic_icon( 'chat', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>Buyer questions<span class="n <?php echo (int) $l['promptsMentioned'] < (int) $l['promptCount'] ? 'bad' : 'ok'; ?>"><?php echo (int) ( $l['promptCount'] - $l['promptsMentioned'] ); ?> missed</span></a>
			<?php endif; ?>
			<a href="#aior-visitors"><?php echo aiorank_aic_icon( 'bot', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>AI visitors<span class="n"><?php echo esc_html( number_format_i18n( (int) $local['week'] ) ); ?></span></a>
			<a href="#aior-traffic"><?php echo aiorank_aic_icon( 'trend', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>AI traffic<?php if ( null !== $ai_share ) : ?><span class="n"><?php echo esc_html( number_format_i18n( $ai_share, $ai_share < 10 ? 1 : 0 ) ); ?>%</span><?php endif; ?></a>
			<?php if ( null !== $woo ) : ?>
				<a href="#aior-revenue"><?php echo aiorank_aic_icon( 'cart', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>Revenue from AI</a>
			<?php endif; ?>
			<a href="#robots"><?php echo aiorank_aic_icon( 'shield', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>Crawler access<?php if ( $robots['ok'] ) : ?><span class="n <?php echo $blocked ? 'bad' : 'ok'; ?>"><?php echo $blocked ? (int) count( $blocked ) . ' blocked' : 'OK'; ?></span><?php endif; ?></a>
			<a href="#llms"><?php echo aiorank_aic_icon( 'file', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>llms.txt<span class="n <?php echo aiorank_aic_opt( 'llms_on' ) ? 'ok' : ''; ?>"><?php echo aiorank_aic_opt( 'llms_on' ) ? 'Live' : 'Off'; ?></span></a>
			<?php $n404 = count( (array) get_option( 'aiorank_aic_404s', array() ) ); ?>
			<a href="#aior-404"><?php echo aiorank_aic_icon( 'file', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>Broken pages<span class="n <?php echo $n404 ? 'bad' : 'ok'; ?>"><?php echo $n404 ? (int) $n404 : 'OK'; ?></span></a>
			<a href="#aior-indexnow"><?php echo aiorank_aic_icon( 'trend', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>Instant indexing<span class="n <?php echo aiorank_aic_ix_get()['on'] ? 'ok' : ''; ?>"><?php echo aiorank_aic_ix_get()['on'] ? 'On' : 'Off'; ?></span></a>
			<a href="#aior-pages"><?php echo aiorank_aic_icon( 'file', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>Pages<?php if ( $ready['rows'] ) : ?><span class="n <?php echo $weak ? 'bad' : 'ok'; ?>"><?php echo $weak ? (int) $weak . ' to improve' : 'OK'; ?></span><?php endif; ?></a>
			<a href="#aior-settings" onclick="document.getElementById('aior-settings').open=true"><?php echo aiorank_aic_icon( 'gear', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>Settings</a>
		</nav>

		<?php aiorank_aic_guide_card( $steps, $local, $visits, $woo ); ?>

		<div id="aior-overview" class="aior-grid aior-k4">
			<?php if ( ! $l && null !== $readiness['score'] ) : ?>
			<a class="aior-card aior-kpi" href="#aior-ready" style="text-decoration:none;color:inherit">
				<div class="lbl"><span class="ico <?php echo $readiness['score'] >= 70 ? 'ok' : ( $readiness['score'] < 40 ? 'bad' : '' ); ?>"><?php echo aiorank_aic_icon( 'shield', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>AI readiness</div>
				<div class="val"><?php echo (int) $readiness['score']; ?><small> /100</small></div>
				<div class="foot"><?php echo $readiness['todo'] ? esc_html( $readiness['todo'] . ' ' . ( 1 === $readiness['todo'] ? 'thing' : 'things' ) . ' to fix · see below' ) : 'Your site is ready for AI'; ?></div>
			</a>
			<?php else : ?>
			<div class="aior-card aior-kpi">
				<div class="lbl"><span class="ico"><?php echo aiorank_aic_icon( 'trend', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>AI visibility score</div>
				<div class="val"><?php echo $l && null !== $l['score'] ? (int) $l['score'] . '<small> /100</small>' : '–'; ?></div>
				<div class="foot">
					<?php if ( null !== $change && 0 !== (int) $change ) : ?>
						<span class="<?php echo $change > 0 ? 'aior-up' : 'aior-down'; ?>"><?php echo esc_html( ( $change > 0 ? '▲ +' : '▼ ' ) . (int) $change ); ?> pts</span> over <?php echo (int) count( $summary['trend'] ); ?> checks
					<?php elseif ( $l ) : ?>
						<?php echo esc_html( (string) $l['band'] ); ?>
					<?php else : ?>
						<?php echo $ok ? 'First check running' : 'Connect to measure'; ?>
					<?php endif; ?>
				</div>
			</div>
			<?php endif; ?>
			<div class="aior-card aior-kpi">
				<div class="lbl"><span class="ico"><?php echo aiorank_aic_icon( 'chat', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>Named by AI</div>
				<div class="val"><?php echo $l && $l['promptCount'] ? (int) $l['promptsMentioned'] . '<small> of ' . (int) $l['promptCount'] . '</small>' : '–'; ?></div>
				<div class="foot"><?php echo $l && $l['promptCount'] ? 'buyer questions mention you' : 'questions checked weekly'; ?></div>
			</div>
			<div class="aior-card aior-kpi">
				<div class="lbl"><span class="ico"><?php echo aiorank_aic_icon( 'bot', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>AI crawler visits · 7 days</div>
				<div class="val"><?php echo esc_html( number_format_i18n( (int) $local['week'] ) ); ?></div>
				<div class="foot"><?php echo $top_bot ? 'Mostly ' . esc_html( (string) $top_bot[0] ) : 'Counted on this site from now on'; ?></div>
			</div>
			<div class="aior-card aior-kpi">
				<div class="lbl"><span class="ico <?php echo $robots['ok'] ? ( $blocked ? 'bad' : 'ok' ) : ''; ?>"><?php echo aiorank_aic_icon( 'shield', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>AI crawlers allowed</div>
				<div class="val"><?php echo $robots['ok'] ? (int) ( $n_bots - count( $blocked ) ) . '<small> of ' . (int) $n_bots . '</small>' : '–'; ?></div>
				<div class="foot"><?php echo ! $robots['ok'] ? 'Couldn\'t read robots.txt' : ( $blocked ? '<span class="aior-down">' . (int) count( $blocked ) . ' blocked by robots.txt</span>' : '<span class="aior-up">None blocked</span>' ); ?></div>
			</div>
		</div>

		<?php if ( ! $ok ) : ?>
			<?php aiorank_aic_ready_card( $readiness, false ); ?>
			<div class="aior-grid">
				<div class="aior-card aior-connect">
					<div class="aior-head">
						<div>
							<h2>Is ChatGPT recommending <?php echo esc_html( '' !== $site ? $site : 'you' ); ?>?</h2>
							<p class="lead"><?php echo is_array( $summary ) && ! empty( $summary['error'] ) ? esc_html( $summary['error'] ) : 'Connect a free AIORank account to see it here.'; ?></p>
						</div>
					</div>
					<ul class="aior-benefits">
						<li>Your AI visibility score, checked every week across ChatGPT, Perplexity, Google AI Overviews and more</li>
						<li>Which buyer questions name you — and which competitor AI recommends instead</li>
						<li>A to-do list of fixes, ranked by impact</li>
					</ul>
					<div class="aior-row" style="margin-top:0">
						<a class="aior-btn gold" href="<?php echo esc_url( aiorank_aic_connect_url( 'connect-card' ) ); ?>">Check with a free AIORank account →</a>
						<span class="aior-fine" style="margin:0">Free plan · no credit card · nothing is sent to AIORank until you connect.</span>
					</div>
				</div>
			</div>
		<?php elseif ( ! $l ) : ?>
			<div class="aior-grid">
				<div class="aior-card">
					<div class="aior-empty"><b>Your first AI check is running for <?php echo esc_html( $summary['brand'] ); ?></b>Results appear here within a few minutes. <a href="<?php echo esc_url( add_query_arg( 'refresh', 1, aiorank_aic_admin_url() ) ); ?>">Refresh</a></div>
				</div>
			</div>
		<?php else : ?>
			<div class="aior-grid aior-2">
				<div class="aior-card">
					<div class="aior-head">
						<div>
							<h2>Is AI recommending you?</h2>
							<p class="lead"><?php echo esc_html( $summary['brand'] ); ?> · checked <?php echo esc_html( human_time_diff( strtotime( $l['capturedAt'] ) ) ); ?> ago<?php echo ! empty( $summary['nextRunAt'] ) ? esc_html( ' · next ' . date_i18n( 'M j', strtotime( $summary['nextRunAt'] ) ) ) : ''; ?></p>
						</div>
						<span class="aior-pill <?php echo $l['score'] >= 70 ? 'ok' : ( $l['score'] >= 40 ? 'gold' : 'bad' ); ?>"><?php echo esc_html( (string) $l['band'] ); ?></span>
					</div>
					<div class="aior-score">
						<?php aiorank_aic_ring( $l['score'], 'of 100' ); ?>
						<div class="aior-score-body">
							<?php if ( ! empty( $l['headline'] ) ) : ?>
								<p class="aior-headline"><?php echo esc_html( $l['headline'] ); ?></p>
							<?php endif; ?>
							<div class="aior-chips">
								<?php foreach ( (array) $l['engines'] as $e ) : ?>
									<span class="aior-chip <?php echo $e['mentioned'] ? 'y' : 'n'; ?>"><?php echo $e['mentioned'] ? '✓' : '–'; ?> <?php echo esc_html( $e['name'] ); ?></span>
								<?php endforeach; ?>
							</div>
						</div>
					</div>
					<?php if ( ! empty( $summary['trend'] ) && count( $summary['trend'] ) >= 2 ) : ?>
						<div class="aior-spark">
							<div class="row"><span>Score over the last <?php echo (int) count( $summary['trend'] ); ?> checks</span><span><?php echo (int) $summary['trend'][0]['score']; ?> → <b style="color:#18181b"><?php echo (int) end( $summary['trend'] )['score']; ?></b></span></div>
							<?php echo aiorank_aic_trend( $summary['trend'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
						</div>
					<?php endif; ?>
					<?php if ( ! empty( $l['quote'] ) ) : ?>
						<div class="aior-quote"><b>What <?php echo esc_html( $l['quote']['engine'] ); ?> said</b>“<?php echo esc_html( $l['quote']['text'] ); ?>”</div>
					<?php endif; ?>
				</div>

				<div class="aior-card">
					<h2>Share of AI mentions</h2>
					<p class="lead">Who AI names when your buyers ask</p>
					<?php
					$rows = array( array( 'name' => $summary['brand'], 'share' => (float) $l['yourShare'], 'you' => true ) );
					foreach ( (array) ( isset( $l['rivals'] ) ? $l['rivals'] : array() ) as $r ) {
						$rows[] = array( 'name' => $r['name'], 'share' => (float) $r['share'], 'you' => false );
					}
					$maxs = max( 1, max( array_column( $rows, 'share' ) ) );
					?>
					<div class="aior-bars">
						<?php foreach ( $rows as $r ) : ?>
							<div class="aior-bar<?php echo $r['you'] ? ' you' : ''; ?>"><span class="nm"><?php echo esc_html( $r['name'] ); ?></span><span class="tr"><span class="fl" style="width:<?php echo esc_attr( (string) round( $r['share'] / $maxs * 100 ) ); ?>%"></span></span><span class="pc"><?php echo esc_html( (string) round( $r['share'] ) ); ?>%</span></div>
						<?php endforeach; ?>
					</div>
					<?php if ( ! empty( $summary['actions'] ) ) : ?>
						<h3>Top fixes</h3>
						<ol class="aior-todo">
							<?php foreach ( $summary['actions'] as $i => $a ) : ?>
								<li><span class="no"><?php echo (int) $i + 1; ?></span><span><?php echo esc_html( $a['title'] ); ?><?php echo ! empty( $a['started'] ) ? ' <span class="aior-pill gold">Started</span>' : ''; ?></span></li>
							<?php endforeach; ?>
						</ol>
						<div class="aior-row"><a class="aior-btn gold sm" href="<?php echo esc_url( $summary['links']['actions'] ); ?>" target="_blank" rel="noopener">See all fixes ↗</a></div>
					<?php else : ?>
						<div class="aior-row">
							<a class="aior-btn gold sm" href="<?php echo esc_url( $summary['links']['actions'] ); ?>" target="_blank" rel="noopener">See what to fix ↗</a>
							<?php if ( 'free' === $summary['plan'] ) : ?>
								<a class="aior-btn sm" href="<?php echo esc_url( $summary['links']['upgrade'] ); ?>" target="_blank" rel="noopener">More questions, daily checks</a>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( ! empty( $l['prompts'] ) ) : ?>
				<div id="aior-questions" class="aior-grid">
					<div class="aior-card">
						<div class="aior-head">
							<div>
								<h2>Buyer questions AI was asked</h2>
								<p class="lead">Named in <?php echo (int) $l['promptsMentioned']; ?> of <?php echo (int) $l['promptCount']; ?> — the misses are where competitors win</p>
							</div>
							<a class="aior-btn sm" href="<?php echo esc_url( isset( $summary['links']['prompts'] ) ? $summary['links']['prompts'] : $summary['links']['dashboard'] ); ?>" target="_blank" rel="noopener">Manage questions ↗</a>
						</div>
						<?php
						$qs = array_values( (array) $l['prompts'] );
						usort(
							$qs,
							function ( $a, $b ) {
								return (int) $a['mentioned'] - (int) $b['mentioned'];
							}
						);
						$named_pc = $l['promptCount'] ? round( $l['promptsMentioned'] / $l['promptCount'] * 100 ) : 0;
						?>
						<div class="aior-split" aria-hidden="true"><span style="width:<?php echo esc_attr( (string) $named_pc ); ?>%"></span></div>
						<div class="aior-legend"><span><i style="background:#22c55e"></i>Named you · <?php echo (int) $l['promptsMentioned']; ?></span><span><i style="background:#fecaca"></i>Missed · <?php echo (int) ( $l['promptCount'] - $l['promptsMentioned'] ); ?></span></div>
						<div class="aior-prompts">
							<?php foreach ( $qs as $p ) : ?>
								<div class="aior-prompt<?php echo $p['mentioned'] ? '' : ' miss'; ?>">
									<span class="ic <?php echo $p['mentioned'] ? 'y' : 'n'; ?>"><?php echo $p['mentioned'] ? '✓' : '✕'; ?></span>
									<div class="q"><?php echo esc_html( $p['text'] ); ?>
										<?php if ( ! $p['mentioned'] && ! empty( $p['instead'] ) ) : ?>
											<div class="inst">AI named <?php echo esc_html( implode( ', ', $p['instead'] ) ); ?> instead</div>
										<?php endif; ?>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
			<?php endif; ?>
		<?php endif; ?>

		<?php if ( $ok ) : ?>
			<?php aiorank_aic_ready_card( $readiness, true ); ?>
		<?php endif; ?>
		<?php if ( ! $no_bots ) : ?>
		<div id="aior-visitors" class="aior-grid aior-2">
			<div class="aior-card">
				<div class="aior-head">
					<div>
						<h2>AI visitors</h2>
						<p class="lead">AI crawler requests per month, counted on this site<?php echo $local['since'] ? esc_html( ' since ' . date_i18n( 'M j, Y', strtotime( $local['since'] ) ) ) : ''; ?></p>
					</div>
					<?php if ( aiorank_aic_opt( 'ingest' ) && $ok ) : ?>
						<a class="aior-btn sm" href="<?php echo esc_url( $summary['links']['crawlers'] ); ?>" target="_blank" rel="noopener">Verified view ↗</a>
					<?php endif; ?>
				</div>
				<?php if ( ! $local['bots'] && ! $local['refs'] ) : ?>
					<div class="aior-empty"><b>No AI crawler visits counted yet</b>They're counted from now on — GPTBot, ClaudeBot and PerplexityBot usually show up within a few days. Pages served from a full-page cache aren't seen.</div>
				<?php else : ?>
					<?php
					$months = $local['months'];
					if ( $local['since'] ) {
						$since_m = substr( $local['since'], 0, 7 );
						$months  = array_filter(
							$months,
							function ( $k ) use ( $since_m ) {
								return $k >= $since_m;
							},
							ARRAY_FILTER_USE_KEY
						);
					}
					$maxm    = max( 1, max( array_map( function ( $v ) { return $v['bots']; }, $months ?: array( array( 'bots' => 0 ) ) ) ) );
					$month_n = array_sum( array_column( $local['bots'], 'month' ) );
					?>
					<div class="aior-chart" role="img" aria-label="AI crawler requests per month">
						<?php foreach ( $months as $m => $v ) : ?>
							<div class="aior-col" title="<?php echo esc_attr( date_i18n( 'F Y', strtotime( $m . '-01' ) ) . ': ' . number_format_i18n( (int) $v['bots'] ) ); ?>">
								<span class="v"><?php echo $v['bots'] ? esc_html( number_format_i18n( (int) $v['bots'] ) ) : ''; ?></span>
								<div class="stk"><div class="b<?php echo $v['bots'] ? '' : ' z'; ?>" style="height:<?php echo esc_attr( (string) max( 2, round( $v['bots'] / $maxm * 100 ) ) ); ?>%"></div></div>
								<span class="m"><?php echo esc_html( date_i18n( 'M', strtotime( $m . '-01' ) ) ); ?></span>
							</div>
						<?php endforeach; ?>
					</div>
					<div class="aior-mini3">
						<div><b><?php echo esc_html( number_format_i18n( (int) $local['week'] ) ); ?></b><span>Crawler requests · 7 days</span></div>
						<div><b><?php echo esc_html( number_format_i18n( (int) $month_n ) ); ?></b><span>Crawler requests · 30 days</span></div>
						<div><b><?php echo esc_html( number_format_i18n( (int) $local['refs'] ) ); ?></b><span>Visits from AI answers</span></div>
					</div>
					<?php if ( $month_n > 0 ) : ?>
						<div class="aior-row" style="margin-top:12px">
							<a class="aior-btn sm" href="<?php echo esc_url( aiorank_aic_share_url( $local ) ); ?>" target="_blank" rel="noopener">Share these numbers ↗</a>
							<span class="aior-muted">Makes an image for LinkedIn or X. Opens aiorank.io with the 30-day counts and your site's address.</span>
						</div>
					<?php endif; ?>
				<?php endif; ?>
			</div>

			<div class="aior-card">
				<h2>Most-read pages</h2>
				<p class="lead">Pages AI crawlers request most</p>
				<?php if ( $local['pages'] ) : ?>
					<?php $maxp = max( 1, max( $local['pages'] ) ); ?>
					<div class="aior-bars pg">
						<?php foreach ( $local['pages'] as $p => $n ) : ?>
							<div class="aior-bar"><code class="nm" title="<?php echo esc_attr( $p ); ?>"><?php echo esc_html( $p ); ?></code><span class="tr"><span class="fl" style="width:<?php echo esc_attr( (string) max( 3, round( $n / $maxp * 100 ) ) ); ?>%"></span></span><span class="pc"><b><?php echo esc_html( number_format_i18n( (int) $n ) ); ?></b></span></div>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<div class="aior-empty">No pages yet.</div>
				<?php endif; ?>
			</div>
		</div>
		<?php endif; ?>

		<?php if ( $local['bots'] ) : ?>
			<div class="aior-grid">
				<div class="aior-card">
					<h2>By AI crawler</h2>
					<p class="lead">Who's reading — training crawlers, AI search, and fetches made because someone asked an assistant</p>
					<?php $maxb = max( 1, max( array_column( $local['bots'], 'year' ) ) ); ?>
					<div class="aior-tblwrap">
						<table class="aior-tbl">
							<thead><tr><th>Crawler</th><th>Kind</th><th class="r">30 days</th><th class="r">12 months</th><th style="width:28%"></th></tr></thead>
							<tbody>
							<?php foreach ( $local['bots'] as $label => $n ) : ?>
								<tr><td><b><?php echo esc_html( $label ); ?></b></td><td><?php echo aiorank_aic_kind( isset( $cat[ $label ] ) ? $cat[ $label ] : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></td><td class="r"><?php echo esc_html( number_format_i18n( (int) $n['month'] ) ); ?></td><td class="r"><?php echo esc_html( number_format_i18n( (int) $n['year'] ) ); ?></td><td><span class="aior-bar" style="display:block"><span class="tr"><span class="fl" style="width:<?php echo esc_attr( (string) max( 2, round( $n['year'] / $maxb * 100 ) ) ); ?>%;background:linear-gradient(90deg,#b8902f,#d4a853)"></span></span></span></td></tr>
							<?php endforeach; ?>
							</tbody>
						</table>
					</div>
					<p class="aior-fine">
						<?php if ( aiorank_aic_opt( 'ingest' ) ) : ?>
							Also sent to your AIORank dashboard, where fake bots are filtered out using each AI company's published IP list.
						<?php else : ?>
							Kept in your site's own database for 12 months. AIORank's Growth plan adds verified history and which crawled pages AI actually cites.
						<?php endif; ?>
					</p>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( ! $no_visit ) : ?>
		<div id="aior-traffic" class="aior-grid aior-2">
			<div class="aior-card">
				<h2>How much of your traffic comes from AI?</h2>
				<p class="lead">Visits from ChatGPT, Perplexity, Gemini, Copilot and Claude answers · last 30 days · counted without cookies</p>
				<?php if ( aiorank_aic_opt( 'visits_off' ) ) : ?>
					<div class="aior-empty"><b>Visit counting is off</b>Turn it on under Advanced to see what share of your visits come from AI.</div>
				<?php elseif ( ! $visits || ! $visits['visits'] ) : ?>
					<div class="aior-empty"><b>Counting visits<?php echo $visits && $visits['since'] ? esc_html( ' since ' . date_i18n( 'M j, Y', strtotime( $visits['since'] ) ) ) : ' from now on'; ?></b>Numbers show here as people open your pages. Visits by logged-in editors aren't counted.</div>
				<?php else : ?>
					<?php
					$share      = $visits['ai'] / $visits['visits'] * 100;
					$full_prev  = $visits['since'] && $visits['since'] <= gmdate( 'Y-m-d', time() - 59 * DAY_IN_SECONDS );
					$prev_share = $full_prev && $visits['prev_visits'] ? $visits['prev_ai'] / $visits['prev_visits'] * 100 : null;
					?>
					<div class="aior-mini3">
						<div><b><?php echo esc_html( number_format_i18n( (int) $visits['visits'] ) ); ?></b><span>Visits · 30 days</span></div>
						<div><b><?php echo esc_html( number_format_i18n( (int) $visits['ai'] ) ); ?></b><span>From AI answers</span></div>
						<div><b><?php echo esc_html( number_format_i18n( $share, $share < 10 ? 1 : 0 ) ); ?>%</b><span>Share of visits from AI</span></div>
					</div>
					<p class="aior-fine">
						<?php if ( null !== $prev_share ) : ?>
							<span class="<?php echo $share >= $prev_share ? 'aior-up' : 'aior-down'; ?>"><?php echo $share >= $prev_share ? '▲' : '▼'; ?></span> <?php echo esc_html( number_format_i18n( $prev_share, $prev_share < 10 ? 1 : 0 ) ); ?>% in the 30 days before.
						<?php else : ?>
							Counting since <?php echo esc_html( date_i18n( 'M j, Y', strtotime( $visits['since'] ) ) ); ?> — the change against the previous 30 days shows once there's 60 days of data.
						<?php endif; ?>
					</p>
					<?php if ( $visits['sources'] ) : ?>
						<h3>Which AI sent them</h3>
						<?php $maxs = max( 1, max( $visits['sources'] ) ); ?>
						<div class="aior-bars">
							<?php foreach ( $visits['sources'] as $src => $n ) : ?>
								<div class="aior-bar you"><span class="nm"><?php echo esc_html( aiorank_aic_ai_label( $src ) ); ?></span><span class="tr"><span class="fl" style="width:<?php echo esc_attr( (string) max( 3, round( $n / $maxs * 100 ) ) ); ?>%"></span></span><span class="pc"><?php echo esc_html( number_format_i18n( (int) $n ) ); ?></span></div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				<?php endif; ?>
			</div>
			<div class="aior-card">
				<h2>Where AI visitors land</h2>
				<p class="lead">Pages people open from AI answers · 30 days</p>
				<?php if ( $visits && $visits['pages'] ) : ?>
					<?php $maxp = max( 1, max( array_column( $visits['pages'], 'ai' ) ) ); ?>
					<div class="aior-bars pg">
						<?php foreach ( $visits['pages'] as $p => $v ) : ?>
							<div class="aior-bar" title="<?php echo esc_attr( number_format_i18n( $v['ai'] ) . ' of ' . number_format_i18n( $v['n'] ) . ' visits to this page came from AI' ); ?>"><code class="nm"><?php echo esc_html( $p ); ?></code><span class="tr"><span class="fl" style="width:<?php echo esc_attr( (string) max( 3, round( $v['ai'] / $maxp * 100 ) ) ); ?>%"></span></span><span class="pc"><b><?php echo esc_html( number_format_i18n( (int) $v['ai'] ) ); ?></b></span></div>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<div class="aior-empty">No visits from AI answers in the last 30 days yet.</div>
				<?php endif; ?>
			</div>
		</div>
		<?php endif; ?>

		<?php if ( null !== $woo ) : ?>
			<div id="aior-revenue" class="aior-grid aior-2">
				<div class="aior-card">
					<h2>Revenue from AI</h2>
					<p class="lead">WooCommerce orders from people who came from ChatGPT, Perplexity, Gemini, Copilot or Claude · last 30 days, refunds taken off</p>
					<?php if ( ! $woo['seen'] ) : ?>
						<div class="aior-empty"><b>No orders in the last 60 days</b>Orders that come from AI answers will show here.</div>
					<?php else : ?>
						<?php if ( ! $woo['attributed'] ) : ?>
							<div class="aior-status warn" style="margin-bottom:12px"><span class="big">!</span><span>WooCommerce isn't recording where orders come from. Turn on <b>Order Attribution</b> in WooCommerce → Settings → Advanced → Features (WooCommerce 8.5 or later). Orders placed after that will show here.</span></div>
						<?php endif; ?>
						<?php $rev_share = $woo['revenue'] > 0 ? $woo['ai'] / $woo['revenue'] * 100 : 0; ?>
						<div class="aior-mini3">
							<div><b><?php echo esc_html( aiorank_aic_money( $woo['ai'] ) ); ?></b><span>Revenue from AI · 30 days</span></div>
							<div><b><?php echo esc_html( number_format_i18n( (int) $woo['ai_orders'] ) ); ?></b><span>Orders from AI</span></div>
							<div><b><?php echo esc_html( number_format_i18n( $rev_share, $rev_share < 10 ? 1 : 0 ) ); ?>%</b><span>Share of revenue</span></div>
						</div>
						<p class="aior-fine">
							<?php if ( $woo['prev_ai_orders'] || $woo['ai_orders'] ) : ?>
								<?php echo esc_html( aiorank_aic_money( $woo['prev_ai'] ) ); ?> from <?php echo esc_html( number_format_i18n( (int) $woo['prev_ai_orders'] ) ); ?> AI <?php echo 1 === (int) $woo['prev_ai_orders'] ? 'order' : 'orders'; ?> in the 30 days before.
							<?php endif; ?>
							<?php echo $woo['capped'] ? esc_html( 'Based on your latest 2,000 orders.' ) : ''; ?>
						</p>
						<?php if ( $woo['sources'] ) : ?>
							<h3>Which AI sent the buyers</h3>
							<?php $maxr = max( 0.01, max( array_column( $woo['sources'], 'revenue' ) ) ); ?>
							<div class="aior-bars money">
								<?php foreach ( $woo['sources'] as $src => $v ) : ?>
									<div class="aior-bar you" title="<?php echo esc_attr( number_format_i18n( (int) $v['orders'] ) . ' orders' ); ?>"><span class="nm"><?php echo esc_html( aiorank_aic_ai_label( $src ) ); ?></span><span class="tr"><span class="fl" style="width:<?php echo esc_attr( (string) max( 3, round( max( 0, $v['revenue'] ) / $maxr * 100 ) ) ); ?>%"></span></span><span class="pc"><?php echo esc_html( aiorank_aic_money( $v['revenue'] ) ); ?></span></div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					<?php endif; ?>
				</div>
				<div class="aior-card">
					<h2>What AI shoppers buy</h2>
					<p class="lead">Products in orders from AI answers · 30 days</p>
					<?php if ( $woo['products'] ) : ?>
						<ul class="aior-pages">
							<?php foreach ( $woo['products'] as $name => $qty ) : ?>
								<li><span><?php echo esc_html( $name ); ?></span><b><?php echo esc_html( number_format_i18n( (int) $qty ) ); ?></b></li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<div class="aior-empty">No orders from AI answers in the last 30 days yet.</div>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>

		<div class="aior-grid aior-2e">
			<div id="robots" class="aior-card">
				<h2>Can AI crawlers read your site?</h2>
				<p class="lead">Checked against your robots.txt</p>
				<?php if ( '0' === (string) get_option( 'blog_public' ) ) : ?>
					<div class="aior-status warn" style="margin-bottom:12px"><span class="big">!</span><span>Settings → Reading → "Discourage search engines" is on. WordPress then tells every crawler, AI ones included, not to read your site.</span></div>
				<?php endif; ?>
				<?php if ( ! $robots['ok'] ) : ?>
					<div class="aior-status warn"><span class="big">?</span><span>Couldn't read <?php echo esc_html( home_url( '/robots.txt' ) ); ?> (<?php echo $robots['status'] ? 'HTTP ' . (int) $robots['status'] : 'no answer'; ?>).</span></div>
				<?php else : ?>
					<?php if ( $blocked ) : ?>
						<div class="aior-status bad"><span class="big">✕</span><span><?php echo (int) count( $blocked ); ?> AI <?php echo 1 === count( $blocked ) ? 'crawler is' : 'crawlers are'; ?> blocked or limited — those assistants can't quote your pages.</span></div>
						<?php $is_file = aiorank_aic_robots_is_file(); ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="aiorank_aic_robots_fix" />
							<?php wp_nonce_field( 'aiorank_aic_robots_fix' ); ?>
							<div class="aior-tblwrap" style="margin-top:12px">
								<table class="aior-tbl">
									<thead><tr><?php if ( ! $is_file ) : ?><th style="width:28px"></th><?php endif; ?><th>Crawler</th><th>Status</th><th>Because of</th></tr></thead>
									<tbody>
									<?php foreach ( $blocked as $tok => $r ) : ?>
										<tr>
											<?php if ( ! $is_file ) : ?><td><input type="checkbox" name="bots[]" value="<?php echo esc_attr( $tok ); ?>" <?php checked( 'blocked' === $r['state'] ); ?> aria-label="<?php echo esc_attr( 'Allow ' . $tok ); ?>" /></td><?php endif; ?>
											<td><b><?php echo esc_html( $tok ); ?></b></td>
											<td><span class="aior-pill <?php echo 'blocked' === $r['state'] ? 'bad' : 'warn'; ?>"><?php echo 'blocked' === $r['state'] ? 'Blocked' : 'Partly'; ?></span></td>
											<td><code><?php echo esc_html( $r['line'] ); ?></code></td>
										</tr>
									<?php endforeach; ?>
									</tbody>
								</table>
							</div>
							<?php if ( $is_file ) : ?>
								<p class="aior-fine">Your robots.txt is a file in your site's root folder, so WordPress can't change it. Remove the lines above in your hosting file manager (or ask your host), or add <code>Allow: /</code> for each crawler.</p>
							<?php else : ?>
								<p class="aior-fine">Tick the crawlers to let in — BotTrail adds an <code>Allow</code> rule for each (WordPress admin stays off-limits). Undo any time; deactivating the plugin removes them too.<?php echo '0' === (string) get_option( 'blog_public' ) ? ' "Discourage search engines" is on — allowing a crawler lets it in anyway.' : ''; ?></p>
								<div class="aior-row"><button type="submit" name="allow" value="1" class="aior-btn gold sm">Allow selected crawlers</button></div>
							<?php endif; ?>
						</form>
					<?php else : ?>
						<div class="aior-status ok"><span class="big">✓</span><span><?php echo aiorank_aic_training_blocked() ? 'Your robots.txt lets every AI search and answer crawler in; AI training crawlers are blocked, as you chose' : 'Your robots.txt lets every AI crawler in'; ?> (<?php echo (int) $n_bots; ?> checked).</span></div>
					<?php endif; ?>
					<?php $allowed = aiorank_aic_allowed_bots(); ?>
					<?php if ( $allowed ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="aior-row">
							<input type="hidden" name="action" value="aiorank_aic_robots_fix" />
							<input type="hidden" name="undo" value="1" />
							<?php wp_nonce_field( 'aiorank_aic_robots_fix' ); ?>
							<span>Allowed by BotTrail: <b><?php echo esc_html( implode( ', ', $allowed ) ); ?></b></span>
							<button type="submit" name="undo_btn" value="1" class="aior-btn sm">Undo</button>
						</form>
					<?php endif; ?>
					<?php if ( ! empty( $robots['virtual'] ) ) : ?>
						<p class="aior-fine">Checked against the robots.txt WordPress builds — your site couldn't fetch its own address just now.</p>
					<?php endif; ?>
				<?php endif; ?>
				<?php $tblock = aiorank_aic_training_blocked(); ?>
				<div style="margin-top:14px;padding-top:14px;border-top:1px solid #f4f4f5">
					<b>AI training</b>
					<p class="aior-fine" style="margin-top:4px">Keep out the crawlers that collect content to train AI models (<?php echo esc_html( implode( ', ', aiorank_aic_training_tokens() ) ); ?>) while AI search and answer crawlers (OAI-SearchBot, ChatGPT-User, Claude-SearchBot, PerplexityBot and others) stay allowed, so assistants can still find, quote and link to your pages. The trade-off: new AI models learn less about you from their training data.</p>
					<?php if ( aiorank_aic_robots_is_file() ) : ?>
						<p class="aior-fine">Your robots.txt is a file in your site's root folder, so WordPress can't change it. To block AI training, add these lines to it:</p>
						<textarea class="aior-code" rows="4" readonly onclick="this.select()" aria-label="robots.txt lines that block AI training"><?php echo esc_textarea( 'User-agent: ' . implode( "\nUser-agent: ", aiorank_aic_training_tokens() ) . "\nDisallow: /" ); ?></textarea>
					<?php else : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="aior-row">
							<input type="hidden" name="action" value="aiorank_aic_training" />
							<?php wp_nonce_field( 'aiorank_aic_training' ); ?>
							<?php if ( $tblock ) : ?>
								<span class="aior-pill ok"><i></i>AI training blocked · AI search allowed</span>
								<button type="submit" name="allow_training" value="1" class="aior-btn sm">Allow AI training again</button>
							<?php else : ?>
								<input type="hidden" name="block_training" value="1" />
								<button type="submit" class="aior-btn sm">Block AI training, keep AI search</button>
							<?php endif; ?>
						</form>
					<?php endif; ?>
				</div>
				<?php $watch = aiorank_aic_watch_get(); ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:14px;padding-top:14px;border-top:1px solid #f4f4f5">
					<input type="hidden" name="action" value="aiorank_aic_watch_email" />
					<?php wp_nonce_field( 'aiorank_aic_watch_email' ); ?>
					<label class="aior-check"><input type="checkbox" name="email_alerts" value="1" <?php checked( ! empty( $watch['email'] ) ); ?> onchange="this.form.submit()" /> <span>Email <?php echo esc_html( get_option( 'admin_email' ) ); ?> if an AI crawler gets blocked <span class="aior-muted">— checked daily on this site</span></span></label>
					<noscript><button type="submit" name="save_watch" value="1" class="aior-btn sm">Save</button></noscript>
				</form>
				<?php $eng = aiorank_aic_engage_get(); ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:8px">
					<input type="hidden" name="action" value="aiorank_aic_digest" />
					<?php wp_nonce_field( 'aiorank_aic_digest' ); ?>
					<label class="aior-check"><input type="checkbox" name="digest" value="1" <?php checked( ! empty( $eng['digest'] ) ); ?> onchange="this.form.submit()" /> <span>Weekly email to <?php echo esc_html( get_option( 'admin_email' ) ); ?>: which AI crawlers read the site and visits from AI answers <span class="aior-muted">— sent by your own site</span></span></label>
					<noscript><button type="submit" name="save_digest" value="1" class="aior-btn sm">Save</button></noscript>
				</form>
			</div>

			<div id="llms" class="aior-card">
				<div class="aior-head">
					<div>
						<h2>llms.txt</h2>
						<p class="lead">Tells AI assistants what your site is and which pages matter (<a href="https://llmstxt.org" target="_blank" rel="noopener">llmstxt.org</a>)</p>
					</div>
					<span class="aior-pill <?php echo aiorank_aic_opt( 'llms_on' ) ? 'ok' : ''; ?>"><i></i><?php echo aiorank_aic_opt( 'llms_on' ) ? 'Live' : 'Not served'; ?></span>
				</div>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="aiorank_aic_llms" />
					<?php wp_nonce_field( 'aiorank_aic_llms' ); ?>
					<textarea name="llms" rows="12" aria-label="llms.txt"><?php echo esc_textarea( '' !== $llms ? $llms : aiorank_aic_build_llms() ); ?></textarea>
					<label class="aior-check" style="margin-top:10px"><input type="checkbox" name="llms_on" value="1" <?php checked( aiorank_aic_opt( 'llms_on' ) ); ?> /> <span>Serve it at <code><?php echo esc_html( home_url( '/llms.txt' ) ); ?></code></span></label>
					<label class="aior-check"><input type="checkbox" name="llms_auto" value="1" <?php checked( aiorank_aic_llms_auto() ); ?> /> <span>Keep it up to date: rebuild it whenever a page, post or product is published or updated <span class="aior-muted">— replaces edits made here</span></span></label>
					<label class="aior-check"><input type="checkbox" name="llms_full_on" value="1" <?php checked( aiorank_aic_opt( 'llms_full_on' ) ); ?> /> <span>Also serve <code><?php echo esc_html( home_url( '/llms-full.txt' ) ); ?></code> <span class="aior-muted">— the full text of your pages, for assistants that read a whole site</span></span></label>
					<div class="aior-row">
						<button type="submit" name="save" value="1" class="aior-btn gold sm">Save llms.txt</button>
						<button type="submit" name="regenerate" value="1" class="aior-btn sm">Rebuild from my pages</button>
					</div>
					<p class="aior-fine">If your host already has an llms.txt file in the site's root folder, that file wins.</p>
				</form>
				<?php $llms_hits = aiorank_aic_llms_hits_list(); ?>
				<?php if ( $llms_hits ) : ?>
					<p class="aior-fine"><b>Read by AI crawlers:</b>
						<?php
						$parts = array();
						foreach ( array_slice( $llms_hits, 0, 6, true ) as $label => $h ) {
							$parts[] = $label . ' ' . number_format_i18n( $h['n'] ) . '× (last ' . date_i18n( 'M j', $h['last'] ) . ')';
						}
						echo esc_html( implode( ' · ', $parts ) );
						?>
					</p>
				<?php elseif ( aiorank_aic_opt( 'llms_on' ) ) : ?>
					<p class="aior-fine">No AI crawler has fetched it yet. BotTrail lists each one that does here.</p>
				<?php endif; ?>
			</div>
		</div>

		<div class="aior-grid">
			<?php
			$log404 = get_option( 'aiorank_aic_404s', array() );
			$log404 = is_array( $log404 ) ? $log404 : array();
			uasort(
				$log404,
				function ( $a, $b ) {
					return $b['n'] - $a['n'];
				}
			);
			$redirs = get_option( 'aiorank_aic_redirects', array() );
			$redirs = is_array( $redirs ) ? $redirs : array();
			?>
			<?php if ( ! $no_404 ) : ?>
			<div id="aior-404" class="aior-card">
				<div class="aior-head">
					<div>
						<h2>Broken pages AI asks for</h2>
						<p class="lead">Addresses AI crawlers — and visitors sent by AI answers — requested on this site that don't exist. Often old URLs, sometimes ones an AI assistant made up. Send each to the page that answers it.</p>
					</div>
				</div>
				<?php if ( ! $log404 ) : ?>
					<div class="aior-empty"><b>No broken pages yet</b>When an AI crawler or a visitor from an AI answer hits a page that doesn't exist, it shows here.</div>
				<?php else : ?>
					<div class="aior-tblwrap"><table class="aior-tbl">
						<thead><tr><th>Address</th><th>Requests</th><th>Last seen</th><th>Send to</th><th></th></tr></thead>
						<tbody>
						<?php foreach ( array_slice( $log404, 0, 25, true ) as $p404 => $r404 ) : ?>
							<?php arsort( $r404['by'] ); ?>
							<tr>
								<td><code><?php echo esc_html( $p404 ); ?></code><div class="aior-muted"><?php echo esc_html( implode( ', ', array_slice( array_keys( $r404['by'] ), 0, 3 ) ) ); ?></div></td>
								<td><?php echo esc_html( number_format_i18n( (int) $r404['n'] ) ); ?></td>
								<td><?php echo esc_html( human_time_diff( (int) $r404['last'] ) ); ?> ago</td>
								<td colspan="2">
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="aior-row">
										<input type="hidden" name="action" value="aiorank_aic_redirect" />
										<input type="hidden" name="from" value="<?php echo esc_attr( $p404 ); ?>" />
										<?php wp_nonce_field( 'aiorank_aic_redirect' ); ?>
										<input type="text" name="to" value="<?php echo esc_attr( aiorank_aic_guess( $p404 ) ); ?>" placeholder="/page-that-answers-it/" style="min-width:180px" />
										<button type="submit" name="do" value="add" class="aior-btn sm">Redirect</button>
										<button type="submit" name="do" value="ignore" class="aior-btn link">Hide</button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table></div>
				<?php endif; ?>
				<?php if ( $redirs ) : ?>
					<h3 style="margin:18px 0 8px;font-size:13px">Redirects (301)</h3>
					<div class="aior-tblwrap"><table class="aior-tbl">
						<tbody>
						<?php foreach ( $redirs as $rfrom => $rto ) : ?>
							<tr>
								<td><code><?php echo esc_html( $rfrom ); ?></code> → <code><?php echo esc_html( $rto ); ?></code></td>
								<td style="text-align:right">
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<input type="hidden" name="action" value="aiorank_aic_redirect" />
										<input type="hidden" name="from" value="<?php echo esc_attr( $rfrom ); ?>" />
										<?php wp_nonce_field( 'aiorank_aic_redirect' ); ?>
										<button type="submit" name="do" value="delete" class="aior-btn link">Remove</button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table></div>
				<?php endif; ?>
			</div>
			<?php endif; ?>

			<?php $ix = aiorank_aic_ix_get(); ?>
			<div id="aior-indexnow" class="aior-card">
				<div class="aior-head">
					<div>
						<h2>Instant indexing</h2>
						<p class="lead">ChatGPT search and Microsoft Copilot answer from Bing's index. With this on, every post, page or product you publish or update is sent to Bing (and the other IndexNow engines) within minutes, instead of waiting for a crawl.</p>
					</div>
				</div>
				<?php if ( '' !== aiorank_aic_ix_other() ) : ?>
					<div class="aior-notice info"><?php echo esc_html( aiorank_aic_ix_other() ); ?>'s Instant Indexing is already on, so BotTrail doesn't send anything — one is enough.</div>
				<?php elseif ( aiorank_aic_ix_local() ) : ?>
					<div class="aior-notice info">This site's address isn't public, so search engines can't check it. Instant indexing works once the site is live.</div>
				<?php elseif ( '0' === (string) get_option( 'blog_public' ) ) : ?>
					<div class="aior-notice">"Discourage search engines" is on (Settings → Reading), so nothing is sent.</div>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="aiorank_aic_indexnow" />
					<?php wp_nonce_field( 'aiorank_aic_indexnow' ); ?>
					<label class="aior-check"><input type="checkbox" name="on" value="1" <?php checked( ! empty( $ix['on'] ) ); ?> onchange="this.form.submit()" /> <span>Send new and updated pages to IndexNow <span class="aior-muted">— sends only the page address; skips pages set to noindex</span></span></label>
					<noscript><button type="submit" name="do" value="save" class="aior-btn sm">Save</button></noscript>
					<?php if ( $ix['on'] ) : ?>
						<p style="margin:12px 0 0"><button type="submit" name="do" value="test" class="aior-btn sm">Send the homepage now</button> <span class="aior-muted">to check it works</span></p>
					<?php endif; ?>
				</form>
				<?php if ( $ix['log'] ) : ?>
					<div class="aior-tblwrap" style="margin-top:14px"><table class="aior-tbl">
						<thead><tr><th>When</th><th>Pages</th><th>Result</th></tr></thead>
						<tbody>
						<?php foreach ( $ix['log'] as $ixl ) : ?>
							<tr>
								<td><?php echo esc_html( human_time_diff( (int) $ixl['t'] ) ); ?> ago</td>
								<td><?php echo esc_html( 1 === (int) $ixl['n'] ? wp_parse_url( $ixl['url'], PHP_URL_PATH ) : number_format_i18n( (int) $ixl['n'] ) . ' pages' ); ?></td>
								<td><?php echo esc_html( aiorank_aic_ix_code_text( (int) $ixl['code'] ) ); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table></div>
				<?php endif; ?>
			</div>

		</div>

		<div id="aior-pages" class="aior-grid">
			<div class="aior-card">
				<div class="aior-head">
					<div>
						<h2>Which pages are ready for AI to quote?</h2>
						<p class="lead">Each published page against the editor's AI check (<?php echo (int) $ready['of']; ?> checks) · weakest first, then the ones AI reads most</p>
					</div>
					<a class="aior-btn sm" href="<?php echo esc_url( add_query_arg( 'recheck', 1, aiorank_aic_admin_url() ) . '#aior-pages' ); ?>">Check again</a>
				</div>
				<?php if ( ! $ready['rows'] ) : ?>
					<div class="aior-empty">No published posts or pages yet.</div>
				<?php else : ?>
					<?php
					$all_pages = ! empty( $_GET['pages'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view switch.
					$shown     = $all_pages ? $ready['rows'] : array_slice( $ready['rows'], 0, 20 );
					$types     = array( 'post' => 'Post', 'page' => 'Page', 'product' => 'Product' );
					?>
					<div class="aior-tblwrap">
						<table class="aior-tbl">
							<thead><tr><th>Page</th><th>AI checks</th><th>Missing</th><th class="r">AI crawler reads</th><th class="r">AI visits · 30 days</th></tr></thead>
							<tbody>
							<?php foreach ( $shown as $r ) : ?>
								<?php
								$col  = $r['pass'] >= $ready['of'] - 2 ? 'var(--ok)' : ( $r['pass'] >= $ready['of'] / 2 ? 'var(--g)' : 'var(--bad)' );
								$edit = get_edit_post_link( $r['id'] );
								?>
								<tr>
									<td><a href="<?php echo esc_url( $edit ? $edit : get_permalink( $r['id'] ) ); ?>"><b><?php echo esc_html( $r['title'] ); ?></b></a><div class="aior-muted" style="font-size:12px"><?php echo esc_html( ( isset( $types[ $r['type'] ] ) ? $types[ $r['type'] ] : $r['type'] ) . ' · ' . $r['path'] ); ?></div></td>
									<td style="white-space:nowrap"><span class="aior-meter"><span style="width:<?php echo esc_attr( (string) round( $r['pass'] / $ready['of'] * 100 ) ); ?>%;background:<?php echo esc_attr( $col ); ?>"></span></span><?php echo (int) $r['pass']; ?>/<?php echo (int) $ready['of']; ?></td>
									<td class="aior-miss"><?php echo $r['miss'] ? esc_html( implode( ', ', array_slice( $r['miss'], 0, 3 ) ) . ( count( $r['miss'] ) > 3 ? ' +' . ( count( $r['miss'] ) - 3 ) : '' ) ) : '<span class="aior-up">Nothing</span>'; ?></td>
									<td class="r"><?php echo esc_html( number_format_i18n( (int) $r['reads'] ) ); ?></td>
									<td class="r"><?php echo esc_html( number_format_i18n( (int) $r['ai'] ) ); ?></td>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
					</div>
					<p class="aior-fine">
						<?php if ( ! $all_pages && count( $ready['rows'] ) > 20 ) : ?>
							<a href="<?php echo esc_url( add_query_arg( 'pages', 'all', aiorank_aic_admin_url() ) . '#aior-pages' ); ?>">Show all <?php echo (int) count( $ready['rows'] ); ?> pages</a> ·
						<?php endif; ?>
						<?php echo $ready['total'] > 300 ? esc_html( 'Checks the 300 most recently updated of ' . number_format_i18n( (int) $ready['total'] ) . ' published. ' ) : ''; ?>
						Open a page in the editor to see each check with a tip — the "AI check" panel in the sidebar. A guide, not a guarantee.
					</p>
				<?php endif; ?>
			</div>
		</div>

		<?php aiorank_aic_wait_card( $wait ); ?>

		<details id="aior-settings" class="aior-card aior-adv" style="margin-top:16px">
			<summary>Advanced</summary>
			<form method="post" action="options.php">
				<?php settings_fields( 'aiorank_aic' ); ?>
				<div class="opt">
					<label for="aiorank_aic_token"><b>Connection key</b></label>
					<div>
						<input name="aiorank_aic[token]" id="aiorank_aic_token" type="password" autocomplete="off" placeholder="<?php echo $token ? esc_attr( 'Saved (…' . substr( $token, -4 ) . ') — leave blank to keep' ) : 'aior_…'; ?>" />
						<p class="aior-fine">Set automatically by "Connect". Or paste one from AIORank → Bot Monitor → Install.</p>
					</div>
				</div>
				<div class="opt">
					<b>Behind Cloudflare or a proxy</b>
					<div>
						<label class="aior-check"><input name="aiorank_aic[proxy]" type="checkbox" value="1" <?php checked( aiorank_aic_opt( 'proxy' ) ); ?> /> <span>Read the bot's IP from CF-Connecting-IP / X-Forwarded-For</span></label>
						<p class="aior-fine">Tick only if your site is behind Cloudflare or a load balancer — otherwise those headers can be faked.</p>
					</div>
				</div>
				<div class="opt">
					<b>Count visits</b>
					<div>
						<label class="aior-check"><input name="aiorank_aic[visits]" type="checkbox" value="1" <?php checked( ! aiorank_aic_opt( 'visits_off' ) ); ?> /> <span>Count page visits without cookies, to show what share comes from AI answers</span></label>
						<p class="aior-fine">Stores only the page, the day and which AI assistant sent the visit — no IP address, no cookie, nothing sent anywhere. Logged-in editors aren't counted. Adds one small background request per page view.</p>
					</div>
				</div>
				<div class="aior-row"><button type="submit" class="aior-btn gold sm">Save settings</button></div>
			</form>
			<?php if ( '' !== $token ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="aior-row">
					<input type="hidden" name="action" value="aiorank_aic_disconnect" />
					<?php wp_nonce_field( 'aiorank_aic_disconnect' ); ?>
					<button type="submit" class="aior-btn sm danger">Disconnect from AIORank</button>
				</form>
			<?php endif; ?>
		</details>
		<p class="aior-foot">BotTrail <?php echo esc_html( AIORANK_AIC_VERSION ); ?> · connects to AIORank · AI crawler list <?php echo esc_html( '2026-10-06' ); ?> · <a href="https://www.aiorank.io" target="_blank" rel="noopener">aiorank.io</a> · <a href="<?php echo esc_url( aiorank_aic_tip_url() ); ?>" target="_blank" rel="noopener">&#9749; Buy us a coffee</a></p>
	</div>
	<?php
}

// ---- Block editor: "AI check" panel (2.2.0) ----------------------------------
// Quick checks on the post being written (what helps AI assistants quote a
// page) + how often AI crawlers read it (this site's own counts), with a link
// to see in AIORank whether AI actually cites it. Runs in the browser on the
// editor's content; nothing is sent anywhere.
add_action( 'enqueue_block_editor_assets', 'aiorank_aic_editor_assets' );
function aiorank_aic_editor_assets() {
	if ( ! current_user_can( 'edit_posts' ) || aiorank_aic_locked() ) {
		return;
	}
	$post  = get_post();
	$link  = ( $post && 'publish' === $post->post_status ) ? get_permalink( $post ) : '';
	$reads = null;
	if ( $link ) {
		$path  = (string) wp_parse_url( $link, PHP_URL_PATH );
		$s     = get_option( AIORANK_AIC_STATS, array() );
		$reads = ( is_array( $s ) && isset( $s['pages'][ $path ] ) ) ? (int) $s['pages'][ $path ] : 0;
	}
	$connected = '' !== aiorank_aic_opt( 'token' );
	$cfg       = array(
		'host'       => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
		'published'  => '' !== $link,
		'reads'      => $reads,
		'connected'  => $connected,
		'citeUrl'    => $link ? AIORANK_AIC_BASE . '/dashboard/content-gaps?url=' . rawurlencode( $link ) : '',
		'connectUrl' => $connected ? '' : aiorank_aic_admin_url(),
		'stop'       => aiorank_aic_stopwords(),
		'label'      => 'BotTrail',
		'metaKey'    => AIORANK_AIC_Q_META,
	);
	wp_register_script( 'aiorank-aic-editor', false, array( 'wp-plugins', 'wp-element', 'wp-data', 'wp-edit-post', 'wp-editor', 'wp-components' ), AIORANK_AIC_VERSION, true );
	wp_enqueue_script( 'aiorank-aic-editor' );
	wp_add_inline_script( 'aiorank-aic-editor', 'window.aiorankAic = ' . wp_json_encode( $cfg ) . ';' . aiorank_aic_editor_js() );
}
function aiorank_aic_editor_js() {
	return <<<'AIORANKJS'
(function (wp, cfg) {
	if (!wp || !wp.plugins || !wp.element || !wp.data) { return; }
	var Panel = (wp.editor && wp.editor.PluginDocumentSettingPanel) || (wp.editPost && wp.editPost.PluginDocumentSettingPanel);
	if (!Panel) { return; }
	var el = wp.element.createElement;
	var Q = /^(what|how|why|when|where|which|who|can|is|are|does|do|should|will)\b/i;
	function words(t) { return (t || '').trim().split(/\s+/).filter(Boolean).length; }
	// Twin of aiorank_aic_tokens / aiorank_aic_terms / aiorank_aic_cover (PHP).
	var STOP = {}; (cfg.stop || []).forEach(function (w) { STOP[w] = 1; });
	function tokens(t) {
		var d = new DOMParser().parseFromString(String(t || ''), 'text/html').body || {};
		return ((d.textContent || '').toLowerCase().match(/[\p{L}\p{N}]+/gu) || []).map(function (w) { return w.length > 3 ? w.replace(/s$/, '') : w; });
	}
	function terms(q) { var seen = {}; return tokens(q).filter(function (w) { if (STOP[w] || seen[w]) { return false; } seen[w] = 1; return true; }); }
	function cover(ts, text) { if (!ts.length) { return 0; } var have = {}; tokens(text).forEach(function (w) { have[w] = 1; }); return ts.filter(function (t) { return have[t]; }).length / ts.length; }
	function qchecks(question, title, slug, html) {
		var ts = terms(question);
		if (!ts.length) { return []; }
		var doc = new DOMParser().parseFromString(html || '', 'text/html');
		var first = Array.prototype.filter.call(doc.querySelectorAll('p'), function (p) { return words(p.textContent) > 0; })[0];
		var head = 0;
		Array.prototype.forEach.call(doc.querySelectorAll('h2, h3, h4'), function (h) { head = Math.max(head, cover(ts, h.textContent)); });
		var sl = String(slug || ''); try { sl = decodeURIComponent(sl); } catch (e) {}
		return [
			{ ok: cover(ts, title) >= 0.6, label: 'Question is in the title', tip: 'Use the question\'s main words in the title.' },
			{ ok: head >= 0.6, label: 'Question is a subheading', tip: 'Add the question (or close to it) as an H2 or H3.' },
			{ ok: cover(ts, first ? first.innerHTML : '') >= 0.5, label: 'Answered in the opening', tip: 'Answer the question in the first paragraph, using its words.' },
			{ ok: cover(ts, sl.replace(/-/g, ' ')) >= 0.5, label: 'Question words in the URL', tip: 'Use the question\'s main words in the page address (slug).' }
		];
	}
	function run(html) {
		var doc = new DOMParser().parseFromString(html || '', 'text/html');
		var text = doc.body ? doc.body.textContent : '';
		var paras = Array.prototype.filter.call(doc.querySelectorAll('p'), function (p) { return words(p.textContent) > 0; });
		var heads = Array.prototype.map.call(doc.querySelectorAll('h2, h3, h4'), function (h) { return (h.textContent || '').trim(); });
		var qHeads = heads.filter(function (h) { return /\?$/.test(h) || Q.test(h); });
		var imgs = doc.querySelectorAll('img');
		var noAlt = Array.prototype.filter.call(imgs, function (i) { return !(i.getAttribute('alt') || '').trim(); }).length;
		var ext = Array.prototype.filter.call(doc.querySelectorAll('a[href]'), function (a) {
			try { var u = new URL(a.getAttribute('href'), 'https://' + cfg.host); return /^https?:$/.test(u.protocol) && u.hostname.replace(/^www\./, '') !== String(cfg.host).replace(/^www\./, ''); } catch (e) { return false; }
		}).length;
		var first = paras.length ? words(paras[0].textContent) : 0;
		var faq = heads.some(function (h) { return /faq|frequently asked/i.test(h); }) || doc.querySelectorAll('details').length >= 2 || qHeads.length >= 3 || /<!-- wp:(aiorank-aic\/faq|rank-math\/faq-block|yoast\/faq-block)\b/.test(html || '');
		var n = words(text);
		return [
			{ ok: first >= 15 && first <= 80, label: 'Opens with a direct answer', tip: 'Start with 1–3 sentences (15–80 words) that answer the post\'s main question. AI assistants often quote the opening.' },
			{ ok: n >= 300, label: 'Long enough to be useful (' + n + ' words)', tip: 'Posts under 300 words rarely have enough for AI to quote.' },
			{ ok: heads.length >= 2, label: 'Organised with subheadings', tip: 'Break the post into sections with H2/H3 headings.' },
			{ ok: qHeads.length >= 1, label: 'Uses the questions people ask', tip: 'Phrase some subheadings as the questions your customers ask AI.' },
			{ ok: doc.querySelectorAll('ul, ol, table').length >= 1, label: 'Has a list or table', tip: 'Steps, comparisons and specs in a list or table are easier for AI to quote.' },
			{ ok: faq, label: 'Has an FAQ section', tip: 'Add a short FAQ — question headings with direct answers.' },
			{ ok: ext >= 1, label: 'Cites sources', tip: 'Link to the sources behind facts and numbers.' },
			{ ok: noAlt === 0, label: imgs.length ? 'Images have alt text' : 'Images have alt text (no images)', tip: noAlt + ' image(s) have no alt text — describe them.' }
		];
	}
	function AiCheck() {
		var st = wp.data.useSelect(function (select) {
			var ed = select('core/editor');
			return { html: ed.getEditedPostContent(), title: ed.getEditedPostAttribute('title'), meta: ed.getEditedPostAttribute('meta') || {}, slug: ed.getEditedPostSlug ? ed.getEditedPostSlug() : ed.getEditedPostAttribute('slug') };
		}, []);
		var editPost = wp.data.useDispatch('core/editor').editPost;
		var question = st.meta[cfg.metaKey] || '';
		var html = st.html;
		var checks = run(html).concat(qchecks(question, st.title, st.slug, html));
		var passed = checks.filter(function (c) { return c.ok; }).length;
		var items = checks.map(function (c, i) {
			return el('li', { key: i, style: { margin: '0 0 6px', listStyle: 'none' } },
				el('span', { style: { color: c.ok ? '#008a20' : '#b32d2e', fontWeight: 600, marginRight: 6 } }, c.ok ? '✓' : '✗'),
				c.label,
				c.ok ? null : el('div', { style: { color: '#757575', fontSize: '12px', margin: '2px 0 0 18px' } }, c.tip));
		});
		var reads = cfg.published && cfg.reads !== null
			? el('p', { style: { margin: '10px 0 0' } }, 'AI crawlers have read this page ', el('strong', null, String(cfg.reads)), ' time' + (cfg.reads === 1 ? '' : 's') + ' since ' + (cfg.label || 'AIORank') + ' started counting.')
			: el('p', { style: { margin: '10px 0 0', color: '#757575' } }, 'Publish to start counting AI crawler visits to this page.');
		var link = cfg.connected
			? (cfg.citeUrl ? el('a', { href: cfg.citeUrl, target: '_blank', rel: 'noopener' }, 'See whether AI cites this post →') : null)
			: el('a', { href: cfg.connectUrl }, 'Is ChatGPT citing this post? Check free with AIORank →');
		var score = Math.round(passed / checks.length * 100);
		var field = wp.components && wp.components.TextControl ? el(wp.components.TextControl, {
			label: 'Question buyers ask AI',
			value: question,
			placeholder: 'e.g. best project tool for small teams',
			help: question ? null : 'Type the question this page should answer in ChatGPT — four more checks appear.',
			onChange: function (v) { var m = {}; m[cfg.metaKey] = v; editPost({ meta: m }); }
		}) : null;
		return el(Panel, { name: 'aiorank-ai-check', title: 'AI score: ' + score + '/100', className: 'aiorank-ai-check' },
			field,
			el('p', { style: { margin: '0 0 8px', color: '#757575', fontSize: '12px' } }, passed + ' of ' + checks.length + ' checks for what helps AI assistants quote a page — a guide, not a guarantee.'),
			el('ul', { style: { margin: 0, padding: 0 } }, items),
			reads,
			link ? el('p', { style: { margin: '8px 0 0' } }, link) : null);
	}
	wp.plugins.registerPlugin('aiorank-ai-check', { render: AiCheck, icon: 'chart-area' });
})(window.wp, window.aiorankAic || {});
AIORANKJS;
}

// ---- Dashboard widget ---------------------------------------------------------
add_action( 'wp_dashboard_setup', 'aiorank_aic_widget_setup' );
function aiorank_aic_widget_setup() {
	if ( current_user_can( 'manage_options' ) ) {
		wp_add_dashboard_widget( 'aiorank_aic_widget', 'BotTrail — AI visibility', 'aiorank_aic_widget' );
	}
}
function aiorank_aic_widget() {
	if ( aiorank_aic_locked() ) {
		echo '<div class="aior-w"><p>See which AI crawlers read your site and whether AI recommends you.</p><p><a class="aior-btn gold" href="' . esc_url( aiorank_aic_admin_url() ) . '">Get started — free</a></p></div>';
		return;
	}
	$local   = aiorank_aic_local_totals();
	$summary = '' !== aiorank_aic_opt( 'token' ) ? aiorank_aic_summary() : null;
	$l       = is_array( $summary ) && ! empty( $summary['latest'] ) ? $summary['latest'] : null;
	$top     = $local['bots'] ? array_keys( $local['bots'] ) : array(); // array_key_first needs PHP 7.3
	$change  = is_array( $summary ) && isset( $summary['change'] ) ? $summary['change'] : null;
	echo '<div class="aior-w">';
	if ( $l ) {
		echo '<div class="top">';
		aiorank_aic_ring( $l['score'], 'score' );
		echo '<div><div style="font-weight:650;font-size:14px">' . esc_html( $summary['brand'] ) . '</div>';
		echo '<div style="color:#71717a">' . esc_html( (string) $l['band'] );
		if ( null !== $change && 0 !== (int) $change ) {
			echo ' · <span class="' . ( $change > 0 ? 'aior-up' : 'aior-down' ) . '">' . esc_html( ( $change > 0 ? '+' : '' ) . (int) $change ) . ' pts</span>';
		}
		echo '</div>';
		if ( ! empty( $l['rival'] ) ) {
			echo '<div style="margin-top:6px">AI often recommends <b>' . esc_html( $l['rival']['name'] ) . '</b> instead.</div>';
		}
		echo '</div></div>';
		if ( ! empty( $l['engines'] ) ) {
			echo '<div class="aior-chips">';
			foreach ( (array) $l['engines'] as $e ) {
				echo '<span class="aior-chip ' . ( $e['mentioned'] ? 'y' : 'n' ) . '">' . ( $e['mentioned'] ? '✓ ' : '– ' ) . esc_html( $e['name'] ) . '</span>';
			}
			echo '</div>';
		}
		if ( ! empty( $summary['trend'] ) ) {
			echo aiorank_aic_trend( $summary['trend'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
		}
	} else {
		// Last readiness worked out on the plugin screen (the widget doesn't fetch robots.txt itself).
		$rs = get_transient( 'aiorank_aic_ready_score' );
		if ( is_array( $rs ) && null !== $rs['score'] ) {
			echo '<div class="top">';
			aiorank_aic_ring( $rs['score'], 'AI ready' );
			echo '<div><div style="font-weight:650;font-size:14px">AI readiness</div><div style="color:#71717a">' . esc_html( $rs['todo'] ? $rs['todo'] . ' ' . ( 1 === $rs['todo'] ? 'thing' : 'things' ) . ' to fix' : 'Ready for AI' ) . '</div><div style="margin-top:6px"><a href="' . esc_url( aiorank_aic_admin_url() . '#aior-ready' ) . '">See what to fix →</a></div></div></div>';
		}
	}
	echo '<div class="stats">';
	echo '<div class="stat"><b>' . esc_html( number_format_i18n( (int) $local['week'] ) ) . '</b><span>AI crawler visits · 7 days' . ( $top ? esc_html( ' · mostly ' . $top[0] ) : '' ) . '</span></div>';
	echo '<div class="stat"><b>' . ( $l && $l['promptCount'] ? (int) $l['promptsMentioned'] . ' / ' . (int) $l['promptCount'] : esc_html( number_format_i18n( (int) $local['refs'] ) ) ) . '</b><span>' . ( $l && $l['promptCount'] ? 'buyer questions name you' : 'visits from AI answers' ) . '</span></div>';
	$woo = get_transient( 'aiorank_aic_woo' );
	if ( is_array( $woo ) && $woo['ai_orders'] ) {
		echo '<div class="stat" style="grid-column:1/-1"><b>' . esc_html( aiorank_aic_money( $woo['ai'] ) ) . '</b><span>revenue from AI answers · 30 days (' . esc_html( number_format_i18n( (int) $woo['ai_orders'] ) ) . ' ' . ( 1 === (int) $woo['ai_orders'] ? 'order' : 'orders' ) . ')</span></div>';
	}
	echo '</div>';
	if ( ! $l && '' === aiorank_aic_opt( 'token' ) ) {
		echo '<p style="margin:0 0 8px">Is ChatGPT recommending you? <a href="' . esc_url( aiorank_aic_connect_url( 'dashboard-widget' ) ) . '">Check free →</a></p>';
	}
	echo '<div class="lnk"><a href="' . esc_url( aiorank_aic_admin_url() ) . '">Open BotTrail</a>';
	if ( $l ) {
		echo '<a href="' . esc_url( $summary['links']['actions'] ) . '" target="_blank" rel="noopener">See what to fix ↗</a>';
	}
	echo '</div></div>';
}
