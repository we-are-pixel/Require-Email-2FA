<?php
/**
 * The [force_2fa_settings] shortcode.
 *
 * @package Force_2FA
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shows the current user's Two Factor settings on a front-end page and saves them.
 */
final class Force_2FA_Shortcode {

	/**
	 * Shortcode tag.
	 */
	const TAG = 'force_2fa_settings';

	/**
	 * Hidden field that marks a save from the shortcode form.
	 */
	const SAVE_FIELD = 'force_2fa_save_settings';

	/**
	 * Register hooks.
	 */
	public function __construct() {
		add_shortcode( self::TAG, array( $this, 'render' ) );
		add_action( 'template_redirect', array( $this, 'save' ) );
	}

	/**
	 * The current user's Two Factor settings form, or '' when nobody is logged in.
	 *
	 * @return string
	 */
	public function render(): string {
		$user = wp_get_current_user();

		if ( ! $user->exists() || ! class_exists( 'Two_Factor_Core' ) ) {
			return '';
		}

		$this->load_passkey_scripts( $user );

		ob_start();
		include __DIR__ . '/views/html-settings-form.php';

		return $this->return_here( (string) ob_get_clean() );
	}

	/**
	 * Save the form for the current user. Two Factor checks the nonce and how recently they entered a code.
	 */
	public function save(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Two Factor checks the nonce.
		if ( ! isset( $_POST[ self::SAVE_FIELD ] ) || ! is_user_logged_in() || ! class_exists( 'Two_Factor_Core' ) ) {
			return;
		}

		Two_Factor_Core::user_two_factor_options_update( get_current_user_id() );
	}

	/**
	 * Load the passkey plugin's scripts, which expect the wp-admin profile page.
	 *
	 * @param WP_User $user Current user.
	 */
	private function load_passkey_scripts( WP_User $user ): void {
		if ( ! class_exists( WildWolf\WordPress\TwoFactorWebAuthn\Admin::class ) ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
		require_once ABSPATH . 'wp-admin/includes/screen.php';
		require_once ABSPATH . 'wp-admin/includes/template.php';

		$GLOBALS['user_id'] = $user->ID; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- The passkey plugin reads it.
		WildWolf\WordPress\TwoFactorWebAuthn\Admin::instance()->admin_enqueue_scripts( 'profile.php' );
		wp_add_inline_script( 'webauthn-register-key', 'var ajaxurl = ' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ';', 'before' );
	}

	/**
	 * Point Two Factor's "Revalidate now" link back to this page instead of wp-admin.
	 *
	 * @param string $html Settings form.
	 * @return string
	 */
	private function return_here( string $html ): string {
		$here = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';

		return (string) preg_replace( '/(action=revalidate_2fa[^"]*redirect_to=)[^"&]*/', '${1}' . rawurlencode( $here . '#two-factor-options' ), $html );
	}
}
