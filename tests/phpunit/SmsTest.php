<?php
/**
 * Text message codes.
 *
 * @package Force_2FA
 */

namespace Force_2FA\Tests;

use Force_2FA_Sms;
use Two_Factor_Core;
use WP_User;

/**
 * Twilio Verify is faked with pre_http_request. The Twilio settings are defined in bootstrap.php.
 */
final class SmsTest extends TestCase {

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
	 * Fake Twilio for every test. Two Factor loads the method's class when it lists the providers.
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
		unset( $_REQUEST[ Force_2FA_Sms::CODE_FIELD ], $_REQUEST[ Force_2FA_Sms::RESEND_FIELD ] );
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
	 * The Twilio settings add the method to Two Factor.
	 */
	public function test_method_is_offered_with_the_twilio_settings(): void {
		$this->assertArrayHasKey( 'Force_2FA_Sms', Two_Factor_Core::get_providers() );
	}

	/**
	 * Numbers are turned into +1XXXXXXXXXX or kept as international; anything else is invalid.
	 *
	 * @param string $saved    Number in the profile.
	 * @param string $expected Number texted, or '' when invalid.
	 */
	#[\PHPUnit\Framework\Attributes\TestWith( array( '604-555-1234', '+16045551234' ) )]
	#[\PHPUnit\Framework\Attributes\TestWith( array( '(604) 555 1234', '+16045551234' ) )]
	#[\PHPUnit\Framework\Attributes\TestWith( array( '1 604 555 1234', '+16045551234' ) )]
	#[\PHPUnit\Framework\Attributes\TestWith( array( '+1 (604) 555-1234', '+16045551234' ) )]
	#[\PHPUnit\Framework\Attributes\TestWith( array( '+44 20 7946 0958', '+442079460958' ) )]
	#[\PHPUnit\Framework\Attributes\TestWith( array( '', '' ) )]
	#[\PHPUnit\Framework\Attributes\TestWith( array( '555-1234', '' ) )]
	#[\PHPUnit\Framework\Attributes\TestWith( array( '2 604 555 1234', '' ) )]
	#[\PHPUnit\Framework\Attributes\TestWith( array( '+0 604 555 1234', '' ) )]
	#[\PHPUnit\Framework\Attributes\TestWith( array( '+1234567890123456', '' ) )]
	public function test_phone_number( string $saved, string $expected ): void {
		$this->assertSame( $expected, Force_2FA_Sms::phone_number( $this->user_with_phone( $saved ) ) );
	}

	/**
	 * Users without a valid number can't use the method.
	 */
	public function test_method_needs_a_valid_number(): void {
		$sms = Force_2FA_Sms::get_instance();

		$this->assertTrue( $sms->is_available_for_user( $this->user_with_phone( '604-555-1234' ) ) );
		$this->assertFalse( $sms->is_available_for_user( $this->user_with_phone( '555-1234' ) ) );
	}

	/**
	 * The login screen texts a code, then reuses it while it still works.
	 */
	public function test_login_screen_texts_one_code(): void {
		$user = $this->user_with_phone( '604-555-1234' );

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
		$user         = $this->user_with_phone( '604-555-1234' );
		$this->status = 'failed';

		$this->assertStringContainsString( 'could not be sent', $this->login_screen( $user ) );
		$this->login_screen( $user );

		$this->assertCount( 2, $this->requests );
	}

	/**
	 * "Resend Code" texts a new code and shows the form again.
	 */
	public function test_resend_texts_a_new_code(): void {
		$user = $this->user_with_phone( '604-555-1234' );
		$sms  = Force_2FA_Sms::get_instance();

		$this->assertFalse( $sms->pre_process_authentication( $user ) );
		$this->assertCount( 0, $this->requests );

		$_REQUEST[ Force_2FA_Sms::RESEND_FIELD ] = '1';

		$this->assertTrue( $sms->pre_process_authentication( $user ) );
		$this->assertCount( 1, $this->requests );
	}

	/**
	 * Twilio checks the code, and only "approved" passes.
	 */
	public function test_code_is_checked_by_twilio(): void {
		$user = $this->user_with_phone( '604-555-1234' );
		$sms  = Force_2FA_Sms::get_instance();

		set_transient( Force_2FA_Sms::SENT_TRANSIENT . $user->ID, 1 );
		$_REQUEST[ Force_2FA_Sms::CODE_FIELD ] = '123 456';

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
		$this->assertFalse( Force_2FA_Sms::get_instance()->validate_authentication( $this->user_with_phone( '604-555-1234' ) ) );
		$this->assertCount( 0, $this->requests );
	}

	/**
	 * A new user with this number in their profile.
	 *
	 * @param string $phone Mobile number.
	 */
	private function user_with_phone( string $phone ): WP_User {
		$user = $this->user();
		update_user_meta( $user->ID, FORCE_2FA_PHONE_META, $phone );

		return $user;
	}

	/**
	 * The method's part of the login screen.
	 *
	 * @param WP_User $user User logging in.
	 */
	private function login_screen( WP_User $user ): string {
		ob_start();
		Force_2FA_Sms::get_instance()->authentication_page( $user );

		return (string) ob_get_clean();
	}
}
