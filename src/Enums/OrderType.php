<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Enums;

/**
 * The `type` of an order being created. `Sale` and `Refund` count as income, `Purchase` and `SaleRefund` as expense.
 */
enum OrderType: string
{
    case Sale = 'sale';
    case Purchase = 'purchase';
    case SaleRefund = 'sale-refund';
    case Refund = 'refund';
}
