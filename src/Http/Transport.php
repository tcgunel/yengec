<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Http;

use BackedEnum;
use Closure;
use DateTimeInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Request;
use JsonException;
use Psr\Http\Message\ResponseInterface;
use SensitiveParameter;
use TCGunel\Yengec\Exceptions\ApiException;
use TCGunel\Yengec\Exceptions\AuthenticationException;
use TCGunel\Yengec\Exceptions\AuthorizationException;
use TCGunel\Yengec\Exceptions\ConnectionException;
use TCGunel\Yengec\Exceptions\NotFoundException;
use TCGunel\Yengec\Exceptions\RateLimitException;
use TCGunel\Yengec\Exceptions\ServerException;
use TCGunel\Yengec\Exceptions\ValidationException;
use TCGunel\Yengec\Exceptions\YengecException;

/**
 * Sends one API call and turns the answer into decoded JSON or an exception.
 *
 * - Every call carries `Authorization: Bearer <token>`; the token is read
 *   per call, so a closure can hand out a refreshed one.
 * - Query values: null is left out, booleans are sent as 1/0 (what a
 *   Laravel `boolean` rule accepts), dates as Y-m-d, enums as their value,
 *   lists as PHP-style `key[]`.
 * - JSON bodies: enums become their value, dates ISO 8601.
 * - With a timezone, `X-Timezone` asks Yengeç to read and return dates in
 *   it instead of Europe/Istanbul.
 * - Only reads (GET) are retried, on a connection error, 429 or 502/503/504,
 *   honouring Retry-After (capped at 30 s). Writes are never repeated: a
 *   retried POST could create a second order.
 *
 * @internal
 */
final class Transport
{
    /** @var Closure(): string */
    private Closure $token;

    /** @var Closure(int): void */
    private Closure $sleep;

    /** @var (Closure(string, string, int, float): void)|null */
    private ?Closure $logger;

