<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\EvaluationAudit;

/**
 * The audit page (spec, section 8.9): agreement of the review audits (validator and human), of the answer key audits,
 * and the divergences to read.
 */
final readonly class AuditOverview
{
    /**
     * @param  list<EvaluationAudit>  $disagreements
     */
    public function __construct(
        public AgreementReport $reviewAgreement,
        public AgreementReport $answerKeyAgreement,
        // Answer keys of real bug pull requests, checked against the original fix (spec 8.9).
        public AgreementReport $realBugAgreement,
        public array $disagreements,
        public float $minAgreement,
    ) {}

    public function needsPromptAdjustment(): bool
    {
        return $this->reviewAgreement->isBelow($this->minAgreement);
    }
}
