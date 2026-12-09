export type Severity = 'blocker' | 'major' | 'minor' | 'nit';

export type DraftComment = {
    id: number;
    file: string;
    lineStart: number;
    lineEnd: number;
    severity: Severity;
    body: string;
    suggestedFix: string;
};
