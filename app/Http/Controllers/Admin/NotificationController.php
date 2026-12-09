<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Semua notifikasi, dengan filter tab (Semua / Belum Dibaca / Sudah Dibaca) dan paginasi ringkas.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->boolean('poll') || $request->wantsJson()) {
            $unreadCount = AdminNotification::whereNull('read_at')->count();
            $latest = AdminNotification::latest('id')->take(8)->get();

            return response()->json([
                'unread_count' => $unreadCount,
                'latest_id' => (int) ($latest->first()?->id ?? 0),
                'items' => $latest->map(fn (AdminNotification $n): array => [
                    'id' => $n->id,
                    'title' => $n->title,
                    'message' => $n->message,
                    'link' => $n->link,
                    'read_url' => route('admin.notifications.read', $n),
                    'is_unread' => $n->isUnread(),
                    'time_human' => $n->created_at?->diffForHumans() ?? 'Baru saja',
                ])->values(),
            ]);
        }

        $filter = $request->string('filter', 'all')->toString();
        if (! in_array($filter, ['all', 'unread', 'read'], true)) {
            $filter = 'all';
        }

        $query = AdminNotification::query()
            ->orderByRaw('read_at IS NOT NULL, created_at DESC');

        if ($filter === 'unread') {
            $query->whereNull('read_at');
        } elseif ($filter === 'read') {
            $query->whereNotNull('read_at');
        }

        $notifications = $query->paginate(10)->withQueryString();

        $counts = [
            'all' => AdminNotification::count(),
            'unread' => AdminNotification::whereNull('read_at')->count(),
            'read' => AdminNotification::whereNotNull('read_at')->count(),
        ];

        return view('admin.notifications.index', compact('notifications', 'filter', 'counts'));
    }

    /**
     * Tandai satu notifikasi sebagai sudah dibaca dan redirect ke link tujuan.
     */
    public function markRead(Request $request, AdminNotification $notification): RedirectResponse|JsonResponse
    {
        if ($notification->isUnread()) {
            $notification->update(['read_at' => now()]);
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return $notification->link
            ? redirect($notification->link)
            : back();
    }

    /**
     * Tandai semua notifikasi sebagai sudah dibaca.
     */
    public function markAllRead(Request $request): RedirectResponse|JsonResponse
    {
        AdminNotification::whereNull('read_at')->update(['read_at' => now()]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('status', 'Semua notifikasi telah ditandai sudah dibaca.');
    }

    /**
     * Hapus satu notifikasi.
     */
    public function destroy(AdminNotification $notification): RedirectResponse
    {
        $notification->delete();

        return back()->with('status', 'Notifikasi berhasil dihapus.');
    }

    /**
     * Hapus semua notifikasi yang sudah dibaca.
     */
    public function clearRead(): RedirectResponse
    {
        $deleted = AdminNotification::whereNotNull('read_at')->delete();

        return back()->with('status', $deleted > 0
            ? "{$deleted} notifikasi yang sudah dibaca berhasil dibersihkan."
            : 'Tidak ada notifikasi yang sudah dibaca untuk dibersihkan.');
    }
}
