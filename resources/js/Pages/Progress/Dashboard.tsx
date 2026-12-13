import { router, usePage } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';
import AuthorWorkflowCard from '../../Components/dashboard/AuthorWorkflowCard';
import DashboardFilters from '../../Components/dashboard/DashboardFilters';
import EvolutionCharts from '../../Components/dashboard/EvolutionCharts';
import LevelCard from '../../Components/dashboard/LevelCard';
import ReadingCard from '../../Components/dashboard/ReadingCard';
import ScaffoldingCard from '../../Components/dashboard/ScaffoldingCard';
import WeakTopicsCard from '../../Components/dashboard/WeakTopicsCard';
import XpCard from '../../Components/dashboard/XpCard';
import Alert from '../../Components/ui/Alert';
import Box from '../../Components/ui/Box';
import Button from '../../Components/ui/Button';
import MetricTiles from '../../Components/ui/MetricTiles';
import PendingLessonNotice from '../../Components/teaching/PendingLessonNotice';
import PlainPostForm from '../../Components/ui/PlainPostForm';
import type { SharedProps } from '../../types';
import type { DashboardProps } from '../../types/dashboard';
import { buttonClasses } from '../../Components/ui/Button';

export default function Dashboard(props: DashboardProps) {
    const { player, pendingLesson } = usePage<SharedProps>().props;
    const { summary, urls } = props;
    const trackLabel = (value: string) => props.filterOptions.tracks.find((track) => track.value === value)?.label ?? value;

    return (
        <AppLayout title="Dashboard">
            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="page-title">Dashboard de evolução</h1>
                    <p className="mt-1 text-fg-muted">Como você está evoluindo no review, com os filtros abaixo.</p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <a href={urls.mistakes} className={buttonClasses()}>
                        Meus erros
                    </a>
                    <a href={urls.profile} className={buttonClasses()}>
                        Perfil de habilidades
                    </a>
                    {/* A pending lesson blocks the next pull request, so it takes the main button (as on the home page). */}
                    {pendingLesson !== null && player.track !== 'ai' ? (
                        <a href={pendingLesson.url} className={buttonClasses('primary')}>
                            {pendingLesson.started ? 'Continuar a aula' : 'Ver o review e ir para a aula'}
                        </a>
                    ) : (
                        /* The main track always gets a pull request; the AI track draws a concept, a scenario or a pull request. */
                        <PlainPostForm action={urls.next} label={player.track === 'ai' ? 'Próximo' : 'Novo PR'} loadingLabel="Preparando..." />
                    )}
                </div>
            </div>

            <PendingLessonNotice />

            {props.evaluationWarning !== null && (
                <Alert tone="danger">
                    A auditoria concorda com a avaliação em só {props.evaluationWarning.agreement}% dos casos (limite: {props.evaluationWarning.minimum}%):
                    os prompts de avaliação precisam de ajuste.{' '}
                    <a href={props.evaluationWarning.auditsUrl} className="font-semibold underline">
                        Ver as divergências
                    </a>
                </Alert>
            )}

            <div className="grid gap-5 lg:grid-cols-2">
                <XpCard player={player} history={props.xpHistory} />
                <LevelCard progress={props.levelProgress} />
            </div>

            <DashboardFilters filter={props.filter} options={props.filterOptions} url={urls.dashboard} />

            {props.filter.track !== props.activeTrack && (
                <Alert>
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <span>
                            Você está vendo a trilha {trackLabel(props.filter.track)}, mas treina na trilha {trackLabel(props.activeTrack)}.
                        </span>
                        <Button size="sm" onClick={() => router.put(urls.switchTrack, { track: props.filter.track }, { preserveScroll: true })}>
                            Treinar na trilha {trackLabel(props.filter.track)}
                        </Button>
                    </div>
                </Alert>
            )}

            <MetricTiles
                metrics={[
                    { label: 'PRs revisados', value: String(summary.reviewCount) },
                    { label: 'Sequência de dias', value: String(summary.streakDays) },
                    { label: 'Tempo médio por review', value: summary.averageTime ?? undefined },
                    { label: 'Acerto de veredito', rate: summary.verdictAccuracy },
                    { label: 'Acerto de gravidade', rate: summary.severityAccuracy },
                    { label: 'Confiabilidade da avaliação', rate: summary.evaluationAgreement },
                ]}
            />

            {props.timeline.length === 0 ? (
                <Box>
                    <p className="text-fg-muted">Nenhum review avaliado com estes filtros.</p>
                </Box>
            ) : (
                <EvolutionCharts timeline={props.timeline} domainScores={props.domainScores} />
            )}

            <WeakTopicsCard topics={props.weakTopics} newPullRequestUrl={urls.newPullRequest} />

            {props.reading !== null && <ReadingCard reading={props.reading} />}
            {props.exerciseFormats !== null && <ScaffoldingCard formats={props.exerciseFormats} />}
            {props.authorWorkflow !== null && <AuthorWorkflowCard workflow={props.authorWorkflow} />}
        </AppLayout>
    );
}
