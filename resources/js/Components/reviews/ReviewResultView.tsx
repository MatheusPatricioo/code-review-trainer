import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import type { ViewType } from 'react-diff-view';
import DiffFile from '../diff/DiffFile';
import ViewTypeToggle from '../diff/ViewTypeToggle';
import Alert from '../ui/Alert';
import Box from '../ui/Box';
import Tag from '../ui/Tag';
import PlainPostForm from '../ui/PlainPostForm';
import MetricTiles, { type Metric } from '../ui/MetricTiles';
import type { SharedProps } from '../../types';
import ResultSummary from './ResultSummary';
import { percent, type LocatedText, type ReviewResult } from './resultTypes';
import { buttonClasses } from '../ui/Button';

type ReviewResultViewProps = {
    result: ReviewResult;
    language: string;
};

/** Brazilian decimal comma, as in the scores ("8,4"). */
const decimal = (value: number) => value.toFixed(2).replace('.', ',');

function TextBlock({ children }: { children: string }) {
    return <pre className="mt-1 rounded-control border border-border bg-surface-subtle p-3 font-sans whitespace-pre-wrap">{children}</pre>;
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

/** Feature 13: my explanation, judged apart from the verdict, next to what the answer key says. */
function SelfExplanationBox({ result, selfExplanation }: { result: ReviewResult; selfExplanation: NonNullable<ReviewResult['selfExplanation']> }) {
    const rightVerdictWrongReason = result.verdictCorrect && selfExplanation.correct === false;

    return (
        <Box title="Sua explicação × gabarito">
            {rightVerdictWrongReason && (
                <Alert tone="danger">Você acertou o veredito, mas não o motivo. Por isso este review não conta como domínio do assunto.</Alert>
            )}
            <div className="mt-3 grid gap-4 md:grid-cols-2">
                <div>
                    <p className="flex flex-wrap items-center gap-2 font-semibold">
                        Você escreveu
                        {selfExplanation.correct !== null && (
                            <span
                                className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${selfExplanation.correct ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'}`}
                            >
                                {selfExplanation.correct ? 'Explicação certa' : 'Explicação errada'}
                            </span>
                        )}
                    </p>
                    <TextBlock>{selfExplanation.text}</TextBlock>
                    {selfExplanation.feedback && <p className="mt-2">{selfExplanation.feedback}</p>}
                </div>
                <div>
                    <p className="font-semibold">O gabarito</p>
                    <p className="mt-1">
                        O certo era: <strong>{result.expectedActions.join(' ou ')}</strong>.
                    </p>
                    {result.answerKey.issues.length === 0 ? (
                        <p className="mt-1">O código estava correto.</p>
                    ) : (
                        <ul className="mt-1 list-disc pl-5">
                            {result.answerKey.issues.map((issue) => (
                                <li key={issue.location + issue.title}>{issue.title}</li>
                            ))}
                        </ul>
                    )}
                </div>
            </div>
        </Box>
    );
}

export default function ReviewResultView({ result, language }: ReviewResultViewProps) {
    const [viewType, setViewType] = useState<ViewType>('unified');
    const metrics: Metric[] = [
        { label: 'Detecção', rate: result.metrics.detection },
        { label: 'Explicações certas', rate: result.metrics.explanation },
        { label: 'Gravidade certa', rate: result.metrics.severity },
        { label: 'Qualidade dos comentários', rate: result.metrics.commentQuality },
        { label: 'Priorização', rate: result.metrics.prioritization },
        { label: 'Acionabilidade', rate: result.metrics.actionability },
        { label: 'Ruído (nits por relevante)', value: decimal(result.metrics.noise ?? 0) },
        { label: 'Pergunta de porquê', rate: result.metrics.conceptAnswer },
        { label: 'Velocidade (seu tempo ÷ referência)', value: decimal(result.metrics.speed) },
    ];

    return (
        <>
            <ResultSummary result={result} />
            {result.confidence?.sureMistake && (
                <Alert tone="danger">
                    <strong>Você tinha certeza e errou.</strong> É o erro mais importante de corrigir: a certeza não batia com o código. O porquê está no
                    feedback abaixo, e o assunto volta já no próximo PR.
                </Alert>
            )}
            {/* The page is long: the next step is also right under the score, not only at the end. */}
            <NextStep nextStep={result.nextStep} compact />

            {result.realBug && (
                <Alert>
                    <strong>Este bug aconteceu de verdade</strong>, no projeto {result.realBug.project} ({result.realBug.license}). O PR recriou o mesmo padrão no projeto de treino.{' '}
                    <a href={result.realBug.url} target="_blank" rel="noreferrer" className="text-accent hover:underline">
                        Ver a correção original
                    </a>
                </Alert>
            )}

            <Box title="Métricas">
                <MetricTiles metrics={metrics} />
                {result.feedback && <p className="mt-4 leading-relaxed whitespace-pre-wrap">{result.feedback}</p>}
            </Box>

            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="text-fg-muted">
                    Linhas em <span className="rounded bg-attention-subtle px-1.5 text-fg">destaque</span>: problemas do gabarito.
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
                            <p className="flex flex-wrap items-center gap-2">
                                <span className="font-mono text-xs font-semibold">{comment.location}</span>
                                <Tag>{comment.severity}</Tag>
                                {comment.result && <span className="text-[13px] text-fg-muted">{comment.result}</span>}
                                {comment.severityCorrect === false && <span className="text-[13px] text-danger">gravidade diferente do gabarito</span>}
                            </p>
                            <TextBlock>{comment.body}</TextBlock>
                            {comment.suggestedFix && <p className="mt-1 text-fg-muted">Correção sugerida: {comment.suggestedFix}</p>}
                            {comment.feedback && <p className="mt-1">{comment.feedback}</p>}
                        </li>
                    ))}
                </ul>
            </Box>

            {result.selfExplanation && <SelfExplanationBox result={result} selfExplanation={result.selfExplanation} />}

            <Box title="Gabarito">
                {result.answerKey.issues.length === 0 && <p>Este PR não tinha problema: o certo era aprovar sem apontar nada.</p>}
                <ul className="divide-y divide-border-muted">
                    {result.answerKey.issues.map((issue) => (
                        <li key={issue.location + issue.title} className="py-3">
                            <p className="flex flex-wrap items-center gap-2 font-semibold">
                                <span className="font-mono text-xs">{issue.location}</span>
                                <span>{issue.title}</span>
                                <Tag>{issue.severity}</Tag>
                                <span
                                    className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${issue.found ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'}`}
                                >
                                    {issue.found ? 'Encontrado' : 'Não encontrado'}
                                </span>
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

function NextStep({ nextStep, compact = false }: { nextStep: ReviewResult['nextStep']; compact?: boolean }) {
    const { player } = usePage<SharedProps>().props;

    if (nextStep.kind === 'exam') {
        return (
            <a href={nextStep.url} className={buttonClasses('primary')}>
                Voltar para a prova de nível
            </a>
        );
    }

    if (nextStep.kind === 'lesson' && compact) {
        return (
            <div>
                <PlainPostForm action={nextStep.url} label="Ir para o Modo Ensino" />
            </div>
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

    // The AI track draws a concept, a scenario or a pull request; the main track always gets a pull request.
    return (
        <div>
            <PlainPostForm action={nextStep.url} label={player.track === 'ai' ? 'Próximo' : 'Próximo PR'} loadingLabel="Buscando..." />
        </div>
    );
}
