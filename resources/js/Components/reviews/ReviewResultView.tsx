import { useState } from 'react';
import type { ViewType } from 'react-diff-view';
import DiffFile from '../diff/DiffFile';
import ViewTypeToggle from '../diff/ViewTypeToggle';
import Alert from '../ui/Alert';
import Box from '../ui/Box';
import PlainPostForm from '../ui/PlainPostForm';
import { percent, type LocatedText, type ReviewResult } from './resultTypes';

type ReviewResultViewProps = {
    result: ReviewResult;
    language: string;
};

function TextBlock({ children }: { children: string }) {
    return <pre className="mt-1 whitespace-pre-wrap rounded-md border border-border bg-surface-subtle p-3 font-sans">{children}</pre>;
}

function XpGain({ xp }: { xp: NonNullable<ReviewResult['xp']> }) {
    const tone = xp.amount > 0 ? 'text-success' : xp.amount < 0 ? 'text-danger' : 'text-fg-muted';
    const amount = xp.amount > 0 ? `+${xp.amount} XP` : xp.amount < 0 ? `−${Math.abs(xp.amount)} XP` : '0 XP (neutro)';

    return (
        <Box>
            <span className={`mr-2 inline-block text-lg font-bold motion-safe:animate-bounce ${tone}`}>{amount}</span>
            <span className="text-fg-muted">
                {xp.reason}
                {xp.bonus > 0 && `, com bônus de ${xp.bonus} XP por aprovar um PR bom sem inventar problema`}. Saldo no nível: {xp.balanceAfter} XP.
            </span>
        </Box>
    );
}

function LocatedList({ title, items }: { title: string; items: LocatedText[] }) {
    if (items.length === 0) {
        return null;
    }

    return (
        <div className="mt-4">
            <h3 className="font-semibold">{title}</h3>
            {items.map((item) => (
                <p key={item.location + item.text} className="mt-1">
                    <span className="font-mono text-xs font-semibold">{item.location}:</span> {item.text}
                </p>
            ))}
        </div>
    );
}

