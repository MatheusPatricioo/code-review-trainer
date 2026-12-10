import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, type ReactNode } from 'react';
import type { NavigationLink, Player, SharedProps } from '../types';
import PlayerChip from './player/PlayerChip';
import ThemePicker from './player/ThemePicker';
import TitleUpNotice from './player/TitleUpNotice';
import Alert from './ui/Alert';

type AppLayoutProps = {
    title: string;
    children: ReactNode;
};

/** A link is active on its own page and on the pages under it ("/pull-requests" on "/pull-requests/3"). */
function isActive(link: NavigationLink, currentPath: string): boolean {
    const linkPath = new URL(link.url).pathname;

    return currentPath === linkPath || (linkPath !== '/' && currentPath.startsWith(`${linkPath}/`));
}

/** "Code Review Trainer" as a path, "code/review/trainer", with the slashes in the accent color. */
function Wordmark({ appName }: { appName: string }) {
    const words = appName.toLowerCase().split(' ');

    return (
        <span className="font-mono text-sm font-semibold tracking-tight rpg:font-display rpg:text-xs rpg:font-normal">
            {words.map((word, index) => (
                <span key={word}>
                    {index > 0 && <span className="text-accent">/</span>}
                    {word}
                </span>
            ))}
        </span>
    );
}

/** The theme goes on <html>, so the page background follows it too; the config colors become CSS variables. */
function useTheme(player: Player): void {
    useEffect(() => {
        const root = document.documentElement;
        root.dataset.theme = player.theme;
        Object.entries(player.colors).forEach(([name, color]) => root.style.setProperty(`--theme-${name}`, color));
    }, [player.theme, player.colors]);
}

/**
 * Back/forward, the browser cache and a tab left open show a saved copy of the page, with the theme and XP of
 * back then: ask the server for the current player again.
 */
function useFreshPlayer(): void {
    useEffect(() => {
        const refresh = () => router.reload({ only: ['player'], preserveErrors: true });
        const onVisible = () => document.visibilityState === 'visible' && refresh();
        const onPageshow = (event: PageTransitionEvent) => event.persisted && refresh();
        const stopListening = router.on('navigate', (event) => event.detail.type === 'history' && refresh());
        document.addEventListener('visibilitychange', onVisible);
        window.addEventListener('pageshow', onPageshow);

        return () => {
            stopListening();
            document.removeEventListener('visibilitychange', onVisible);
            window.removeEventListener('pageshow', onPageshow);
        };
    }, []);
}

function NavLink({ link, active }: { link: NavigationLink; active: boolean }) {
    return (
        <a
            href={link.url}
            aria-current={active ? 'page' : undefined}
            className={`border-b-2 py-1 transition-colors ${active ? 'border-mark text-header-fg' : 'border-transparent text-header-fg-muted hover:text-header-fg'}`}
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
    useFreshPlayer();

    return (
        <>
            <Head title={title} />
            <header className="border-b border-border bg-header rpg:border-b-2">
                {/* Plain links: some screens are still Blade, and an Inertia visit can only open Inertia pages. */}
                <nav className="mx-auto flex min-h-14 max-w-7xl flex-wrap items-center gap-x-8 gap-y-2 px-5 py-2">
                    <a href="/" className="text-header-fg">
                        <Wordmark appName={appName} />
                    </a>
                    <div className="flex flex-wrap items-center gap-x-6 gap-y-1 text-sm">
                        {navigation.main.map((link) => (
                            <NavLink key={link.url} link={link} active={isActive(link, currentPath)} />
                        ))}
                        <details className="relative">
                            <summary className="cursor-pointer list-none py-1 text-header-fg-muted hover:text-header-fg">Mais ▾</summary>
                            <div className="box-frame absolute left-0 z-30 mt-2 w-48 rounded-box bg-surface-subtle p-1 shadow-raised">
                                {navigation.more.map((link) => (
                                    <a key={link.url} href={link.url} className="block rounded-control px-3 py-2 text-fg hover:bg-surface">
                                        {link.label}
                                    </a>
                                ))}
                            </div>
                        </details>
                    </div>
                    <div className="ml-auto flex items-center gap-4">
                        <PlayerChip player={player} />
                        <ThemePicker player={player} />
                    </div>
                </nav>
            </header>

            <main className="mx-auto max-w-7xl space-y-6 px-5 py-8">
                <TitleUpNotice player={player} />
                {flash.status && <Alert>{flash.status}</Alert>}
                {flash.error && <Alert tone="danger">{flash.error}</Alert>}
                {children}
            </main>
        </>
    );
}
