import { usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import type { SharedProps } from '../../types';
import Button, { type ButtonVariant } from './Button';

type PlainPostFormProps = {
    action: string;
    label: ReactNode;
    loadingLabel?: string;
    variant?: ButtonVariant;
    size?: 'sm' | 'md';
    /** Extra form fields, sent as hidden inputs (e.g. the topic to train). */
    fields?: Record<string, string>;
};

/**
 * A full page POST, for actions that may land on a screen still in Blade (an Inertia visit can only open Inertia pages).
 * Goes away once every screen is in React.
 */
export default function PlainPostForm({ action, label, loadingLabel, variant = 'primary', size = 'md', fields = {} }: PlainPostFormProps) {
    const { csrfToken } = usePage<SharedProps>().props;
    const [submitting, setSubmitting] = useState(false);

    return (
        <form method="post" action={action} onSubmit={() => setSubmitting(true)}>
            <input type="hidden" name="_token" value={csrfToken} />
            {Object.entries(fields).map(([name, value]) => (
                <input key={name} type="hidden" name={name} value={value} />
            ))}
            <Button type="submit" variant={variant} size={size} disabled={submitting}>
                {submitting && loadingLabel ? loadingLabel : label}
            </Button>
        </form>
    );
}