    /**
     * @param  Closure(): string  $token
     * @param  (Closure(int): void)|null  $sleep  milliseconds; replaced in tests
     * @param  (Closure(string, string, int, float): void)|null  $logger  method, path, status (0 = no answer), seconds
     */
    public function __construct(
        private readonly ClientInterface $http,
        #[SensitiveParameter] Closure $token,
        private readonly string $baseUrl,
        private readonly int $retries = 2,
        ?Closure $sleep = null,
        ?Closure $logger = null,
        private readonly string $userAgent = 'tcgunel-yengec-php',
        private readonly ?string $timezone = null,
    ) {
        $this->token = $token;
        $this->sleep = $sleep ?? static function (int $ms): void {
            usleep($ms * 1000);
        };
        $this->logger = $logger;
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<mixed>|null  $body
     * @return array<mixed>|null decoded JSON; null for an empty answer (204)
     */
    public function send(string $method, string $path, array $query = [], ?array $body = null): ?array
    {
        $method = strtoupper($method);
        $attempt = 0;

        while (true) {
            try {
                return $this->once($method, $path, $query, $body);
            } catch (ConnectionException|RateLimitException|ServerException $e) {
                if ($method !== 'GET' || $attempt >= $this->retries || ! $this->retryable($e)) {
                    throw $e;
                }

                ($this->sleep)($this->delay($e, $attempt));
                $attempt++;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<mixed>|null  $body
     * @return array<mixed>|null
     */
    private function once(string $method, string $path, array $query, ?array $body): ?array
    {
        $uri = rtrim($this->baseUrl, '/').'/'.ltrim($path, '/');
        $queryString = self::query($query);

        if ($queryString !== '') {
            $uri .= '?'.$queryString;
        }

        $headers = [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer '.($this->token)(),
            'User-Agent' => $this->userAgent,
        ];

        if ($this->timezone !== null && $this->timezone !== '') {
            $headers['X-Timezone'] = $this->timezone;
        }

        $payload = null;

        if ($body !== null) {
            $headers['Content-Type'] = 'application/json';

            try {
                $payload = json_encode(self::normalize($body), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
            } catch (JsonException $e) {
                throw new YengecException('The request body cannot be encoded as JSON: '.$e->getMessage(), 0, $e);
            }
        }

        $started = microtime(true);

        try {
            $response = $this->http->send(new Request($method, $uri, $headers, $payload), ['http_errors' => false]);
        } catch (GuzzleException $e) {
            $this->log($method, $path, 0, $started);

            throw new ConnectionException(sprintf('Yengeç could not be reached (%s %s): %s', $method, $path, $e->getMessage()), 0, $e);
        }

        $this->log($method, $path, $response->getStatusCode(), $started);

        return $this->read($response, $method, $path);
    }

    /**
     * @return array<mixed>|null
     */
    private function read(ResponseInterface $response, string $method, string $path): ?array
    {
        $status = $response->getStatusCode();
        $raw = (string) $response->getBody();
        $json = null;

        if (trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            $json = is_array($decoded) ? $decoded : null;
        }

        if ($status >= 200 && $status < 300) {
            if ($json === null && trim($raw) !== '') {
                throw new ApiException(sprintf('Yengeç answered %s %s with a body that is not JSON.', $method, $path), $status, null, $raw, $response, $method, $path);
            }

            return $json;
        }

        $message = sprintf('Yengeç answered %s %s with HTTP %d: %s', $method, $path, $status, self::message($json, $raw));

        $class = match (true) {
            $status === 401 => AuthenticationException::class,
            $status === 403 => AuthorizationException::class,
            $status === 404 => NotFoundException::class,
            $status === 400, $status === 422 => ValidationException::class,
            $status === 429 => RateLimitException::class,
            $status >= 500 => ServerException::class,
            default => ApiException::class,
        };

        throw new $class($message, $status, $json, $raw, $response, $method, $path);
    }

    /**
     * @param  array<mixed>|null  $json
     */
    private static function message(?array $json, string $raw): string
    {
        foreach (['message', 'error', 'detail', 'title'] as $key) {
            if (isset($json[$key]) && is_string($json[$key]) && $json[$key] !== '') {
                return $json[$key];
            }
        }

        if (isset($json['error']['message']) && is_string($json['error']['message'])) {
            return $json['error']['message'];
        }

        $text = trim(strip_tags($raw));

        return $text === '' ? 'no message' : mb_substr($text, 0, 300);
    }

    private function retryable(YengecException $e): bool
    {
        if ($e instanceof ConnectionException || $e instanceof RateLimitException) {
            return true;
        }

        return $e instanceof ServerException && in_array($e->status, [502, 503, 504], true);
    }

    private function delay(YengecException $e, int $attempt): int
    {
        if ($e instanceof RateLimitException && ($after = $e->retryAfter()) !== null) {
            return min($after, 30) * 1000;
        }

        return (int) (250 * (2 ** $attempt));
    }

    private function log(string $method, string $path, int $status, float $started): void
    {
        if ($this->logger !== null) {
            ($this->logger)($method, $path, $status, microtime(true) - $started);
        }
    }

    /**
     * @param  array<string, mixed>  $query
     */
    public static function query(array $query): string
    {
        $pairs = [];

        foreach ($query as $key => $value) {
            if ($value === null) {
                continue;
            }

            if (is_array($value)) {
                foreach ($value as $item) {
                    if ($item !== null) {
                        $pairs[] = rawurlencode($key.'[]').'='.rawurlencode(self::scalar($item));
                    }
                }

                continue;
            }

            $pairs[] = rawurlencode((string) $key).'='.rawurlencode(self::scalar($value));
        }

        return implode('&', $pairs);
    }

    private static function scalar(mixed $value): string
    {
        return match (true) {
            is_bool($value) => $value ? '1' : '0',
            $value instanceof BackedEnum => (string) $value->value,
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            is_scalar($value) => (string) $value,
            default => throw new YengecException('A query value must be scalar, an enum or a date; got '.get_debug_type($value).'.'),
        };
    }

    private static function normalize(mixed $value): mixed
    {
        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format(DateTimeInterface::ATOM);
        }

        if (is_array($value)) {
            return array_map(self::normalize(...), $value);
        }

        return $value;
    }
}
