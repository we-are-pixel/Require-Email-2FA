<?php
/**
 * The Text Message method on the login screen and in the settings.
 *
 * @package Force_2FA
 */

namespace Force_2FA\Tests;

use Force_2FA_Sms;
use Force_2FA_Sms_Provider;
use Two_Factor_Core;
use WP_User;

/**
 * Twilio is faked: every request is recorded and answered with $this->status.
 */
final class SmsProviderTest extends TestCase {

	/**
	 * Status the fake Twilio answers with.
	 *
	 * @var string
	 */
	private $status = 'pending';

	/**
	 * Requests sent to the fake Twilio.
	 *
	 * @var array<int, array{url: string, args: array<string, mixed>}>
	 */
	private $requests = array();

	/**
	 * Fake Twilio. Listing the providers makes Two Factor load the method's class.
	 */
	protected function setUp(): void {
		parent::setUp();
		$this->filter( 'pre_http_request', array( $this, 'fake_twilio' ), 3 );
		Two_Factor_Core::get_providers();
	}

	/**
	 * Clear the login form fields a test set.
	 */
	protected function tearDown(): void {
		unset( $_REQUEST[ Force_2FA_Sms_Provider::CODE_FIELD ], $_REQUEST[ Force_2FA_Sms_Provider::RESEND_FIELD ] );
		parent::tearDown();
	}

	/**
	 * Record the request and answer with $this->status.
	 *
	 * @param mixed                $response Response so far.
	 * @param array<string, mixed> $args     Request arguments.
	 * @param string               $url      Request URL.
	 * @return array<string, mixed>
	 */
	public function fake_twilio( $response, array $args, string $url ): array {
		$this->requests[] = array(
			'url'  => $url,
			'args' => $args,
		);

		return array(
			'response' => array( 'code' => 200 ),
			'body'     => (string) wp_json_encode( array( 'status' => $this->status ) ),
		);
	}

	/**
	 * Users without a valid number can't use the method.
	 */
	public function test_method_needs_a_valid_number(): void {
		$sms = Force_2FA_Sms_Provider::get_instance();

		$this->assertTrue( $sms->is_available_for_user( $this->user_with_number( '604-555-1234' ) ) );
		$this->assertFalse( $sms->is_available_for_user( $this->user_with_number( '555-1234' ) ) );
	}

	/**
	 * The login screen texts a code, then reuses it while it still works.
	 */
	public function test_login_screen_texts_one_code(): void {
		$user = $this->user_with_number( '604-555-1234' );

		$this->assertStringContainsString( 'ending in 1234', $this->login_screen( $user ) );
		$this->login_screen( $user );

		$this->assertCount( 1, $this->requests );
		$this->assertSame( 'https://verify.twilio.com/v2/Services/VAtest/Verifications', $this->requests[0]['url'] );
		$this->assertSame(
			array(
				'To'      => '+16045551234',
				'Channel' => 'sms',
			),
			$this->requests[0]['args']['body']
		);
		$this->assertSame( array( 'Authorization' => 'Basic ' . base64_encode( 'ACtest:token' ) ), $this->requests[0]['args']['headers'] );
	}

	/**
	 * When Twilio refuses, the user is told and the next visit tries again.
	 */
	public function test_failed_text_is_reported(): void {
		$user         = $this->user_with_number( '604-555-1234' );
		$this->status = 'failed';

		$this->assertStringContainsString( 'could not be sent', $this->login_screen( $user ) );
		$this->login_screen( $user );

		$this->assertCount( 2, $this->requests );
	}

	/**
	 * "Resend Code" shows the form again, and the form texts a new code.
	 */
	public function test_resend_texts_a_new_code(): void {
		$user = $this->user_with_number( '604-555-1234' );
		$sms  = Force_2FA_Sms_Provider::get_instance();
		$this->login_screen( $user );

		$this->assertFalse( $sms->pre_process_authentication( $user ) );

		$_REQUEST[ Force_2FA_Sms_Provider::RESEND_FIELD ] = '1';

		$this->assertTrue( $sms->pre_process_authentication( $user ) );
		$this->login_screen( $user );
		$this->assertCount( 2, $this->requests );
	}

	/**
	 * Twilio checks the code, and only "approved" passes.
	 */
	public function test_code_is_checked_by_twilio(): void {
		$user = $this->user_with_number( '604-555-1234' );
		$sms  = Force_2FA_Sms_Provider::get_instance();

		set_transient( Force_2FA_Sms::SENT_TRANSIENT . $user->ID, 1 );
		$_REQUEST[ Force_2FA_Sms_Provider::CODE_FIELD ] = '123 456';

		$this->assertFalse( $sms->validate_authentication( $user ) );

		$this->status = 'approved';

		$this->assertTrue( $sms->validate_authentication( $user ) );
		$this->assertSame( 'https://verify.twilio.com/v2/Services/VAtest/VerificationCheck', $this->requests[1]['url'] );
		$this->assertSame(
			array(
				'To'   => '+16045551234',
				'Code' => '123456',
			),
			$this->requests[1]['args']['body']
		);
		$this->assertFalse( get_transient( Force_2FA_Sms::SENT_TRANSIENT . $user->ID ) );
	}

	/**
	 * An empty code fails without calling Twilio.
	 */
	public function test_empty_code_fails(): void {
		$this->assertFalse( Force_2FA_Sms_Provider::get_instance()->validate_authentication( $this->user_with_number( '604-555-1234' ) ) );
		$this->assertCount( 0, $this->requests );
	}

	/**
	 * The settings show the number field and say when the number is invalid.
	 */
	public function test_settings_show_the_number_field(): void {
		$user = $this->user_with_number( '555-1234' );

		ob_start();
		Force_2FA_Sms_Provider::get_instance()->user_options( $user );
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'name="force_2fa_sms_phone" value="555-1234"', $html );
		$this->assertStringContainsString( 'name="force_2fa_sms_phone_nonce"', $html );
		$this->assertStringContainsString( 'not valid', $html );
	}

	/**
	 * A new user with this number in their Text Message settings.
	 *
	 * @param string $number Mobile number.
	 */
	private function user_with_number( string $number ): WP_User {
		$user = $this->user();
		update_user_meta( $user->ID, Force_2FA_Sms::META, $number );

		return $user;
	}

	/**
	 * The method's part of the login screen.
	 *
	 * @param WP_User $user User logging in.
	 */
	private function login_screen( WP_User $user ): string {
		ob_start();
		Force_2FA_Sms_Provider::get_instance()->authentication_page( $user );

		return (string) ob_get_clean();
	}
}
