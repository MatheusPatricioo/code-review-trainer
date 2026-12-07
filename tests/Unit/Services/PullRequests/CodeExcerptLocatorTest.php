<?php

declare(strict_types=1);

namespace Tests\Unit\Services\PullRequests;

use App\Services\PullRequests\CodeExcerptLocator;
use PHPUnit\Framework\TestCase;

class CodeExcerptLocatorTest extends TestCase
{
    private CodeExcerptLocator $locator;

    private string $code;

    protected function setUp(): void
    {
        parent::setUp();

        $this->locator = new CodeExcerptLocator;
        $this->code = implode("\n", [
            '<?php',
            '',
            'foreach ($orders as $order) {',
            '    $total += $order->amount;',
            '}',
            '',
            'foreach ($refunds as $refund) {',
            '    $total += $refund->amount;',
            '}',
        ]);
    }

    public function test_it_finds_a_single_line(): void
    {
        $lines = $this->locator->locate($this->code, '$total += $order->amount;');

        $this->assertSame(4, $lines?->start);
        $this->assertSame(4, $lines?->end);
    }

    public function test_it_finds_the_range_of_a_multi_line_excerpt(): void
    {
        $lines = $this->locator->locate($this->code, "foreach (\$refunds as \$refund) {\n    \$total += \$refund->amount;");

        $this->assertSame(7, $lines?->start);
        $this->assertSame(8, $lines?->end);
    }

    public function test_it_ignores_differences_in_whitespace(): void
    {
        $lines = $this->locator->locate($this->code, '$total  +=   $refund->amount;');

        $this->assertSame(8, $lines?->start);
    }

    public function test_it_matches_the_whole_excerpt_and_not_only_its_first_line(): void
    {
        $lines = $this->locator->locate($this->code, "}\n\nforeach (\$refunds as \$refund) {");

        $this->assertSame(5, $lines?->start);
        $this->assertSame(7, $lines?->end);
    }

    public function test_it_returns_null_when_the_excerpt_is_not_in_the_code(): void
    {
        $this->assertNull($this->locator->locate($this->code, '$total -= $order->amount;'));
    }

    public function test_it_returns_null_for_an_empty_excerpt(): void
    {
        $this->assertNull($this->locator->locate($this->code, "  \n "));
    }
}
