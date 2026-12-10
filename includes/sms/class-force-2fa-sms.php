<?php
/**
 * Optional text message codes through Twilio Verify.
 *
 * @package Force_2FA
 */

defined( 'ABSPATH' ) || exit;

/**
 * Turns on text message codes when the Twilio keys are in wp-config.php.
 */
final class Force_2FA_Sms {

	/**
	 * Settings in wp-config.php that turn on text message codes.
	 */
	const TWILIO_SETTINGS = array( 'FORCE_2FA_TWILIO_API_KEY', 'FORCE_2FA_TWILIO_API_SECRET', 'FORCE_2FA_TWILIO_SERVICE_SID' );

	/**
	 * User meta with the mobile number the user confirmed with a texted code.
	 */
	const META = '_force_2fa_sms_phone';

	/**
	 * Transient, per user ID, kept while a code texted to the user still works.
	 */
	const SENT_TRANSIENT = 'force_2fa_sms_sent_';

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
	 * The user's mobile number as +16045551234, or '' when it is missing or invalid.
	 *
	 * @param WP_User $user User.
	 * @return string
	 */
	public static function number( WP_User $user ): string {
		return self::format( (string) get_user_meta( $user->ID, self::META, true ) );
	}

	/**
	 * A typed number as +16045551234, or '' when it is not a valid number.
	 *
	 * @param string $number Number as typed.
	 * @return string
	 */
	public static function format( string $number ): string {
		$number = trim( $number );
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
