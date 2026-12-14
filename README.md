# Yengeç PHP client

PHP 8.2+ client for the [Yengeç](https://yengec.co) Developer API (v2.0): products,
stock, orders, e-Fatura / e-Arşiv, cargo, customers, payments, reports, tags,
warehouses and product categories. Every operation in Yengeç's API document 2.0.0 is
wrapped (61 of them); the test suite checks that against the document.

Not affiliated with Yengeç.

```bash
composer require tcgunel/yengec
```

## Getting started

Create an **API App** in your Yengeç company and generate an access token for it with
the scopes you need (`order:create`, `product:update`, …). The company id is the number
in your panel's addresses (e.g. `28311`).

```php
use TCGunel\Yengec\Yengec;

$yengec = new Yengec(companyId: 28311, token: getenv('YENGEC_TOKEN'));

$yengec->ping(); // throws AuthenticationException (401) / AuthorizationException (403)
```

`$token` may also be a closure, read on every request, if you refresh tokens.

Options (fourth argument): `base_url`, `timeout` (30 s), `connect_timeout` (10 s),
`retries` (2, reads only), `user_agent`, `timezone` (sent as `X-Timezone`; Yengeç
otherwise reads and returns dates in Europe/Istanbul), `logger` (`fn (string $method, string $path,
int $status, float $seconds)`). Pass your own Guzzle client as the third argument.

## Orders and e-invoices

```php
use TCGunel\Yengec\Enums\EInvoiceStatus;

$customer = $yengec->customers()->create([
    'type'            => 'Customer',          // or 'Company'
    'name'            => 'Ada Lovelace',      // 3+ characters
    'email'           => 'ada@example.com',
    'phone'           => '+905321234567',
    'tc'              => '11111111111',       // or tax_number + tax_office for companies
    'city'            => 'İstanbul',
    'district'        => 'Kadıköy',
    'invoice_address' => 'Moda Cd. 1',
]);

$order = $yengec->orders()->create([
    'customer_id'      => (string) $customer['id'],
    'order_id'         => 'KS-1001',          // your number
    'description'      => 'KS-1001',
    'currency'         => 'TRY',
    'final_amount'     => 1250.00,            // VAT included; stored as sent, not recomputed
    'e_invoice_status' => EInvoiceStatus::Waiting,
    'has_shipping'     => true,
    'items'            => [[
        'product_id' => $productId,
        'price'      => 1200.00,              // unit price, VAT included, after the per-unit discount
        'quantity'   => 1,
        'tax_rate'   => 20,                   // send it: without it the e-invoice fails (ITEM_TAX_RATE_MISSING)
    ]],
    'shipping' => ['name' => 'Ada', 'surname' => 'Lovelace', 'city' => 'İstanbul', 'district' => 'Kadıköy', 'address' => 'Moda Cd. 1', 'country' => 'Türkiye', 'contact_number' => '+905321234567'],
]);

$yengecId = $order['id']; // keep it: every other order call takes this id, not order_id

$yengec->orders()->createEInvoice([$yengecId]);     // e-Fatura or e-Arşiv, chosen by Yengeç from the buyer
$order = $yengec->orders()->find($yengecId);         // poll: e_invoice_status request_sent → ready
$order['invoice_code'];                              // invoice number
$order['e_invoice_url'];                             // document
```

Other order calls: `list()`, `each()`, `findByOrderId()`, `replace()` (PUT), `update()`
(PATCH, only the fields sent), `bulkUpdate()`, `cancel()`, `delete()`, `pull()`,
`pushToAccounting()`, `createCargo()`, `cancelCargo()`, `sendInvoiceToStore()`,
`sendInvoicesToStore()`.

## Products and stock

```php
$product = $yengec->products()->findByBarcode('8690000000001')
    ?? $yengec->products()->create([
        'name' => 'Kupa', 'barcode' => '8690000000001', 'stock_code' => 'KUPA-1',
        'price' => 250, 'market_price' => 300, 'type' => 'basic', 'is_active' => true, 'tax_rate' => 20,
    ]);

$yengec->products()->setStock($product['id'], 10);     // absolute ("=10")
$yengec->products()->adjustStock($product['id'], -1);  // movement
foreach ($yengec->products()->eachStockMovement($product['id']) as $movement) { /* … */ }
```

Also: `list()`/`each()` with every documented filter, `find()`, `update()` (needs `type`
and `is_active`), `bulkUpdate()` (fill missing barcodes / stock codes), `delete()`,
`restore()`, `statusCounts()`, `images()`, `setImages()`.

## Lists and pagination

Lists return a `CursorPage` (`items`, `nextCursor`, `hasMore()`, iterable). `each()`
walks every page. Filters are the document's query parameters; comma-separated ones
(`statuses`, `tag_ids`, `ids`, `include`, …) also accept PHP lists; booleans are sent
as `1`/`0`, dates as `Y-m-d`, enums as their value.

```php
foreach ($yengec->orders()->each(['is_invoiced' => false, 'start_at' => new DateTime('-7 days')]) as $order) { /* … */ }
```

The product sales reports are offset paginated (`OffsetPage`).

## Everything else

| Group | Methods |
|---|---|
| `customers()` | `list`, `each`, `findBy`, `create`, `find`, `update`, `patch`, `delete`, `tag`, `createPayment`, `payments`, `eachPayment` |
| `reports()` | `incomeAmount`, `expenseAmount`, `saleCount`, `income`, `expense`, `products`, `integrationProducts`, `integrations`, `productCategories`, `integrationProductCategories` |
| `tags()` | `list`, `each`, `create`, `find`, `update`, `delete` |
| `warehouses()` | `list`, `default`, `create`, `find`, `update` |
| `productCategories()` | `list`, `each`, `create`, `find`, `update`, `delete`, `bulkDelete` |

`$yengec->request('GET', 'some/path', $query, $body)` calls an endpoint the client does
not wrap (relative to the company).

## Webhooks

Yengeç's paid "Anlık Veri Gönderimi" app posts every change (orders, cargo, products,
questions, answers, e-invoices) to an https address you enter in the Yengeç UI. It is
delivered by AWS SNS, so the request is an SNS envelope with an SNS signature; there is
no Yengeç secret. `WebhookReceiver` does the checks Yengeç asks for:

