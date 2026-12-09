<?php
/**
 * Front-end View: the current user's Two Factor settings (user_id is read by the passkey plugin).
 *
 * @package Force_2FA
 *
 * @var WP_User $user Current user.
 */

defined( 'ABSPATH' ) || exit;

?>
<form method="post" class="force-2fa-settings">
	<?php Two_Factor_Core::user_two_factor_options( $user ); ?>
	<input type="hidden" id="user_id" value="<?php echo esc_attr( (string) $user->ID ); ?>">
	<input type="hidden" name="<?php echo esc_attr( Force_2FA_Shortcode::SAVE_FIELD ); ?>" value="1">
	<p><button type="submit" class="button"><?php esc_html_e( 'Save', 'force-email-two-factor' ); ?></button></p>
</form>
