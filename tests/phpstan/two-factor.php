<?php
/**
 * Two Factor stubs for PHPStan.
 */

class Two_Factor_Core {
	/**
	 * @return array<string, object>
	 */
	public static function get_providers() {}

	/**
	 * @param WP_User|int|null $user
	 * @return array<string, object>|WP_Error
	 */
	public static function get_available_providers_for_user( $user = null ) {}

	/**
	 * @param WP_User $user
	 * @return void
	 */
	public static function user_two_factor_options( $user ) {}

	/**
	 * @param int $user_id
	 * @return void
	 */
	public static function user_two_factor_options_update( $user_id ) {}
}

abstract class Two_Factor_Provider {
	/**
	 * @return static
	 */
	public static function get_instance() {}

	protected function __construct() {}

	/**
	 * @return string
	 */
	abstract public function get_label();

	/**
	 * @return string
	 */
	public function get_alternative_provider_label() {}

	/**
	 * @param WP_User $user
	 * @return void
	 */
	abstract public function authentication_page( $user );

	/**
	 * @param WP_User $user
	 * @return bool
	 */
	public function pre_process_authentication( $user ) {}

	/**
	 * @param WP_User $user
	 * @return bool
	 */
	abstract public function validate_authentication( $user );

	/**
	 * @param WP_User $user
	 * @return bool
	 */
	abstract public function is_available_for_user( $user );

	/**
	 * @param string $field
	 * @param int    $length
	 * @return false|string
	 */
	public static function sanitize_code_from_request( $field, $length = 0 ) {}
}
