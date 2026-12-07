<?php

declare(strict_types=1);

namespace Tests\Unit\UseCases\PullRequests;

use App\Contracts\LlmClient;
use App\UseCases\PullRequests\AskGeneratorForPullRequest;
use Tests\Fakes\FakeLlmClient;
use Tests\TestCase;

class AskGeneratorForPullRequestTest extends TestCase
{
    private FakeLlmClient $llmClient;

    private AskGeneratorForPullRequest $askGenerator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->askGenerator = $this->app->make(AskGeneratorForPullRequest::class);

        $this->llmClient->queueJsonResponse([
            'title' => 'Add order total',
            'description' => 'Adds the order total.',
            'file_path' => 'app/Services/OrderTotal.php',
            'code' => "<?php\n\nfunction orderTotal(array \$prices): int\n{\n    return array_sum(\$prices) - 1;\n}",
            'issues' => [['code_excerpt' => 'return array_sum($prices) - 1;', 'severity' => 'major', 'title' => 'Off-by-one total', 'explanation' => 'Subtracts one.', 'suggested_fix' => 'Remove - 1.']],
            'acceptable_alternatives' => [],
        ]);
    }

    public function test_it_tells_the_generator_which_problems_to_avoid(): void
    {
        $this->askGenerator->execute('database', withIssues: true, problemsToAvoid: ['N+1 query inside loop', 'Missing index']);

        $systemPrompt = $this->llmClient->receivedRequests()[0]->systemPrompt;
        $this->assertStringContainsString('N+1 query inside loop', $systemPrompt);
        $this->assertStringContainsString('Missing index', $systemPrompt);
    }

    public function test_it_does_not_mention_problems_to_avoid_when_there_are_none(): void
    {
        $this->askGenerator->execute('database', withIssues: true, problemsToAvoid: []);

        $this->assertStringNotContainsString('previous pull request', $this->llmClient->receivedRequests()[0]->systemPrompt);
    }

    public function test_it_finds_the_lines_of_each_issue_in_the_code(): void
    {
        $pullRequest = $this->askGenerator->execute('database', withIssues: true, problemsToAvoid: []);

        $this->assertSame(5, $pullRequest->answerKey->issues[0]->lines->start);
    }
}
