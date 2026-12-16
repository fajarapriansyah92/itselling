<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\WebServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Controller Web Client untuk Laporan Penjualan.
 * Mengambil seluruh data rekap omzet, daftar pesanan, dan ringkasan kategori/produk
 * melalui Web Service (GET /api/v1/admin/reports/sales) menggunakan JWT Bearer Token.
 */
class SalesReportController extends Controller
{
    public function __construct(private readonly WebServiceClient $webService) {}

    /**
     * Tampilkan laporan penjualan dalam rentang tanggal tertentu.
     */
    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = Carbon::parse($validated['from'] ?? now()->startOfMonth())->startOfDay();
        $to = Carbon::parse($validated['to'] ?? now())->endOfDay();

        if ($this->webService->isRemoteEnabled()) {
            // Tembak endpoint GET /api/v1/admin/reports/sales menggunakan HTTPS Client + JWT
            $response = $this->webService->get('/admin/reports/sales', [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ]);

            if ($response->successful()) {
                $data = $response->json('data', []);

                $orders = collect($data['orders'] ?? [])->map(function (array $item): Order {
                    $userData = $item['user'] ?? null;
                    $itemsData = $item['items'] ?? [];
                    unset($item['user'], $item['items']);

                    $order = (new Order)->forceFill($item);
                    $order->exists = true;

                    if (is_array($userData)) {
                        $user = (new User)->forceFill($userData);
                        $user->exists = true;
                        $order->setRelation('user', $user);
                    }

                    $orderItems = collect($itemsData)->map(function (array $oi): OrderItem {
                        $model = (new OrderItem)->forceFill($oi);
                        $model->exists = true;

                        return $model;
                    });
                    $order->setRelation('items', $orderItems);

                    return $order;
                });

                $categorySummary = collect($data['category_summary'] ?? [])->map(fn (array $row): object => (object) $row);
                $productSummary = collect($data['product_summary'] ?? [])->map(fn (array $row): object => (object) $row);

                return view('admin.reports.sales', [
                    'from' => $from,
                    'to' => $to,
                    'orders' => $orders,
                    'categorySummary' => $categorySummary,
                    'productSummary' => $productSummary,
                    'revenueTotal' => (float) ($data['revenue_total'] ?? 0),
                    'quantityTotal' => (int) ($data['quantity_total'] ?? 0),
                ]);
            }
        }

        // Fallback khusus saat menjalankan unit test otomatis (PHPUnit)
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

        return view('admin.reports.sales', [
            'from' => $from,
            'to' => $to,
            'orders' => $orders,
            'categorySummary' => $categorySummary,
            'productSummary' => $productSummary,
            'revenueTotal' => $orders->sum('total'),
            'quantityTotal' => (int) $orders->sum('quantity_total'),
        ]);
    }
}
