# Plant3ra — Phase 6 Security Hardening

This patch adds a baseline HTTP security-header middleware and protects local secrets / database files from accidental Git commits.

## Files included

- `app/Http/Middleware/SecurityHeaders.php`
- `bootstrap/app.php`
- `.gitignore`
- `tests/Feature/SecurityHeadersTest.php`

## Install

1. Back up the project.
2. Extract this patch into the Plant3ra project root and allow matching files to merge / replace.
3. Run:

   ```bash
   php artisan optimize:clear
   php artisan test --filter=SecurityHeadersTest
   php artisan test
   ```

No migration or database reset is required.

## Important production actions that are NOT automated by this patch

### 1. Update Laravel framework

The supplied `composer.lock` pins `laravel/framework` at `13.35.0`. Current Laravel security advisories published on 2 and 9 December 2026 list affected 13.x versions below `13.46.0`. Update within the existing `^13.17` constraint:

```bash
composer update laravel/framework --with-all-dependencies
composer show laravel/framework
composer audit
composer audit --no-dev
```

Review the resolved version and audit output before deployment. Then run the complete test suite.

### 2. Audit npm dependencies and build assets

```bash
npm audit
npm.cmd run build
```

Review any vulnerability report; do not blindly apply `npm audit fix --force` because it may introduce breaking major-version changes.

### 3. Production environment

Set these values in the host's secret environment / `.env` (never commit `.env`):

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://YOUR-DOMAIN
APP_TIMEZONE=Asia/Jakarta
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
SESSION_ENCRYPT=true
LOG_LEVEL=warning
```

Keep the existing production `APP_KEY`; do not regenerate it during deployment unless intentionally rotating encryption keys with a migration plan. Configure MySQL or PostgreSQL for production rather than relying on a local SQLite file, and configure SMTP before enabling password-reset flows.

### 4. Phone OTP is not production-ready yet

`PhoneOtpDelivery` currently logs codes only in the local environment and throws outside local because no SMS provider is configured. Before public launch, integrate and test a provider (with delivery failure handling and monitoring), or disable / hide phone login and registration in production. Do not treat the local log delivery as a real SMS implementation.

### 5. Google OAuth and previously shared secrets

Use a production OAuth client / redirect URI for the real HTTPS domain. If a Google Client Secret has ever been included in a shared ZIP, rotate it in Google Cloud and update the production secret store.

### 6. Deployment and proxy settings

The middleware adds `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, and `Permissions-Policy`. It adds HSTS only when Laravel detects HTTPS. Configure trusted proxies narrowly according to the hosting provider. Do not trust arbitrary forwarded headers; recent Laravel advisories cover unsafe `X-Forwarded-Prefix` handling on affected framework versions.

A Content Security Policy is intentionally not added here because the current app uses inline scripts and Google Fonts. Introduce CSP only after defining and testing script/style/font sources or adding nonces / hashes.

## Performance finding to address in a later optimization pass

The current `layouts.app` view composer calls `NotificationCenterService::syncForUser()` on every authenticated page render. That function reads task / event / class sources and writes notification rows. It is functionally covered by tests, but should be moved to a controlled sync strategy (scheduler / targeted sync) before expecting higher traffic.
