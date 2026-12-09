<?php
/**
 * Plugin Name:       Require Email 2FA
 * Plugin URI:        https://github.com/we-are-pixel/Require-Email-2FA
 * Update URI:        https://github.com/we-are-pixel/Require-Email-2FA
 * Description:       Requires two-factor login for every user: an emailed code by default, an authenticator app (e.g. 1Password) once set up. Needs the Two Factor plugin.
 * Version:           2.0.0
 * Requires at least: 6.7
 * Requires PHP:      7.2
 * Author:            Pixel
 * Author URI:        https://wearepixel.ca
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       force-email-two-factor
 *
 * @package Force_2FA
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'FORCE_2FA_LOADED' ) ) {
	return;
}

define( 'FORCE_2FA_VERSION', '2.0.0' );
define( 'FORCE_2FA_LOADED', FORCE_2FA_VERSION );
define( 'FORCE_2FA_FILE', __FILE__ );

if ( version_compare( function_exists( 'wp_get_wp_version' ) ? wp_get_wp_version() : $GLOBALS['wp_version'], '6.7', '<' ) ) {
	add_action(
		'all_admin_notices',
		static function () {
			if ( current_user_can( 'manage_options' ) ) {
				printf( '<div class="notice notice-warning"><p>%s</p></div>', esc_html__( 'Two-factor login is NOT enforced: Require Email 2FA needs WordPress 6.7 or newer.', 'force-email-two-factor' ) );
			}
		}
	);
	return;
}

require_once __DIR__ . '/includes/class-force-2fa.php';
require_once __DIR__ . '/includes/class-force-2fa-policy.php';
require_once __DIR__ . '/includes/class-force-2fa-providers.php';
require_once __DIR__ . '/includes/class-force-2fa-xmlrpc.php';
require_once __DIR__ . '/includes/class-force-2fa-admin.php';
require_once __DIR__ . '/includes/class-force-2fa-updater.php';
require_once __DIR__ . '/includes/class-force-2fa-shortcode.php';

register_activation_hook( __FILE__, array( 'Force_2FA_Admin', 'require_network_activation' ) );

Force_2FA::instance();
