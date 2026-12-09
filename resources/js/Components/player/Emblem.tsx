import type { ReactNode } from 'react';

type EmblemProps = {
    /** The TitlePosition value, e.g. "dev_2_early". */
    position: string;
    label: string;
    size?: number;
    glowing?: boolean;
};

// Original art (spec 8.7): a shield with one symbol per title, drawn in the RPG colors.
const symbols: Record<string, ReactNode> = {
    // Sprout: the very first steps.
    reading: <path d="M20 31V20m0 0c0-5-4-7-8-7 0 4 3 7 8 7zm0 0c0-4 3-7 7-7 0 4-3 7-7 7z" />,
    // Open book: learning the craft.
    dev_1_early: <path d="M11 15c3-1.5 6-1.5 9 0v13c-3-1.5-6-1.5-9 0zm9 0c3-1.5 6-1.5 9 0v13c-3-1.5-6-1.5-9 0" />,
    // Cross on a shield: the squire who protects the codebase.
    dev_1_late: <path d="M20 13v16m-6-8h12" />,
    // Crossed swords: the fighter.
    dev_2_early: <path d="M13 29l14-16m0 16L13 13m2 13l-3 3m16-3l3 3" />,
    // Star: the master.
    dev_2_late: <path d="M20 12l2.4 5 5.4.6-4 3.7 1.1 5.4-4.9-2.8-4.9 2.8 1.1-5.4-4-3.7 5.4-.6z" />,
    // Crown: the legend.
    dev_3: <path d="M12 27h16l1.5-11-5 4-4.5-7-4.5 7-5-4z" />,
    // AI track: a node, a network and a full architecture.
    ai_fundamentals: <path d="M20 16a4 4 0 1 1 0 8 4 4 0 0 1 0-8zm0-4v4m0 8v4m-8-8h4m8 0h4" />,
    ai_applied: <path d="M14 15a2 2 0 1 1 0 .1M26 15a2 2 0 1 1 0 .1M20 26a2 2 0 1 1 0 .1M15.5 16.5l3.5 8m5.5-8l-3.5 8M16 15h8" />,
    ai_architecture: <path d="M13 14h6v5h-6zm8 0h6v5h-6zm-4 9h6v5h-6zm-1-4v4m8-4v4" />,
};

/** The emblem of a title in the RPG mode. */
export default function Emblem({ position, label, size = 40, glowing = false }: EmblemProps) {
    return (
        <svg
            width={size}
            height={size * 1.1}
            viewBox="0 0 40 44"
            role="img"
            aria-label={`Emblema de ${label}`}
            className={`shrink-0 ${glowing ? 'animate-emblem-glow' : ''}`}
        >
            <path d="M20 2l16 6v12c0 11-7 18-16 22C11 38 4 31 4 20V8z" fill="#2a2147" stroke="var(--theme-accent, #e9c46a)" strokeWidth="2" />
            <path d="M20 7l12 4.5v8.7c0 8.2-5 13.5-12 16.6-7-3.1-12-8.4-12-16.6v-8.7z" fill="#3b2a6b" />
            <g fill="none" stroke="#f4e7c3" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                {symbols[position] ?? symbols.dev_2_late}
            </g>
        </svg>
    );
}
