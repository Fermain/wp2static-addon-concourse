<?php

namespace WP2StaticConcourse;

// using string call to avoid type resolution during static analysis

class ConcourseTrigger {
	public function __construct() {
		add_action( 'admin_menu', [ $this, 'addOptionsPage' ] );
		add_action( 'admin_post_wp2static_concourse_save_options', [ $this, 'saveOptions' ] );
		add_action( 'admin_post_wp2static_concourse_trigger', [ $this, 'triggerWebhook' ] );
	}

	private function verboseLog( string $message ) : void {
		if ( get_option( 'wp2static_concourse_verbose_logging', false ) ) {
			if ( class_exists( 'WP2Static\\WsLog' ) ) {
				call_user_func( [ 'WP2Static\\WsLog', 'l' ], $message );
			}
		}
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
			'webhookUrl' => get_option( 'wp2static_concourse_webhook_url', '' ),
			'webhookMethod' => get_option( 'wp2static_concourse_webhook_method', 'POST' ),
			'verbose' => get_option( 'wp2static_concourse_verbose_logging', false ),
		];
		include WP2STATIC_CONCOURSE_PATH . 'views/options-page.php';
	}

	public function saveOptions() : void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You do not have sufficient permissions to access this page.' );
		}
		check_admin_referer( 'wp2static-concourse-options' );

		update_option( 'wp2static_concourse_webhook_url', esc_url_raw( rtrim( sanitize_text_field( $_POST['webhookUrl'] ?? '' ), '/' ) ) );
		$method = strtoupper( sanitize_text_field( $_POST['webhookMethod'] ?? 'POST' ) );
		if ( ! in_array( $method, [ 'POST', 'GET' ], true ) ) { $method = 'POST'; }
		update_option( 'wp2static_concourse_webhook_method', $method );
		update_option( 'wp2static_concourse_verbose_logging', isset( $_POST['verbose'] ) ? true : false );

		wp_redirect( add_query_arg( [ 'page' => 'wp2static-concourse', 'settings-updated' => 'true' ], admin_url( 'admin.php' ) ) );
		exit;
	}

	public function triggerWebhook() : void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}
		check_admin_referer( 'wp2static-concourse-trigger' );

		$url = get_option( 'wp2static_concourse_webhook_url', '' );
		$method = get_option( 'wp2static_concourse_webhook_method', 'POST' );
		if ( ! is_string( $url ) || $url === '' ) {
			wp_redirect( add_query_arg( [ 'page' => 'wp2static-concourse', 'trigger' => 'error', 'message' => urlencode( 'Webhook URL not configured' ) ], admin_url( 'admin.php' ) ) );
			exit;
		}

		$headers = [];
		$body = null;

		// Append optional pipeline var from manual form
		$ticket = isset( $_POST['ticketName'] ) ? sanitize_text_field( wp_unslash( $_POST['ticketName'] ) ) : '';
		if ( is_string( $ticket ) && $ticket !== '' ) {
			$glue = ( strpos( $url, '?' ) === false ) ? '?' : '&';
			// Concourse expects quoted value; URL-encode quotes
			$quoted = '"' . rawurlencode( $ticket ) . '"';
			// Build as vars.ticket="value" with proper encoding; keep key as-is
			$url .= $glue . 'vars.ticket=' . $quoted;
		}

		$args = [ 'timeout' => 30, 'headers' => $headers ];
		if ( strtoupper( strval( $method ) ) === 'POST' ) {
			$args['body'] = $body;
			$response = wp_remote_post( $url, $args );
		} else {
			$response = wp_remote_get( $url, $args );
		}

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
