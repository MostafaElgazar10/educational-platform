<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminNotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('admin.notifications.index', [
            'notifications' => $user->notifications()
                ->latest()
                ->paginate(15),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    public function markAsRead(Request $request, string $notification): RedirectResponse
    {
        $request->user()
            ->notifications()
            ->whereKey($notification)
            ->firstOrFail()
            ->markAsRead();

        return redirect()
            ->route('admin.notifications.index')
            ->with('success', 'تم تعليم الإشعار كمقروء.');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()
            ->unreadNotifications()
            ->update(['read_at' => now()]);

        return redirect()
            ->route('admin.notifications.index')
            ->with('success', 'تم تعليم جميع الإشعارات كمقروءة.');
    }
}
