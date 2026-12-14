<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Pagination;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * One page of a cursor-paginated list. Yengeç gives no total: keep asking
 * with nextCursor until it is null (or use the resource's each*() walker).
 *
 * @implements IteratorAggregate<int, array<string, mixed>>
 */
final class CursorPage implements Countable, IteratorAggregate
{
    /**
     * @param  list<array<string, mixed>>  $items
     */
    public function __construct(
        public readonly array $items,
        public readonly ?string $nextCursor,
        public readonly ?string $prevCursor,
        public readonly ?int $perPage,
    ) {}

    /**
     * @param  array<mixed>|null  $json
     */
    public static function fromResponse(?array $json): self
    {
        $data = $json['data'] ?? [];
        $pagination = $json['meta']['pagination'] ?? [];

        return new self(
            array_values(array_filter(is_array($data) ? $data : [], 'is_array')),
            self::cursor($pagination['next_cursor'] ?? null),
            self::cursor($pagination['prev_cursor'] ?? null),
            isset($pagination['per_page']) ? (int) $pagination['per_page'] : null,
        );
    }

    public function hasMore(): bool
    {
        return $this->nextCursor !== null;
    }

    public function count(): int
    {
        return count($this->items);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function first(): ?array
    {
        return $this->items[0] ?? null;
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }

    private static function cursor(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
