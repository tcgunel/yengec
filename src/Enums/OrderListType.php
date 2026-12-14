<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Enums;

/**
 * The `type` filter and field of listed orders.
 */
enum OrderListType: string
{
    case Sale = 'sale';
    case Return = 'return';
    case Cancel = 'cancel';
}
