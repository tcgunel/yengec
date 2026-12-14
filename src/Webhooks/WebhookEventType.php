<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Webhooks;

/**
 * The events of Yengeç's "Anlık Veri Gönderimi" (webhook) app. There is no
 * per-event filter: a confirmed address receives all of them.
 */
enum WebhookEventType: string
{
    /** A new order arrived; data is the order. */
    case OrderCreated = 'order.created';

    /** An order changed; data is the order. */
    case OrderUpdated = 'order.updated';

    /** A cargo code was created; data is the whole order (cargo under orderPackages). */
    case CargoCreated = 'cargo.created';

    /** A product's price or stock changed; data is the product with its integrationProducts. */
    case ProductUpdated = 'product.updated';

    /** A customer question arrived or changed; data is the question with its answers. */
    case QuestionUpdated = 'question.updated';

    /** A question was answered; data is the answer. */
    case AnswerUpdated = 'answer.updated';

    /** An e-invoice was created; data is the whole order (invoice fields on the order). */
    case InvoiceCreated = 'invoice.created';

    /** The `model` of data for this event. */
    public function model(): string
    {
        return match ($this) {
            self::OrderCreated, self::OrderUpdated, self::CargoCreated, self::InvoiceCreated => 'order',
            self::ProductUpdated => 'product',
            self::QuestionUpdated => 'question',
            self::AnswerUpdated => 'answer',
        };
    }
}
