export type FlashMessages = {
    status: string | null;
    error: string | null;
};

export type NavigationLink = {
    label: string;
    url: string;
};

/** Props shared with every page by HandleInertiaRequests. */
export type SharedProps = {
    appName: string;
    csrfToken: string;
    flash: FlashMessages;
    navigation: NavigationLink[];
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
    domain: string;
    topic: string;
    language: string;
    files: PullRequestFile[];
};
