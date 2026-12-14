<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Webhooks;

use TCGunel\Yengec\Exceptions\YengecException;

/**
 * A webhook request that must not be processed. Answer it with 403 (or 400
 * for a body that is not an SNS message at all); see the constants for why.
 */
class WebhookException extends YengecException
{
    /** The body is not JSON or not an SNS message. */
    public const MALFORMED = 1;

    /** The SNS signature does not verify, or the certificate is not AWS's. */
    public const SIGNATURE = 2;

    /** The message comes from a topic other than the one confirmed first. */
    public const TOPIC = 3;

    /** A confirmation could not be completed (wrong type, bad SubscribeURL, no answer). */
    public const CONFIRMATION = 4;

    /** The Message field is not a Yengeç event. */
    public const EVENT = 5;
}
