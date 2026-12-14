<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Enums;

/**
 * A product's `type`.
 */
enum ProductType: string
{
    case Main = 'main';
    case Basic = 'basic';
    case Variant = 'variant';
    case Expense = 'expense';
}
