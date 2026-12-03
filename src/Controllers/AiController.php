<?php
/**
 * Build with AI proxy controller.
 *
 * @package ThemeGrill\Demo\Importer
 */

namespace ThemeGrill\Demo\Importer\Controllers;

use ThemeGrill\Demo\Importer\Services\AiSiteService;
use ThemeGrill\Demo\Importer\Services\AiGateway;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Forwards Build with AI requests to the AI backend so the browser only talks
 * to this site.
 */
class AiController {

	/**
	 * List every design, closest to the described business first.
	 *
	 * @since 2.2.0
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function designs( $request ) {
		return $this->forward( 'designs', $this->describe_body( $request->get_json_params() ) );
	}

	/**
	 * Generate a site, streaming progress events from the backend.
	 *
	 * @since 2.2.0
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|void Response when streaming is unavailable.
	 */
	public function generate( $request ) {
		$params = $request->get_json_params();
		$body   = array_merge(
			$this->describe_body( $params ),
			array(
				'demoSlug' => sanitize_key( $params['demoSlug'] ?? '' ),
				'briefId'  => sanitize_key( $params['briefId'] ?? '' ),
			),
			$this->primary_color( $params )
		);

		return $this->forward( 'generate', $body, function_exists( 'curl_init' ) );
	}

	/**
	 * Sanitized business description shared by the designs and generate requests.
	 *
	 * @param array $params Request JSON.
	 * @return array
	 */
	private function describe_body( $params ) {
		$pages = isset( $params['pages'] ) && is_array( $params['pages'] ) ? $params['pages'] : array( 'home' );

		return array(
			'brandName'   => sanitize_text_field( $params['brandName'] ?? '' ),
			'description' => sanitize_textarea_field( $params['description'] ?? '' ),
			'niche'       => sanitize_key( $params['niche'] ?? 'auto' ),
			'tone'        => sanitize_key( $params['tone'] ?? 'friendly' ),
			'language'    => sanitize_key( $params['language'] ?? 'en' ),
			'pages'       => array_values( array_map( 'sanitize_key', $pages ) ),
		);
	}

	/**
	 * The brand's primary color, when the user chose one; without it the design keeps its own colors.
	 *
	 * @param array $params Request JSON.
	 * @return array
	 */
	private function primary_color( $params ) {
		$color = sanitize_hex_color( isset( $params['primaryColor'] ) ? (string) $params['primaryColor'] : '' );

		return $color ? array( 'primaryColor' => $color ) : array();
	}

	/**
	 * Rewrite the copy of one section.
	 *
	 * @since 2.2.0
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function regenerate_section( $request ) {
		$params = $request->get_json_params();

		return $this->forward(
			'regenerate-section',
			array(
				'generationId' => sanitize_text_field( $params['generationId'] ?? '' ),
				'page'         => sanitize_key( $params['page'] ?? '' ),
				'sectionId'    => sanitize_text_field( $params['sectionId'] ?? '' ),
				'instruction'  => sanitize_text_field( $params['instruction'] ?? '' ),
			)
		);
	}

	/**
	 * Rebuild the generated site on another demo.
	 *
	 * @since 2.2.0
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function switch_demo( $request ) {
		$params = $request->get_json_params();

		return $this->forward(
			'switch-demo',
			array_merge(
				array(
					'generationId' => sanitize_text_field( $params['generationId'] ?? '' ),
					'demoSlug'     => sanitize_key( $params['demoSlug'] ?? '' ),
				),
				$this->primary_color( $params )
			)
		);
	}

	/**
	 * Recolor the demo around a primary color.
	 *
	 * @since 2.2.0
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function color_map( $request ) {
		$params = $request->get_json_params();

		return $this->forward(
			'color-map',
			array(
				'demoSlug'     => sanitize_key( isset( $params['demoSlug'] ) ? (string) $params['demoSlug'] : '' ),
				'primaryColor' => (string) sanitize_hex_color( isset( $params['primaryColor'] ) ? (string) $params['primaryColor'] : '' ),
			)
		);
	}

	/**
	 * Render the generated page on the design's live page, for the preview frame.
	 *
	 * The HTML is shown in a sandboxed iframe, so it never runs as this site.
	 *
	 * @since 2.2.0
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function preview( $request ) {
		$params = $request->get_json_params();

		return $this->forward(
			'preview',
			array(
				'demoSlug' => sanitize_key( isset( $params['demoSlug'] ) ? (string) $params['demoSlug'] : '' ),
				'page'     => sanitize_key( isset( $params['page'] ) ? (string) $params['page'] : 'home' ),
				'brand'    => isset( $params['brand'] ) && is_array( $params['brand'] ) ? $params['brand'] : array(),
				'sections' => isset( $params['sections'] ) && is_array( $params['sections'] ) ? $params['sections'] : array(),
				'removed'  => isset( $params['removed'] ) && is_array( $params['removed'] ) ? array_map( 'sanitize_key', $params['removed'] ) : array(),
				'products' => isset( $params['products'] ) && is_array( $params['products'] ) ? $params['products'] : array(),
			)
		);
	}

	/**
	 * Install and activate the theme the AI demos are built on.
	 *
	 * @since 2.2.0
	 *
	 * @return WP_REST_Response
	 */
	public function prepare_theme() {
		$result = ( new AiSiteService() )->prepare_theme();

		if ( is_wp_error( $result ) ) {
			return new WP_REST_Response(
				array(
					'code'    => $result->get_error_code(),
					'message' => $result->get_error_message(),
				),
				500
			);
		}

		return new WP_REST_Response( $result, 200 );
	}

