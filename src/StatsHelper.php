<?php

declare(strict_types=1);

namespace App;

use InvalidArgumentException;

final class StatsHelper
{
    public static function resolve(string $group): array
    {
        $group = strtolower(trim($group));

        $map = [
            'day' => "DATE(create_date)",
            'month' => "DATE_FORMAT(create_date, '%Y-%m')",
            'year' => "DATE_FORMAT(create_date, '%Y')",
        ];

        if (!isset($map[$group])) {
            throw new InvalidArgumentException('group must be one of: day, month, year');
        }

        return [
            'group' => $group,
            'expression' => $map[$group],
        ];
    }
}
