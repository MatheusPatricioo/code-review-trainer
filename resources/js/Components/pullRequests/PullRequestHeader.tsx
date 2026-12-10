import type { ReactNode } from 'react';
import type { PullRequest } from '../../types';
import type { ChangeCount } from '../diff/diffStats';

type PullRequestHeaderProps = {
    pullRequest: PullRequest;
    changes: ChangeCount;
    /** The timer and the review button, on the right. */
    actions?: ReactNode;
};

const MAX_DIFFICULTY = 5;

/** Title, status and facts of a pull request, like the top of a GitHub pull request (a "mission" in the RPG mode). */
export default function PullRequestHeader({ pullRequest, changes, actions }: PullRequestHeaderProps) {
    const fileCount = pullRequest.files.length;

    return (
        <div className="flex flex-wrap items-start justify-between gap-6 pt-2">
            <div className="min-w-0 flex-[1_1_520px]">
                <p className="mb-3 font-mono text-xs tracking-wide text-fg-subtle rpg:font-display rpg:text-[10px] rpg:text-accent">
                    <span className="hidden rpg:inline">MISSÃO · </span>
                    DIFICULDADE {pullRequest.difficulty} DE {MAX_DIFFICULTY}
                </p>
                <h1 className="font-heading text-[28px] leading-tight font-semibold tracking-tight rpg:font-display rpg:text-xl rpg:leading-relaxed rpg:font-normal rpg:tracking-normal">
                    {pullRequest.title} <span className="font-normal text-fg-subtle">#{pullRequest.id}</span>
                </h1>
                <div className="mt-3 flex flex-wrap items-center gap-4 text-[13px] text-fg-muted">
                    <span className="inline-flex items-center gap-2 font-medium text-success">
                        <span aria-hidden="true" className="size-2 rounded-full bg-success rpg:rounded-none" />
                        Aberto
                    </span>
                    <span>
                        {fileCount} {fileCount === 1 ? 'arquivo' : 'arquivos'}
                    </span>
                    <span className="font-mono">
                        <span className="text-success">+{changes.additions}</span> <span className="text-danger">−{changes.deletions}</span>
                    </span>
                </div>
            </div>
            {actions !== undefined && <div className="relative flex items-center gap-3">{actions}</div>}
        </div>
    );
}
