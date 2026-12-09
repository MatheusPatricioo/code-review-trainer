<?php

declare(strict_types=1);

namespace App\Http\Presenters\Levels;

use App\Enums\LevelChangeReason;
use App\Models\LevelChange;
use App\Models\MistakeSummary;

/**
 * The props of a level change page. Promotion: what I mastered. Demotion: the reason, the topics to reinforce, the
 * consolidated summary and what it takes to go back. Placement: where the training starts.
 */
final class LevelChangePresenter
{
    /**
     * @return array<string, mixed>
     */
    public function present(LevelChange $change, ?MistakeSummary $consolidatedSummary): array
    {
        $summary = $change->summary;

        return [
            'kind' => $change->reason->value,
            'from' => $change->from_level->label(),
            'to' => $change->to_level->label(),
            'date' => $change->created_at->format('d/m/Y'),
            'dashboardUrl' => route('dashboard'),
            'promotion' => $change->reason === LevelChangeReason::Promotion ? $this->promotion($summary) : null,
            'demotion' => $change->reason === LevelChangeReason::Demotion ? $this->demotion($change, $consolidatedSummary) : null,
            'placement' => $change->reason === LevelChangeReason::Placement ? [
                'skipped' => (bool) ($summary['skipped'] ?? false),
                'startingDifficulty' => isset($summary['starting_difficulty']) ? (int) $summary['starting_difficulty'] : null,
                'strengths' => $summary['strengths'] ?? [],
                'weaknesses' => $summary['weaknesses'] ?? [],
            ] : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return array{reviewCount: int, masteredTopics: list<string>, domains: list<array{domain: string, reviewCount: int, averageScore: string}>}
     */
    private function promotion(array $summary): array
    {
        return [
            'reviewCount' => (int) ($summary['review_count'] ?? 0),
            'masteredTopics' => array_map($this->topicName(...), $summary['mastered_topics'] ?? []),
            'domains' => array_map(fn (array $domain): array => [
                'domain' => (string) $domain['domain'],
                'reviewCount' => (int) $domain['review_count'],
                'averageScore' => $this->decimal((float) $domain['average_score']),
            ], $summary['domains'] ?? []),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function demotion(LevelChange $change, ?MistakeSummary $consolidatedSummary): array
    {
        $promotion = config('training.promotion');

        return [
            'reason' => $change->demotion_reason?->label(),
            'weakTopics' => array_map(fn (array $topic): array => [
                'name' => $this->topicName($topic),
                'averageScore' => $this->decimal((float) $topic['average_score']),
            ], $change->summary['weak_topics'] ?? []),
            'consolidatedSummary' => $consolidatedSummary === null ? null : [
                'whyItMatters' => $consolidatedSummary->why_it_matters,
                'whatWentWrong' => $consolidatedSummary->what_went_wrong,
            ],
            'requirements' => [
                sprintf('média ≥ %s nos últimos %d PRs do nível', $this->decimal((float) $promotion['min_average']), (int) $promotion['window']),
                sprintf('nenhum domínio abaixo de %s', $this->decimal((float) $promotion['min_domain_average'])),
                sprintf('falsos positivos em até %s%% dos comentários', number_format((float) $promotion['max_false_positive_rate'] * 100, 0)),
                'passar na prova de nível',
            ],
        ];
    }

    /**
     * @param  array{domain: string, topic: string}  $topic
     */
    private function topicName(array $topic): string
    {
        return "{$topic['domain']} / {$topic['topic']}";
    }

    private function decimal(float $value): string
    {
        return number_format($value, 1, ',', '.');
    }
}
