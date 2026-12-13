<?php

declare(strict_types=1);

namespace App\Services\Teaching;

use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Blocks exercise (Parsons): the solution split into blocks, in order, without its opening "<?php" line, plus false
 * blocks that look like one of them. Pure PHP: the order is checked here, never by the LLM.
 */
final class ParsonsBlocks
{
    /**
     * @param  list<string>  $blocks  in the right order
     * @param  list<array{code: string, replaces: int}>  $distractors
     */
    public function problemWith(string $solution, array $blocks, array $distractors): ?string
    {
        if ($this->lines(implode("\n", $blocks)) !== $this->lines($solution)) {
            return 'The blocks do not rebuild the solution: joined in order they must be the solution without "<?php".';
        }

        foreach ($distractors as $distractor) {
            $block = $blocks[$distractor['replaces']] ?? null;

            if ($block === null) {
                return "A false block replaces block {$distractor['replaces']}, which does not exist.";
            }

            if ($this->lines($distractor['code']) === $this->lines($block)) {
                return "A false block is the same as block {$distractor['replaces']}.";
            }
        }

        return null;
    }

    /**
     * The full program from the blocks, with some of them replaced (position => code): to run a false block.
     *
     * @param  list<string>  $blocks
     * @param  array<int, string>  $replacements
     */
    public function codeWith(array $blocks, array $replacements = []): string
    {
        return "<?php\n\n".implode("\n", array_replace($blocks, $replacements))."\n";
    }

    /**
     * Positions whose block is not the right one (a false block, another block or nothing): how many, never which.
     *
     * @param  list<string>  $blocks  in the right order
     * @param  list<string>  $sent
     */
    public function misplacedCount(array $blocks, array $sent): int
    {
        $misplaced = 0;

        foreach ($blocks as $position => $block) {
            // Compared by text: two identical blocks ("}") can go in either place.
            if (! isset($sent[$position]) || $this->lines($sent[$position]) !== $this->lines($block)) {
                $misplaced++;
            }
        }

        return $misplaced + max(0, count($sent) - count($blocks));
    }

    /**
     * Every true and false block, mixed: the position in this list is the id the page sends back. The same seed (the
     * exercise id) always gives the same order, so the page and the check agree without storing it.
     *
     * @param  list<string>  $blocks
     * @param  list<array{code: string, replaces: int}>  $distractors
     * @return list<string>
     */
    public function pieces(array $blocks, array $distractors, int $seed): array
    {
        $pieces = [...$blocks, ...array_column($distractors, 'code')];
        $randomizer = new Randomizer(new Mt19937($seed));

        for ($shuffle = 0; $shuffle < 10; $shuffle++) {
            $mixed = $randomizer->shuffleArray($pieces);

            // Never already in the right order.
            if (array_slice($mixed, 0, count($blocks)) !== $blocks) {
                return $mixed;
            }
        }

        return array_reverse($pieces);
    }

    /**
     * The meaningful lines: without the opening tag, blank lines and trailing spaces.
     *
     * @return list<string>
     */
    private function lines(string $code): array
    {
        $lines = array_map(rtrim(...), preg_split('/\R/', $code) ?: []);

        return array_values(array_filter($lines, fn (string $line): bool => $line !== '' && $line !== '<?php'));
    }
}
