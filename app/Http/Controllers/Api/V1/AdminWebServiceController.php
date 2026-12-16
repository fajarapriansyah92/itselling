<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Requests\Admin\ProductRequest;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\AdminNotification;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderMessage;
use App\Models\Product;
use App\Models\ProductInquiry;
use App\Models\ProductInquiryMessage;
use App\Models\ProductReview;
use App\Models\User;
use App\Models\Voucher;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class AdminWebServiceController extends Controller
{
    /**
     * Ringkasan KPI & Grafik Dashboard Web Admin via RESTful Web Service.
     */
    public function dashboard(): JsonResponse
    {
        $start = now()->subMonths(5)->startOfMonth();

        $totals = Order::revenue()
            ->where('created_at', '>=', $start)
            ->get(['total', 'created_at'])
            ->groupBy(fn (Order $order): string => $order->created_at->format('Y-m'))
            ->map(fn (Collection $orders): float => (float) $orders->sum('total'));

        $monthlyRevenue = collect(range(0, 5))->map(function (int $offset) use ($start, $totals): array {
            $month = Carbon::parse($start)->addMonths($offset);

            return [
                'label' => $month->translatedFormat('M Y'),
                'total' => $totals->get($month->format('Y-m'), 0.0),
            ];
        })->values();

        return response()->json([
            'service' => 'IT Selling RESTful Web Service',
            'platform' => 'Web Control Panel (Admin)',
            'data' => [
                'revenue_this_month' => (int) Order::revenue()->where('created_at', '>=', now()->startOfMonth())->sum('total'),
                'revenue_total' => (int) Order::revenue()->sum('total'),
                'pending_order_count' => Order::where('status', OrderStatus::Pending)->count(),
                'in_progress_order_count' => Order::whereIn('status', [OrderStatus::Paid, OrderStatus::Processing])->count(),
                'customer_count' => User::where('role', UserRole::Customer)->count(),
                'active_product_count' => Product::active()->count(),
                'unread_notifications' => AdminNotification::whereNull('read_at')->count(),
                'unread_chats' => OrderMessage::where('sender_type', 'customer')->whereNull('read_at')->count()
                    + ProductInquiryMessage::where('sender_type', 'customer')->whereNull('read_at')->count(),
                'monthly_revenue' => $monthlyRevenue,
                'top_products' => OrderItem::query()
                    ->whereHas('order', fn ($query) => $query->revenue())
                    ->selectRaw('product_id, product_name, SUM(quantity) as quantity_sold, SUM(subtotal) as revenue')
                    ->groupBy('product_id', 'product_name')
                    ->orderByDesc('revenue')
                    ->limit(5)
                    ->get(),
                'low_stock_products' => Product::active()
                    ->whereNotNull('stock')
                    ->where('stock', '<=', 5)
                    ->orderBy('stock')
                    ->limit(5)
                    ->get(),
                'latest_orders' => Order::with('user')->latest()->limit(8)->get(),
            ],
        ]);
    }

    /**
     * Daftar Produk & Jasa untuk Web Admin via RESTful Web Service.
     */
    public function products(Request $request): JsonResponse
    {
        $products = Product::query()
            ->with('category')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $keyword = '%'.$request->string('search')->trim()->toString().'%';
                $query->where(fn ($q) => $q->where('name', 'like', $keyword)->orWhere('sku', 'like', $keyword)->orWhere('brand', 'like', $keyword));
            })
            ->when($request->filled('category'), fn ($query) => $query->where('category_id', $request->integer('category')))
            ->orderBy('name')
            ->paginate(15);

        return response()->json([
            'service' => 'IT Selling RESTful Web Service',
            'platform' => 'Web Control Panel (Admin)',
            'total' => $products->total(),
            'data' => $products->items(),
        ]);
    }

    /**
     * Daftar Kategori untuk Web Admin via RESTful Web Service.
     */
    public function categories(): JsonResponse
    {
        $categories = Category::withCount('products')->orderBy('name')->get();

        return response()->json([
            'service' => 'IT Selling RESTful Web Service',
            'platform' => 'Web Control Panel (Admin)',
            'total' => $categories->count(),
            'data' => $categories,
        ]);
    }

    /**
     * Daftar Pesanan untuk Web Admin via RESTful Web Service.
     */
    public function orders(Request $request): JsonResponse
    {
        $status = OrderStatus::tryFrom($request->string('status')->toString());

        $orders = Order::query()
            ->with('user')
            ->withSum('items as items_count', 'quantity')
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15);

        return response()->json([
            'service' => 'IT Selling RESTful Web Service',
            'platform' => 'Web Control Panel (Admin)',
            'total' => $orders->total(),
            'data' => $orders->items(),
        ]);
    }

    /**
     * Daftar Pelanggan untuk Web Admin via RESTful Web Service.
     */
    public function customers(): JsonResponse
    {
        $customers = User::query()
            ->where('role', UserRole::Customer)
            ->withCount('orders')
            ->orderBy('name')
            ->paginate(15);

        return response()->json([
            'service' => 'IT Selling RESTful Web Service',
            'platform' => 'Web Control Panel (Admin)',
            'total' => $customers->total(),
            'data' => $customers->items(),
        ]);
    }

    /**
     * Daftar Percakapan Chat untuk Web Admin via RESTful Web Service.
     */
    public function chats(): JsonResponse
    {
        return response()->json([
            'service' => 'IT Selling RESTful Web Service',
            'platform' => 'Web Control Panel (Admin)',
            'data' => [
                'order_chats_count' => Order::whereHas('messages')->count(),
                'product_inquiries_count' => ProductInquiry::whereHas('messages')->count(),
                'unread_order_messages' => OrderMessage::where('sender_type', 'customer')->whereNull('read_at')->count(),
                'unread_product_messages' => ProductInquiryMessage::where('sender_type', 'customer')->whereNull('read_at')->count(),
            ],
        ]);
    }

    /**
     * Daftar Ulasan Produk lengkap (filter + statistik + daftar produk) untuk Web Admin via Web Service.
     */
    public function reviews(Request $request): JsonResponse
    {
        $query = ProductReview::query()
            ->with(['user', 'order', 'product', 'orderItem'])
            ->latest();

        if ($request->filled('rating')) {
            $query->where('rating', $request->integer('rating'));
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->integer('product_id'));
        }

        if ($request->boolean('needs_reply')) {
            $query->whereNull('admin_reply');
        }

        if ($request->filled('search')) {
            $keyword = '%'.$request->string('search')->trim().'%';
            $query->where(function ($q) use ($keyword): void {
                $q->where('comment', 'like', $keyword)
                    ->orWhereRelation('user', 'name', 'like', $keyword)
                    ->orWhereRelation('product', 'name', 'like', $keyword)
                    ->orWhereRelation('order', 'order_number', 'like', $keyword);
            });
        }

        $reviews = $query->paginate(4);

        return response()->json([
            'service' => 'IT Selling RESTful Web Service',
            'platform' => 'Web Control Panel (Admin)',
            'total' => $reviews->total(),
            'per_page' => $reviews->perPage(),
            'current_page' => $reviews->currentPage(),
            'stats' => [
                'total' => ProductReview::count(),
                'average' => round((float) (ProductReview::avg('rating') ?? 0), 1),
                'needs_reply' => ProductReview::whereNull('admin_reply')->count(),
                'five_stars' => ProductReview::where('rating', 5)->count(),
            ],
            'products' => Product::orderBy('name')->get(['id', 'name']),
            'data' => $reviews->items(),
        ]);
    }

    /**
     * Simpan balasan admin pada ulasan pelanggan via Web Service.
     */
    public function replyReview(Request $request, ProductReview $review): JsonResponse
    {
        $validated = $request->validate([
            'admin_reply' => ['required', 'string', 'min:2', 'max:1000'],
        ]);

        $review->update([
            'admin_reply' => $validated['admin_reply'],
            'admin_replied_at' => now(),
        ]);

        return response()->json([
            'message' => 'Balasan ulasan berhasil disimpan.',
            'data' => $review->fresh(),
        ]);
    }

    /**
     * Hapus ulasan pelanggan via Web Service.
     */
    public function destroyReview(ProductReview $review): JsonResponse
    {
        $review->delete();

        return response()->json([
            'message' => 'Ulasan berhasil dihapus.',
        ]);
    }

    /**
     * Laporan Penjualan lengkap per rentang tanggal untuk Web Admin via Web Service.
     */
    public function salesReport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = Carbon::parse($validated['from'] ?? now()->startOfMonth())->startOfDay();
        $to = Carbon::parse($validated['to'] ?? now())->endOfDay();

        $orders = Order::revenue()
            ->with(['user', 'items.product.category'])
            ->withSum('items as quantity_total', 'quantity')
            ->whereBetween('created_at', [$from, $to])
            ->latest()
            ->get();

        $categorySummary = OrderItem::query()
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->whereIn('order_items.order_id', $orders->modelKeys())
            ->selectRaw('categories.name as category_name, SUM(order_items.quantity) as quantity_sold, SUM(order_items.subtotal) as revenue')
            ->groupBy('categories.name')
            ->orderByDesc('revenue')
            ->get();

        $productSummary = OrderItem::query()
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->whereIn('order_items.order_id', $orders->modelKeys())
            ->selectRaw('order_items.product_name, products.sku, products.type, categories.name as category_name, SUM(order_items.quantity) as quantity_sold, SUM(order_items.subtotal) as revenue')
            ->groupBy('order_items.product_name', 'products.sku', 'products.type', 'categories.name')
            ->orderByDesc('revenue')
            ->get();

        return response()->json([
            'service' => 'IT Selling RESTful Web Service',
            'platform' => 'Web Control Panel (Admin)',
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'data' => [
                'revenue_total' => (float) $orders->sum('total'),
                'quantity_total' => (int) $orders->sum('quantity_total'),
                'orders' => $orders,
                'category_summary' => $categorySummary,
                'product_summary' => $productSummary,
            ],
        ]);
    }

    /**
     * Daftar Voucher Promo, statistik KPI, & daftar pelanggan target via Web Service.
     */
    public function vouchers(): JsonResponse
    {
        $vouchers = Voucher::with('targetUser')->latest()->paginate(12);

        $customers = User::where('role', UserRole::Customer)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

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

        return response()->json([
            'service' => 'IT Selling RESTful Web Service',
            'platform' => 'Web Control Panel (Admin)',
            'total' => $vouchers->total(),
            'per_page' => $vouchers->perPage(),
            'current_page' => $vouchers->currentPage(),
            'stats' => $stats,
            'customers' => $customers,
            'data' => $vouchers->items(),
        ]);
    }

    /**
     * Buat voucher promo baru via Web Service (akses Model hanya di sisi API).
     */
    public function storeVoucher(Request $request): JsonResponse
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
        ]);

        $voucher = Voucher::create([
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

        return response()->json([
            'message' => 'Voucher promo '.$voucher->code.' berhasil dibuat!',
            'data' => $voucher->load('targetUser'),
        ], 201);
    }

    /**
     * Aktifkan / nonaktifkan voucher via Web Service.
     */
    public function toggleVoucher(Voucher $voucher): JsonResponse
    {
        $voucher->update(['is_active' => ! $voucher->is_active]);

        return response()->json([
            'message' => $voucher->is_active
                ? "Voucher {$voucher->code} berhasil diaktifkan kembali."
                : "Voucher {$voucher->code} berhasil dinonaktifkan.",
            'data' => $voucher->fresh(),
        ]);
    }

    /**
     * Hapus voucher via Web Service.
     */
    public function destroyVoucher(Voucher $voucher): JsonResponse
    {
        $code = $voucher->code;
        $voucher->delete();

        return response()->json([
            'message' => "Voucher {$code} berhasil dihapus.",
        ]);
    }

    /**
     * Daftar Notifikasi Admin via Web Service (mendukung filter all/unread/read & mode polling).
     */
    public function notifications(Request $request): JsonResponse
    {
        if ($request->boolean('poll')) {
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

        $notifications = $query->paginate(10);

        return response()->json([
            'service' => 'IT Selling RESTful Web Service',
            'platform' => 'Web Control Panel (Admin)',
            'total' => $notifications->total(),
            'per_page' => $notifications->perPage(),
            'current_page' => $notifications->currentPage(),
            'counts' => [
                'all' => AdminNotification::count(),
                'unread' => AdminNotification::whereNull('read_at')->count(),
                'read' => AdminNotification::whereNotNull('read_at')->count(),
            ],
            'data' => $notifications->items(),
        ]);
    }

    /**
     * Tandai satu notifikasi sudah dibaca via Web Service.
     */
    public function markNotificationRead(AdminNotification $notification): JsonResponse
    {
        if ($notification->isUnread()) {
            $notification->update(['read_at' => now()]);
        }

        return response()->json([
            'success' => true,
            'link' => $notification->link,
        ]);
    }

    /**
     * Tandai semua notifikasi sudah dibaca via Web Service.
     */
    public function markAllNotificationsRead(): JsonResponse
    {
        AdminNotification::whereNull('read_at')->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi telah ditandai sudah dibaca.',
        ]);
    }

    /**
     * Bersihkan notifikasi yang sudah dibaca via Web Service.
     */
    public function clearReadNotifications(): JsonResponse
    {
        $deleted = AdminNotification::whereNotNull('read_at')->delete();

        return response()->json([
            'deleted' => $deleted,
            'message' => $deleted > 0
                ? "{$deleted} notifikasi yang sudah dibaca berhasil dibersihkan."
                : 'Tidak ada notifikasi yang sudah dibaca untuk dibersihkan.',
        ]);
    }

    /**
     * Hapus satu notifikasi via Web Service.
     */
    public function destroyNotification(AdminNotification $notification): JsonResponse
    {
        $notification->delete();

        return response()->json([
            'message' => 'Notifikasi berhasil dihapus.',
        ]);
    }

    /**
     * Balas chat konsultasi produk oleh admin via Web Service.
     */
    public function replyProductChat(Request $request, ProductInquiry $inquiry): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $message = $inquiry->messages()->create([
            'user_id' => $request->user()->id,
            'sender_type' => 'admin',
            'message' => trim($validated['message']),
        ]);

        return response()->json([
            'success' => true,
            'message' => [
                'id' => $message->id,
                'sender_type' => 'admin',
                'sender_name' => 'Anda (Admin)',
                'message' => $message->message,
                'time' => $message->created_at->format('H:i'),
                'read_at' => false,
            ],
        ], 201);
    }

    /**
     * Balas chat pesanan oleh admin via Web Service.
     */
    public function replyOrderChat(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $message = $order->messages()->create([
            'user_id' => $request->user()->id,
            'sender_type' => 'admin',
            'message' => trim($validated['message']),
        ]);

        return response()->json([
            'success' => true,
            'message' => [
                'id' => $message->id,
                'sender_type' => 'admin',
                'sender_name' => 'Anda (Admin)',
                'message' => $message->message,
                'time' => $message->created_at->format('H:i'),
                'read_at' => false,
            ],
        ], 201);
    }

    public function storeCategory(CategoryRequest $request): JsonResponse
    {
        $validated = $request->validated();

        if (isset($validated['categories']) && is_array($validated['categories'])) {
            $created = [];
            foreach ($validated['categories'] as $item) {
                $created[] = Category::create($item);
            }

            return response()->json([
                'message' => count($created).' kategori berhasil ditambahkan sekaligus.',
                'data' => $created,
            ], 201);
        }

        $category = Category::create($validated);

        return response()->json([
            'message' => 'Kategori berhasil ditambahkan.',
            'data' => $category,
        ], 201);
    }

    public function updateCategory(CategoryRequest $request, Category $category): JsonResponse
    {
        $category->update($request->validated());

        return response()->json([
            'message' => 'Kategori berhasil diperbarui.',
            'data' => $category->fresh(),
        ]);
    }

    public function destroyCategory(Category $category): JsonResponse
    {
        if ($category->products()->exists()) {
            return response()->json([
                'message' => 'Kategori masih memiliki produk sehingga tidak dapat dihapus.',
            ], 422);
        }

        $category->delete();

        return response()->json([
            'message' => 'Kategori berhasil dihapus.',
        ]);
    }

    public function storeProduct(ProductRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['type'] = Product::inferTypeFromCategory(
            isset($data['category_id']) ? (int) $data['category_id'] : null,
            $data['unit'] ?? null,
        )->value;
        $data['unit'] = filled($data['unit'] ?? null) ? trim((string) $data['unit']) : ($data['type'] === 'service' ? 'paket' : 'unit');
        $data['is_active'] = $request->boolean('is_active', true);

        $product = Product::create($data);

        return response()->json([
            'message' => 'Produk berhasil ditambahkan.',
            'data' => $product->load('category'),
        ], 201);
    }

    public function updateProduct(ProductRequest $request, Product $product): JsonResponse
    {
        $data = $request->validated();
        $data['type'] = Product::inferTypeFromCategory(
            isset($data['category_id']) ? (int) $data['category_id'] : null,
            $data['unit'] ?? null,
        )->value;
        $data['unit'] = filled($data['unit'] ?? null) ? trim((string) $data['unit']) : ($data['type'] === 'service' ? 'paket' : 'unit');
        $data['is_active'] = $request->boolean('is_active', true);

        $product->update($data);

        return response()->json([
            'message' => 'Produk berhasil diperbarui.',
            'data' => $product->fresh('category'),
        ]);
    }

    public function destroyProduct(Product $product): JsonResponse
    {
        if ($product->orderItems()->exists()) {
            return response()->json([
                'message' => 'Produk sudah memiliki riwayat transaksi sehingga tidak dapat dihapus.',
            ], 422);
        }

        $product->delete();

        return response()->json([
            'message' => 'Produk berhasil dihapus.',
        ]);
    }

    public function updateOrder(UpdateOrderStatusRequest $request, Order $order, OrderService $orderService): JsonResponse
    {
        $orderService->changeStatus(
            $order,
            $request->enum('status', OrderStatus::class),
            $request->filled('tracking_number') ? $request->string('tracking_number')->toString() : null,
        );

        return response()->json([
            'message' => "Status pesanan diubah menjadi \"{$order->status->label()}\".",
            'data' => $order->fresh(['user', 'items']),
        ]);
    }
}
