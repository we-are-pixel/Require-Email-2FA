<?php
/**
 * Text message codes: turning them on and saving users' numbers.
 *
 * @package Force_2FA
 */

namespace Force_2FA\Tests;

use Force_2FA_Sms;
use Two_Factor_Core;
use WP_User;

/**
 * The Twilio keys are defined in bootstrap.php, so text message codes are on in these tests.
 */
final class SmsTest extends TestCase {

	/**
	 * Clear the form a test posted and log out.
	 */
	protected function tearDown(): void {
		unset( $_POST[ Force_2FA_Sms::FIELD ], $_POST[ Force_2FA_Sms::USER_FIELD ], $_POST[ Force_2FA_Sms::NONCE ] );
		wp_set_current_user( 0 );
		parent::tearDown();
	}

	/**
	 * With the Twilio keys, Two Factor offers the Text Message method.
	 */
	public function test_text_message_method_is_offered(): void {
		$this->assertArrayHasKey( 'Force_2FA_Sms_Provider', Two_Factor_Core::get_providers() );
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
		);

		$user = $this->user();

		foreach ( $numbers as $typed => $texted ) {
			update_user_meta( $user->ID, Force_2FA_Sms::META, $typed );

			$this->assertSame( $texted, Force_2FA_Sms::number( $user ), "Typed: $typed" );
		}
	}

	/**
	 * Users save their own number.
	 */
	public function test_user_saves_their_number(): void {
		$user = $this->user_who_can_change_settings();

		$this->post_number( $user, $user, true );

		$this->assertSame( '604 555 1234', get_user_meta( $user->ID, Force_2FA_Sms::META, true ) );
	}

	/**
	 * A new number gets a new code at the next login, not the one texted to the old number.
	 */
	public function test_new_number_forgets_the_sent_code(): void {
		$user = $this->user_who_can_change_settings();
		set_transient( Force_2FA_Sms::SENT_TRANSIENT . $user->ID, 1 );

		$this->post_number( $user, $user, true );

		$this->assertFalse( get_transient( Force_2FA_Sms::SENT_TRANSIENT . $user->ID ) );
	}

	/**
	 * Without a valid nonce nothing is saved.
	 */
	public function test_number_needs_a_valid_nonce(): void {
		$user = $this->user_who_can_change_settings();

		$this->post_number( $user, $user, false );

		$this->assertSame( '', get_user_meta( $user->ID, Force_2FA_Sms::META, true ) );
	}

	/**
	 * Users can't change someone else's number.
	 */
	public function test_number_of_another_user_is_not_saved(): void {
		$other = $this->user();

		$this->post_number( $this->user_who_can_change_settings(), $other, true );

		$this->assertSame( '', get_user_meta( $other->ID, Force_2FA_Sms::META, true ) );
	}

	/**
	 * Like Two Factor's own settings, the number can't change without a recent code.
	 */
	public function test_number_needs_a_recent_code(): void {
		$user = $this->user();

		$this->post_number( $user, $user, true );

		$this->assertSame( '', get_user_meta( $user->ID, Force_2FA_Sms::META, true ) );
	}

	/**
	 * A subscriber outside the scope doesn't use two-factor yet, so Two Factor lets them change settings.
	 */
	private function user_who_can_change_settings(): WP_User {
		$this->policy()->save_scope( 'manage_options' );

		return $this->user();
	}

	/**
	 * Submit the number 604 555 1234 as one user, for the given owner.
	 *
	 * @param WP_User $current     User submitting the form.
	 * @param WP_User $owner       User whose number it is.
	 * @param bool    $valid_nonce Whether to send a valid nonce.
	 */
	private function post_number( WP_User $current, WP_User $owner, bool $valid_nonce ): void {
		wp_set_current_user( $current->ID );

		$_POST[ Force_2FA_Sms::FIELD ]      = '604 555 1234';
		$_POST[ Force_2FA_Sms::USER_FIELD ] = (string) $owner->ID;
		$_POST[ Force_2FA_Sms::NONCE ]      = $valid_nonce ? wp_create_nonce( Force_2FA_Sms::NONCE ) : 'forged';

		( new Force_2FA_Sms() )->save_number();
	}
}
