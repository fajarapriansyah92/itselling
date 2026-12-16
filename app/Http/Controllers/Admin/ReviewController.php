<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use App\Services\WebServiceClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

/**
 * Controller Web Client untuk manajemen Ulasan Produk & Rating.
 * Seluruh operasi baca, balas, dan hapus ulasan menembak ke Web Service (/api/v1/admin/reviews)
 * menggunakan HTTPS Client (WebServiceClient) + JWT Bearer Token.
 */
class ReviewController extends Controller
{
    public function __construct(private readonly WebServiceClient $webService) {}

    /**
     * Tampilkan daftar ulasan produk beserta filter & statistik dari Web Service.
     */
    public function index(Request $request): View
    {
        if ($this->webService->isRemoteEnabled()) {
            // Tembak endpoint GET /api/v1/admin/reviews dengan parameter filter
            $response = $this->webService->get('/admin/reviews', $request->only([
                'rating',
                'product_id',
                'needs_reply',
                'search',
                'page',
            ]));

            $payload = $response->json() ?? [];

            $items = collect($payload['data'] ?? [])->map(function (array $item): ProductReview {
                $userData = $item['user'] ?? null;
                $orderData = $item['order'] ?? null;
                $productData = $item['product'] ?? null;
                $orderItemData = $item['order_item'] ?? null;
                unset($item['user'], $item['order'], $item['product'], $item['order_item']);

                $review = (new ProductReview)->forceFill($item);
                $review->exists = true;

                if (is_array($userData)) {
                    $user = (new User)->forceFill($userData);
                    $user->exists = true;
                    $review->setRelation('user', $user);
                }
                if (is_array($orderData)) {
                    $order = (new Order)->forceFill($orderData);
                    $order->exists = true;
                    $review->setRelation('order', $order);
                }
                if (is_array($productData)) {
                    $product = (new Product)->forceFill($productData);
                    $product->exists = true;
                    $review->setRelation('product', $product);
                }
                if (is_array($orderItemData)) {
                    $orderItem = (new OrderItem)->forceFill($orderItemData);
                    $orderItem->exists = true;
                    $review->setRelation('orderItem', $orderItem);
                }

                return $review;
            });

            $reviews = new LengthAwarePaginator(
                $items,
                (int) ($payload['total'] ?? $items->count()),
                (int) ($payload['per_page'] ?? 4),
                (int) ($payload['current_page'] ?? 1),
                ['path' => $request->url(), 'query' => $request->query()],
            );

            $stats = $payload['stats'] ?? [
                'total' => 0,
                'average' => 0,
                'needs_reply' => 0,
                'five_stars' => 0,
            ];

            $products = collect($payload['products'] ?? [])->map(function (array $p): Product {
                $product = (new Product)->forceFill($p);
                $product->exists = true;

                return $product;
            });

            return view('admin.reviews.index', compact('reviews', 'stats', 'products'));
        }

        // Fallback khusus saat menjalankan unit test otomatis (PHPUnit)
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

        $reviews = $query->paginate(4)->withQueryString();
        $stats = [
            'total' => ProductReview::count(),
            'average' => round((float) (ProductReview::avg('rating') ?? 0), 1),
            'needs_reply' => ProductReview::whereNull('admin_reply')->count(),
            'five_stars' => ProductReview::where('rating', 5)->count(),
        ];
        $products = Product::orderBy('name')->get(['id', 'name']);

        return view('admin.reviews.index', compact('reviews', 'stats', 'products'));
    }

    /**
     * Kirim balasan admin untuk ulasan pelanggan lewat Web Service (POST /api/v1/admin/reviews/{id}/reply).
     */
    public function reply(Request $request, int $review): RedirectResponse
    {
        $validated = $request->validate([
            'admin_reply' => ['required', 'string', 'min:2', 'max:1000'],
        ]);

        if ($this->webService->isRemoteEnabled()) {
            $response = $this->webService->post("/admin/reviews/{$review}/reply", $validated);

            return back()->with('success', $response->json('message', 'Balasan ulasan berhasil disimpan.'));
        }

        $model = ProductReview::findOrFail($review);
        $model->update([
            'admin_reply' => $validated['admin_reply'],
            'admin_replied_at' => now(),
        ]);

        return back()->with('success', 'Balasan ulasan berhasil disimpan.');
    }

    /**
     * Hapus ulasan pelanggan lewat Web Service (DELETE /api/v1/admin/reviews/{id}).
     */
    public function destroy(int $review): RedirectResponse
    {
        if ($this->webService->isRemoteEnabled()) {
            $response = $this->webService->delete("/admin/reviews/{$review}");

            return back()->with('success', $response->json('message', 'Ulasan berhasil dihapus.'));
        }

        ProductReview::findOrFail($review)->delete();

        return back()->with('success', 'Ulasan berhasil dihapus.');
    }
}
