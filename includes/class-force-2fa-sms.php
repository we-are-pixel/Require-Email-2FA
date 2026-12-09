<?php
/**
 * Text message codes through Twilio Verify.
 *
 * @package Force_2FA
 */

defined( 'ABSPATH' ) || exit;

/**
 * Texts login codes to the mobile number in the user's profile.
 */
final class Force_2FA_Sms extends Two_Factor_Provider {

	/**
	 * Login form field for the code.
	 */
	const CODE_FIELD = 'two-factor-sms-code';

	/**
	 * Login form button that texts a new code.
	 */
	const RESEND_FIELD = 'two-factor-sms-resend';

	/**
	 * Transient, per user ID, kept while a texted code still works.
	 */
	const SENT_TRANSIENT = 'force_2fa_sms_sent_';

	/**
	 * How long a texted code works, as in Twilio Verify.
	 */
	const CODE_LIFETIME = 10 * MINUTE_IN_SECONDS;

	/**
	 * Twilio Verify endpoint: service SID, then "Verifications" or "VerificationCheck".
	 */
	const VERIFY_URL = 'https://verify.twilio.com/v2/Services/%s/%s';

	/**
	 * Register hooks.
	 */
	protected function __construct() {
		add_action( 'two_factor_user_options_' . __CLASS__, array( $this, 'user_options' ) );

		parent::__construct();
	}

	/**
	 * Name of the method.
	 *
	 * @return string
	 */
	public function get_label(): string {
		return __( 'Text Message', 'force-email-two-factor' );
	}

	/**
	 * Link text for switching to this method on the login screen.
	 *
	 * @return string
	 */
	public function get_alternative_provider_label(): string {
		return __( 'Text a code to my phone', 'force-email-two-factor' );
	}

	/**
	 * Text a code unless one still works, then show the code form.
	 *
	 * @param WP_User $user User logging in.
	 */
	public function authentication_page( $user ): void {
		$sent = (bool) get_transient( self::SENT_TRANSIENT . $user->ID );

		if ( ! $sent ) {
			$sent = $this->send_code( $user );
		}

		$last_digits = substr( self::phone_number( $user ), -4 );

		require_once ABSPATH . 'wp-admin/includes/template.php';
		include __DIR__ . '/views/html-sms-login.php';
	}

	/**
	 * Text a new code when the user asks for one.
	 *
	 * @param WP_User $user User logging in.
	 * @return bool Whether to show the code form again instead of checking a code.
	 */
	public function pre_process_authentication( $user ): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Two Factor checks its login nonce first.
		if ( ! isset( $_REQUEST[ self::RESEND_FIELD ] ) ) {
			return false;
		}

		$this->send_code( $user );

		return true;
	}

	/**
	 * Check the entered code with Twilio.
	 *
	 * @param WP_User $user User logging in.
	 * @return bool
	 */
	public function validate_authentication( $user ): bool {
		$code = self::sanitize_code_from_request( self::CODE_FIELD );

		if ( ! $code ) {
			return false;
		}

		$status = $this->twilio_status(
			'VerificationCheck',
			array(
				'To'   => self::phone_number( $user ),
				'Code' => $code,
			)
		);

		if ( 'approved' !== $status ) {
			return false;
		}

		delete_transient( self::SENT_TRANSIENT . $user->ID );

		return true;
	}

	/**
	 * Only users with a valid mobile number can use this method.
	 *
	 * @param WP_User $user User.
	 * @return bool
	 */
	public function is_available_for_user( $user ): bool {
		return '' !== self::phone_number( $user );
	}

	/**
	 * Say in the user's Two-Factor settings where the codes go.
	 *
	 * @param WP_User $user User being edited.
	 */
	public function user_options( WP_User $user ): void {
		$number = self::phone_number( $user );

		if ( '' === $number ) {
			$text = __( 'Add a mobile number to your profile to get codes by text message.', 'force-email-two-factor' );
		} else {
			/* translators: %s: last four digits of the mobile number */
			$text = sprintf( __( 'Codes go to the mobile number ending in %s from your profile.', 'force-email-two-factor' ), substr( $number, -4 ) );
		}

		printf( '<p>%s</p>', esc_html( $text ) );
	}

	/**
	 * The user's mobile number as +16045551234, or '' when it is missing or invalid. Numbers without a country code get +1.
	 *
	 * @param WP_User $user User.
	 * @return string
	 */
	public static function phone_number( WP_User $user ): string {
		$value  = get_user_meta( $user->ID, FORCE_2FA_PHONE_META, true );
		$number = is_scalar( $value ) ? trim( (string) $value ) : '';
		$digits = (string) preg_replace( '/\D/', '', $number );

		if ( 0 === strpos( $number, '+' ) ) {
			$number = '+' . $digits;
		} elseif ( 10 === strlen( $digits ) ) {
			$number = '+1' . $digits;
		} elseif ( 11 === strlen( $digits ) && '1' === $digits[0] ) {
			$number = '+' . $digits;
		}

		return preg_match( '/^\+[1-9]\d{1,14}$/', $number ) ? $number : '';
	}

	/**
	 * Text a code to the user and remember that it went out.
	 *
	 * @param WP_User $user User logging in.
	 * @return bool Whether the text message went out.
	 */
	private function send_code( WP_User $user ): bool {
		$status = $this->twilio_status(
			'Verifications',
			array(
				'To'      => self::phone_number( $user ),
				'Channel' => 'sms',
			)
		);

		if ( 'pending' !== $status ) {
			return false;
		}

		set_transient( self::SENT_TRANSIENT . $user->ID, 1, self::CODE_LIFETIME );

		return true;
	}

	/**
	 * Call Twilio Verify and return the verification status, or '' when the call failed.
	 *
	 * @param string                $endpoint "Verifications" or "VerificationCheck".
	 * @param array<string, string> $body     Request fields.
	 * @return string
	 */
	private function twilio_status( string $endpoint, array $body ): string {
		$response = wp_remote_post(
			sprintf( self::VERIFY_URL, FORCE_2FA_TWILIO_SERVICE_SID, $endpoint ),
			array(
				'headers' => array(
					// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP Basic auth.
					'Authorization' => 'Basic ' . base64_encode( FORCE_2FA_TWILIO_ACCOUNT_SID . ':' . FORCE_2FA_TWILIO_AUTH_TOKEN ),
				),
				'body'    => $body,
			)
		);

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		return isset( $data['status'] ) && is_string( $data['status'] ) ? $data['status'] : '';
	}
}
