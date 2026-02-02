<?php

declare(strict_types=1);

namespace App;

final class Pagination
{
    public int $page;
    public int $perPage;

    private function __construct(int $page, int $perPage)
    {
        $this->page = $page;
        $this->perPage = $perPage;
    }

    public static function fromQuery(mixed $page, mixed $perPage, int $maxPerPage = 100): self
    {
        $pageValue = max(1, (int) $page);
        $perValue = (int) $perPage;
        if ($perValue <= 0) {
            $perValue = 20;
        }

        $perValue = min($perValue, $maxPerPage);

        return new self($pageValue, $perValue);
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }
}
