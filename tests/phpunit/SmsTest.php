<?php
/**
 * Text message codes: turning them on and reading users' numbers.
 *
 * @package Force_2FA
 */

namespace Force_2FA\Tests;

use Force_2FA_Sms;
use Two_Factor_Core;

/**
 * The Twilio keys are defined in bootstrap.php, so text message codes are on in these tests.
 */
final class SmsTest extends TestCase {

	/**
	 * With the Twilio keys, Two Factor offers the Text Message method.
	 */
	public function test_text_message_method_is_offered(): void {
		$this->assertArrayHasKey( 'Force_2FA_Sms_Provider', Two_Factor_Core::get_providers() );
	}

	/**
	 * Without an SMS service, Two Factor doesn't offer the Text Message method.
	 */
	public function test_text_message_method_needs_an_sms_service(): void {
		$this->filter_value( 'force_2fa_sms_service', null );

		$this->assertArrayNotHasKey( 'Force_2FA_Sms_Provider', Two_Factor_Core::get_providers() );
	}

	/**
	 * Numbers without a country code get +1. Anything that isn't a phone number gives ''.
	 */
	public function test_number_format(): void {
		$numbers = array(
			'604-555-1234'      => '+16045551234',
			'(604) 555 1234'    => '+16045551234',
			'1 604 555 1234'    => '+16045551234',
			'+1 (604) 555-1234' => '+16045551234',
			'+44 20 7946 0958'  => '+442079460958',
			''                  => '',
			'555-1234'          => '',
			'2 604 555 1234'    => '',
			'+0 604 555 1234'   => '',
			'+1234567890123456' => '',
			'not a number'      => '',
		);

		$user = $this->user();

		foreach ( $numbers as $typed => $texted ) {
			update_user_meta( $user->ID, Force_2FA_Sms::META, $typed );

			$this->assertSame( $texted, Force_2FA_Sms::number( $user ), "Typed: $typed" );
		}
	}
}
