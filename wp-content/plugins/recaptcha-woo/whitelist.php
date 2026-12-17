<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whitelist + IP helpers (mirrors the Simple Cloudflare Turnstile plugin).
 *
 * Allows skipping the reCAPTCHA check for logged in users, specific IP
 * addresses, or specific User-Agent substrings.
 */

/**
 * Determine whether the current request is whitelisted.
 *
 * @return bool
 */
function rcfwc_whitelisted() {
	// Never whitelist the plugin's settings page (so the admin test always runs).
	if ( rcfwc_is_settings_page() ) {
		return false;
	}

	$whitelisted = apply_filters( 'rcfwc_whitelisted', false );

	// Logged in users, but never on the login, registration and lost password checks: the login cookie belongs
	// to whoever sends the request, so any account (such as a customer's) could otherwise guess other users'
	// passwords, create accounts or send reset emails without a reCAPTCHA.
	if ( get_option( 'rcfwc_whitelist_users' ) && is_user_logged_in() && ! rcfwc_is_account_check() ) {
		$whitelisted = true;
	}

	// IP address whitelist.
	if ( get_option( 'rcfwc_whitelist_ips' ) ) {
		$whitelist     = get_option( 'rcfwc_whitelist_ips' );
		$whitelist_ips = explode( "\n", str_replace( "\r", "", $whitelist ) );
		$current_ip    = rcfwc_get_ip();
		foreach ( $whitelist_ips as $whitelist_ip ) {
			$whitelist_ip = sanitize_text_field( trim( $whitelist_ip ) );
			if ( ! filter_var( $whitelist_ip, FILTER_VALIDATE_IP ) ) {
				continue;
			}
			if ( $current_ip && $current_ip === $whitelist_ip ) {
				$whitelisted = true;
				break;
			}
		}
	}

	// User-Agent whitelist.
	if ( get_option( 'rcfwc_whitelist_agents' ) ) {
		$whitelist        = get_option( 'rcfwc_whitelist_agents' );
		$whitelist_agents = explode( "\n", str_replace( "\r", "", $whitelist ) );

		$current_agent = '';
		if ( isset( $_SERVER['HTTP_USER_AGENT'] ) ) {
			$current_agent = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );
		}

		foreach ( $whitelist_agents as $whitelist_agent ) {
			$whitelist_agent = sanitize_text_field( trim( $whitelist_agent ) );
			if ( $current_agent && $whitelist_agent && strpos( $current_agent, $whitelist_agent ) !== false ) {
				$whitelisted = true;
				break;
			}
		}
	}

	return $whitelisted;
}

/**
 * Whether a login, registration or lost password check is running.
 *
 * @return bool
 */
function rcfwc_is_account_check() {
	foreach ( array( 'authenticate', 'registration_errors', 'lostpassword_post', 'woocommerce_register_post' ) as $hook ) {
		if ( doing_filter( $hook ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Get the visitor IP address.
 *
 * Forwarded headers are written by whoever sends the request, so they are only read when the
 * request arrives from a proxy that is trusted to set them. Otherwise REMOTE_ADDR is used.
 * - Proxies listed with the `rcfwc_trusted_proxies` filter (IPs or CIDR ranges): X-Forwarded-For.
 * - Cloudflare, when the "behind Cloudflare" setting is on: CF-Connecting-IP.
 *
 * @return string|false
 */
function rcfwc_get_ip() {
	$valid = function ( $ip ) {
		$ip = trim( (string) $ip );
		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : false;
	};

	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? $valid( sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) ) : false;
	if ( ! $ip ) {
		return false;
	}

	// Behind a trusted proxy: the right-most X-Forwarded-For address that is not a trusted proxy itself.
	// Anything further left was supplied by the client.
	/**
	 * Filters the proxies (IPs or CIDR ranges) that are trusted to set X-Forwarded-For.
	 *
	 * @since 1.5.1
	 *
	 * @param string[] $proxies Trusted proxies. Default none.
	 */
	$proxies = (array) apply_filters( 'rcfwc_trusted_proxies', array() );
	if ( $proxies && ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) && rcfwc_ip_in_ranges( $ip, $proxies ) ) {
		foreach ( array_reverse( explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) ) ) as $hop ) {
			$hop = $valid( $hop );
			if ( ! $hop ) {
				break;
			}
			$ip = $hop;
			if ( ! rcfwc_ip_in_ranges( $ip, $proxies ) ) {
				break;
			}
		}
	}

	// Site behind Cloudflare (opt-in): a connection from Cloudflare carries the visitor IP in CF-Connecting-IP.
	// Not automatic, because Cloudflare's ranges are shared: a Worker calling a site that is not behind
	// Cloudflare connects from them too, and can set this header itself.
	if ( get_option( 'rcfwc_cloudflare' ) && ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) && rcfwc_ip_in_ranges( $ip, rcfwc_cloudflare_ranges() ) ) {
		$cf_ip = $valid( sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) );
		if ( $cf_ip ) {
			$ip = $cf_ip;
		}
	}

	return $ip;
}

