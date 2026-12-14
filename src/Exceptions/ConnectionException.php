<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Exceptions;

/**
 * The request got no HTTP answer (DNS, TLS, timeout). The call may or may not
 * have reached Yengeç: check before repeating a write.
 */
class ConnectionException extends YengecException {}
