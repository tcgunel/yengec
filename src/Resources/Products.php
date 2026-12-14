<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Resources;

use Generator;
use TCGunel\Yengec\Pagination\CursorPage;

/**
 * Ürün: products, their images and stock movements.
 *
 * Scopes: `product:read`, `product:create`, `product:update`, `product:delete`.
 *
 * @phpstan-type ProductFilters array{integration_id?: int, has_stock?: bool, has_image?: bool, has_catalog_match?: bool, q?: string, product_category_id?: int, type?: string|\TCGunel\Yengec\Enums\ProductType, is_active?: bool, deleted?: bool, barcode?: string, stock_code?: string, name?: string, accounting_name?: string, parent_product_id?: string, accounting_id?: string, quantity?: int|string, id?: string, price?: int|float|string, market_price?: int|float|string, fulfillment_id?: string, tax_rate?: int|\TCGunel\Yengec\Enums\TaxRate, shipment_name?: string, warehouse_id?: int, source_integration_id?: int, synced_with?: int, not_synced_with?: int, on_sale?: int, off_sale?: int, ids?: string, is_expense?: bool, different_quantity?: bool, different_price?: bool, is_archived?: bool, sort?: string, include?: string, with_trashed?: bool, archived?: bool}
 * @phpstan-type ProductCreate array{name: string, barcode: string, stock_code: string, price: int|float, market_price: int|float, type: string|\TCGunel\Yengec\Enums\ProductType, is_active: bool, description?: string|null, tax_rate?: int|\TCGunel\Yengec\Enums\TaxRate|null, product_category_id?: int|null, fulfillment_id?: string|null, quantity?: int|null, weight?: int|float|null, hs_code?: string|null, shipment_name?: string|null, currency?: string|null}
 * @phpstan-type ProductUpdate array{type: string|\TCGunel\Yengec\Enums\ProductType, is_active: bool, name?: string, description?: string|null, tax_rate?: int|\TCGunel\Yengec\Enums\TaxRate|null, product_category_id?: int|null, fulfillment_id?: string|null, price?: int|float, market_price?: int|float, currency?: string, barcode?: string, stock_code?: string, weight?: int|float, hs_code?: string, shipment_name?: string, variant?: array<string, mixed>|null}
 */
final class Products extends Resource
{
    /**
     * GET /v1.0/company/{companyId}/product (listProducts). Note: v1.0, the
     * only list on that version. `quantity`, `price` and `market_price` take
     * operators (">=10", "<=5").
     *
     * @param  ProductFilters  $filters
     */
    public function list(array $filters = [], ?string $cursor = null, int $limit = 100): CursorPage
    {
        return $this->page($this->path('product', 'v1.0'), [...$filters, 'limit' => $limit, 'cursor' => $cursor]);
    }

    /**
     * Every product matching $filters, page after page.
     *
     * @param  ProductFilters  $filters
     * @return Generator<int, array<string, mixed>>
     */
    public function each(array $filters = [], int $limit = 100): Generator
    {
        return self::walk(fn (?string $cursor): CursorPage => $this->list($filters, $cursor, $limit));
    }

    /**
     * The product whose barcode is exactly $barcode (the list filter may
     * match loosely, so the rows are compared), or null.
     *
     * @return array<string, mixed>|null
     */
    public function findByBarcode(string $barcode): ?array
    {
        return $this->exact('barcode', $barcode);
    }

    /**
     * The product whose stock code is exactly $stockCode, or null.
     *
     * @return array<string, mixed>|null
     */
    public function findByStockCode(string $stockCode): ?array
    {
        return $this->exact('stock_code', $stockCode);
    }

    /**
     * POST /v2.0/company/{companyId}/product (createProduct).
     *
     * @param  ProductCreate  $product
     * @return array<string, mixed>
     */
    public function create(array $product): array
    {
        return self::record($this->transport->send('POST', $this->path('product'), body: $product));
    }

    /**
     * PUT /v2.0/company/{companyId}/product (bulkUpdateProducts): fills the
     * missing barcodes and/or stock codes of the given products. The answer
     * lists `skipped_code_fills` (codes another active product already has).
     *
     * @param  list<string>  $ids
     * @param  string|null  $fillStockCodeWith  "barcode" copies the barcode; any other value is a prefix followed by the product id
     * @return array<string, mixed>
     */
    public function bulkUpdate(array $ids, bool $fillBarcode = false, ?string $fillStockCodeWith = null): array
    {
        $body = ['ids' => array_values($ids)];

        if ($fillBarcode) {
            $body['fill_barcode'] = true;
        }

        if ($fillStockCodeWith !== null) {
            $body['fill_stock_code_with'] = $fillStockCodeWith;
        }

        return self::record($this->transport->send('PUT', $this->path('product'), body: $body));
    }

