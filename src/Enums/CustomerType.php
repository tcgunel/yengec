<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Enums;

/**
 * A customer's `type`: a person or a company.
 */
enum CustomerType: string
{
    case Customer = 'Customer';
    case Company = 'Company';
}
