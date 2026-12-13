import { router } from '@inertiajs/react';
import type { Player } from '../../types';

/** The "Tema" menu of the top bar: Padrão, RPG or Matrix, saved in my profile. */
export default function ThemePicker({ player }: { player: Player }) {
    const choose = (theme: string) => router.put(player.themeUrl, { theme }, { preserveScroll: true });

    return (
        <details className="relative">
            <summary className="cursor-pointer list-none rounded-control border border-border px-3 py-1.5 text-xs text-header-fg-muted transition-colors hover:border-fg-subtle hover:text-header-fg">
                Tema
            </summary>
            <div role="group" aria-label="Tema" className="box-frame absolute right-0 z-30 mt-2 w-44 rounded-box bg-surface p-1 shadow-raised">
                {player.themes.map((theme) => (
                    <button
                        key={theme.value}
                        type="button"
                        aria-pressed={player.theme === theme.value}
                        onClick={() => choose(theme.value)}
                        className="flex w-full items-center justify-between rounded-control px-3 py-2 text-left text-sm text-fg transition-colors hover:bg-accent-subtle aria-pressed:font-semibold"
                    >
                        {theme.label}
                        {player.theme === theme.value && <span className="text-xs text-fg-subtle">atual</span>}
                    </button>
                ))}
            </div>
        </details>
    );
}
