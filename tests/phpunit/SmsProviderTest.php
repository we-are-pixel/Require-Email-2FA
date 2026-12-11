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
use WP_REST_Request;
use WP_REST_Response;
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
	 * Clear the login form fields a test set and log out.
	 */
	protected function tearDown(): void {
		unset( $_REQUEST[ Force_2FA_Sms_Provider::CODE_FIELD ], $_REQUEST[ Force_2FA_Sms_Provider::RESEND_FIELD ] );
		wp_set_current_user( 0 );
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
		$this->assertSame( array( 'Authorization' => 'Basic ' . base64_encode( 'SKtest:secret' ) ), $this->requests[0]['args']['headers'] );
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
	 * After a failed text, the screen points to email only for users who have Email.
	 */
	public function test_failed_text_points_to_email_only_when_the_user_has_it(): void {
		$this->status = 'failed';

		$this->assertStringContainsString( 'get one by email', $this->login_screen( $this->user_with_number( '604-555-1234' ) ) );

		$this->policy()->save_scope( 'manage_options' );

		$this->assertStringContainsString( 'use another method', $this->login_screen( $this->user_with_number( '604-555-1234' ) ) );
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
	 * Another SMS service from the force_2fa_sms_service filter replaces Twilio.
	 */
	public function test_another_sms_service_replaces_twilio(): void {
		require_once __DIR__ . '/../fixtures/sms-service.php';
		$service = new Fake_Sms_Service();
		$user    = $this->user_with_number( '604-555-1234' );
		$this->filter_value( 'force_2fa_sms_service', $service );

		$this->login_screen( $user );
		$_REQUEST[ Force_2FA_Sms_Provider::CODE_FIELD ] = '123456';

		$this->assertSame( array( '+16045551234' ), $service->texted );
		$this->assertTrue( Force_2FA_Sms_Provider::get_instance()->validate_authentication( $user ) );
		$this->assertCount( 0, $this->requests );
	}

	/**
	 * The settings show the saved number and load the script that confirms a new one.
	 */
	public function test_settings_show_the_number_field(): void {
		$user = $this->user_with_number( '+16045551234' );

		ob_start();
		Force_2FA_Sms_Provider::get_instance()->user_options( $user );
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'id="force-2fa-sms-number" value="+16045551234"', $html );
		$this->assertStringContainsString( 'data-user-id="' . $user->ID . '"', $html );
		$this->assertTrue( wp_script_is( 'force-2fa-sms-options' ) );
	}

	/**
	 * The settings text a code to a new number.
	 */
	public function test_settings_text_a_code_to_a_new_number(): void {
		$response = $this->rest( 'code', $this->user_who_can_change_settings(), array( 'number' => '604 555 1234' ) );

		$this->assertSame( 200, $response->get_status() );
		$this->assertStringContainsString( 'ending in 1234', $response->get_data()['message'] );
		$this->assertSame( 'https://verify.twilio.com/v2/Services/VAtest/Verifications', $this->requests[0]['url'] );
		$this->assertSame( '+16045551234', $this->requests[0]['args']['body']['To'] );
	}

	/**
	 * The settings text at most a few codes an hour per user.
	 */
	public function test_settings_text_a_few_codes_an_hour(): void {
		$user = $this->user_who_can_change_settings();

		for ( $i = 0; $i < Force_2FA_Sms_Provider::CODES_PER_HOUR; $i++ ) {
			$this->rest( 'code', $user, array( 'number' => '604 555 1234' ) );
		}

		$this->assertSame( 429, $this->rest( 'code', $user, array( 'number' => '604 555 1234' ) )->get_status() );
		$this->assertCount( Force_2FA_Sms_Provider::CODES_PER_HOUR, $this->requests );
	}

	/**
	 * A failed Twilio call is logged with Twilio's error code.
	 */
	public function test_failed_twilio_call_is_logged(): void {
		$log      = (string) tempnam( sys_get_temp_dir(), 'force-2fa-log' );
		$previous = (string) ini_set( 'error_log', $log );

		$this->filter(
			'pre_http_request',
			function (): array {
				return array(
					'response' => array( 'code' => 401 ),
					'body'     => '{"code":20003,"status":401}',
				);
			}
		);

		$page = $this->login_screen( $this->user_with_number( '604-555-1234' ) );
		ini_set( 'error_log', $previous );

		$this->assertStringContainsString( 'could not be sent', $page );
		$this->assertStringContainsString( 'Twilio Verifications failed (HTTP 401, Twilio error 20003)', (string) file_get_contents( $log ) );
	}

	/**
	 * An invalid number is refused before anything is texted.
	 */
	public function test_invalid_number_is_refused(): void {
		$response = $this->rest( 'code', $this->user_who_can_change_settings(), array( 'number' => 'not a number' ) );

		$this->assertSame( 400, $response->get_status() );
		$this->assertSame( 'force_2fa_sms_invalid_number', $response->as_error()->get_error_code() );
		$this->assertCount( 0, $this->requests );
	}

	/**
	 * The number is saved, and the method turned on, only with the right code.
	 */
	public function test_number_is_saved_once_the_code_is_right(): void {
		$user   = $this->user_who_can_change_settings();
		$fields = array(
			'number' => '604 555 1234',
			'code'   => '123456',
		);
		set_transient( Force_2FA_Sms::SENT_TRANSIENT . $user->ID, 1 );

		$this->assertSame( 400, $this->rest( 'number', $user, $fields )->get_status() );
		$this->assertSame( '', get_user_meta( $user->ID, Force_2FA_Sms::META, true ) );

		$this->status = 'approved';

		$this->assertSame( 200, $this->rest( 'number', $user, $fields )->get_status() );
		$this->assertSame( '+16045551234', get_user_meta( $user->ID, Force_2FA_Sms::META, true ) );
		$this->assertContains( 'Force_2FA_Sms_Provider', Two_Factor_Core::get_enabled_providers_for_user( $user ) );
		$this->assertFalse( get_transient( Force_2FA_Sms::SENT_TRANSIENT . $user->ID ) );
	}

	/**
	 * Users can't change someone else's number.
	 */
	public function test_number_of_another_user_is_not_changed(): void {
		$current = $this->user_who_can_change_settings();

		$response = $this->rest( 'code', $this->user(), array( 'number' => '604 555 1234' ), $current );

		$this->assertSame( 403, $response->get_status() );
		$this->assertCount( 0, $this->requests );
	}

	/**
	 * Like Two Factor's own settings, the number can't change without a recent code.
	 */
	public function test_number_needs_a_recent_code(): void {
		$response = $this->rest( 'code', $this->user(), array( 'number' => '604 555 1234' ) );

		$this->assertSame( 'revalidation_required', $response->as_error()->get_error_code() );
		$this->assertCount( 0, $this->requests );
	}

	/**
	 * A subscriber outside the scope doesn't use two-factor yet, so Two Factor lets them change settings.
	 */
	private function user_who_can_change_settings(): WP_User {
		$this->policy()->save_scope( 'manage_options' );

		return $this->user();
	}

	/**
	 * Call one of the settings routes.
	 *
	 * @param string                $route   "code" or "number".
	 * @param WP_User               $owner   User whose number it is.
	 * @param array<string, string> $fields  Other request fields.
	 * @param WP_User|null          $current User calling the route, the owner by default.
	 */
	private function rest( string $route, WP_User $owner, array $fields, ?WP_User $current = null ): WP_REST_Response {
		wp_set_current_user( ( $current ?? $owner )->ID );

		$request = new WP_REST_Request( 'POST', '/' . Force_2FA_Sms_Provider::REST_NAMESPACE . '/sms/' . $route );
		$request->set_body_params( array( 'user_id' => $owner->ID ) + $fields );

		return rest_do_request( $request );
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
