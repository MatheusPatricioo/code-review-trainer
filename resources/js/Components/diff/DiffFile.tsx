import { useMemo, useState, type ReactNode } from 'react';
import { Diff, Hunk, computeNewLineNumber, getChangeKey, parseDiff, type ChangeData, type GutterOptions, type ViewType } from 'react-diff-view';
import type { PullRequestFile } from '../../types';
import { countHunkChanges, fileAnchor } from './diffStats';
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
                className="rounded-md bg-primary px-1.5 font-bold leading-[18px] text-on-primary shadow-sm"
                onClick={(event) => onLineClick(computeNewLineNumber(change), event.shiftKey)}
            >
                +
            </button>
        );
    };

    const { additions, deletions } = countHunkChanges(hunks);

    return (
        <section id={fileAnchor(file.path)} className="scroll-mt-4 rounded-xl border border-frame bg-surface shadow-card">
            {/* No overflow-hidden on the section: it would stop the header from sticking while the diff scrolls. */}
            <header className="sticky top-0 z-10 flex flex-wrap items-center gap-3 rounded-t-xl border-b border-border bg-surface-subtle px-4 py-2.5 text-[13px]">
                <button
                    type="button"
                    aria-expanded={!collapsed}
                    aria-label={collapsed ? 'Mostrar o arquivo' : 'Esconder o arquivo'}
                    onClick={() => setCollapsed((value) => !value)}
                    className="grid size-6 place-items-center rounded-md text-fg-muted hover:bg-surface-sunken hover:text-fg"
                >
                    <svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" className={collapsed ? '-rotate-90' : ''}>
                        <path d="M4 6l4 4 4-4" stroke="currentColor" strokeWidth="1.6" fill="none" />
                    </svg>
                </button>
                <span className="font-mono font-semibold">{file.path}</span>
                <span className="rounded-full border border-border px-2 text-xs text-fg-muted">{statusLabels[file.status]}</span>
                <span className="font-mono text-xs font-semibold">
                    <span className="text-success">+{additions}</span> <span className="text-danger">−{deletions}</span>
                </span>
                {onLineClick !== undefined && <span className="ml-auto text-xs text-fg-muted">Clique no "+" da linha para comentar · Shift + clique estende</span>}
            </header>

            {!collapsed && parsed !== null && (
                <div className="overflow-x-auto rounded-b-xl py-1">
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
