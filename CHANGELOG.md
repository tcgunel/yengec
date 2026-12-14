# Changelog

## 0.2.0 - 2026-12-14

From Yengeç's developer portal pages beside the API document (guide and webhooks):

- `Webhooks\WebhookReceiver`: verifies the SNS-delivered webhook (signature, certificate
  host, topic), confirms the subscription, and reads the Yengeç event
  (`WebhookEvent`, `WebhookEventType`). Needs `aws/aws-php-sns-message-validator`.
- `timezone` option, sent as `X-Timezone`.
- Rate limits, the monthly create quota and what 401 / 403 mean are documented.

## 0.1.0 - 2026-12-14

- First release: every operation of the Yengeç Developer API 2.0.0 document
  (61 operations: products, stock, orders, e-invoices, cargo, invoice to
  store, customers, payments, reports, tags, warehouses, product categories).
