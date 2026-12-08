<?php

declare(strict_types=1);

namespace Tests\Unit\Services\PullRequests;

use App\Data\PullRequestFile;
use App\Services\PullRequests\DiffBuilder;
use PHPUnit\Framework\TestCase;

class DiffBuilderTest extends TestCase
{
    private DiffBuilder $diffBuilder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->diffBuilder = new DiffBuilder;
    }

    public function test_a_modified_file_shows_the_removed_and_added_lines(): void
    {
        $diff = $this->diffBuilder->build([
            new PullRequestFile('app/Total.php', 'modified', "<?php\n\nreturn 1;\n", "<?php\n\nreturn 2;\n"),
        ]);

        $this->assertStringContainsString("--- a/app/Total.php\n+++ b/app/Total.php\n", $diff);
        $this->assertStringContainsString("-return 1;\n+return 2;\n", $diff);
    }

    public function test_an_added_file_is_compared_with_nothing(): void
    {
        $diff = $this->diffBuilder->build([new PullRequestFile('app/New.php', 'added', '', "<?php\n\nreturn 1;\n")]);

        $this->assertStringContainsString("--- /dev/null\n+++ b/app/New.php\n", $diff);
        $this->assertStringContainsString("+return 1;\n", $diff);
    }

    public function test_a_deleted_file_is_compared_with_nothing(): void
    {
        $diff = $this->diffBuilder->build([new PullRequestFile('app/Old.php', 'deleted', "<?php\n\nreturn 1;\n", '')]);

        $this->assertStringContainsString("--- a/app/Old.php\n+++ /dev/null\n", $diff);
        $this->assertStringContainsString("-return 1;\n", $diff);
    }

    public function test_each_file_has_its_own_header_in_order(): void
    {
        $diff = $this->diffBuilder->build([
            new PullRequestFile('app/First.php', 'added', '', "first\n"),
            new PullRequestFile('app/Second.php', 'added', '', "second\n"),
        ]);

        $this->assertLessThan(
            strpos($diff, 'diff --git a/app/Second.php b/app/Second.php'),
            strpos($diff, 'diff --git a/app/First.php b/app/First.php'),
        );
    }

    public function test_an_unchanged_file_is_left_out(): void
    {
        $diff = $this->diffBuilder->build([new PullRequestFile('app/Same.php', 'modified', "same\n", "same\n")]);

        $this->assertSame('', $diff);
    }
}
