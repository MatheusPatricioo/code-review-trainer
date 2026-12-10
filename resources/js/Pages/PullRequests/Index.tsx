import AppLayout from '../../Components/AppLayout';
import Box from '../../Components/ui/Box';
import PendingLessonNotice from '../../Components/teaching/PendingLessonNotice';
import PlainPostForm from '../../Components/ui/PlainPostForm';

type PullRequestListItem = {
    id: number;
    title: string;
    url: string;
    status: string;
};

type IndexProps = {
    pullRequests: PullRequestListItem[];
    newPullRequestUrl: string;
};

export default function Index({ pullRequests, newPullRequestUrl }: IndexProps) {
    return (
        <AppLayout title="Review">
            <PendingLessonNotice />
            <Box title="Review">
                <p className="mb-4 text-fg-muted">
                    Um PR pequeno, com um ou mais arquivos. Pode ter problema ou não: comente as linhas com problema e decida.
                </p>
                <PlainPostForm action={newPullRequestUrl} label="Novo PR" loadingLabel="Buscando um PR pronto..." />
            </Box>

            {pullRequests.length > 0 && (
                <Box title="Últimos PRs" flush>
                    <ul className="divide-y divide-border-muted">
                        {pullRequests.map((pullRequest) => (
                            <li key={pullRequest.id} className="flex items-center justify-between gap-4 px-4 py-3 hover:bg-surface-subtle">
                                <a href={pullRequest.url} className="font-semibold text-fg hover:text-accent">
                                    <span className="font-normal text-fg-muted">#{pullRequest.id}</span> {pullRequest.title}
                                </a>
                                <span className="shrink-0 rounded-full border border-border px-2.5 py-0.5 text-xs text-fg-muted">{pullRequest.status}</span>
                            </li>
                        ))}
                    </ul>
                </Box>
            )}
        </AppLayout>
    );
}
