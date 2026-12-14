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

## Gaps in the API document

Ask Yengeç; do not invent endpoints for these.

1. **Token issuance and refresh** are not described: only `Authorization: Bearer
   <access_token>` "generated for your API App key". Expiry unknown.
2. **No webhooks or event feed.** Changes on Yengeç's side (stock, invoice ready) have
   to be polled.
3. **Rate limits** are not documented.
4. Components define path parameters no operation uses: `productImportId`, `jobId`,
   `orderPackageId`. So product imports, background jobs (e.g. what `product/restore`
   without ids answers) and order packages exist but are not documented.
5. Customer `DELETE` says an archived customer can be brought back "with the unarchive
   endpoint"; that endpoint is not in the document.
6. `ProductCreateRequest` has no `variant` / `parent_product_id`: variant products
   cannot be linked to their main product on create (update accepts `variant`).
7. Inconsistent types: order `customer_id` is a string on create and an integer on
   PATCH; order list `type` is sale/return/cancel while create `type` is
   sale/purchase/sale-refund/refund.
8. The product list is the only `/v1.0/` path.
9. How to get the e-invoice PDF beyond the order's `e_invoice_url` is not described.

## Gates

```bash
docker run --rm -v "$PWD":/pkg -w /pkg composer:2 sh -c \
  "composer install -q && vendor/bin/pint --test && vendor/bin/phpstan analyse --no-progress && vendor/bin/pest"
```

## Releasing

Tag `vX.Y.Z` on `main` and push the tag; Packagist picks it up (check that the GitHub
hook is set on the Packagist package page, or press Update there).
