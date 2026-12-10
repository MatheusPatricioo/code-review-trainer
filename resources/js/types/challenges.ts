export type ChallengeStep = 'answer' | 'why' | 'evaluating' | 'failed' | 'evaluated';

export type ChallengeResult = {
    finalScore: number;
    answerScore: number;
    whyScore: number;
    passed: boolean;
    keyPoints: { text: string; covered: boolean }[];
    wrongStatements: string[];
    explanation: string;
    whyVerdict: string | null;
    whyExpectedAnswer: string;
    feedback: string | null;
    xp: { amount: number; reason: string; bonus: number; balanceAfter: number } | null;
    models: { generatedBy: string; validatedBy: string | null; evaluatedBy: string | null };
};

/** ConceptChallengePresenter. The answer key only comes in `result`, after the evaluation. */
export type ChallengeShowProps = {
    challenge: { id: number; type: string; domain: string; topic: string; level: string; difficulty: number; statement: string };
    step: ChallengeStep;
    answer: { answer: string; whyQuestion: string; whyAnswer: string | null } | null;
    error: string | null;
    result: ChallengeResult | null;
    urls: { answer: string; why: string | null; evaluateAgain: string | null; next: string };
};
