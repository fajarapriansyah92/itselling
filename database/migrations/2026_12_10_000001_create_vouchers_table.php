<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi: membuat tabel vouchers dan menambah kolom voucher pada tabel orders.
     */
    public function up(): void
    {
        // 1. Tabel utama untuk menyimpan kode voucher promo (umum maupun khusus target pelanggan)
        Schema::create('vouchers', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 50)->unique(); // Kode unik voucher (huruf besar, misal DSC15)
            $table->string('name', 120); // Nama/judul promo yang tampil di aplikasi
            $table->unsignedTinyInteger('discount_percent'); // Persentase diskon (1 - 90%)
            $table->decimal('min_order', 14, 2)->default(0); // Minimal subtotal belanja agar voucher bisa dipakai
            $table->decimal('max_discount', 14, 2)->nullable(); // Batas maksimal nominal potongan Rp (opsional)
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // Jika diisi, voucher KHUSUS untuk pelanggan ini saja
            $table->unsignedInteger('quota')->default(10); // Batas maksimal berapa kali voucher boleh digunakan
            $table->unsignedInteger('used_count')->default(0); // Jumlah pemakaian voucher saat ini
            $table->timestamp('expires_at')->nullable(); // Tanggal kadaluarsa voucher (opsional)
            $table->boolean('is_active')->default(true); // Status aktif / nonaktif
            $table->timestamps();
        });

        // 2. Tambah kolom pencatatan kode voucher & nominal diskon pada tabel orders
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('voucher_code', 50)->nullable()->after('total');
            $table->decimal('discount_amount', 14, 2)->default(0)->after('voucher_code');
        });
    }

    /**
     * Batalkan migrasi jika di-rollback.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['voucher_code', 'discount_amount']);
        });

        Schema::dropIfExists('vouchers');
    }
};
