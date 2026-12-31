<?php
/**
 * Demo import failure reports.
 *
 * Builds a small, scrubbed report about a failed import and sends it to the
 * ThemeGrill API, but only when the site owner has opted in to usage data or
 * clicks "Send error report" on the failure screen.
 *
 * @package ThemeGrill\Demo\Importer
 */

namespace ThemeGrill\Demo\Importer\Services;

use ThemeGrill\Demo\Importer\Admin;
use ThemeGrill\Demo\Importer\Logger;

defined( 'ABSPATH' ) || exit;

class ErrorReportService {

	const ENDPOINT = 'https://api.themegrill.com/tracking/import-error';

	const STEPS = array(
		'install-plugins',
		'import-content',
		'import-content-posts',
		'import-media',
		'import-customizer',
		'import-widgets',
		'complete',
		'unknown',
	);

	const MAX_LOG_LINES = 30;

	/**
	 * Whether the site owner opted in to usage data.
	 *
	 * @return bool
	 */
	public static function has_contribution_consent() {
		return 'yes' === get_option( 'tdi_allow_contribution', 'no' );
	}

	/**
	 * Build the report exactly as it would be sent.
	 *
	 * @param array  $failure {demo, builder, step, code, message, http_status, plugin_failures}.
	 * @param string $trigger 'auto' (opted in) or 'user' (button).
	 * @return array
	 */
	public static function build( array $failure, $trigger = 'auto' ) {
		global $wp_version;

		$template = get_template();
		$theme    = wp_get_theme( $template );
		$step     = in_array( $failure['step'] ?? '', self::STEPS, true ) ? $failure['step'] : 'unknown';

		$plugin_failures = array();
		foreach ( array_slice( (array) ( $failure['plugin_failures'] ?? array() ), 0, 20 ) as $item ) {
			if ( ! is_array( $item ) || empty( $item['slug'] ) ) {
				continue;
			}
			$plugin_failures[] = array(
				'slug'    => sanitize_key( $item['slug'] ),
				'message' => self::scrub( (string) ( $item['message'] ?? '' ), 500 ),
			);
		}

		$report = array(
			'slug'            => 'themegrill-demo-importer',
			'version'         => defined( 'TGDM_VERSION' ) ? TGDM_VERSION : '',
			'wp_version'      => $wp_version,
			'locale'          => get_locale(),
			'site_hash'       => hash( 'sha256', untrailingslashit( home_url() ) ),
			'theme'           => array(
				'slug'    => Admin::normalize_theme_slug( $template ),
				'version' => (string) $theme->get( 'Version' ),
			),
			'demo'            => sanitize_title( (string) ( $failure['demo'] ?? '' ) ),
			'builder'         => sanitize_key( (string) ( $failure['builder'] ?? '' ) ),
			'step'            => $step,
			'error'           => array(
				'code'    => sanitize_key( (string) ( $failure['code'] ?? '' ) ),
				'message' => self::scrub( (string) ( $failure['message'] ?? '' ), 2000 ),
			),
			'plugin_failures' => $plugin_failures,
			'environment'     => array(
				'php_version'         => PHP_VERSION,
				'memory_limit'        => (string) ini_get( 'memory_limit' ),
				'max_execution_time'  => (string) ini_get( 'max_execution_time' ),
				'upload_max_filesize' => (string) ini_get( 'upload_max_filesize' ),
				'post_max_size'       => (string) ini_get( 'post_max_size' ),
				'server_software'     => isset( $_SERVER['SERVER_SOFTWARE'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ), 0, 100 ) : '',
				'is_multisite'        => is_multisite(),
			),
			'active_plugins'  => array_values( array_slice( (array) get_option( 'active_plugins', array() ), 0, 100 ) ),
			'log'             => self::log_lines(),
			'trigger'         => 'user' === $trigger ? 'user' : 'auto',
		);

		if ( ! empty( $failure['http_status'] ) ) {
			$report['error']['http_status'] = (int) $failure['http_status'];
		}

		if ( '' === $report['error']['message'] ) {
			$report['error']['message'] = 'Unknown error';
		}

		return $report;
	}

	/**
	 * Send a report. Same site, demo and step is sent at most once a day.
	 *
	 * @param array $report From build().
	 * @return array {sent: bool, reason?: string}
	 */
	public static function send( array $report ) {
		$key = 'tdi_import_error_sent_' . md5( $report['demo'] . '|' . $report['step'] );

		if ( get_transient( $key ) ) {
			return array(
				'sent'   => false,
				'reason' => 'duplicate',
			);
		}

		$response = wp_remote_post(
			apply_filters( 'themegrill_demo_importer_error_report_endpoint', self::ENDPOINT ),
			array(
				'timeout'    => 5,
				// Default user agent includes the site URL; the report must not.
				'user-agent' => 'ThemeGrillSDK',
				'headers'    => array(
					'Content-Type' => 'application/json',
					'User-Agent'   => 'ThemeGrillSDK',
				),
				'body'       => wp_json_encode( $report ),
			)
		);

		$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );

		if ( $code < 200 || $code >= 300 ) {
			return array(
				'sent'   => false,
				'reason' => 'request_failed',
			);
		}

		set_transient( $key, 1, DAY_IN_SECONDS );

		return array( 'sent' => true );
	}

	/**
	 * Remove site-identifying details from a message: paths, site URLs, emails and IP addresses.
	 *
	 * @param string $text Text.
	 * @param int    $max  Max length.
	 * @return string
	 */
	public static function scrub( $text, $max ) {
		$text = wp_strip_all_tags( $text );

		$replace = array(
			ABSPATH                       => '[path]/',
			untrailingslashit( ABSPATH ) => '[path]',
			WP_CONTENT_DIR                => '[path]/wp-content',
		);
		foreach ( array( home_url(), site_url() ) as $url ) {
			$host = wp_parse_url( $url, PHP_URL_HOST );
			if ( $host ) {
				$replace[ untrailingslashit( preg_replace( '#^https?://#', '', $url ) ) ] = '[site]';
				$replace[ $host ] = '[site]';
			}
		}
		// Longest first so a full path wins over its prefix.
		uksort(
			$replace,
			function ( $a, $b ) {
				return strlen( $b ) - strlen( $a );
			}
		);
		$text = str_ireplace( array_keys( $replace ), array_values( $replace ), $text );

		$text = preg_replace( '#https?://\[site\]#i', '[site]', $text );
		$text = preg_replace( '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[email]', $text );
		$text = preg_replace( '/\b(?:\d{1,3}\.){3}\d{1,3}\b/', '[ip]', $text );
		$text = preg_replace( '#(?:/(?:home|var|srv|Users|usr|opt|tmp)/)[^\s:\'"]+#', '[path]', $text );
		$text = preg_replace( '/\s+/', ' ', $text );

		return trim( substr( $text, 0, $max ) );
	}

	/**
	 * Last warning and error lines of the import log, scrubbed.
	 *
	 * @return string[]
	 */
	private static function log_lines() {
		$lines = preg_split( '/\R/', Logger::getInstance()->getLog() );
		$lines = array_filter(
			(array) $lines,
			function ( $line ) {
				return (bool) preg_match( '/\] (EMERGENCY|ALERT|CRITICAL|ERROR|WARNING):/', $line );
			}
		);
		$lines = array_slice( array_values( $lines ), -self::MAX_LOG_LINES );

		return array_map(
			function ( $line ) {
				return self::scrub( $line, 500 );
			},
			$lines
		);
	}
}
