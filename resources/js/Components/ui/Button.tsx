import type { ButtonHTMLAttributes } from 'react';

type ButtonVariant = 'primary' | 'secondary' | 'danger';

type ButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & {
    variant?: ButtonVariant;
};

const variantClasses: Record<ButtonVariant, string> = {
    primary: 'border-black/10 bg-success text-white hover:bg-success-hover',
    secondary: 'border-border bg-canvas-subtle text-fg hover:bg-border-muted/50',
    danger: 'border-border bg-canvas-subtle text-danger hover:border-danger hover:bg-danger hover:text-white',
};

export default function Button({ variant = 'secondary', className = '', type = 'button', ...props }: ButtonProps) {
    return (
        <button
            type={type}
            className={`inline-flex items-center gap-2 rounded-md border px-4 py-1.5 text-sm font-medium transition-colors disabled:cursor-not-allowed disabled:opacity-60 ${variantClasses[variant]} ${className}`}
            {...props}
        />
    );
}
