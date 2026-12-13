# Plant3ra Language Switch Patch

Adds account-level interface language selection for English and Bahasa Indonesia. The patch preserves the previously delivered adaptive bottom-navigation implementation and mobile UI refinements.

## Files changed
- Adds `locale` to `user_preferences` through an additive migration.
- Adds `SetUserLocale` middleware to Laravel's web middleware group.
- Adds Settings > Language section and update route.
- Adds Indonesian JSON translations for the main application pages, responsive navigation, and settings.
- Localizes notification labels, timer status messages, display date names, and common confirmation dialogs.
- Adds four feature tests for language persistence and per-account isolation.

## Install
1. Back up the project and SQLite database.
2. Extract this ZIP into the Plant3ra project root, allowing matching files to merge/replace.
3. Run `php artisan migrate`.
4. Run `php artisan optimize:clear`.
5. Run `php artisan test --filter=SettingsLanguageTest`, then `php artisan test`.

No APP_KEY generation or database reset is required. Existing preference rows default to English because the new column has a default of `en`. Do not run `migrate:fresh`.
