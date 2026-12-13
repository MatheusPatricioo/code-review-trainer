import type { SelectHTMLAttributes } from 'react';

type SelectProps = SelectHTMLAttributes<HTMLSelectElement> & { label: string };

/** A labeled select box. */
export default function Select({ label, id, className = '', children, ...props }: SelectProps) {
    return (
        <label htmlFor={id} className="flex flex-col gap-1 text-xs font-semibold text-fg-muted">
            {label}
            <select
                id={id}
                className={`h-9 min-w-36 rounded-control border border-border bg-surface px-2.5 text-sm font-normal text-fg focus:border-focus focus:ring-3 focus:ring-focus-ring focus:outline-none ${className}`}
                {...props}
            >
                {children}
            </select>
        </label>
    );
}
