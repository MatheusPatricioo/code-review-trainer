/** A choice of a select box or a group of buttons. */
export type Option = { value: string; label: string };

export type FlashMessages = {
    status: string | null;
    error: string | null;
};

export type NavigationLink = {
    label: string;
    url: string;
};

export type Navigation = {
    main: NavigationLink[];
    more: NavigationLink[];
};

export type TitleSummary = {
    name: string;
    /** The TitlePosition value, e.g. "dev_1_late": it picks the emblem. */
    position: string;
};

export type Theme = 'neutral' | 'rpg' | 'matrix';

export type ThemeColors = {
    primary: string;
    accent: string;
    border: string;
    bar: string;
};

export type XpBarSummary = {
    balance: number;
    size: number;
    percent: number;
    full: boolean;
};

/** Me, as the header shows me (PlayerPresenter). */
export type Player = {
    name: string;
    avatarUrl: string | null;
    profileUrl: string;
    /** The active track: "main" or "ai". */
    track: 'main' | 'ai';
    level: string;
    difficulty: number;
    theme: Theme;
    /** The choices of the "Tema" picker and where to send the choice. */
    themes: { value: Theme; label: string }[];
    themeUrl: string;
    title: TitleSummary;
    nextTitle: TitleSummary | null;
    justMovedUp: boolean;
    colors: ThemeColors;
    xp: XpBarSummary;
};

/** Props shared with every page by HandleInertiaRequests. */
export type SharedProps = {
    appName: string;
    csrfToken: string;
    flash: FlashMessages;
    navigation: Navigation;
    player: Player;
    /** The lesson between me and the next pull request (PendingLessonPresenter). */
    pendingLesson: { topic: string; url: string; started: boolean } | null;
    /** The screen name of each domain key (config/domain_labels.php). */
    domainLabels: Record<string, string>;
    errors: Record<string, string>;
};

export type PullRequestFile = {
    path: string;
    status: 'added' | 'modified' | 'deleted';
    diff: string;
};

export type PullRequest = {
    id: number;
    title: string;
    description: string;
    difficulty: number;
    language: string;
    files: PullRequestFile[];
    /** Only for a pull request that changes the training codebase (feature 10). */
    codebase: Codebase | null;
};

export type Codebase = { modules: string[]; paths: string[]; fileUrl: string };

/** The Git box of a pull request page (feature 11). */
export type GitPullRequest = {
    provider: string;
    url: string | null;
    publishUrl: string;
    fetchReviewUrl: string;
};
