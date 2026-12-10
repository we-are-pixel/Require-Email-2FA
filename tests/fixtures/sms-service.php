<?php
/**
 * Stand-in SMS service that texts nothing.
 *
 * @package Force_2FA
 */

namespace Force_2FA\Tests;

/**
 * Remembers the numbers it was asked to text and accepts only the code 123456.
 */
final class Fake_Sms_Service implements \Force_2FA_Sms_Service {

	/**
	 * Numbers it was asked to text.
	 *
	 * @var string[]
	 */
	public $texted = array();

	/**
	 * Remember the number instead of texting it.
	 *
	 * @param string $number Number as +16045551234.
	 * @return bool
	 */
	public function text_code( string $number ): bool {
		$this->texted[] = $number;

		return true;
	}

	/**
	 * Only 123456 is right.
	 *
	 * @param string $number Number as +16045551234.
	 * @param string $code   Code the user entered.
	 * @return bool
	 */
	public function code_is_right( string $number, string $code ): bool {
		return '123456' === $code;
	}
}
