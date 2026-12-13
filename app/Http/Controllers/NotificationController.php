<?php

namespace App\Http\Controllers;

use App\Models\UserNotification;
use App\Services\NotificationCenterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request, NotificationCenterService $notificationCenter): View
    {
        $user = $request->user();
        $notificationCenter->syncForUser($user);

        $filter = (string) $request->query('filter', 'all');
        if (!in_array($filter, ['all', 'unread', 'read'], true)) {
            $filter = 'all';
        }

        $query = $user->userNotifications()->latest();

        if ($filter === 'unread') {
            $query->whereNull('read_at');
        } elseif ($filter === 'read') {
            $query->whereNotNull('read_at');
        }

        $notifications = $query->paginate(15)->withQueryString();
        $unreadCount = $notificationCenter->unreadCount($user, false);

        return view('notifications.index', compact(
            'notifications',
            'filter',
            'unreadCount'
        ));
    }

    public function markAsRead(Request $request, UserNotification $notification): RedirectResponse
    {
        $this->ensureOwnedByCurrentUser($request, $notification);

        if (!$notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        return back()->with('status', 'Notification marked as read.');
    }

    public function markAsUnread(Request $request, UserNotification $notification): RedirectResponse
    {
        $this->ensureOwnedByCurrentUser($request, $notification);

        $notification->update(['read_at' => null]);

        return back()->with('status', 'Notification marked as unread.');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->userNotifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('status', 'All notifications have been marked as read.');
    }

    public function open(Request $request, UserNotification $notification): RedirectResponse
    {
        $this->ensureOwnedByCurrentUser($request, $notification);

        if (!$notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        $targetUrl = $notification->target_url;
        if (
            !is_string($targetUrl) ||
            !str_starts_with($targetUrl, '/') ||
            str_starts_with($targetUrl, '//')
        ) {
            $targetUrl = route('notifications.index');
        }

        return redirect($targetUrl);
    }

    private function ensureOwnedByCurrentUser(Request $request, UserNotification $notification): void
    {
        abort_unless((int) $notification->user_id === (int) $request->user()->id, 404);
    }
}
