import type { Player } from '../../types';

type XpBarProps = {
    player: Player;
    /** The header version: thin, on the dark header, without the explanation line. */
    compact?: boolean;
};

function Track({ percent, compact }: { percent: number; compact: boolean }) {
    const trackClasses = compact ? 'h-1.5 bg-header-track rpg:h-2' : 'h-2 bg-border rpg:h-3 rpg:bg-surface-sunken';

    return (
        <div
            className={`overflow-hidden rounded-full rpg:rounded-none rpg:border-2 rpg:border-frame ${trackClasses}`}
            role="progressbar"
            aria-label="Progresso no nível"
            aria-valuemin={0}
            aria-valuemax={100}
            aria-valuenow={percent}
        >
            <div
                className="animate-bar-fill h-full rounded-full bg-[var(--theme-bar)] rpg:rounded-none"
                style={{ width: `${percent}%` }}
            />
        </div>
    );
}

/**
 * Progress in the level (spec 8.8). Neutral: a discreet bar with the percentage. RPG: the numbers (320/500 XP), the next
 * title and a square, framed bar.
 */
export default function XpBar({ player, compact = false }: XpBarProps) {
    const { xp, nextTitle } = player;
    const missing = Math.max(xp.size - xp.balance, 0);
    const examNote = xp.full ? 'Barra cheia: a prova de nível está liberada.' : null;

    if (player.theme === 'rpg') {
        return (
            <div>
                <div className={`flex items-baseline justify-between gap-3 ${compact ? 'mb-1 text-[11px] text-header-fg-muted' : 'mb-2 text-[13px] text-fg-muted'}`}>
                    <span className={`font-mono font-semibold ${compact ? 'text-header-fg' : 'text-fg'}`}>
                        {xp.balance}/{xp.size} XP
                    </span>
                    {nextTitle !== null && compact && <span>{`${nextTitle.name} em ${missing}`}</span>}
                    {nextTitle !== null && !compact && (
                        <span>
                            Próximo: <b className="font-display text-accent">{nextTitle.name}</b>
                        </span>
                    )}
                </div>
                <Track percent={xp.percent} compact={compact} />
                {!compact && <p className="mt-1.5 text-xs text-fg-muted">{examNote ?? `Faltam ${missing} XP · barra cheia libera a prova de nível`}</p>}
            </div>
        );
    }

    return (
        <div>
            {!compact && (
                <div className="mb-2 flex justify-between text-sm">
                    <span className="font-semibold">Progresso no nível</span>
                    <span className="text-fg-muted">{xp.percent}%</span>
                </div>
            )}
            <Track percent={xp.percent} compact={compact} />
            {compact && <p className="mt-1 text-[11px] text-header-fg-muted">{xp.percent}% do nível</p>}
            {!compact && examNote !== null && <p className="mt-1.5 text-xs text-fg-muted">{examNote}</p>}
        </div>
    );
}
