<?php

namespace WP2StaticConcourse;

// using string call to avoid type resolution during static analysis

class ConcourseTrigger {
	public function __construct() {
		add_action( 'admin_menu', [ $this, 'addOptionsPage' ] );
		add_action( 'admin_post_wp2static_concourse_save_options', [ $this, 'saveOptions' ] );
		add_action( 'admin_post_wp2static_concourse_trigger', [ $this, 'triggerWebhook' ] );
	}


	public function addOptionsPage() : void {
		add_submenu_page(
			'wp2static',
			'WP2Static Concourse',
			'Concourse',
			'manage_options',
			'wp2static-concourse',
			[ $this, 'renderOptionsPage' ]
		);
	}

	public function renderOptionsPage() : void {
		$options = [
			'baseUrl' => get_option( 'wp2static_concourse_base_url', '' ),
			'team' => get_option( 'wp2static_concourse_team', '' ),
			'pipeline' => get_option( 'wp2static_concourse_pipeline', '' ),
			'resource' => get_option( 'wp2static_concourse_resource', '' ),
			'token' => get_option( 'wp2static_concourse_token', '' ),
		];
		include WP2STATIC_CONCOURSE_PATH . 'views/options-page.php';
	}

	public function saveOptions() : void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You do not have sufficient permissions to access this page.' );
		}
		check_admin_referer( 'wp2static-concourse-options' );

		update_option( 'wp2static_concourse_base_url', esc_url_raw( rtrim( sanitize_text_field( $_POST['baseUrl'] ?? '' ), '/' ) ) );
		update_option( 'wp2static_concourse_team', sanitize_text_field( $_POST['team'] ?? '' ) );
		update_option( 'wp2static_concourse_pipeline', sanitize_text_field( $_POST['pipeline'] ?? '' ) );
		update_option( 'wp2static_concourse_resource', sanitize_text_field( $_POST['resource'] ?? '' ) );
		update_option( 'wp2static_concourse_token', sanitize_text_field( $_POST['token'] ?? '' ) );

		wp_redirect( add_query_arg( [ 'page' => 'wp2static-concourse', 'settings-updated' => 'true' ], admin_url( 'admin.php' ) ) );
		exit;
	}

	public function triggerWebhook() : void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}
		check_admin_referer( 'wp2static-concourse-trigger' );

		$base = get_option( 'wp2static_concourse_base_url', '' );
		$team = get_option( 'wp2static_concourse_team', '' );
		$pipeline = get_option( 'wp2static_concourse_pipeline', '' );
		$resource = get_option( 'wp2static_concourse_resource', '' );
		$token = get_option( 'wp2static_concourse_token', '' );

		if ( ! is_string( $base ) || $base === '' || ! is_string( $team ) || $team === '' || ! is_string( $pipeline ) || $pipeline === '' || ! is_string( $resource ) || $resource === '' || ! is_string( $token ) || $token === '' ) {
			wp_redirect( add_query_arg( [ 'page' => 'wp2static-concourse', 'trigger' => 'error', 'message' => urlencode( 'Missing Concourse settings' ) ], admin_url( 'admin.php' ) ) );
			exit;
		}

		$headers = [];
		$body = null;

		// Build URL
		$base = rtrim( $base, '/' );
		$path = '/api/v1/teams/' . rawurlencode( $team ) . '/pipelines/' . rawurlencode( $pipeline ) . '/resources/' . rawurlencode( $resource ) . '/check/webhook';
		$url = $base . $path . '?webhook_token=' . rawurlencode( $token );

		// Append optional pipeline var from manual form
		$reason = isset( $_POST['reason'] ) ? sanitize_text_field( wp_unslash( $_POST['reason'] ) ) : '';
		if ( is_string( $reason ) && $reason !== '' ) {
			$url .= '&vars.reason="' . rawurlencode( $reason ) . '"';
		}

		$args = [ 'timeout' => 30, 'headers' => $headers ];
		$response = wp_remote_post( $url, $args );

		if ( is_wp_error( $response ) ) {
			$msg = 'Trigger failed: ' . $response->get_error_message();
			if ( class_exists( 'WP2Static\\WsLog' ) ) { call_user_func( [ 'WP2Static\\WsLog', 'l' ], $msg ); }
			wp_redirect( add_query_arg( [ 'page' => 'wp2static-concourse', 'trigger' => 'error', 'message' => urlencode( $msg ) ], admin_url( 'admin.php' ) ) );
			exit;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code >= 200 && $code < 300 ) {
			wp_redirect( add_query_arg( [ 'page' => 'wp2static-concourse', 'trigger' => 'success' ], admin_url( 'admin.php' ) ) );
		} else {
			$msg = 'Trigger failed (HTTP ' . $code . ')';
			if ( class_exists( 'WP2Static\\WsLog' ) ) { call_user_func( [ 'WP2Static\\WsLog', 'l' ], $msg ); }
			wp_redirect( add_query_arg( [ 'page' => 'wp2static-concourse', 'trigger' => 'error', 'message' => urlencode( $msg ) ], admin_url( 'admin.php' ) ) );
		}
		exit;
	}
}
