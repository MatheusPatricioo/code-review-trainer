import { Head, usePage } from '@inertiajs/react';
import { useEffect, type ReactNode } from 'react';
import type { NavigationLink, Player, SharedProps } from '../types';
import PlayerChip from './player/PlayerChip';
import TitleUpNotice from './player/TitleUpNotice';
import Alert from './ui/Alert';
import Logo from './ui/Logo';

type AppLayoutProps = {
    title: string;
    children: ReactNode;
};

/** A link is active on its own page and on the pages under it ("/pull-requests" on "/pull-requests/3"). */
function isActive(link: NavigationLink, currentPath: string): boolean {
    const linkPath = new URL(link.url).pathname;

    return currentPath === linkPath || (linkPath !== '/' && currentPath.startsWith(`${linkPath}/`));
}

/** The theme goes on <html>, so the page background follows it too; the config colors become CSS variables. */
function useTheme(player: Player): void {
    useEffect(() => {
        const root = document.documentElement;
        root.dataset.theme = player.theme;
        Object.entries(player.colors).forEach(([name, color]) => root.style.setProperty(`--theme-${name}`, color));
    }, [player.theme, player.colors]);
}

function NavLink({ link, active }: { link: NavigationLink; active: boolean }) {
    return (
        <a
            href={link.url}
            aria-current={active ? 'page' : undefined}
            className={`rounded-lg px-3 py-2 transition-colors ${
                active ? 'bg-header-active text-header-fg shadow-[inset_0_-2px_0_var(--color-brand)]' : 'text-header-fg-muted hover:text-header-fg'
            }`}
        >
            {link.label}
        </a>
    );
}

export default function AppLayout({ title, children }: AppLayoutProps) {
    const { props, url } = usePage<SharedProps>();
    const { appName, navigation, flash, player } = props;
    const currentPath = url.split('?')[0];
    useTheme(player);

    return (
        <>
            <Head title={title} />
            <header className="border-b border-header rpg:border-frame bg-header">
                {/* Plain links: some screens are still Blade, and an Inertia visit can only open Inertia pages. */}
                <nav className="mx-auto flex min-h-16 max-w-7xl flex-wrap items-center gap-x-6 gap-y-2 px-5 py-2">
                    <a href="/" className="flex items-center gap-2.5 text-header-fg">
                        <Logo />
                        <span className="font-display text-[17px] font-bold tracking-tight">{appName}</span>
                    </a>
                    <div className="flex flex-wrap items-center gap-1 text-sm">
                        {navigation.main.map((link) => (
                            <NavLink key={link.url} link={link} active={isActive(link, currentPath)} />
                        ))}
                        <details className="relative">
                            <summary className="cursor-pointer list-none rounded-lg px-3 py-2 text-header-fg-muted hover:text-header-fg">Mais ▾</summary>
                            <div className="absolute left-0 z-30 mt-1 w-48 rounded-xl border border-border bg-surface p-1 shadow-raised">
                                {navigation.more.map((link) => (
                                    <a key={link.url} href={link.url} className="block rounded-lg px-3 py-2 text-fg hover:bg-surface-subtle">
                                        {link.label}
                                    </a>
                                ))}
                            </div>
                        </details>
                    </div>
                    <div className="ml-auto">
                        <PlayerChip player={player} />
                    </div>
                </nav>
            </header>

            <main className="mx-auto max-w-7xl space-y-5 px-5 py-7">
                <TitleUpNotice player={player} />
                {flash.status && <Alert>{flash.status}</Alert>}
                {flash.error && <Alert tone="danger">{flash.error}</Alert>}
                {children}
            </main>
        </>
    );
}
