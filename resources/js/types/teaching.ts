export type MistakeParts = {
    whatWentWrong: string[];
    whyItMatters: string;
    whatToKnow: string[];
    howToRecognize: string[];
};

export type LessonProps = {
    lesson: { domain: string; topic: string; difficulty: number; round: number; status: 'in_progress' | 'mastered'; masteredOn: string | null };
    preparing: 'summary' | 'explanation' | 'exercises' | null;
    preparationError: string | null;
    summary: MistakeParts | null;
    explanation: { messages: string[]; reinforcement: string[] | null } | null;
    exercises: { ready: number; perRound: number; current: { position: number; url: string } | null };
    roundState: 'practicing' | 'mastered' | 'not_mastered';
    finalPullRequestUrl: string | null;
    urls: { prepareAgain: string; finalPullRequest: string; nextRound: string; nextPullRequest: string };
};

export type ExerciseProps = {
    lesson: { domain: string; topic: string };
    exercise: {
        position: number;
        perRound: number;
        difficulty: number;
        attempts: number;
        maxAttempts: number;
        attemptsLeft: number;
        kind: 'code' | 'write_test' | 'text';
        statement: string;
        readingCode: string | null;
        callExpression: string | null;
        buggyCode: string | null;
        draft: string;
        answerStatus: 'evaluating' | 'evaluated' | 'evaluation_failed' | null;
        isCorrect: boolean | null;
        feedback: string | null;
        evaluationError: string | null;
        failureOutput: string | null;
        over: boolean;
    };
    checkResult: { passed: boolean; syntaxOk: boolean; message: string; output: string } | null;
    solution: { expectedAnswer: string | null; text: string | null; code: string | null; fixedCode: string | null } | null;
    urls: { lesson: string; check: string; answer: string; evaluateAgain: string };
};

export type MistakeSummaryItem = MistakeParts & {
    id: number;
    title: string;
    scope: string | null;
    consolidated: boolean;
    date: string;
    overcome: boolean;
    lessonUrl: string | null;
    round: number | null;
    exercisePlan: string[] | null;
};

export type MistakesProps = {
    summaries: MistakeSummaryItem[];
    filter: { domain: string; topic: string; overcome: string };
    options: { domains: string[]; topics: string[] };
    url: string;
};
