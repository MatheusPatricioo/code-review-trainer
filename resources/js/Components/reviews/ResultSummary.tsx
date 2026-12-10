import { usePage } from '@inertiajs/react';
import type { SharedProps } from '../../types';
import XpGain from '../player/XpGain';
import type { ReviewResult } from './resultTypes';

/** The top of the result: the score, whether it passed, the main facts and the XP. */
export default function ResultSummary({ result }: { result: ReviewResult }) {
    const { player } = usePage<SharedProps>().props;
    const rpg = player.theme === 'rpg';
    const verdict = rpg ? (result.passed ? 'Missão cumprida' : 'Missão falhou') : result.passed ? 'Aprovado' : 'Abaixo da nota mínima';
    const facts = [
        result.issuesTotal === 0 ? 'PR sem problemas' : `${result.issuesFound} de ${result.issuesTotal} problemas encontrados`,
        `${result.falsePositiveCount} ${result.falsePositiveCount === 1 ? 'falso positivo' : 'falsos positivos'}`,
        result.verdictCorrect ? 'Veredito certo' : 'Veredito errado',
        `Seu tempo ${result.timeSpent} · referência ${result.referenceTime}`,
    ];

    return (
        <section
            role="status"
            className={`flex flex-wrap items-center gap-5 rounded-2xl border bg-surface p-5 shadow-card ${result.passed ? 'border-success/40' : 'border-danger/40'} rpg:border-frame`}
        >
            <div className={`font-display text-5xl leading-none font-bold ${result.passed ? 'text-success' : 'text-danger'} rpg:text-[#f4e7c3]`}>
                {result.finalScore.toFixed(1).replace('.', ',')}
                <span className="text-lg font-medium text-fg-subtle"> / 10</span>
            </div>
            <div className="min-w-0 flex-1">
                <p className="font-display text-xl font-semibold">{verdict}</p>
                <ul className="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-[13px] text-fg-muted">
                    {facts.map((fact) => (
                        <li key={fact}>{fact}</li>
                    ))}
                </ul>
            </div>
            {result.xp && (
                <div className="text-right">
                    <XpGain amount={result.xp.amount} rpg={rpg} />
                    <p className="mt-1.5 max-w-72 text-xs text-fg-muted">
                        {result.xp.reason}
                        {result.xp.bonus > 0 && `, com bônus de ${result.xp.bonus} XP por aprovar um PR bom sem inventar problema`}. Saldo no nível:{' '}
                        {result.xp.balanceAfter} XP.
                    </p>
                </div>
            )}
        </section>
    );
}
