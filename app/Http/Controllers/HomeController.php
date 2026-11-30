<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\Tag;
use App\Models\User;
use Illuminate\View\View;

final class HomeController extends Controller
{
    public function __invoke(): View
    {
        $isAdmin = auth()->user()?->isAdmin() === true;

        return view('home', [
            'counts' => [
                'products' => Product::query()->when(! $isAdmin, fn ($query) => $query->where('active', true))->count(),
                'categories' => Category::query()->when(! $isAdmin, fn ($query) => $query->where('active', true))->count(),
                'tags' => Tag::query()->when(! $isAdmin, fn ($query) => $query->where('active', true))->count(),
                'users' => $isAdmin ? User::count() : null,
                'carts' => $isAdmin ? Cart::count() : null,
                'orders' => $isAdmin ? Order::count() : null,
                'shipments' => $isAdmin ? Shipment::count() : null,
            ],
        ]);
    }
}
