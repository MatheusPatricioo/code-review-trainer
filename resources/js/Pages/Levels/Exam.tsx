import { router } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../Components/AppLayout';
import Box from '../../Components/ui/Box';
import Button from '../../Components/ui/Button';
import { usePollWhile } from '../../hooks/usePollWhile';

type ExamProps = {
    level: string;
    progress: { answered: number; total: number; nextPullRequestUrl: string | null; waitingForEvaluation: boolean; preparing: boolean } | null;
    result: {
        passed: boolean;
        total: string;
        minTotal: string;
        adaptive: string;
        minAdaptive: string;
        core: string;
        evolution: string | null;
        isBaseline: boolean;
        failedTopics: string[];
        levelChangeUrl: string | null;
        promoteUrl: string | null;
    } | null;
    items: { position: number; part: string; domain: string; score: string }[];
    listUrl: string;
};

const linkClass = 'inline-flex h-10 items-center rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary hover:bg-primary-hover';

function Progress({ progress }: { progress: NonNullable<ExamProps['progress']> }) {
    const percent = progress.total === 0 ? 0 : Math.round((progress.answered / progress.total) * 100);

    return (
        <Box>
            <p className="mb-2">
                <strong>{progress.answered}</strong> de {progress.total} PRs revisados. Os reviews da prova seguem o fluxo normal, sem Modo Ensino no meio: o
                reforço vem no fim, se precisar.
            </p>
            <div className="mb-4 h-2 overflow-hidden rounded-full bg-surface-sunken">
                <div className="h-full rounded-full bg-primary transition-[width]" style={{ width: `${percent}%` }} />
            </div>
            {progress.nextPullRequestUrl !== null ? (
                <a href={progress.nextPullRequestUrl} className={linkClass}>
                    Abrir o PR {progress.answered + 1}
                </a>
            ) : (
                <p className="flex items-center gap-2 text-fg-muted">
                    <span className="size-3 animate-spin rounded-full border-2 border-accent border-t-transparent" aria-hidden />
                    {progress.waitingForEvaluation ? 'Aguardando a avaliação dos últimos reviews...' : 'Preparando os PRs da prova... a página atualiza sozinha.'}
                </p>
            )}
        </Box>
    );
}

function Grade({ result }: { result: NonNullable<ExamProps['result']> }) {
    const [sending, setSending] = useState(false);
    const scores = [
        { label: 'Total', value: result.total, minimum: result.minTotal },
        { label: 'Parte adaptativa', value: result.adaptive, minimum: result.minAdaptive },
        { label: 'Núcleo', value: result.core, minimum: null },
    ];

    return (
        <section className={`rounded-xl border border-l-4 bg-surface p-6 shadow-card ${result.passed ? 'border-success/50' : 'border-danger/50'}`}>
            <h2 className={`font-display text-2xl font-semibold ${result.passed ? 'text-success' : 'text-danger'}`}>{result.passed ? 'Aprovado' : 'Reprovado'}</h2>
            <dl className="mt-4 grid gap-3 sm:grid-cols-3">
                {scores.map((score) => (
                    <div key={score.label} className="rounded-lg border border-border bg-surface-subtle p-3">
                        <dt className="text-[13px] text-fg-muted">{score.label}</dt>
                        <dd className="font-display text-xl font-semibold">
                            {score.value} {score.minimum !== null && <span className="text-[13px] font-normal text-fg-muted">mínimo {score.minimum}</span>}
                        </dd>
                    </div>
                ))}
            </dl>
            {result.evolution !== null && <p className="mt-4">Evolução desde a prova anterior: {result.evolution} no núcleo.</p>}
            {result.isBaseline && <p className="mt-4 text-fg-muted">Primeira prova deste nível: ela é a linha de base.</p>}
            {result.failedTopics.length > 0 && (
                <div className="mt-4">
                    <h3 className="mb-1.5 font-semibold">Tópicos que reprovaram</h3>
                    <ul className="list-disc space-y-1 pl-5">
                        {result.failedTopics.map((topic) => (
                            <li key={topic}>{topic}</li>
                        ))}
                    </ul>
                </div>
            )}
            <div className="mt-5">
                {result.levelChangeUrl !== null && (
                    <a href={result.levelChangeUrl} className={linkClass}>
                        Ver o resumo da promoção
                    </a>
                )}
                {result.promoteUrl !== null && (
                    <div className="space-y-2">
                        <p className="text-fg-muted">No modo manual, o nível só muda quando você quiser.</p>
                        <Button
                            variant="primary"
                            disabled={sending}
                            onClick={() => router.post(result.promoteUrl as string, {}, { onStart: () => setSending(true), onFinish: () => setSending(false) })}
                        >
                            Subir para o próximo nível
                        </Button>
                    </div>
                )}
            </div>
        </section>
    );
}

export default function Exam({ level, progress, result, items, listUrl }: ExamProps) {
    usePollWhile(progress !== null && progress.nextPullRequestUrl === null);

    return (
        <AppLayout title="Prova de nível">
            <div>
                <a href={listUrl} className="text-[13px] text-accent hover:underline">
                    ← Provas de nível
                </a>
                <h1 className="mt-2 font-display text-[28px] leading-tight font-semibold tracking-tight">Prova de nível · {level}</h1>
            </div>

            {progress !== null && <Progress progress={progress} />}
            {result !== null && <Grade result={result} />}

            <Box title="PRs da prova" flush>
                <table className="w-full text-left text-sm">
                    <thead className="border-b border-border text-xs text-fg-muted">
                        <tr>
                            <th className="px-5 py-2.5 font-semibold">#</th>
                            <th className="px-5 py-2.5 font-semibold">Parte</th>
                            <th className="px-5 py-2.5 font-semibold">Domínio</th>
                            <th className="px-5 py-2.5 font-semibold">Nota</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-border-muted">
                        {items.map((item) => (
                            <tr key={item.position}>
                                <td className="px-5 py-2.5 font-mono text-fg-subtle">{item.position}</td>
                                <td className="px-5 py-2.5">{item.part}</td>
                                <td className="px-5 py-2.5">{item.domain}</td>
                                <td className="px-5 py-2.5 font-mono">{item.score}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </Box>
        </AppLayout>
    );
}
