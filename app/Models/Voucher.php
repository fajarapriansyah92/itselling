<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model Voucher Promo untuk sistem diskon belanja (umum atau target pelanggan spesifik).
 */
class Voucher extends Model
{
    protected $fillable = [
        'code',
        'name',
        'discount_percent',
        'min_order',
        'max_discount',
        'user_id',
        'quota',
        'used_count',
        'expires_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_percent' => 'integer',
            'min_order' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'quota' => 'integer',
            'used_count' => 'integer',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Relasi ke pelanggan target (jika null berarti berlaku untuk semua pelanggan).
     *
     * @return BelongsTo<User, $this>
     */
    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Scope untuk mengambil voucher yang sedang aktif, belum kadaluarsa, masih punya kuota,
     * dan berhak dipakai oleh user tertentu (voucher umum + voucher khusus milik user itu).
     *
     * @param  Builder<self>  $query
     */
    public function scopeAvailableForUser(Builder $query, User $user): void
    {
        $query->where('is_active', true)
            ->whereColumn('used_count', '<', 'quota')
            ->where(function (Builder $q): void {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->where(function (Builder $q) use ($user): void {
                $q->whereNull('user_id')
                    ->orWhere('user_id', $user->id);
            });
    }

    /**
     * Validasi apakah voucher boleh dipakai oleh user pada subtotal tertentu.
     * Mengembalikan pesan error string jika tidak valid, atau null jika lolos validasi.
     */
    public function validateFor(User $user, float $subtotal): ?string
    {
        if (! $this->is_active) {
            return 'Voucher ini sedang tidak aktif.';
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return 'Masa berlaku voucher ini sudah habis.';
        }

        if ($this->used_count >= $this->quota) {
            return 'Kuota pemakaian voucher ini sudah habis.';
        }

        // Cek apakah voucher ini ditargetkan khusus untuk pelanggan tertentu
        if ($this->user_id !== null && $this->user_id !== $user->id) {
            return 'Voucher ini khusus untuk pelanggan tertentu dan tidak berlaku di akun Anda.';
        }

        $minOrder = (float) $this->min_order;
        if ($minOrder > 0 && $subtotal < $minOrder) {
            return 'Minimal belanja untuk voucher ini adalah Rp '.number_format($minOrder, 0, ',', '.').'.';
        }

        return null;
    }

    /**
     * Hitung nominal potongan harga (Rp) berdasarkan subtotal keranjang.
     */
    public function calculateDiscount(float $subtotal): float
    {
        if ($subtotal <= 0) {
            return 0.0;
        }

        $discount = round($subtotal * ($this->discount_percent / 100), 2);

        // Terapkan batas maksimal potongan jika diatur oleh admin
        if ($this->max_discount !== null && (float) $this->max_discount > 0) {
            $discount = min($discount, (float) $this->max_discount);
        }

        // Pastikan diskon tidak pernah melebihi subtotal belanja
        return min($discount, $subtotal);
    }

    /**
     * Sisa kuota yang masih tersedia.
     */
    public function remainingQuota(): int
    {
        return max(0, $this->quota - $this->used_count);
    }
}
