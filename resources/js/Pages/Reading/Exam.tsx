import { router, usePoll } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AppLayout from '../../Components/AppLayout';
import Box from '../../Components/ui/Box';
import Button from '../../Components/ui/Button';
import type { ReadingExamProps } from '../../types/reading';

const POLL_INTERVAL_MILLISECONDS = 5000;

function Progress({ answered, total, nextExerciseUrl }: Pick<ReadingExamProps, 'answered' | 'total' | 'nextExerciseUrl'>) {
    const percent = total === 0 ? 0 : Math.round((answered / total) * 100);

    return (
        <Box>
            <p className="mb-2">
                <strong>{answered}</strong> de {total} exercícios respondidos. A resposta certa sempre vem de rodar o código.
            </p>
            <div className="mb-4 h-2 overflow-hidden rounded-full bg-surface-sunken">
                <div className="h-full rounded-full bg-primary transition-[width]" style={{ width: `${percent}%` }} />
            </div>
            {nextExerciseUrl !== null ? (
                <a href={nextExerciseUrl} className="inline-flex h-10 items-center rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary hover:bg-primary-hover">
                    Abrir o exercício {answered + 1}
                </a>
            ) : (
                <p className="flex items-center gap-2 text-fg-muted">
                    <span className="size-3 animate-spin rounded-full border-2 border-accent border-t-transparent" aria-hidden />
                    Preparando os exercícios da prova... a página atualiza sozinha.
                </p>
            )}
        </Box>
    );
}

function Grade({ result, urls }: { result: NonNullable<ReadingExamProps['result']>; urls: ReadingExamProps['urls'] }) {
    const [sending, setSending] = useState(false);
    const rows = [
        { label: 'Acerto total', value: result.totalAccuracy, minimum: result.minTotalAccuracy },
        { label: 'Acerto na parte adaptativa', value: result.adaptiveAccuracy, minimum: result.minAdaptiveAccuracy },
    ];

    return (
        <section className={`rounded-xl border border-l-4 bg-surface p-6 shadow-card ${result.passed ? 'border-success/50' : 'border-danger/50'}`}>
            <h2 className={`font-display text-2xl font-semibold ${result.passed ? 'text-success' : 'text-danger'}`}>
                {result.passed ? 'Aprovado: você passou para o Dev 1' : 'Reprovado'}
            </h2>
            <dl className="mt-4 grid gap-3 sm:grid-cols-2">
                {rows.map((row) => (
                    <div key={row.label} className="rounded-lg border border-border bg-surface-subtle p-3">
                        <dt className="text-[13px] text-fg-muted">{row.label}</dt>
                        <dd className="font-display text-xl font-semibold">
                            {row.value} <span className="text-[13px] font-normal text-fg-muted">mínimo {row.minimum}</span>
                        </dd>
                    </div>
                ))}
            </dl>
            {result.failedConstructs.length > 0 && <p className="mt-4">Construções que reprovaram: {result.failedConstructs.join(', ')}.</p>}
            <div className="mt-5">
                {result.passed ? (
                    <Button disabled={sending} onClick={() => router.post(urls.pullRequests, {}, { onStart: () => setSending(true), onFinish: () => setSending(false) })}>
                        {sending ? 'Buscando um PR...' : 'Ir para os PRs'}
                    </Button>
                ) : (
                    <a href={urls.reading} className="inline-flex h-10 items-center rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary hover:bg-primary-hover">
                        Fazer o reforço
                    </a>
                )}
            </div>
        </section>
    );
}

export default function Exam({ answered, total, nextExerciseUrl, result, urls }: ReadingExamProps) {
    // While an exercise of the exam is still being generated, reload until it is there.
    const preparing = result === null && nextExerciseUrl === null;
    const { start, stop } = usePoll(POLL_INTERVAL_MILLISECONDS, {}, { autoStart: false });

    useEffect(() => {
        if (preparing) {
            start();
        } else {
            stop();
        }
    }, [preparing, start, stop]);

    return (
        <AppLayout title="Prova de leitura">
            <h1 className="font-display text-[28px] leading-tight font-semibold tracking-tight">Prova de nível do reading</h1>
            {result === null ? <Progress answered={answered} total={total} nextExerciseUrl={nextExerciseUrl} /> : <Grade result={result} urls={urls} />}
        </AppLayout>
    );
}
