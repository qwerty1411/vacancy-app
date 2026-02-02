<?php

declare(strict_types=1);

use App\Pagination;
use PHPUnit\Framework\TestCase;

final class PaginationTest extends TestCase
{
    public function testDefaultsAreApplied(): void
    {
        $pagination = Pagination::fromQuery(null, null);
        $this->assertSame(1, $pagination->page);
        $this->assertSame(20, $pagination->perPage);
    }

    public function testMaxPerPageIsRespected(): void
    {
        $pagination = Pagination::fromQuery(2, 1000, 50);
        $this->assertSame(2, $pagination->page);
        $this->assertSame(50, $pagination->perPage);
    }
}
