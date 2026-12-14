<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Exceptions;

/**
 * HTTP 401 - the token is missing, wrong or expired.
 */
class AuthenticationException extends ApiException {}
