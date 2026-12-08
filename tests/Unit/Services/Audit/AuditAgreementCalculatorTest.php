<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Audit;

use App\Data\AgreementRate;
use App\Data\AuditOutcome;
use App\Services\Audit\AuditAgreementCalculator;
use Tests\TestCase;

class AuditAgreementCalculatorTest extends TestCase
{
    private AuditAgreementCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new AuditAgreementCalculator;
    }

    public function test_there_is_no_agreement_without_audits(): void
    {
        $report = $this->calculator->calculate([]);

        $this->assertSame([null, 0, [], []], [$report->overall->rate, $report->overall->count, $report->byLevel, $report->byDomain]);
    }

    public function test_the_overall_agreement_is_the_share_of_audits_that_agreed(): void
    {
        $report = $this->calculator->calculate([
            new AuditOutcome('dev_1', 'database', agreed: true),
            new AuditOutcome('dev_1', 'database', agreed: true),
            new AuditOutcome('dev_1', 'database', agreed: true),
            new AuditOutcome('dev_1', 'database', agreed: false),
        ]);

        $this->assertEquals(new AgreementRate(0.75, 4), $report->overall);
    }

    public function test_the_agreement_is_grouped_by_level(): void
    {
        $report = $this->calculator->calculate([
            new AuditOutcome('dev_2', 'database', agreed: false),
            new AuditOutcome('dev_1', 'database', agreed: true),
            new AuditOutcome('dev_1', 'security', agreed: false),
        ]);

        $this->assertEquals(['dev_1' => new AgreementRate(0.5, 2), 'dev_2' => new AgreementRate(0.0, 1)], $report->byLevel);
    }

    public function test_the_agreement_is_grouped_by_domain(): void
    {
        $report = $this->calculator->calculate([
            new AuditOutcome('dev_1', 'security', agreed: true),
            new AuditOutcome('dev_1', 'database', agreed: true),
            new AuditOutcome('dev_2', 'database', agreed: false),
        ]);

        $this->assertEquals(['database' => new AgreementRate(0.5, 2), 'security' => new AgreementRate(1.0, 1)], $report->byDomain);
    }

    public function test_the_rate_is_rounded_to_three_decimals(): void
    {
        $report = $this->calculator->calculate([
            new AuditOutcome('dev_1', 'database', agreed: true),
            new AuditOutcome('dev_1', 'database', agreed: true),
            new AuditOutcome('dev_1', 'database', agreed: false),
        ]);

        $this->assertSame(0.667, $report->overall->rate);
    }

    public function test_the_agreement_is_below_a_threshold(): void
    {
        $report = $this->calculator->calculate([new AuditOutcome('dev_1', 'database', agreed: false)]);

        $this->assertTrue($report->isBelow(0.85));
    }

    public function test_the_agreement_at_the_threshold_is_not_below_it(): void
    {
        $report = $this->calculator->calculate([new AuditOutcome('dev_1', 'database', agreed: true)]);

        $this->assertFalse($report->isBelow(1.0));
    }

    public function test_no_audit_is_never_below_a_threshold(): void
    {
        $this->assertFalse($this->calculator->calculate([])->isBelow(0.85));
    }
}
