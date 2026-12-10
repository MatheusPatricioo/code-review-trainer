import { formatTimer } from '../../hooks/useActiveTimer';

/** The active review time: it pauses when I stay idle or leave the tab. */
export default function TimerChip({ seconds }: { seconds: number }) {
    return (
        <span
            title="Tempo ativo: pausa quando você fica parado ou sai da aba"
            aria-label={`Tempo de review: ${formatTimer(seconds)}`}
            className="inline-flex h-10 items-center rounded-control border border-border px-3 font-mono text-sm text-fg-muted tabular-nums rpg:border-2"
        >
            {formatTimer(seconds)}
        </span>
    );
}
