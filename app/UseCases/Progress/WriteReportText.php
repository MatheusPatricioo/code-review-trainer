<?php

declare(strict_types=1);

namespace App\UseCases\Progress;

use App\Data\LlmRequest;
use App\Enums\LlmTask;
use App\Models\ProgressReport;
use App\Repositories\ProgressReportRepository;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;

/**
 * The analysis of a report (spec, section 8.2): the LLM receives only the numbers already calculated in PHP
 * and writes the text; it never calculates anything.
 */
final class WriteReportText
{
    public const array SECTIONS = ['overview', 'better', 'worse', 'focus', 'next'];

    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly ProgressReportRepository $reports,
    ) {}

    public function execute(ProgressReport $report): void
    {
        $rules = [];

        foreach (self::SECTIONS as $section) {
            $rules[$section] = ['required', 'string'];
        }

        $response = $this->jsonLlmService->request(
            new LlmRequest(
                LlmTask::WriteReportText,
                $this->promptLoader->load('write_report_text', []),
                json_encode($report->numbers, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ),
            $rules,
        );

        $analysis = [];

        foreach (self::SECTIONS as $section) {
            $analysis[$section] = trim($response->payload[$section]);
        }

        $this->reports->saveAnalysis($report, $analysis, $response->answeredBy());
    }
}
