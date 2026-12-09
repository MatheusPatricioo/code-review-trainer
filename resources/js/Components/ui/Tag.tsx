import type { ReactNode } from 'react';

/** A small label, such as the domain or the topic of a pull request. */
export default function Tag({ children }: { children: ReactNode }) {
    return <span className="rounded-md border border-border bg-surface-subtle px-2 py-0.5 text-xs font-medium text-fg">{children}</span>;
}
