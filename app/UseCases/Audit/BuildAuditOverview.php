<?php

declare(strict_types=1);

namespace App\UseCases\Audit;

use App\Data\AuditOverview;
use App\Enums\AuditKind;
use App\Repositories\EvaluationAuditRepository;
use App\Services\Audit\AuditAgreementCalculator;

final class BuildAuditOverview
{
    private const int DISAGREEMENTS_SHOWN = 50;

    public function __construct(
        private readonly EvaluationAuditRepository $audits,
        private readonly AuditAgreementCalculator $calculator,
    ) {}

    public function execute(): AuditOverview
    {
        return new AuditOverview(
            reviewAgreement: $this->calculator->calculate($this->audits->outcomes(AuditKind::Review)),
            answerKeyAgreement: $this->calculator->calculate($this->audits->outcomes(AuditKind::AnswerKey)),
            realBugAgreement: $this->calculator->calculate($this->audits->outcomes(AuditKind::AnswerKey, onlyRealBugs: true)),
            disagreements: $this->audits->disagreements(self::DISAGREEMENTS_SHOWN),
            minAgreement: (float) config('audit.min_agreement'),
        );
    }
}
