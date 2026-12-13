import type { Player } from '../../types';
import Avatar from './Avatar';
import Emblem from './Emblem';
import XpBar from './XpBar';

/** Me in the header: name, title, level and the XP bar, linking to my profile. */
export default function PlayerChip({ player }: { player: Player }) {
    const isRpg = player.theme === 'rpg';

    return (
        <a href={player.profileUrl} className="flex items-center gap-3 rounded-control px-2 py-1 text-header-fg hover:bg-header-active" data-title-position={player.title.position}>
            {isRpg && (
                <div className="hidden w-48 whitespace-nowrap md:block">
                    <XpBar player={player} compact />
                </div>
            )}
            <div className="text-right leading-tight">
                <div className="text-[13px] font-semibold">{player.name}</div>
                {isRpg ? (
                    <div className="font-display text-xs font-bold tracking-wide text-[var(--theme-primary)]">{player.title.name}</div>
                ) : (
                    <div className="text-xs text-header-fg-muted">
                        {player.title.name} · {player.level}
                    </div>
                )}
            </div>
            {!isRpg && (
                <div className="hidden w-24 md:block">
                    <XpBar player={player} compact />
                </div>
            )}
            {isRpg ? <Emblem position={player.title.position} label={player.title.name} size={34} /> : <Avatar name={player.name} url={player.avatarUrl} />}
        </a>
    );
}
