<?php

namespace ThemeGrill\Demo\Importer\Controllers;

use Exception;
use ThemeGrill\Demo\Importer\Admin;
use ThemeGrill\Demo\Importer\Logger;
use ThemeGrill\Demo\Importer\Services\ErrorReportService;
use ThemeGrill\Demo\Importer\Services\ImportService;
use WP_Error;
use WP_REST_Response;

class ImportController {
	private $importService;
	private $logger;

	public function __construct() {
		$this->importService = new ImportService();
		$this->logger        = Logger::getInstance();
	}

	public function install( $request ) {
		$action = $request['action'] ?? '';
		if ( ! $action ) {
			$this->logger->error( 'Invalid action provided' );

			return new WP_Error(
				'invalid_action',
				__( 'Invalid action provided', 'themegrill-demo-importer' ),
				array( 'status' => 400 )
			);
		}
		$demo_config = $request['demo_config'] ?? array();

		if ( ! $demo_config ) {
			$this->logger->error( 'Invalid demo config provided' );

			return new WP_Error(
				'invalid_demo_config',
				__( 'Invalid demo config provided', 'themegrill-demo-importer' ),
				array( 'status' => 400 )
			);
		}
		$options = $request['opts'] ?? array();

		/** @var WP_REST_Response|WP_Error $result */
		$result = null;
		$result = $this->importService->handleImport( $action, $demo_config, $options );

		return rest_ensure_response( $result );
	}

	public function cleanup() {
		try {
			$result = $this->importService->cleanup();
			return new WP_REST_Response( $result, 200 );
		} catch ( Exception $e ) {
			return new WP_Error( 'cleanup_error', $e->getMessage(), [ 'status' => 500 ] );
		}
	}

	public function activate_pro( $request ) {
		$slug = $request['id'] ?? '';

		if ( empty( $slug ) ) {
			return new WP_Error(
				'invalid_slug',
				__( 'Invalid slug provided', 'themegrill-demo-importer' ),
				array( 'status' => 400 )
			);
		}

		if ( 'zakra-pro' === $slug ) {
			activate_plugin( 'zakra-pro/zakra-pro.php' );
		} else {
			// The theme may be installed under a suffixed folder such as `flash-pro-2`.
			$theme_dir = Admin::get_installed_theme_dir( $slug );
			if ( ! $theme_dir ) {
				return new WP_Error(
					'theme_not_installed',
					__( 'The requested theme is not installed.', 'themegrill-demo-importer' ),
					array( 'status' => 404 )
				);
			}
			switch_theme( $theme_dir );
		}

		return new WP_REST_Response(
			array(
				'success' => true,
				'message' => __( 'Pro activated successfully.', 'themegrill-demo-importer' ),
			),
			200
		);
	}

	public function get_localized_data( $request ) {
		$refetch        = (bool) $request->get_param( 'refetch' ) ?? false;
		$localized_data = Admin::get_localized_data();
		$demos          = Admin::get_demo_packages( $refetch );

		if ( array_key_exists( 'message', $demos ) ) {
				$localized_data['data']      = array();
				$localized_data['error_msg'] = $demos['message'];
		} else {
			$localized_data['data'] = $demos;
		}
		return $localized_data;
	}

	public function save_tracking_consent( $request ) {
		$allow = $request->get_param( 'allow_tracking' );

		// Fallback: parse raw JSON body if WP didn't parse Content-Type header.
		if ( null === $allow ) {
			$body  = json_decode( $request->get_body(), true );
			$allow = isset( $body['allow_tracking'] ) ? $body['allow_tracking'] : false;
		}

		update_option( 'tdi_allow_contribution', $allow ? 'yes' : 'no' );
		return new WP_REST_Response( array( 'success' => true ), 200 );
	}

	/**
	 * Report a failed import to ThemeGrill.
	 *
	 * Mode 'auto' sends only when the site opted in to usage data; 'user' sends
	 * because the user clicked "Send error report"; 'preview' returns the report
	 * so the failure screen can show what would be sent.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function report_error( $request ) {
		$mode    = $request->get_param( 'mode' );
		$failure = array(
			'demo'            => $request->get_param( 'demo' ),
			'builder'         => $request->get_param( 'builder' ),
			'step'            => $request->get_param( 'step' ),
			'code'            => $request->get_param( 'code' ),
			'message'         => $request->get_param( 'message' ),
			'http_status'     => $request->get_param( 'http_status' ),
			'plugin_failures' => $request->get_param( 'plugin_failures' ),
		);

		$report = ErrorReportService::build( $failure, 'user' === $mode ? 'user' : 'auto' );

		if ( 'preview' === $mode ) {
			return new WP_REST_Response(
				array(
					'sent'   => false,
					'report' => $report,
				),
				200
			);
		}

		if ( 'auto' === $mode && ! ErrorReportService::has_contribution_consent() ) {
			return new WP_REST_Response(
				array(
					'sent'   => false,
					'reason' => 'no_consent',
				),
				200
			);
		}

		return new WP_REST_Response( ErrorReportService::send( $report ), 200 );
	}
}
