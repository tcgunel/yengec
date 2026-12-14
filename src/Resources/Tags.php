<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Resources;

use Generator;
use TCGunel\Yengec\Enums\TagType;
use TCGunel\Yengec\Pagination\CursorPage;

/**
 * Etiket: order, customer and product tags.
 *
 * Scopes: `tag:read`, `tag:create`, `tag:update`, `tag:delete`. Note the
 * paths: the list is `tags`, a single tag is `tag`.
 *
 * @phpstan-type TagFilters array{type?: string|\TCGunel\Yengec\Enums\TagType, ids?: string|list<int>, sort?: string, include?: string|list<string>}
 */
final class Tags extends Resource
{
    /**
     * GET /v2.0/company/{companyId}/tags.
     *
     * @param  TagFilters  $filters
     */
    public function list(array $filters = [], ?string $cursor = null, int $limit = 50): CursorPage
    {
        return $this->page($this->path('tags'), [...$filters, 'limit' => $limit, 'cursor' => $cursor]);
    }

    /**
     * @param  TagFilters  $filters
     * @return Generator<int, array<string, mixed>>
     */
    public function each(array $filters = [], int $limit = 50): Generator
    {
        return self::walk(fn (?string $cursor): CursorPage => $this->list($filters, $cursor, $limit));
    }

    /**
     * POST /v2.0/company/{companyId}/tag.
     *
     * @return array<string, mixed>
     */
    public function create(string $name, TagType|string $type): array
    {
        return self::record($this->transport->send('POST', $this->path('tag'), body: ['name' => $name, 'type' => $type]));
    }

    /**
     * GET /v2.0/company/{companyId}/tag/{tagId}.
     *
     * @param  list<string>|string|null  $include  e.g. orders, customers
     * @return array<string, mixed>
     */
    public function find(int $id, array|string|null $include = null): array
    {
        return self::record($this->transport->send('GET', $this->path('tag/'.$id), ['include' => self::include($include)]));
    }

    /**
     * PUT /v2.0/company/{companyId}/tag/{tagId}.
     *
     * @param  array{name?: string, type?: string|TagType}  $tag
     * @return array<string, mixed>
     */
    public function update(int $id, array $tag): array
    {
        return self::record($this->transport->send('PUT', $this->path('tag/'.$id), body: $tag));
    }

    /**
     * DELETE /v2.0/company/{companyId}/tag/{tagId}.
     */
    public function delete(int $id): void
    {
        $this->transport->send('DELETE', $this->path('tag/'.$id));
    }
}
