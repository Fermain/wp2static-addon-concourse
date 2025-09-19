<?php
/**
 * Plugin Name: WP2Static Add-on: Concourse Trigger
 * Plugin URI: https://wp2static.com
 * Description: Trigger a Concourse pipeline via webhook after GitLab release.
 * Version: 0.1.0
 * Author: WP2Static
 * Text Domain: wp2static-concourse
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WP2STATIC_CONCOURSE_PATH', plugin_dir_path( __FILE__ ) );

spl_autoload_register( function ( $class ) {
	if ( strpos( $class, 'WP2StaticConcourse\\' ) === 0 ) {
		$class_file = str_replace( 'WP2StaticConcourse\\', '', $class );
		$file = WP2STATIC_CONCOURSE_PATH . 'src/' . $class_file . '.php';
		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
} );

add_action( 'plugins_loaded', function() {
    if ( class_exists( 'WP2Static\\Addons' ) ) {
        call_user_func(
            [ 'WP2Static\\Addons', 'registerAddon' ],
            'wp2static-concourse',
            'utility',
            'Concourse Trigger',
            'https://wp2static.com',
            'Trigger a Concourse pipeline via webhook after GitLab release'
        );
    }

    if ( class_exists( 'WP2StaticConcourse\\ConcourseTrigger' ) ) {
        new WP2StaticConcourse\ConcourseTrigger();
    }
}, 20 );

register_activation_hook( __FILE__, function() {
	add_option( 'wp2static_concourse_base_url', '' );
	add_option( 'wp2static_concourse_team', '' );
	add_option( 'wp2static_concourse_pipeline', '' );
	add_option( 'wp2static_concourse_resource', '' );
	add_option( 'wp2static_concourse_token', '' );
} );

register_deactivation_hook( __FILE__, function() {
	// keep options
} );

// WP-CLI command
if ( defined( 'WP_CLI' ) && class_exists( 'WP_CLI' ) ) {
    if ( class_exists( 'WP2StaticConcourse\\ConcourseCLI' ) ) {
        call_user_func( [ 'WP_CLI', 'add_command' ], 'wp2static-concourse', 'WP2StaticConcourse\\ConcourseCLI' );
    }
}