export default function ReviewResultView({ result, language }: ReviewResultViewProps) {
    const [viewType, setViewType] = useState<ViewType>('unified');
    const metrics: [string, string][] = [
        ['Detecção', percent(result.metrics.detection)],
        ['Explicações certas', percent(result.metrics.explanation)],
        ['Gravidade certa', percent(result.metrics.severity)],
        ['Qualidade dos comentários', percent(result.metrics.commentQuality)],
        ['Priorização', percent(result.metrics.prioritization)],
        ['Acionabilidade (comentários relevantes com correção)', percent(result.metrics.actionability)],
        ['Ruído (nits por comentário relevante)', (result.metrics.noise ?? 0).toFixed(2)],
        ['Pergunta de porquê', percent(result.metrics.conceptAnswer)],
        ['Velocidade (seu tempo ÷ referência)', result.metrics.speed.toFixed(2)],
    ];

    return (
        <>
            <Alert tone={result.passed ? 'success' : 'danger'}>
                <p>
                    <strong className="text-xl">Nota {result.finalScore.toFixed(1)} / 10</strong> ({result.passed ? 'aprovado' : 'abaixo da nota mínima'})
                </p>
                <p>
                    Problemas encontrados: {result.issuesFound} de {result.issuesTotal} · Falsos positivos: {result.falsePositiveCount} ·{' '}
                    {result.verdictCorrect ? 'Veredito certo' : 'Veredito errado'}
                </p>
                <p>
                    Você levou {result.timeSpent}; a referência é {result.referenceTime}
                </p>
            </Alert>

            {result.xp && <XpGain xp={result.xp} />}

            <Box title="Métricas">
                <dl className="grid grid-cols-[1fr_auto] gap-x-6 gap-y-1">
                    {metrics.map(([label, value]) => (
                        <div key={label} className="contents">
                            <dt>{label}</dt>
                            <dd className="text-right font-mono">{value}</dd>
                        </div>
                    ))}
                </dl>
                {result.feedback && <p className="mt-4 whitespace-pre-wrap">{result.feedback}</p>}
            </Box>

            <div className="flex items-center justify-between">
                <p className="text-fg-muted">
                    Linhas em <span className="bg-attention-subtle px-1">amarelo</span>: problemas do gabarito.
                </p>
                <ViewTypeToggle value={viewType} onChange={setViewType} />
            </div>
            {result.files.map((file) => (
                <DiffFile key={file.path} file={file} language={language} viewType={viewType} highlightedLines={file.issueLines} />
            ))}

            <Box title="Seus comentários">
                {result.generalComment && (
                    <div className="mb-4">
                        <p className="font-semibold">Comentário geral:</p>
                        <TextBlock>{result.generalComment}</TextBlock>
                    </div>
                )}
                {result.comments.length === 0 && <p className="text-fg-muted">Nenhum comentário.</p>}
                <ul className="divide-y divide-border-muted">
                    {result.comments.map((comment) => (
                        <li key={comment.location + comment.body} className="py-3">
                            <p>
                                <span className="font-mono text-xs font-semibold">{comment.location}</span> ({comment.severity}) · {comment.result}
                                {comment.severityCorrect === false && ' · gravidade diferente do gabarito'}
                            </p>
                            <TextBlock>{comment.body}</TextBlock>
                            {comment.suggestedFix && <p className="mt-1 text-fg-muted">Correção sugerida: {comment.suggestedFix}</p>}
                            {comment.feedback && <p className="mt-1">{comment.feedback}</p>}
                        </li>
                    ))}
                </ul>
            </Box>

            <Box title="Gabarito">
                {result.answerKey.issues.length === 0 && <p>Este PR não tinha problema: o certo era aprovar sem apontar nada.</p>}
                <ul className="divide-y divide-border-muted">
                    {result.answerKey.issues.map((issue) => (
                        <li key={issue.location + issue.title} className="py-3">
                            <p className="font-semibold">
                                <span className="font-mono text-xs">{issue.location}</span> · {issue.title} ({issue.severity}) ·{' '}
                                <span className={issue.found ? 'text-success' : 'text-danger'}>{issue.found ? 'Encontrado' : 'Não encontrado'}</span>
                            </p>
                            <p className="mt-1">{issue.explanation}</p>
                            {issue.fix !== '' && (
                                <p className="mt-1">
                                    <strong>Correção:</strong> {issue.fix}
                                </p>
                            )}
                        </li>
                    ))}
                </ul>
                <LocatedList title="Parecia errado, mas está certo" items={result.answerKey.distractors} />
                <LocatedList title="Observações aceitáveis (não contam nem descontam)" items={result.answerKey.acceptableAlternatives} />
                <p className="mt-4 text-xs text-fg-muted">
                    Gerado por {result.models.generatedBy} · validado por {result.models.validatedBy} · review avaliado por {result.models.evaluatedBy}
                </p>
            </Box>

            {result.conceptQuestion && (
                <Box title={`Pergunta de porquê · ${percent(result.conceptQuestion.score)}`}>
                    <p className="whitespace-pre-wrap">{result.conceptQuestion.question}</p>
                    <p className="mt-3 font-semibold">Sua resposta:</p>
                    <TextBlock>{result.conceptQuestion.answer}</TextBlock>
                    {result.conceptQuestion.expectedAnswer && (
                        <p className="mt-3">
                            <strong>Resposta esperada:</strong> {result.conceptQuestion.expectedAnswer}
                        </p>
                    )}
                    {result.conceptQuestion.feedback && <p className="mt-2">{result.conceptQuestion.feedback}</p>}
                </Box>
            )}

            {result.deepDive && (
                <Box title={`Aprofundamento · ${percent(result.deepDive.score)}`}>
                    <p>{result.deepDive.feedback}</p>
                    <p className="mt-2 text-fg-muted">
                        Conceitos cobertos: {result.deepDive.conceptsCovered.length === 0 ? 'nenhum' : result.deepDive.conceptsCovered.join(', ')}. Esperados:{' '}
                        {result.deepDive.expectedConcepts.join(', ')}.
                    </p>
                    <TextBlock>{result.deepDive.text}</TextBlock>
                    {result.deepDive.followUps.map((followUp) => (
                        <div key={followUp.position} className="mt-3">
                            <p className="font-semibold">
                                {followUp.position}. {followUp.question}
                            </p>
                            <TextBlock>{followUp.answer ?? ''}</TextBlock>
                            <p className="mt-1">{followUp.feedback}</p>
                        </div>
                    ))}
                </Box>
            )}

            {result.levelChange && (
                <Alert>
                    Seu nível mudou de {result.levelChange.from} para {result.levelChange.to}.{' '}
                    <a href={result.levelChange.url} className="text-accent hover:underline">
                        Ver o motivo e o que fazer
                    </a>
                </Alert>
            )}

            <NextStep nextStep={result.nextStep} />
        </>
    );
}

function NextStep({ nextStep }: { nextStep: ReviewResult['nextStep'] }) {
    if (nextStep.kind === 'exam') {
        return (
            <a href={nextStep.url} className="inline-block rounded-md bg-success px-4 py-1.5 font-medium text-white hover:bg-success-hover">
                Voltar para a prova de nível
            </a>
        );
    }

    if (nextStep.kind === 'lesson') {
        return (
            <Box>
                <p className="mb-3">Antes do próximo PR, o Modo Ensino mostra o resumo do erro, explica o conceito e passa exercícios do mesmo tópico.</p>
                <PlainPostForm action={nextStep.url} label="Ir para o Modo Ensino" />
            </Box>
        );
    }

    return <PlainPostForm action={nextStep.url} label="Próximo PR" loadingLabel="Buscando um PR pronto..." />;
}
