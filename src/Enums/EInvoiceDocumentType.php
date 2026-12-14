<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Enums;

/**
 * Set by Yengeç's accounting provider from the buyer's tax number; never sent by the caller.
 */
enum EInvoiceDocumentType: string
{
    case EInvoice = 'e-invoice';
    case EArchive = 'e-archive';
}
