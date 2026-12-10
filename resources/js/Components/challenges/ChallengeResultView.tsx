import { usePage } from '@inertiajs/react';
import type { SharedProps } from '../../types';
import type { ChallengeResult } from '../../types/challenges';
import XpGain from '../player/XpGain';
import Box from '../ui/Box';

const formatScore = (score: number) => score.toFixed(1).replace('.', ',');

function Summary({ result }: { result: ChallengeResult }) {
    const { player } = usePage<SharedProps>().props;
    const rpg = player.theme === 'rpg';
    const verdict = rpg ? (result.passed ? 'Missão cumprida' : 'Missão falhou') : result.passed ? 'Aprovado' : 'Abaixo da nota mínima';
    const covered = result.keyPoints.filter((keyPoint) => keyPoint.covered).length;

    return (
        <section
            role="status"
            className={`flex flex-wrap items-center gap-5 rounded-2xl border bg-surface p-5 shadow-card ${result.passed ? 'border-success/40' : 'border-danger/40'} rpg:border-frame`}
        >
            <div className={`font-display text-5xl leading-none font-bold ${result.passed ? 'text-success' : 'text-danger'} rpg:text-[#f4e7c3]`}>
                {formatScore(result.finalScore)}
                <span className="text-lg font-medium text-fg-subtle"> / 10</span>
            </div>
            <div className="min-w-0 flex-1">
                <p className="font-display text-xl font-semibold">{verdict}</p>
                <ul className="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-[13px] text-fg-muted">
                    <li>
                        {covered} de {result.keyPoints.length} pontos-chave
                    </li>
                    <li>Resposta {formatScore(result.answerScore)}</li>
                    <li>
                        Porquê {formatScore(result.whyScore)}
                        {result.whyVerdict !== null && ` (${result.whyVerdict.toLowerCase()})`}
                    </li>
                </ul>
            </div>
            {result.xp && (
                <div className="text-right">
                    <XpGain amount={result.xp.amount} rpg={rpg} />
                    <p className="mt-1.5 max-w-72 text-xs text-fg-muted">
                        {result.xp.reason}. Saldo no nível: {result.xp.balanceAfter} XP.
                    </p>
                </div>
            )}
        </section>
    );
}

/** The evaluation of a concept or scenario challenge, with the answer key it was compared to. */
export default function ChallengeResultView({ result }: { result: ChallengeResult }) {
    return (
        <>
            <Summary result={result} />

            {result.feedback !== null && (
                <Box title="Avaliação">
                    <p className="whitespace-pre-wrap">{result.feedback}</p>
                </Box>
            )}

            {result.wrongStatements.length > 0 && (
                <Box title="Afirmações erradas na sua resposta">
                    <ul className="list-disc space-y-1 pl-5 text-danger">
                        {result.wrongStatements.map((statement) => (
                            <li key={statement}>
                                <span className="text-fg">{statement}</span>
                            </li>
                        ))}
                    </ul>
                </Box>
            )}

            <Box title="Gabarito" flush>
                <ul className="divide-y divide-border-muted">
                    {result.keyPoints.map((keyPoint) => (
                        <li key={keyPoint.text} className="flex items-start gap-3 px-4 py-3">
                            <span
                                className={`mt-0.5 shrink-0 rounded-full px-2 py-0.5 text-xs font-semibold ${
                                    keyPoint.covered ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'
                                }`}
                            >
                                {keyPoint.covered ? 'Você cobriu' : 'Faltou'}
                            </span>
                            <span>{keyPoint.text}</span>
                        </li>
                    ))}
                </ul>
                <div className="space-y-3 border-t border-border px-4 py-3">
                    <div>
                        <p className="text-[13px] font-semibold text-fg-muted">Explicação</p>
                        <p className="whitespace-pre-wrap">{result.explanation}</p>
                    </div>
                    <div>
                        <p className="text-[13px] font-semibold text-fg-muted">Resposta esperada para o porquê</p>
                        <p className="whitespace-pre-wrap">{result.whyExpectedAnswer}</p>
                    </div>
                </div>
            </Box>

            <p className="text-xs text-fg-subtle">
                Gerado por {result.models.generatedBy} · validado por {result.models.validatedBy ?? '—'} · avaliado por{' '}
                {result.models.evaluatedBy ?? '—'}
            </p>
        </>
    );
}
