import type { WeakTopic } from '../../types/dashboard';
import Box from '../ui/Box';
import PlainPostForm from '../ui/PlainPostForm';
import useDomainLabel from '../useDomainLabel';

type WeakTopicsCardProps = {
    topics: WeakTopic[];
    newPullRequestUrl: string;
};

/** The topics with the lowest average, each with a button that brings a pull request of that topic. */
export default function WeakTopicsCard({ topics, newPullRequestUrl }: WeakTopicsCardProps) {
    const domainLabel = useDomainLabel();

    return (
        <Box title="Tópicos mais fracos" flush>
            {topics.length === 0 ? (
                <p className="p-4 text-fg-muted">Ainda não há tópicos com reviews suficientes.</p>
            ) : (
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="text-xs text-fg-muted">
                            <tr className="border-b border-border">
                                <th className="px-4 py-2.5 font-semibold">Domínio</th>
                                <th className="px-4 py-2.5 font-semibold">Tópico</th>
                                <th className="px-4 py-2.5 font-semibold">Nota média</th>
                                <th className="px-4 py-2.5 font-semibold">Acertos / erros</th>
                                <th className="px-4 py-2.5" />
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border-muted">
                            {topics.map((topic) => (
                                <tr key={`${topic.domain}/${topic.topic}`} className="hover:bg-surface-subtle">
                                    <td className="px-4 py-2.5 text-fg-muted">{domainLabel(topic.domain)}</td>
                                    <td className="px-4 py-2.5 font-semibold">{topic.topic}</td>
                                    <td className="px-4 py-2.5 font-mono">{topic.averageScore.toFixed(1).replace('.', ',')}</td>
                                    <td className="px-4 py-2.5 font-mono">
                                        <span className="text-success">{topic.correctCount}</span> / <span className="text-danger">{topic.wrongCount}</span>
                                    </td>
                                    <td className="px-4 py-2.5 text-right">
                                        <PlainPostForm
                                            action={newPullRequestUrl}
                                            label="Treinar este tópico"
                                            loadingLabel="Preparando..."
                                            variant="secondary"
                                            size="sm"
                                            fields={{ domain: topic.domain, topic: topic.topic }}
                                        />
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </Box>
    );
}
