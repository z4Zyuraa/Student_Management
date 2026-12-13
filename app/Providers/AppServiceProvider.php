<?php

namespace App\Providers;

use App\Services\NotificationCenterService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('layouts.app', function ($view) {
            if (!Auth::check()) {
                $view->with([
                    'headerNotifications' => collect(),
                    'headerNotificationCount' => 0,
                    'headerNotificationUnreadCount' => 0,
                ]);

                return;
            }

            $user = Auth::user();
            $notificationCenter = app(NotificationCenterService::class);

            // Rebuild reminders at most once per minute per user. The composer
            // should only read the prepared header data on most page renders.
            $notificationCenter->syncIfDueForUser($user);

            $notifications = $notificationCenter->headerNotifications($user);
            $unreadCount = $notificationCenter->unreadCount($user);

            $view->with([
                'headerNotifications' => $notifications,
                'headerNotificationCount' => $notifications->count(),
                'headerNotificationUnreadCount' => $unreadCount,
            ]);
        });
    }
}
