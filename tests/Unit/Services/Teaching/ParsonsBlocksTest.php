<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Teaching;

use App\Services\Teaching\ParsonsBlocks;
use PHPUnit\Framework\TestCase;

class ParsonsBlocksTest extends TestCase
{
    private const string SOLUTION = "<?php\n\nfunction total(array \$items): int\n{\n    \$sum = 0;\n\n    return \$sum;\n}\n";

    private const array BLOCKS = ["function total(array \$items): int\n{", '    $sum = 0;', '    return $sum;', '}'];

    private ParsonsBlocks $parsons;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parsons = new ParsonsBlocks;
    }

    public function test_blocks_that_rebuild_the_solution_have_no_problem(): void
    {
        $this->assertNull($this->parsons->problemWith(self::SOLUTION, self::BLOCKS, [['code' => '    $sum = 1;', 'replaces' => 1]]));
    }

    public function test_blocks_that_do_not_rebuild_the_solution_are_a_problem(): void
    {
        $blocks = ["function total(array \$items): int\n{", '    return $sum;', '}'];

        $this->assertStringContainsString('do not rebuild the solution', (string) $this->parsons->problemWith(self::SOLUTION, $blocks, [['code' => 'x', 'replaces' => 1]]));
    }

    public function test_blocks_out_of_order_are_a_problem(): void
    {
        $blocks = ['    $sum = 0;', "function total(array \$items): int\n{", '    return $sum;', '}'];

        $this->assertNotNull($this->parsons->problemWith(self::SOLUTION, $blocks, [['code' => 'x', 'replaces' => 1]]));
    }

    public function test_a_distractor_must_point_to_an_existing_block(): void
    {
        $this->assertStringContainsString('block 9', (string) $this->parsons->problemWith(self::SOLUTION, self::BLOCKS, [['code' => '    $sum = 1;', 'replaces' => 9]]));
    }

    public function test_a_distractor_equal_to_its_block_is_a_problem(): void
    {
        $this->assertStringContainsString('same as', (string) $this->parsons->problemWith(self::SOLUTION, self::BLOCKS, [['code' => '    $sum = 0;  ', 'replaces' => 1]]));
    }

    public function test_the_solution_with_a_distractor_puts_it_in_the_place_of_its_block(): void
    {
        $this->assertSame(
            "<?php\n\nfunction total(array \$items): int\n{\n    \$sum = 1;\n    return \$sum;\n}\n",
            $this->parsons->codeWith(self::BLOCKS, [1 => '    $sum = 1;']),
        );
    }

    public function test_the_order_of_the_true_blocks_has_nothing_out_of_place(): void
    {
        $this->assertSame(0, $this->parsons->misplacedCount(self::BLOCKS, self::BLOCKS));
    }

    public function test_two_swapped_blocks_are_two_out_of_place(): void
    {
        $sent = [self::BLOCKS[0], self::BLOCKS[2], self::BLOCKS[1], self::BLOCKS[3]];

        $this->assertSame(2, $this->parsons->misplacedCount(self::BLOCKS, $sent));
    }

    public function test_a_distractor_in_the_answer_is_out_of_place(): void
    {
        $sent = [self::BLOCKS[0], '    $sum = 1;', self::BLOCKS[2], self::BLOCKS[3]];

        $this->assertSame(1, $this->parsons->misplacedCount(self::BLOCKS, $sent));
    }

    public function test_a_missing_block_counts_as_out_of_place(): void
    {
        $this->assertSame(1, $this->parsons->misplacedCount(self::BLOCKS, array_slice(self::BLOCKS, 0, 3)));
    }

    public function test_identical_blocks_can_go_in_either_place(): void
    {
        $blocks = ['{', '}', '}'];

        $this->assertSame(0, $this->parsons->misplacedCount($blocks, ['{', '}', '}']));
    }

    public function test_the_pieces_mix_the_true_and_the_false_blocks(): void
    {
        $pieces = $this->parsons->pieces(self::BLOCKS, [['code' => '    $sum = 1;', 'replaces' => 1]], seed: 7);

        $expected = [...self::BLOCKS, '    $sum = 1;'];
        sort($expected);
        sort($pieces);
        $this->assertSame($expected, $pieces);
    }

    public function test_the_same_exercise_always_shows_the_pieces_in_the_same_order(): void
    {
        $this->assertSame($this->parsons->pieces(self::BLOCKS, [], seed: 7), $this->parsons->pieces(self::BLOCKS, [], seed: 7));
    }

    public function test_the_pieces_do_not_come_in_the_right_order(): void
    {
        $this->assertNotSame(self::BLOCKS, $this->parsons->pieces(self::BLOCKS, [], seed: 7));
    }
}
