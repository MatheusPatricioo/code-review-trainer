import type { TextareaHTMLAttributes } from 'react';

export default function TextArea({ className = '', ...props }: TextareaHTMLAttributes<HTMLTextAreaElement>) {
    return (
        <textarea
            className={`w-full rounded-md border border-border bg-canvas px-3 py-2 text-sm shadow-inner focus:border-accent focus:outline-2 focus:outline-accent/30 ${className}`}
            {...props}
        />
    );
}
