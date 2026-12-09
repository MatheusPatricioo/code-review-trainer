import type { ButtonHTMLAttributes } from 'react';

export type ButtonVariant = 'primary' | 'secondary' | 'danger' | 'strong' | 'ghost';
type ButtonSize = 'sm' | 'md';

type ButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & {
    variant?: ButtonVariant;
    size?: ButtonSize;
};

const variantClasses: Record<ButtonVariant, string> = {
    primary: 'border-transparent bg-primary text-on-primary shadow-sm hover:bg-primary-hover',
    secondary: 'border-border bg-surface text-fg hover:bg-surface-subtle',
    danger: 'border-border bg-surface text-danger hover:border-danger hover:bg-danger-subtle',
    strong: 'border-transparent bg-strong text-on-strong hover:opacity-90',
    ghost: 'border-transparent bg-transparent text-fg-muted hover:bg-surface-subtle hover:text-fg',
};

const sizeClasses: Record<ButtonSize, string> = {
    sm: 'h-8 px-3 text-[13px]',
    md: 'h-10 px-4 text-sm',
};

export default function Button({ variant = 'secondary', size = 'md', className = '', type = 'button', ...props }: ButtonProps) {
    return (
        <button
            type={type}
            className={`inline-flex items-center justify-center gap-2 rounded-lg border font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus disabled:cursor-not-allowed disabled:opacity-60 ${variantClasses[variant]} ${sizeClasses[size]} ${className}`}
            {...props}
        />
    );
}
