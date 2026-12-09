<?php

declare(strict_types=1);

namespace App\Http\Presenters\Teaching;

use App\Data\MistakeSummaryFilter;
use App\Models\MistakeSummary;

/**
 * The props of "Meus erros" (spec, section 8.1), and the parts of one summary, shared with the lesson page.
 */
final class MistakeSummaryPresenter
{
    /**
     * @param  iterable<MistakeSummary>  $summaries
     * @param  list<string>  $domains
     * @param  list<string>  $topics
     * @return array<string, mixed>
     */
    public function present(iterable $summaries, array $domains, array $topics, MistakeSummaryFilter $filter): array
    {
        $items = [];
        foreach ($summaries as $summary) {
            $items[] = $this->summary($summary);
        }

        return [
            'summaries' => $items,
            'filter' => [
                'domain' => $filter->domain ?? '',
                'topic' => $filter->topic ?? '',
                'overcome' => match ($filter->overcome) {
                    true => 'yes',
                    false => 'no',
                    null => '',
                },
            ],
            'options' => ['domains' => array_values($domains), 'topics' => array_values($topics)],
            'url' => route('mistakes.index'),
        ];
    }

    /**
     * @return array{whatWentWrong: list<string>, whyItMatters: string, whatToKnow: list<string>, howToRecognize: list<string>}
     */
    public static function parts(MistakeSummary $summary): array
    {
        return [
            'whatWentWrong' => $summary->what_went_wrong,
            'whyItMatters' => $summary->why_it_matters,
            'whatToKnow' => $summary->what_to_know,
            'howToRecognize' => $summary->how_to_recognize,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(MistakeSummary $summary): array
    {
        $scope = $summary->domain === null ? null : $summary->domain.($summary->topic !== null ? ' / '.$summary->topic : '');

        return [
            'id' => $summary->id,
            'title' => $summary->consolidated ? 'Resumo consolidado' : (string) $scope,
            'scope' => $summary->consolidated ? $scope : null,
            'consolidated' => (bool) $summary->consolidated,
            'date' => $summary->created_at->format('d/m/Y'),
            'overcome' => (bool) $summary->overcome,
            'lessonUrl' => $summary->lesson_id === null ? null : route('lessons.show', $summary->lesson_id),
            'round' => $summary->round,
            ...self::parts($summary),
            'exercisePlan' => $summary->exercise_plan,
        ];
    }
}
