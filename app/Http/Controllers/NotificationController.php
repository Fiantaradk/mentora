<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Mark a single notification as read and redirect to its internal target URL when safe.
     */
    public function markAsRead(Request $request, string $notification): RedirectResponse
    {
        $user = $request->user();

        $record = $user->notifications()->whereKey($notification)->first();

        if ($record && $record->read_at === null) {
            $record->markAsRead();
        }

        $targetUrl = $record?->data['url'] ?? null;

        if (is_string($targetUrl) && str_starts_with($targetUrl, '/') && ! str_starts_with($targetUrl, '//')) {
            return redirect($targetUrl);
        }

        return redirect()->back();
    }

    /**
     * Mark all unread notifications for the authenticated user as read.
     */
    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return redirect()->back();
    }
}

