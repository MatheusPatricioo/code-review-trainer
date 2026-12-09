import type { ReactNode } from 'react';
import type { PullRequest } from '../../types';
import Tag from '../ui/Tag';
import type { ChangeCount } from '../diff/diffStats';

type PullRequestHeaderProps = {
    pullRequest: PullRequest;
    changes: ChangeCount;
    /** The timer and the review button, on the right. */
    actions?: ReactNode;
};

const MAX_DIFFICULTY = 5;

function Stars({ difficulty }: { difficulty: number }) {
    // One glyph for all stars (not every font has "☆"): the missing ones are faded.
    return (
        <span aria-hidden="true" className="tracking-[2px]">
            {Array.from({ length: MAX_DIFFICULTY }, (_, index) => (
                <span key={index} className={index < difficulty ? '' : 'opacity-30'}>
                    ★
                </span>
            ))}
        </span>
    );
}

/** Title, status and facts of a pull request, like the top of a GitHub pull request (a "mission" in the RPG mode). */
export default function PullRequestHeader({ pullRequest, changes, actions }: PullRequestHeaderProps) {
    const fileCount = pullRequest.files.length;

    return (
        <div className="flex flex-wrap items-start justify-between gap-6">
            <div className="min-w-0 flex-[1_1_600px]">
                <p className="mb-1.5 hidden font-display text-xs font-bold tracking-[2px] text-accent rpg:block">
                    MISSÃO · DIFICULDADE <Stars difficulty={pullRequest.difficulty} />
                </p>
                <h1 className="font-heading text-[28px] leading-tight font-semibold tracking-tight">
                    {pullRequest.title} <span className="font-normal text-fg-subtle">#{pullRequest.id}</span>
                </h1>
                <div className="mt-3 flex flex-wrap items-center gap-2.5 text-sm text-fg-muted">
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-primary px-3 py-1 text-[13px] font-semibold text-on-primary rpg:bg-strong rpg:text-on-strong">
                        <svg width="14" height="14" viewBox="0 0 16 16" aria-hidden="true" fill="none" stroke="currentColor" strokeWidth="1.6">
                            <circle cx="5" cy="4" r="2" />
                            <circle cx="11" cy="12" r="2" />
                            <path d="M5 6v8M11 10V7a2 2 0 0 0-2-2H7" />
                        </svg>
                        Aberto
                    </span>
                    <Tag>{pullRequest.domain}</Tag>
                    <Tag>{pullRequest.topic}</Tag>
                    <span>
                        {fileCount} {fileCount === 1 ? 'arquivo' : 'arquivos'} ·{' '}
                        <span className="font-mono text-xs">
                            <span className="text-success">+{changes.additions}</span> <span className="text-danger">−{changes.deletions}</span>
                        </span>
                    </span>
                    <span className="rpg:hidden">
                        Dificuldade {pullRequest.difficulty} de {MAX_DIFFICULTY}
                    </span>
                </div>
            </div>
            {actions !== undefined && <div className="flex items-center gap-2.5">{actions}</div>}
        </div>
    );
}
