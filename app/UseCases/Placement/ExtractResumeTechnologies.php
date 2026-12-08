<?php

declare(strict_types=1);

namespace App\UseCases\Placement;

use App\Data\LlmRequest;
use App\Data\TechnicalProfile;
use App\Enums\DeclaredLevel;
use App\Enums\LlmTask;
use App\Enums\PlacementStatus;
use App\Models\PlacementTest;
use App\Repositories\PlacementTestRepository;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;
use App\Services\Placement\ResumeTextExtractor;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Reads the resume on this machine and asks the LOCAL model for the technical list only (spec, section 4.4, LGPD).
 * The extraction task is local-only in the router, whatever the configuration says, and any field other than the
 * technical ones makes the answer invalid. The resume file is deleted right after, on success and on error.
 */
final class ExtractResumeTechnologies
{
    public function __construct(
        private readonly ResumeTextExtractor $textExtractor,
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
        private readonly PlacementTestRepository $placements,
    ) {}

    public function execute(PlacementTest $test, string $resumePath): TechnicalProfile
    {
        try {
            $text = $this->textExtractor->extract(Storage::disk('local')->path($resumePath), pathinfo($resumePath, PATHINFO_EXTENSION));
            $profile = $this->askLocalModel($text);
        } finally {
            Storage::disk('local')->delete($resumePath);
        }

        $this->placements->saveTechnicalProfile($test, $profile, PlacementStatus::ReviewingTechnologies);

        return $profile;
    }

    private function askLocalModel(string $resumeText): TechnicalProfile
    {
        $maxTechnologies = (int) config('placement.max_technologies');

        $response = $this->jsonLlmService->request(
            new LlmRequest(
                LlmTask::ExtractResumeTechnologies,
                $this->promptLoader->load('extract_resume_technologies', ['max_technologies' => $maxTechnologies]),
                mb_substr($resumeText, 0, (int) config('placement.max_resume_characters')),
            ),
            [
                'technologies' => ['present', 'array', 'max:'.$maxTechnologies],
                'technologies.*' => ['required', 'array:name,years'],
                'technologies.*.name' => ['required', 'string', 'max:60'],
                'technologies.*.years' => ['present', 'nullable', 'numeric', 'between:0,60'],
                'declared_level' => ['present', 'nullable', Rule::enum(DeclaredLevel::class)],
                'roles' => ['present', 'array', 'max:10'],
                'roles.*' => ['required', 'string', 'max:40'],
            ],
            rejectUnknownKeys: true,
        );

        return TechnicalProfile::fromArray($response->payload);
    }
}
