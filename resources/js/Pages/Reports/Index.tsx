import { router } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../Components/AppLayout';
import Box from '../../Components/ui/Box';
import Button from '../../Components/ui/Button';
import type { Option } from '../../types';

type ReportState = 'ready' | 'writing' | 'failed';

type IndexProps = {
    reports: { id: number; url: string; period: string; start: string; end: string; pullRequests: number; state: ReportState }[];
    periods: Option[];
    storeUrl: string;
};

const stateLabels: Record<ReportState, string | null> = {
    ready: null,
    writing: 'texto sendo escrito',
    failed: 'texto não escrito',
};

export default function Index({ reports, periods, storeUrl }: IndexProps) {
    const [sending, setSending] = useState(false);
    const generate = (period: string) => router.post(storeUrl, { period }, { onStart: () => setSending(true), onFinish: () => setSending(false) });

    return (
        <AppLayout title="Relatórios">
            <h1 className="font-display text-[28px] leading-tight font-semibold tracking-tight">Relatórios</h1>

            <Box>
                <p className="mb-4 text-fg-muted">Os relatórios semanais saem toda segunda e os mensais todo dia 1. Também dá para gerar agora:</p>
                <div className="flex flex-wrap gap-2">
                    {periods.map((period) => (
                        <Button key={period.value} disabled={sending} onClick={() => generate(period.value)}>
                            Gerar relatório {period.label.toLowerCase()}
                        </Button>
                    ))}
                </div>
            </Box>

            <Box title="Todos os relatórios" flush>
                {reports.length === 0 ? (
                    <p className="px-5 py-4 text-fg-muted">Nenhum relatório ainda.</p>
                ) : (
                    <ul className="divide-y divide-border-muted">
                        {reports.map((report) => (
                            <li key={report.id}>
                                <a href={report.url} className="flex flex-wrap items-center gap-x-3 gap-y-1 px-5 py-3 hover:bg-surface-subtle">
                                    <span className="font-semibold text-accent">{report.period}</span>
                                    <span className="text-fg-muted">
                                        {report.start} a {report.end}
                                    </span>
                                    <span className="font-mono text-[13px] text-fg-muted">{report.pullRequests} PRs</span>
                                    {stateLabels[report.state] !== null && (
                                        <span
                                            className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                                                report.state === 'failed' ? 'bg-danger-subtle text-danger' : 'bg-accent-subtle text-accent'
                                            }`}
                                        >
                                            {stateLabels[report.state]}
                                        </span>
                                    )}
                                </a>
                            </li>
                        ))}
                    </ul>
                )}
            </Box>
        </AppLayout>
    );
}
