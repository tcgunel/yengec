<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Exceptions;

/**
 * HTTP 401 - the token is missing, unknown or expired, or the company id in
 * the path is not the company the token belongs to.
 */
class AuthenticationException extends ApiException {}
