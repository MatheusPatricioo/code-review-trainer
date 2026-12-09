import { useMemo, useState, type ReactNode } from 'react';
import {
    Diff,
    Hunk,
    computeNewLineNumber,
    getChangeKey,
    parseDiff,
    type ChangeData,
    type GutterOptions,
    type HunkData,
    type ViewType,
} from 'react-diff-view';
import type { PullRequestFile } from '../../types';
import { highlightHunks } from './highlight';

type DiffFileProps = {
    file: PullRequestFile;
    language: string;
    viewType: ViewType;
    /** Lines of the file after the change, highlighted in yellow (answer key issues). */
    highlightedLines?: number[];
    /** Lines of the file after the change, shown as selected (lines a comment covers). */
    selectedLines?: number[];
    /** Content shown under a line of the file after the change, such as comments. */
    widgets?: Map<number, ReactNode>;
    /** Turns on the "+" button of each line that exists after the change. */
    onLineClick?: (line: number, extendSelection: boolean) => void;
};

const statusLabels: Record<PullRequestFile['status'], string> = {
    added: 'novo',
    modified: 'modificado',
    deleted: 'apagado',
};

function countChanges(hunks: HunkData[]): { additions: number; deletions: number } {
    const changes = hunks.flatMap((hunk) => hunk.changes);

    return {
        additions: changes.filter((change) => change.type === 'insert').length,
        deletions: changes.filter((change) => change.type === 'delete').length,
    };
}

/** One file of a pull request as GitHub shows it: a header with the path and the diff below. */
export default function DiffFile({ file, language, viewType, highlightedLines = [], selectedLines = [], widgets, onLineClick }: DiffFileProps) {
    const [collapsed, setCollapsed] = useState(file.status === 'deleted');
    const parsed = useMemo(() => parseDiff(file.diff)[0] ?? null, [file.diff]);
    const hunks = useMemo(() => parsed?.hunks ?? [], [parsed]);
    const tokens = useMemo(() => highlightHunks(hunks, language), [hunks, language]);

    const keyByNewLine = useMemo(() => {
        const keys = new Map<number, string>();
        hunks.forEach((hunk) =>
            hunk.changes.forEach((change) => {
                if (change.type !== 'delete') {
                    keys.set(computeNewLineNumber(change), getChangeKey(change));
                }
            }),
        );

        return keys;
    }, [hunks]);

    const keysOf = (lines: number[]): string[] => lines.flatMap((line) => keyByNewLine.get(line) ?? []);
    const highlightedKeys = new Set(keysOf(highlightedLines));

    const widgetsByKey: Record<string, ReactNode> = {};
    widgets?.forEach((content, line) => {
        const key = keyByNewLine.get(line);
        if (key !== undefined) {
            widgetsByKey[key] = content;
        }
    });

    const renderGutter = ({ change, side, renderDefault, inHoverState }: GutterOptions) => {
        const canComment = onLineClick !== undefined && change.type !== 'delete' && side === 'new';
        if (!canComment || !inHoverState) {
            return renderDefault();
        }

        return (
            <button
                type="button"
                aria-label={`Comentar na linha ${computeNewLineNumber(change)}`}
                className="rounded bg-accent px-1.5 font-bold leading-4 text-white"
                onClick={(event) => onLineClick(computeNewLineNumber(change), event.shiftKey)}
            >
                +
            </button>
        );
    };

    const { additions, deletions } = countChanges(hunks);

    return (
        <section className="overflow-hidden rounded-md border border-border bg-surface">
            <header className="sticky top-0 z-10 flex items-center gap-3 border-b border-border bg-surface-subtle px-4 py-2">
                <button
                    type="button"
                    aria-expanded={!collapsed}
                    aria-label={collapsed ? 'Mostrar o arquivo' : 'Esconder o arquivo'}
                    onClick={() => setCollapsed((value) => !value)}
                    className="text-fg-muted hover:text-fg"
                >
                    {collapsed ? '▸' : '▾'}
                </button>
                <span className="font-mono text-xs font-semibold">{file.path}</span>
                <span className="rounded-full border border-border px-2 text-xs text-fg-muted">{statusLabels[file.status]}</span>
                <span className="ml-auto font-mono text-xs">
                    <span className="text-success">+{additions}</span> <span className="text-danger">−{deletions}</span>
                </span>
            </header>

            {!collapsed && parsed !== null && (
                <div className="overflow-x-auto">
                    <Diff
                        viewType={viewType}
                        diffType={parsed.type}
                        hunks={hunks}
                        tokens={tokens}
                        widgets={widgetsByKey}
                        selectedChanges={keysOf(selectedLines)}
                        renderGutter={renderGutter}
                        generateLineClassName={({ changes, defaultGenerate }: { changes: ChangeData[]; defaultGenerate: () => string }) =>
                            changes.some((change) => highlightedKeys.has(getChangeKey(change)))
                                ? `${defaultGenerate()} diff-line-issue`
                                : defaultGenerate()
                        }
                    >
                        {(diffHunks) => diffHunks.map((hunk) => <Hunk key={hunk.content} hunk={hunk} />)}
                    </Diff>
                </div>
            )}
            {!collapsed && parsed === null && <p className="p-4 text-fg-muted">Sem mudanças neste arquivo.</p>}
        </section>
    );
}
