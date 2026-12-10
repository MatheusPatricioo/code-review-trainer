<?php

declare(strict_types=1);

/*
 * Experience bar (spec, section 8.8; feature 8 decisions in docs/PROGRESS.md). The XP is per track and level, never
 * goes below zero and starts again at every level change.
 */
return [

    // Review bands by final score: gain from pass_from, neutral from neutral_from, lose below it.
    'review' => [
        'pass_from' => (float) env('XP_REVIEW_PASS_FROM', 7.0),
        'neutral_from' => (float) env('XP_REVIEW_NEUTRAL_FROM', 5.0),
        // A passed review gains from gain_min (at pass_from) to gain_max (at 10), in a straight line.
        'gain_min' => (int) env('XP_REVIEW_GAIN_MIN', 20),
        'gain_max' => (int) env('XP_REVIEW_GAIN_MAX', 50),
        // A failed review loses this much (at difficulty 1).
        'loss' => (int) env('XP_REVIEW_LOSS', 20),
    ],

    // Each difficulty step above 1 gives this much more XP on a gain and takes this much less on a loss.
    'difficulty' => [
        'gain_increase_per_step' => (float) env('XP_GAIN_INCREASE_PER_STEP', 0.10),
        'loss_reduction_per_step' => (float) env('XP_LOSS_REDUCTION_PER_STEP', 0.10),
    ],

    'bonuses' => [
        // Approving a pull request without issues and without inventing any problem (only on a passed review).
        'clean_approval' => (int) env('XP_BONUS_CLEAN_APPROVAL', 10),
        // Teaching mode: a solved exercise (a wrong one takes nothing) and a mastered topic.
        'exercise_solved' => (int) env('XP_BONUS_EXERCISE_SOLVED', 5),
        'lesson_mastered' => (int) env('XP_BONUS_LESSON_MASTERED', 30),
        // A passed level exam (a failed one takes nothing: the reinforcement is the consequence).
        'level_exam_passed' => (int) env('XP_BONUS_LEVEL_EXAM_PASSED', 100),
    ],

    // Feature 12: writing is worth more than putting blocks in order (multiplies exercise_solved).
    'exercise_format_multipliers' => [
        'blocks' => 0.5,
        'gaps' => 0.75,
        'skeleton' => 1.0,
        'free' => 1.25,
    ],

    // Feature 12: what each help step of the blocks costs (hint, blocks, answer key), taken when the exercise ends.
    'exercise_help_costs' => [2, 5, 10],

    // XP that fills the bar of each level; a full bar unlocks the level exam.
    'bar_size' => [
        'dev_1' => (int) env('XP_BAR_SIZE_DEV_1', 500),
        'dev_2' => (int) env('XP_BAR_SIZE_DEV_2', 800),
        'dev_3' => (int) env('XP_BAR_SIZE_DEV_3', 1000),
        'ai_fundamentals' => (int) env('XP_BAR_SIZE_AI_FUNDAMENTALS', 500),
        'ai_applied' => (int) env('XP_BAR_SIZE_AI_APPLIED', 800),
        'ai_architecture' => (int) env('XP_BAR_SIZE_AI_ARCHITECTURE', 1000),
    ],

];
