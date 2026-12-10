import type { ButtonHTMLAttributes } from 'react';

export type ButtonVariant = 'primary' | 'secondary' | 'danger' | 'strong' | 'ghost';
type ButtonSize = 'sm' | 'md';

type ButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & {
    variant?: ButtonVariant;
    size?: ButtonSize;
};

const variantClasses: Record<ButtonVariant, string> = {
    primary: 'border-primary bg-primary text-on-primary hover:bg-primary-hover',
    secondary: 'border-border bg-transparent text-fg hover:border-fg-subtle',
    danger: 'border-border bg-transparent text-danger hover:border-danger hover:bg-danger-subtle',
    strong: 'border-transparent bg-strong text-on-strong hover:opacity-90',
    ghost: 'border-transparent bg-transparent text-fg-muted hover:bg-surface-subtle hover:text-fg',
};

const sizeClasses: Record<ButtonSize, string> = {
    sm: 'h-8 px-3 text-[13px] rpg:text-[11px]',
    md: 'h-10 px-4 text-sm rpg:text-xs',
};

/** The button look, also for links that act as buttons (<a className={buttonClasses('primary')}>). */
export function buttonClasses(variant: ButtonVariant = 'secondary', size: ButtonSize = 'md'): string {
    return `inline-flex items-center justify-center gap-2 rounded-control border font-semibold shadow-press transition-[background-color,border-color,transform,box-shadow] duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus active:translate-y-px disabled:cursor-not-allowed disabled:opacity-50 disabled:active:translate-y-0 rpg:border-2 rpg:font-display rpg:font-normal rpg:active:translate-y-1 rpg:active:shadow-none matrix:uppercase matrix:tracking-wider ${variantClasses[variant]} ${sizeClasses[size]}`;
}

export default function Button({ variant = 'secondary', size = 'md', className = '', type = 'button', ...props }: ButtonProps) {
    return <button type={type} className={`${buttonClasses(variant, size)} ${className}`} {...props} />;
}
