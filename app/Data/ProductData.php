<?php

declare(strict_types=1);

namespace App\Data;

final readonly class ProductData
{
    /**
     * @param  list<int>  $tagIds
     */
    public function __construct(
        public ?int $categoryId,
        public string $modelName,
        public string $color,
        public int $storageGb,
        public string $sku,
        public int $priceKop,
        public int $stockQty,
        public int $reservedQty,
        public bool $active,
        public array $tagIds,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromValidated(array $validated, bool $active): self
    {
        return new self(
            categoryId: isset($validated['category_id']) ? (int) $validated['category_id'] : null,
            modelName: (string) $validated['model_name'],
            color: (string) $validated['color'],
            storageGb: (int) $validated['storage_gb'],
            sku: (string) $validated['sku'],
            priceKop: (int) $validated['price_kop'],
            stockQty: (int) $validated['stock_qty'],
            reservedQty: (int) ($validated['reserved_qty'] ?? 0),
            active: $active,
            tagIds: array_values(array_map('intval', $validated['tags'] ?? [])),
        );
    }

    /**
     * @return array<string, int|string|bool|null>
     */
    public function productAttributes(): array
    {
        return [
            'category_id' => $this->categoryId,
            'model_name' => $this->modelName,
            'color' => $this->color,
            'storage_gb' => $this->storageGb,
            'sku' => $this->sku,
            'price_kop' => $this->priceKop,
            'stock_qty' => $this->stockQty,
            'reserved_qty' => $this->reservedQty,
            'active' => $this->active,
        ];
    }
}
