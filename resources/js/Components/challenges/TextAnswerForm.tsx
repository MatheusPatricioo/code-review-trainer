import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import Alert from '../ui/Alert';
import Box from '../ui/Box';
import Button from '../ui/Button';
import TextArea from '../ui/TextArea';

type TextAnswerFormProps = {
    title: string;
    question: string;
    field: 'answer' | 'why_answer';
    url: string;
    placeholder: string;
};

/** A written answer: to the challenge itself, then to its "why" question. */
export default function TextAnswerForm({ title, question, field, url, placeholder }: TextAnswerFormProps) {
    const form = useForm<Record<string, string>>({ [field]: '' });
    const value = form.data[field];

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(url, { preserveScroll: true });
    };

    return (
        <Box title={title}>
            <form onSubmit={submit} className="space-y-4">
                <p className="font-semibold whitespace-pre-wrap">{question}</p>
                <TextArea
                    aria-label={question}
                    rows={8}
                    autoFocus
                    value={value}
                    onChange={(event) => form.setData(field, event.target.value)}
                    placeholder={placeholder}
                />
                {form.errors[field] && <Alert tone="danger">{form.errors[field]}</Alert>}
                <Button variant="primary" type="submit" disabled={form.processing || value.trim() === ''}>
                    {form.processing ? 'Enviando...' : 'Responder'}
                </Button>
            </form>
        </Box>
    );
}
