<?php

declare(strict_types=1);

namespace Tests\Unit\Data;

use App\Data\ReadingQuestionDetails;
use PHPUnit\Framework\TestCase;

class ReadingQuestionDetailsTest extends TestCase
{
    public function test_it_keeps_only_what_the_question_points_at(): void
    {
        $this->assertSame(['line' => 5], (new ReadingQuestionDetails(line: 5))->toArray());
    }

    public function test_it_survives_a_round_trip_to_an_array(): void
    {
        $details = new ReadingQuestionDetails('total', 5, 2, [4, 6]);

        $this->assertEquals($details, ReadingQuestionDetails::fromArray($details->toArray()));
    }

    public function test_no_stored_details_means_an_empty_question(): void
    {
        $this->assertEquals(new ReadingQuestionDetails, ReadingQuestionDetails::fromArray(null));
    }
}
