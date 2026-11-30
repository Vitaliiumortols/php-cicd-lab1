<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\ProductData;
use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use App\Services\ProductService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_creates_product_and_syncs_many_to_many_tags_atomically(): void
    {
        $owner = User::factory()->create(['role' => 'manager']);
        $category = Category::factory()->create();
        $tags = Tag::factory()->count(2)->create();

        $product = app(ProductService::class)->create(
            $this->data($category->id, $tags->pluck('id')->all()),
            $owner,
        );

        $this->assertSame($owner->id, $product->user_id);
        $this->assertEqualsCanonicalizing(
            $tags->pluck('id')->all(),
            $product->tags->pluck('id')->all(),
        );
    }

    public function test_transaction_rolls_back_product_when_tag_sync_fails(): void
    {
        $owner = User::factory()->create(['role' => 'manager']);

        try {
            app(ProductService::class)->create($this->data(null, [999999]), $owner);
            $this->fail('Очікувалась помилка зовнішнього ключа для неіснуючого тегу.');
        } catch (QueryException) {
            $this->assertDatabaseMissing('products', ['sku' => 'IPH-DTO-256']);
        }
    }

    /**
     * @param  list<int>  $tagIds
     */
    private function data(?int $categoryId, array $tagIds): ProductData
    {
        return new ProductData(
            categoryId: $categoryId,
            modelName: 'iPhone DTO',
            color: 'Natural Titanium',
            storageGb: 256,
            sku: 'IPH-DTO-256',
            priceKop: 5599900,
            stockQty: 10,
            reservedQty: 0,
            active: true,
            tagIds: $tagIds,
        );
    }
}
