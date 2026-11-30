<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\ProductData;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ProductService
{
    public function create(ProductData $data, User $owner): Product
    {
        return DB::transaction(function () use ($data, $owner): Product {
            $product = Product::create($data->productAttributes() + [
                'user_id' => $owner->id,
            ]);

            $product->tags()->sync($data->tagIds);

            return $this->withApiRelations($product);
        });
    }

    public function update(Product $product, ProductData $data): Product
    {
        return DB::transaction(function () use ($product, $data): Product {
            $product->update($data->productAttributes());
            $product->tags()->sync($data->tagIds);

            return $this->withApiRelations($product->refresh());
        });
    }

    private function withApiRelations(Product $product): Product
    {
        return $product->load([
            'owner:id,name',
            'category:id,name,active',
            'tags:id,name,active',
        ]);
    }
}
