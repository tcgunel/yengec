<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Exceptions;

use Psr\Http\Message\ResponseInterface;
use Throwable;

/**
 * Yengeç answered with an HTTP error. The subclass names the status family;
 * the decoded body (when it was JSON) and the raw body are kept.
 */
class ApiException extends YengecException
{
    /**
     * @param  array<mixed>|null  $body  the decoded JSON body, when there was one
     */
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly ?array $body = null,
        public readonly string $rawBody = '',
        public readonly ?ResponseInterface $response = null,
        public readonly string $method = '',
        public readonly string $path = '',
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $previous);
    }

    /**
     * The field errors of a validation answer (`errors`), keyed by field.
     *
     * @return array<string, list<string>>
     */
    public function errors(): array
    {
        $errors = $this->body['errors'] ?? null;

        if (! is_array($errors)) {
            return [];
        }

        $out = [];

        foreach ($errors as $field => $messages) {
            $out[(string) $field] = array_values(array_map('strval', array_filter((array) $messages, 'is_scalar')));
        }

        return $out;
    }
}
