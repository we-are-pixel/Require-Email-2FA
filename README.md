# Require Email 2FA

Makes two-factor login mandatory on our client sites. It runs on top of the free [Two Factor](https://wordpress.org/plugins/two-factor/) plugin: anyone without an authenticator app gets a login code by email. Needs WordPress 6.7 or newer.

## Install

1. Install and activate Two Factor.
2. Upload and activate `Require-Email-2FA-main.zip` from the [latest release](../../releases/latest).
3. Choose who must use 2FA. On shops pick "Contributors and up", so customers skip it.

Updates come through MainWP like any other plugin.

## Text messages (optional)

1. In the client's Twilio account, create a Verify service and an API key limited to Verify. Twilio bills each text.
2. Add the Twilio settings below to wp-config.php.
3. If Settings → Two-Factor was ever saved, tick Text Message there.

## If something breaks

- Codes don't arrive: deactivate Two Factor, fix the email, then activate it again.
- You need the old version: delete the broken release on GitHub, then upload the old zip in MainWP with "Overwrite existing".
- The plugin switched itself off: someone renamed the `Require-Email-2FA-main` folder or `force-email-two-factor.php`. Rename them back.
- Texts don't arrive: check the PHP error log and Verify → Logs in Twilio.

The 1.13.2 zip on GitHub has the wrong folder. Build the right one with `git archive --prefix=Require-Email-2FA-main/ --format=zip -o Require-Email-2FA-main.zip v1.13.2`.

## Settings for wp-config.php

- `FORCE_2FA_DISABLE` turns the plugin off.
- `FORCE_2FA_ENFORCED_CAPABILITY` sets who must use 2FA.
- `FORCE_2FA_EXCLUDED_ROLES` lets some roles skip it.
- `FORCE_2FA_API_LOGIN_ALLOWLIST` lets listed users log in over XML-RPC with an Application Password.
- `FORCE_2FA_DISABLE_SELF_UPDATE` stops updates from GitHub.
- `FORCE_2FA_TWILIO_API_KEY`, `FORCE_2FA_TWILIO_API_SECRET` and `FORCE_2FA_TWILIO_SERVICE_SID` turn on texts.

Filters: `force_2fa_enforced_capability`, `force_2fa_excluded_roles`, `force_2fa_api_login_allowlist`, `force_2fa_self_update_enabled`, `force_2fa_user_is_exempt`, `force_2fa_sms_service`.

## For developers

Run `composer check` before every pull request. To release, raise the version in `force-email-two-factor.php`, add a line to `readme.txt`, merge into main and approve the Release run. Another SMS service can replace Twilio through `force_2fa_sms_service`.
