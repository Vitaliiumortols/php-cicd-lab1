<?php

namespace Database\Seeders;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(['email' => 'admin@iphonehub.test'], [
            'name' => 'Адміністратор iPhoneHub',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'active' => true,
        ]);

        $buyer = User::updateOrCreate(['email' => 'buyer@iphonehub.test'], [
            'name' => 'Тестовий покупець',
            'password' => Hash::make('password'),
            'role' => 'buyer',
            'active' => true,
        ]);

        $tags = collect([
            ['name' => 'Акція', 'slug' => 'aktsiia'],
            ['name' => 'Новинка', 'slug' => 'novynka'],
            ['name' => 'Топ продажів', 'slug' => 'top-prodazhiv'],
            ['name' => 'Рекомендовано', 'slug' => 'rekomendovano'],
        ])->map(fn (array $tag) => Tag::updateOrCreate(
            ['slug' => $tag['slug']],
            ['name' => $tag['name'], 'active' => true],
        ));

        $categories = collect([
            ['name' => 'Базові моделі', 'slug' => 'base', 'description' => 'Базова лінійка iPhone'],
            ['name' => 'Pro моделі', 'slug' => 'pro', 'description' => 'Професійна лінійка iPhone'],
            ['name' => 'Новинки', 'slug' => 'new', 'description' => 'Нові моделі iPhone'],
        ])->map(fn (array $category) => Category::updateOrCreate(
            ['slug' => $category['slug']],
            ['name' => $category['name'], 'description' => $category['description'], 'active' => true],
        ));

        Product::whereNull('user_id')->update(['user_id' => $admin->id]);

        foreach ($categories as $category) {
            $missingProducts = max(0, 4 - $category->products()->count());
            Product::factory()->count($missingProducts)->create([
                'user_id' => $admin->id,
                'category_id' => $category->id,
            ])->each(function (Product $product) use ($tags): void {
                $product->tags()->sync($tags->random(2)->pluck('id')->all());
            });
        }

        $firstProduct = Product::firstOrFail();
        $cart = Cart::firstOrCreate(['user_id' => $buyer->id], ['status' => 'active']);
        CartItem::firstOrCreate(
            ['cart_id' => $cart->id, 'product_id' => $firstProduct->id],
            ['quantity' => 1],
        );

        $order = Order::firstOrCreate(['number' => 'ORD-000001'], [
            'user_id' => $buyer->id,
            'status' => 'confirmed',
            'payment_status' => 'unpaid',
            'total_kop' => $firstProduct->price_kop,
            'checkout_key' => (string) Str::uuid(),
            'reserve_expires_at' => now()->addMinutes(30),
        ]);

        OrderItem::firstOrCreate(
            ['order_id' => $order->id, 'product_id' => $firstProduct->id],
            [
                'product_name' => $firstProduct->model_name.' '.$firstProduct->storage_gb.' GB '.$firstProduct->color,
                'sku' => $firstProduct->sku,
                'quantity' => 1,
                'unit_price_kop' => $firstProduct->price_kop,
            ],
        );

        Shipment::firstOrCreate(['order_id' => $order->id], [
            'recipient' => $buyer->name,
            'phone' => $buyer->phone ?? '+380501112233',
            'address' => 'Київ, відділення №1',
            'carrier' => 'Nova Poshta',
            'status' => 'planned',
        ]);
    }
}
