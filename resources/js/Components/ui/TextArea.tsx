import type { TextareaHTMLAttributes } from 'react';

export default function TextArea({ className = '', ...props }: TextareaHTMLAttributes<HTMLTextAreaElement>) {
    return (
        <textarea
            className={`w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm leading-relaxed text-fg placeholder:text-fg-subtle focus:border-focus focus:ring-3 focus:ring-focus-ring focus:outline-none ${className}`}
            {...props}
        />
    );
}
