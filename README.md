# Require Email 2FA

Makes two-factor login mandatory on our client sites. It runs on top of the free [Two Factor](https://wordpress.org/plugins/two-factor/) plugin: anyone without an authenticator app gets a login code by email. Needs WordPress 6.7 or newer.

## Install

1. Install and activate Two Factor.
2. Upload and activate `Require-Email-2FA-main.zip` from the [latest release](../../releases/latest).
3. Choose who must use 2FA. On shops pick "Contributors and up", so customers skip it.

Updates come through MainWP like any other plugin.

To let users change their two-factor settings without wp-admin, put `[force_2fa_settings]` on a page.

## Text message codes

Optional, through Twilio Verify. Each code is billed to the client's Twilio account.

1. In the client's Twilio account create a Verify service with SMS. Its name shows in the text.
2. Add the Twilio settings and `FORCE_2FA_PHONE_META` to wp-config.php.
3. If Settings → Two-Factor was ever saved, tick Text Message there.
4. Users pick "Text Message" in their Two-Factor settings. Numbers without a country code get +1.

## If something breaks

- Codes don't arrive: deactivate Two Factor, fix the email, then activate it again.
- You need the old version: delete the broken release on GitHub, then upload the old zip in MainWP with "Overwrite existing".
- The plugin switched itself off: someone renamed the `Require-Email-2FA-main` folder or `force-email-two-factor.php`. Rename them back.
- Texts don't arrive: check Verify → Logs in Twilio. Email codes still work.

The 1.13.2 zip on GitHub has the wrong folder. Build the right one with `git archive --prefix=Require-Email-2FA-main/ --format=zip -o Require-Email-2FA-main.zip v1.13.2`.

## Settings for wp-config.php

- `FORCE_2FA_DISABLE` turns the plugin off.
- `FORCE_2FA_ENFORCED_CAPABILITY` sets who must use 2FA.
- `FORCE_2FA_EXCLUDED_ROLES` lets some roles skip it.
- `FORCE_2FA_API_LOGIN_ALLOWLIST` lets listed users log in over XML-RPC with an Application Password.
- `FORCE_2FA_DISABLE_SELF_UPDATE` stops updates from GitHub.
- `FORCE_2FA_TWILIO_ACCOUNT_SID`, `FORCE_2FA_TWILIO_AUTH_TOKEN` and `FORCE_2FA_TWILIO_SERVICE_SID` turn on text message codes.
- `FORCE_2FA_PHONE_META` names the user meta field with the mobile number, like `billing_phone` on shops.

Filters: `force_2fa_enforced_capability`, `force_2fa_excluded_roles`, `force_2fa_api_login_allowlist`, `force_2fa_self_update_enabled`, `force_2fa_user_is_exempt`.

## For developers

Run `composer check` before every pull request. To release, raise the version in `force-email-two-factor.php`, add a line to `readme.txt`, merge into main and approve the Release run.
