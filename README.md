# Require Email 2FA

Makes two-factor login mandatory on our client sites, on top of the free [Two Factor](https://wordpress.org/plugins/two-factor/) plugin. People without an authenticator app get the code by email.

## Install

1. Activate Two Factor.
2. Upload and activate `Require-Email-2FA-main.zip` from the [latest release](../../releases/latest).
3. Choose who must use 2FA. On shops pick "Contributors and up".
4. Optional: for codes by text, add the Twilio settings below. The client pays Twilio per text.

Updates come through MainWP.

## If something breaks

- No codes arrive: deactivate Two Factor and fix the email.
- No Text Message option: tick it in Settings → Two-Factor.
- The plugin turned itself off: rename its folder back to `Require-Email-2FA-main`.
- Roll back: delete the release on GitHub, then upload the old zip in MainWP with "Overwrite existing". Build the 1.13.2 zip with `git archive --prefix=Require-Email-2FA-main/ --format=zip -o Require-Email-2FA-main.zip v1.13.2`, the one on GitHub has the wrong folder.

## Settings for wp-config.php

- `FORCE_2FA_DISABLE` turns the plugin off.
- `FORCE_2FA_ENFORCED_CAPABILITY` sets who must use 2FA.
- `FORCE_2FA_EXCLUDED_ROLES` lets some roles skip it.
- `FORCE_2FA_API_LOGIN_ALLOWLIST` lets listed users log in over XML-RPC.
- `FORCE_2FA_DISABLE_SELF_UPDATE` stops updates from GitHub.
- `FORCE_2FA_TWILIO_API_KEY`, `FORCE_2FA_TWILIO_API_SECRET` and `FORCE_2FA_TWILIO_SERVICE_SID` turn on texts.

Filters: `force_2fa_enforced_capability`, `force_2fa_excluded_roles`, `force_2fa_api_login_allowlist`, `force_2fa_self_update_enabled`, `force_2fa_user_is_exempt`, `force_2fa_sms_service`.

## For developers

Run `composer check` before a pull request. To release, raise the version, add a line to `readme.txt` and merge into main.
