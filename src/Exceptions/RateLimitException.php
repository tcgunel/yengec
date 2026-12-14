<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Exceptions;

/**
 * HTTP 429 - too many requests. retryAfter() is the Retry-After header in
 * seconds, when Yengeç sent one.
 */
class RateLimitException extends ApiException
{
    public function retryAfter(): ?int
    {
        $header = $this->response?->getHeaderLine('Retry-After') ?? '';

        return ctype_digit($header) ? (int) $header : null;
    }
}
