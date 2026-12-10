<?php
/**
 * The Text Message method in Two Factor.
 *
 * @package Force_2FA
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-force-2fa-twilio.php';

/**
 * Texts login codes to the mobile number the user entered in their Two-Factor settings.
 */
final class Force_2FA_Sms_Provider extends Two_Factor_Provider {

	/**
	 * Login form field for the code.
	 */
	const CODE_FIELD = 'two-factor-sms-code';

	/**
	 * Login form button that texts a new code.
	 */
	const RESEND_FIELD = 'two-factor-sms-resend';

	/**
	 * How long a texted code works, as in Twilio Verify.
	 */
	const CODE_LIFETIME = 10 * MINUTE_IN_SECONDS;

	/**
	 * REST namespace for confirming the number in the settings.
	 */
	const REST_NAMESPACE = 'force-2fa/v1';

	/**
	 * Codes the settings may text per user in an hour.
	 */
	const CODES_PER_HOUR = 5;

	/**
	 * Transient, per user ID, counting the codes the settings texted this hour.
	 */
	const CODES_TRANSIENT = 'force_2fa_sms_codes_';

	/**
	 * Register hooks.
	 */
	protected function __construct() {
		add_action( 'two_factor_user_options_' . __CLASS__, array( $this, 'user_options' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );

		parent::__construct();
	}

	/**
	 * Routes that text a code to a new number and save the number once the code is right.
	 */
	public function register_rest_routes(): void {
		$fields = array(
			'user_id' => array(
				'required' => true,
				'type'     => 'integer',
			),
			'number'  => array(
				'required' => true,
				'type'     => 'string',
			),
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/sms/code',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'rest_text_code' ),
				'permission_callback' => array( $this, 'rest_can_change_number' ),
				'args'                => $fields,
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/sms/number',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'rest_save_number' ),
				'permission_callback' => array( $this, 'rest_can_change_number' ),
				'args'                => $fields + array(
					'code' => array(
						'required' => true,
						'type'     => 'string',
					),
				),
			)
		);
	}

	/**
	 * Same rule as Two Factor's own settings: the user can be edited and entered a code recently.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return bool|WP_Error
	 */
	public function rest_can_change_number( WP_REST_Request $request ) {
		return Two_Factor_Core::rest_api_can_edit_user_and_update_two_factor_options( (int) $request['user_id'] );
	}

	/**
	 * Text a code to the number typed in the settings.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, string>|WP_Error
	 */
	public function rest_text_code( WP_REST_Request $request ) {
		$number = Force_2FA_Sms::format( (string) $request['number'] );
		$counts = self::CODES_TRANSIENT . (int) $request['user_id'];
		$texted = (int) get_transient( $counts );

		if ( '' === $number ) {
			return new WP_Error( 'force_2fa_sms_invalid_number', __( 'This number is not valid. Without a country code it needs 10 digits.', 'force-email-two-factor' ), array( 'status' => 400 ) );
		}

		if ( $texted >= self::CODES_PER_HOUR ) {
			return new WP_Error( 'force_2fa_sms_too_many_codes', __( 'Too many codes were texted. Try again in an hour.', 'force-email-two-factor' ), array( 'status' => 429 ) );
		}

		if ( ! Force_2FA_Twilio::text_code( $number ) ) {
			return new WP_Error( 'force_2fa_sms_not_sent', __( 'The text message could not be sent. Check the number and try again.', 'force-email-two-factor' ), array( 'status' => 502 ) );
		}

		set_transient( $counts, $texted + 1, HOUR_IN_SECONDS );

		return array(
			/* translators: %s: last four digits of the mobile number */
			'message' => sprintf( __( 'A verification code has been texted to your mobile number ending in %s.', 'force-email-two-factor' ), substr( $number, -4 ) ),
		);
	}

	/**
	 * Save the number and turn the method on once the texted code is right.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, string>|WP_Error
	 */
	public function rest_save_number( WP_REST_Request $request ) {
		$user_id = (int) $request['user_id'];
		$number  = Force_2FA_Sms::format( (string) $request['number'] );
		$code    = (string) preg_replace( '/\s+/', '', (string) $request['code'] );

		if ( '' === $number || '' === $code || ! Force_2FA_Twilio::code_is_right( $number, $code ) ) {
			return new WP_Error( 'force_2fa_sms_wrong_code', __( 'The code is not right. Check it or text a new one.', 'force-email-two-factor' ), array( 'status' => 400 ) );
		}

		update_user_meta( $user_id, Force_2FA_Sms::META, $number );
		delete_transient( Force_2FA_Sms::SENT_TRANSIENT . $user_id );
		Two_Factor_Core::enable_provider_for_user( $user_id, __CLASS__ );

		return array(
			'message' => __( 'Your number is confirmed and Text Message is on.', 'force-email-two-factor' ),
		);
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
		$sent = (bool) get_transient( Force_2FA_Sms::SENT_TRANSIENT . $user->ID );

		if ( ! $sent ) {
			$sent = $this->send_code( $user );
		}

		$last_digits    = substr( Force_2FA_Sms::number( $user ), -4 );
		$providers      = Two_Factor_Core::get_available_providers_for_user( $user );
		$email_fallback = is_array( $providers ) && isset( $providers[ Force_2FA_Providers::EMAIL ] );

		require_once ABSPATH . 'wp-admin/includes/template.php';
		include __DIR__ . '/views/html-sms-login.php';
	}

	/**
	 * On "Resend Code", forget the sent code so the form that Two Factor shows next texts a new one.
	 *
	 * @param WP_User $user User logging in.
	 * @return bool Whether to show the code form again instead of checking a code.
	 */
	public function pre_process_authentication( $user ): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Two Factor checks its login nonce first.
		if ( ! isset( $_REQUEST[ self::RESEND_FIELD ] ) ) {
			return false;
		}

		delete_transient( Force_2FA_Sms::SENT_TRANSIENT . $user->ID );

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

		if ( ! $code || ! Force_2FA_Twilio::code_is_right( Force_2FA_Sms::number( $user ), $code ) ) {
			return false;
		}

		delete_transient( Force_2FA_Sms::SENT_TRANSIENT . $user->ID );

		return true;
	}

	/**
	 * Only users with a valid mobile number can use this method.
	 *
	 * @param WP_User $user User.
	 * @return bool
	 */
	public function is_available_for_user( $user ): bool {
		return '' !== Force_2FA_Sms::number( $user );
	}

	/**
	 * The mobile number field in the user's Two-Factor settings.
	 *
	 * @param WP_User $user User being edited.
	 */
	public function user_options( WP_User $user ): void {
		wp_enqueue_script( 'force-2fa-sms-options', plugins_url( 'js/sms-options.js', __FILE__ ), array( 'wp-api-fetch' ), FORCE_2FA_VERSION, true );

		$saved = (string) get_user_meta( $user->ID, Force_2FA_Sms::META, true );

		include __DIR__ . '/views/html-sms-options.php';
	}

	/**
	 * Text a code to the user and remember that it went out.
	 *
	 * @param WP_User $user User logging in.
	 * @return bool Whether the text message went out.
	 */
	private function send_code( WP_User $user ): bool {
		if ( ! Force_2FA_Twilio::text_code( Force_2FA_Sms::number( $user ) ) ) {
			return false;
		}

		set_transient( Force_2FA_Sms::SENT_TRANSIENT . $user->ID, 1, self::CODE_LIFETIME );

		return true;
	}
}
