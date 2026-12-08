<?php

declare(strict_types=1);

namespace App\UseCases\Audit;

use App\Data\HumanAuditImport;
use App\Data\ReviewAssessment;
use App\Enums\ReviewStatus;
use App\Models\EvaluationAudit;
use App\Models\Review;
use App\Repositories\EvaluationAuditRepository;
use App\Services\Audit\HumanAuditParser;
use App\Services\Audit\ReviewAuditComparator;

/**
 * Imports the grades of a human auditor (spec, section 8.9): each one becomes an audit with auditor "human",
 * compared in PHP with the original score, and enters the same agreement rate.
 */
final class ImportHumanAudits
{
    public function __construct(
        private readonly HumanAuditParser $parser,
        private readonly ReviewAuditComparator $comparator,
        private readonly EvaluationAuditRepository $audits,
    ) {}

    /**
     * @return int how many grades were imported
     */
    public function execute(string $markdown): int
    {
        $import = $this->parser->parse($markdown);

        return $this->importGrades($import);
    }

    private function importGrades(HumanAuditImport $import): int
    {
        $imported = 0;

        foreach ($import->grades as $grade) {
            $review = Review::query()
                ->where('status', ReviewStatus::Evaluated)
                ->whereNotNull('final_score')
                ->find($grade->reviewId);

            if ($review === null) {
                continue;
            }

            $comparison = $this->comparator->compare(new ReviewAssessment((float) $review->final_score), new ReviewAssessment($grade->score));
            $this->audits->createForReview($review, EvaluationAudit::HUMAN_AUDITOR, $grade->score, $comparison, null);
            $imported++;
        }

        return $imported;
    }
}
