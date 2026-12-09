import { router } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../Components/AppLayout';
import Alert from '../../Components/ui/Alert';
import Box from '../../Components/ui/Box';
import Button from '../../Components/ui/Button';
import type { ReadingCriterion, ReadingIndexProps } from '../../types/reading';

function CriterionRow({ criterion }: { criterion: ReadingCriterion }) {
    return (
        <li className="flex items-start gap-3 py-2.5">
            <span
                aria-label={criterion.met ? 'cumprido' : 'ainda não'}
                className={`mt-0.5 grid size-5 shrink-0 place-items-center rounded-full border text-[11px] font-bold ${
                    criterion.met ? 'border-success bg-success text-on-primary' : 'border-border text-fg-subtle'
                }`}
            >
                {criterion.met ? '✓' : ''}
            </span>
            <span>
                <span className="font-medium">{criterion.label}</span>
                {criterion.detail !== '' && <span className="block text-[13px] text-fg-muted">{criterion.detail}</span>}
            </span>
        </li>
    );
}

function ExamSection({ exam, newExerciseUrl }: { exam: ReadingIndexProps['exam']; newExerciseUrl: string }) {
    const [sending, setSending] = useState(false);
    const post = (url: string, data: Record<string, string> = {}) => router.post(url, data, { onStart: () => setSending(true), onFinish: () => setSending(false) });

    if (exam.state === 'in_progress' && exam.continueUrl !== null) {
        return (
            <a href={exam.continueUrl} className="inline-flex h-10 items-center rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary hover:bg-primary-hover">
                Continuar a prova de leitura
            </a>
        );
    }

    if (exam.state === 'locked') {
        return (
            <div className="space-y-3">
                <p>A prova está travada: faça o reforço obrigatório. {exam.reinforcementRule}</p>
                {exam.reinforcements.map((reinforcement) => (
                    <div key={reinforcement.construct} className="flex flex-wrap items-center gap-3">
                        <Button variant="secondary" disabled={sending} onClick={() => post(newExerciseUrl, { construct: reinforcement.construct })}>
                            Reforçar {reinforcement.label}
                        </Button>
                        <span className="text-[13px] text-fg-muted">faltam {reinforcement.missing} acertos</span>
                    </div>
                ))}
            </div>
        );
    }

    const unlocked = exam.state === 'unlocked';

    return (
        <div className="space-y-3">
            <p className={unlocked ? undefined : 'text-fg-muted'}>
                {unlocked
                    ? 'A prova do reading está liberada. Passou, vai para o Dev 1.'
                    : 'A prova libera quando os critérios acima forem cumpridos. Se quiser, faça a prova antecipada agora: passou, vai para o Dev 1; reprovou, faz o reforço antes de tentar de novo.'}
            </p>
            <Button variant={unlocked ? 'primary' : 'secondary'} disabled={sending} onClick={() => post(exam.startUrl)}>
                {unlocked ? 'Fazer a prova de leitura' : 'Fazer a prova antecipada'}
            </Button>
        </div>
    );
}

export default function Index({ summary, types, warmUpSize, passedOn, criteria, exam, urls }: ReadingIndexProps) {
    const [type, setType] = useState('');
    const [sending, setSending] = useState(false);
    const post = (url: string, data: Record<string, string> = {}) => router.post(url, data, { onStart: () => setSending(true), onFinish: () => setSending(false) });
    const typeOptions = [{ value: '', label: 'Qualquer um' }, ...types];

    return (
        <AppLayout title="Leitura">
            <div>
                <h1 className="font-display text-[28px] leading-tight font-semibold tracking-tight">Leitura</h1>
                <p className="mt-1 max-w-3xl text-fg-muted">
                    Leia o código e responda exatamente: o que retorna, o valor de uma variável, quantas vezes uma linha roda, qual caminho é seguido ou
                    o que a função faz de verdade.
                </p>
            </div>

            <div className="grid grid-cols-2 gap-3 sm:max-w-md">
                <div className="rounded-xl border border-border bg-surface p-4 shadow-card">
                    <p className="text-[13px] text-fg-muted">Estágio atual</p>
                    <p className="font-display text-2xl font-semibold">{summary.stage}</p>
                </div>
                <div className="rounded-xl border border-border bg-surface p-4 shadow-card">
                    <p className="text-[13px] text-fg-muted">Acertos</p>
                    <p className="font-display text-2xl font-semibold">
                        {summary.correct}
                        <span className="text-base font-medium text-fg-subtle"> de {summary.answered}</span>
                    </p>
                </div>
            </div>

            <div className="grid items-start gap-5 lg:grid-cols-2">
                <Box title="Treinar">
                    <p className="mb-2 text-sm font-semibold">Tipo de exercício</p>
                    <div className="mb-5 flex flex-wrap gap-2" role="group" aria-label="Tipo de exercício">
                        {typeOptions.map((option) => (
                            <button
                                key={option.value}
                                type="button"
                                aria-pressed={type === option.value}
                                onClick={() => setType(option.value)}
                                className={`rounded-full border px-3 py-1 text-[13px] font-medium transition-colors ${
                                    type === option.value ? 'border-primary bg-primary text-on-primary' : 'border-border bg-surface text-fg hover:bg-surface-subtle'
                                }`}
                            >
                                {option.label}
                            </button>
                        ))}
                    </div>
                    <div className="flex flex-wrap items-center gap-3">
                        <Button variant="primary" disabled={sending} onClick={() => post(urls.newExercise, type === '' ? {} : { type })}>
                            Novo exercício de leitura
                        </Button>
                        <Button variant="secondary" disabled={sending} onClick={() => post(urls.warmUp, type === '' ? {} : { type })}>
                            Aquecer: {warmUpSize} exercícios
                        </Button>
                    </div>
                    <p className="mt-2 text-[13px] text-fg-muted">O aquecimento não conta para o estágio nem para a passagem.</p>
                </Box>

                <Box title="Passagem para o Dev 1">
                    {passedOn !== null ? (
                        <div className="space-y-3">
                            <Alert tone="success">Você passou para o Dev 1 em {passedOn}.</Alert>
                            <a href={urls.pullRequests} className="inline-flex h-10 items-center rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary hover:bg-primary-hover">
                                Revisar pull requests
                            </a>
                        </div>
                    ) : (
                        <>
                            <ul className="divide-y divide-border-muted">
                                {criteria.map((criterion) => (
                                    <CriterionRow key={criterion.label} criterion={criterion} />
                                ))}
                            </ul>
                            <h3 className="mt-4 mb-2 font-semibold">Prova de nível do reading</h3>
                            <ExamSection exam={exam} newExerciseUrl={urls.newExercise} />
                        </>
                    )}
                </Box>
            </div>
        </AppLayout>
    );
}
