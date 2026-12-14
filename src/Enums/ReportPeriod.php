<?php

declare(strict_types=1);

namespace TCGunel\Yengec\Enums;

/**
 * The bucket size of a report.
 */
enum ReportPeriod: string
{
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';
    case Year = 'year';
}
