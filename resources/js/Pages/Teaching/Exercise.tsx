import { router, useForm } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import AppLayout from '../../Components/AppLayout';
import CodeEditor from '../../Components/code/CodeEditor';
import CodeView from '../../Components/code/CodeView';
import GapEditor from '../../Components/exercises/GapEditor';
import HelpLadder from '../../Components/exercises/HelpLadder';
import GitExerciseBox from '../../Components/git/GitExerciseBox';
import ParsonsBoard from '../../Components/exercises/ParsonsBoard';
import Alert from '../../Components/ui/Alert';
import Box from '../../Components/ui/Box';
import Button, { buttonClasses } from '../../Components/ui/Button';
import TextArea from '../../Components/ui/TextArea';
import { usePollWhile } from '../../hooks/usePollWhile';
import type { ExerciseProps } from '../../types/teaching';
import LoadingMark from '../../Components/ui/LoadingMark';
import useDomainLabel from '../../Components/useDomainLabel';

function OutputBlock({ output }: { output: string }) {
    return <pre className="mt-2 overflow-x-auto rounded-control border border-border bg-surface-sunken p-3 font-mono text-xs whitespace-pre-wrap">{output}</pre>;
}

function AnswerState({ exercise, evaluateAgainUrl }: { exercise: ExerciseProps['exercise']; evaluateAgainUrl: string }) {
    const [sending, setSending] = useState(false);

    if (exercise.answerStatus === 'evaluating') {
        return (
            <Box>
                <p className="flex items-center gap-2 font-semibold">
                    <LoadingMark />
                    Corrigindo a sua resposta
                </p>
                <p className="mt-1 text-fg-muted">
                    A checagem automática passou; agora outro modelo avalia se resolve, se não cria outro problema e se está limpo. Esta página se atualiza
                    sozinha.
                </p>
            </Box>
        );
    }

    if (exercise.answerStatus === 'evaluation_failed') {
        return (
            <Alert tone="danger">
                <p className="mb-3">Não foi possível corrigir a resposta: {exercise.evaluationError}</p>
                <Button
                    variant="secondary"
                    disabled={sending}
                    onClick={() => router.post(evaluateAgainUrl, {}, { onStart: () => setSending(true), onFinish: () => setSending(false) })}
                >
                    Corrigir de novo
                </Button>
            </Alert>
        );
    }

    if (exercise.answerStatus === 'evaluated') {
        const right = exercise.isCorrect === true;

        return (
            <section className={`rounded-box border border-l-4 p-5 ${right ? 'border-success/50 bg-success-subtle' : 'border-danger/50 bg-danger-subtle'}`}>
                <p className={`font-display text-lg font-semibold ${right ? 'text-success' : 'text-danger'}`}>{right ? 'Acertou.' : 'Errou.'}</p>
                {exercise.feedback && <p className="mt-1 leading-relaxed">{exercise.feedback}</p>}
                {exercise.failureOutput !== null && <OutputBlock output={exercise.failureOutput} />}
            </section>
        );
    }

    return null;
}

function Solution({ solution }: { solution: NonNullable<ExerciseProps['solution']> }) {
    return (
        <Box title={solution.expectedAnswer !== null ? 'Resposta certa (da execução real)' : 'Solução de referência'}>
            <div className="space-y-4">
                {solution.expectedAnswer !== null && <pre className="rounded-control border border-success/40 bg-success-subtle p-3 font-mono text-[13px]">{solution.expectedAnswer}</pre>}
                {solution.text !== null && <p className="leading-relaxed whitespace-pre-wrap">{solution.text}</p>}
                {solution.code !== null && <CodeView code={solution.code} />}
                {solution.fixedCode !== null && (
                    <div>
                        <p className="mb-1.5 text-sm font-semibold">Código corrigido</p>
                        <CodeView code={solution.fixedCode} />
                    </div>
                )}
            </div>
        </Box>
    );
}

