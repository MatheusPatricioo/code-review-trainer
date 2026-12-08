<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Enums\ReportPeriod;
use Carbon\CarbonImmutable;

/**
 * A progress report as Markdown (spec, section 8.2): the export, and the source of the report page and the PDF.
 */
final class ProgressReportMarkdown
{
    private const array METRIC_LABELS = [
        'average_score' => 'Nota média',
        'pass_rate' => 'Taxa de aprovação',
        'verdict_accuracy' => 'Acerto de veredito',
        'severity_accuracy' => 'Acerto de gravidade',
        'detection_rate' => 'Taxa de detecção',
        'false_positives_per_review' => 'Falsos positivos por review',
        'speed_ratio' => 'Tempo ÷ referência',
    ];

    private const array SHARE_METRICS = ['pass_rate', 'verdict_accuracy', 'severity_accuracy', 'detection_rate'];

    private const array ANALYSIS_LABELS = [
        'better' => 'O que melhorou',
        'worse' => 'O que piorou',
        'focus' => 'Onde prestar atenção',
        'next' => 'O que treinar a seguir',
    ];

    /**
     * @param  array<string, mixed>  $numbers  ProgressReport::$numbers
     * @param  array<string, string>|null  $analysis
     */
    public function render(ReportPeriod $period, array $numbers, ?array $analysis): string
    {
        $lines = [
            '# Relatório '.mb_strtolower($period->label()),
            '',
            $this->date($numbers['period']['start']).' a '.$this->date($numbers['period']['end']),
            '',
            '## Análise',
            '',
            ...$this->analysis($analysis),
            '## Números',
            '',
            "PRs revisados: {$numbers['reviews']['count']} (período anterior: {$numbers['reviews']['previous_count']})",
            '',
            '| Métrica | Período | Anterior |',
            '|---|---|---|',
        ];

        foreach ($numbers['metrics'] as $name => $values) {
            $lines[] = '| '.(self::METRIC_LABELS[$name] ?? $name).' | '.$this->metric($name, $values['current']).' | '.$this->metric($name, $values['previous']).' |';
        }

        $lines[] = '';
        $lines[] = '**Melhorou:** '.$this->metricNames($numbers['improved']);
        $lines[] = '';
        $lines[] = '**Piorou:** '.$this->metricNames($numbers['worsened']);
        $lines[] = '';
        $lines[] = '## Por domínio';
        $lines[] = '';

        if ($numbers['domains'] === []) {
            $lines[] = 'Nenhum review no período.';
        } else {
            $lines[] = '| Domínio | Reviews | Nota média | Anterior |';
            $lines[] = '|---|---|---|---|';

            foreach ($numbers['domains'] as $domain) {
                $lines[] = "| {$domain['domain']} | {$domain['reviews']} | ".$this->score($domain['average_score']).' | '.$this->score($domain['previous_average_score']).' |';
            }
        }

        $lines[] = '';
        array_push($lines, ...$this->topicList('Tópicos dominados', $numbers['mastered_topics']));
        array_push($lines, ...$this->topicList('Precisam de atenção', $numbers['attention_topics']));
        array_push($lines, ...$this->topicList('Treinar a seguir', $numbers['recommended_topics']));

        $lines[] = '## Leitura';
        $lines[] = '';
        $lines[] = $numbers['reading']['attempts'] === 0
            ? 'Nenhum exercício de leitura no período.'
            : "Exercícios: {$numbers['reading']['attempts']} · acerto: ".$this->metric('pass_rate', $numbers['reading']['accuracy']);

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  array<string, string>|null  $analysis
     * @return list<string>
     */
    private function analysis(?array $analysis): array
    {
        if ($analysis === null) {
            return ['O texto de análise ainda não foi escrito.', ''];
        }

        $lines = [$analysis['overview'], ''];

        foreach (self::ANALYSIS_LABELS as $section => $label) {
            $lines[] = "**{$label}:** {$analysis[$section]}";
            $lines[] = '';
        }

        return $lines;
    }

    /**
     * @param  list<string>  $topics
     * @return list<string>
     */
    private function topicList(string $title, array $topics): array
    {
        $items = $topics === [] ? ['Nenhum.'] : array_map(fn (string $topic): string => "- {$topic}", $topics);

        return ["## {$title}", '', ...$items, ''];
    }

    /**
     * @param  list<string>  $names
     */
    private function metricNames(array $names): string
    {
        return $names === [] ? 'nada' : implode(', ', array_map(fn (string $name): string => self::METRIC_LABELS[$name] ?? $name, $names));
    }

    private function metric(string $name, mixed $value): string
    {
        if ($value === null) {
            return '—';
        }

        if (in_array($name, self::SHARE_METRICS, true)) {
            return round((float) $value * 100).'%';
        }

        return $name === 'average_score' ? $this->score($value) : number_format((float) $value, 2, ',', '');
    }

    private function score(mixed $value): string
    {
        return $value === null ? '—' : number_format((float) $value, 1, ',', '');
    }

    private function date(string $date): string
    {
        return CarbonImmutable::parse($date)->format('d/m/Y');
    }
}