    /**
     * DELETE /v2.0/company/{companyId}/product (bulkDeleteProducts).
     *
     * @param  list<string>  $ids
     */
    public function delete(array $ids): void
    {
        $this->transport->send('DELETE', $this->path('product'), body: ['ids' => array_values($ids)]);
    }

    /**
     * POST /v2.0/company/{companyId}/product/restore (bulkRestoreProducts).
     * With ids the answer lists `cleared_codes`; without, Yengeç restores
     * what the last delete removed as a background job and answers the job.
     *
     * @param  list<string>|null  $ids
     * @return array<string, mixed>
     */
    public function restore(?array $ids = null): array
    {
        return self::record($this->transport->send('POST', $this->path('product/restore'), body: $ids === null ? [] : ['ids' => array_values($ids)]));
    }

    /**
     * GET /v2.0/company/{companyId}/product/status (getProductStatusCounts).
     *
     * @return array<string, mixed>
     */
    public function statusCounts(): array
    {
        return self::record($this->transport->send('GET', $this->path('product/status')));
    }

    /**
     * GET /v2.0/company/{companyId}/product/{productId} (getProduct).
     *
     * @param  list<string>|string|null  $include  e.g. category, images, integrationProducts
     * @return array<string, mixed>
     */
    public function find(string $id, array|string|null $include = null): array
    {
        return self::record($this->transport->send('GET', $this->path('product/'.self::id($id)), ['include' => self::include($include)]));
    }

    /**
     * PUT /v2.0/company/{companyId}/product/{productId} (updateProduct).
     * `type` and `is_active` are required on every update.
     *
     * @param  ProductUpdate  $product
     * @return array<string, mixed>
     */
    public function update(string $id, array $product): array
    {
        return self::record($this->transport->send('PUT', $this->path('product/'.self::id($id)), body: $product));
    }

    /**
     * GET /v2.0/company/{companyId}/product/{productId}/image (getProductImages).
     *
     * @return list<array<string, mixed>> id, url, sort, integration_image_ids
     */
    public function images(string $id): array
    {
        return self::rows($this->transport->send('GET', $this->path('product/'.self::id($id).'/image')));
    }

    /**
     * PUT /v2.0/company/{companyId}/product/{productId}/image (updateProductImages).
     *
     * @param  list<array{url: string, sort: int}|string>  $images  plain URLs are sorted in the given order
     */
    public function setImages(string $id, array $images): void
    {
        $rows = [];

        foreach (array_values($images) as $i => $image) {
            $rows[] = is_string($image) ? ['url' => $image, 'sort' => $i] : $image;
        }

        $this->transport->send('PUT', $this->path('product/'.self::id($id).'/image'), body: ['images' => $rows]);
    }

    /**
     * GET /v2.0/company/{companyId}/product/{productId}/stock (listStockEvents).
     *
     * @param  array{sort?: string, include?: string, with_trashed?: bool, archived?: bool}  $options
     */
    public function stockMovements(string $id, array $options = [], ?string $cursor = null, int $limit = 100): CursorPage
    {
        return $this->page($this->path('product/'.self::id($id).'/stock'), [...$options, 'limit' => $limit, 'cursor' => $cursor]);
    }

    /**
     * @param  array{sort?: string, include?: string, with_trashed?: bool, archived?: bool}  $options
     * @return Generator<int, array<string, mixed>>
     */
    public function eachStockMovement(string $id, array $options = [], int $limit = 100): Generator
    {
        return self::walk(fn (?string $cursor): CursorPage => $this->stockMovements($id, $options, $cursor, $limit));
    }

    /**
     * POST /v2.0/company/{companyId}/product/{productId}/stock
     * (createStockEvent): moves the stock by $delta (negative to reduce).
     */
    public function adjustStock(string $id, int $delta, ?string $description = null): void
    {
        $this->stock($id, $delta, $description);
    }

    /**
     * POST /v2.0/company/{companyId}/product/{productId}/stock: sets the
     * stock to $quantity (Yengeç's "=N" absolute movement).
     */
    public function setStock(string $id, int $quantity, ?string $description = null): void
    {
        $this->stock($id, '='.$quantity, $description);
    }

    private function stock(string $id, int|string $quantity, ?string $description): void
    {
        $body = ['quantity' => $quantity];

        if ($description !== null) {
            $body['description'] = $description;
        }

        $this->transport->send('POST', $this->path('product/'.self::id($id).'/stock'), body: $body);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function exact(string $field, string $value): ?array
    {
        if ($value === '') {
            return null;
        }

        $filters = $field === 'barcode' ? ['barcode' => $value] : ['stock_code' => $value];

        foreach ($this->each($filters, 50) as $product) {
            if (($product[$field] ?? null) === $value) {
                return $product;
            }
        }

        return null;
    }
}
