<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reading;

use App\Services\Reading\IdentifierRenamer;
use PHPUnit\Framework\TestCase;

class IdentifierRenamerTest extends TestCase
{
    private IdentifierRenamer $renamer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->renamer = new IdentifierRenamer;
    }

    public function test_it_renames_the_function_and_its_recursive_calls(): void
    {
        $code = "function countDown(int \$number): int\n{\n    return \$number === 0 ? 0 : countDown(\$number - 1);\n}";

        $renamed = $this->renamer->rename($code, 'countDown', 'functionA');

        $this->assertSame("function functionA(int \$number): int\n{\n    return \$number === 0 ? 0 : functionA(\$number - 1);\n}", $renamed);
    }

    public function test_it_renames_a_method_and_its_calls(): void
    {
        $code = "class Cart\n{\n    public function total(): int { return \$this->total() + 0; }\n}";

        $renamed = $this->renamer->rename($code, 'total', 'methodA');

        $this->assertSame("class Cart\n{\n    public function methodA(): int { return \$this->methodA() + 0; }\n}", $renamed);
    }

    public function test_it_leaves_variables_with_the_same_name_alone(): void
    {
        $renamed = $this->renamer->rename('function total(array $total): int { return count($total); }', 'total', 'functionA');

        $this->assertSame('function functionA(array $total): int { return count($total); }', $renamed);
    }

    public function test_it_leaves_strings_with_the_same_text_alone(): void
    {
        $renamed = $this->renamer->rename("function total(): string { return 'total'; }", 'total', 'functionA');

        $this->assertSame("function functionA(): string { return 'total'; }", $renamed);
    }

    public function test_it_keeps_the_original_formatting(): void
    {
        $code = "function   total ( )\n\n{\n        return 1;\n}";

        $this->assertSame("function   functionA ( )\n\n{\n        return 1;\n}", $this->renamer->rename($code, 'total', 'functionA'));
    }

    public function test_it_reports_whether_the_name_is_declared(): void
    {
        $this->assertTrue($this->renamer->declares('function total(): int { return 1; }', 'total'));
        $this->assertFalse($this->renamer->declares('function total(): int { return 1; }', 'sum'));
    }
}
