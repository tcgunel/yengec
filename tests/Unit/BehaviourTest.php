<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use TCGunel\Yengec\Enums\EInvoiceStatus;
use TCGunel\Yengec\Exceptions\AuthenticationException;
use TCGunel\Yengec\Exceptions\AuthorizationException;
use TCGunel\Yengec\Exceptions\ConnectionException;
use TCGunel\Yengec\Exceptions\NotFoundException;
use TCGunel\Yengec\Exceptions\RateLimitException;
use TCGunel\Yengec\Exceptions\ServerException;
use TCGunel\Yengec\Exceptions\ValidationException;
use TCGunel\Yengec\Exceptions\YengecException;
use TCGunel\Yengec\Yengec;

it('unwraps the data envelope of a created order', function (): void {
    $history = [];
    $order = yengec([json(['data' => ['id' => '901', 'order_id' => 'KS-1', 'e_invoice_status' => 'waiting']], 201)], $history)
        ->orders()->create([
            'customer_id' => '5',
            'final_amount' => 1200.0,
            'e_invoice_status' => EInvoiceStatus::Waiting,
            'description' => 'KS-1',
            'currency' => 'TRY',
            'order_id' => 'KS-1',
            'items' => [['product_id' => 'P1', 'price' => 1200.0, 'quantity' => 1, 'tax_rate' => 20]],
        ]);

    expect($order['id'])->toBe('901');

    $sent = body($history[0]['request']);
    expect($sent['e_invoice_status'])->toBe('waiting')
        ->and($sent['final_amount'])->toBe(1200.0)
        ->and($sent['items'][0]['tax_rate'])->toBe(20)
        ->and($history[0]['request']->getHeaderLine('Content-Type'))->toBe('application/json');
});

it('returns a bare record as it is (customer create answers without the envelope)', function (): void {
    $customer = yengec([json(['id' => 5, 'name' => 'Ada Lovelace'], 201)])->customers()->create(['type' => 'Customer', 'name' => 'Ada Lovelace']);

    expect($customer)->toBe(['id' => 5, 'name' => 'Ada Lovelace']);
});

it('reads a bare list (warehouses)', function (): void {
    $list = yengec([json([['id' => 1, 'is_default' => false], ['id' => 2, 'is_default' => true]])])->warehouses();

    expect($list->list())->toHaveCount(2);
});

it('finds the default warehouse', function (): void {
    $default = yengec([json([['id' => 1, 'is_default' => false], ['id' => 2, 'is_default' => true]])])->warehouses()->default();

    expect($default['id'])->toBe(2);
});

it('sets stock absolutely with "=N" and adjusts it with a delta', function (): void {
    $history = [];
    $client = yengec([new Response(201), new Response(201)], $history);

    $client->products()->setStock('P1', 10, 'Kolay Sipariş');
    $client->products()->adjustStock('P1', -2);

    expect(body($history[0]['request']))->toBe(['quantity' => '=10', 'description' => 'Kolay Sipariş'])
        ->and(body($history[1]['request']))->toBe(['quantity' => -2]);
});

it('encodes query values as the API expects', function (): void {
    $history = [];
    yengec([json(['data' => []])], $history)->orders()->list([
        'has_cargo_code' => false,
        'is_invoiced' => true,
        'statuses' => ['new', 'shipped'],
        'start_at' => new DateTimeImmutable('2026-03-01 15:00'),
        'q' => null,
        'e_invoice_status' => EInvoiceStatus::Ready,
    ], 'abc', 25);

    $query = query($history[0]['request']);
    expect($query)->toBe([
        'has_cargo_code' => '0',
        'is_invoiced' => '1',
        'statuses' => 'new,shipped',
        'start_at' => '2026-03-01',
        'e_invoice_status' => 'ready',
        'limit' => '25',
        'cursor' => 'abc',
    ]);
});

it('sends report integration ids as an array and the dates', function (): void {
    $history = [];
    yengec([json([])], $history)->reports()->integrations('2026-01-01', new DateTimeImmutable('2026-01-31'), ['integration_ids' => [1, 2], 'period' => 'month']);

    expect(query($history[0]['request']))->toBe(['integration_ids' => ['1', '2'], 'period' => 'month', 'start_at' => '2026-01-01', 'end_at' => '2026-01-31']);
});

it('walks every cursor page', function (): void {
    $history = [];
    $client = yengec([
        json(['data' => [['id' => 'a'], ['id' => 'b']], 'meta' => ['pagination' => ['next_cursor' => 'c2']]]),
        json(['data' => [['id' => 'c']], 'meta' => ['pagination' => ['next_cursor' => null]]]),
    ], $history);

    $ids = array_map(fn (array $p) => $p['id'], iterator_to_array($client->products()->each(), false));

    expect($ids)->toBe(['a', 'b', 'c'])
        ->and(query($history[1]['request'])['cursor'])->toBe('c2');
});

it('stops when a cursor repeats', function (): void {
    $page = json(['data' => [['id' => 'a']], 'meta' => ['pagination' => ['next_cursor' => 'same']]]);
    $client = yengec([$page, $page, $page]);

    expect(iterator_to_array($client->orders()->each(), false))->toHaveCount(2);
});

