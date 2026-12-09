# Require Email 2FA

This plugin makes two-factor login mandatory on our client sites.

It builds on the free [Two Factor](https://wordpress.org/plugins/two-factor/) plugin. People with an authenticator app enter its code. Everyone else gets a code by email.

It needs WordPress 6.7 and PHP 7.2 or newer. On older WordPress it stays off and warns admins.

## Install

1. Install and activate [Two Factor](https://wordpress.org/plugins/two-factor/).
2. Download `Require-Email-2FA-main.zip` from the [latest release](../../releases/latest), upload it and activate it. On a multisite, network-activate both plugins.
3. Open the admin and answer who must use two-factor. On shops pick "Contributors and up", so customers can still log in with just a password. To change it later, click "2FA scope" on the Plugins page.

## Updates

New versions show up in MainWP and in Dashboard → Updates, like any other plugin. Sites with auto-updates on install them by themselves.

Update a few sites first and check you can still log in. Then update the rest.

## If something goes wrong

### Emails don't arrive, so nobody can log in

1. Deactivate the Two Factor plugin in MainWP, or rename its folder `wp-content/plugins/two-factor` over SFTP. Everyone can then log in with just a password.
2. Fix the site's email.
3. Activate Two Factor again.

Turning off only this plugin won't help: Two Factor keeps asking for codes from everyone who has them on in their profile.

### A new version broke something

1. Stop sites from getting it: run `gh release edit v2.0.0 --draft` with the broken version's number, or delete that release on the [releases page](../../releases).
2. In MainWP open Plugins → Install → Upload, choose the previous version's zip, select the sites and tick "Overwrite existing".
3. Fix the bug and release it as a new version.

For 2.0 and later, the previous version's zip is `Require-Email-2FA-main.zip` on its release page. The zips of 1.13.2 and older install into a different folder, so build that one yourself:

```sh
git archive --prefix=Require-Email-2FA-main/ --format=zip -o Require-Email-2FA-main.zip v1.13.2
```

### The plugin suddenly shows as inactive

Someone renamed the `Require-Email-2FA-main` folder or the `force-email-two-factor.php` file. Rename them back, then activate the plugin again.

## Settings

Most sites need none. To use one, add its line to `wp-config.php`.

| Line | What it does |
| --- | --- |
| `define( 'FORCE_2FA_ENFORCED_CAPABILITY', 'edit_posts' );` | Sets who must use two-factor, and the admin stops asking. Use `''` for everyone, `'edit_posts'` for Contributors and up, `'manage_options'` for Administrators only. |
| `define( 'FORCE_2FA_EXCLUDED_ROLES', array( 'customer' ) );` | Users who have only these roles never need two-factor. |
| `define( 'FORCE_2FA_API_LOGIN_ALLOWLIST', array( 'service-account' ) );` | These users can log in over XML-RPC with an Application Password. |
| `define( 'FORCE_2FA_DISABLE_SELF_UPDATE', true );` | The site stops checking GitHub for updates. |
| `define( 'FORCE_2FA_DISABLE', true );` | Turns this plugin off. Two Factor keeps running. |

## For developers

You need PHP and Composer. Run `composer install` once, then `composer check` before every pull request. It runs the code checks and every test on throwaway WordPress sites, with no MySQL needed.

The settings above also have filters: `force_2fa_enforced_capability`, `force_2fa_excluded_roles`, `force_2fa_api_login_allowlist` and `force_2fa_self_update_enabled`. `force_2fa_user_is_exempt` can let a single user skip two-factor.

To release a new version:

1. Raise the version in `force-email-two-factor.php`, both in the header and in `FORCE_2FA_VERSION`.
2. Add a short changelog entry to `readme.txt`.
3. Merge the pull request into main.
4. Approve the Release run in GitHub Actions. Sites get the update within 12 hours.
