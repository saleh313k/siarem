<?php
declare(strict_types=1);

namespace Core;

final class Paginator
{
    public readonly int $pages;
    public readonly int $page;

    public function __construct(public readonly int $total, public readonly int $perPage, int $page)
    {
        $this->pages = max(1, (int)ceil($total / max(1, $perPage)));
        $this->page  = min(max(1, $page), $this->pages);
    }

    public function offset(): int { return ($this->page - 1) * $this->perPage; }
    public function from(): int { return $this->total === 0 ? 0 : $this->offset() + 1; }
    public function to(): int { return min($this->total, $this->offset() + $this->perPage); }
}
