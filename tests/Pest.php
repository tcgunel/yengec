<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use TCGunel\Yengec\Yengec;

require_once __DIR__.'/Operations.php';

/**
 * A client whose HTTP calls are answered by $responses and recorded in $history.
 *
 * @param  list<Response|Throwable>  $responses
 * @param  array<int, array{request: RequestInterface}>  $history
 */
function yengec(array $responses, array &$history = [], array $options = []): Yengec
{
    $stack = HandlerStack::create(new MockHandler($responses));
    $stack->push(Middleware::history($history));

    return new Yengec(28311, 'test-token', new Client(['handler' => $stack]), ['sleep' => static function (int $ms): void {}, ...$options]);
}

function json(mixed $body, int $status = 200, array $headers = []): Response
{
    return new Response($status, ['Content-Type' => 'application/json', ...$headers], json_encode($body, JSON_THROW_ON_ERROR));
}

/**
 * @return array<string, mixed>
 */
function body(RequestInterface $request): array
{
    return json_decode((string) $request->getBody(), true) ?? [];
}

/**
 * @return array<string, string|array<string>>
 */
function query(RequestInterface $request): array
{
    parse_str($request->getUri()->getQuery(), $out);

    return $out;
}
