<?php
/**
 * Optional text message codes through Twilio Verify.
 *
 * @package Force_2FA
 */

defined( 'ABSPATH' ) || exit;

/**
 * Turns on text message codes when the Twilio keys are in wp-config.php, and saves the numbers users enter.
 */
final class Force_2FA_Sms {

	/**
	 * Settings in wp-config.php that turn on text message codes.
	 */
	const TWILIO_SETTINGS = array( 'FORCE_2FA_TWILIO_ACCOUNT_SID', 'FORCE_2FA_TWILIO_AUTH_TOKEN', 'FORCE_2FA_TWILIO_SERVICE_SID' );

	/**
	 * User meta with the number as the user typed it.
	 */
	const META = '_force_2fa_sms_phone';

	/**
	 * Transient, per user ID, kept while a code texted to the user still works.
	 */
	const SENT_TRANSIENT = 'force_2fa_sms_sent_';

	/**
	 * Form field for the number.
	 */
	const FIELD = 'force_2fa_sms_phone';

	/**
	 * Form field with the ID of the user whose number it is.
	 */
	const USER_FIELD = 'force_2fa_sms_phone_user';

	/**
	 * Nonce field and action.
	 */
	const NONCE = 'force_2fa_sms_phone_nonce';

	/**
	 * Register hooks, only when all the Twilio keys are set.
	 */
	public function __construct() {
		foreach ( self::TWILIO_SETTINGS as $setting ) {
			if ( ! defined( $setting ) ) {
				return;
			}
		}

		add_filter( 'two_factor_providers', array( $this, 'add_provider' ) );
		add_action( 'init', array( $this, 'save_number' ) );
	}

	/**
	 * Add the Text Message method to Two Factor.
	 *
	 * @param mixed $providers Provider classes mapped to their files.
	 * @return mixed
	 */
	public function add_provider( $providers ) {
		if ( is_array( $providers ) ) {
			$providers[ Force_2FA_Sms_Provider::class ] = __DIR__ . '/class-force-2fa-sms-provider.php';
		}

		return $providers;
	}

	/**
	 * Save the number from Two Factor's settings, in wp-admin or a theme, under Two Factor's rules for changing them.
	 */
	public function save_number(): void {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE ] ) ), self::NONCE ) ) {
			return;
		}

		$user_id = isset( $_POST[ self::USER_FIELD ] ) ? absint( $_POST[ self::USER_FIELD ] ) : 0;

		if ( ! isset( $_POST[ self::FIELD ] ) || ! current_user_can( 'edit_user', $user_id ) || ! class_exists( 'Two_Factor_Core' ) || ! Two_Factor_Core::current_user_can_update_two_factor_options( 'save' ) ) {
			return;
		}

		$number = sanitize_text_field( wp_unslash( $_POST[ self::FIELD ] ) );

		if ( get_user_meta( $user_id, self::META, true ) === $number ) {
			return;
		}

		update_user_meta( $user_id, self::META, $number );
		delete_transient( self::SENT_TRANSIENT . $user_id );
	}

	/**
	 * The user's mobile number as +16045551234, or '' when it is missing or invalid.
	 *
	 * @param WP_User $user User.
	 * @return string
	 */
	public static function number( WP_User $user ): string {
		$number = trim( (string) get_user_meta( $user->ID, self::META, true ) );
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
}