/**
 * Whether an IP address is one of, or inside one of, the given IPs / CIDR ranges (IPv4 and IPv6).
 *
 * @param string   $ip     IP address to look for.
 * @param string[] $ranges IPs and/or CIDR ranges.
 * @return bool
 */
function rcfwc_ip_in_ranges( $ip, $ranges ) {
	$ip = filter_var( $ip, FILTER_VALIDATE_IP ) ? inet_pton( $ip ) : false;
	if ( false === $ip ) {
		return false;
	}
	foreach ( $ranges as $range ) {
		$parts = explode( '/', trim( (string) $range ), 2 );
		$net   = filter_var( $parts[0], FILTER_VALIDATE_IP ) ? inet_pton( $parts[0] ) : false;
		if ( false === $net || strlen( $net ) !== strlen( $ip ) ) {
			continue;
		}
		$bits = strlen( $net ) * 8;
		if ( isset( $parts[1] ) ) {
			if ( ! ctype_digit( $parts[1] ) || (int) $parts[1] > $bits ) {
				continue;
			}
			$bits = (int) $parts[1];
		}
		$bytes = (int) ( $bits / 8 );
		$mask  = ( $bits % 8 ) ? ( 0xFF << ( 8 - $bits % 8 ) ) & 0xFF : 0;
		if ( 0 === strncmp( $ip, $net, $bytes ) && ( ! $mask || ( ord( $ip[ $bytes ] ) & $mask ) === ( ord( $net[ $bytes ] ) & $mask ) ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Cloudflare's published proxy ranges (https://www.cloudflare.com/ips/).
 *
 * @return array
 */
function rcfwc_cloudflare_ranges() {
	$ranges = array(
		'173.245.48.0/20',
		'103.21.244.0/22',
		'103.22.200.0/22',
		'103.31.4.0/22',
		'141.101.64.0/18',
		'108.162.192.0/18',
		'190.93.240.0/20',
		'188.114.96.0/20',
		'197.234.240.0/22',
		'198.41.128.0/17',
		'162.158.0.0/15',
		'104.16.0.0/13',
		'104.24.0.0/14',
		'172.64.0.0/13',
		'131.0.72.0/22',
		'2400:cb00::/32',
		'2606:4700::/32',
		'2803:f800::/32',
		'2405:b500::/32',
		'2405:8100::/32',
		'2a06:98c0::/29',
		'2c0f:f248::/32',
	);
	/**
	 * Filters the IP ranges that requests from Cloudflare arrive from.
	 *
	 * @since 1.5.1
	 *
	 * @param string[] $ranges Cloudflare CIDR ranges.
	 */
	return (array) apply_filters( 'rcfwc_cloudflare_ranges', $ranges );
}
