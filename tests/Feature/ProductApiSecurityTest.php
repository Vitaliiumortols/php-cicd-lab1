<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductApiSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_registration_returns_sanctum_token(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'API User',
            'email' => 'api@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated()
            ->assertJsonPath('user.email', 'api@example.test')
            ->assertJsonPath('token_type', 'Bearer');

        $this->assertNotEmpty($response->json('token'));
        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'api-token']);
    }

    public function test_unauthenticated_user_cannot_create_product(): void
    {
        $this->postJson('/api/v1/products', ['model_name' => 'Test Product'])
            ->assertUnauthorized();
    }

    public function test_manager_creates_owned_product_and_receives_resource_contract(): void
    {
        $user = User::factory()->create(['role' => 'manager', 'active' => true]);
        $category = Category::factory()->create(['active' => true]);
        $tags = Tag::factory()->count(2)->create(['active' => true]);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/products', $this->payload($category, $tags->pluck('id')->all()))
            ->assertCreated()
            ->assertJsonPath('data.owner_id', $user->id)
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonCount(2, 'data.tags')
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.price_kop')
            ->assertJsonMissingPath('data.user_id')
            ->assertJsonMissingPath('data.tags.0.pivot');

        $this->assertDatabaseHas('products', [
            'sku' => 'IPH-LAB8-256',
            'user_id' => $user->id,
        ]);
    }

    public function test_buyer_cannot_create_update_or_delete_products(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer', 'active' => true]);
        $product = Product::factory()->create(['user_id' => $buyer->id]);
        Sanctum::actingAs($buyer);

        $this->postJson('/api/v1/products', $this->payload($product->category))
            ->assertForbidden();
        $this->putJson("/api/v1/products/{$product->id}", $this->payload($product->category))
            ->assertForbidden();
        $this->deleteJson("/api/v1/products/{$product->id}")
            ->assertForbidden();

        $this->actingAs($buyer)
            ->get(route('catalog.index'))
            ->assertOk()
            ->assertDontSee('Додати товар')
            ->assertDontSee(route('catalog.edit', $product), false);
        $this->get(route('catalog.create'))->assertForbidden();
    }

    public function test_user_cannot_update_or_delete_another_users_product(): void
    {
        $owner = User::factory()->create(['role' => 'buyer']);
        $intruder = User::factory()->create(['role' => 'buyer']);
        $product = Product::factory()->create(['user_id' => $owner->id]);
        Sanctum::actingAs($intruder);

        $this->putJson("/api/v1/products/{$product->id}", $this->payload($product->category))
            ->assertForbidden();
        $this->deleteJson("/api/v1/products/{$product->id}")
            ->assertForbidden();
    }

    public function test_admin_can_update_another_users_product(): void
    {
        $owner = User::factory()->create(['role' => 'buyer']);
        $admin = User::factory()->create(['role' => 'admin', 'active' => true]);
        $product = Product::factory()->create(['user_id' => $owner->id]);
        Sanctum::actingAs($admin);

        $payload = $this->payload($product->category);
        $payload['model_name'] = 'Admin updated iPhone';

        $this->putJson("/api/v1/products/{$product->id}", $payload)
            ->assertOk()
            ->assertJsonPath('data.model_name', 'Admin updated iPhone');
    }

    public function test_inactive_user_cannot_login_or_use_existing_api_token(): void
    {
        $user = User::factory()->create([
            'email' => 'disabled@example.test',
            'password' => 'password123',
            'active' => false,
        ]);

        $this->postJson('/api/v1/login', [
            'email' => 'disabled@example.test',
            'password' => 'password123',
        ])->assertUnprocessable();

        Sanctum::actingAs($user);
        $this->postJson('/api/v1/products', [])->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_when_accessing_create_page(): void
    {
        $this->get('/catalog/create')->assertRedirect('/login');
    }

    public function test_authenticated_user_cannot_edit_another_users_product_via_web(): void
    {
        $owner = User::factory()->create(['role' => 'buyer']);
        $intruder = User::factory()->create(['role' => 'buyer']);
        $product = Product::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($intruder)
            ->get("/catalog/{$product->id}/edit")
            ->assertForbidden();
    }

    public function test_admin_can_disable_category_without_deleting_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'active' => true]);
        $category = Category::factory()->create(['active' => true]);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'model_name' => 'Товар вимкненої категорії',
        ]);

        $this->actingAs($admin)
            ->patch(route('categories.toggle-active', $category))
            ->assertRedirect();

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'active' => false]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'category_id' => $category->id]);
        $this->post(route('logout'));
        $this->get(route('catalog.index'))->assertDontSee('Товар вимкненої категорії');
        $this->actingAs($admin)->get(route('catalog.index'))->assertSee('Товар вимкненої категорії');
    }

    public function test_inactive_category_is_not_offered_to_manager(): void
    {
        $manager = User::factory()->create(['role' => 'manager', 'active' => true]);
        Category::factory()->create(['name' => 'Вимкнена категорія', 'active' => false]);
        Category::factory()->create(['name' => 'Активна категорія', 'active' => true]);

        $this->actingAs($manager)
            ->get(route('catalog.create'))
            ->assertOk()
            ->assertSee('Активна категорія')
            ->assertDontSee('Вимкнена категорія');
    }

    private function payload(Category $category, array $tags = []): array
    {
        return [
            'category_id' => $category->id,
            'model_name' => 'iPhone Lab 8',
            'color' => 'Blue Titanium',
            'storage_gb' => 256,
            'sku' => 'IPH-LAB8-256',
            'price_kop' => 5599900,
            'stock_qty' => 12,
            'reserved_qty' => 0,
            'active' => true,
            'tags' => $tags,
        ];
    }
}
