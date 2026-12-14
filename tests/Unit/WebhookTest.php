<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use TCGunel\Yengec\Webhooks\SnsMessage;
use TCGunel\Yengec\Webhooks\WebhookEventType;
use TCGunel\Yengec\Webhooks\WebhookException;
use TCGunel\Yengec\Webhooks\WebhookReceiver;

const TOPIC = 'arn:aws:sns:eu-west-1:123456789012:production-companies-28311';
const CERT_URL = 'https://sns.eu-west-1.amazonaws.com/SimpleNotificationService-test.pem';

/**
 * A key pair and self-signed certificate standing in for SNS's.
 *
 * @return array{key: OpenSSLAsymmetricKey, pem: string}
 */
function snsKey(): array
{
    static $pair = null;

    if ($pair === null) {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $csr = openssl_csr_new(['commonName' => 'sns.amazonaws.com'], $key);
        openssl_x509_export(openssl_csr_sign($csr, null, $key, 1), $pem);
        $pair = ['key' => $key, 'pem' => $pem];
    }

    return $pair;
}

/**
 * An SNS body signed the way SNS signs it (SignatureVersion 1 = SHA1, 2 = SHA256).
 *
 * @param  array<string, string>  $overrides
 */
function snsBody(string $type, array $overrides = [], string $version = '1', ?array $tamper = null): string
{
    $fields = [
        'Type' => $type,
        'MessageId' => '22b8937e-9f1a-4e5c-9f0e-1c3d9f2b4a11',
        'TopicArn' => TOPIC,
        'Message' => $type === 'Notification'
            ? json_encode(['event' => 'order.updated', 'model' => 'order', 'id' => 21055, 'company_id' => 28311, 'data' => ['id' => 21055, 'e_invoice_status' => 'ready']])
            : 'You have chosen to subscribe to the topic.',
        'Timestamp' => '2026-10-05T09:12:44.000Z',
        'SignatureVersion' => $version,
        'SigningCertURL' => CERT_URL,
        'UnsubscribeURL' => 'https://sns.eu-west-1.amazonaws.com/?Action=Unsubscribe&SubscriptionArn=x',
    ];

    if ($type !== 'Notification') {
        $fields['SubscribeURL'] = 'https://sns.eu-west-1.amazonaws.com/?Action=ConfirmSubscription&TopicArn=x&Token=t';
        $fields['Token'] = 'confirm-token';
        unset($fields['UnsubscribeURL']);
    }

    $fields = [...$fields, ...$overrides];

    $keys = $type === 'Notification'
        ? ['Message', 'MessageId', 'Subject', 'Timestamp', 'TopicArn', 'Type']
        : ['Message', 'MessageId', 'SubscribeURL', 'Timestamp', 'Token', 'TopicArn', 'Type'];
    $string = '';
    foreach ($keys as $key) {
        if (isset($fields[$key])) {
            $string .= $key."\n".$fields[$key]."\n";
        }
    }

    openssl_sign($string, $signature, snsKey()['key'], $version === '1' ? OPENSSL_ALGO_SHA1 : OPENSSL_ALGO_SHA256);
    $fields['Signature'] = base64_encode($signature);

    return json_encode([...$fields, ...($tamper ?? [])]);
}

/**
 * @param  list<Response>  $responses
 */
function receiver(array $responses = [], array &$history = [], ?Closure $certificate = null): WebhookReceiver
{
    $stack = HandlerStack::create(new MockHandler($responses));
    $stack->push(Middleware::history($history));

    return new WebhookReceiver(new Client(['handler' => $stack]), $certificate ?? static fn (string $url): string => snsKey()['pem']);
}

it('reads a signed notification of the confirmed topic', function (string $version): void {
    $message = receiver()->parse(snsBody('Notification', version: $version), TOPIC);
    $event = $message->event();

    expect($message->isNotification())->toBeTrue()
        ->and($event->type())->toBe(WebhookEventType::OrderUpdated)
        ->and($event->id)->toBe(21055)
        ->and($event->companyId)->toBe(28311)
        ->and($event->data['e_invoice_status'])->toBe('ready')
        ->and($event->test)->toBeFalse()
        ->and($event->needsFetch())->toBeFalse()
        ->and($event->messageId)->toBe('22b8937e-9f1a-4e5c-9f0e-1c3d9f2b4a11')
        ->and($event->timestamp->format('Y-m-d H:i:s'))->toBe('2026-10-05 09:12:44');
})->with(['SHA1 (version 1)' => '1', 'SHA256 (version 2)' => '2']);

it('refuses a changed body', function (): void {
    receiver()->parse(snsBody('Notification', tamper: ['Message' => '{"event":"order.updated","id":1,"company_id":999}']), TOPIC);
})->throws(WebhookException::class, 'signature');

it('refuses a certificate that is not on an SNS host', function (): void {
    receiver()->parse(snsBody('Notification', ['SigningCertURL' => 'https://evil.example.com/SimpleNotificationService-x.pem']), TOPIC);
})->throws(WebhookException::class, 'signature');

