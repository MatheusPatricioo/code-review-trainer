<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Progress;

use App\Enums\ReportPeriod;
use App\Services\Progress\ProgressReportMarkdown;
use Tests\TestCase;

class ProgressReportMarkdownTest extends TestCase
{
    private ProgressReportMarkdown $markdown;

    /**
     * @var array<string, mixed>
     */
    private array $numbers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->markdown = new ProgressReportMarkdown;
        $this->numbers = [
            'period' => ['type' => 'weekly', 'start' => '2026-12-01', 'end' => '2026-12-08'],
            'reviews' => ['count' => 4, 'previous_count' => 2],
            'metrics' => [
                'average_score' => ['current' => 7.5, 'previous' => 6.0],
                'pass_rate' => ['current' => 0.75, 'previous' => null],
                'speed_ratio' => ['current' => 0.9, 'previous' => 1.1],
            ],
            'improved' => ['average_score'],
            'worsened' => [],
            'domains' => [['domain' => 'database', 'reviews' => 4, 'average_score' => 7.5, 'previous_average_score' => 6.0]],
            'mastered_topics' => ['database / indexes'],
            'attention_topics' => ['security / XSS'],
            'recommended_topics' => ['security / XSS'],
            'reading' => ['attempts' => 0, 'accuracy' => null],
        ];
    }

    public function test_the_title_has_the_period_and_its_dates(): void
    {
        $text = $this->markdown->render(ReportPeriod::Weekly, $this->numbers, null);

        $this->assertStringStartsWith("# Relatório semanal\n\n01/12/2026 a 08/12/2026", $text);
    }

    public function test_the_metrics_show_the_current_and_previous_values_in_a_table(): void
    {
        $text = $this->markdown->render(ReportPeriod::Weekly, $this->numbers, null);

        $this->assertStringContainsString('| Nota média | 7,5 | 6,0 |', $text);
        $this->assertStringContainsString('| Taxa de aprovação | 75% | — |', $text);
    }

    public function test_the_improved_metrics_are_named(): void
    {
        $text = $this->markdown->render(ReportPeriod::Weekly, $this->numbers, null);

        $this->assertStringContainsString("**Melhorou:** Nota média\n", $text);
        $this->assertStringContainsString("**Piorou:** nada\n", $text);
    }

    public function test_the_topics_are_listed(): void
    {
        $text = $this->markdown->render(ReportPeriod::Weekly, $this->numbers, null);

        $this->assertStringContainsString("## Tópicos dominados\n\n- database / indexes\n", $text);
        $this->assertStringContainsString("## Treinar a seguir\n\n- security / XSS\n", $text);
    }

    public function test_the_analysis_comes_first_when_it_is_written(): void
    {
        $analysis = ['overview' => 'Semana boa.', 'better' => 'A nota subiu.', 'worse' => 'Nada.', 'focus' => 'XSS.', 'next' => 'Treine XSS.'];

        $text = $this->markdown->render(ReportPeriod::Weekly, $this->numbers, $analysis);

        $this->assertStringContainsString("## Análise\n\nSemana boa.\n\n**O que melhorou:** A nota subiu.\n", $text);
    }

    public function test_a_report_without_analysis_says_it_is_not_written_yet(): void
    {
        $text = $this->markdown->render(ReportPeriod::Weekly, $this->numbers, null);

        $this->assertStringContainsString("## Análise\n\nO texto de análise ainda não foi escrito.\n", $text);
    }
}
