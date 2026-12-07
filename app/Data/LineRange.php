<?php

declare(strict_types=1);

namespace App\Data;

final readonly class LineRange
{
    public int $start;

    public int $end;

    public function __construct(int $start, int $end)
    {
        $this->start = min($start, $end);
        $this->end = max($start, $end);
    }

    public function label(): string
    {
        return $this->start === $this->end ? (string) $this->start : "{$this->start}-{$this->end}";
    }
}
