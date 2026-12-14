<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Exceptions;

/**
 * HTTP 403 - the token may not call this endpoint (it is not in the API App's
 * allowed list, or the key lacks the scope, e.g. `integration:update`), or
 * the company's monthly create quota is used up (product and sale creates:
 * 1000 / 5000 / 10000 by API package, reset on the 1st of the month). The
 * API's body is the only way to tell them apart.
 */
class AuthorizationException extends ApiException {}
