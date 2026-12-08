<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\ReviewAction;
use PHPUnit\Framework\TestCase;

class ReviewActionTest extends TestCase
{
    public function test_it_has_the_three_github_actions(): void
    {
        $this->assertSame(['approve_and_merge', 'request_changes', 'comment'], array_column(ReviewAction::cases(), 'value'));
    }

    public function test_each_action_has_the_github_button_label(): void
    {
        $this->assertSame('Approve and merge', ReviewAction::ApproveAndMerge->label());
        $this->assertSame('Request changes', ReviewAction::RequestChanges->label());
        $this->assertSame('Comment', ReviewAction::Comment->label());
    }
}
