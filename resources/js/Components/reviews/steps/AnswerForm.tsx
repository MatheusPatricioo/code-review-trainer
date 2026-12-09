import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import Button from '../../ui/Button';
import TextArea from '../../ui/TextArea';

type AnswerFormProps = {
    url: string;
    /** The request field the server validates: "answer" or "text". */
    field: string;
    placeholder: string;
    submitLabel: string;
    rows?: number;
};

/** A free text answer posted to the review flow (concept question, deep dive, follow-up question). */
export default function AnswerForm({ url, field, placeholder, submitLabel, rows = 5 }: AnswerFormProps) {
    const form = useForm<Record<string, string>>({ [field]: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(url, { preserveScroll: true, onSuccess: () => form.reset() });
    };

    return (
        <form onSubmit={submit} className="space-y-2">
            <TextArea
                rows={rows}
                aria-label={placeholder}
                placeholder={placeholder}
                value={form.data[field]}
                onChange={(event) => form.setData(field, event.target.value)}
            />
            {form.errors[field] && <p className="text-xs text-danger">{form.errors[field]}</p>}
            <div className="flex items-center gap-2">
                <Button type="submit" variant="primary" disabled={form.processing}>
                    {submitLabel}
                </Button>
                {form.processing && <span className="text-fg-muted">Enviando...</span>}
            </div>
        </form>
    );
}