it('refuses another topic, confirmations included, once one is stored', function (string $type): void {
    try {
        receiver()->parse(snsBody($type, ['TopicArn' => 'arn:aws:sns:eu-west-1:999:someone-else']), TOPIC);
        $this->fail('accepted');
    } catch (WebhookException $e) {
        expect($e->getCode())->toBe(WebhookException::TOPIC);
    }
})->with(['Notification', 'SubscriptionConfirmation', 'UnsubscribeConfirmation']);

it('accepts only a confirmation while no topic is stored', function (): void {
    expect(receiver()->parse(snsBody('SubscriptionConfirmation'))->isSubscriptionConfirmation())->toBeTrue();

    try {
        receiver()->parse(snsBody('Notification'));
        $this->fail('accepted');
    } catch (WebhookException $e) {
        expect($e->getCode())->toBe(WebhookException::TOPIC);
    }
});

it('says malformed for a body that is not an SNS message', function (string $body): void {
    try {
        receiver()->parse($body, TOPIC);
        $this->fail('accepted');
    } catch (WebhookException $e) {
        expect($e->getCode())->toBe(WebhookException::MALFORMED);
    }
})->with(['not json' => 'hello', 'not sns' => '{"event":"order.updated"}', 'a list' => '[]']);

it('confirms by opening the SubscribeURL', function (): void {
    $history = [];
    $receiver = receiver([new Response(200, [], '<ConfirmSubscriptionResponse/>')], $history);

    $receiver->confirm($receiver->parse(snsBody('SubscriptionConfirmation')));

    expect($history)->toHaveCount(1)
        ->and((string) $history[0]['request']->getUri())->toBe('https://sns.eu-west-1.amazonaws.com/?Action=ConfirmSubscription&TopicArn=x&Token=t');
});

it('never opens the SubscribeURL of an unsubscribe confirmation', function (): void {
    $history = [];
    $receiver = receiver([], $history);

    try {
        $receiver->confirm($receiver->parse(snsBody('UnsubscribeConfirmation'), TOPIC));
        $this->fail('confirmed');
    } catch (WebhookException $e) {
        expect($e->getCode())->toBe(WebhookException::CONFIRMATION)->and($history)->toBe([]);
    }
});

it('refuses a SubscribeURL off the SNS hosts', function (): void {
    $history = [];
    $receiver = receiver([], $history);
    $message = $receiver->parse(snsBody('SubscriptionConfirmation', ['SubscribeURL' => 'https://evil.example.com/?Token=t']));

    expect(fn () => $receiver->confirm($message))->toThrow(WebhookException::class)
        ->and($history)->toBe([]);
});

it('reports a refused confirmation', function (): void {
    $receiver = receiver([new Response(403)]);

    $receiver->confirm($receiver->parse(snsBody('SubscriptionConfirmation')));
})->throws(WebhookException::class, 'HTTP 403');

it('reads the test flag and a truncated body', function (): void {
    $test = SnsMessage::fromFields(['Type' => 'Notification', 'MessageId' => 'm', 'TopicArn' => TOPIC, 'Timestamp' => '2026-10-05T09:12:44Z',
        'Message' => '{"event":"product.updated","model":"product","id":8812,"company_id":28311,"data":{"quantity":37},"test":true}'])->event();
    $cut = SnsMessage::fromFields(['Type' => 'Notification', 'MessageId' => 'm', 'TopicArn' => TOPIC, 'Timestamp' => '2026-10-05T09:12:44Z',
        'Message' => '{"event":"order.updated","model":"order","id":21055,"company_id":28311,"truncated":true}'])->event();

    expect($test->test)->toBeTrue()
        ->and($test->type())->toBe(WebhookEventType::ProductUpdated)
        ->and($test->type()?->model())->toBe('product')
        ->and($cut->truncated)->toBeTrue()
        ->and($cut->needsFetch())->toBeTrue()
        ->and($cut->data)->toBeNull();
});

it('keeps an event it does not know', function (): void {
    $event = SnsMessage::fromFields(['Type' => 'Notification', 'MessageId' => 'm', 'TopicArn' => TOPIC, 'Timestamp' => '2026-10-05T09:12:44Z',
        'Message' => '{"event":"stock.moved","model":"product","id":1,"company_id":28311,"data":{}}'])->event();

    expect($event->type())->toBeNull()->and($event->event)->toBe('stock.moved');
});

it('masks the subscription links when logged', function (): void {
    $message = receiver()->parse(snsBody('Notification'), TOPIC);

    expect($message->loggable()['UnsubscribeURL'])->toBe('***')
        ->and($message->loggable()['TopicArn'])->toBe(TOPIC);
});

it('sends X-Timezone when a timezone is given', function (): void {
    $history = [];
    yengec([json(['data' => []])], $history, ['timezone' => 'Europe/London'])->ping();
    $none = [];
    yengec([json(['data' => []])], $none)->ping();

    expect($history[0]['request']->getHeaderLine('X-Timezone'))->toBe('Europe/London')
        ->and($none[0]['request']->hasHeader('X-Timezone'))->toBeFalse();
});
