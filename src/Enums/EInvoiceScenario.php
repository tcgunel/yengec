<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Enums;

/**
 * Only meaningful for buyers registered for e-Fatura: `Basic` (temel) or `Commercial` (ticari, accept/reject flow).
 */
enum EInvoiceScenario: string
{
    case Basic = 'basic';
    case Commercial = 'commercial';
}
