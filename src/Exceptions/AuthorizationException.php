<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Exceptions;

/**
 * HTTP 403 - the API App lacks the endpoint's scope (e.g. `order:create`) or the company.
 */
class AuthorizationException extends ApiException {}
