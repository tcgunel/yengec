<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Resources;

use Generator;
use TCGunel\Yengec\Enums\EInvoiceScenario;
use TCGunel\Yengec\Pagination\CursorPage;

/**
 * Sipariş: orders, accounting push, e-invoices, cargo, and sending an
 * issued invoice on to a marketplace store.
 *
 * Scopes: `order:read`, `order:create`, `order:update`, `order:delete`.
 *
 * Keep the `id` the create answer returns: every other order call takes it
 * (not your own `order_id`).
 *
 * @phpstan-type OrderFilters array{sort?: string, include?: string|list<string>, with_trashed?: bool, archived?: bool, integration_id?: int, type?: string|\TCGunel\Yengec\Enums\OrderListType, statuses?: string|list<string>, q?: string, order_id?: string, start_at?: string|\DateTimeInterface, end_at?: string|\DateTimeInterface, start_order_id?: string, end_order_id?: string, customer_name?: string, cargo_code?: string, cargo_tracking_code?: string, order_package_code?: string, has_cargo_code?: bool, has_cargo_tracking_code?: bool, is_cargo_code_cancelled?: bool, cargo_company?: int, shipment_country_code?: string, shipment_status?: string, is_printed?: bool, print_start_date?: string|\DateTimeInterface, print_end_date?: string|\DateTimeInterface, edit_needed?: bool, is_pushed?: bool, push_start_at?: string|\DateTimeInterface, push_end_at?: string|\DateTimeInterface, is_invoiced?: bool, only_zero_tax?: bool, order_pushable?: bool, is_sale?: bool, is_expense?: bool, integration_product_id?: int, integration_product_ids?: string|list<int>, product_id?: string, product_ids?: string|list<string>, tag_ids?: string|list<int>, payment_method?: string, e_invoice_status?: string|\TCGunel\Yengec\Enums\EInvoiceStatus, push_ready?: bool, has_shipping?: bool, currency?: string}
 * @phpstan-type OrderItem array{product_id?: string, integration_product_id?: int|null, price: int|float, quantity: int, discount?: int|float, tax_rate?: int|float|null, variants?: array<string, mixed>|null}
 * @phpstan-type OrderShipping array{country?: string, city?: string, district?: string, address?: string, name?: string, surname?: string, contact_number?: string, email?: string}
 * @phpstan-type OrderCreate array{customer_id: string|int, final_amount: int|float, e_invoice_status: string|\TCGunel\Yengec\Enums\EInvoiceStatus, description: string, currency: string, items: list<OrderItem>, type?: string|\TCGunel\Yengec\Enums\OrderType|null, e_invoice_scenario?: string|\TCGunel\Yengec\Enums\EInvoiceScenario|null, has_shipping?: bool, payment_method?: string|null, payment_provider?: string|null, note?: string|null, order_id?: string|null, tag_ids?: list<int>, shipping?: OrderShipping|null, same_as_billing?: bool|null, invoice_code?: string|null, due_date?: string|null, order_created_at?: string|\DateTimeInterface|null, issue_date?: string|null}
 * @phpstan-type OrderPatch array{customer_id?: int, final_amount?: int|float, e_invoice_status?: string|\TCGunel\Yengec\Enums\EInvoiceStatus, has_shipping?: bool, payment_method?: string|null, payment_provider?: string|null, note?: string|null, description?: string, currency?: string, order_id?: string|null, invoice_code?: string|null, due_date?: string|null, order_created_at?: string|\DateTimeInterface|null, issue_date?: string|null}
 * @phpstan-type CargoOptions array{parent_integration_id?: int|null, payment_method?: string|null, payment_provider?: string|null, shipment_strategy?: string|null, shipment_carrier?: string|null, shipment_payment_type?: string|null, cargo_code?: string|null, cancel_cargo_code?: bool|null}
 */
