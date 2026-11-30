<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\ProductData;
use Error;
use PHPUnit\Framework\TestCase;

class ProductDataTest extends TestCase
{
    public function test_product_data_is_typed_and_readonly(): void
    {
        $data = ProductData::fromValidated([
            'category_id' => 7,
            'model_name' => 'iPhone 17 Pro',
            'color' => 'Blue Titanium',
            'storage_gb' => 256,
            'sku' => 'IPH-17P-256',
            'price_kop' => 5999900,
            'stock_qty' => 12,
            'reserved_qty' => 2,
            'tags' => ['3', 4],
        ], true);

        $this->assertSame(7, $data->categoryId);
        $this->assertSame([3, 4], $data->tagIds);
        $this->assertSame(10, $data->stockQty - $data->reservedQty);

        $this->expectException(Error::class);
        $data->sku = 'CHANGED';
    }
}
