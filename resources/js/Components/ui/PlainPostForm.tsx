import { usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import type { SharedProps } from '../../types';
import Button from './Button';

type PlainPostFormProps = {
    action: string;
    label: ReactNode;
    loadingLabel?: string;
    variant?: 'primary' | 'secondary' | 'danger';
};

/**
 * A full page POST, for actions that may land on a screen still in Blade (an Inertia visit can only open Inertia pages).
 * Goes away once every screen is in React.
 */
export default function PlainPostForm({ action, label, loadingLabel, variant = 'primary' }: PlainPostFormProps) {
    const { csrfToken } = usePage<SharedProps>().props;
    const [submitting, setSubmitting] = useState(false);

    return (
        <form method="post" action={action} onSubmit={() => setSubmitting(true)}>
            <input type="hidden" name="_token" value={csrfToken} />
            <Button type="submit" variant={variant} disabled={submitting}>
                {submitting && loadingLabel ? loadingLabel : label}
            </Button>
        </form>
    );
}
