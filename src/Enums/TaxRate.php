<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Enums;

/**
 * The VAT rates (%) a product accepts.
 */
enum TaxRate: int
{
    case Zero = 0;
    case One = 1;
    case Ten = 10;
    case Twenty = 20;
}
