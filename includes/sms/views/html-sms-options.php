<?php
/**
 * Two-Factor settings View: the mobile number for text message codes.
 *
 * @package Force_2FA
 *
 * @var WP_User $user   User being edited.
 * @var string  $saved  Number as the user typed it.
 * @var string  $number Number that gets the codes, or '' when it is invalid.
 */

defined( 'ABSPATH' ) || exit;

?>
<p>
	<label for="force-2fa-sms-phone"><?php esc_html_e( 'Mobile number:', 'force-email-two-factor' ); ?></label>
	<input type="tel" id="force-2fa-sms-phone" name="<?php echo esc_attr( Force_2FA_Sms::FIELD ); ?>" value="<?php echo esc_attr( $saved ); ?>" autocomplete="tel">
	<input type="hidden" name="<?php echo esc_attr( Force_2FA_Sms::USER_FIELD ); ?>" value="<?php echo esc_attr( (string) $user->ID ); ?>">
	<?php wp_nonce_field( Force_2FA_Sms::NONCE, Force_2FA_Sms::NONCE, false ); ?>
</p>
<?php if ( '' !== $saved && '' === $number ) : ?>
	<p><?php esc_html_e( 'This number is not valid. Without a country code it needs 10 digits.', 'force-email-two-factor' ); ?></p>
<?php endif; ?>
