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
		'FORCE_2FA_TWILIO_ACCOUNT_SID' => 'ACtest',
		'FORCE_2FA_TWILIO_AUTH_TOKEN'  => 'token',
		'FORCE_2FA_TWILIO_SERVICE_SID' => 'VAtest',
		'FORCE_2FA_PHONE_META'         => 'billing_phone',
	);

	/**
	 * Without every setting the method is not offered.
	 */
	public function test_method_needs_every_setting(): void {
		$this->assertStringNotContainsString( 'Force_2FA_Sms', $this->providers() );

		foreach ( array_slice( self::SETTINGS, 0, 3 ) as $name => $value ) {
			self::define_constant( $name, $value );
		}

		$this->assertStringNotContainsString( 'Force_2FA_Sms', $this->providers() );

		self::define_constant( 'FORCE_2FA_PHONE_META', 'billing_phone' );

		$this->assertStringContainsString( 'Force_2FA_Sms', $this->providers() );
	}

	/**
	 * A user who picked text messages gets a code on their phone and logs in with it.
	 */
	public function test_texted_code_logs_in(): void {
		foreach ( self::SETTINGS as $name => $value ) {
			self::define_constant( $name, $value );
		}

		self::wp( 'user', 'meta', 'update', 'sub', 'billing_phone', '604-555-1234' );
		self::set_methods( 'sub', array( 'Force_2FA_Sms' ) );

		$jar      = $this->jar();
		$response = $this->log_in( $jar, 'sub', 'pass-sub' );

		$this->assertSame( 'Force_2FA_Sms', $this->two_factor_form( $response['body'] )['provider'] );
		$this->assertStringContainsString( '+16045551234', self::wp( 'option', 'get', 'force_2fa_tests_last_sms', '--format=json' ) );

		$this->answer( $jar, $response['body'], 'two-factor-sms-code', '123456' );

		$this->assertTrue( $this->logged_in( $jar ) );
	}

	/**
	 * Provider keys Two Factor offers on the test site.
	 */
	private function providers(): string {
		return self::wp( 'eval', 'echo implode( ",", array_keys( Two_Factor_Core::get_providers() ) );' );
	}
}
