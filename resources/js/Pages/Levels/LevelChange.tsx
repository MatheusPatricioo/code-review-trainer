import AppLayout from '../../Components/AppLayout';
import Box from '../../Components/ui/Box';
import { buttonClasses } from '../../Components/ui/Button';
import useDomainLabel from '../../Components/useDomainLabel';

type Promotion = {
    reviewCount: number;
    masteredTopics: string[];
    domains: { domain: string; reviewCount: number; averageScore: string }[];
};

type Demotion = {
    reason: string | null;
    weakTopics: { name: string; averageScore: string }[];
    consolidatedSummary: { whyItMatters: string; whatWentWrong: string[] } | null;
    requirements: string[];
};

type Placement = {
    skipped: boolean;
    startingDifficulty: number | null;
    strengths: string[];
    weaknesses: string[];
};

type LevelChangeProps = {
    kind: 'promotion' | 'demotion' | 'placement' | 'manual';
    from: string;
    to: string;
    date: string;
    dashboardUrl: string;
    promotion: Promotion | null;
    demotion: Demotion | null;
    placement: Placement | null;
};

const headlines: Record<LevelChangeProps['kind'], (to: string) => string> = {
    promotion: (to) => `Você subiu para ${to}`,
    demotion: (to) => `Você desceu para ${to}`,
    placement: (to) => `Nivelamento: o treino começa no ${to}`,
    manual: (to) => `Você escolheu treinar no ${to}`,
};

function BulletList({ items }: { items: string[] }) {
    return (
        <ul className="list-disc space-y-1 pl-5">
            {items.map((item) => (
                <li key={item}>{item}</li>
            ))}
        </ul>
    );
}

function PromotionDetails({ from, promotion }: { from: string; promotion: Promotion }) {
    const domainLabel = useDomainLabel();

    return (
        <Box title={`O que você dominou no ${from}`}>
            <p className="mb-3 text-fg-muted">{promotion.reviewCount} reviews no nível.</p>
            {promotion.masteredTopics.length === 0 ? (
                <p className="text-fg-muted">Nenhum tópico marcado como dominado no Modo Ensino.</p>
            ) : (
                <BulletList items={promotion.masteredTopics} />
            )}
            {promotion.domains.length > 0 && (
                <table className="mt-4 w-full text-left text-sm">
                    <thead className="text-xs text-fg-muted">
                        <tr className="border-b border-border">
                            <th className="py-2 font-semibold">Domínio</th>
                            <th className="py-2 font-semibold">Reviews</th>
                            <th className="py-2 font-semibold">Média</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-border-muted">
                        {promotion.domains.map((domain) => (
                            <tr key={domain.domain}>
                                <td className="py-2">{domainLabel(domain.domain)}</td>
                                <td className="py-2 font-mono">{domain.reviewCount}</td>
                                <td className="py-2 font-mono">{domain.averageScore}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            )}
        </Box>
    );
}

function DemotionDetails({ from, demotion }: { from: string; demotion: Demotion }) {
    return (
        <>
            <Box title="Motivo">
                <p>{demotion.reason}. A dificuldade já tinha sido reduzida e não resolveu.</p>
                <p className="mt-2 text-fg-muted">O histórico continua. Descer é para reforçar a base antes de tentar de novo.</p>
            </Box>
            <div className="grid gap-5 md:grid-cols-2">
                <Box title="Tópicos para reforçar">
                    {demotion.weakTopics.length === 0 ? (
                        <p className="text-fg-muted">Ainda não há tópicos com reviews suficientes.</p>
                    ) : (
                        <BulletList items={demotion.weakTopics.map((topic) => `${topic.name} (média ${topic.averageScore})`)} />
                    )}
                </Box>
                <Box title={`O que falta para voltar ao ${from}`}>
                    <BulletList items={demotion.requirements} />
                </Box>
            </div>
            {demotion.consolidatedSummary !== null && (
                <Box title="Resumo dos seus erros">
                    <p className="mb-3">{demotion.consolidatedSummary.whyItMatters}</p>
                    <BulletList items={demotion.consolidatedSummary.whatWentWrong} />
                </Box>
            )}
        </>
    );
}

function PlacementDetails({ placement }: { placement: Placement }) {
    return (
        <Box title="Ponto de partida">
            {placement.skipped && <p className="mb-3 text-fg-muted">O nivelamento foi pulado: o treino começa no nível escolhido.</p>}
            {placement.startingDifficulty !== null && <p className="mb-3">Dificuldade inicial: {placement.startingDifficulty}.</p>}
            <div className="grid gap-5 md:grid-cols-2">
                {placement.strengths.length > 0 && (
                    <div>
                        <h3 className="mb-2 text-sm font-semibold">Pontos fortes</h3>
                        <BulletList items={placement.strengths} />
                    </div>
                )}
                {placement.weaknesses.length > 0 && (
                    <div>
                        <h3 className="mb-2 text-sm font-semibold">Pontos a melhorar</h3>
                        <BulletList items={placement.weaknesses} />
                    </div>
                )}
            </div>
        </Box>
    );
}

export default function LevelChange(props: LevelChangeProps) {
    const tone = props.kind === 'promotion' ? 'text-success' : props.kind === 'demotion' ? 'text-danger' : 'text-accent';

    return (
        <AppLayout title="Mudança de nível">
            <div className="rounded-box box-frame bg-surface p-6">
                <p className="text-[13px] text-fg-muted">{props.date}</p>
                <h1 className={`mt-1 font-display text-3xl font-bold tracking-tight ${tone}`}>{headlines[props.kind](props.to)}</h1>
                <p className="mt-2 font-mono text-fg-muted">
                    {props.from} → {props.to}
                </p>
            </div>

            {props.promotion !== null && <PromotionDetails from={props.from} promotion={props.promotion} />}
            {props.demotion !== null && <DemotionDetails from={props.from} demotion={props.demotion} />}
            {props.placement !== null && <PlacementDetails placement={props.placement} />}
            {props.kind === 'manual' && (
                <Box title="Escolha manual">
                    <p className="text-fg-muted">Você trocou o nível nas configurações. Os critérios de promoção olham só os reviews deste nível.</p>
                </Box>
            )}

            <a href={props.dashboardUrl} className={buttonClasses('primary')}>
                Voltar para o dashboard
            </a>
        </AppLayout>
    );
}
