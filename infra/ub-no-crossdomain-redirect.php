<?php
/**
 * Plugin Name: United Beats — No Cross-Domain Forwards
 * Description: A United Beats domain must serve its own site — never forward
 *              visitors to another United Beats domain (e.g. unitedbeats.site
 *              or unitedbeats.net must NOT 301 to unitedbeats.org). Same-domain
 *              redirects (www<->apex, https upgrades, slug canonicalization)
 *              are left untouched. Deployed per owner directive 2026-12-01.
 * Revert: delete this file (wp-content/mu-plugins/ub-no-crossdomain-redirect.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Refuse any redirect_canonical target that lands on a different United Beats
 * domain than the one the visitor is already on. www/apex of the same domain
 * still canonicalize normally.
 */
add_filter(
	'redirect_canonical',
	function ( $redirect_url ) {
		if ( empty( $redirect_url ) ) {
			return $redirect_url;
		}
		$to = parse_url( $redirect_url, PHP_URL_HOST );
		$from = isset( $_SERVER['HTTP_HOST'] ) ? $_SERVER['HTTP_HOST'] : '';
		if ( ! $to || ! $from ) {
			return $redirect_url;
		}
		$norm = static function ( $host ) {
			$host = strtolower( (string) $host );
			// strip port if present
			$host = preg_replace( '/:\d+$/', '', $host );
			return preg_replace( '/^www\./', '', $host );
		};
		if ( $norm( $to ) !== $norm( $from ) ) {
			// Cross-domain forward — refuse it; serve content on this host.
			return false;
		}
		return $redirect_url;
	},
	999
);
