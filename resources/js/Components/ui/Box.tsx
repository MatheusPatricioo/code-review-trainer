import type { ReactNode } from 'react';

type BoxProps = {
    title?: ReactNode;
    actions?: ReactNode;
    children: ReactNode;
    className?: string;
    /** Takes the padding off the body, for content that goes edge to edge (a diff, a list). */
    flush?: boolean;
};

/** A box on the page: a thin frame, or a double-border dialog box in the RPG mode. */
export default function Box({ title, actions, children, className = '', flush = false }: BoxProps) {
    return (
        <section className={`box-frame overflow-hidden rounded-box bg-surface ${className}`}>
            {title !== undefined && (
                <header className="flex items-center justify-between gap-4 border-b border-border px-4 py-3">
                    <h2 className="font-display text-[15px] font-semibold rpg:font-normal rpg:text-accent">{title}</h2>
                    {actions}
                </header>
            )}
            <div className={flush ? '' : 'p-4'}>{children}</div>
        </section>
    );
}
