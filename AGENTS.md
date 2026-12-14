# Notes for agents working on tcgunel/yengec

## Source of truth

Yengeç's OpenAPI document "Yengeç Geliştirici API" 2.0.0 (`yengec-api-tr.json`, received
2026-12-08). It is Yengeç's and is not committed; put a copy at
`openapi/yengec-api-tr.json` (gitignored) or point `YENGEC_OPENAPI` at one, and
`tests/Unit/DocumentCoverageTest.php` checks that:

- every operation (method + path) in the document is in `tests/Operations.php`, and
  nothing else is;
- every query parameter and request-body field of every operation (nested ones
  included) is named in the resource class of the operation's tag.

When Yengeç sends a new document version, run that test first: it lists what changed.
Read the document entry before changing how a field is sent; do not guess.

## Choices and their reasons

- Payloads in, arrays out. The document's response schemas are loose (`object`
  without properties in many places) and differ between endpoints, so responses are
  returned as decoded arrays. Request shapes are documented as PHPStan array shapes on
  each resource.
- `data` is unwrapped when present; bare answers (customer create 201, warehouse list,
  tag and category reads as the document shows them) are returned as they are.
- Reads retry (429, 502/503/504, connection errors); writes never do.
- Query booleans are `1`/`0`: the API looks like Laravel, whose `boolean` rule refuses
  the strings `true`/`false`. **Unverified against the live API.**
- Ids the document types as integers in bodies (`order_ids` of e-invoice and
  invoice-to-store, `ids` of cargo create) are sent as numbers when numeric, although
  order ids are strings everywhere else.

## Other Yengeç documents

The developer portal https://dev.yengec.co (login needed) has three pages: the API
Reference (renders `/openapi-app.tr.json`, identical to our copy on 2026-12-14), the
Getting Started guide (`/guide`) and the webhook page (`/webhooks`). What the last two
add, and where it lives here:

- **Limits** (guide §3): 90 / 180 / 360 requests per sliding minute for the `api`
  (also `default`) / `api-growth` / `api-business` packages, then 429 + Retry-After.
  Product and sale *creates* count against a monthly quota (1000 / 5000 / 10000, reset
  on the 1st); a full quota is a 403. Documented on `Yengec` and `AuthorizationException`.
- **Errors** (guide §4): 401 also when the company in the path is not the token's.
- **X-Timezone** header (guide §5): the `timezone` option.
- **Ids are opaque** (guide §1): integers today, maybe not later. Keep them as strings.
- **Webhooks** (`/webhooks`): a paid Yengeç app ("Anlık Veri Gönderimi") set up in the
  Yengeç UI, not through the API. Delivered by AWS SNS: SNS envelope, SNS signature (no
  Yengeç secret), 15 s to answer, 10 retries 20 s apart, at least once and unordered.
  Events: order.created, order.updated, cargo.created, product.updated,
  question.updated, answer.updated, invoice.created; `data` is the API read's shape,
  `test: true` on test sends, `truncated: true` over 256 KB. See `src/Webhooks`.

## Gaps in the API documents

Ask Yengeç; do not invent endpoints for these.

1. **Token issuance and refresh**: the token is generated for the company's API App
   in Yengeç; its lifetime and any refresh flow are not described.
2. Whether a 403 is a missing scope, an endpoint the key may not call or a used-up
   quota can only be told from the body, whose shape is not documented.
3. Components define path parameters no operation uses: `productImportId`, `jobId`,
   `orderPackageId`. So product imports, background jobs (e.g. what `product/restore`
   without ids answers) and order packages exist but are not documented.
4. Customer `DELETE` says an archived customer can be brought back "with the unarchive
   endpoint"; that endpoint is not in the document.
5. `ProductCreateRequest` has no `variant` / `parent_product_id`: variant products
   cannot be linked to their main product on create (update accepts `variant`).
6. Inconsistent types: order `customer_id` is a string on create and an integer on
   PATCH; order list `type` is sale/return/cancel while create `type` is
   sale/purchase/sale-refund/refund.
7. The product list is the only `/v1.0/` path (the guide's example uses `/v2.0/…/product`,
   which the document does not list).
8. How to get the e-invoice PDF beyond the order's `e_invoice_url` is not described.

## Gates

```bash
docker run --rm -v "$PWD":/pkg -w /pkg composer:2 sh -c \
  "composer install -q && vendor/bin/pint --test && vendor/bin/phpstan analyse --no-progress && vendor/bin/pest"
```

## Releasing

Tag `vX.Y.Z` on `main` and push the tag; Packagist picks it up (check that the GitHub
hook is set on the Packagist package page, or press Update there).