	/**
	 * Sanitize a slot's BlockArt icon: a name from BlockArt's icon set, hex
	 * colors and pixel sizes.
	 *
	 * @param array $icon Icon payload: name, color, size, and an optional shape.
	 * @return array|null Null when the name or color is invalid.
	 */
	private function icon_slot( array $icon ) {
		$name  = (string) ( $icon['name'] ?? '' );
		$color = sanitize_hex_color( (string) ( $icon['color'] ?? '' ) );
		if ( ! preg_match( '/^[a-z0-9-]{1,60}$/', $name ) || ! $color ) {
			return null;
		}

		$clean = array(
			'name'  => $name,
			'color' => $color,
			'size'  => min( 400, max( 8, absint( $icon['size'] ?? 30 ) ) ),
		);
		$shape = isset( $icon['shape'] ) ? (array) $icon['shape'] : array();
		$fill  = sanitize_hex_color( (string) ( $shape['color'] ?? '' ) );
		if ( $fill ) {
			$clean['shape'] = array(
				'color'   => $fill,
				'radius'  => min( 50, absint( $shape['radius'] ?? 0 ) ),
				'padding' => min( 200, absint( $shape['padding'] ?? 0 ) ),
			);
		}

		return $clean;
	}

	/**
	 * Apply the generated copy, images and branding to the imported pages.
	 *
	 * @since 2.2.0
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function apply( $request ) {
		$params = $request->get_json_params();

		$color_map = array();
		foreach ( (array) ( $params['colorMap'] ?? array() ) as $from => $to ) {
			$from = sanitize_hex_color( strtolower( (string) $from ) );
			$to   = sanitize_hex_color( (string) $to );
			if ( $from && $to ) {
				$color_map[ $from ] = $to;
			}
		}

		$font_map = array();
		foreach ( (array) ( $params['fontMap'] ?? array() ) as $from => $to ) {
			$font_map[ sanitize_text_field( (string) $from ) ] = sanitize_text_field( (string) $to );
		}

		$pages = array();
		foreach ( (array) ( $params['pages'] ?? array() ) as $page ) {
			$slots = array();
			foreach ( (array) ( $page['slots'] ?? array() ) as $slot ) {
				$path = (string) ( $slot['path'] ?? '' );
				$attr = (string) ( $slot['attr'] ?? '' );
				if ( ! preg_match( '/^\d+(\.\d+)*$/', $path ) || ! preg_match( '/^[A-Za-z0-9_.@:-]+$/', $attr ) ) {
					continue;
				}
				// A value this build can't read (an older or newer dashboard script) is left alone, never written as text.
				if ( isset( $slot['text'] ) && ! is_scalar( $slot['text'] ) ) {
					continue;
				}
				$slots[] = array(
					'path'    => $path,
					'attr'    => $attr,
					'inHtml'  => ! empty( $slot['inHtml'] ),
					'text'    => sanitize_textarea_field( (string) ( $slot['text'] ?? '' ) ),
					'image'   => isset( $slot['image'] ) ? esc_url_raw( (string) $slot['image'] ) : null,
					'icon'    => isset( $slot['icon'] ) ? $this->icon_slot( (array) $slot['icon'] ) : null,
					// Only the overlay gradients the AI backend generates, so nothing else reaches block CSS.
					'overlay' => isset( $slot['overlay'] ) && preg_match( '/^linear-gradient\(90deg(, rgba\(\d{1,3}, \d{1,3}, \d{1,3}, [01](\.\d{1,2})?\) \d{1,3}%){2,4}\)$/', (string) $slot['overlay'] ) ? (string) $slot['overlay'] : '',
				);
			}
			$remove_blocks = isset( $page['removeBlocks'] ) ? array_map( 'strval', (array) $page['removeBlocks'] ) : array();
			$pages[]       = array(
				'demoPageId'   => absint( $page['demoPageId'] ?? 0 ),
				'demoPageSlug' => sanitize_title( (string) ( $page['demoPageSlug'] ?? '' ) ),
				'slots'        => $slots,
				'removeBlocks' => array_map( 'absint', preg_grep( '/^\d+$/', $remove_blocks ) ),
			);
		}

		$products = array();
		foreach ( (array) ( $params['products'] ?? array() ) as $product ) {
			$demo_id = absint( $product['demoId'] ?? 0 );
			$name    = sanitize_text_field( (string) ( $product['name'] ?? '' ) );
			if ( ! $demo_id || '' === $name ) {
				continue;
			}
			$products[] = array(
				'demoId'      => $demo_id,
				'name'        => $name,
				'description' => sanitize_textarea_field( (string) ( $product['description'] ?? '' ) ),
				'image'       => isset( $product['image'] ) ? esc_url_raw( (string) $product['image'] ) : '',
			);
		}

		$result = ( new AiSiteService() )->apply(
			array(
				'siteTitle' => sanitize_text_field( (string) ( $params['siteTitle'] ?? '' ) ),
				'tagline'   => sanitize_text_field( (string) ( $params['tagline'] ?? '' ) ),
				'colorMap'  => $color_map,
				'fontMap'   => $font_map,
				'pages'     => $pages,
				'products'  => $products,
			)
		);

		return new WP_REST_Response( $result, 200 );
	}

	private function forward( $operation, $body, $stream = false ) {
		$rejected = null;
		for ( $attempt = 0; $attempt < 2; ++$attempt ) {
			$token = AiGateway::token( $rejected );
			if ( $token instanceof WP_REST_Response ) {
				return $token;
			}
			$headers = array( 'Content-Type' => 'application/json', 'Accept' => $stream ? 'application/x-ndjson' : 'application/json' );
			if ( '' !== $token ) {
				$headers['X-TG-Token'] = $token;
			}
			$url = AiGateway::url( $operation );
			if ( $stream ) {
				$response = $this->stream( $url, $body, $headers );
			} else {
				$response = AiGateway::from_http(
					wp_remote_post(
						$url,
						array(
							'headers' => $headers, 'body' => wp_json_encode( $body ),
							'timeout' => 180, 'redirection' => 0,
						)
					)
				);
			}

			$data = $response->get_data();
			if ( ! $token || 401 !== $response->get_status() || ! in_array( $data['detail'] ?? null, array( 'Invalid token', 'Token expired — please re-register' ), true ) ) {
				break;
			}
			$rejected = $token;
		}
		return AiGateway::normalize( $response );
	}

	private function stream( $url, $body, $headers ) {
		$lines = array();
		foreach ( $headers as $name => $value ) {
			$lines[] = $name . ': ' . $value;
		}
		$handle = curl_init( $url );
		if ( false === $handle ) {
			return AiGateway::error( 502, __( 'Could not start the AI request.', 'themegrill-demo-importer' ) );
		}

		$started     = false;
		$buffer      = '';
		$retry_after = '';
		curl_setopt_array(
			$handle,
			array(
				CURLOPT_POST           => true,
				CURLOPT_POSTFIELDS     => wp_json_encode( $body ),
				CURLOPT_HTTPHEADER     => $lines,
				CURLOPT_TIMEOUT        => 180,
				CURLOPT_CONNECTTIMEOUT => 10,
				CURLOPT_HEADERFUNCTION => function ( $handle, $line ) use ( &$retry_after ) {
					if ( 0 === stripos( $line, 'Retry-After:' ) ) {
						$retry_after = trim( substr( $line, strlen( 'Retry-After:' ) ) );
					}
					return strlen( $line );
				},
				CURLOPT_WRITEFUNCTION  => function ( $handle, $chunk ) use ( &$started, &$buffer ) {
					$status = curl_getinfo( $handle, CURLINFO_RESPONSE_CODE );
					$type   = (string) curl_getinfo( $handle, CURLINFO_CONTENT_TYPE );
					if ( $status < 200 || $status >= 300 || 0 !== stripos( $type, 'application/x-ndjson' ) ) {
						$buffer .= $chunk;
						return strlen( $chunk );
					}
					if ( ! $started ) {
						while ( ob_get_level() && ob_end_clean() ) {
							continue;
						}
						status_header( $status );
						header( 'Content-Type: application/x-ndjson; charset=utf-8' );
						header( 'Cache-Control: no-cache, no-transform' );
						header( 'X-Accel-Buffering: no' );
						$started = true;
					}
					echo $chunk; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- NDJSON stream for the same-origin client.
					flush();
					return strlen( $chunk );
				},
			)
		);
		$ok     = curl_exec( $handle );
		$status = curl_getinfo( $handle, CURLINFO_RESPONSE_CODE );
		curl_close( $handle );
		if ( $started ) {
			exit;
		}
		if ( false === $ok ) {
			return AiGateway::error( 502, __( 'This site could not reach the AI service.', 'themegrill-demo-importer' ) );
		}
		return AiGateway::decode( $status, $buffer, $retry_after );
	}
}
