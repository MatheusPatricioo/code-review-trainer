import { useForm, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import type { ViewType } from 'react-diff-view';
import AppLayout from '../../Components/AppLayout';
import CodebaseBrowser from '../../Components/codebase/CodebaseBrowser';
import DiffFile from '../../Components/diff/DiffFile';
import GitPullRequestBox from '../../Components/git/GitPullRequestBox';
import { countDiffChanges } from '../../Components/diff/diffStats';
import ViewTypeToggle from '../../Components/diff/ViewTypeToggle';
import FileList from '../../Components/pullRequests/FileList';
import PullRequestHeader from '../../Components/pullRequests/PullRequestHeader';
import TimerChip from '../../Components/pullRequests/TimerChip';
import DraftCommentForm from '../../Components/reviews/DraftCommentForm';
import ReviewPanel, { type ReviewAction } from '../../Components/reviews/ReviewPanel';
import type { DraftComment, Severity } from '../../Components/reviews/types';
import Box from '../../Components/ui/Box';
import Button from '../../Components/ui/Button';
import Tabs from '../../Components/ui/Tabs';
import { useActiveTimer } from '../../hooks/useActiveTimer';
import type { GitPullRequest, PullRequest, SharedProps } from '../../types';
import ReviewChecklist, { type ChecklistItem } from '../../Components/reviews/ReviewChecklist';

type PullRequestTab = 'description' | 'files' | 'project';

type ShowProps = {
    pullRequest: PullRequest;
    severities: Severity[];
    actions: ReviewAction[];
    /** How sure I am of the verdict (feature 13): same shape as an action. */
    confidences: ReviewAction[];
    /** The checklist that fades away with the level and my results (feature 13); empty when there is none. */
    checklist: ChecklistItem[];
    submitUrl: string;
    idleLimitSeconds: number;
    git: GitPullRequest | null;
};

const DEFAULT_SEVERITY: Severity = 'major';

function linesBetween(start: number, end: number): number[] {
    return Array.from({ length: Math.max(end - start + 1, 0) }, (_, index) => start + index);
}

export default function Show({ pullRequest, severities, actions, confidences, checklist, submitUrl, idleLimitSeconds, git }: ShowProps) {
    const { errors } = usePage<SharedProps>().props;
    const activeSeconds = useActiveTimer(idleLimitSeconds);
    const [tab, setTab] = useState<PullRequestTab>('description');
    const [viewType, setViewType] = useState<ViewType>('unified');
    const [comments, setComments] = useState<DraftComment[]>([]);
    const [nextCommentId, setNextCommentId] = useState(1);
    const form = useForm({ general_comment: '', self_explanation: '', confidence: '' });

    const addOrExtendComment = (file: string, line: number, extendSelection: boolean) => {
        const lastComment = comments.at(-1);

        if (extendSelection && lastComment?.file === file) {
            const covered = [lastComment.lineStart, lastComment.lineEnd, line];
            updateComment({ ...lastComment, lineStart: Math.min(...covered), lineEnd: Math.max(...covered) });
            return;
        }

        setComments([...comments, { id: nextCommentId, file, lineStart: line, lineEnd: line, severity: DEFAULT_SEVERITY, body: '', suggestedFix: '' }]);
        setNextCommentId(nextCommentId + 1);
    };

    const updateComment = (changed: DraftComment) => setComments(comments.map((comment) => (comment.id === changed.id ? changed : comment)));
    const removeComment = (id: number) => setComments(comments.filter((comment) => comment.id !== id));

    // The server validates "comments.N.field", N being the position in the list sent.
    const errorsOf = (commentIndex: number): string[] =>
        Object.entries(errors)
            .filter(([field]) => field.startsWith(`comments.${commentIndex}.`))
            .map(([, message]) => message);
    const generalErrors = Object.entries(errors)
        .filter(([field]) => !field.startsWith('comments.') && !field.startsWith('git'))
        .map(([, message]) => message);

    const submit = (action: string) => {
        form.transform((data) => ({
            ...data,
            action,
            time_spent_seconds: activeSeconds,
            comments: comments.map((comment) => ({
                file: comment.file,
                line_start: comment.lineStart,
                line_end: comment.lineEnd,
                severity: comment.severity,
                body: comment.body,
                suggested_fix: comment.suggestedFix,
            })),
        }));
        form.post(submitUrl, { preserveScroll: true });
    };

    const widgetsOf = (file: string): Map<number, ReactNode> => {
        const formsByLastLine = new Map<number, ReactNode[]>();
        comments.forEach((comment, index) => {
            if (comment.file !== file) {
                return;
            }
            const forms = formsByLastLine.get(comment.lineEnd) ?? [];
            forms.push(
                <DraftCommentForm
                    key={comment.id}
                    comment={comment}
                    severities={severities}
                    errors={errorsOf(index)}
                    onChange={updateComment}
                    onRemove={() => removeComment(comment.id)}
                />,
            );
            formsByLastLine.set(comment.lineEnd, forms);
        });

        return new Map([...formsByLastLine].map(([line, forms]) => [line, <div className="space-y-2">{forms}</div>]));
    };

    const selectedLinesOf = (file: string): number[] =>
        comments.filter((comment) => comment.file === file).flatMap((comment) => linesBetween(comment.lineStart, comment.lineEnd));

    const commentCounts = comments.reduce<Record<string, number>>((counts, comment) => ({ ...counts, [comment.file]: (counts[comment.file] ?? 0) + 1 }), {});
    const changes = pullRequest.files
        .map((file) => countDiffChanges(file.diff))
        .reduce((total, count) => ({ additions: total.additions + count.additions, deletions: total.deletions + count.deletions }), { additions: 0, deletions: 0 });

    return (
        <AppLayout title={`PR #${pullRequest.id}`}>
            <PullRequestHeader
                pullRequest={pullRequest}
                changes={changes}
                actions={
                    <>
                        <TimerChip seconds={activeSeconds} />
                        <ReviewPanel
                            actions={actions}
                            confidences={confidences}
                            confidence={form.data.confidence}
                            onConfidenceChange={(confidence) => form.setData('confidence', confidence)}
                            commentCount={comments.length}
                            generalComment={form.data.general_comment}
                            onGeneralCommentChange={(text) => form.setData('general_comment', text)}
                            selfExplanation={form.data.self_explanation}
                            onSelfExplanationChange={(text) => form.setData('self_explanation', text)}
                            errors={generalErrors}
                            processing={form.processing}
                            onSubmit={submit}
                        />
                    </>
                }
            />

            {git && <GitPullRequestBox git={git} confidences={confidences} />}

            {checklist.length > 0 && <ReviewChecklist items={checklist} />}

            <Tabs
                tabs={[
                    { value: 'description', label: 'Descrição' },
                    { value: 'files', label: 'Arquivos alterados', count: pullRequest.files.length },
                    ...(pullRequest.codebase ? [{ value: 'project' as const, label: 'Projeto' }] : []),
                ]}
                value={tab}
                onChange={setTab}
                aside={tab === 'files' ? <ViewTypeToggle value={viewType} onChange={setViewType} /> : undefined}
            />

            {tab === 'description' && (
                <Box>
                    <p className="text-[15px] leading-relaxed whitespace-pre-wrap">{pullRequest.description}</p>
                    <div className="mt-4">
                        <Button variant="secondary" size="sm" onClick={() => setTab('files')}>
                            Ver os arquivos alterados
                        </Button>
                    </div>
                </Box>
            )}

            {tab === 'project' && pullRequest.codebase && <CodebaseBrowser codebase={pullRequest.codebase} />}

            {/* Hidden, not unmounted: the draft comments live inside the diff. */}
            <div className={tab === 'files' ? 'flex flex-wrap items-start gap-5' : 'hidden'}>
                {pullRequest.files.length > 1 && (
                    <aside className="w-full lg:w-60 lg:flex-none lg:self-stretch">
                        <FileList paths={pullRequest.files.map((file) => file.path)} commentCounts={commentCounts} />
                    </aside>
                )}
                <div className="min-w-0 flex-[999_1_560px] space-y-4">
                    {pullRequest.files.map((file) => (
                        <DiffFile
                            key={file.path}
                            file={file}
                            language={pullRequest.language}
                            viewType={viewType}
                            selectedLines={selectedLinesOf(file.path)}
                            widgets={widgetsOf(file.path)}
                            onLineClick={file.status === 'deleted' ? undefined : (line, extend) => addOrExtendComment(file.path, line, extend)}
                        />
                    ))}
                </div>
            </div>
        </AppLayout>
    );
}
