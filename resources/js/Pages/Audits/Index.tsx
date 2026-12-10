import { useForm } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import AppLayout from '../../Components/AppLayout';
import Alert from '../../Components/ui/Alert';
import Box from '../../Components/ui/Box';
import Button from '../../Components/ui/Button';

type Rate = { rate: string; count: number };

type Agreement = {
    overall: Rate;
    byLevel: Record<string, Rate>;
    levelLabels: Record<string, string>;
    byDomain: Record<string, Rate>;
};

type AuditsProps = {
    needsPromptAdjustment: boolean;
    minAgreement: string;
    scoreTolerance: string;
    reviewAgreement: Agreement;
    answerKeyAgreement: Agreement;
    realBugAgreement: Agreement;
    disagreements: {
        id: number;
        kind: string;
        reviewUrl: string | null;
        reviewId: number | null;
        pullRequest: string;
        level: string;
        domain: string;
        auditor: string;
        date: string;
        divergences: { what: string; original: string; audit: string }[];
        notes: string | null;
    }[];
    urls: { export: string; import: string };
};

const cellClass = 'px-3 py-2';

function RateTable({ heading, rates, labels = {} }: { heading: string; rates: Record<string, Rate>; labels?: Record<string, string> }) {
    return (
        <table className="w-full text-left text-sm">
            <thead className="border-b border-border text-xs text-fg-muted">
                <tr>
                    <th className={`${cellClass} font-semibold`}>{heading}</th>
                    <th className={`${cellClass} font-semibold`}>Concordância</th>
                    <th className={`${cellClass} font-semibold`}>Auditorias</th>
                </tr>
            </thead>
            <tbody className="divide-y divide-border-muted">
                {Object.entries(rates).map(([key, rate]) => (
                    <tr key={key}>
                        <td className={cellClass}>{labels[key] ?? key}</td>
                        <td className={`${cellClass} font-mono`}>{rate.rate}</td>
                        <td className={`${cellClass} font-mono`}>{rate.count}</td>
                    </tr>
                ))}
            </tbody>
        </table>
    );
}

function AgreementView({ agreement }: { agreement: Agreement }) {
    return (
        <div className="space-y-4">
            {agreement.overall.count === 0 ? (
                <p className="text-fg-muted">Nenhuma auditoria ainda.</p>
            ) : (
                <p>
                    <span className="font-display text-3xl font-semibold">{agreement.overall.rate}</span>{' '}
                    <span className="text-fg-muted">
                        de concordância geral ({agreement.overall.count} {agreement.overall.count === 1 ? 'auditoria' : 'auditorias'})
                    </span>
                </p>
            )}
            {agreement.overall.count > 0 && (
                <div className="grid gap-5 md:grid-cols-2">
                    <RateTable heading="Nível" rates={agreement.byLevel} labels={agreement.levelLabels} />
                    <RateTable heading="Domínio" rates={agreement.byDomain} />
                </div>
            )}
        </div>
    );
}

