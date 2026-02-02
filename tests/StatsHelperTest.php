<?php

declare(strict_types=1);

use App\StatsHelper;
use PHPUnit\Framework\TestCase;

final class StatsHelperTest extends TestCase
{
    public function testResolvesGroupExpressions(): void
    {
        $day = StatsHelper::resolve('day');
        $this->assertSame('day', $day['group']);
        $this->assertStringContainsString('DATE', $day['expression']);

        $month = StatsHelper::resolve('month');
        $this->assertSame('month', $month['group']);
        $this->assertStringContainsString('%Y-%m', $month['expression']);

        $year = StatsHelper::resolve('year');
        $this->assertSame('year', $year['group']);
        $this->assertStringContainsString('%Y', $year['expression']);
    }
}
