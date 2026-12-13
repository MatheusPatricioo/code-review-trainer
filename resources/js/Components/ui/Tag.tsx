import type { ReactNode } from 'react';

/** A small label, such as the domain or the topic of a pull request. */
export default function Tag({ children }: { children: ReactNode }) {
    return <span className="rounded-control border border-border px-2 py-0.5 font-mono text-xs text-fg-muted">{children}</span>;
}
