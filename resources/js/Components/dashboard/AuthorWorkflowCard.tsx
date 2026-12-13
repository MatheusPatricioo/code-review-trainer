import type { DashboardProps } from '../../types/dashboard';
import Box from '../ui/Box';
import MetricTiles from '../ui/MetricTiles';

const score = (value: number): string => value.toLocaleString('pt-BR', { minimumFractionDigits: 1 });

/** Spec 3.2.1: the author side, apart from the review scores. */
export default function AuthorWorkflowCard({ workflow }: { workflow: NonNullable<DashboardProps['authorWorkflow']> }) {
    return (
        <Box title="Lado do autor (modo Git)">
            <p className="-mt-1 mb-3 text-[13px] text-fg-muted">Médias de 0 a 10 nos PRs que você abriu. Não entram na nota dos reviews.</p>
            <MetricTiles
                metrics={[
                    { label: 'PRs avaliados', value: String(workflow.count) },
                    { label: 'Nome da branch', value: score(workflow.branch) },
                    { label: 'Commits', value: score(workflow.commits) },
                    { label: 'Título e descrição do PR', value: score(workflow.pullRequest) },
                ]}
            />
        </Box>
    );
}
