<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Resources;

use DateTimeInterface;
use TCGunel\Yengec\Pagination\OffsetPage;

/**
 * Rapor: income, expense and sales reports over a date range.
 *
 * Scope: `report:read`. Every report needs start_at and end_at (dates).
 *
 * @phpstan-type ReportOptions array{period?: string|\TCGunel\Yengec\Enums\ReportPeriod, integration_ids?: list<int>, q?: string, sort?: string}
 */
final class Reports extends Resource
{
    /**
     * GET reports/expense-amount: {amount, currency}.
     *
     * @param  ReportOptions  $options
     * @return array<string, mixed>
     */
    public function expenseAmount(DateTimeInterface|string $start, DateTimeInterface|string $end, array $options = []): array
    {
        return $this->get('expense-amount', $start, $end, $options) ?? [];
    }

    /**
     * GET reports/income-amount: {amount, currency}.
     *
     * @param  ReportOptions  $options
     * @return array<string, mixed>
     */
    public function incomeAmount(DateTimeInterface|string $start, DateTimeInterface|string $end, array $options = []): array
    {
        return $this->get('income-amount', $start, $end, $options) ?? [];
    }

    /**
     * GET reports/sale-count.
     *
     * @param  ReportOptions  $options
     */
    public function saleCount(DateTimeInterface|string $start, DateTimeInterface|string $end, array $options = []): int
    {
        $json = $this->get('sale-count', $start, $end, $options);

        return (int) ($json['count'] ?? $json['data']['count'] ?? 0);
    }

    /**
     * GET reports/income: buckets of {count, amount, currency,
     * period_start_at, period_end_at, period_name, short_period_name}.
     *
     * @param  ReportOptions  $options
     * @return list<array<string, mixed>>
     */
    public function income(DateTimeInterface|string $start, DateTimeInterface|string $end, array $options = []): array
    {
        return self::rows($this->get('income', $start, $end, $options));
    }

    /**
     * GET reports/expense: the same buckets as income().
     *
     * @param  ReportOptions  $options
     * @return list<array<string, mixed>>
     */
    public function expense(DateTimeInterface|string $start, DateTimeInterface|string $end, array $options = []): array
    {
        return self::rows($this->get('expense', $start, $end, $options));
    }

    /**
     * GET reports/product: sales per product (offset paginated).
     *
     * @param  ReportOptions  $options
     */
    public function products(DateTimeInterface|string $start, DateTimeInterface|string $end, array $options = [], int $page = 1, ?int $limit = null): OffsetPage
    {
        return OffsetPage::fromResponse($this->get('product', $start, $end, [...$options, 'page' => $page, 'limit' => $limit]));
    }

    /**
     * GET reports/integration-product: sales per integration product (offset paginated).
     *
     * @param  ReportOptions  $options
     */
    public function integrationProducts(DateTimeInterface|string $start, DateTimeInterface|string $end, array $options = [], int $page = 1, ?int $limit = null): OffsetPage
    {
        return OffsetPage::fromResponse($this->get('integration-product', $start, $end, [...$options, 'page' => $page, 'limit' => $limit]));
    }

    /**
     * GET reports/integration: sales per integration {integration_id, name, amount, count}.
     *
     * @param  ReportOptions  $options
     * @return list<array<string, mixed>>
     */
    public function integrations(DateTimeInterface|string $start, DateTimeInterface|string $end, array $options = []): array
    {
        return self::rows($this->get('integration', $start, $end, $options));
    }

    /**
     * GET reports/product-category: sales per product category.
     *
     * @param  ReportOptions  $options
     * @return list<array<string, mixed>>
     */
    public function productCategories(DateTimeInterface|string $start, DateTimeInterface|string $end, array $options = []): array
    {
        return self::rows($this->get('product-category', $start, $end, $options));
    }

    /**
     * GET reports/integration-product-category: sales per integration product category.
     *
     * @param  ReportOptions  $options
     * @return list<array<string, mixed>>
     */
    public function integrationProductCategories(DateTimeInterface|string $start, DateTimeInterface|string $end, array $options = []): array
    {
        return self::rows($this->get('integration-product-category', $start, $end, $options));
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<mixed>|null
     */
    private function get(string $report, DateTimeInterface|string $start, DateTimeInterface|string $end, array $options): ?array
    {
        return $this->transport->send('GET', $this->path('reports/'.$report), self::query([
            ...$options,
            'start_at' => $start,
            'end_at' => $end,
        ]));
    }
}
