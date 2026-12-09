<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Challenges;

use App\Data\ConceptAnswerJudgement;
use App\Enums\WhyVerdict;
use App\Services\Challenges\ConceptAnswerScorer;
use PHPUnit\Framework\TestCase;

class ConceptAnswerScorerTest extends TestCase
{
    private ConceptAnswerScorer $scorer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->scorer = new ConceptAnswerScorer(answerWeight: 0.7, whyWeight: 0.3, passingScore: 7.0, maxScoreWithWrongStatement: 4.0);
    }

    public function test_covering_every_key_point_with_a_correct_why_scores_ten(): void
    {
        $score = $this->scorer->score(4, $this->judgement([0, 1, 2, 3], WhyVerdict::Correct));

        $this->assertSame([10.0, 10.0, 10.0, true], [$score->answerScore, $score->whyScore, $score->finalScore, $score->passed]);
    }

    public function test_the_answer_score_is_the_share_of_key_points_covered(): void
    {
        $this->assertSame(5.0, $this->scorer->score(4, $this->judgement([0, 2], WhyVerdict::Correct))->answerScore);
    }

    public function test_a_partly_correct_why_scores_five(): void
    {
        $this->assertSame(5.0, $this->scorer->score(2, $this->judgement([0, 1], WhyVerdict::Partial))->whyScore);
    }

    public function test_a_wrong_why_scores_zero(): void
    {
        $this->assertSame(0.0, $this->scorer->score(2, $this->judgement([0, 1], WhyVerdict::Wrong))->whyScore);
    }

    public function test_the_final_score_weighs_the_answer_and_the_why(): void
    {
        // 7.5 × 0.7 + 5 × 0.3 = 6.75
        $this->assertSame(6.8, $this->scorer->score(4, $this->judgement([0, 1, 2], WhyVerdict::Partial))->finalScore);
    }

    public function test_a_wrong_statement_caps_the_answer_score_even_with_every_key_point(): void
    {
        $score = $this->scorer->score(2, $this->judgement([0, 1], WhyVerdict::Correct, wrongStatements: ['RAG trains the model on the documents.']));

        $this->assertSame([4.0, false], [$score->answerScore, $score->passed]);
    }

    public function test_a_score_below_the_passing_score_fails(): void
    {
        $this->assertFalse($this->scorer->score(4, $this->judgement([0, 1], WhyVerdict::Correct))->passed);
    }

    public function test_the_same_key_point_counted_twice_counts_once(): void
    {
        $this->assertSame(5.0, $this->scorer->score(2, $this->judgement([1, 1], WhyVerdict::Correct))->answerScore);
    }

    public function test_a_key_point_outside_the_answer_key_is_ignored(): void
    {
        $this->assertSame(5.0, $this->scorer->score(2, $this->judgement([0, 7], WhyVerdict::Correct))->answerScore);
    }

    /**
     * @param  list<int>  $coveredKeyPoints
     * @param  list<string>  $wrongStatements
     */
    private function judgement(array $coveredKeyPoints, WhyVerdict $whyVerdict, array $wrongStatements = []): ConceptAnswerJudgement
    {
        return new ConceptAnswerJudgement($coveredKeyPoints, $wrongStatements, $whyVerdict, 'Feedback.', 'groq/model');
    }
}
