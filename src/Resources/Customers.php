<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Resources;

use Generator;
use TCGunel\Yengec\Pagination\CursorPage;

/**
 * Müşteri: customers (and vendors), their tags, payments and account
 * movements.
 *
 * Scopes: `customer:read`, `customer:create`, `customer:update`, `customer:delete`.
 *
 * @phpstan-type CustomerFilters array{q?: string, is_vendor?: bool, tag_ids?: string|list<int>, balance?: string, sort?: string, include?: string|list<string>, with_trashed?: bool, archived?: bool}
 * @phpstan-type Customer array{type: string|\TCGunel\Yengec\Enums\CustomerType, name: string, email?: string|null, phone?: string|null, city?: string|null, district?: string|null, country?: string|null, tc?: string|null, tax_number?: string|null, tax_office?: string|null, invoice_address?: string|null, postal_code?: string|null, is_vendor?: bool, bank_accounts?: list<array{iban: string, name?: string|null}>|null}
 */
final class Customers extends Resource
{
    /**
     * GET /v2.0/company/{companyId}/customers. `q` searches name, phone,
     * e-mail, TC and tax number; `balance` takes an operator ("balance>=100").
     *
     * @param  CustomerFilters  $filters
     */
    public function list(array $filters = [], ?string $cursor = null, int $limit = 15): CursorPage
    {
        return $this->page($this->path('customers'), [...$filters, 'limit' => $limit, 'cursor' => $cursor]);
    }

    /**
     * @param  CustomerFilters  $filters
     * @return Generator<int, array<string, mixed>>
     */
    public function each(array $filters = [], int $limit = 50): Generator
    {
        return self::walk(fn (?string $cursor): CursorPage => $this->list($filters, $cursor, $limit));
    }

    /**
     * The first customer whose $field (email, phone, tc, tax_number) is
     * exactly $value among the `q` search results, or null.
     *
     * @return array<string, mixed>|null
     */
    public function findBy(string $field, string $value): ?array
    {
        if ($value === '') {
            return null;
        }

        foreach ($this->list(['q' => $value], null, 50) as $customer) {
            if (isset($customer[$field]) && mb_strtolower((string) $customer[$field]) === mb_strtolower($value)) {
                return $customer;
            }
        }

        return null;
    }

    /**
     * POST /v2.0/company/{companyId}/customers. `name` needs 3+ characters;
     * a repeated IBAN in `bank_accounts` is refused with 422.
     *
     * @param  Customer  $customer
     * @return array<string, mixed>
     */
    public function create(array $customer): array
    {
        return self::record($this->transport->send('POST', $this->path('customers'), body: $customer));
    }

    /**
     * PUT /v2.0/company/{companyId}/customers: puts the tags on the customers.
     *
     * @param  list<int>  $ids
     * @param  list<int>  $tagIds
     */
    public function tag(array $ids, array $tagIds): void
    {
        $this->transport->send('PUT', $this->path('customers'), body: ['ids' => array_values($ids), 'tag_ids' => array_values($tagIds)]);
    }

    /**
     * GET /v2.0/company/{companyId}/customers/{customerId}.
     *
     * @return array<string, mixed>
     */
    public function find(int|string $id): array
    {
        return self::record($this->transport->send('GET', $this->path('customers/'.self::id($id))));
    }

    /**
     * PUT /v2.0/company/{companyId}/customers/{customerId} (PATCH runs the
     * same full update). Once the customer has an `accounting_id`, changing
     * its identity fields is refused with 422.
     *
     * @param  Customer  $customer
     * @return array<string, mixed>
     */
    public function update(int|string $id, array $customer): array
    {
        return self::record($this->transport->send('PUT', $this->path('customers/'.self::id($id)), body: $customer));
    }

    /**
     * PATCH /v2.0/company/{companyId}/customers/{customerId}: the doc says it
     * is the same full update as PUT; kept for completeness.
     *
     * @param  Customer  $customer
     * @return array<string, mixed>
     */
    public function patch(int|string $id, array $customer): array
    {
        return self::record($this->transport->send('PATCH', $this->path('customers/'.self::id($id)), body: $customer));
    }

    /**
     * DELETE /v2.0/company/{companyId}/customers/{customerId}: archives (soft
     * delete).
     */
    public function delete(int|string $id): void
    {
        $this->transport->send('DELETE', $this->path('customers/'.self::id($id)));
    }

    /**
     * POST /v2.0/company/{companyId}/customer/{customerId}/payment (note the
     * singular `customer`).
     */
    public function createPayment(int|string $id, int|float $amount, ?string $description = null, ?string $accountId = null): void
    {
        $body = ['amount' => $amount];

        if ($description !== null) {
            $body['description'] = $description;
        }

        if ($accountId !== null) {
            $body['account_id'] = $accountId;
        }

        $this->transport->send('POST', $this->path('customer/'.self::id($id).'/payment'), body: $body);
    }

    /**
     * GET /v2.0/company/{companyId}/customer/{customerId}/payments: the
     * customer's account movements.
     *
     * @param  list<string>|string|null  $include  e.g. customer, account
     */
    public function payments(int|string $id, array|string|null $include = null, ?string $cursor = null, int $limit = 15): CursorPage
    {
        return $this->page($this->path('customer/'.self::id($id).'/payments'), ['include' => self::include($include), 'limit' => $limit, 'cursor' => $cursor]);
    }

    /**
     * @param  list<string>|string|null  $include
     * @return Generator<int, array<string, mixed>>
     */
    public function eachPayment(int|string $id, array|string|null $include = null, int $limit = 50): Generator
    {
        return self::walk(fn (?string $cursor): CursorPage => $this->payments($id, $include, $cursor, $limit));
    }
}
