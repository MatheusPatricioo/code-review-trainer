import { useState } from 'react';
import type { Player } from '../../types';
import Button from '../ui/Button';
import Emblem from './Emblem';

/**
 * Shown once when I move up a title (spec 8.7): a short card in the neutral theme, the emblem with a glow in the RPG mode.
 * The server marks the title as seen when it shares it, so a reload does not show it again.
 */
export default function TitleUpNotice({ player }: { player: Player }) {
    const [open, setOpen] = useState(player.justMovedUp);

    if (!open) {
        return null;
    }

    const isRpg = player.theme === 'rpg';

    return (
        <div
            role="status"
            className="animate-title-up flex flex-wrap items-center gap-4 rounded-xl bg-header px-5 py-4 text-header-fg shadow-raised rpg:border rpg:border-[var(--theme-accent)] rpg:bg-[radial-gradient(260px_120px_at_70px_50%,#3b2a6b,#1a1629)]"
        >
            {isRpg ? (
                <Emblem position={player.title.position} label={player.title.name} size={50} glowing />
            ) : (
                <svg width="36" height="36" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 4l7 8h-4v8H9v-8H5z" className="fill-brand" />
                </svg>
            )}
            <div>
                {isRpg && <div className="font-display text-xs font-bold tracking-[2px] text-[var(--theme-primary)]">NOVO TÍTULO</div>}
                <div className={isRpg ? 'font-display text-[22px] font-bold' : 'font-display text-lg font-semibold'}>
                    {isRpg ? player.title.name : `Novo título: ${player.title.name}`}
                </div>
                <div className="text-[13px] text-header-fg-muted">
                    {player.level}, dificuldade {player.difficulty}
                </div>
            </div>
            <Button variant="primary" size="sm" className="ml-auto" onClick={() => setOpen(false)}>
                Continuar
            </Button>
        </div>
    );
}
