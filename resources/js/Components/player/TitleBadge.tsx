import type { Player } from '../../types';
import Emblem from './Emblem';

/** My title next to my name (spec 8.7): a discreet pill in the neutral theme, an emblem and the title font in the RPG mode. */
export default function TitleBadge({ player }: { player: Player }) {
    if (player.theme === 'rpg') {
        return (
            <span className="inline-flex items-center gap-2" data-title-position={player.title.position}>
                <Emblem position={player.title.position} label={player.title.name} size={28} />
                <span className="font-display text-sm font-bold tracking-wide text-[var(--theme-primary)]">{player.title.name}</span>
            </span>
        );
    }

    return (
        <span
            className="inline-flex items-center rounded-full border border-[var(--theme-border)] bg-accent-subtle px-3 py-0.5 text-[13px] font-semibold text-[var(--theme-primary)]"
            data-title-position={player.title.position}
        >
            {player.title.name}
        </span>
    );
}
