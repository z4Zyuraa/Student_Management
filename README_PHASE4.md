# Plant3ra - Phase 4 Core Features Improvement

This patch extends the existing Plant3ra project. It is not a replacement project.

## Before installing

1. Back up the project folder and `database/database.sqlite`.
2. Extract the patch into the Plant3ra project root and allow the listed files to be replaced.
3. Do not run `php artisan migrate:fresh`.

## Install

```bash
php artisan migrate
php artisan optimize:clear
```

For the Indonesian local development setup, set this in the local `.env` file:

```env
APP_TIMEZONE=Asia/Jakarta
```

The updated `config/app.php` uses `APP_TIMEZONE` and defaults to `Asia/Jakarta`. This keeps local `datetime-local` inputs and Pomodoro start timestamps aligned with the application's clock. After changing `.env`, clear cached configuration:

```bash
php artisan optimize:clear
```

## New migration

`2026_12_12_000004_add_monthly_budget_amount_to_user_preferences.php`

This adds a nullable `monthly_budget_amount` field to each user's existing preference record. It does not delete or recreate existing records.

## Features included

- Task editing, deletion, search, and course assignment to any course owned by the signed-in user.
- Transaction editing, deletion, category/type/month/search filters, and per-user monthly budget warning.
- Personal calendar event editing.
- Weekly study goal editing and deletion, plus study session history deletion.
- Course schedule validation for complete time ranges and overlapping classes in the same semester.
- User ownership checks for all newly added update/delete actions.
- Additional feature tests in `tests/Feature/CoreFeaturesImprovementTest.php`.

## Test

```bash
php artisan test --filter=CoreFeaturesImprovementTest
php artisan test
```

If an existing local `.env` explicitly sets a different `APP_TIMEZONE`, update it to `Asia/Jakarta` for this current local app setup, or use the correct timezone for the deployment environment.
