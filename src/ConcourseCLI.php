<?php

namespace WP2StaticConcourse;

class ConcourseCLI {
	/**
	 * Trigger Concourse via saved settings
	 *
	 * ## OPTIONS
	 *
	 * [--reason=<reason>]
	 * : Optional pipeline var reason value to append
	 *
	 * ## EXAMPLES
	 *
	 *     wp wp2static-concourse trigger --reason="Deploy release X"
	 */
	public function trigger( $args, $assoc_args ) : void {
		$base = get_option( 'wp2static_concourse_base_url', '' );
		$team = get_option( 'wp2static_concourse_team', '' );
		$pipeline = get_option( 'wp2static_concourse_pipeline', '' );
		$resource = get_option( 'wp2static_concourse_resource', '' );
		$token = get_option( 'wp2static_concourse_token', '' );

        if ( ! is_string( $base ) || $base === '' || ! is_string( $team ) || $team === '' || ! is_string( $pipeline ) || $pipeline === '' || ! is_string( $resource ) || $resource === '' || ! is_string( $token ) || $token === '' ) {
            if ( class_exists( 'WP_CLI' ) ) { call_user_func( [ 'WP_CLI', 'error' ], 'Missing Concourse settings' ); }
            return;
        }

		$base = rtrim( $base, '/' );
		$path = '/api/v1/teams/' . rawurlencode( $team ) . '/pipelines/' . rawurlencode( $pipeline ) . '/resources/' . rawurlencode( $resource ) . '/check/webhook';
		$url = $base . $path . '?webhook_token=' . rawurlencode( $token );

		$reason = isset( $assoc_args['reason'] ) ? sanitize_text_field( $assoc_args['reason'] ) : '';
		if ( is_string( $reason ) && $reason !== '' ) {
			$url .= '&vars.reason="' . rawurlencode( $reason ) . '"';
		}

        $response = wp_remote_post( $url, [ 'timeout' => 30 ] );
        if ( is_wp_error( $response ) ) {
            if ( class_exists( 'WP_CLI' ) ) { call_user_func( [ 'WP_CLI', 'error' ], $response->get_error_message() ); }
            return;
        }
		$code = (int) wp_remote_retrieve_response_code( $response );
        if ( $code >= 200 && $code < 300 ) {
            if ( class_exists( 'WP_CLI' ) ) { call_user_func( [ 'WP_CLI', 'success' ], 'Triggered Concourse webhook' ); }
        } else {
            if ( class_exists( 'WP_CLI' ) ) { call_user_func( [ 'WP_CLI', 'error' ], 'Trigger failed (HTTP ' . $code . ')' ); }
        }
	}
}


