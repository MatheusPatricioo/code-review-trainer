<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\ExamPart;
use PHPUnit\Framework\TestCase;

class ExamPartTest extends TestCase
{
    public function test_the_core_is_called_nucleo(): void
    {
        $this->assertSame('Núcleo', ExamPart::Core->label());
    }

    public function test_the_adaptive_part_is_called_adaptativa(): void
    {
        $this->assertSame('Adaptativa', ExamPart::Adaptive->label());
    }
}
