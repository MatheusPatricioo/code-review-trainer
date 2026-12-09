import { router, usePoll } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import AppLayout from '../../Components/AppLayout';
import CodeView from '../../Components/code/CodeView';
import TimerChip from '../../Components/pullRequests/TimerChip';
import ReadingAnswerForm from '../../Components/reading/ReadingAnswerForm';
import ReadingResultView from '../../Components/reading/ReadingResultView';
import Alert from '../../Components/ui/Alert';
import Button from '../../Components/ui/Button';
import { useActiveTimer } from '../../hooks/useActiveTimer';
import type { ReadingShowProps } from '../../types/reading';

const POLL_INTERVAL_MILLISECONDS = 5000;

export default function Show({ exercise, answerUrl, nextUrl, idleLimitSeconds, warmUp, warmUpFinished, examUrl, result }: ReadingShowProps) {
    const activeSeconds = useActiveTimer(idleLimitSeconds);
    const [sending, setSending] = useState(false);
    // An explanation is corrected by the local model in the background: reload until the correction is there.
    const { start, stop } = usePoll(POLL_INTERVAL_MILLISECONDS, {}, { autoStart: false });
    const evaluating = result?.status === 'evaluating';

    useEffect(() => {
        if (evaluating) {
            start();
        } else {
            stop();
        }
    }, [evaluating, start, stop]);

    const next = () => router.post(nextUrl, {}, { onStart: () => setSending(true), onFinish: () => setSending(false) });

    return (
        <AppLayout title="Exercício de leitura">
            <div className="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p className="text-[13px] text-fg-muted">
                        {exercise.type} · estágio {exercise.stage}
                    </p>
                    <h1 className="mt-1 font-display text-[26px] leading-tight font-semibold tracking-tight">Exercício de leitura</h1>
                    <p className="mt-1 text-[13px] text-fg-muted">{exercise.construct}</p>
                </div>
                <div className="flex items-center gap-2">
                    {warmUp !== null && (
                        <span className="rounded-full border border-border bg-surface px-3 py-1 text-[13px] font-semibold">
                            Aquecimento: {result === null ? warmUp.answered + 1 : warmUp.answered} de {warmUp.size}
                        </span>
                    )}
                    {result === null && <TimerChip seconds={activeSeconds} />}
                </div>
            </div>

            {warmUpFinished !== null && <Alert tone="success">Aquecimento concluído: {warmUpFinished} exercícios de leitura.</Alert>}
            {examUrl !== null && (
                <Alert>
                    Prova de leitura: a resposta é conferida como no treino, mas não conta para o estágio.{' '}
                    <a href={examUrl} className="font-semibold text-accent hover:underline">
                        Ver a prova
                    </a>
                </Alert>
            )}

            <CodeView code={exercise.code} highlightedLines={exercise.highlightedLines} />

            {exercise.callExpression !== null && (
                <div>
                    <p className="mb-1 text-[13px] font-semibold">Chamada</p>
                    <pre className="rounded-lg border border-border bg-surface-sunken px-4 py-2 font-mono text-[13px] whitespace-pre-wrap">{exercise.callExpression}</pre>
                </div>
            )}

            {result === null ? (
                <ReadingAnswerForm exercise={exercise} answerUrl={answerUrl} activeSeconds={activeSeconds} />
            ) : (
                <>
                    <ReadingResultView question={exercise.question} result={result} />
                    {examUrl !== null ? (
                        <a href={examUrl} className="inline-flex h-10 items-center rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary hover:bg-primary-hover">
                            Voltar para a prova de leitura
                        </a>
                    ) : (
                        <Button disabled={sending} onClick={next}>
                            {sending ? 'Buscando...' : 'Próximo exercício'}
                        </Button>
                    )}
                </>
            )}
        </AppLayout>
    );
}
