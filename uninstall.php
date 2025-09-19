<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wp2static_concourse_webhook_url' );
delete_option( 'wp2static_concourse_webhook_method' );
delete_option( 'wp2static_concourse_verbose_logging' );
