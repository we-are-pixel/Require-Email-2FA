<?php
/**
 * Test site mu-plugin: saves sent mail, allows Application Passwords without HTTPS and can fake $wp_version.
 *
 * @package Force_2FA
 */

if ( defined( 'FORCE_2FA_TESTS_WP_VERSION' ) ) {
	$GLOBALS['wp_version'] = FORCE_2FA_TESTS_WP_VERSION;
}

add_filter(
	'pre_wp_mail',
	function ( $result, $atts ) {
		update_option( 'force_2fa_tests_last_mail', $atts['message'] );
		return true;
	},
	10,
	2
);

add_filter( 'wp_is_application_passwords_available', '__return_true' );
