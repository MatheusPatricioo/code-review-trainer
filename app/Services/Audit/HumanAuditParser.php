<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Data\HumanAuditImport;
use App\Data\HumanGrade;

/**
 * Reads the grades a human wrote in the exported sample (spec, section 8.9): each review block starts with
 * "<!-- review:ID -->" and holds a line "Nota do auditor: X", from 0 to 10.
 */
final class HumanAuditParser
{
    public const string GRADE_LABEL = 'Nota do auditor:';

    public function parse(string $markdown): HumanAuditImport
    {
        $blocks = preg_split('/<!--\s*review:(\d+)\s*-->/', $markdown, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];

        $grades = [];
        $skipped = [];

        for ($index = 1; $index < count($blocks); $index += 2) {
            $reviewId = (int) $blocks[$index];
            $score = $this->score($blocks[$index + 1] ?? '');

            if ($score === null) {
                $skipped[] = $reviewId;
            } else {
                $grades[] = new HumanGrade($reviewId, $score);
            }
        }

        return new HumanAuditImport($grades, $skipped);
    }

    private function score(string $block): ?float
    {
        if (preg_match('/^\s*'.preg_quote(self::GRADE_LABEL, '/').'[ \t]*(\S*)[ \t\r]*$/m', $block, $match) !== 1) {
            return null;
        }

        $value = str_replace(',', '.', $match[1]);

        if (! is_numeric($value) || (float) $value < 0 || (float) $value > 10) {
            return null;
        }

        return round((float) $value, 1);
    }
}
