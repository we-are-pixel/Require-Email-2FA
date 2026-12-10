<?php
/**
 * Optional text message codes.
 *
 * @package Force_2FA
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/interface-force-2fa-sms-service.php';
require_once __DIR__ . '/class-force-2fa-twilio.php';

/**
 * Turns on text message codes when an SMS service is set up: Twilio by default, or another one through a filter.
 */
final class Force_2FA_Sms {

	/**
	 * User meta with the mobile number the user confirmed with a texted code.
	 */
	const META = '_force_2fa_sms_phone';

	/**
	 * Transient, per user ID, kept while a code texted to the user still works.
	 */
	const SENT_TRANSIENT = 'force_2fa_sms_sent_';

	/**
	 * Register hooks.
	 */
	public function __construct() {
		add_filter( 'two_factor_providers', array( $this, 'add_provider' ) );
	}

	/**
	 * Add the Text Message method to Two Factor, only when an SMS service is set up.
	 *
	 * @param mixed $providers Provider classes mapped to their files.
	 * @return mixed
	 */
	public function add_provider( $providers ) {
		if ( is_array( $providers ) && null !== self::service() ) {
			$providers[ Force_2FA_Sms_Provider::class ] = __DIR__ . '/class-force-2fa-sms-provider.php';
		}

		return $providers;
	}

	/**
	 * The service that texts and checks codes, or null when none is set up.
	 *
	 * @return Force_2FA_Sms_Service|null
	 */
	public static function service(): ?Force_2FA_Sms_Service {
		$service = Force_2FA_Twilio::is_set_up() ? new Force_2FA_Twilio() : null;

		/**
		 * Filters the SMS service, so another one can replace Twilio.
		 *
		 * @param Force_2FA_Sms_Service|null $service Service, or null when none is set up.
		 */
		$service = apply_filters( 'force_2fa_sms_service', $service );

		return $service instanceof Force_2FA_Sms_Service ? $service : null;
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