```php
use TCGunel\Yengec\Webhooks\WebhookException;
use TCGunel\Yengec\Webhooks\WebhookReceiver;

$receiver = new WebhookReceiver();   // optionally your Guzzle client and a caching certificate fetcher

try {
    $message = $receiver->parse($rawBody, $storedTopicArn);   // read the raw body: SNS sends text/plain
} catch (WebhookException $e) {
    return http_response_code($e->getCode() === WebhookException::MALFORMED ? 400 : 403);
}

if ($message->isSubscriptionConfirmation()) {
    $receiver->confirm($message);             // opens SubscribeURL; nothing is sent before this
    $storedTopicArn ??= $message->topicArn;   // keep the first one; others are refused from now on
} elseif ($message->isNotification() && ! alreadySeen($message->messageId)) {
    queue($message->event());                 // WebhookEvent: event, model, id, companyId, data, test, truncated, timestamp
}
// UnsubscribeConfirmation: log it, never open its SubscribeURL

http_response_code(200);                      // within 15 seconds, or SNS retries (10 times, 20 s apart)
```

- `parse()` checks the signature against a certificate on `sns.<region>.amazonaws.com`;
  then, with a stored topic, that every message (confirmations too) is from it; without
  one, it accepts only a `SubscriptionConfirmation`.
- Delivery is at least once and unordered: skip a `MessageId` you have seen, and decide
  which of two updates of a record is newer by `$event->timestamp`, not arrival.
- `$event->test` marks the test send from the Yengeç UI (a real record re-sent);
  `$event->needsFetch()` means the record was over SNS's 256 KB limit, so read it by id.
- `$message->loggable()` masks UnsubscribeURL, which needs no authentication.

## Limits

90 (`api`), 180 (`api-growth`) or 360 (`api-business`) requests per sliding minute; past
that a 429 with `Retry-After`, which reads honour. Creating products and sales also
counts against a monthly quota (1000 / 5000 / 10000, reset on the 1st); a full quota
answers 403 (`AuthorizationException`). Updates and stock movements are not counted.

## Errors

All exceptions extend `TCGunel\Yengec\Exceptions\YengecException`:

| Exception | When |
|---|---|
| `AuthenticationException` | 401: token wrong or expired, or the company is not the token's |
| `AuthorizationException` | 403: the key may not call the endpoint, or the monthly create quota is used up |
| `NotFoundException` | 404 |
| `ValidationException` | 400 / 422; `errors()` gives the field errors |
| `RateLimitException` | 429; `retryAfter()` |
| `ServerException` | 5xx |
| `ConnectionException` | no answer (the write may still have happened) |

`ApiException` (the parent of the HTTP ones) carries `status`, `body`, `rawBody`,
`method` and `path`. Reads are retried on 429/502/503/504 and connection errors; writes
never are, so a timed-out order create should be checked with `findByOrderId()` before
it is repeated.

## What the API document does not cover

See [AGENTS.md](AGENTS.md#gaps-in-the-api-documents): token lifetime and refresh, and a
few endpoints the document refers to without describing.

## Development

```bash
composer install
vendor/bin/pest            # unit tests
vendor/bin/phpstan analyse
vendor/bin/pint --test
YENGEC_OPENAPI=/path/to/yengec-api-tr.json vendor/bin/pest  # also compare with Yengeç's document
```

## License

MIT
