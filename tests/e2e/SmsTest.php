<?php
/**
 * Text message codes, with Twilio faked by the test site.
 *
 * @package Force_2FA
 */

namespace Force_2FA\Tests\E2E;

/**
 * The method needs every setting, and a texted code logs in.
 */
final class SmsTest extends E2ETestCase {

	/**
	 * wp-config.php settings that turn on text message codes.
	 */
	const SETTINGS = array(
		'FORCE_2FA_TWILIO_API_KEY'     => 'SKtest',
		'FORCE_2FA_TWILIO_API_SECRET'  => 'secret',
		'FORCE_2FA_TWILIO_SERVICE_SID' => 'VAtest',
	);

	/**
	 * Without every setting the method is not offered.
	 */
	public function test_method_needs_every_setting(): void {
		$this->assertStringNotContainsString( 'Force_2FA_Sms_Provider', $this->providers() );

		foreach ( array_slice( self::SETTINGS, 0, 2 ) as $name => $value ) {
			self::define_constant( $name, $value );
		}

		$this->assertStringNotContainsString( 'Force_2FA_Sms_Provider', $this->providers() );

		self::define_constant( 'FORCE_2FA_TWILIO_SERVICE_SID', 'VAtest' );

		$this->assertStringContainsString( 'Force_2FA_Sms_Provider', $this->providers() );
	}

	/**
	 * A user who picked text messages gets a code on their phone and logs in with it.
	 */
	public function test_texted_code_logs_in(): void {
		foreach ( self::SETTINGS as $name => $value ) {
			self::define_constant( $name, $value );
		}

		self::wp( 'user', 'meta', 'update', 'sub', '_force_2fa_sms_phone', '604-555-1234' );
		self::set_methods( 'sub', array( 'Force_2FA_Sms_Provider' ) );

		$jar      = $this->jar();
		$response = $this->log_in( $jar, 'sub', 'pass-sub' );

		$this->assertSame( 'Force_2FA_Sms_Provider', $this->two_factor_form( $response['body'] )['provider'] );
		$this->assertStringContainsString( '+16045551234', self::wp( 'option', 'get', 'force_2fa_tests_last_sms', '--format=json' ) );

		$this->answer( $jar, $response['body'], 'two-factor-sms-code', '123456' );

		$this->assertTrue( $this->logged_in( $jar ) );
	}

	/**
	 * In the wp-admin profile, a new number gets a texted code and saves once the code is right.
	 */
	public function test_number_is_confirmed_from_the_profile(): void {
		foreach ( self::SETTINGS as $name => $value ) {
			self::define_constant( $name, $value );
		}

		$jar     = $this->session( 'sub', 'pass-sub' );
		$profile = $this->request( $jar, '/wp-admin/profile.php' )['body'];

		$this->assertSame( 1, preg_match( '/createNonceMiddleware\(\s*"(\w+)"\s*\)/', $profile, $nonce ) );

		$fields = array(
			'_wpnonce' => $nonce[1],
			'user_id'  => self::wp( 'user', 'get', 'sub', '--field=ID' ),
			'number'   => '604 555 1234',
		);

		$this->assertSame( 200, $this->request( $jar, '/?rest_route=/force-2fa/v1/sms/code', $fields )['status'] );
		$this->assertStringContainsString( '+16045551234', self::wp( 'option', 'get', 'force_2fa_tests_last_sms', '--format=json' ) );

		$fields['code'] = '123456';

		$this->assertSame( 200, $this->request( $jar, '/?rest_route=/force-2fa/v1/sms/number', $fields )['status'] );
		$this->assertSame( '+16045551234', self::wp( 'user', 'meta', 'get', 'sub', '_force_2fa_sms_phone' ) );
	}

	/**
	 * Provider keys Two Factor offers on the test site.
	 */
	private function providers(): string {
		return self::wp( 'eval', 'echo implode( ",", array_keys( Two_Factor_Core::get_providers() ) );' );
	}
}
