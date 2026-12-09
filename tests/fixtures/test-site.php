<?php
/**
 * Test site mu-plugin: saves sent mail, fakes Twilio, allows Application Passwords without HTTPS and can fake $wp_version.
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

add_filter(
	'pre_http_request',
	function ( $response, $args, $url ) {
		if ( 0 !== strpos( $url, 'https://verify.twilio.com/' ) ) {
			return $response;
		}

		update_option( 'force_2fa_tests_last_sms', $args['body'] );
		$code = $args['body']['Code'] ?? '';

		return array(
			'response' => array( 'code' => 200 ),
			'body'     => wp_json_encode( array( 'status' => '123456' === $code ? 'approved' : 'pending' ) ),
		);
	},
	10,
	3
);

add_filter( 'wp_is_application_passwords_available', '__return_true' );
