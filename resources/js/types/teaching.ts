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

/** Feature 12: how a code exercise is shown, with its one-sentence instruction and why it changed. */
export type ExerciseFormat = { value: 'blocks' | 'gaps' | 'skeleton' | 'free'; label: string; instruction: string; reason: string | null; easierOffer: string | null };

export type GapLine = { kind: 'code'; text: string } | { kind: 'gap'; index: number; indent: string };

export type ExerciseHelp = { step: number; canOpenNext: boolean; nextCost: number | null; spent: number; hint: string | null; everyWrongAnswers: number };

export type ExerciseProps = {
    lesson: { domain: string; topic: string };
    exercise: {
        position: number;
        perRound: number;
        difficulty: number;
        attempts: number;
        maxAttempts: number | null;
        attemptsLeft: number | null;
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
        format: ExerciseFormat | null;
        parsons: { pieces: { id: number; code: string }[]; lockedFirstId: number | null } | null;
        gaps: { template: GapLine[]; written: string[] } | null;
        help: ExerciseHelp | null;
    };
    checkResult: { passed: boolean; syntaxOk: boolean; message: string; output: string } | null;
    solution: { expectedAnswer: string | null; text: string | null; code: string | null; fixedCode: string | null } | null;
    urls: { lesson: string; check: string; answer: string; evaluateAgain: string; help: string; easierFormat: string };
    git: GitExercise | null;
};

/** Spec 3.2.1: the exercise answered with a pull request of mine. "active": it takes the place of the editor. */
export type GitExercise = {
    active: boolean;
    provider: string;
    repository: string;
    branch: string | null;
    answerPath: string;
    codePath: string | null;
    prepareUrl: string;
    submitUrl: string;
    submission: AuthorSubmission | null;
};

export type AuthorSubmission = {
    status: 'evaluating' | 'evaluated' | 'evaluation_failed';
    error: string | null;
    url: string;
    title: string;
    branch: string;
    branchProblem: string | null;
    sizeProblem: string | null;
    commits: { message: string; problem: string | null; describesChange: boolean | null }[];
    scores: { branch: number; commits: number; pullRequest: number } | null;
    feedback: string | null;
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
