<?php
/**
 * The [force_2fa_settings] shortcode.
 *
 * @package Force_2FA
 */

namespace Force_2FA\Tests;

use Force_2FA_Shortcode;

/**
 * The shortcode shows Two Factor's settings to the logged-in user and saves them.
 */
final class ShortcodeTest extends TestCase {

	/**
	 * Log out and clear the request a test set.
	 */
	protected function tearDown(): void {
		unset( $_POST[ Force_2FA_Shortcode::SAVE_FIELD ], $_POST['_two_factor_enabled_providers'], $_REQUEST['_nonce_user_two_factor_options'] );
		$_SERVER['REQUEST_URI'] = '/';
		wp_set_current_user( 0 );
		parent::tearDown();
	}

	/**
	 * Logged-out visitors get nothing.
	 */
	public function test_logged_out_visitor_sees_nothing(): void {
		$this->assertSame( '', do_shortcode( '[force_2fa_settings]' ) );
	}

	/**
	 * A logged-in user gets Two Factor's settings in a form.
	 */
	public function test_shows_the_settings_form(): void {
		wp_set_current_user( $this->user()->ID );

		$html = do_shortcode( '[force_2fa_settings]' );

		$this->assertStringContainsString( '<form method="post" class="force-2fa-settings">', $html );
		$this->assertStringContainsString( 'id="two-factor-options"', $html );
		$this->assertStringContainsString( 'name="_nonce_user_two_factor_options"', $html );
	}

	/**
	 * After revalidating, the user comes back to this page, not to wp-admin.
	 */
	public function test_revalidating_returns_to_this_page(): void {
		$_SERVER['REQUEST_URI'] = '/account/?tab=security';
		wp_set_current_user( $this->user()->ID );

		$html = do_shortcode( '[force_2fa_settings]' );

		$this->assertStringContainsString( 'action=revalidate_2fa', $html );
		$this->assertStringContainsString( 'redirect_to=' . rawurlencode( '/account/?tab=security#two-factor-options' ), $html );
		$this->assertStringNotContainsString( 'redirect_to=' . rawurlencode( admin_url() ), $html );
	}

	/**
	 * Submitting the form saves the user's methods.
	 */
	public function test_saves_the_settings(): void {
		$this->policy()->save_scope( 'manage_options' );
		$user = $this->user();
		update_user_meta( $user->ID, FORCE_2FA_PHONE_META, '604-555-1234' );
		wp_set_current_user( $user->ID );

		$_POST[ Force_2FA_Shortcode::SAVE_FIELD ]   = '1';
		$_POST['_two_factor_enabled_providers']     = array( 'Force_2FA_Sms' );
		$_REQUEST['_nonce_user_two_factor_options'] = wp_create_nonce( 'user_two_factor_options' );
		$_POST['_nonce_user_two_factor_options']    = $_REQUEST['_nonce_user_two_factor_options'];

		( new Force_2FA_Shortcode() )->save();

		$this->assertSame( array( 'Force_2FA_Sms' ), get_user_meta( $user->ID, '_two_factor_enabled_providers', true ) );
	}
}
