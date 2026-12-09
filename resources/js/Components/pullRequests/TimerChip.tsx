import { formatTimer } from '../../hooks/useActiveTimer';

/** The active review time: it pauses when I stay idle or leave the tab. */
export default function TimerChip({ seconds }: { seconds: number }) {
    return (
        <span
            title="Tempo ativo: pausa quando você fica parado ou sai da aba"
            className="inline-flex h-10 items-center gap-1.5 rounded-full border border-border bg-surface px-3.5 font-mono text-sm font-semibold text-fg"
        >
            <svg width="14" height="14" viewBox="0 0 16 16" aria-hidden="true" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round">
                <circle cx="8" cy="9" r="6" />
                <path d="M8 6v3l2 1.5M6 1.5h4" />
            </svg>
            {formatTimer(seconds)}
        </span>
    );
}
