<?php
/**
 * Twilio Verify calls.
 *
 * @package Force_2FA
 */

defined( 'ABSPATH' ) || exit;

/**
 * Texts codes and checks them through Twilio Verify, with the API key from wp-config.php.
 */
final class Force_2FA_Twilio implements Force_2FA_Sms_Service {

	/**
	 * Settings in wp-config.php that Twilio needs.
	 */
	const SETTINGS = array( 'FORCE_2FA_TWILIO_API_KEY', 'FORCE_2FA_TWILIO_API_SECRET', 'FORCE_2FA_TWILIO_SERVICE_SID' );

	/**
	 * Twilio Verify endpoint: service SID, then "Verifications" or "VerificationCheck".
	 */
	const VERIFY_URL = 'https://verify.twilio.com/v2/Services/%s/%s';

	/**
	 * Whether all the Twilio settings are in wp-config.php.
	 *
	 * @return bool
	 */
	public static function is_set_up(): bool {
		foreach ( self::SETTINGS as $setting ) {
			if ( ! defined( $setting ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Text a code to the number.
	 *
	 * @param string $number Number as +16045551234.
	 * @return bool Whether the text message went out.
	 */
	public function text_code( string $number ): bool {
		$status = $this->status(
			'Verifications',
			array(
				'To'      => $number,
				'Channel' => 'sms',
			)
		);

		return 'pending' === $status;
	}

	/**
	 * Whether the code is the one texted to the number.
	 *
	 * @param string $number Number as +16045551234.
	 * @param string $code   Code the user entered.
	 * @return bool
	 */
	public function code_is_right( string $number, string $code ): bool {
		$status = $this->status(
			'VerificationCheck',
			array(
				'To'   => $number,
				'Code' => $code,
			)
		);

		return 'approved' === $status;
	}

	/**
	 * Call Twilio Verify and return the verification status, or '' after logging why the call failed.
	 *
	 * @param string                $endpoint "Verifications" or "VerificationCheck".
	 * @param array<string, string> $body     Request fields.
	 * @return string
	 */
	private function status( string $endpoint, array $body ): string {
		$response = wp_remote_post(
			sprintf( self::VERIFY_URL, FORCE_2FA_TWILIO_SERVICE_SID, $endpoint ),
			array(
				'headers' => array(
					// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP Basic auth.
					'Authorization' => 'Basic ' . base64_encode( FORCE_2FA_TWILIO_API_KEY . ':' . FORCE_2FA_TWILIO_API_SECRET ),
				),
				'body'    => $body,
			)
		);

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( isset( $data['status'] ) && is_string( $data['status'] ) ) {
			return $data['status'];
		}

		$reason = is_wp_error( $response ) ? $response->get_error_message() : sprintf( 'HTTP %d, Twilio error %s', wp_remote_retrieve_response_code( $response ), $data['code'] ?? 'unknown' );

		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- The only trace of a failed text.
		error_log( sprintf( 'Require Email 2FA: Twilio %s failed (%s).', $endpoint, $reason ) );

		return '';
	}
}