it('reads an offset page', function (): void {
    $page = yengec([json(['data' => [['product_id' => 'P1']], 'meta' => ['pagination' => ['total' => 3, 'per_page' => 1, 'current_page' => 1, 'total_pages' => 3]]])])
        ->reports()->products('2026-01-01', '2026-01-31', [], 1, 1);

    expect($page->total)->toBe(3)->and($page->hasMore())->toBeTrue()->and($page)->toHaveCount(1);
});

it('matches a barcode exactly', function (): void {
    $client = yengec([json(['data' => [['id' => 'x', 'barcode' => '8690001'], ['id' => 'y', 'barcode' => '869']]])]);

    expect($client->products()->findByBarcode('869')['id'])->toBe('y');
});

it('finds an order by our own number, or null', function (): void {
    $client = yengec([json(['data' => [['id' => '1', 'order_id' => 'KS-10']]]), json(['data' => []])]);

    expect($client->orders()->findByOrderId('KS-1'))->toBeNull()
        ->and($client->orders()->findByOrderId('KS-1'))->toBeNull();
});

it('sends numeric ids as numbers where the doc types them as integers', function (): void {
    $history = [];
    yengec([json([])], $history)->orders()->createEInvoice(['77', 'abc']);

    expect(body($history[0]['request']))->toBe(['order_ids' => [77, 'abc']]);
});

it('maps HTTP errors to exceptions', function (int $status, string $class): void {
    $client = yengec([json(['message' => 'nope', 'errors' => ['items.0.tax_rate' => ['bad']]], $status)], options: ['retries' => 0]);

    try {
        $client->orders()->find('O1');
        $this->fail('no exception');
    } catch (YengecException $e) {
        expect($e)->toBeInstanceOf($class)
            ->and($e->getMessage())->toContain('nope')
            ->and($e->getMessage())->toContain('/orders/O1');

        if ($e instanceof ValidationException) {
            expect($e->errors())->toBe(['items.0.tax_rate' => ['bad']]);
        }
    }
})->with([
    [400, ValidationException::class],
    [401, AuthenticationException::class],
    [403, AuthorizationException::class],
    [404, NotFoundException::class],
    [422, ValidationException::class],
    [429, RateLimitException::class],
    [500, ServerException::class],
]);

it('retries a read on 503 and honours Retry-After on 429', function (): void {
    $slept = [];
    $history = [];
    $client = yengec([
        new Response(503),
        json(['message' => 'slow down'], 429, ['Retry-After' => '3']),
        json(['data' => ['id' => 'O1']]),
    ], $history, ['sleep' => function (int $ms) use (&$slept): void {
        $slept[] = $ms;
    }]);

    expect($client->orders()->find('O1')['id'])->toBe('O1')
        ->and($slept)->toBe([250, 3000])
        ->and($history)->toHaveCount(3);
});

it('never retries a write', function (): void {
    $history = [];
    $client = yengec([new Response(503), json(['data' => ['id' => '1']], 201)], $history);

    expect(fn () => $client->orders()->cancel('O1'))->toThrow(ServerException::class)
        ->and($history)->toHaveCount(1);
});

it('wraps a connection failure', function (): void {
    $client = yengec([new ConnectException('timed out', new Request('POST', '/')), json([])], options: ['retries' => 0]);

    expect(fn () => $client->orders()->pushToAccounting(['O1']))->toThrow(ConnectionException::class);
});

it('reads the token from a closure on every call', function (): void {
    $history = [];
    $n = 0;
    $stack = HandlerStack::create(new MockHandler([json([]), json([])]));
    $stack->push(Middleware::history($history));
    $client = new Yengec(1, function () use (&$n): string {
        return 'tok-'.++$n;
    }, new Client(['handler' => $stack]));

    $client->warehouses()->list();
    $client->warehouses()->list();

    expect($history[1]['request']->getHeaderLine('Authorization'))->toBe('Bearer tok-2');
});

it('refuses a missing company or token', function (): void {
    expect(fn () => new Yengec('', 't'))->toThrow(YengecException::class)
        ->and(fn () => new Yengec(1, ''))->toThrow(YengecException::class);
});

it('makes a raw call relative to the company', function (): void {
    $history = [];
    yengec([json(['data' => []])], $history)->request('GET', 'jobs/abc', ['x' => true]);

    expect((string) $history[0]['request']->getUri())->toBe('https://api.yengec.co/v2.0/company/28311/jobs/abc?x=1');
});

it('pings with one order read', function (): void {
    $history = [];
    expect(yengec([json(['data' => []])], $history)->ping())->toBeTrue()
        ->and((string) $history[0]['request']->getUri())->toBe('https://api.yengec.co/v2.0/company/28311/orders?limit=1');
});

it('reports a 2xx body that is not JSON', function (): void {
    expect(fn () => yengec([new Response(200, [], '<html>')])->orders()->find('O1'))->toThrow(YengecException::class, 'not JSON');
});
