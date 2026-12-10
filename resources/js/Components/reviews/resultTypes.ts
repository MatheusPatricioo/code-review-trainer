import type { PullRequestFile } from '../../types';

export type LocatedText = { location: string; text: string };

export type ReviewResult = {
    finalScore: number;
    passed: boolean;
    issuesFound: number;
    issuesTotal: number;
    falsePositiveCount: number;
    verdictCorrect: boolean;
    timeSpent: string;
    referenceTime: string;
    metrics: {
        detection: number | null;
        explanation: number | null;
        severity: number | null;
        commentQuality: number | null;
        prioritization: number | null;
        actionability: number | null;
        noise: number | null;
        conceptAnswer: number | null;
        speed: number;
    };
    feedback: string | null;
    xp: { amount: number; reason: string; bonus: number; balanceAfter: number } | null;
    files: (PullRequestFile & { issueLines: number[] })[];
    generalComment: string | null;
    /** Null on the reviews sent before feature 13. */
    selfExplanation: { text: string; correct: boolean | null; feedback: string | null } | null;
    /** How sure I said I was (feature 13); null on reviews sent before it. */
    confidence: { label: string; sureMistake: boolean } | null;
    expectedActions: string[];
    comments: {
        location: string;
        severity: string;
        result: string | null;
        severityCorrect: boolean | null;
        body: string;
        suggestedFix: string | null;
        feedback: string | null;
    }[];
    answerKey: {
        issues: { location: string; title: string; severity: string; found: boolean; explanation: string; fix: string }[];
        distractors: LocatedText[];
        acceptableAlternatives: LocatedText[];
    };
    models: { generatedBy: string; validatedBy: string; evaluatedBy: string };
    conceptQuestion: { question: string; answer: string; score: number | null; expectedAnswer: string | null; feedback: string | null } | null;
    deepDive: {
        score: number;
        feedback: string | null;
        conceptsCovered: string[];
        expectedConcepts: string[];
        text: string;
        followUps: { position: number; question: string; answer: string | null; feedback: string | null }[];
    } | null;
    levelChange: { from: string; to: string; url: string } | null;
    /** The pull request recreated a bug that really happened (feature 10). */
    realBug: { project: string; url: string; license: string } | null;
    nextStep: { kind: 'exam' | 'lesson' | 'next'; url: string };
};

export function percent(rate: number | null): string {
    return rate === null ? '—' : `${Math.round(rate * 100)}%`;
}
