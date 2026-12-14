<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Enums;

/**
 * An order's e-invoice state (`e_invoice_status`). New sales are created `Waiting`; Yengeç moves them to `RequestSent` and `Ready` as the invoice is issued.
 */
enum EInvoiceStatus: string
{
    case Waiting = 'waiting';
    case RequestSent = 'request_sent';
    case Ready = 'ready';
    case Canceled = 'canceled';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
}
