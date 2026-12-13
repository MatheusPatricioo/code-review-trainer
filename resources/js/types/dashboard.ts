import type { Option } from './index';

export type DashboardFilter = {
    track: string;
    level: string | null;
    domain: string | null;
    period: number | null;
};

export type TimelinePoint = {
    label: string;
    score: number;
    movingAverage: number;
    speedRatio: number;
    detectionRate: number | null;
    falsePositives: number;
};

export type WeakTopic = {
    domain: string;
    topic: string;
    averageScore: number;
    correctCount: number;
    wrongCount: number;
};

export type NamedRate = { name: string; rate: number };

export type PromotionCriterion = {
    label: string;
    value: string;
    target: string;
    met: boolean;
    /** From 0 to 1: how close the criterion is to being met. */
    progress: number;
};

export type LevelProgress = {
    level: string;
    mode: string;
    difficulty: number;
    maxDifficulty: number;
    focusDomains: string[];
    settingsUrl: string;
    demotionWarning: string | null;
    promotion: { reviewCount: number; window: number; criteria: PromotionCriterion[] };
    examRequirement: string;
    exam: { state: 'locked' | 'unlocked' | 'early'; reviewsMissing: number; startUrl: string; examsUrl: string };
    changes: { date: string; from: string; to: string; reason: string; url: string }[];
};

/** Props of Progress/Dashboard (DashboardPagePresenter). */
export type DashboardProps = {
    filter: DashboardFilter;
    filterOptions: { tracks: Option[]; levels: Option[]; domains: string[]; periods: number[] };
    evaluationWarning: { agreement: number; minimum: number; auditsUrl: string } | null;
    summary: {
        reviewCount: number;
        streakDays: number;
        averageTime: string | null;
        verdictAccuracy: number | null;
        severityAccuracy: number | null;
        evaluationAgreement: number | null;
    };
    timeline: TimelinePoint[];
    domainScores: { domain: string; averageScore: number }[];
    weakTopics: WeakTopic[];
    reading: { averageDurationSeconds: number; byType: NamedRate[]; byConstruct: NamedRate[] } | null;
    /** Feature 12: the format and the result of each code exercise. */
    exerciseFormats: {
        byFormat: { format: string; label: string; count: number; rightRate: number }[];
        timeline: { index: number; level: number; label: string; right: boolean }[];
    } | null;
    /** Spec 3.2.1: my averages as the author of a pull request, from 0 to 10. */
    authorWorkflow: { count: number; branch: number; commits: number; pullRequest: number } | null;
    xpHistory: { label: string; balance: number }[];
    levelProgress: LevelProgress;
    /** The track I train in; the filter can show the other one. */
    activeTrack: string;
    urls: { dashboard: string; newPullRequest: string; next: string; switchTrack: string; mistakes: string; profile: string };
};
