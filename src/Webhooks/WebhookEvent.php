<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Webhooks;

use DateTimeImmutable;

/**
 * The Yengeç event inside an SNS Notification's Message field:
 *
 *     {"event": "order.updated", "model": "order", "id": 21055, "company_id": 28311, "data": {...}}
 *
 * `data` has the same shape as the matching API read (an order is what
 * GET orders/{id} answers under data, relations included, each under its own
 * `data` key; empty relations are left out). Dates in it are Europe/Istanbul.
 */
final class WebhookEvent
{
    /**
     * @param  array<string, mixed>|null  $data  null when truncated
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly string $event,
        public readonly string $model,
        public readonly int|string $id,
        public readonly int|string $companyId,
        public readonly ?array $data,
        public readonly bool $test,
        public readonly bool $truncated,
        public readonly string $messageId,
        public readonly DateTimeImmutable $timestamp,
        public readonly array $raw,
    ) {}

    /**
     * The event as an enum, or null for an event this version does not know.
     */
    public function type(): ?WebhookEventType
    {
        return WebhookEventType::tryFrom($this->event);
    }

    /**
     * Whether data has to be read from the API instead: the record was over
     * SNS's 256 KB limit, so only the id came.
     */
    public function needsFetch(): bool
    {
        return $this->truncated || $this->data === null;
    }
}
