<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Exceptions;

/**
 * HTTP 5xx - Yengeç failed; a GET is retried when retries are on.
 */
class ServerException extends ApiException {}
