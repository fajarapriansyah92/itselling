<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\WebServiceClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private readonly WebServiceClient $webService) {}

    public function index(): View
    {
        if ($this->webService->isRemoteEnabled()) {
            $response = $this->webService->get('/admin/categories');
            $items = collect($response->json('data', []))->map(function (array $item): Category {
                $model = (new Category)->forceFill($item);
                $model->exists = true;

                return $model;
            });

            return view('admin.categories.index', ['categories' => $items]);
        }

        return view('admin.categories.index', [
            'categories' => Category::withCount('products')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if ($this->webService->isRemoteEnabled()) {
            $response = $this->webService->post('/admin/categories', $validated);

            if (! $response->successful()) {
                return back()->with('error', (string) $response->json('message', 'Gagal menambahkan kategori melalui Web Service.'));
            }

            return redirect()
                ->route('admin.categories.index')
                ->with('status', (string) $response->json('message', 'Kategori berhasil ditambahkan via Web Service.'));
        }

        if (isset($validated['categories']) && is_array($validated['categories'])) {
            foreach ($validated['categories'] as $item) {
                Category::create($item);
            }

            $count = count($validated['categories']);

            return redirect()
                ->route('admin.categories.index')
                ->with('status', "{$count} kategori berhasil ditambahkan sekaligus.");
        }

        Category::create($validated);

        return redirect()->route('admin.categories.index')->with('status', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', ['category' => $category]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        if ($this->webService->isRemoteEnabled()) {
            $response = $this->webService->put("/admin/categories/{$category->id}", $request->validated());

            if (! $response->successful()) {
                return back()->with('error', (string) $response->json('message', 'Gagal memperbarui kategori melalui Web Service.'));
            }

            return redirect()->route('admin.categories.index')->with('status', 'Kategori berhasil diperbarui via Web Service.');
        }

        $category->update($request->validated());

        return redirect()->route('admin.categories.index')->with('status', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($this->webService->isRemoteEnabled()) {
            $response = $this->webService->delete("/admin/categories/{$category->id}");

            if (! $response->successful()) {
                return back()->with('error', (string) $response->json('message', 'Kategori tidak dapat dihapus.'));
            }

            return redirect()->route('admin.categories.index')->with('status', 'Kategori berhasil dihapus via Web Service.');
        }

        if ($category->products()->exists()) {
            return back()->with('error', 'Kategori masih memiliki produk sehingga tidak dapat dihapus.');
        }

        $category->delete();

        return redirect()->route('admin.categories.index')->with('status', 'Kategori berhasil dihapus.');
    }
}
