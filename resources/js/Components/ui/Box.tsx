import type { ReactNode } from 'react';

type BoxProps = {
    title?: ReactNode;
    actions?: ReactNode;
    children: ReactNode;
    className?: string;
    /** Takes the padding off the body, for content that goes edge to edge (a diff, a list). */
    flush?: boolean;
};

/** A card on the page. In the RPG mode its frame gets the theme border. */
export default function Box({ title, actions, children, className = '', flush = false }: BoxProps) {
    return (
        <section className={`overflow-hidden rounded-xl border border-frame bg-surface shadow-card ${className}`}>
            {title !== undefined && (
                <header className="flex items-center justify-between gap-4 border-b border-border bg-surface-subtle px-4 py-3">
                    <h2 className="font-display text-[15px] font-semibold">{title}</h2>
                    {actions}
                </header>
            )}
            <div className={flush ? '' : 'p-4'}>{children}</div>
        </section>
    );
}
