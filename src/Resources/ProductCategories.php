<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Resources;

use Generator;
use TCGunel\Yengec\Pagination\CursorPage;

/**
 * Ürün Kategorisi: product categories. Scopes: `product-category:read`,
 * `product-category:create`, `product-category:update`, `product-category:delete`.
 *
 * @phpstan-type CategoryFilters array{q?: string, synced_with?: int, not_synced_with?: int, has_properties_with?: int, havent_properties_with?: int, sort?: string, include?: string|list<string>}
 */
final class ProductCategories extends Resource
{
    /**
     * GET /v2.0/company/{companyId}/product-category.
     *
     * @param  CategoryFilters  $filters
     */
    public function list(array $filters = [], ?string $cursor = null, int $limit = 50): CursorPage
    {
        return $this->page($this->path('product-category'), [...$filters, 'limit' => $limit, 'cursor' => $cursor]);
    }

    /**
     * @param  CategoryFilters  $filters
     * @return Generator<int, array<string, mixed>>
     */
    public function each(array $filters = [], int $limit = 50): Generator
    {
        return self::walk(fn (?string $cursor): CursorPage => $this->list($filters, $cursor, $limit));
    }

    /**
     * POST /v2.0/company/{companyId}/product-category.
     *
     * @return array<string, mixed>
     */
    public function create(string $name, ?string $note = null): array
    {
        $body = ['name' => $name];

        if ($note !== null) {
            $body['note'] = $note;
        }

        return self::record($this->transport->send('POST', $this->path('product-category'), body: $body));
    }

    /**
     * DELETE /v2.0/company/{companyId}/product-category (bulk).
     *
     * @param  list<int>  $ids
     */
    public function bulkDelete(array $ids): void
    {
        $this->transport->send('DELETE', $this->path('product-category'), body: ['ids' => array_values($ids)]);
    }

    /**
     * GET /v2.0/company/{companyId}/product-category/{categoryId}.
     *
     * @param  list<string>|string|null  $include  e.g. integrations, integrationProductCategory
     * @return array<string, mixed>
     */
    public function find(int $id, array|string|null $include = null): array
    {
        return self::record($this->transport->send('GET', $this->path('product-category/'.$id), ['include' => self::include($include)]));
    }

    /**
     * PUT /v2.0/company/{companyId}/product-category/{categoryId}.
     *
     * @param  array{name?: string, note?: string|null}  $category
     * @return array<string, mixed>
     */
    public function update(int $id, array $category): array
    {
        return self::record($this->transport->send('PUT', $this->path('product-category/'.$id), body: $category));
    }

    /**
     * DELETE /v2.0/company/{companyId}/product-category/{categoryId}.
     */
    public function delete(int $id): void
    {
        $this->transport->send('DELETE', $this->path('product-category/'.$id));
    }
}
