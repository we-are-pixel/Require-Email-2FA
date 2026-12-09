<?php
/**
 * Two Factor provider filters.
 *
 * @package Force_2FA
 */

defined( 'ABSPATH' ) || exit;

/**
 * Decides which two-factor methods each user is asked for.
 */
final class Force_2FA_Providers {

	/**
	 * Two Factor's Email provider key.
	 */
	const EMAIL = 'Two_Factor_Email';

	/**
	 * Two Factor's Dummy provider (WP_DEBUG only), which always passes.
	 */
	const DUMMY = 'Two_Factor_Dummy';

	/**
	 * Two Factor's option listing the providers allowed on the site (Settings → Two-Factor, 0.16+).
	 */
	const SITE_PROVIDERS_OPTION = 'two_factor_enabled_providers';

	/**
	 * Providers that are not a method the user set up themselves.
	 */
	const NOT_OWN_METHODS = array( self::EMAIL, 'Two_Factor_Backup_Codes', self::DUMMY );

	/**
	 * Text message provider key.
	 */
	const SMS = 'Force_2FA_Sms';

	/**
	 * Settings in wp-config.php that turn on text message codes.
	 */
	const SMS_SETTINGS = array( 'FORCE_2FA_TWILIO_ACCOUNT_SID', 'FORCE_2FA_TWILIO_AUTH_TOKEN', 'FORCE_2FA_TWILIO_SERVICE_SID', 'FORCE_2FA_PHONE_META' );

	/**
	 * Decides who must use two-factor.
	 *
	 * @var Force_2FA_Policy
	 */
	private $policy;

	/**
	 * Register hooks.
	 *
	 * @param Force_2FA_Policy $policy Policy.
	 */
	public function __construct( Force_2FA_Policy $policy ) {
		$this->policy = $policy;

		add_filter( 'two_factor_enabled_providers_for_user', array( $this, 'filter_enabled' ), 10, 2 );
		add_filter( 'two_factor_primary_provider_for_user', array( $this, 'choose_primary' ), 10, 2 );
		add_filter( 'option_' . self::SITE_PROVIDERS_OPTION, array( $this, 'keep_email_enabled' ) );
		add_filter( 'two_factor_providers', array( $this, 'add_sms' ) );
	}

	/**
	 * Users who must use two-factor always get Email and never Dummy. Local copies get neither.
	 *
	 * @param string[] $providers Enabled provider keys.
	 * @param int      $user_id   User ID.
	 * @return string[]
	 */
	public function filter_enabled( $providers, $user_id ): array {
		$providers = is_array( $providers ) ? $providers : array();

		if ( $this->policy->is_local() ) {
			return array_values( array_diff( $providers, array( self::EMAIL, self::DUMMY ) ) );
		}

		$user = get_userdata( (int) $user_id );

		if ( ! $user || ! Force_2FA::two_factor_ready() || $this->policy->is_exempt( $user ) ) {
			return $providers;
		}

		$providers = array_values( array_diff( $providers, array( self::DUMMY ) ) );

		if ( ! in_array( self::EMAIL, $providers, true ) ) {
			$providers[] = self::EMAIL;
		}

		return $providers;
	}

	/**
	 * Ask for the user's own method first, and for Email only when they have none (never on local copies).
	 *
	 * @param string $provider Provider key Two Factor picked.
	 * @param int    $user_id  User ID.
	 * @return string
	 */
	public function choose_primary( $provider, $user_id ) {
		$user = get_userdata( (int) $user_id );

		if ( ! $user || $this->is_own_method( $provider ) ) {
			return $provider;
		}

		if ( $this->policy->is_local() ) {
			return $this->first_own_method( $user ) ?? '';
		}

		if ( ! Force_2FA::two_factor_ready() || $this->policy->is_exempt( $user ) ) {
			return $provider;
		}

		return $this->first_own_method( $user ) ?? self::EMAIL;
	}

	/**
	 * Keep Email allowed even when it is unticked in Settings → Two-Factor.
	 *
	 * @param mixed $providers Saved provider keys.
	 * @return mixed
	 */
	public function keep_email_enabled( $providers ) {
		if ( is_array( $providers ) && ! in_array( self::EMAIL, $providers, true ) ) {
			$providers[] = self::EMAIL;
		}

		return $providers;
	}

	/**
	 * Offer text message codes once all the Twilio settings and the phone field are in wp-config.php.
	 *
	 * @param mixed $providers Provider classes mapped to their files.
	 * @return mixed
	 */
	public function add_sms( $providers ) {
		foreach ( self::SMS_SETTINGS as $setting ) {
			if ( ! defined( $setting ) ) {
				return $providers;
			}
		}

		if ( is_array( $providers ) ) {
			$providers[ self::SMS ] = __DIR__ . '/class-force-2fa-sms.php';
		}

		return $providers;
	}

	/**
	 * The first available method the user set up themselves.
	 *
	 * @param WP_User $user User.
	 * @return string|null
	 */
	private function first_own_method( WP_User $user ): ?string {
		$available = Two_Factor_Core::get_available_providers_for_user( $user );

		if ( ! is_array( $available ) ) {
			return null;
		}

		foreach ( array_keys( $available ) as $key ) {
			if ( $this->is_own_method( $key ) ) {
				return $key;
			}
		}

		return null;
	}

	/**
	 * Whether the provider key is a method the user set up (TOTP, passkey, ...).
	 *
	 * @param mixed $provider Provider key.
	 * @return bool
	 */
	private function is_own_method( $provider ): bool {
		return is_string( $provider ) && ! in_array( $provider, self::NOT_OWN_METHODS, true );
	}
}
