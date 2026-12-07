<?php

declare(strict_types=1);

/*
 * Review score from 0 to 10 (MVP rules, docs/features/00-mvp.md):
 * detection_weight x (issues found / real issues) + verdict_weight if the verdict is right
 * - false_positive_penalty for each false positive, never below zero.
 * With no real issues, the whole detection share is earned.
 */
return [

    'detection_weight' => 7.0,

    'verdict_weight' => 3.0,

    'false_positive_penalty' => 1.5,

];
