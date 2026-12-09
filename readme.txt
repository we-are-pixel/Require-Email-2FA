=== Require Email 2FA ===
Contributors: wearepixel
Tags: two-factor, 2fa, security
Requires at least: 6.7
Tested up to: 7.1
Requires PHP: 7.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Requires two-factor login for every user on Pixel-managed sites. Built on the Two Factor plugin.

== Changelog ==

= 2.0.0 =
* Rebuilt. Logins and settings work as before.
* Needs WordPress 6.7 or newer. On older sites the plugin stays off and warns admins.
* Unticking Email in Settings → Two-Factor no longer turns the codes off. Sites where it was unticked start emailing codes, so check that their email works.
* On local copies (such as LocalWP) only people with an authenticator app are asked for a code.
* Closed a few ways to log in without a code. Removed the optional blocking mode.
* Optional text message codes through Twilio.
* The [force_2fa_settings] shortcode puts the two-factor settings on any page.
