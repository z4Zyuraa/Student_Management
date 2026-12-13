Plant3ra Study Timer Blade Fix

Purpose:
Fix the initial timer status text that referenced timerMessages as a PHP constant before the JavaScript variable existed.

Install:
1. Back up resources/views/study/index.blade.php.
2. Extract this ZIP into the Plant3ra project root and allow the file to be replaced.
3. Run: php artisan view:clear
4. Run: php artisan test --filter=SettingsPreferencesTest
5. Run: php artisan test

This patch changes only the initial status text in the Study Planner Blade view. It does not change database schema, timer calculations, or user preferences.
