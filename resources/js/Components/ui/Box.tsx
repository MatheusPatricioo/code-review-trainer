import type { ReactNode } from 'react';

type BoxProps = {
    title?: ReactNode;
    actions?: ReactNode;
    children: ReactNode;
    className?: string;
};

/** The bordered box GitHub uses for most content. */
export default function Box({ title, actions, children, className = '' }: BoxProps) {
    return (
        <section className={`rounded-md border border-border bg-canvas ${className}`}>
            {title !== undefined && (
                <header className="flex items-center justify-between gap-4 rounded-t-md border-b border-border bg-canvas-subtle px-4 py-3">
                    <h2 className="font-semibold">{title}</h2>
                    {actions}
                </header>
            )}
            <div className="p-4">{children}</div>
        </section>
    );
}
