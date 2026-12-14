<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Resources;

use Closure;
use Generator;
use TCGunel\Yengec\Http\Transport;
use TCGunel\Yengec\Pagination\CursorPage;

/**
 * Shared plumbing of the endpoint groups: the company path, `data`
 * unwrapping and the cursor walker.
 */
abstract class Resource
{
    public function __construct(
        protected readonly Transport $transport,
        protected readonly int|string $companyId,
    ) {}

    /**
     * `/v2.0/company/{companyId}/<path>`.
     */
    protected function path(string $path, string $version = 'v2.0'): string
    {
        return sprintf('/%s/company/%s/%s', $version, rawurlencode((string) $this->companyId), ltrim($path, '/'));
    }

    protected static function id(int|string $id): string
    {
        return rawurlencode((string) $id);
    }

    /**
     * The record of a `{data: {...}}` answer. Some endpoints answer the record
     * without the envelope (customer create, warehouse, tag and category
     * reads); those are returned as they are.
     *
     * @param  array<mixed>|null  $json
     * @return array<string, mixed>
     */
    protected static function record(?array $json): array
    {
        if ($json === null) {
            return [];
        }

        if (array_key_exists('data', $json) && is_array($json['data']) && ! array_is_list($json['data'])) {
            /** @var array<string, mixed> */
            return $json['data'];
        }

        /** @var array<string, mixed> */
        return $json;
    }

    /**
     * The rows of a list answer, enveloped (`{data: [...]}`) or bare (`[...]`).
     *
     * @param  array<mixed>|null  $json
     * @return list<array<string, mixed>>
     */
    protected static function rows(?array $json): array
    {
        $rows = $json['data'] ?? $json ?? [];

        return array_values(array_filter(is_array($rows) && array_is_list($rows) ? $rows : [], 'is_array'));
    }

    /**
     * Query parameters the doc describes as comma-separated lists; a PHP list
     * given for one is joined with commas. (Report `integration_ids` is a real
     * array and is sent as `integration_ids[]`.)
     */
    private const CSV = ['ids', 'statuses', 'tag_ids', 'product_ids', 'integration_product_ids', 'include'];

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    protected static function query(array $query): array
    {
        foreach (self::CSV as $key) {
            if (isset($query[$key]) && is_array($query[$key])) {
                $query[$key] = implode(',', array_map(static fn (mixed $v): string => is_scalar($v) ? (string) $v : '', $query[$key]));
            }
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $query
     */
    protected function page(string $path, array $query): CursorPage
    {
        return CursorPage::fromResponse($this->transport->send('GET', $path, self::query($query)));
    }

    /**
     * Walks every page from $first on, yielding the rows one by one.
     *
     * @param  Closure(?string): CursorPage  $fetch
     * @return Generator<int, array<string, mixed>>
     */
    protected static function walk(Closure $fetch): Generator
    {
        $cursor = null;
        $seen = [];

        do {
            $page = $fetch($cursor);

            foreach ($page->items as $item) {
                yield $item;
            }

            $cursor = $page->nextCursor;

            // A cursor that comes back twice would loop for ever.
            if ($cursor !== null && isset($seen[$cursor])) {
                break;
            }

            if ($cursor !== null) {
                $seen[$cursor] = true;
            }
        } while ($cursor !== null && $page->items !== []);
    }

    /**
     * @param  list<string>|string|null  $include
     */
    protected static function include(array|string|null $include): ?string
    {
        if ($include === null || $include === [] || $include === '') {
            return null;
        }

        return is_array($include) ? implode(',', $include) : $include;
    }
}
