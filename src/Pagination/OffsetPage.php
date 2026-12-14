<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Pagination;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * One page of an offset-paginated list (the product and integration product
 * sales reports, `?page=N&limit=N`).
 *
 * @implements IteratorAggregate<int, array<string, mixed>>
 */
final class OffsetPage implements Countable, IteratorAggregate
{
    /**
     * @param  list<array<string, mixed>>  $items
     */
    public function __construct(
        public readonly array $items,
        public readonly ?int $total,
        public readonly ?int $perPage,
        public readonly ?int $currentPage,
        public readonly ?int $totalPages,
    ) {}

    /**
     * @param  array<mixed>|null  $json
     */
    public static function fromResponse(?array $json): self
    {
        $data = $json['data'] ?? [];
        $p = $json['meta']['pagination'] ?? [];
        $int = static fn (string $key): ?int => isset($p[$key]) && is_numeric($p[$key]) ? (int) $p[$key] : null;

        return new self(
            array_values(array_filter(is_array($data) ? $data : [], 'is_array')),
            $int('total'),
            $int('per_page'),
            $int('current_page'),
            $int('total_pages'),
        );
    }

    public function hasMore(): bool
    {
        return $this->currentPage !== null && $this->totalPages !== null && $this->currentPage < $this->totalPages;
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}
