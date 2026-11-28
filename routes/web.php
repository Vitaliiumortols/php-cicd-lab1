<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WebAuthController;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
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
})->name('home');

Route::get('/health', fn () => response()->json(['status' => 'OK']));

Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login']);
    Route::get('/register', [WebAuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [WebAuthController::class, 'register']);
});

Route::post('/logout', [WebAuthController::class, 'logout'])
    ->middleware(['auth', 'active'])
    ->name('logout');

// Каталог читають усі. Маршрут show оголошено останнім, щоб значення "create" не потрапляло в model binding.
Route::get('/catalog', [ProductController::class, 'index'])->name('catalog.index');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/catalog/create', [ProductController::class, 'create'])->name('catalog.create');
    Route::post('/catalog', [ProductController::class, 'store'])->name('catalog.store');
    Route::get('/catalog/{product}/edit', [ProductController::class, 'edit'])->name('catalog.edit');
    Route::match(['put', 'patch'], '/catalog/{product}', [ProductController::class, 'update'])->name('catalog.update');
    Route::delete('/catalog/{product}', [ProductController::class, 'destroy'])->name('catalog.destroy');
});

Route::get('/catalog/{product}', [ProductController::class, 'show'])->name('catalog.show');

// Довідники та службові сутності керуються адміністратором.
Route::middleware(['auth', 'active', 'admin'])->group(function () {
    Route::resource('categories', CategoryController::class);
    Route::patch('/categories/{category}/toggle-active', [CategoryController::class, 'toggleActive'])
        ->name('categories.toggle-active');

    Route::resource('tags', TagController::class);
    Route::patch('/tags/{tag}/toggle-active', [TagController::class, 'toggleActive'])
        ->name('tags.toggle-active');

    Route::resource('users', UserController::class);
    Route::resource('carts', CartController::class);
    Route::post('/carts/{cart}/items', [CartController::class, 'addItem'])->name('carts.items.store');
    Route::delete('/carts/{cart}/items/{cartItem}', [CartController::class, 'removeItem'])->name('carts.items.destroy');
    Route::resource('orders', OrderController::class);
    Route::resource('shipments', ShipmentController::class);
    Route::post('/orders/{order}/shipment', [ShipmentController::class, 'storeForOrder'])->name('orders.shipment.store');
});
