<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Data\AgreementRate;
use App\Data\AgreementReport;
use App\Data\AuditOutcome;

/**
 * The agreement rate of the audits (spec, section 8.9): overall, by level and by domain.
 */
final class AuditAgreementCalculator
{
    /**
     * @param  list<AuditOutcome>  $outcomes
     */
    public function calculate(array $outcomes): AgreementReport
    {
        return new AgreementReport(
            overall: $this->rate($outcomes),
            byLevel: $this->groupedRates($outcomes, fn (AuditOutcome $outcome): string => $outcome->level),
            byDomain: $this->groupedRates($outcomes, fn (AuditOutcome $outcome): string => $outcome->domain),
        );
    }

    /**
     * @param  list<AuditOutcome>  $outcomes
     * @param  callable(AuditOutcome): string  $groupOf
     * @return array<string, AgreementRate>
     */
    private function groupedRates(array $outcomes, callable $groupOf): array
    {
        $groups = [];

        foreach ($outcomes as $outcome) {
            $groups[$groupOf($outcome)][] = $outcome;
        }

        ksort($groups);

        return array_map($this->rate(...), $groups);
    }

    /**
     * @param  list<AuditOutcome>  $outcomes
     */
    private function rate(array $outcomes): AgreementRate
    {
        if ($outcomes === []) {
            return new AgreementRate(null, 0);
        }

        $agreed = count(array_filter($outcomes, fn (AuditOutcome $outcome): bool => $outcome->agreed));

        return new AgreementRate(round($agreed / count($outcomes), 3), count($outcomes));
    }
}