final class Orders extends Resource
{
    /**
     * GET /v2.0/company/{companyId}/orders (listOrders).
     *
     * @param  OrderFilters  $filters
     */
    public function list(array $filters = [], ?string $cursor = null, int $limit = 15): CursorPage
    {
        return $this->page($this->path('orders'), [...$filters, 'limit' => $limit, 'cursor' => $cursor]);
    }

    /**
     * @param  OrderFilters  $filters
     * @return Generator<int, array<string, mixed>>
     */
    public function each(array $filters = [], int $limit = 50): Generator
    {
        return self::walk(fn (?string $cursor): CursorPage => $this->list($filters, $cursor, $limit));
    }

    /**
     * The order whose `order_id` (your own number) is exactly $orderId, or
     * null; used to avoid creating an order twice.
     *
     * @return array<string, mixed>|null
     */
    public function findByOrderId(string $orderId): ?array
    {
        if ($orderId === '') {
            return null;
        }

        foreach ($this->list(['order_id' => $orderId], null, 50) as $order) {
            if ((string) ($order['order_id'] ?? '') === $orderId) {
                return $order;
            }
        }

        return null;
    }

    /**
     * POST /v2.0/company/{companyId}/orders (createOrder).
     *
     * Item prices are VAT-included and after the per-unit discount; send
     * `tax_rate` on every item (without it the line VAT is 0 and the
     * e-invoice fails with ITEM_TAX_RATE_MISSING). `final_amount` is stored as
     * sent, not recomputed. New sales go in with `e_invoice_status: waiting`.
     *
     * @param  OrderCreate  $order
     * @return array<string, mixed>
     */
    public function create(array $order): array
    {
        return self::record($this->transport->send('POST', $this->path('orders'), body: $order));
    }

    /**
     * PUT /v2.0/company/{companyId}/orders (bulkUpdateOrders): writes the same
     * $fields on every listed order.
     *
     * @param  list<string>  $ids
     * @param  array<string, mixed>  $fields
     */
    public function bulkUpdate(array $ids, array $fields): void
    {
        $this->transport->send('PUT', $this->path('orders'), body: ['ids' => array_values($ids), 'fields' => (object) $fields]);
    }

    /**
     * GET /v2.0/company/{companyId}/orders/{orderId} (getOrder).
     *
     * @param  list<string>|string|null  $include  e.g. orderPackages, customer, shipping, orderItems
     * @return array<string, mixed>
     */
    public function find(string $id, array|string|null $include = null): array
    {
        return self::record($this->transport->send('GET', $this->path('orders/'.self::id($id)), ['include' => self::include($include)]));
    }

    /**
     * PUT /v2.0/company/{companyId}/orders/{orderId} (updateOrder): a full
     * update with the create body.
     *
     * @param  OrderCreate  $order
     * @return array<string, mixed>
     */
    public function replace(string $id, array $order): array
    {
        return self::record($this->transport->send('PUT', $this->path('orders/'.self::id($id)), body: $order));
    }

    /**
     * PATCH /v2.0/company/{companyId}/orders/{orderId} (patchOrder): only the
     * fields sent change. Changing `customer_id` on an order with a payment is
     * refused with 400.
     *
     * @param  OrderPatch  $fields
     * @return array<string, mixed>
     */
    public function update(string $id, array $fields): array
    {
        return self::record($this->transport->send('PATCH', $this->path('orders/'.self::id($id)), body: $fields));
    }

    /**
     * DELETE /v2.0/company/{companyId}/orders/{orderId} (deleteOrder).
     */
    public function delete(string $id): void
    {
        $this->transport->send('DELETE', $this->path('orders/'.self::id($id)));
    }

    /**
     * DELETE /v2.0/company/{companyId}/orders/{orderId}/cancel (cancelOrder).
     *
     * @return array<string, mixed>
     */
    public function cancel(string $id): array
    {
        return self::record($this->transport->send('DELETE', $this->path('orders/'.self::id($id).'/cancel')));
    }

