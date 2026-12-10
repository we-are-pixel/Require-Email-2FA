<?php
/**
 * Login View: text message code form.
 *
 * @package Force_2FA
 *
 * @var bool   $sent           Whether the text message went out.
 * @var string $last_digits    Last four digits of the mobile number.
 * @var bool   $email_fallback Whether the user can get a code by email instead.
 */

defined( 'ABSPATH' ) || exit;

?>
<p class="two-factor-prompt">
	<?php if ( $sent ) : ?>
		<?php
		/* translators: %s: last four digits of the mobile number */
		echo esc_html( sprintf( __( 'A verification code has been texted to your mobile number ending in %s.', 'force-email-two-factor' ), $last_digits ) );
		?>
	<?php elseif ( $email_fallback ) : ?>
		<?php esc_html_e( 'The text message could not be sent. Resend the code, or get one by email with the link below.', 'force-email-two-factor' ); ?>
	<?php else : ?>
		<?php esc_html_e( 'The text message could not be sent. Resend the code or use another method.', 'force-email-two-factor' ); ?>
	<?php endif; ?>
</p>
<p>
	<label for="authcode"><?php esc_html_e( 'Verification Code:', 'force-email-two-factor' ); ?></label>
	<input type="text" inputmode="numeric" name="<?php echo esc_attr( Force_2FA_Sms_Provider::CODE_FIELD ); ?>" id="authcode" class="input authcode" value="" size="20" pattern="[0-9 ]*" autocomplete="one-time-code">
</p>
<?php submit_button( __( 'Verify', 'force-email-two-factor' ) ); ?>
<p class="two-factor-email-resend">
	<input type="submit" class="button" name="<?php echo esc_attr( Force_2FA_Sms_Provider::RESEND_FIELD ); ?>" value="<?php esc_attr_e( 'Resend Code', 'force-email-two-factor' ); ?>">
</p>
