import type { Option } from './index';

export type ReadingCriterion = { label: string; detail: string; met: boolean };

export type ReadingIndexProps = {
    summary: { stage: number; correct: number; answered: number };
    types: Option[];
    warmUpSize: number;
    passedOn: string | null;
    criteria: ReadingCriterion[];
    exam: {
        state: 'in_progress' | 'locked' | 'unlocked' | 'early';
        continueUrl: string | null;
        startUrl: string;
        reinforcementRule: string;
        reinforcements: { construct: string; label: string; missing: number }[];
    };
    urls: { newExercise: string; warmUp: string; pullRequests: string };
};

export type TraceStep = { number: number; line: number; depth: number; code: string; highlighted: boolean; variables: string[] };

export type ReadingResult = {
    status: 'evaluating' | 'evaluated' | 'evaluation_failed';
    isCorrect: boolean;
    score: string | null;
    answer: string;
    feedback: string | null;
    evaluationError: string | null;
    evaluateAgainUrl: string | null;
    expectedAnswer: string | null;
    explanation: { referenceDescription: string | null; sampleRuns: string[] } | null;
    trace: { open: boolean; truncated: boolean; steps: TraceStep[] } | null;
    generatedBy: string | null;
    validatedBy: string | null;
};

export type ReadingExercise = {
    id: number;
    type: string;
    construct: string;
    stage: number;
    code: string;
    highlightedLines: number[];
    callExpression: string | null;
    question: string;
    answerKind: 'choice' | 'text' | 'value';
    choices: { line: number; code: string }[];
};

export type ReadingShowProps = {
    exercise: ReadingExercise;
    answerUrl: string;
    nextUrl: string;
    idleLimitSeconds: number;
    warmUp: { answered: number; size: number } | null;
    warmUpFinished: number | null;
    examUrl: string | null;
    result: ReadingResult | null;
};

export type ReadingExamProps = {
    answered: number;
    total: number;
    nextExerciseUrl: string | null;
    result: {
        passed: boolean;
        totalAccuracy: string;
        minTotalAccuracy: string;
        adaptiveAccuracy: string;
        minAdaptiveAccuracy: string;
        failedConstructs: string[];
    } | null;
    urls: { pullRequests: string; reading: string };
};
