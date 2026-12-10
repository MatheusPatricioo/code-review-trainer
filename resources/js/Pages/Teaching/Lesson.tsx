import { router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import AppLayout from '../../Components/AppLayout';
import ChatMessage from '../../Components/teaching/ChatMessage';
import MistakeParts from '../../Components/teaching/MistakeParts';
import Alert from '../../Components/ui/Alert';
import Box from '../../Components/ui/Box';
import Button from '../../Components/ui/Button';
import { usePollWhile } from '../../hooks/usePollWhile';
import type { LessonProps } from '../../types/teaching';

const preparingTexts: Record<NonNullable<LessonProps['preparing']>, { title: string; text: string }> = {
    summary: { title: 'Preparando o resumo do erro', text: 'O modelo local está lendo o PR, o gabarito e o seu review.' },
    explanation: { title: 'Preparando a explicação', text: 'Um modelo está escrevendo a explicação do conceito.' },
    exercises: {
        title: 'Preparando os exercícios',
        text: 'Cada exercício de código só aparece depois de rodar no container isolado (os testes ocultos falham com o código inicial e passam com a solução) e de passar por outro modelo.',
    },
};

const STEPS = ['Resumo do erro', 'Explicação', 'Exercícios', 'PR final'];

function linkClass(): string {
    return 'inline-flex h-10 items-center rounded-control bg-primary px-4 text-sm font-semibold text-on-primary hover:bg-primary-hover';
}

function usePost(): [boolean, (url: string) => void] {
    const [sending, setSending] = useState(false);

    return [sending, (url: string) => router.post(url, {}, { onStart: () => setSending(true), onFinish: () => setSending(false) })];
}

/** Where I am in the lesson: summary, explanation, exercises, final pull request. */
function StepTrail({ current }: { current: number }) {
    return (
        <ol className="flex flex-wrap items-center gap-2 text-[13px]">
            {STEPS.map((step, index) => (
                <li key={step} className="flex items-center gap-2">
                    <span
                        className={`grid size-6 place-items-center rounded-full text-xs font-bold ${
                            index < current ? 'bg-success text-on-primary' : index === current ? 'bg-primary text-on-primary' : 'border border-border text-fg-subtle'
                        }`}
                    >
                        {index < current ? '✓' : index + 1}
                    </span>
                    <span className={index === current ? 'font-semibold' : 'text-fg-muted'}>{step}</span>
                    {index < STEPS.length - 1 && <span className="text-fg-subtle">→</span>}
                </li>
            ))}
        </ol>
    );
}

function Preparing({ preparing, extra }: { preparing: NonNullable<LessonProps['preparing']>; extra?: ReactNode }) {
    return (
        <Box>
            <p className="flex items-center gap-2 font-semibold">
                <span className="size-3 animate-spin rounded-full border-2 border-accent border-t-transparent" aria-hidden />
                {preparingTexts[preparing].title}
                {extra}
            </p>
            <p className="mt-1 text-fg-muted">{preparingTexts[preparing].text} Esta página se atualiza sozinha.</p>
        </Box>
    );
}

function Explanation({ explanation, round }: { explanation: NonNullable<LessonProps['explanation']>; round: number }) {
    const bubbles = (messages: string[]) => messages.map((message) => <ChatMessage key={message} text={message} />);

    return (
        <Box title="Explicação">
            <div className="space-y-2.5">{bubbles(explanation.messages)}</div>
            {explanation.reinforcement !== null && (
                <>
                    <h3 className="mt-5 mb-2.5 font-semibold">Reforço (rodada {round})</h3>
                    <div className="space-y-2.5">{bubbles(explanation.reinforcement)}</div>
                </>
            )}
        </Box>
    );
}

function RoundOutcome({ roundState, finalPullRequestUrl, topic, urls }: Pick<LessonProps, 'roundState' | 'finalPullRequestUrl' | 'urls'> & { topic: string }) {
    const [sending, post] = usePost();

    if (roundState === 'mastered') {
        return (
            <section className="rounded-box border border-l-4 border-success/50 bg-success-subtle p-5">
                <h2 className="font-display text-lg font-semibold text-success">Você dominou os exercícios</h2>
                {finalPullRequestUrl === null ? (
                    <>
                        <p className="mt-1 mb-4">
                            Último passo: um PR novo de {topic} na mesma dificuldade do PR em que você errou. Passando nele, você volta ao fluxo normal.
                        </p>
                        <Button variant="primary" disabled={sending} onClick={() => post(urls.finalPullRequest)}>
                            {sending ? 'Buscando o PR final...' : 'Ir para o PR final'}
                        </Button>
                    </>
                ) : (
                    <a href={finalPullRequestUrl} className={`mt-3 ${linkClass()}`}>
                        Revisar o PR final
                    </a>
                )}
            </section>
        );
    }

    if (roundState === 'not_mastered') {
        return (
            <section className="rounded-box border border-l-4 border-danger/50 bg-danger-subtle p-5">
                <h2 className="font-display text-lg font-semibold text-danger">Você ainda não dominou o tópico</h2>
                <p className="mt-1 mb-4">Vem um novo resumo do que você ainda está errando, um reforço da explicação e mais exercícios.</p>
                <Button variant="primary" disabled={sending} onClick={() => post(urls.nextRound)}>
                    Começar nova rodada
                </Button>
            </section>
        );
    }

    return null;
}

export default function Lesson(props: LessonProps) {
    const { lesson, preparing, preparationError, summary, explanation, exercises, roundState, urls } = props;
    const [sending, post] = usePost();
    usePollWhile(preparing !== null);
    const currentStep = roundState === 'mastered' ? 3 : explanation !== null ? 2 : summary !== null ? 1 : 0;

    return (
        <AppLayout title="Modo Ensino">
            <div className="space-y-3">
                <p className="text-[13px] text-fg-muted">
                    {lesson.domain} · dificuldade {lesson.difficulty} · rodada {lesson.round}
                </p>
                <h1 className="font-display text-[28px] leading-tight font-semibold tracking-tight">Modo Ensino: {lesson.topic}</h1>
                {lesson.status === 'in_progress' && <StepTrail current={currentStep} />}
            </div>

            {lesson.status === 'mastered' ? (
                <section className="space-y-4 rounded-box border border-l-4 border-success/50 bg-success-subtle p-6">
                    <h2 className="font-display text-xl font-semibold text-success">Tópico dominado em {lesson.masteredOn}</h2>
                    <p>Você passou no PR final. Os resumos deste tópico ficaram como superados.</p>
                    <Button variant="primary" disabled={sending} onClick={() => post(urls.nextPullRequest)}>
                        Próximo PR
                    </Button>
                </section>
            ) : (
                <>
                    {preparationError !== null && (
                        <Alert tone="danger">
                            <p className="mb-3">Não foi possível preparar a aula: {preparationError}</p>
                            <Button variant="secondary" disabled={sending} onClick={() => post(urls.prepareAgain)}>
                                Tentar de novo
                            </Button>
                        </Alert>
                    )}

                    {summary !== null && (
                        <Box title="Resumo do erro">
                            <MistakeParts parts={summary} />
                        </Box>
                    )}

                    {explanation !== null && <Explanation explanation={explanation} round={lesson.round} />}

                    {exercises.current !== null && (
                        <Box title="Exercícios">
                            <p className="mb-4">Um de cada vez, do mais leve até a dificuldade do PR em que você errou.</p>
                            <a href={exercises.current.url} className={linkClass()}>
                                Exercício {exercises.current.position} de {exercises.perRound}
                            </a>
                        </Box>
                    )}

                    {preparing !== null && (
                        <Preparing
                            preparing={preparing}
                            extra={preparing === 'exercises' && <span className="font-normal text-fg-muted">: {exercises.ready} de {exercises.perRound} prontos</span>}
                        />
                    )}

                    <RoundOutcome roundState={roundState} finalPullRequestUrl={props.finalPullRequestUrl} topic={lesson.topic} urls={urls} />
                </>
            )}
        </AppLayout>
    );
}
