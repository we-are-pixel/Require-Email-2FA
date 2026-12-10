<?php
/**
 * What an SMS service does for text message codes.
 *
 * @package Force_2FA
 */

defined( 'ABSPATH' ) || exit;

/**
 * Texts codes and checks them. Twilio is the built-in service; the force_2fa_sms_service filter can swap in another.
 */
interface Force_2FA_Sms_Service {

	/**
	 * Text a code to the number.
	 *
	 * @param string $number Number as +16045551234.
	 * @return bool Whether the text message went out.
	 */
	public function text_code( string $number ): bool;

	/**
	 * Whether the code is the one texted to the number.
	 *
	 * @param string $number Number as +16045551234.
	 * @param string $code   Code the user entered.
	 * @return bool
	 */
	public function code_is_right( string $number, string $code ): bool;
}
