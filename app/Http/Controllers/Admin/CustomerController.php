<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\WebServiceClient;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(private readonly WebServiceClient $webService) {}

    public function index(Request $request): View
    {
        if ($this->webService->isRemoteEnabled()) {
            $response = $this->webService->get('/admin/customers', $request->only(['search', 'page']));

            if ($response->successful()) {
                $items = collect($response->json('data', []))->map(function (array $item): User {
                    $user = (new User)->forceFill($item);
                    $user->exists = true;

                    return $user;
                });

                $customers = new LengthAwarePaginator(
                    $items,
                    (int) $response->json('total', $items->count()),
                    15,
                    max(1, $request->integer('page', 1)),
                    ['path' => $request->url(), 'query' => $request->query()],
                );

                return view('admin.customers.index', ['customers' => $customers]);
            }
        }

        $customers = User::query()
            ->where('role', UserRole::Customer)
            ->withCount('orders')
            ->withSum(['orders as total_spent' => fn ($query) => $query->whereIn('status', OrderStatus::revenueStatuses())], 'total')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $keyword = '%'.$request->string('search')->trim()->toString().'%';

                $query->where(fn ($query) => $query->where('name', 'like', $keyword)->orWhere('email', 'like', $keyword));
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.customers.index', ['customers' => $customers]);
    }

    public function show(User $customer): View
    {
        abort_unless($customer->role === UserRole::Customer, 404);

        return view('admin.customers.show', [
            'customer' => $customer,
            'orders' => $customer->orders()->withSum('items as items_count', 'quantity')->latest()->get(),
        ]);
    }
}
