<?php

declare(strict_types=1);

namespace App\Http\Presenters\Audit;

use App\Data\AgreementRate;
use App\Data\AgreementReport;
use App\Data\AuditOverview;
use App\Enums\Level;
use App\Models\EvaluationAudit;

/**
 * The props of the audit page (spec, section 8.9): the agreement of the reviews and of the answer keys, the divergences
 * and the human calibration.
 */
final class AuditPagePresenter
{
    private const array DIVERGENCE_LABELS = [
        'decision' => 'Decisão',
        'score' => 'Nota',
        'issues_found' => 'Problemas achados',
        'false_positives' => 'Falsos positivos (índice do comentário)',
        'verdict' => 'Veredito correto?',
        'issue_not_confirmed' => 'Problema do gabarito não confirmado',
        'unlisted_problem' => 'Problema fora do gabarito',
        'original_bug_mismatch' => 'Gabarito diferente do bug real original',
    ];

    /**
     * @return array<string, mixed>
     */
    public function present(AuditOverview $overview): array
    {
        return [
            'needsPromptAdjustment' => $overview->needsPromptAdjustment(),
            'minAgreement' => $this->percent($overview->minAgreement),
            'scoreTolerance' => (string) config('audit.score_tolerance'),
            'reviewAgreement' => $this->agreement($overview->reviewAgreement),
            'answerKeyAgreement' => $this->agreement($overview->answerKeyAgreement),
            'realBugAgreement' => $this->agreement($overview->realBugAgreement),
            'disagreements' => array_map($this->disagreement(...), $overview->disagreements),
            'urls' => ['export' => route('audits.export'), 'import' => route('audits.import')],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function agreement(AgreementReport $report): array
    {
        return [
            'overall' => $this->rate($report->overall),
            'byLevel' => array_map($this->rate(...), $report->byLevel),
            'levelLabels' => array_map(fn (string $level): string => Level::tryFrom($level)?->label() ?? $level, array_combine(array_keys($report->byLevel), array_keys($report->byLevel))),
            'byDomain' => array_map($this->rate(...), $report->byDomain),
        ];
    }

    /**
     * @return array{rate: string, count: int}
     */
    private function rate(AgreementRate $rate): array
    {
        return ['rate' => $this->percent($rate->rate), 'count' => $rate->count];
    }

    /**
     * @return array<string, mixed>
     */
    private function disagreement(EvaluationAudit $audit): array
    {
        return [
            'id' => $audit->id,
            'kind' => $audit->kind->value === 'review' ? 'Review' : 'Gabarito',
            'reviewUrl' => $audit->review_id === null ? null : route('reviews.show', $audit->review_id),
            'reviewId' => $audit->review_id,
            'pullRequest' => "PR {$audit->pull_request_id}: {$audit->pullRequest->title}",
            'level' => $audit->pullRequest->level->label(),
            'domain' => $audit->pullRequest->domain,
            'auditor' => $audit->auditor,
            'date' => $audit->created_at->format('d/m/Y'),
            'divergences' => array_map(fn (array $divergence): array => [
                'what' => self::DIVERGENCE_LABELS[$divergence['type']] ?? $divergence['type'],
                'original' => $this->value($divergence['original'] ?? null),
                'audit' => $this->value($divergence['audit'] ?? null),
            ], $audit->divergences ?? []),
            'notes' => $audit->notes,
        ];
    }

    private function value(mixed $value): string
    {
        return is_array($value) || is_bool($value) ? (string) json_encode($value, JSON_UNESCAPED_UNICODE) : (string) ($value ?? '—');
    }

    private function percent(?float $rate): string
    {
        return $rate === null ? '—' : round($rate * 100).'%';
    }
}
