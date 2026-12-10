<?php

declare(strict_types=1);

namespace App\UseCases\RealBugs;

use App\Data\LlmRequest;
use App\Data\RealBugClassification;
use App\Enums\LlmTask;
use App\Exceptions\InvalidGeneratedContentException;
use App\Services\Llm\JsonLlmService;
use App\Services\Llm\PromptLoader;
use Illuminate\Validation\Rule;

/**
 * The LLM reads a public fix, sums up the bug pattern and picks the domain and topic from the configured list, so
 * the real bug can stand in for a pull request of that topic.
 */
final class ClassifyRealBug
{
    public function __construct(
        private readonly JsonLlmService $jsonLlmService,
        private readonly PromptLoader $promptLoader,
    ) {}

    /**
     * @throws InvalidGeneratedContentException when the topic is not one of the domain's.
     */
    public function execute(string $fixContent): RealBugClassification
    {
        /** @var array<string, list<string>> $topicsByDomain */
        $topicsByDomain = config('domains.main');

        $payload = $this->jsonLlmService->request(
            new LlmRequest(
                LlmTask::SummarizeRealBug,
                $this->promptLoader->load('summarize_real_bug', ['topics_by_domain' => json_encode($topicsByDomain, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)]),
                mb_substr($fixContent, 0, (int) config('real_bugs.max_source_characters')),
            ),
            [
                'pattern_summary' => ['required', 'string', 'max:2000'],
                'domain' => ['required', 'string', Rule::in(array_keys($topicsByDomain))],
                'topic' => ['required', 'string'],
            ],
        )->payload;

        if (! in_array($payload['topic'], $topicsByDomain[$payload['domain']], true)) {
            throw new InvalidGeneratedContentException("The topic \"{$payload['topic']}\" is not one of the {$payload['domain']} topics.");
        }

        return new RealBugClassification(trim($payload['pattern_summary']), $payload['domain'], $payload['topic']);
    }
}
