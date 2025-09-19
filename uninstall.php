<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wp2static_concourse_base_url' );
delete_option( 'wp2static_concourse_team' );
delete_option( 'wp2static_concourse_pipeline' );
delete_option( 'wp2static_concourse_resource' );
delete_option( 'wp2static_concourse_token' );