function AnswerForm({ exercise, checkResult, urls }: Pick<ExerciseProps, 'exercise' | 'checkResult' | 'urls'>) {
    const form = useForm({ answer: exercise.draft, gaps: exercise.gaps?.written ?? [] });
    const isCode = exercise.kind !== 'text';
    const gaps = exercise.gaps;
    // Gaps send only my lines; the other formats send the whole answer.
    const transformed = () => form.transform((data) => (gaps !== null ? { gaps: data.gaps } : { answer: data.answer }));
    const empty = gaps !== null ? form.data.gaps.some((line) => line.trim() === '') : form.data.answer.trim() === '';
    const errors = Object.entries(form.errors)
        .filter(([key]) => key === 'answer' || key.startsWith('gaps'))
        .map(([, message]) => message);

    const send = (event: FormEvent) => {
        event.preventDefault();
        transformed();
        form.post(urls.answer, { preserveScroll: true });
    };

    return (
        <form onSubmit={send}>
            <Box title={gaps !== null ? 'Complete o código' : exercise.kind === 'write_test' ? 'Seu teste' : isCode ? 'Seu código' : 'Sua resposta'}>
                <div className="space-y-3">
                    {exercise.attempts > 0 && exercise.attemptsLeft !== null && <p className="text-[13px] text-fg-muted">Tentativas restantes: {exercise.attemptsLeft}</p>}

                    {gaps !== null ? (
                        <GapEditor template={gaps.template} written={form.data.gaps} onChange={(written) => form.setData('gaps', written)} />
                    ) : isCode ? (
                        <CodeEditor id="answer" value={form.data.answer} onChange={(value) => form.setData('answer', value)} rows={22} />
                    ) : (
                        <TextArea
                            id="answer"
                            aria-label="Sua resposta"
                            rows={exercise.readingCode !== null ? 2 : 8}
                            value={form.data.answer}
                            onChange={(event) => form.setData('answer', event.target.value)}
                        />
                    )}

                    {errors.length > 0 && <Alert tone="danger">{[...new Set(errors)].join(' ')}</Alert>}

                    {checkResult !== null && (
                        <section className={`rounded-control border px-4 py-3 ${checkResult.passed ? 'border-success/40 bg-success-subtle' : 'border-danger/40 bg-danger-subtle'}`}>
                            <p>
                                <strong>{checkResult.syntaxOk ? 'Sintaxe OK.' : 'Erro de sintaxe.'}</strong> {checkResult.message}
                            </p>
                            {checkResult.output !== '' && <OutputBlock output={checkResult.output} />}
                        </section>
                    )}

                    <div className="flex flex-wrap items-center gap-3">
                        {isCode && (
                            <Button
                                type="button"
                                variant="secondary"
                                disabled={form.processing}
                                onClick={() => {
                                    transformed();
                                    form.post(urls.check, { preserveScroll: true });
                                }}
                            >
                                Rodar checagem
                            </Button>
                        )}
                        <Button variant="primary" type="submit" disabled={form.processing || empty}>
                            Enviar
                        </Button>
                        {isCode && <span className="text-[13px] text-fg-muted">"Rodar checagem" não conta como tentativa.</span>}
                    </div>
                </div>
            </Box>
        </form>
    );
}

function BlocksForm({ exercise, urls }: Pick<ExerciseProps, 'exercise' | 'urls'>) {
    const [processing, setProcessing] = useState(false);
    const parsons = exercise.parsons!;
    const send = (order: number[]) =>
        router.post(urls.answer, { blocks: order }, { preserveScroll: true, preserveState: true, onStart: () => setProcessing(true), onFinish: () => setProcessing(false) });

    return (
        <Box title="Seus blocos">
            {/* Opening the "blocks" help step takes out the false blocks: the board starts over. */}
            <ParsonsBoard key={exercise.help?.step} pieces={parsons.pieces} lockedFirstId={parsons.lockedFirstId} processing={processing} onSubmit={send} />
        </Box>
    );
}

