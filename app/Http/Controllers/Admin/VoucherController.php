<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Controller Panel Admin untuk mengelola pembuatan, target pelanggan, dan status Voucher Promo.
 */
class VoucherController extends Controller
{
    /**
     * Tampilkan halaman manajemen Voucher Promo beserta statistik ringkas & daftar pelanggan target.
     */
    public function index(): View
    {
        $vouchers = Voucher::with('targetUser')
            ->latest()
            ->paginate(12);

        // Daftar pelanggan aktif untuk dropdown pilihan "Target Pelanggan Spesifik"
        $customers = User::where('role', UserRole::Customer)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        // Statistik ringkas untuk 4 kartu KPI di bagian atas halaman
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
     * Simpan voucher promo baru (bisa untuk semua pelanggan atau ditargetkan ke 1 pelanggan tertentu).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:vouchers,code'],
            'name' => ['required', 'string', 'max:120'],
            'discount_percent' => ['required', 'integer', 'min:1', 'max:90'],
            'min_order' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'quota' => ['required', 'integer', 'min:1', 'max:100000'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ], [
            'code.unique' => 'Kode voucher tersebut sudah digunakan, silakan pakai kode lain.',
            'code.alpha_dash' => 'Kode voucher hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'discount_percent.max' => 'Diskon maksimal adalah 90%.',
            'expires_at.after' => 'Tanggal berlaku harus lebih besar dari waktu sekarang.',
        ]);

        Voucher::create([
            // Pastikan kode voucher selalu tersimpan dalam HURUF BESAR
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
     * Aktifkan atau nonaktifkan voucher secara cepat.
     */
    public function toggle(Voucher $voucher): RedirectResponse
    {
        $voucher->update(['is_active' => ! $voucher->is_active]);

        return back()->with(
            'status',
            $voucher->is_active
                ? "Voucher {$voucher->code} berhasil diaktifkan kembali."
                : "Voucher {$voucher->code} berhasil dinonaktifkan."
        );
    }

    /**
     * Hapus voucher dari database.
     */
    public function destroy(Voucher $voucher): RedirectResponse
    {
        $code = $voucher->code;
        $voucher->delete();

        return back()->with('status', "Voucher {$code} berhasil dihapus.");
    }
}
