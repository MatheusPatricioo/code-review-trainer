<?php

declare(strict_types=1);

namespace Tests\Unit\UseCases\Reviews;

use App\Contracts\LlmClient;
use App\Data\AnswerKey;
use App\Data\AnswerKeyIssue;
use App\Data\CommentMatch;
use App\Data\LineRange;
use App\Data\PullRequestFile;
use App\Data\ReviewComment;
use App\Enums\Severity;
use App\UseCases\Reviews\JudgeReviewExplanations;
use Tests\Fakes\FakeLlmClient;
use Tests\TestCase;

class JudgeReviewExplanationsTest extends TestCase
{
    private FakeLlmClient $llmClient;

    private JudgeReviewExplanations $judgeExplanations;

    private AnswerKey $answerKey;

    /** @var list<PullRequestFile> */
    private array $files;

    protected function setUp(): void
    {
        parent::setUp();

        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->judgeExplanations = $this->app->make(JudgeReviewExplanations::class);
        $this->files = [
            new PullRequestFile('app/Example.php', 'modified', '<?php
', '<?php

charge();
'),
            new PullRequestFile('app/Untouched.php', 'added', '', '<?php

helper();
'),
        ];
        $this->answerKey = new AnswerKey(
            [new AnswerKeyIssue('issue-1', 'app/Example.php', new LineRange(5, 5), Severity::Major, 'Charge inside transaction', 'Explanation.', 'Fix.')],
            [],
            [],
            null,
            null,
            [],
        );
    }

    public function test_it_sends_only_the_comments_on_issue_lines_to_the_validator(): void
    {
        $this->llmClient->queueJsonResponse(['judgements' => [['comment_index' => 1, 'correct' => true, 'feedback' => 'Certo.']]]);

        $judgements = $this->judgeExplanations->execute($this->files, $this->answerKey, [
            new CommentMatch(new ReviewComment('app/Example.php', 40, 'Unrelated.'), issueIndex: null, isAlternative: false),
            new CommentMatch(new ReviewComment('app/Example.php', 5, 'Charged before commit.'), issueIndex: 0, isAlternative: false),
        ]);

        $prompt = $this->llmClient->receivedRequests()[0]->userPrompt;
        $this->assertStringContainsString('Charged before commit.', $prompt);
        $this->assertStringNotContainsString('Unrelated.', $prompt);
        $this->assertTrue($judgements[1]->correct);
    }

    public function test_the_validator_sees_the_file_of_each_comment_with_line_numbers(): void
    {
        $this->llmClient->queueJsonResponse(['judgements' => [['comment_index' => 0, 'correct' => true, 'feedback' => 'Certo.']]]);

        $this->judgeExplanations->execute($this->files, $this->answerKey, [
            new CommentMatch(new ReviewComment('app/Example.php', 3, 'Charged twice.'), issueIndex: 0, isAlternative: false),
        ]);

        $prompt = $this->llmClient->receivedRequests()[0]->userPrompt;
        $this->assertStringContainsString('File: app/Example.php (modified)
1| <?php', $prompt);
        $this->assertStringContainsString('"comment_file": "app/Example.php"', $prompt);
    }

    public function test_the_validator_does_not_see_files_without_judged_comments(): void
    {
        $this->llmClient->queueJsonResponse(['judgements' => [['comment_index' => 0, 'correct' => true, 'feedback' => 'Certo.']]]);

        $this->judgeExplanations->execute($this->files, $this->answerKey, [
            new CommentMatch(new ReviewComment('app/Example.php', 3, 'Charged twice.'), issueIndex: 0, isAlternative: false),
        ]);

        $this->assertStringNotContainsString('app/Untouched.php', $this->llmClient->receivedRequests()[0]->userPrompt);
    }

    public function test_it_does_not_call_the_validator_when_no_comment_is_on_an_issue_line(): void
    {
        $judgements = $this->judgeExplanations->execute($this->files, $this->answerKey, [
            new CommentMatch(new ReviewComment('app/Example.php', 40, 'Unrelated.'), issueIndex: null, isAlternative: false),
        ]);

        $this->assertSame([], $judgements);
        $this->assertSame([], $this->llmClient->receivedRequests());
    }

    public function test_a_comment_with_invalid_utf8_still_reaches_the_validator(): void
    {
        $this->llmClient->queueJsonResponse(['judgements' => [['comment_index' => 0, 'correct' => true, 'feedback' => 'Certo.']]]);

        $this->judgeExplanations->execute($this->files, $this->answerKey, [
            new CommentMatch(new ReviewComment('app/Example.php', 5, "A cobran\xE7a acontece antes do commit."), issueIndex: 0, isAlternative: false),
        ]);

        $this->assertStringContainsString('acontece antes do commit.', $this->llmClient->receivedRequests()[0]->userPrompt);
    }
}