export default function Exercise({ lesson, exercise, checkResult, solution, urls, git }: ExerciseProps) {
    const domainLabel = useDomainLabel();

    const evaluating = exercise.answerStatus === 'evaluating' || git?.submission?.status === 'evaluating';
    usePollWhile(evaluating);
    // In the Git mode the answer is a pull request: no editor and no scaffolded format.
    const inGit = git !== null && git.active;
    const canAnswer = !inGit && !exercise.over && exercise.answerStatus !== 'evaluating' && exercise.answerStatus !== 'evaluation_failed';

    return (
        <AppLayout title="Exercício">
            <div>
                <a href={urls.lesson} className="text-[13px] text-accent hover:underline">
                    ← Voltar para a aula
                </a>
                <h1 className="mt-2 page-title">
                    Exercício {exercise.position} de {exercise.perRound}
                </h1>
                <p className="mt-1 text-[13px] text-fg-muted">
                    {domainLabel(lesson.domain)} / {lesson.topic} · dificuldade {exercise.difficulty} · tentativas: {exercise.attempts}
                    {exercise.maxAttempts !== null && ` de ${exercise.maxAttempts}`}
                </p>
            </div>

            {!inGit && exercise.format?.reason && <Alert tone="info">{exercise.format.reason}</Alert>}

            {canAnswer && exercise.format?.easierOffer && (
                // After 2 wrong in a row: one optional button, never imposed.
                <div className="flex flex-wrap items-center gap-3 rounded-box border border-border bg-surface-subtle px-4 py-3">
                    <span className="text-sm">Quer tentar com {exercise.format.easierOffer.toLowerCase()} primeiro?</span>
                    <Button size="sm" variant="secondary" onClick={() => router.post(urls.easierFormat, {}, { preserveScroll: true })}>
                        Tentar com {exercise.format.easierOffer.toLowerCase()}
                    </Button>
                </div>
            )}

            <Box>
                {!inGit && exercise.format && (
                    <div className="mb-3 flex flex-wrap items-center gap-2">
                        <span className="rounded-full border border-primary/40 bg-accent-subtle px-2.5 py-0.5 text-[12px] font-semibold">Formato: {exercise.format.label}</span>
                        <span className="text-sm font-semibold">{exercise.format.instruction}</span>
                    </div>
                )}
                <p className="leading-relaxed whitespace-pre-wrap">{exercise.statement}</p>
                {exercise.readingCode !== null && (
                    <div className="mt-4 space-y-2">
                        <CodeView code={exercise.readingCode} />
                        {exercise.callExpression && (
                            <p className="text-[13px] text-fg-muted">
                                Chamada: <code className="font-mono text-fg">{exercise.callExpression}</code>
                            </p>
                        )}
                    </div>
                )}
            </Box>

            <AnswerState exercise={exercise} evaluateAgainUrl={urls.evaluateAgain} />

            {exercise.over && solution !== null && (
                <>
                    {/* The next step right under the result: a long reference solution would push it off the screen. */}
                    <a href={urls.lesson} className={`${buttonClasses('primary')} self-start`}>
                        Continuar a aula
                    </a>
                    <Solution solution={solution} />
                </>
            )}

            {git !== null && <GitExerciseBox git={git} over={exercise.over} evaluating={evaluating} />}

            {canAnswer && (
                <>
                    {exercise.parsons !== null ? <BlocksForm exercise={exercise} urls={urls} /> : <AnswerForm exercise={exercise} checkResult={checkResult} urls={urls} />}
                    {exercise.help !== null && <HelpLadder help={exercise.help} helpUrl={urls.help} />}
                    {exercise.buggyCode !== null && (
                        <Box title={exercise.format !== null && exercise.format.value !== 'free' ? 'Código de partida (só para consulta)' : 'Código com bug'}>
                            <CodeView code={exercise.buggyCode} />
                        </Box>
                    )}
                </>
            )}
        </AppLayout>
    );
}
