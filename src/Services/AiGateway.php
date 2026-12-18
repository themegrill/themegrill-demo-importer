<?php

namespace ThemeGrill\Demo\Importer\Services;

use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

class AiGateway {
	public static function url( $operation ) {
		return untrailingslashit( TDI_AI_GATEWAY_URL ) . '/ai/v1/starter-sites/' . $operation;
	}

	/**
	 * Headers that let the gateway verify the Zakra Pro license of this site.
	 *
	 * @return array Empty when Zakra Pro is not active or has no active license.
	 */
	public static function license_headers() {
		$fs = class_exists( 'FS_ZakraTheme' ) ? \FS_ZakraTheme::freemius() : null;
		if ( ! $fs || ! $fs->has_active_valid_license() ) {
			return array();
		}
		$site = $fs->get_site();
		if ( ! is_object( $site ) || empty( $site->id ) ) {
			return array();
		}
		return array(
			'X-Theme'            => 'zakra-pro',
			'X-Theme-Install-Id' => (string) $site->id,
		);
	}

	public static function verify( $request ) {
		$token = $request->get_param( 'token' );
		$valid = false;
		if ( is_string( $token ) && preg_match( '/\A[a-f0-9]{64}\z/', $token ) ) {
			$name  = self::challenge_name( $token );
			$valid = (bool) get_transient( $name ) && delete_transient( $name );
		}
		return new WP_REST_Response( array( 'valid' => $valid ), 200, array( 'Cache-Control' => 'no-store' ) );
	}

	private static function challenge_name( $token ) {
		return 'tdi_ai_verify_' . hash( 'sha256', $token );
	}

	/**
	 * Return the current token, registering once if the gateway rejected it.
	 *
	 * @return string|WP_REST_Response
	 */
	public static function token( $rejected = null ) {
		global $wpdb;

		$scope  = hash( 'sha256', untrailingslashit( TDI_AI_GATEWAY_URL ) . '|' . home_url() );
		$option = 'themegrill_demo_importer_ai_token_' . $scope;
		$token  = get_option( $option, '' );
		if ( $token && $token !== $rejected ) {
			return $token;
		}

		// Registration rotates the previous token. Serialize first use and renewal across PHP workers.
		$lock = 'tdi_ai_' . substr( hash( 'sha256', $wpdb->options . $scope ), 0, 48 );
		if ( 1 !== (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) ) ) {
			return self::error( 503, __( 'AI registration is busy. Please try again shortly.', 'themegrill-demo-importer' ) );
		}
		try {
			wp_cache_delete( $option, 'options' );
			wp_cache_delete( 'notoptions', 'options' );
			$token = get_option( $option, '' );
			if ( $token && $token !== $rejected ) {
				return $token;
			}
			$token = self::register();
			if ( is_string( $token ) ) {
				update_option( $option, $token, false );
			}
			return $token;
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
	}

	private static function register() {
		$challenge = bin2hex( random_bytes( 32 ) );
		$name      = self::challenge_name( $challenge );
		$domain    = wp_parse_url( home_url(), PHP_URL_HOST );
		$port      = wp_parse_url( home_url(), PHP_URL_PORT );
		if ( ! set_transient( $name, 1, 5 * MINUTE_IN_SECONDS ) ) {
			return self::error( 503, __( 'Could not start site verification.', 'themegrill-demo-importer' ) );
		}
		try {
			$response = wp_remote_post(
				untrailingslashit( TDI_AI_GATEWAY_URL ) . '/ai/v1/register',
				array(
					'timeout'     => 30,
					'redirection' => 0,
					'headers'     => array( 'Content-Type' => 'application/json' ),
					'body'        => wp_json_encode(
						array(
							'product'      => 'starter-sites',
							'domain'       => $port ? $domain . ':' . $port : $domain,
							'verify_token' => $challenge,
						)
					),
				)
			);
		} finally {
			delete_transient( $name );
		}
		$result = self::from_http( $response );
		if ( $result->get_status() >= 300 ) {
			return self::normalize( $result );
		}
		$data = $result->get_data();
		if ( ! isset( $data['site_token'] ) || ! is_string( $data['site_token'] ) || ! preg_match( '/\A[[:graph:]]+\z/', $data['site_token'] ) ) {
			return self::error( 502, __( 'AI Cloud returned an invalid site registration.', 'themegrill-demo-importer' ) );
		}
		return $data['site_token'];
	}

	public static function from_http( $response ) {
		if ( is_wp_error( $response ) ) {
			return self::error( 502, __( 'This site could not reach the AI service.', 'themegrill-demo-importer' ) );
		}
		return self::decode( wp_remote_retrieve_response_code( $response ), wp_remote_retrieve_body( $response ), wp_remote_retrieve_header( $response, 'retry-after' ) );
	}

	public static function decode( $status, $body, $retry_after ) {
		$data = json_decode( $body, true );
		if ( ! is_array( $data ) && $status < 400 ) {
			return self::error( 502, __( 'The AI service returned an unexpected response.', 'themegrill-demo-importer' ) );
		}
		return new WP_REST_Response( $data, $status, $retry_after ? array( 'Retry-After' => $retry_after ) : array() );
	}

	public static function normalize( $response ) {
		$status = $response->get_status();
		$data   = $response->get_data();
		if ( $status < 300 || isset( $data['error']['code'] ) ) {
			return $response;
		}
		$detail  = $data['detail'] ?? null;
		$message = is_array( $detail ) ? ( $detail['message'] ?? null ) : $detail;
		$headers = $response->get_headers();
		return self::error( $status, is_string( $message ) ? $message : __( 'The AI service could not complete this request.', 'themegrill-demo-importer' ), $headers['Retry-After'] ?? '' );
	}

	public static function error( $status, $message, $retry_after = '' ) {
		$codes = array( 400 => 'INVALID_INPUT', 401 => 'UNAUTHORIZED', 403 => 'UNAUTHORIZED', 422 => 'INVALID_INPUT', 429 => 'RATE_LIMITED', 502 => 'NETWORK_ERROR', 503 => 'NETWORK_ERROR', 504 => 'NETWORK_ERROR' );
		$error = array( 'code' => $codes[ $status ] ?? 'GENERATION_FAILED', 'message' => $message );
		if ( ctype_digit( (string) $retry_after ) ) {
			$error['retryAfter'] = (int) $retry_after;
		}
		return new WP_REST_Response( array( 'error' => $error ), $status, $retry_after ? array( 'Retry-After' => $retry_after ) : array() );
	}
}
