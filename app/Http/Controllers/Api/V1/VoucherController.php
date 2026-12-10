<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Controller REST API untuk fitur Voucher Promo di Aplikasi Mobile (Wajib JWT Bearer Token).
 */
class VoucherController extends Controller
{
    /**
     * Ambil daftar voucher aktif yang berhak digunakan oleh pelanggan yang sedang login
     * (gabungan voucher khusus yang ditargetkan ke akun user + voucher promo umum).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $vouchers = Voucher::query()
            ->availableForUser($user)
            // Prioritaskan voucher khusus personal di urutan paling atas, lalu diskon terbesar
            ->orderByRaw('user_id IS NULL ASC')
            ->orderByDesc('discount_percent')
            ->get()
            ->map(fn (Voucher $voucher): array => [
                'id' => $voucher->id,
                'code' => $voucher->code,
                'name' => $voucher->name,
                'discount_percent' => $voucher->discount_percent,
                'min_order' => (float) $voucher->min_order,
                'max_discount' => $voucher->max_discount !== null ? (float) $voucher->max_discount : null,
                'is_personal' => $voucher->user_id !== null,
                'remaining_quota' => $voucher->remainingQuota(),
                'expires_at' => $voucher->expires_at?->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'data' => $vouchers,
        ]);
    }

    /**
     * Validasi kode voucher saat user klik "Terapkan" di halaman Checkout APK,
     * lalu hitung nominal potongan (Rp) dan total akhir secara akurat di server.
     */
    public function validateCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ]);

        // Normalisasi kode voucher ke huruf besar & hapus spasi pinggir
        $code = strtoupper(trim($validated['code']));
        $subtotal = (float) $validated['subtotal'];

        $voucher = Voucher::where('code', $code)->first();

        if ($voucher === null) {
            return response()->json([
                'message' => "Kode voucher \"{$code}\" tidak ditemukan.",
            ], 422);
        }

        // Jalankan pengecekan aktif, kadaluarsa, kuota, target user, dan minimal belanja
        $error = $voucher->validateFor($request->user(), $subtotal);

        if ($error !== null) {
            return response()->json([
                'message' => $error,
            ], 422);
        }

        $discountAmount = $voucher->calculateDiscount($subtotal);
        $finalTotal = max(0, $subtotal - $discountAmount);

        return response()->json([
            'message' => "Voucher {$voucher->code} berhasil diterapkan! Hemat Rp ".number_format($discountAmount, 0, ',', '.').'.',
            'data' => [
                'id' => $voucher->id,
                'code' => $voucher->code,
                'name' => $voucher->name,
                'discount_percent' => $voucher->discount_percent,
                'discount_amount' => $discountAmount,
                'subtotal' => $subtotal,
                'final_total' => $finalTotal,
                'is_personal' => $voucher->user_id !== null,
            ],
        ]);
    }
}
