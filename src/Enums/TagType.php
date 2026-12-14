<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Enums;

/**
 * What a tag labels.
 */
enum TagType: string
{
    case Order = 'order';
    case Customer = 'customer';
    case Product = 'product';
}
