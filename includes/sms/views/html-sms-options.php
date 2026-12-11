<?php
/**
 * Two-Factor settings View: the mobile number for text message codes, confirmed with a texted code.
 *
 * @package Force_2FA
 *
 * @var WP_User $user  User being edited.
 * @var string  $saved Confirmed number.
 */

defined( 'ABSPATH' ) || exit;

?>
<div data-force-2fa-sms data-user-id="<?php echo esc_attr( (string) $user->ID ); ?>" data-path="<?php echo esc_attr( '/' . Force_2FA_Sms_Provider::REST_NAMESPACE . '/sms/' ); ?>">
	<p>
		<label for="force-2fa-sms-number"><?php esc_html_e( 'Mobile number:', 'force-email-two-factor' ); ?></label>
		<input type="tel" id="force-2fa-sms-number" value="<?php echo esc_attr( $saved ); ?>" autocomplete="tel" data-sms-number>
		<button type="button" class="button" data-sms-send><?php esc_html_e( 'Text me a code', 'force-email-two-factor' ); ?></button>
	</p>
	<p data-sms-step hidden>
		<label for="force-2fa-sms-code"><?php esc_html_e( 'Verification Code:', 'force-email-two-factor' ); ?></label>
		<input type="text" id="force-2fa-sms-code" inputmode="numeric" autocomplete="one-time-code" data-sms-code>
		<button type="button" class="button" data-sms-verify><?php esc_html_e( 'Verify', 'force-email-two-factor' ); ?></button>
	</p>
	<p role="status" data-sms-message></p>
</div>
