<?php

declare(strict_types=1);

use TCGunel\Yengec\Enums\EInvoiceScenario;
use TCGunel\Yengec\Enums\TagType;
use TCGunel\Yengec\Yengec;

/**
 * @return array<string, Closure(Yengec): mixed>
 */
function calls(): array
{
    $order = ['customer_id' => '5', 'final_amount' => 1200, 'e_invoice_status' => 'waiting', 'description' => 'KS-1', 'currency' => 'TRY', 'items' => [['product_id' => 'P1', 'price' => 1200, 'quantity' => 1, 'tax_rate' => 20]]];
    $customer = ['type' => 'Customer', 'name' => 'Ada Lovelace'];
    $from = '2026-01-01';
    $to = '2026-01-31';

    return [
        'listProducts' => fn (Yengec $y) => $y->products()->list(['has_stock' => true]),
        'createProduct' => fn (Yengec $y) => $y->products()->create(['name' => 'Kupa', 'barcode' => 'B1', 'stock_code' => 'S1', 'price' => 100, 'market_price' => 120, 'type' => 'basic', 'is_active' => true]),
        'bulkUpdateProducts' => fn (Yengec $y) => $y->products()->bulkUpdate(['P1'], true, 'barcode'),
        'bulkDeleteProducts' => fn (Yengec $y) => $y->products()->delete(['P1']),
        'getProductStatusCounts' => fn (Yengec $y) => $y->products()->statusCounts(),
        'bulkRestoreProducts' => fn (Yengec $y) => $y->products()->restore(['P1']),
        'getProduct' => fn (Yengec $y) => $y->products()->find('P1', ['images']),
        'updateProduct' => fn (Yengec $y) => $y->products()->update('P1', ['type' => 'basic', 'is_active' => true, 'price' => 99]),
        'getProductImages' => fn (Yengec $y) => $y->products()->images('P1'),
        'updateProductImages' => fn (Yengec $y) => $y->products()->setImages('P1', ['https://x/1.jpg']),
        'listStockEvents' => fn (Yengec $y) => $y->products()->stockMovements('P1', ['sort' => '-created_at']),
        'createStockEvent' => fn (Yengec $y) => $y->products()->setStock('P1', 10),

        'listOrders' => fn (Yengec $y) => $y->orders()->list(['statuses' => ['new', 'shipped']]),
        'createOrder' => fn (Yengec $y) => $y->orders()->create($order),
        'bulkUpdateOrders' => fn (Yengec $y) => $y->orders()->bulkUpdate(['O1'], ['note' => 'x']),
        'getOrder' => fn (Yengec $y) => $y->orders()->find('O1', 'orderItems'),
        'updateOrder' => fn (Yengec $y) => $y->orders()->replace('O1', $order),
        'patchOrder' => fn (Yengec $y) => $y->orders()->update('O1', ['note' => 'x']),
        'deleteOrder' => fn (Yengec $y) => $y->orders()->delete('O1'),
        'cancelOrder' => fn (Yengec $y) => $y->orders()->cancel('O1'),
        'pullOrder' => fn (Yengec $y) => $y->orders()->pull('O1'),
        'pushOrders' => fn (Yengec $y) => $y->orders()->pushToAccounting(['O1']),
        'generateEInvoice' => fn (Yengec $y) => $y->orders()->createEInvoice(['77'], EInvoiceScenario::Basic),
        'createOrderCargo' => fn (Yengec $y) => $y->orders()->createCargo(9, ['77'], ['payment_method' => 'pay-on-delivery', 'payment_provider' => 'cash']),
        'cancelOrderCargo' => fn (Yengec $y) => $y->orders()->cancelCargo(['O1']),

        'sendInvoiceToStore' => fn (Yengec $y) => $y->orders()->sendInvoiceToStore(9, 'O1'),
        'bulkSendInvoicesToStore' => fn (Yengec $y) => $y->orders()->sendInvoicesToStore(9, ['77']),

        'listCustomers' => fn (Yengec $y) => $y->customers()->list(['q' => 'ada']),
        'createCustomer' => fn (Yengec $y) => $y->customers()->create($customer),
        'tagCustomers' => fn (Yengec $y) => $y->customers()->tag([5], [3]),
        'getCustomer' => fn (Yengec $y) => $y->customers()->find(5),
        'updateCustomer' => fn (Yengec $y) => $y->customers()->update(5, $customer),
        'patchCustomer' => fn (Yengec $y) => $y->customers()->patch(5, $customer),
        'deleteCustomer' => fn (Yengec $y) => $y->customers()->delete(5),
        'createPayment' => fn (Yengec $y) => $y->customers()->createPayment(5, 100.5, 'Havale'),
        'listPayments' => fn (Yengec $y) => $y->customers()->payments(5, ['account']),

        'expenseAmount' => fn (Yengec $y) => $y->reports()->expenseAmount($from, $to),
        'incomeAmount' => fn (Yengec $y) => $y->reports()->incomeAmount($from, $to),
        'saleCount' => fn (Yengec $y) => $y->reports()->saleCount($from, $to),
        'income' => fn (Yengec $y) => $y->reports()->income($from, $to, ['period' => 'week']),
        'expense' => fn (Yengec $y) => $y->reports()->expense($from, $to),
        'productReport' => fn (Yengec $y) => $y->reports()->products($from, $to, [], 2, 20),
        'integrationProductReport' => fn (Yengec $y) => $y->reports()->integrationProducts($from, $to),
        'integrationReport' => fn (Yengec $y) => $y->reports()->integrations($from, $to, ['integration_ids' => [1, 2]]),
        'productCategoryReport' => fn (Yengec $y) => $y->reports()->productCategories($from, $to),
        'integrationProductCategoryReport' => fn (Yengec $y) => $y->reports()->integrationProductCategories($from, $to),

        'listTags' => fn (Yengec $y) => $y->tags()->list(['type' => TagType::Order]),
        'createTag' => fn (Yengec $y) => $y->tags()->create('VIP', TagType::Customer),
        'getTag' => fn (Yengec $y) => $y->tags()->find(3),
        'updateTag' => fn (Yengec $y) => $y->tags()->update(3, ['name' => 'VIP+']),
        'deleteTag' => fn (Yengec $y) => $y->tags()->delete(3),

        'listWarehouses' => fn (Yengec $y) => $y->warehouses()->list(),
        'createWarehouse' => fn (Yengec $y) => $y->warehouses()->create(['name' => 'Ana Depo']),
        'getWarehouse' => fn (Yengec $y) => $y->warehouses()->find(4),
        'updateWarehouse' => fn (Yengec $y) => $y->warehouses()->update(4, ['is_default' => true]),

        'listCategories' => fn (Yengec $y) => $y->productCategories()->list(['q' => 'kupa']),
        'createCategory' => fn (Yengec $y) => $y->productCategories()->create('Kupalar'),
        'bulkDeleteCategories' => fn (Yengec $y) => $y->productCategories()->bulkDelete([6]),
        'getCategory' => fn (Yengec $y) => $y->productCategories()->find(6),
        'updateCategory' => fn (Yengec $y) => $y->productCategories()->update(6, ['name' => 'Bardaklar']),
        'deleteCategory' => fn (Yengec $y) => $y->productCategories()->delete(6),
    ];
}

function concrete(string $template): string
{
    return strtr($template, [
        '{companyId}' => '28311',
        '{productId}' => 'P1',
        '{orderId}' => 'O1',
        '{customerId}' => '5',
        '{integrationId}' => '9',
        '{tagId}' => '3',
        '{warehouseId}' => '4',
        '{categoryId}' => '6',
    ]);
}

it('has a call for every operation', function (): void {
    expect(array_keys(calls()))->toEqualCanonicalizing(array_keys(OPERATIONS));
});

it('sends each operation to its documented method and path', function (string $name): void {
    [$method, $template] = OPERATIONS[$name];
    $history = [];
    $client = yengec([json(['data' => [], 'meta' => ['pagination' => ['next_cursor' => null]]])], $history);

    calls()[$name]($client);

    expect($history)->toHaveCount(1);
    $request = $history[0]['request'];
    expect($request->getMethod())->toBe($method)
        ->and($request->getUri()->getPath())->toBe(concrete($template))
        ->and($request->getHeaderLine('Authorization'))->toBe('Bearer test-token')
        ->and($request->getHeaderLine('Accept'))->toBe('application/json');
})->with(array_keys(OPERATIONS));
