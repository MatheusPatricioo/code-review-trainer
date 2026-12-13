import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import Alert from '../ui/Alert';
import Box from '../ui/Box';
import Button from '../ui/Button';
import TextArea from '../ui/TextArea';
import type { ReadingExercise } from '../../types/reading';

type ReadingAnswerFormProps = {
    exercise: ReadingExercise;
    answerUrl: string;
    activeSeconds: number;
};

/** The right answer is not in this page: only the code and the question. */
export default function ReadingAnswerForm({ exercise, answerUrl, activeSeconds }: ReadingAnswerFormProps) {
    const form = useForm({ answer: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({ ...data, duration_seconds: activeSeconds }));
        form.post(answerUrl, { preserveScroll: true });
    };

    return (
        <Box title="Sua resposta">
            <form onSubmit={submit} className="space-y-4">
                <p className="font-semibold whitespace-pre-wrap">{exercise.question}</p>

                {exercise.answerKind === 'choice' && (
                    <div className="space-y-2" role="radiogroup" aria-label={exercise.question}>
                        {exercise.choices.map((choice) => {
                            const chosen = form.data.answer === String(choice.line);

                            return (
                                <label
                                    key={choice.line}
                                    className={`flex cursor-pointer items-center gap-3 rounded-control border px-3 py-2 transition-colors ${
                                        chosen ? 'border-primary bg-accent-subtle' : 'border-border hover:bg-surface-subtle'
                                    }`}
                                >
                                    <input type="radio" name="answer" value={choice.line} checked={chosen} onChange={() => form.setData('answer', String(choice.line))} />
                                    <span className="text-[13px] text-fg-muted">Linha {choice.line}</span>
                                    <code className="font-mono text-[13px]">{choice.code}</code>
                                </label>
                            );
                        })}
                    </div>
                )}

                {exercise.answerKind === 'text' && (
                    <TextArea
                        aria-label={exercise.question}
                        rows={6}
                        autoFocus
                        value={form.data.answer}
                        onChange={(event) => form.setData('answer', event.target.value)}
                        placeholder="Explique com as suas palavras o que a função faz de verdade"
                    />
                )}

                {exercise.answerKind === 'value' && (
                    <input
                        aria-label={exercise.question}
                        type="text"
                        autoFocus
                        autoComplete="off"
                        value={form.data.answer}
                        onChange={(event) => form.setData('answer', event.target.value)}
                        placeholder="Ex.: 6, 'abc', [1, 2], ['a' => 1], true, null"
                        className="h-10 w-full rounded-control border border-border bg-surface px-3 font-mono text-sm text-fg focus:border-focus focus:ring-3 focus:ring-focus-ring focus:outline-none"
                    />
                )}

                {form.errors.answer && <Alert tone="danger">{form.errors.answer}</Alert>}

                <Button variant="primary" type="submit" disabled={form.processing || form.data.answer.trim() === ''}>
                    {form.processing ? 'Enviando...' : 'Responder'}
                </Button>
            </form>
        </Box>
    );
}
