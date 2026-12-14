<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Resources;

/**
 * Depo: warehouses. Scopes: `warehouse:read`, `warehouse:create`,
 * `warehouse:update`. The doc has no delete.
 *
 * @phpstan-type Warehouse array{name?: string, is_default?: bool, accounting_id?: string|null, address?: array<string, mixed>|null, phone?: string|null}
 */
final class Warehouses extends Resource
{
    /**
     * GET /v2.0/company/{companyId}/warehouse (not paginated).
     *
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        return self::rows($this->transport->send('GET', $this->path('warehouse')));
    }

    /**
     * The warehouse marked `is_default`, or null.
     *
     * @return array<string, mixed>|null
     */
    public function default(): ?array
    {
        foreach ($this->list() as $warehouse) {
            if (! empty($warehouse['is_default'])) {
                return $warehouse;
            }
        }

        return null;
    }

    /**
     * POST /v2.0/company/{companyId}/warehouse; `name` is required.
     *
     * @param  Warehouse&array{name: string}  $warehouse
     * @return array<string, mixed>
     */
    public function create(array $warehouse): array
    {
        return self::record($this->transport->send('POST', $this->path('warehouse'), body: $warehouse));
    }

    /**
     * GET /v2.0/company/{companyId}/warehouse/{warehouseId}.
     *
     * @return array<string, mixed>
     */
    public function find(int $id): array
    {
        return self::record($this->transport->send('GET', $this->path('warehouse/'.$id)));
    }

    /**
     * PUT /v2.0/company/{companyId}/warehouse/{warehouseId}.
     *
     * @param  Warehouse  $warehouse
     * @return array<string, mixed>
     */
    public function update(int $id, array $warehouse): array
    {
        return self::record($this->transport->send('PUT', $this->path('warehouse/'.$id), body: $warehouse));
    }
}
