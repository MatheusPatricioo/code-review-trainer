<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\Severity;
use PHPUnit\Framework\TestCase;

class SeverityTest extends TestCase
{
    public function test_a_blocker_is_relevant(): void
    {
        $this->assertTrue(Severity::Blocker->isRelevant());
    }

    public function test_a_major_issue_is_relevant(): void
    {
        $this->assertTrue(Severity::Major->isRelevant());
    }

    public function test_a_minor_issue_is_not_relevant(): void
    {
        $this->assertFalse(Severity::Minor->isRelevant());
    }

    public function test_a_nit_is_not_relevant(): void
    {
        $this->assertFalse(Severity::Nit->isRelevant());
    }
}
