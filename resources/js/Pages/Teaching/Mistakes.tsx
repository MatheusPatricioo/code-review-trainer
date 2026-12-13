import { router } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';
import MistakeParts from '../../Components/teaching/MistakeParts';
import Box from '../../Components/ui/Box';
import Select from '../../Components/ui/Select';
import type { MistakeSummaryItem, MistakesProps } from '../../types/teaching';
import useDomainLabel from '../../Components/useDomainLabel';

function SummaryCard({ summary }: { summary: MistakeSummaryItem }) {
    return (
        <Box
            title={summary.title}
            actions={
                <span
                    className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${summary.overcome ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'}`}
                >
                    {summary.overcome ? 'Superado' : 'Ainda não superado'}
                </span>
            }
        >
            <p className="mb-4 text-[13px] text-fg-muted">
                {summary.date}
                {summary.scope !== null && ` · ${summary.scope}`}
                {summary.lessonUrl !== null && (
                    <>
                        {' · '}
                        <a href={summary.lessonUrl} className="text-accent hover:underline">
                            ver a aula (rodada {summary.round})
                        </a>
                    </>
                )}
            </p>
            <MistakeParts parts={summary} patterns={summary.consolidated} />
            {summary.exercisePlan !== null && (
                <div className="mt-4">
                    <h3 className="mb-1.5 text-sm font-semibold">Plano de exercícios</h3>
                    <ol className="list-decimal space-y-1 pl-5">
                        {summary.exercisePlan.map((step) => (
                            <li key={step}>{step}</li>
                        ))}
                    </ol>
                </div>
            )}
        </Box>
    );
}

export default function Mistakes({ summaries, filter, options, url }: MistakesProps) {
    const domainLabel = useDomainLabel();

    const change = (name: keyof MistakesProps['filter'], value: string) => {
        const query = Object.fromEntries(Object.entries({ ...filter, [name]: value }).filter(([, chosen]) => chosen !== ''));
        router.get(url, query, { preserveScroll: true, preserveState: true });
    };
    const filtered = filter.domain !== '' || filter.topic !== '' || filter.overcome !== '';

    return (
        <AppLayout title="Meus erros">
            <div>
                <h1 className="page-title">Meus erros</h1>
                <p className="mt-1 text-fg-muted">Os resumos do Modo Ensino: o que você errou, por que importa e como reconhecer da próxima vez.</p>
            </div>

            <Box>
                <div className="flex flex-wrap gap-4">
                    <Select label="Domínio" id="domain" value={filter.domain} onChange={(event) => change('domain', event.target.value)}>
                        <option value="">Todos</option>
                        {options.domains.map((domain) => (
                            <option key={domain} value={domain}>
                                {domainLabel(domain)}
                            </option>
                        ))}
                    </Select>
                    <Select label="Tópico" id="topic" value={filter.topic} onChange={(event) => change('topic', event.target.value)}>
                        <option value="">Todos</option>
                        {options.topics.map((topic) => (
                            <option key={topic} value={topic}>
                                {topic}
                            </option>
                        ))}
                    </Select>
                    <Select label="Situação" id="overcome" value={filter.overcome} onChange={(event) => change('overcome', event.target.value)}>
                        <option value="">Todos</option>
                        <option value="no">Ainda não superados</option>
                        <option value="yes">Superados</option>
                    </Select>
                </div>
            </Box>

            {summaries.length === 0 ? (
                <p className="text-fg-muted">Nenhum resumo de erro{filtered ? ' com esses filtros' : ' ainda'}.</p>
            ) : (
                summaries.map((summary) => <SummaryCard key={summary.id} summary={summary} />)
            )}
        </AppLayout>
    );
}