export default function Index(props: AuditsProps) {
    const [sample, setSample] = useState(10);
    const importForm = useForm({ markdown: '' });

    const sendImport = (event: FormEvent) => {
        event.preventDefault();
        importForm.post(props.urls.import, { preserveScroll: true, onSuccess: () => importForm.reset() });
    };

    return (
        <AppLayout title="Auditoria">
            <h1 className="font-display text-[28px] leading-tight font-semibold tracking-tight">Auditoria da avaliação</h1>

            {props.needsPromptAdjustment && (
                <Alert tone="danger">A concordância está abaixo de {props.minAgreement}: os prompts de avaliação precisam de ajuste.</Alert>
            )}

            <div className="grid items-start gap-5 lg:grid-cols-2">
                <Box title="Avaliação dos reviews">
                    <p className="mb-4 text-[13px] text-fg-muted">
                        Concorda quando a decisão (aprovado ou reprovado) é a mesma e a nota difere em até {props.scoreTolerance} ponto. Inclui as notas humanas.
                    </p>
                    <AgreementView agreement={props.reviewAgreement} />
                </Box>
                <Box title="Gabaritos">
                    <AgreementView agreement={props.answerKeyAgreement} />
                </Box>
                <Box title="Gabaritos de bugs reais">
                    <p className="mb-4 text-[13px] text-fg-muted">Verdade conhecida: o auditor confere se o gabarito bate com a correção original do bug.</p>
                    <AgreementView agreement={props.realBugAgreement} />
                </Box>
            </div>

            <Box title="Divergências">
                {props.disagreements.length === 0 ? (
                    <p className="text-fg-muted">Nenhuma divergência.</p>
                ) : (
                    <div className="space-y-4">
                        {props.disagreements.map((audit) => (
                            <section key={audit.id} className="rounded-control border border-border p-4">
                                <p className="mb-2 flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <strong>{audit.kind}</strong>
                                    {audit.reviewUrl !== null && (
                                        <a href={audit.reviewUrl} className="text-accent hover:underline">
                                            review {audit.reviewId}
                                        </a>
                                    )}
                                    <span>· {audit.pullRequest}</span>
                                    <span className="text-[13px] text-fg-muted">
                                        · {audit.level} · {audit.domain} · auditor {audit.auditor} · {audit.date}
                                    </span>
                                </p>
                                {audit.divergences.length > 0 && (
                                    <table className="w-full text-left text-sm">
                                        <thead className="border-b border-border text-xs text-fg-muted">
                                            <tr>
                                                <th className={`${cellClass} font-semibold`}>O quê</th>
                                                <th className={`${cellClass} font-semibold`}>Original</th>
                                                <th className={`${cellClass} font-semibold`}>Auditoria</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-border-muted">
                                            {audit.divergences.map((divergence, index) => (
                                                <tr key={index} className="align-top">
                                                    <td className={cellClass}>{divergence.what}</td>
                                                    <td className={`${cellClass} font-mono break-all`}>{divergence.original}</td>
                                                    <td className={`${cellClass} font-mono break-all`}>{divergence.audit}</td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                )}
                                {audit.notes !== null && <p className="mt-2 text-fg-muted">{audit.notes}</p>}
                            </section>
                        ))}
                    </div>
                )}
            </Box>

            <Box title="Calibração humana">
                <p className="mb-4">Exporte uma amostra para um dev sênior dar as notas e cole o arquivo preenchido abaixo.</p>
                <div className="mb-6 flex flex-wrap items-end gap-3">
                    <label className="text-[13px] font-semibold text-fg-muted">
                        Tamanho da amostra
                        <input
                            type="number"
                            min={1}
                            max={100}
                            value={sample}
                            onChange={(event) => setSample(Number(event.target.value))}
                            className="mt-1 block h-10 w-28 rounded-control border border-border bg-surface px-3 text-sm font-normal text-fg"
                        />
                    </label>
                    <a
                        href={`${props.urls.export}?sample=${sample}`}
                        className="inline-flex h-10 items-center rounded-control border border-border bg-surface px-4 text-sm font-semibold hover:bg-surface-subtle"
                    >
                        Exportar amostra (Markdown)
                    </a>
                </div>
                <form onSubmit={sendImport} className="space-y-3">
                    <label className="block text-[13px] font-semibold text-fg-muted">
                        Amostra preenchida
                        <textarea
                            rows={8}
                            value={importForm.data.markdown}
                            onChange={(event) => importForm.setData('markdown', event.target.value)}
                            className="mt-1 block w-full rounded-control border border-border bg-surface p-3 font-mono text-sm font-normal text-fg"
                        />
                    </label>
                    {importForm.errors.markdown && <Alert tone="danger">{importForm.errors.markdown}</Alert>}
                    <Button type="submit" variant="primary" disabled={importForm.processing || importForm.data.markdown.trim() === ''}>
                        Importar notas
                    </Button>
                </form>
            </Box>
        </AppLayout>
    );
}
