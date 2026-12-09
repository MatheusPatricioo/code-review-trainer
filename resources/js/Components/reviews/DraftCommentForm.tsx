import Button from '../ui/Button';
import TextArea from '../ui/TextArea';
import type { DraftComment, Severity } from './types';

type DraftCommentFormProps = {
    comment: DraftComment;
    severities: Severity[];
    errors: string[];
    onChange: (comment: DraftComment) => void;
    onRemove: () => void;
};

/** A comment on lines of a file, written under the last line it covers, like a GitHub review comment. */
export default function DraftCommentForm({ comment, severities, errors, onChange, onRemove }: DraftCommentFormProps) {
    const update = (changes: Partial<DraftComment>) => onChange({ ...comment, ...changes });

    return (
        <div className="max-w-3xl space-y-2 rounded-md border border-border bg-surface p-3">
            <div className="flex flex-wrap items-center gap-2 text-xs text-fg-muted">
                <span>Linhas</span>
                <input
                    type="number"
                    min={1}
                    aria-label="Primeira linha"
                    value={comment.lineStart}
                    onChange={(event) => update({ lineStart: Number(event.target.value) })}
                    className="w-16 rounded-md border border-border px-2 py-0.5"
                />
                <span>até</span>
                <input
                    type="number"
                    min={1}
                    aria-label="Última linha"
                    value={comment.lineEnd}
                    onChange={(event) => update({ lineEnd: Number(event.target.value) })}
                    className="w-16 rounded-md border border-border px-2 py-0.5"
                />
                <select
                    aria-label="Gravidade"
                    value={comment.severity}
                    onChange={(event) => update({ severity: event.target.value as Severity })}
                    className="rounded-md border border-border bg-surface-subtle px-2 py-0.5"
                >
                    {severities.map((severity) => (
                        <option key={severity} value={severity}>
                            {severity}
                        </option>
                    ))}
                </select>
                <span className="ml-auto">Shift + clique no "+" de outra linha estende o trecho.</span>
            </div>
            <TextArea
                rows={3}
                autoFocus
                aria-label="Comentário"
                placeholder="O que está errado e por quê"
                value={comment.body}
                onChange={(event) => update({ body: event.target.value })}
            />
            <TextArea
                rows={2}
                aria-label="Correção sugerida"
                placeholder="Correção sugerida (opcional)"
                value={comment.suggestedFix}
                onChange={(event) => update({ suggestedFix: event.target.value })}
            />
            {errors.map((error) => (
                <p key={error} className="text-xs text-danger">
                    {error}
                </p>
            ))}
            <div className="flex justify-end">
                <Button variant="danger" onClick={onRemove}>
                    Remover
                </Button>
            </div>
        </div>
    );
}
