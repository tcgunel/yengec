<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Exceptions;

/**
 * HTTP 422 (and 400) - Yengeç refused the payload; see errors().
 */
class ValidationException extends ApiException {}
