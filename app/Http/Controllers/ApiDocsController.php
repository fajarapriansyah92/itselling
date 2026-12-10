<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApiDocsController extends Controller
{
    public function index(): View
    {
        return view('api-docs');
    }

    public function spec(Request $request): JsonResponse
    {
        $baseUrl = rtrim($request->getSchemeAndHttpHost(), '/');

        return response()->json([
            'openapi' => '3.0.3',
            'info' => [
                'title' => 'Digital Solusi Cerdas — RESTful Web Service API',
                'version' => '1.0.0',
                'description' => 'Dokumentasi resmi RESTful Web Service berbasis JWT (JSON Web Token) untuk 2 platform sekaligus: **Aplikasi Mobile Android (Flutter)** dan **Web Control Panel (Admin Laravel)**. Klik **POST /api/v1/auth/login** untuk mendapatkan JWT Token, lalu klik tombol **Authorize** di kanan atas untuk menguji endpoint privat & admin secara langsung.',
            ],
            'servers' => [
                [
                    'url' => $baseUrl,
                    'description' => 'Active Web Service Server',
                ],
            ],
            'tags' => [
                ['name' => '1. Auth & JWT', 'description' => 'Login, registrasi, pertukaran JWT Bearer Token, profil & logout.'],
                ['name' => '2. Katalog Publik', 'description' => 'Daftar kategori, produk, detail produk, dan ulasan (tanpa token).'],
                ['name' => '3. Pesanan & Pembayaran', 'description' => 'Transaksi pesanan pelanggan (Wajib JWT Bearer Token).'],
                ['name' => '4. Chat & Ulasan', 'description' => 'Obrolan pesanan, konsultasi produk, dan pengiriman rating bintang.'],
                ['name' => '5. Admin Web Service', 'description' => 'Endpoint RESTful khusus Platform ke-2 Web Admin (Wajib JWT Role Admin).'],
            ],
            'components' => [
                'securitySchemes' => [
                    'bearerAuth' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                        'bearerFormat' => 'JWT',
                        'description' => 'Masukkan JWT Token (eyJ...) yang diperoleh dari endpoint POST /api/v1/auth/login (tanpa kata "Bearer ").',
                    ],
                ],
            ],
            'paths' => [
                // 1. Auth & JWT
                '/api/v1/auth/login' => [
                    'post' => [
                        'tags' => ['1. Auth & JWT'],
                        'summary' => 'Login & Dapatkan JWT Token (HS256)',
                        'description' => 'Mengautentikasi akun pelanggan atau admin dan mengembalikan JWT Token (`token`) untuk dipakai pada header `Authorization: Bearer <token>`.',
                        'requestBody' => [
                            'required' => true,
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        'type' => 'object',
                                        'required' => ['email', 'password'],
                                        'properties' => [
                                            'email' => ['type' => 'string', 'example' => 'admin@itselling.test'],
                                            'password' => ['type' => 'string', 'example' => 'password'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Berhasil login dan mengembalikan JWT Token + data user.'],
                            '422' => ['description' => 'Email atau kata sandi salah.'],
                        ],
                    ],
                ],
                '/api/v1/auth/register' => [
                    'post' => [
                        'tags' => ['1. Auth & JWT'],
                        'summary' => 'Registrasi Akun Pelanggan Baru',
                        'requestBody' => [
                            'required' => true,
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        'type' => 'object',
                                        'required' => ['name', 'email', 'password', 'password_confirmation'],
                                        'properties' => [
                                            'name' => ['type' => 'string', 'example' => 'Budi Santoso'],
                                            'email' => ['type' => 'string', 'example' => 'budi@example.com'],
                                            'password' => ['type' => 'string', 'example' => 'password123'],
                                            'password_confirmation' => ['type' => 'string', 'example' => 'password123'],
                                            'phone' => ['type' => 'string', 'example' => '081234567890'],
                                            'address' => ['type' => 'string', 'example' => 'Jl. Sudirman No. 10, Jakarta'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'responses' => [
                            '201' => ['description' => 'Akun berhasil didaftarkan.'],
                            '422' => ['description' => 'Validasi gagal / email sudah terdaftar.'],
                        ],
                    ],
                ],
                '/api/v1/auth/me' => [
                    'get' => [
                        'tags' => ['1. Auth & JWT'],
                        'summary' => 'Cek Identitas User dari JWT Aktif',
                        'security' => [['bearerAuth' => []]],
                        'responses' => [
                            '200' => ['description' => 'Mengembalikan data user yang sedang login berdasarkan JWT.'],
                            '401' => ['description' => 'Token tidak valid atau tidak dikirim.'],
                        ],
                    ],
                ],
                '/api/v1/auth/refresh' => [
                    'post' => [
                        'tags' => ['1. Auth & JWT'],
                        'summary' => 'Perbarui (Refresh) JWT Token',
                        'security' => [['bearerAuth' => []]],
                        'responses' => [
                            '200' => ['description' => 'JWT Token baru berhasil diterbitkan.'],
                        ],
                    ],
                ],
                '/api/v1/auth/logout' => [
                    'post' => [
                        'tags' => ['1. Auth & JWT'],
                        'summary' => 'Logout & Invalidasi Token',
                        'security' => [['bearerAuth' => []]],
                        'responses' => [
                            '200' => ['description' => 'Berhasil keluar dan token dinonaktifkan.'],
                        ],
                    ],
                ],
                '/api/v1/profile' => [
                    'get' => [
                        'tags' => ['1. Auth & JWT'],
                        'summary' => 'Ambil Profil Pengguna',
                        'security' => [['bearerAuth' => []]],
                        'responses' => ['200' => ['description' => 'Detail profil pengguna.']],
                    ],
                    'put' => [
                        'tags' => ['1. Auth & JWT'],
                        'summary' => 'Perbarui Profil Pengguna',
                        'security' => [['bearerAuth' => []]],
                        'requestBody' => [
                            'required' => true,
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        'type' => 'object',
                                        'properties' => [
                                            'name' => ['type' => 'string', 'example' => 'Nama Baru'],
                                            'phone' => ['type' => 'string', 'example' => '08123456789'],
                                            'address' => ['type' => 'string', 'example' => 'Alamat Baru'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'responses' => ['200' => ['description' => 'Profil berhasil diperbarui.']],
                    ],
                ],

                // 2. Katalog Publik
                '/api/v1/categories' => [
                    'get' => [
                        'tags' => ['2. Katalog Publik'],
                        'summary' => 'Daftar Semua Kategori Produk & Jasa',
                        'responses' => ['200' => ['description' => 'Daftar kategori dalam format JSON.']],
                    ],
                ],
                '/api/v1/products' => [
                    'get' => [
                        'tags' => ['2. Katalog Publik'],
                        'summary' => 'Daftar Katalog Produk & Jasa',
                        'parameters' => [
                            ['name' => 'search', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string'], 'description' => 'Kata kunci pencarian produk.'],
                            ['name' => 'category', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string'], 'description' => 'Slug kategori.'],
                            ['name' => 'type', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string', 'enum' => ['hardware', 'software', 'service']]],
                            ['name' => 'page', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'integer', 'example' => 1]],
                        ],
                        'responses' => ['200' => ['description' => 'Daftar produk dengan paginasi.']],
                    ],
                ],
                '/api/v1/products/{slug}' => [
                    'get' => [
                        'tags' => ['2. Katalog Publik'],
                        'summary' => 'Detail Produk Berdasarkan Slug',
                        'parameters' => [
                            ['name' => 'slug', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'example' => 'laptop-thinkpad-x1'],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Detail produk lengkap.'],
                            '404' => ['description' => 'Produk tidak ditemukan.'],
                        ],
                    ],
                ],
                '/api/v1/products/{product}/reviews' => [
                    'get' => [
                        'tags' => ['2. Katalog Publik'],
                        'summary' => 'Daftar Ulasan & Rating Produk',
                        'parameters' => [
                            ['name' => 'product', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer'], 'example' => 1],
                        ],
                        'responses' => ['200' => ['description' => 'Ringkasan rating & daftar ulasan pembeli.']],
                    ],
                ],

                // 3. Pesanan & Pembayaran
                '/api/v1/orders' => [
                    'get' => [
                        'tags' => ['3. Pesanan & Pembayaran'],
                        'summary' => 'Daftar Riwayat Pesanan Saya',
                        'security' => [['bearerAuth' => []]],
                        'responses' => ['200' => ['description' => 'Daftar pesanan milik user yang login.']],
                    ],
                    'post' => [
                        'tags' => ['3. Pesanan & Pembayaran'],
                        'summary' => 'Buat Pesanan Baru (Checkout)',
                        'security' => [['bearerAuth' => []]],
                        'requestBody' => [
                            'required' => true,
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        'type' => 'object',
                                        'required' => ['recipient_name', 'recipient_phone', 'shipping_address', 'items'],
                                        'properties' => [
                                            'recipient_name' => ['type' => 'string', 'example' => 'Budi Santoso'],
                                            'recipient_phone' => ['type' => 'string', 'example' => '081234567890'],
                                            'shipping_address' => ['type' => 'string', 'example' => 'Jl. Merdeka No. 1, Jakarta'],
                                            'notes' => ['type' => 'string', 'example' => 'Tolong kirim hari ini'],
                                            'items' => [
                                                'type' => 'array',
                                                'items' => [
                                                    'type' => 'object',
                                                    'properties' => [
                                                        'product_id' => ['type' => 'integer', 'example' => 1],
                                                        'quantity' => ['type' => 'integer', 'example' => 1],
                                                    ],
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'responses' => [
                            '201' => ['description' => 'Pesanan berhasil dibuat.'],
                            '422' => ['description' => 'Stok tidak mencukupi atau data tidak valid.'],
                        ],
                    ],
                ],
                '/api/v1/orders/{order}' => [
                    'get' => [
                        'tags' => ['3. Pesanan & Pembayaran'],
                        'summary' => 'Detail & Tracking Pesanan',
                        'security' => [['bearerAuth' => []]],
                        'parameters' => [
                            ['name' => 'order', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string'], 'description' => 'Nomor invoice (misal INV-20261209-XXXXXX).'],
                        ],
                        'responses' => ['200' => ['description' => 'Detail pesanan lengkap beserta item & status.']],
                    ],
                ],
                '/api/v1/orders/{order}/snap-token' => [
                    'post' => [
                        'tags' => ['3. Pesanan & Pembayaran'],
                        'summary' => 'Generate Midtrans Snap Token Pembayaran',
                        'security' => [['bearerAuth' => []]],
                        'parameters' => [
                            ['name' => 'order', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']],
                        ],
                        'responses' => ['200' => ['description' => 'Snap token & redirect URL pembayaran.']],
                    ],
                ],
                '/api/v1/orders/{order}/receive' => [
                    'post' => [
                        'tags' => ['3. Pesanan & Pembayaran'],
                        'summary' => 'Konfirmasi Barang Diterima oleh Pembeli',
                        'security' => [['bearerAuth' => []]],
                        'parameters' => [
                            ['name' => 'order', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']],
                        ],
                        'responses' => ['200' => ['description' => 'Pesanan ditandai sudah diterima pembeli.']],
                    ],
                ],
                '/api/v1/orders/{order}/cancel' => [
                    'post' => [
                        'tags' => ['3. Pesanan & Pembayaran'],
                        'summary' => 'Batalkan Pesanan (Khusus Status Pending)',
                        'security' => [['bearerAuth' => []]],
                        'parameters' => [
                            ['name' => 'order', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']],
                        ],
                        'responses' => ['200' => ['description' => 'Pesanan berhasil dibatalkan.']],
                    ],
                ],

                // 4. Chat & Ulasan
                '/api/v1/orders/{order}/messages' => [
                    'get' => [
                        'tags' => ['4. Chat & Ulasan'],
                        'summary' => 'Riwayat Chat pada Pesanan',
                        'security' => [['bearerAuth' => []]],
                        'parameters' => [
                            ['name' => 'order', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']],
                        ],
                        'responses' => ['200' => ['description' => 'Daftar pesan obrolan pesanan.']],
                    ],
                    'post' => [
                        'tags' => ['4. Chat & Ulasan'],
                        'summary' => 'Kirim Pesan Chat pada Pesanan',
                        'security' => [['bearerAuth' => []]],
                        'parameters' => [
                            ['name' => 'order', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']],
                        ],
                        'requestBody' => [
                            'required' => true,
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        'type' => 'object',
                                        'required' => ['message'],
                                        'properties' => [
                                            'message' => ['type' => 'string', 'example' => 'Halo admin, pesanan saya kapan dikirim?'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'responses' => ['201' => ['description' => 'Pesan berhasil dikirim.']],
                    ],
                ],
                '/api/v1/user/inquiries' => [
                    'get' => [
                        'tags' => ['4. Chat & Ulasan'],
                        'summary' => 'Daftar Riwayat Konsultasi Produk Pengguna',
                        'security' => [['bearerAuth' => []]],
                        'responses' => ['200' => ['description' => 'Daftar sesi tanya jawab produk.']],
                    ],
                ],
                '/api/v1/orders/{order}/reviews' => [
                    'post' => [
                        'tags' => ['4. Chat & Ulasan'],
                        'summary' => 'Kirim Ulasan & Rating Bintang (1-5)',
                        'security' => [['bearerAuth' => []]],
                        'parameters' => [
                            ['name' => 'order', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']],
                        ],
                        'requestBody' => [
                            'required' => true,
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        'type' => 'object',
                                        'required' => ['product_id', 'rating'],
                                        'properties' => [
                                            'product_id' => ['type' => 'integer', 'example' => 1],
                                            'rating' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 5, 'example' => 5],
                                            'comment' => ['type' => 'string', 'example' => 'Barang ori, pengiriman cepat!'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'responses' => ['201' => ['description' => 'Ulasan berhasil disimpan.']],
                    ],
                ],

                // 5. Admin Web Service
                '/api/v1/admin/dashboard' => [
                    'get' => [
                        'tags' => ['5. Admin Web Service'],
                        'summary' => 'Statistik KPI Dashboard Admin',
                        'security' => [['bearerAuth' => []]],
                        'responses' => [
                            '200' => ['description' => 'Ringkasan omzet, total pesanan, produk, pelanggan, dan notifikasi.'],
                            '403' => ['description' => 'Akses ditolak (bukan role admin).'],
                        ],
                    ],
                ],
                '/api/v1/admin/products' => [
                    'get' => [
                        'tags' => ['5. Admin Web Service'],
                        'summary' => 'Daftar Produk (Admin)',
                        'security' => [['bearerAuth' => []]],
                        'responses' => ['200' => ['description' => 'Daftar seluruh produk untuk panel admin.']],
                    ],
                    'post' => [
                        'tags' => ['5. Admin Web Service'],
                        'summary' => 'Tambah Produk Baru via Web Service',
                        'security' => [['bearerAuth' => []]],
                        'responses' => ['201' => ['description' => 'Produk berhasil ditambahkan.']],
                    ],
                ],
                '/api/v1/admin/categories' => [
                    'get' => [
                        'tags' => ['5. Admin Web Service'],
                        'summary' => 'Daftar Kategori (Admin)',
                        'security' => [['bearerAuth' => []]],
                        'responses' => ['200' => ['description' => 'Daftar kategori beserta jumlah produk.']],
                    ],
                ],
                '/api/v1/admin/orders' => [
                    'get' => [
                        'tags' => ['5. Admin Web Service'],
                        'summary' => 'Daftar Semua Pesanan Masuk (Admin)',
                        'security' => [['bearerAuth' => []]],
                        'responses' => ['200' => ['description' => 'Daftar seluruh pesanan pelanggan.']],
                    ],
                ],
                '/api/v1/admin/customers' => [
                    'get' => [
                        'tags' => ['5. Admin Web Service'],
                        'summary' => 'Daftar Pelanggan Terdaftar (Admin)',
                        'security' => [['bearerAuth' => []]],
                        'responses' => ['200' => ['description' => 'Daftar pelanggan & total belanja.']],
                    ],
                ],
                '/api/v1/admin/reports/sales' => [
                    'get' => [
                        'tags' => ['5. Admin Web Service'],
                        'summary' => 'Data Laporan Penjualan (Admin)',
                        'security' => [['bearerAuth' => []]],
                        'responses' => ['200' => ['description' => 'Rekap laporan penjualan berdasarkan periode.']],
                    ],
                ],
            ],
        ]);
    }
}
