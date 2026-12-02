# Telegram Sentry mu-plugin

`telegram-sentry.php` is a server-side PHP error reporter for Sentry project 9. The PWA side of the same work is telegramhr/telegram-pwa#353.

What it does:
- Only PHP handlers (error, exception, shutdown). It outputs nothing: no wp_head/wp_footer hooks, no HTML, no browser SDK.
- Carries its own project 9 client keys (see below), so it works without any DSN in `wp-config.php`.
- Skips CLI and cron.
- Reports the same message, file and line at most once every 300 s through the object cache.
- Fixes the `?callable` property type that made the earlier version fail to parse.

The plugin has been running on dev.telegram.hr since 20.11.

## Which key is used

| Where | Key |
|---|---|
| `SENTRY_DSN` defined in `wp-config.php` | that value (override); `''` switches the plugin off |
| `SENTRY_DSN` set in the environment | that value |
| `WP_HOME` on `dev.` (dev.telegram.hr) | dev key |
| `wp_get_environment_type()` is `local` or `development` | dev key |
| anything else, including production | production key |

Both keys are on project 9 and are limited to 500 events an hour. Like the PWA keys they are client keys, not secrets.

## Manual steps on the production server

This folder sits in the theme repo only for review. WordPress loads mu-plugins only from `wp-content/mu-plugins/`, so here the file is inert (it also returns early without ABSPATH). It has to be copied by hand.

1. Copy `mu-plugins/telegram-sentry.php` from this repo to `/var/www/telegram/wp-content/mu-plugins/`. Keep the same owner as the other WP files.
2. In `wp-config.php`, before the `require_once ... wp-settings.php` line:
   ```php
   define('QM_DISABLE_ERROR_HANDLER', true);
   ```
   This line is mandatory. Query Monitor is active on production and otherwise replaces our error handler, and then the plugin sends nothing. No `SENTRY_DSN` is needed: the production key is the default.
3. In the php-fpm pool for the site (`/etc/php/8.3/fpm/pool.d/<pool>.conf`), add `env[SENTRY_ENVIRONMENT] = production`, then reload php-fpm.
4. Optional cleanup: remove the dead `WP_SENTRY_DSN` and `WP_SENTRY_TRACES_SAMPLE_RATE` constants (old wp-sentry-integration plugin, project 6, no longer installed). On 16.11. they were at about lines 70-71 of `wp-config.php`.
5. Check: trigger one PHP warning and confirm it appears in project 9 with environment `production`.

## Kill switch

Add `define('SENTRY_DSN', '');` to `wp-config.php`. The plugin then installs no handlers. Removing the define does not switch it off, because the built-in key is then used. To remove it completely, delete the file from `mu-plugins`.
