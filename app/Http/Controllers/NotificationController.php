<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $user = $request->user();

        $filter = $request->string('filter', 'all')->toString();

        $query = $user->notifications()->latest();
        if ($filter === 'unread') {
            $query->whereNull('read_at');
        } elseif ($filter === 'read') {
            $query->whereNotNull('read_at');
        }

        $notifications = $query->paginate(20)->withQueryString();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $notifications,
                'unread_count' => $user->unreadNotifications()->count(),
            ]);
        }

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $user->unreadNotifications()->count(),
            'filter' => $filter,
        ]);
    }

    public function markAsRead(Request $request, string $notification): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $record = $user->notifications()->where('id', $notification)->first();
        if (! $record) {
            // Başka kullanıcının bildirimi ise 403; hiç yoksa 404.
            $exists = \DB::table('notifications')->where('id', $notification)->exists();
            abort($exists ? 403 : 404);
        }

        $record->markAsRead();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => $user->unreadNotifications()->count(),
                'url' => $record->data['url'] ?? null,
            ]);
        }

        $url = $record->data['url'] ?? null;

        return $url ? redirect($url) : back()->with('status', 'Bildirim okundu olarak işaretlendi.');
    }

    public function markAllAsRead(Request $request): JsonResponse|RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => 0,
            ]);
        }

        return back()->with('status', 'Tüm bildirimler okundu olarak işaretlendi.');
    }
}
