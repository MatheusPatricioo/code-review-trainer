import { router, usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';
import { Legend, PolarAngleAxis, PolarGrid, PolarRadiusAxis, Radar, RadarChart, ResponsiveContainer, Tooltip, type BaseTickContentProps } from 'recharts';
import AppLayout from '../../Components/AppLayout';
import { chartColors, legendStyle, tooltipStyle } from '../../Components/charts/chartTheme';
import Avatar from '../../Components/player/Avatar';
import TitleBadge from '../../Components/player/TitleBadge';
import XpBar from '../../Components/player/XpBar';
import Box from '../../Components/ui/Box';
import Button from '../../Components/ui/Button';
import Select from '../../Components/ui/Select';
import type { SharedProps, Theme } from '../../types';

type Area = {
    area: string;
    label: string;
    value: number | null;
    trainedTopics: { topic: string; averageScore: string; correct: number; wrong: number }[];
    untrainedTopics: string[];
    commonMistakes: { topic: string | null; mistake: string }[];
    trainUrl: string | null;
};

type ProfileProps = {
    radar: { area: string; label: string; current: number; overlay: number | null }[];
    overlayLabel: string | null;
    layer: string | null;
    date: string | null;
    layerMissing: boolean;
    hasPlacement: boolean;
    highlights: { strongest: string | null; weakest: string | null; mostImproved: string | null } | null;
    areas: Area[];
    activities: {
        level: string;
        reviews: number;
        passedReviews: number;
        approvalRate: string;
        levelExams: number;
        passedLevelExams: number;
        solvedExercises: number;
        masteredTopics: number;
        realBugsFound: number;
    }[];
    urls: { show: string; edit: string; theme: string };
};

function Header({ urls }: { urls: ProfileProps['urls'] }) {
    const { player } = usePage<SharedProps>().props;
    const nextTheme: Theme = player.theme === 'rpg' ? 'neutral' : 'rpg';

    return (
        <section className="flex flex-wrap items-center gap-5 rounded-2xl border border-frame bg-surface p-6 shadow-card">
            <Avatar name={player.name} url={player.avatarUrl} size={72} />
            <div className="min-w-60 flex-1 space-y-2">
                <h1 className="font-display text-[28px] leading-tight font-semibold tracking-tight">{player.name}</h1>
                <TitleBadge player={player} />
                <div className="max-w-sm">
                    <XpBar player={player} />
                </div>
            </div>
            <div className="flex flex-wrap gap-2">
                <Button onClick={() => router.put(urls.theme, { theme: nextTheme }, { preserveScroll: true })}>
                    {player.theme === 'rpg' ? 'Desligar o Modo RPG' : 'Modo RPG'}
                </Button>
                <a href={urls.edit} className="inline-flex h-10 items-center rounded-lg border border-border bg-surface px-4 text-sm font-semibold hover:bg-surface-subtle">
                    Editar perfil
                </a>
            </div>
        </section>
    );
}

function LayerPicker({ layer, date, hasPlacement, showUrl }: { layer: string | null; date: string | null; hasPlacement: boolean; showUrl: string }) {
    const [chosenLayer, setChosenLayer] = useState(layer ?? '');
    const [chosenDate, setChosenDate] = useState(date ?? '');
    // Like the other filters, the comparison applies on change; "Uma data" waits for the date.
    const show = (nextLayer: string, nextDate: string) => {
        if (nextLayer === 'date' && nextDate === '') {
            return;
        }
        const query: Record<string, string> = {};
        if (nextLayer !== '') {
            query.layer = nextLayer;
        }
        if (nextLayer === 'date') {
            query.date = nextDate;
        }
        router.get(showUrl, query, { preserveScroll: true });
    };

    return (
        <div className="flex flex-wrap items-end gap-3">
            <Select label="Comparar com" id="layer" value={chosenLayer} onChange={(event) => {
                    setChosenLayer(event.target.value);
                    show(event.target.value, chosenDate);
                }}
            >
                <option value="">Nada</option>
                <option value="placement" disabled={!hasPlacement}>
                    Nivelamento
                </option>
                <option value="month">Um mês atrás</option>
                <option value="date">Uma data</option>
            </Select>
            {chosenLayer === 'date' && (
                <label className="text-[13px] font-semibold text-fg-muted">
                    Data
                    <input
                        type="date"
                        value={chosenDate}
                        onChange={(event) => {
                            setChosenDate(event.target.value);
                            show('date', event.target.value);
                        }}
                        className="mt-1 block h-10 rounded-lg border border-border bg-surface px-3 text-sm font-normal text-fg"
                    />
                </label>
            )}
        </div>
    );
}

function SkillRadar({ radar, overlayLabel, onSelect }: { radar: ProfileProps['radar']; overlayLabel: string | null; onSelect: (area: string) => void }) {
    const areaByLabel = new Map(radar.map((point) => [point.label, point.area]));
    const hasOverlay = radar.some((point) => point.overlay !== null);

    return (
        <div className="h-[420px] w-full">
            <ResponsiveContainer width="100%" height="100%">
                <RadarChart data={radar} outerRadius="72%">
                    <PolarGrid stroke={chartColors.grid} />
                    <PolarAngleAxis
                        dataKey="label"
                        tick={({ x, y, textAnchor, payload }: BaseTickContentProps) => (
                            <text
                                x={x}
                                y={y}
                                textAnchor={textAnchor}
                                className="cursor-pointer fill-fg text-xs font-medium hover:fill-accent"
                                onClick={() => onSelect(areaByLabel.get(String(payload.value)) ?? '')}
                            >
                                {String(payload.value)}
                            </text>
                        )}
                    />
                    <PolarRadiusAxis domain={[0, 100]} tickCount={5} tick={{ fill: chartColors.axis, fontSize: 11 }} axisLine={false} />
                    <Radar name="Agora" dataKey="current" stroke={chartColors.primary} fill={chartColors.primary} fillOpacity={0.3} dot={{ r: 4 }} isAnimationActive={false} />
                    {hasOverlay && (
                        <Radar
                            name={overlayLabel ?? 'Comparação'}
                            dataKey="overlay"
                            stroke={chartColors.secondary}
                            fill={chartColors.secondary}
                            fillOpacity={0.12}
                            strokeDasharray="6 4"
                            isAnimationActive={false}
                        />
                    )}
                    <Tooltip contentStyle={tooltipStyle} />
                    <Legend wrapperStyle={legendStyle} />
                </RadarChart>
            </ResponsiveContainer>
        </div>
    );
}

function AreaPanel({ area }: { area: Area }) {
    return (
        <div className="space-y-4">
            <h3 className="font-display text-lg font-semibold">
                {area.label}: {area.value ?? 'sem dados'}
            </h3>
            {area.trainedTopics.length > 0 && (
                <div>
                    <p className="mb-1.5 text-sm font-semibold">Tópicos que já revisei (do mais fraco ao mais forte)</p>
                    <ul className="divide-y divide-border-muted rounded-lg border border-border">
                        {area.trainedTopics.map((standing) => (
                            <li key={standing.topic} className="flex flex-wrap justify-between gap-2 px-3 py-2">
                                <span>{standing.topic}</span>
                                <span className="text-[13px] text-fg-muted">
                                    nota média <strong className="font-mono text-fg">{standing.averageScore}</strong> · {standing.correct} certos, {standing.wrong} errados
                                </span>
                            </li>
                        ))}
                    </ul>
                </div>
            )}
            {area.untrainedTopics.length > 0 && (
                <div>
                    <p className="mb-1.5 text-sm font-semibold">Tópicos ainda não revisados</p>
                    <div className="flex flex-wrap gap-1.5">
                        {area.untrainedTopics.map((topic) => (
                            <span key={topic} className="rounded-full border border-border px-2.5 py-0.5 text-xs text-fg-muted">
                                {topic}
                            </span>
                        ))}
                    </div>
                </div>
            )}
            <div>
                <p className="mb-1.5 text-sm font-semibold">Erros mais comuns</p>
                {area.commonMistakes.length === 0 ? (
                    <p className="text-fg-muted">Nenhum erro registrado nesta área.</p>
                ) : (
                    <ul className="list-disc space-y-1 pl-5">
                        {area.commonMistakes.map((mistake) => (
                            <li key={mistake.mistake}>
                                {mistake.topic !== null && <strong>{mistake.topic}: </strong>}
                                {mistake.mistake}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
            {area.trainUrl !== null ? (
                <Button variant="primary" onClick={() => router.post(area.trainUrl as string)}>
                    Treinar só esta área (modo foco)
                </Button>
            ) : (
                <p className="text-fg-muted">Esta área chega com a trilha Dev IA.</p>
            )}
        </div>
    );
}

export default function Show(props: ProfileProps) {
    const [selectedArea, setSelectedArea] = useState(props.areas[0]?.area ?? '');
    const areasRef = useRef<HTMLDivElement>(null);
    const selected = props.areas.find((area) => area.area === selectedArea);
    const selectFromRadar = (area: string) => {
        setSelectedArea(area);
        areasRef.current?.scrollIntoView({ behavior: 'smooth' });
    };

    return (
        <AppLayout title="Perfil">
            <Header urls={props.urls} />

            <div className="grid items-start gap-5 lg:grid-cols-[3fr_2fr]">
                <Box title="Perfil de habilidades">
                    <LayerPicker layer={props.layer} date={props.date} hasPlacement={props.hasPlacement} showUrl={props.urls.show} />
                    {props.layerMissing && <p className="mt-3 text-fg-muted">Ainda não há um retrato do perfil para essa camada.</p>}
                    <SkillRadar radar={props.radar} overlayLabel={props.overlayLabel} onSelect={selectFromRadar} />
                    <p className="text-[13px] text-fg-muted">Clique no nome de uma área (ou num botão abaixo) para ver os tópicos e os erros dela.</p>
                </Box>

                <Box title="Destaques">
                    {props.highlights === null ? (
                        <p className="text-fg-muted">Faça reviews ou exercícios de leitura para o radar ganhar forma.</p>
                    ) : (
                        <dl className="space-y-3">
                            <div>
                                <dt className="text-[13px] text-fg-muted">Mais forte</dt>
                                <dd className="font-semibold text-success">{props.highlights.strongest}</dd>
                            </div>
                            <div>
                                <dt className="text-[13px] text-fg-muted">Mais fraca</dt>
                                <dd className="font-semibold text-danger">{props.highlights.weakest}</dd>
                            </div>
                            <div>
                                <dt className="text-[13px] text-fg-muted">Mais melhorou</dt>
                                <dd className="font-semibold">{props.highlights.mostImproved ?? <span className="font-normal text-fg-muted">ainda sem comparação</span>}</dd>
                            </div>
                        </dl>
                    )}
                </Box>
            </div>

            <div ref={areasRef}>
                <Box title="Áreas">
                    <div className="mb-5 flex flex-wrap gap-2" role="tablist">
                        {props.areas.map((area) => (
                            <button
                                key={area.area}
                                type="button"
                                role="tab"
                                aria-selected={area.area === selectedArea}
                                onClick={() => setSelectedArea(area.area)}
                                className={`rounded-full border px-3 py-1 text-[13px] font-medium transition-colors ${
                                    area.area === selectedArea ? 'border-primary bg-primary text-on-primary' : 'border-border bg-surface hover:bg-surface-subtle'
                                }`}
                            >
                                {area.label} · {area.value ?? '—'}
                            </button>
                        ))}
                    </div>
                    {selected !== undefined && <AreaPanel area={selected} />}
                </Box>
            </div>

            <Box title="O que já fiz" flush>
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b border-border text-xs text-fg-muted">
                            <tr>
                                {['Nível', 'Reviews', 'Aprovados', 'Taxa de aprovação', 'Provas (aprovadas)', 'Exercícios resolvidos', 'Tópicos dominados', 'Bugs reais encontrados'].map((header) => (
                                    <th key={header} className="px-5 py-2.5 font-semibold">
                                        {header}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border-muted">
                            {props.activities.map((activity) => (
                                <tr key={activity.level}>
                                    <td className="px-5 py-2.5 font-medium">{activity.level}</td>
                                    <td className="px-5 py-2.5 font-mono">{activity.reviews}</td>
                                    <td className="px-5 py-2.5 font-mono">{activity.passedReviews}</td>
                                    <td className="px-5 py-2.5 font-mono">{activity.approvalRate}</td>
                                    <td className="px-5 py-2.5 font-mono">
                                        {activity.levelExams} ({activity.passedLevelExams})
                                    </td>
                                    <td className="px-5 py-2.5 font-mono">{activity.solvedExercises}</td>
                                    <td className="px-5 py-2.5 font-mono">{activity.masteredTopics}</td>
                                    <td className="px-5 py-2.5 font-mono">{activity.realBugsFound}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
                <p className="px-5 py-3 text-[13px] text-fg-muted">Os contadores são só estatística: nenhum deles é pré-requisito para nada.</p>
            </Box>
        </AppLayout>
    );
}
