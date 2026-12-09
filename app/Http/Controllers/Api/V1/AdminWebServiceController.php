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
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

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
     * Daftar Ulasan Produk untuk Web Admin via RESTful Web Service.
     */
    public function reviews(): JsonResponse
    {
        return response()->json([
            'service' => 'IT Selling RESTful Web Service',
            'platform' => 'Web Control Panel (Admin)',
            'data' => [
                'total' => ProductReview::count(),
                'average_rating' => round((float) (ProductReview::avg('rating') ?? 0), 1),
                'needs_reply' => ProductReview::whereNull('admin_reply')->count(),
            ],
        ]);
    }

    /**
     * Ringkasan Laporan Penjualan untuk Web Admin via RESTful Web Service.
     */
    public function salesReport(): JsonResponse
    {
        return response()->json([
            'service' => 'IT Selling RESTful Web Service',
            'platform' => 'Web Control Panel (Admin)',
            'data' => [
                'revenue_total' => (int) Order::revenue()->sum('total'),
                'items_sold_total' => (int) OrderItem::whereHas('order', fn ($q) => $q->revenue())->sum('quantity'),
            ],
        ]);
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
        $validated = $request->validated();
        $targetStatus = OrderStatus::from($validated['status']);

        $orderService->transitionStatus(
            order: $order,
            targetStatus: $targetStatus,
            adminNote: $validated['admin_note'] ?? null,
            courierName: $validated['courier_name'] ?? null,
            trackingNumber: $validated['tracking_number'] ?? null,
        );

        return response()->json([
            'message' => 'Status pesanan berhasil diperbarui.',
            'data' => $order->fresh(['user', 'items']),
        ]);
    }
}
