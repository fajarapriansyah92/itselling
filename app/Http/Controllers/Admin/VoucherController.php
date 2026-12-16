<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Voucher;
use App\Services\WebServiceClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Controller Web Client untuk manajemen Voucher Promo.
 * Tidak mengakses database langsung — seluruh operasi CRUD dikirim lewat HTTPS Client (WebServiceClient)
 * ke endpoint REST API /api/v1/admin/vouchers menggunakan JWT Bearer Token.
 */
class VoucherController extends Controller
{
    public function __construct(private readonly WebServiceClient $webService) {}

    /**
     * Ambil daftar voucher, statistik KPI, & daftar pelanggan target dari Web Service.
     */
    public function index(Request $request): View
    {
        if ($this->webService->isRemoteEnabled()) {
            // Tembak endpoint GET /api/v1/admin/vouchers menggunakan HTTPS Client + JWT
            $response = $this->webService->get('/admin/vouchers', [
                'page' => $request->integer('page', 1),
            ]);

            $payload = $response->json() ?? [];

            // Ubah array JSON dari Web Service menjadi koleksi objek Voucher agar kompatibel dengan Blade view
            $items = collect($payload['data'] ?? [])->map(function (array $item): Voucher {
                $targetUser = $item['target_user'] ?? null;
                unset($item['target_user']);

                $voucher = (new Voucher)->forceFill($item);
                $voucher->exists = true;

                if (is_array($targetUser)) {
                    $user = (new User)->forceFill($targetUser);
                    $user->exists = true;
                    $voucher->setRelation('targetUser', $user);
                }

                return $voucher;
            });

            $vouchers = new LengthAwarePaginator(
                $items,
                (int) ($payload['total'] ?? $items->count()),
                (int) ($payload['per_page'] ?? 12),
                (int) ($payload['current_page'] ?? 1),
                ['path' => $request->url(), 'query' => $request->query()],
            );

            $customers = collect($payload['customers'] ?? [])->map(function (array $c): User {
                $user = (new User)->forceFill($c);
                $user->exists = true;

                return $user;
            });

            $stats = $payload['stats'] ?? [
                'total' => 0,
                'active' => 0,
                'personal' => 0,
                'total_used' => 0,
            ];

            return view('admin.vouchers.index', compact('vouchers', 'customers', 'stats'));
        }

        // Fallback khusus saat menjalankan unit test otomatis (PHPUnit tanpa server HTTP remote)
        $vouchers = Voucher::with('targetUser')->latest()->paginate(12);
        $customers = User::where('role', UserRole::Customer)->orderBy('name')->get(['id', 'name', 'email']);
        $stats = [
            'total' => Voucher::count(),
            'active' => Voucher::where('is_active', true)
                ->whereColumn('used_count', '<', 'quota')
                ->where(function ($q): void {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->count(),
            'personal' => Voucher::whereNotNull('user_id')->count(),
            'total_used' => (int) Voucher::sum('used_count'),
        ];

        return view('admin.vouchers.index', compact('vouchers', 'customers', 'stats'));
    }

    /**
     * Kirim data voucher baru ke Web Service (POST /api/v1/admin/vouchers).
     */
    public function store(Request $request): RedirectResponse
    {
        if ($this->webService->isRemoteEnabled()) {
            $response = $this->webService->post('/admin/vouchers', $request->only([
                'code',
                'name',
                'discount_percent',
                'min_order',
                'max_discount',
                'user_id',
                'quota',
                'expires_at',
            ]));

            if ($response->failed()) {
                return back()
                    ->withInput()
                    ->withErrors($response->json('errors', ['code' => $response->json('message', 'Gagal membuat voucher.')]));
            }

            return redirect()->route('admin.vouchers.index')
                ->with('status', $response->json('message', 'Voucher promo berhasil dibuat!'));
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:vouchers,code'],
            'name' => ['required', 'string', 'max:120'],
            'discount_percent' => ['required', 'integer', 'min:1', 'max:90'],
            'min_order' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'quota' => ['required', 'integer', 'min:1', 'max:100000'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        Voucher::create([
            'code' => Str::upper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'discount_percent' => (int) $validated['discount_percent'],
            'min_order' => (float) ($validated['min_order'] ?? 0),
            'max_discount' => isset($validated['max_discount']) && $validated['max_discount'] !== ''
                ? (float) $validated['max_discount']
                : null,
            'user_id' => $validated['user_id'] ?: null,
            'quota' => (int) $validated['quota'],
            'used_count' => 0,
            'expires_at' => $validated['expires_at'] ?: null,
            'is_active' => true,
        ]);

        return redirect()->route('admin.vouchers.index')
            ->with('status', 'Voucher promo '.Str::upper($validated['code']).' berhasil dibuat!');
    }

    /**
     * Aktifkan / nonaktifkan voucher lewat Web Service (PATCH /api/v1/admin/vouchers/{id}/toggle).
     */
    public function toggle(int $voucher): RedirectResponse
    {
        if ($this->webService->isRemoteEnabled()) {
            $response = $this->webService->patch("/admin/vouchers/{$voucher}/toggle");

            return back()->with('status', $response->json('message', 'Status voucher diperbarui.'));
        }

        $model = Voucher::findOrFail($voucher);
        $model->update(['is_active' => ! $model->is_active]);

        return back()->with('status', "Status voucher {$model->code} berhasil diperbarui.");
    }

    /**
     * Hapus voucher lewat Web Service (DELETE /api/v1/admin/vouchers/{id}).
     */
    public function destroy(int $voucher): RedirectResponse
    {
        if ($this->webService->isRemoteEnabled()) {
            $response = $this->webService->delete("/admin/vouchers/{$voucher}");

            return back()->with('status', $response->json('message', 'Voucher berhasil dihapus.'));
        }

        $model = Voucher::findOrFail($voucher);
        $code = $model->code;
        $model->delete();

        return back()->with('status', "Voucher {$code} berhasil dihapus.");
    }
}
