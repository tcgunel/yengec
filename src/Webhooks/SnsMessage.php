<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Webhooks;

use DateTimeImmutable;
use Exception;
use JsonException;

/**
 * One request SNS posted to the webhook address, after its signature was
 * checked (see WebhookReceiver::parse()).
 */
final class SnsMessage
{
    public const TYPE_NOTIFICATION = 'Notification';

    public const TYPE_SUBSCRIPTION_CONFIRMATION = 'SubscriptionConfirmation';

    public const TYPE_UNSUBSCRIBE_CONFIRMATION = 'UnsubscribeConfirmation';

    /**
     * @param  array<string, mixed>  $fields  the SNS fields as posted
     */
    public function __construct(
        public readonly string $type,
        public readonly string $messageId,
        public readonly string $topicArn,
        public readonly string $message,
        public readonly DateTimeImmutable $timestamp,
        public readonly array $fields,
    ) {}

    public function isNotification(): bool
    {
        return $this->type === self::TYPE_NOTIFICATION;
    }

    public function isSubscriptionConfirmation(): bool
    {
        return $this->type === self::TYPE_SUBSCRIPTION_CONFIRMATION;
    }

    public function isUnsubscribeConfirmation(): bool
    {
        return $this->type === self::TYPE_UNSUBSCRIBE_CONFIRMATION;
    }

    public function subscribeUrl(): ?string
    {
        $url = $this->fields['SubscribeURL'] ?? null;

        return is_string($url) ? $url : null;
    }

    /**
     * The Yengeç event of a Notification. Routing values (event, model,
     * company_id) are read from here, inside the signed Message, never from
     * MessageAttributes, which the signature does not cover.
     *
     * @throws WebhookException when this is not a Notification or Message is not a Yengeç event
     */
    public function event(): WebhookEvent
    {
        if (! $this->isNotification()) {
            throw new WebhookException(sprintf('An SNS %s carries no Yengeç event.', $this->type), WebhookException::EVENT);
        }

        try {
            $payload = json_decode($this->message, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new WebhookException('The SNS Message is not JSON: '.$e->getMessage(), WebhookException::EVENT, $e);
        }

        if (! is_array($payload) || ! is_string($payload['event'] ?? null) || ! isset($payload['id'], $payload['company_id'])
            || ! (is_int($payload['id']) || is_string($payload['id']))
            || ! (is_int($payload['company_id']) || is_string($payload['company_id']))) {
            throw new WebhookException('The SNS Message is not a Yengeç event (event, id and company_id are required).', WebhookException::EVENT);
        }

        $data = $payload['data'] ?? null;

        /** @var array<string, mixed> $payload */
        return new WebhookEvent(
            event: $payload['event'],
            model: is_string($payload['model'] ?? null) ? $payload['model'] : '',
            id: $payload['id'],
            companyId: $payload['company_id'],
            data: is_array($data) ? $data : null,
            test: ($payload['test'] ?? false) === true,
            truncated: ($payload['truncated'] ?? false) === true,
            messageId: $this->messageId,
            timestamp: $this->timestamp,
            raw: $payload,
        );
    }

    /**
     * The fields, safe to write to a log: UnsubscribeURL needs no
     * authentication (anyone who sees it can drop the subscription), and
     * SubscribeURL / Token confirm one, so all three are masked.
     *
     * @return array<string, mixed>
     */
    public function loggable(): array
    {
        $fields = $this->fields;

        foreach (['UnsubscribeURL', 'SubscribeURL', 'Token'] as $secret) {
            if (isset($fields[$secret])) {
                $fields[$secret] = '***';
            }
        }

        return $fields;
    }

    /**
     * @param  array<string, mixed>  $fields
     *
     * @throws WebhookException
     */
    public static function fromFields(array $fields): self
    {
        foreach (['Type', 'MessageId', 'TopicArn', 'Message', 'Timestamp'] as $key) {
            if (! is_string($fields[$key] ?? null)) {
                throw new WebhookException(sprintf('The SNS message has no %s.', $key), WebhookException::MALFORMED);
            }
        }

        try {
            $timestamp = new DateTimeImmutable($fields['Timestamp']);
        } catch (Exception $e) {
            throw new WebhookException('The SNS Timestamp is not a date.', WebhookException::MALFORMED, $e);
        }

        return new self($fields['Type'], $fields['MessageId'], $fields['TopicArn'], $fields['Message'], $timestamp, $fields);
    }
}
