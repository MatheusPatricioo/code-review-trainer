<?php

declare(strict_types=1);

namespace Tests\Unit\UseCases\Reviews;

use App\Contracts\LlmClient;
use App\Data\AnswerKey;
use App\Data\AnswerKeyIssue;
use App\Data\CommentMatch;
use App\Data\LineRange;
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

    protected function setUp(): void
    {
        parent::setUp();

        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->judgeExplanations = $this->app->make(JudgeReviewExplanations::class);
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

        $judgements = $this->judgeExplanations->execute("<?php\n", $this->answerKey, [
            new CommentMatch(new ReviewComment(40, 'Unrelated.'), issueIndex: null, isAlternative: false),
            new CommentMatch(new ReviewComment(5, 'Charged before commit.'), issueIndex: 0, isAlternative: false),
        ]);

        $prompt = $this->llmClient->receivedRequests()[0]->userPrompt;
        $this->assertStringContainsString('Charged before commit.', $prompt);
        $this->assertStringNotContainsString('Unrelated.', $prompt);
        $this->assertTrue($judgements[1]->correct);
    }

    public function test_it_does_not_call_the_validator_when_no_comment_is_on_an_issue_line(): void
    {
        $judgements = $this->judgeExplanations->execute("<?php\n", $this->answerKey, [
            new CommentMatch(new ReviewComment(40, 'Unrelated.'), issueIndex: null, isAlternative: false),
        ]);

        $this->assertSame([], $judgements);
        $this->assertSame([], $this->llmClient->receivedRequests());
    }

    public function test_a_comment_with_invalid_utf8_still_reaches_the_validator(): void
    {
        $this->llmClient->queueJsonResponse(['judgements' => [['comment_index' => 0, 'correct' => true, 'feedback' => 'Certo.']]]);

        $this->judgeExplanations->execute("<?php\n", $this->answerKey, [
            new CommentMatch(new ReviewComment(5, "A cobran\xE7a acontece antes do commit."), issueIndex: 0, isAlternative: false),
        ]);

        $this->assertStringContainsString('acontece antes do commit.', $this->llmClient->receivedRequests()[0]->userPrompt);
    }
}
