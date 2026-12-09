import { parseDiff, type HunkData } from 'react-diff-view';

export type ChangeCount = { additions: number; deletions: number };

export function countHunkChanges(hunks: HunkData[]): ChangeCount {
    const changes = hunks.flatMap((hunk) => hunk.changes);

    return {
        additions: changes.filter((change) => change.type === 'insert').length,
        deletions: changes.filter((change) => change.type === 'delete').length,
    };
}

/** Lines added and removed in a unified diff text. */
export function countDiffChanges(diff: string): ChangeCount {
    return countHunkChanges(parseDiff(diff)[0]?.hunks ?? []);
}

/** The id of a file's section, so the file list can jump to it. */
export function fileAnchor(path: string): string {
    return `file-${path.replace(/[^A-Za-z0-9_-]/g, '-')}`;
}
