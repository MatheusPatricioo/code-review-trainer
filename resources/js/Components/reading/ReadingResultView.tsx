import { router } from '@inertiajs/react';
import { useState } from 'react';
import Box from '../ui/Box';
import Button from '../ui/Button';
import type { ReadingResult, TraceStep } from '../../types/reading';

function TraceTable({ steps }: { steps: TraceStep[] }) {
    return (
        <div className="overflow-x-auto rounded-lg border border-border">
            <table className="w-full border-collapse text-left text-[13px]">
                <thead className="bg-surface-subtle text-xs text-fg-muted">
                    <tr>
                        <th className="px-3 py-2 font-semibold">Passo</th>
                        <th className="px-3 py-2 font-semibold">Linha</th>
                        <th className="px-3 py-2 font-semibold">Código</th>
                        <th className="px-3 py-2 font-semibold">Variáveis depois da linha</th>
                    </tr>
                </thead>
                <tbody className="divide-y divide-border-muted">
                    {steps.map((step) => (
                        <tr key={step.number} className={step.highlighted ? 'bg-attention-subtle' : undefined}>
                            <td className="px-3 py-1.5 font-mono text-fg-subtle">{step.number}</td>
                            <td className="px-3 py-1.5 font-mono">{step.line}</td>
                            <td className="px-3 py-1.5 font-mono whitespace-pre">
                                {'· '.repeat(Math.max(step.depth - 1, 0))}
                                {step.code}
                            </td>
                            <td className="px-3 py-1.5 font-mono">{step.variables.join(', ')}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

function Verdict({ result }: { result: ReadingResult }) {
    if (result.status === 'evaluating') {
        return (
            <section className="flex items-center gap-3 rounded-xl border border-border bg-surface p-5 shadow-card">
                <span className="size-4 animate-spin rounded-full border-2 border-accent border-t-transparent" aria-hidden />
                <p>Corrigindo a sua explicação com o modelo local... a página se atualiza sozinha.</p>
            </section>
        );
    }

    if (result.status === 'evaluation_failed') {
        return <EvaluationFailed result={result} />;
    }

    const tone = result.isCorrect ? 'border-success/50 bg-success-subtle' : 'border-danger/50 bg-danger-subtle';

    return (
        <section role="status" className={`flex items-center gap-4 rounded-xl border border-l-4 p-5 shadow-card ${tone}`}>
            <span
                aria-hidden="true"
                className={`grid size-10 shrink-0 place-items-center rounded-full text-lg font-bold ${result.isCorrect ? 'bg-success text-on-primary' : 'bg-danger text-on-primary'}`}
            >
                {result.isCorrect ? '✓' : '✗'}
            </span>
            <div>
                <p className={`font-display text-xl font-semibold ${result.isCorrect ? 'text-success' : 'text-danger'}`}>{result.isCorrect ? 'Acertou!' : 'Errou.'}</p>
                {result.score !== null && <p className="text-fg-muted">Nota {result.score}</p>}
            </div>
        </section>
    );
}

function EvaluationFailed({ result }: { result: ReadingResult }) {
    const [sending, setSending] = useState(false);

    return (
        <section role="alert" className="space-y-3 rounded-xl border border-danger/50 bg-danger-subtle p-5">
            <p>A correção falhou: {result.evaluationError}</p>
            {result.evaluateAgainUrl !== null && (
                <Button
                    variant="secondary"
                    disabled={sending}
                    onClick={() => router.post(result.evaluateAgainUrl as string, {}, { onStart: () => setSending(true), onFinish: () => setSending(false) })}
                >
                    Corrigir de novo
                </Button>
            )}
        </section>
    );
}

export default function ReadingResultView({ question, result }: { question: string; result: ReadingResult }) {
    return (
        <>
            <Verdict result={result} />

            <Box title="Resposta">
                <div className="space-y-4">
                    <p className="font-semibold whitespace-pre-wrap">{question}</p>
                    <div className="grid gap-4 md:grid-cols-2">
                        <div>
                            <p className="mb-1 text-[13px] text-fg-muted">Sua resposta</p>
                            <pre className="rounded-lg border border-border bg-surface-sunken p-3 font-mono text-[13px] whitespace-pre-wrap">{result.answer}</pre>
                        </div>
                        {result.expectedAnswer !== null && (
                            <div>
                                <p className="mb-1 text-[13px] text-fg-muted">Resposta certa (da execução real)</p>
                                <pre className="rounded-lg border border-success/40 bg-success-subtle p-3 font-mono text-[13px] whitespace-pre-wrap">{result.expectedAnswer}</pre>
                            </div>
                        )}
                    </div>

                    {result.feedback !== null && (
                        <div>
                            <p className="mb-1 text-[13px] text-fg-muted">Correção</p>
                            <p className="leading-relaxed">{result.feedback}</p>
                        </div>
                    )}

                    {result.explanation !== null && (
                        <>
                            <div>
                                <p className="mb-1 text-[13px] text-fg-muted">O que o código faz de verdade</p>
                                <p className="leading-relaxed">{result.explanation.referenceDescription}</p>
                            </div>
                            <div>
                                <p className="mb-1 text-[13px] text-fg-muted">Saídas reais</p>
                                {result.explanation.sampleRuns.map((run) => (
                                    <pre key={run} className="mt-1 rounded-lg border border-border bg-surface-sunken px-3 py-1.5 font-mono text-[13px] whitespace-pre-wrap">
                                        {run}
                                    </pre>
                                ))}
                            </div>
                        </>
                    )}
                </div>
            </Box>

            {result.trace !== null && (
                <Box title="Passo a passo da execução">
                    {result.trace.open ? (
                        <TraceTable steps={result.trace.steps} />
                    ) : (
                        <details>
                            <summary className="cursor-pointer font-medium text-accent">Ver o passo a passo da execução</summary>
                            <div className="mt-3">
                                <TraceTable steps={result.trace.steps} />
                            </div>
                        </details>
                    )}
                    {result.trace.truncated && <p className="mt-2 text-[13px] text-fg-muted">O passo a passo foi cortado em {result.trace.steps.length} passos.</p>}
                    <p className="mt-2 text-[13px] text-fg-muted">
                        Em <code className="font-mono">if</code>, loops e <code className="font-mono">return</code>, os valores são os do momento em que a linha foi
                        alcançada.
                    </p>
                </Box>
            )}

            {result.generatedBy !== null && (
                <p className="text-xs text-fg-muted">
                    Gerado por {result.generatedBy}
                    {result.validatedBy !== null && `, conferido por ${result.validatedBy}`}.
                </p>
            )}
        </>
    );
}
