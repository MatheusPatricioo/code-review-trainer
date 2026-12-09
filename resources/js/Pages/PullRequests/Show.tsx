import { useForm, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';
import type { ViewType } from 'react-diff-view';
import AppLayout from '../../Components/AppLayout';
import DiffFile from '../../Components/diff/DiffFile';
import ViewTypeToggle from '../../Components/diff/ViewTypeToggle';
import DraftCommentForm from '../../Components/reviews/DraftCommentForm';
import type { DraftComment, Severity } from '../../Components/reviews/types';
import Alert from '../../Components/ui/Alert';
import Box from '../../Components/ui/Box';
import Button from '../../Components/ui/Button';
import TextArea from '../../Components/ui/TextArea';
import { formatTimer, useActiveTimer } from '../../hooks/useActiveTimer';
import type { PullRequest, SharedProps } from '../../types';

type ReviewAction = { value: string; label: string };

type ShowProps = {
    pullRequest: PullRequest;
    severities: Severity[];
    actions: ReviewAction[];
    submitUrl: string;
    idleLimitSeconds: number;
};

const actionVariants: Record<string, 'primary' | 'secondary' | 'danger'> = {
    approve_and_merge: 'primary',
    request_changes: 'danger',
    comment: 'secondary',
};

const DEFAULT_SEVERITY: Severity = 'major';

function linesBetween(start: number, end: number): number[] {
    return Array.from({ length: Math.max(end - start + 1, 0) }, (_, index) => start + index);
}

export default function Show({ pullRequest, severities, actions, submitUrl, idleLimitSeconds }: ShowProps) {
    const { errors } = usePage<SharedProps>().props;
    const activeSeconds = useActiveTimer(idleLimitSeconds);
    const [viewType, setViewType] = useState<ViewType>('unified');
    const [comments, setComments] = useState<DraftComment[]>([]);
    const [nextCommentId, setNextCommentId] = useState(1);
    const form = useForm({ general_comment: '' });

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
        .filter(([field]) => !field.startsWith('comments.'))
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

    return (
        <AppLayout title={`PR #${pullRequest.id}`}>
            <div className="border-b border-border pb-4">
                <h1 className="text-2xl">
                    {pullRequest.title} <span className="font-light text-fg-muted">#{pullRequest.id}</span>
                </h1>
                <p className="mt-2 flex flex-wrap items-center gap-2 text-fg-muted">
                    <span className="rounded-full bg-success px-3 py-1 text-xs font-medium text-white">Open</span>
                    <span>
                        {pullRequest.domain} / {pullRequest.topic}
                    </span>
                    <span>·</span>
                    <span>
                        {pullRequest.files.length} {pullRequest.files.length === 1 ? 'arquivo alterado' : 'arquivos alterados'}
                    </span>
                    <span>·</span>
                    <span title="Tempo ativo: pausa quando você fica parado ou sai da aba">⏱ {formatTimer(activeSeconds)}</span>
                </p>
            </div>

            <Box title="Descrição">
                <p className="whitespace-pre-wrap">{pullRequest.description}</p>
            </Box>

            <div className="flex items-center justify-between">
                <p className="text-fg-muted">Passe o mouse sobre o número de uma linha e clique no "+" para comentar.</p>
                <ViewTypeToggle value={viewType} onChange={setViewType} />
            </div>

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

            <Box title={`Finalizar o review · ${comments.length} ${comments.length === 1 ? 'comentário' : 'comentários'}`}>
                <div className="space-y-3">
                    {generalErrors.length > 0 && (
                        <Alert tone="danger">
                            {generalErrors.map((message) => (
                                <p key={message}>{message}</p>
                            ))}
                        </Alert>
                    )}
                    <TextArea
                        rows={4}
                        aria-label="Comentário geral"
                        placeholder="Resuma o que é mais importante corrigir (obrigatório para Request changes)"
                        value={form.data.general_comment}
                        onChange={(event) => form.setData('general_comment', event.target.value)}
                    />
                    <div className="flex flex-wrap items-center gap-2">
                        {actions.map((action) => (
                            <Button key={action.value} variant={actionVariants[action.value] ?? 'secondary'} disabled={form.processing} onClick={() => submit(action.value)}>
                                {action.label}
                            </Button>
                        ))}
                        {form.processing && <span className="text-fg-muted">Enviando...</span>}
                    </div>
                </div>
            </Box>
        </AppLayout>
    );
}
