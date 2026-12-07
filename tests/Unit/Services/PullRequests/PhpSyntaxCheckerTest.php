<?php

declare(strict_types=1);

namespace Tests\Unit\Services\PullRequests;

use App\Services\PullRequests\PhpSyntaxChecker;
use PHPUnit\Framework\TestCase;

class PhpSyntaxCheckerTest extends TestCase
{
    private PhpSyntaxChecker $syntaxChecker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->syntaxChecker = new PhpSyntaxChecker;
    }

    public function test_valid_code_has_no_syntax_error(): void
    {
        $this->assertNull($this->syntaxChecker->findError("<?php\n\nfunction total(array \$prices): int\n{\n    return array_sum(\$prices);\n}\n"));
    }

    public function test_it_reports_the_line_of_a_syntax_error(): void
    {
        $error = $this->syntaxChecker->findError("<?php\n\n\$transaction = \$user->transactions() where('reference', 1);\n");

        $this->assertStringContainsString('line 3: $transaction = $user->transactions() where(\'reference\', 1);', (string) $error);
    }

    public function test_it_does_not_run_the_code(): void
    {
        $this->assertNull($this->syntaxChecker->findError("<?php\n\nthrow new RuntimeException('must not run');\n"));
    }
}
