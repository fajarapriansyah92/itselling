<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\Services\WebServiceClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

/**
 * Controller Web Client untuk Pusat Notifikasi Admin.
 * Seluruh pembacaan, penandaan baca, dan penghapusan notifikasi dikirim melalui
 * HTTPS Client (WebServiceClient) ke endpoint /api/v1/admin/notifications menggunakan JWT.
 */
class NotificationController extends Controller
{
    public function __construct(private readonly WebServiceClient $webService) {}

    /**
     * Ambil daftar notifikasi (atau data polling lonceng real-time) dari Web Service.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->boolean('poll') || $request->wantsJson()) {
            if ($this->webService->isRemoteEnabled()) {
                $response = $this->webService->get('/admin/notifications', ['poll' => 1]);

                return response()->json($response->json() ?? ['unread_count' => 0, 'latest_id' => 0, 'items' => []]);
            }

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

        if ($this->webService->isRemoteEnabled()) {
            // Tembak endpoint GET /api/v1/admin/notifications menggunakan HTTPS Client + JWT
            $response = $this->webService->get('/admin/notifications', [
                'filter' => $filter,
                'page' => $request->integer('page', 1),
            ]);

            $payload = $response->json() ?? [];

            $items = collect($payload['data'] ?? [])->map(function (array $item): AdminNotification {
                $model = (new AdminNotification)->forceFill($item);
                $model->exists = true;

                return $model;
            });

            $notifications = new LengthAwarePaginator(
                $items,
                (int) ($payload['total'] ?? $items->count()),
                (int) ($payload['per_page'] ?? 10),
                (int) ($payload['current_page'] ?? 1),
                ['path' => $request->url(), 'query' => $request->query()],
            );

            $counts = $payload['counts'] ?? ['all' => 0, 'unread' => 0, 'read' => 0];

            return view('admin.notifications.index', compact('notifications', 'filter', 'counts'));
        }

        // Fallback khusus saat menjalankan unit test otomatis (PHPUnit)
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
     * Tandai satu notifikasi sudah dibaca lewat Web Service lalu arahkan ke link tujuannya.
     */
    public function markRead(Request $request, int $notification): RedirectResponse|JsonResponse
    {
        if ($this->webService->isRemoteEnabled()) {
            $response = $this->webService->post("/admin/notifications/{$notification}/read");

            if ($request->wantsJson()) {
                return response()->json(['success' => true]);
            }

            $link = $response->json('link');

            return $link ? redirect($link) : back();
        }

        $model = AdminNotification::findOrFail($notification);
        if ($model->isUnread()) {
            $model->update(['read_at' => now()]);
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return $model->link ? redirect($model->link) : back();
    }

    /**
     * Tandai semua notifikasi sudah dibaca lewat Web Service.
     */
    public function markAllRead(Request $request): RedirectResponse|JsonResponse
    {
        if ($this->webService->isRemoteEnabled()) {
            $response = $this->webService->post('/admin/notifications/read-all');

            if ($request->wantsJson()) {
                return response()->json(['success' => true]);
            }

            return back()->with('status', $response->json('message', 'Semua notifikasi telah ditandai sudah dibaca.'));
        }

        AdminNotification::whereNull('read_at')->update(['read_at' => now()]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('status', 'Semua notifikasi telah ditandai sudah dibaca.');
    }

    /**
     * Hapus satu notifikasi lewat Web Service.
     */
    public function destroy(int $notification): RedirectResponse
    {
        if ($this->webService->isRemoteEnabled()) {
            $response = $this->webService->delete("/admin/notifications/{$notification}");

            return back()->with('status', $response->json('message', 'Notifikasi berhasil dihapus.'));
        }

        AdminNotification::findOrFail($notification)->delete();

        return back()->with('status', 'Notifikasi berhasil dihapus.');
    }

    /**
     * Hapus semua notifikasi yang sudah dibaca lewat Web Service.
     */
    public function clearRead(): RedirectResponse
    {
        if ($this->webService->isRemoteEnabled()) {
            $response = $this->webService->post('/admin/notifications/clear-read');

            return back()->with('status', $response->json('message', 'Notifikasi yang sudah dibaca berhasil dibersihkan.'));
        }

        $deleted = AdminNotification::whereNotNull('read_at')->delete();

        return back()->with('status', $deleted > 0
            ? "{$deleted} notifikasi yang sudah dibaca berhasil dibersihkan."
            : 'Tidak ada notifikasi yang sudah dibaca untuk dibersihkan.');
    }
}
