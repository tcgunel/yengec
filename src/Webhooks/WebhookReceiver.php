<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Webhooks;

use Aws\Sns\Exception\InvalidSnsMessageException;
use Aws\Sns\Message;
use Aws\Sns\MessageValidator;
use Closure;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Request;
use InvalidArgumentException;
use JsonException;

/**
 * Checks what Yengeç's webhook app ("Anlık Veri Gönderimi") posts.
 *
 * Yengeç delivers through AWS SNS, not from its own servers: the body is an
 * SNS envelope (sent as Content-Type text/plain, so read the raw body), signed
 * with SNS's own key; there is no Yengeç secret or signature header. The
 * receiving endpoint should:
 *
 *     $message = $receiver->parse($rawBody, $storedTopicArn);   // 1. signature, 2. topic
 *     if ($message->isSubscriptionConfirmation()) {
 *         $receiver->confirm($message);                          // open SubscribeURL
 *         storeTopicArn($message->topicArn);                     // first confirmation only
 *     } elseif ($message->isNotification() && ! seen($message->messageId)) {
 *         queue($message->event());                              // do the work later
 *     }
 *     // answer 2xx within 15 seconds; anything else is retried 10 times, 20 s apart
 *
 * Delivery is at least once and unordered: skip a MessageId already seen,
 * and order two events of the same record by the SNS Timestamp.
 */
final class WebhookReceiver
{
    /** Host of every SNS regional endpoint (sns.<region>.amazonaws.com[.cn]). */
    public const SNS_HOST = '/^sns\.[a-zA-Z0-9\-]{3,}\.amazonaws\.com(\.cn)?$/';

    private ClientInterface $http;

    /** @var Closure(string): (string|false) */
    private Closure $certificate;

    /** @var array<string, string|false> */
    private array $certificates = [];

    /**
     * @param  (Closure(string): (string|false))|null  $certificate  fetches a SigningCertURL's PEM; pass a
     *                                                               caching one in production (the URL is already
     *                                                               checked to be an SNS host when it is called)
     */
    public function __construct(?ClientInterface $http = null, ?Closure $certificate = null)
    {
        $this->http = $http ?? new Guzzle(['timeout' => 5.0, 'connect_timeout' => 3.0]);
        $this->certificate = $certificate ?? $this->fetchCertificate(...);
    }

    /**
     * Reads and verifies one posted body.
     *
     * - The SNS signature must verify against a certificate on an SNS host.
     * - With $topicArn (the one stored at the first confirmation), every
     *   message, confirmations included, must come from that topic: a
     *   signature only proves the message is from SNS, and anyone can create
     *   an SNS topic and post to the address.
     * - Without $topicArn only a SubscriptionConfirmation is accepted.
     *
     * @throws WebhookException MALFORMED (answer 400), SIGNATURE or TOPIC (answer 403)
     */
    public function parse(string $rawBody, ?string $topicArn = null): SnsMessage
    {
        try {
            $fields = json_decode($rawBody, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new WebhookException('The webhook body is not JSON.', WebhookException::MALFORMED, $e);
        }

        if (! is_array($fields)) {
            throw new WebhookException('The webhook body is not an SNS message.', WebhookException::MALFORMED);
        }

        try {
            $sns = new Message($fields);
        } catch (InvalidArgumentException $e) {
            throw new WebhookException('The webhook body is not an SNS message: '.$e->getMessage(), WebhookException::MALFORMED, $e);
        }

        try {
            (new MessageValidator($this->certificate(...)))->validate($sns);
        } catch (InvalidSnsMessageException $e) {
            throw new WebhookException('The SNS signature does not verify: '.$e->getMessage(), WebhookException::SIGNATURE, $e);
        }

        /** @var array<string, mixed> $fields */
        $fields = $sns->toArray();
        $message = SnsMessage::fromFields($fields);

        if ($topicArn !== null && $topicArn !== '' && ! hash_equals($topicArn, $message->topicArn)) {
            throw new WebhookException('The message comes from another SNS topic.', WebhookException::TOPIC);
        }

        if (($topicArn === null || $topicArn === '') && ! $message->isSubscriptionConfirmation()) {
            throw new WebhookException('No topic has been confirmed yet; only a SubscriptionConfirmation is accepted.', WebhookException::TOPIC);
        }

        return $message;
    }

    /**
     * Opens the SubscribeURL of a SubscriptionConfirmation, which tells SNS
     * the address is really ours; no event comes before this. Only for a
     * SubscriptionConfirmation: an UnsubscribeConfirmation carries a
     * SubscribeURL too, and opening it would re-create a subscription Yengeç
     * does not know about (the old address would keep receiving data).
     *
     * @throws WebhookException CONFIRMATION
     */
    public function confirm(SnsMessage $message): void
    {
        if (! $message->isSubscriptionConfirmation()) {
            throw new WebhookException(sprintf('Only a SubscriptionConfirmation is confirmed, not a %s.', $message->type), WebhookException::CONFIRMATION);
        }

        $url = $message->subscribeUrl();

        if ($url === null || ! self::isSnsUrl($url)) {
            throw new WebhookException('The SubscribeURL is not an https SNS address.', WebhookException::CONFIRMATION);
        }

        try {
            $response = $this->http->send(new Request('GET', $url), ['http_errors' => false]);
        } catch (GuzzleException $e) {
            throw new WebhookException('SNS could not be reached to confirm the subscription: '.$e->getMessage(), WebhookException::CONFIRMATION, $e);
        }

        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 300) {
            throw new WebhookException(sprintf('SNS refused the subscription confirmation (HTTP %d).', $response->getStatusCode()), WebhookException::CONFIRMATION);
        }
    }

    public static function isSnsUrl(string $url): bool
    {
        $parts = parse_url($url);

        return is_array($parts)
            && ($parts['scheme'] ?? null) === 'https'
            && is_string($parts['host'] ?? null)
            && preg_match(self::SNS_HOST, $parts['host']) === 1
            && ! isset($parts['user'])
            && ! isset($parts['port']);
    }

    /**
     * Per-instance memo in front of the certificate fetcher.
     */
    private function certificate(string $url): string|false
    {
        return $this->certificates[$url] ??= ($this->certificate)($url);
    }

    private function fetchCertificate(string $url): string|false
    {
        try {
            $response = $this->http->send(new Request('GET', $url), ['http_errors' => false]);
        } catch (GuzzleException) {
            return false;
        }

        return $response->getStatusCode() === 200 ? (string) $response->getBody() : false;
    }
}
