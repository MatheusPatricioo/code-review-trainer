import type { TextareaHTMLAttributes } from 'react';

export default function TextArea({ className = '', ...props }: TextareaHTMLAttributes<HTMLTextAreaElement>) {
    return (
        <textarea
            className={`w-full rounded-control border border-border bg-surface-sunken px-3 py-2 text-sm leading-relaxed text-fg transition-colors placeholder:text-fg-subtle focus:border-focus focus:ring-3 focus:ring-focus-ring focus:outline-none rpg:border-2 ${className}`}
            {...props}
        />
    );
}
