<?php

declare(strict_types=1);

namespace TCGunel\Yengec;

use Closure;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\ClientInterface;
use SensitiveParameter;
use TCGunel\Yengec\Exceptions\YengecException;
use TCGunel\Yengec\Http\Transport;
use TCGunel\Yengec\Resources\Customers;
use TCGunel\Yengec\Resources\Orders;
use TCGunel\Yengec\Resources\ProductCategories;
use TCGunel\Yengec\Resources\Products;
use TCGunel\Yengec\Resources\Reports;
use TCGunel\Yengec\Resources\Tags;
use TCGunel\Yengec\Resources\Warehouses;

/**
 * Client for the Yengeç Developer API v2 (https://api.yengec.co).
 *
 *     $yengec = new Yengec(companyId: 28311, token: $accessToken);
 *     $order  = $yengec->orders()->create([...]);
 *
 * One client is one company: every call goes to /v2.0/company/{companyId}/…
 * with the API App's Bearer token. Pass a closure as $token to hand out a
 * fresh one per request.
 *
 * Limits depend on the company's API package: 90 (api / default), 180
 * (api-growth) or 360 (api-business) requests per sliding minute, then 429
 * with Retry-After. Creating products and sales also counts against a monthly
 * quota (1000 / 5000 / 10000, reset on the 1st); a full quota answers 403.
 * Updates and stock movements are not counted.
 */
final class Yengec
{
    public const BASE_URL = 'https://api.yengec.co';

    private Transport $transport;

    /** @var array<class-string, object> */
    private array $resources = [];

    /**
     * @param  string|Closure(): string  $token  the API App access token
     * @param  array{base_url?: string, timeout?: float, connect_timeout?: float, retries?: int, user_agent?: string, timezone?: string, sleep?: Closure(int): void, logger?: Closure(string, string, int, float): void}  $options
     */
    public function __construct(
        public readonly int|string $companyId,
        #[SensitiveParameter] string|Closure $token,
        ?ClientInterface $http = null,
        array $options = [],
    ) {
        if ((string) $companyId === '') {
            throw new YengecException('A Yengeç company id is required.');
        }

        if ($token === '') {
            throw new YengecException('A Yengeç access token is required.');
        }

        $tokenFn = $token instanceof Closure ? $token : static fn (): string => $token;

        $this->transport = new Transport(
            $http ?? new Guzzle([
                'timeout' => $options['timeout'] ?? 30.0,
                'connect_timeout' => $options['connect_timeout'] ?? 10.0,
            ]),
            $tokenFn,
            $options['base_url'] ?? self::BASE_URL,
            $options['retries'] ?? 2,
            $options['sleep'] ?? null,
            $options['logger'] ?? null,
            $options['user_agent'] ?? 'tcgunel-yengec-php',
            $options['timezone'] ?? null,
        );
    }

    public function products(): Products
    {
        return $this->resource(Products::class);
    }

    public function orders(): Orders
    {
        return $this->resource(Orders::class);
    }

    public function customers(): Customers
    {
        return $this->resource(Customers::class);
    }

    public function reports(): Reports
    {
        return $this->resource(Reports::class);
    }

    public function tags(): Tags
    {
        return $this->resource(Tags::class);
    }

    public function warehouses(): Warehouses
    {
        return $this->resource(Warehouses::class);
    }

    public function productCategories(): ProductCategories
    {
        return $this->resource(ProductCategories::class);
    }

    /**
     * A raw call for an endpoint this client does not wrap yet; $path is
     * relative to the company (`orders/123`) unless it starts with `/`.
     *
     * @param  array<string, mixed>  $query
     * @param  array<mixed>|null  $body
     * @return array<mixed>|null
     */
    public function request(string $method, string $path, array $query = [], ?array $body = null): ?array
    {
        if (! str_starts_with($path, '/')) {
            $path = sprintf('/v2.0/company/%s/%s', rawurlencode((string) $this->companyId), $path);
        }

        return $this->transport->send($method, $path, $query, $body);
    }

    /**
     * Whether the token and company answer: one cheap read (one order,
     * scope order:read). Throws the API's exception otherwise, so the caller
     * can tell a wrong token (401) from a missing scope (403).
     */
    public function ping(): bool
    {
        $this->transport->send('GET', sprintf('/v2.0/company/%s/orders', rawurlencode((string) $this->companyId)), ['limit' => 1]);

        return true;
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $class
     * @return T
     */
    private function resource(string $class): object
    {
        /** @var T */
        return $this->resources[$class] ??= new $class($this->transport, $this->companyId);
    }
}
