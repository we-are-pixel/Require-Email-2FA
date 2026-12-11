<?php
/**
 * Empty copies of the Two Factor code the plugin calls, so PHPStan knows the types. Only PHPStan reads this file.
 */

class Two_Factor_Core {
	const PROVIDER_USER_META_KEY = '_two_factor_provider';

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
	 * @param string $context
	 * @return bool
	 */
	public static function current_user_can_update_two_factor_options( $context = 'display' ) {}

	/**
	 * @param int $user_id
	 * @return bool|WP_Error
	 */
	public static function rest_api_can_edit_user_and_update_two_factor_options( $user_id ) {}

	/**
	 * @param int    $user_id
	 * @param string $new_provider
	 * @return bool
	 */
	public static function enable_provider_for_user( $user_id, $new_provider ) {}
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