    /**
     * GET /v2.0/company/{companyId}/orders/{orderId}/pull (pullOrder): fetches
     * the latest data from the order's own integration (scope order:update).
     *
     * @return array<string, mixed>
     */
    public function pull(string $id): array
    {
        return self::record($this->transport->send('GET', $this->path('orders/'.self::id($id).'/pull')));
    }

    /**
     * POST /v2.0/company/{companyId}/orders/push (pushOrders): sends orders to
     * the company's accounting integration.
     *
     * @param  list<string>  $ids
     * @return array<string, mixed>
     */
    public function pushToAccounting(array $ids): array
    {
        return self::record($this->transport->send('POST', $this->path('orders/push'), body: ['ids' => array_values($ids)]));
    }

    /**
     * POST /v2.0/company/{companyId}/orders/e-invoice (generateEInvoice).
     * The provider picks e-Fatura or e-Arşiv from the buyer's tax number.
     * Afterwards poll find() for `e_invoice_status` (request_sent → ready),
     * `invoice_code` and `e_invoice_url`.
     *
     * @param  list<int|string>  $ids  order ids (the doc types them as integers)
     * @return array<string, mixed>
     */
    public function createEInvoice(array $ids, EInvoiceScenario|string|null $scenario = null): array
    {
        $body = ['order_ids' => array_map(self::numeric(...), array_values($ids))];

        if ($scenario !== null) {
            $body['e_invoice_scenario'] = $scenario;
        }

        return self::record($this->transport->send('POST', $this->path('orders/e-invoice'), body: $body));
    }

    /**
     * POST /v2.0/company/{companyId}/cargo (createOrderCargo): assigns a cargo
     * or fulfillment integration to the orders and queues the shipments
     * (asynchronous: 201 only means accepted; read the orders for the
     * tracking code). Each order's first package is used; orders without a
     * package are skipped.
     *
     * @param  list<int|string>  $ids
     * @param  CargoOptions  $options
     */
    public function createCargo(int $integrationId, array $ids, array $options = []): void
    {
        $this->transport->send('POST', $this->path('cargo'), body: [
            ...$options,
            'integration_id' => $integrationId,
            'ids' => array_map(self::numeric(...), array_values($ids)),
        ]);
    }

    /**
     * POST /v2.0/company/{companyId}/cargo/cancel (cancelOrderCargo).
     *
     * @param  list<string>  $ids
     */
    public function cancelCargo(array $ids): void
    {
        $this->transport->send('POST', $this->path('cargo/cancel'), body: ['ids' => array_values($ids)]);
    }

    /**
     * POST /v2.0/company/{companyId}/integration/{integrationId}/order/{orderId}/send-invoice-to-store
     * (sendInvoiceToStore): sends the order's issued e-invoice to the
     * marketplace store of that integration; 400 while it has none.
     */
    public function sendInvoiceToStore(int $integrationId, string $orderId): void
    {
        $this->transport->send('POST', $this->path('integration/'.$integrationId.'/order/'.self::id($orderId).'/send-invoice-to-store'));
    }

    /**
     * POST /v2.0/company/{companyId}/integration/{integrationId}/order/send-invoice-to-store
     * (bulkSendInvoicesToStore): queues it for several orders; orders without
     * an e-invoice are skipped silently.
     *
     * @param  non-empty-list<int|string>  $orderIds
     */
    public function sendInvoicesToStore(int $integrationId, array $orderIds): void
    {
        $this->transport->send('POST', $this->path('integration/'.$integrationId.'/order/send-invoice-to-store'), body: [
            'order_ids' => array_map(self::numeric(...), array_values($orderIds)),
        ]);
    }

    /**
     * The doc types these ids as integers while order ids are strings
     * elsewhere: a numeric string is sent as a number, anything else as is.
     */
    private static function numeric(int|string $id): int|string
    {
        return is_string($id) && ctype_digit($id) && strlen($id) < 19 ? (int) $id : $id;
    }
}
