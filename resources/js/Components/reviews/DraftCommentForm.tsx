import Button from '../ui/Button';
import TextArea from '../ui/TextArea';
import SeverityPicker from './SeverityPicker';
import type { DraftComment, Severity } from './types';

type DraftCommentFormProps = {
    comment: DraftComment;
    severities: Severity[];
    errors: string[];
    onChange: (comment: DraftComment) => void;
    onRemove: () => void;
};

const lineInputClasses = 'w-14 rounded-md border border-border bg-surface px-1.5 py-0.5 text-center font-mono text-xs text-fg focus:border-focus focus:outline-none';

/** A comment on lines of a file, written under the last line it covers, like a GitHub review comment. */
export default function DraftCommentForm({ comment, severities, errors, onChange, onRemove }: DraftCommentFormProps) {
    const update = (changes: Partial<DraftComment>) => onChange({ ...comment, ...changes });

    return (
        <div className="max-w-3xl space-y-3 rounded-xl border border-frame bg-surface p-4 shadow-raised">
            <div className="flex flex-wrap items-center gap-2 text-[13px] text-fg-muted">
                <span className="font-semibold text-fg">Linhas</span>
                <input
                    type="number"
                    min={1}
                    aria-label="Primeira linha"
                    value={comment.lineStart}
                    onChange={(event) => update({ lineStart: Number(event.target.value) })}
                    className={lineInputClasses}
                />
                <span>até</span>
                <input
                    type="number"
                    min={1}
                    aria-label="Última linha"
                    value={comment.lineEnd}
                    onChange={(event) => update({ lineEnd: Number(event.target.value) })}
                    className={lineInputClasses}
                />
                <span className="ml-auto">Gravidade</span>
                <SeverityPicker severities={severities} value={comment.severity} onChange={(severity) => update({ severity })} />
            </div>
            <label className="block">
                <span className="mb-1 block text-xs font-semibold text-fg-muted">Comentário</span>
                <TextArea
                    rows={3}
                    autoFocus
                    placeholder="O que está errado e por quê"
                    value={comment.body}
                    onChange={(event) => update({ body: event.target.value })}
                />
            </label>
            <label className="block">
                <span className="mb-1 block text-xs font-semibold text-fg-muted">Correção sugerida (opcional)</span>
                <TextArea
                    rows={2}
                    className="bg-surface-subtle font-mono text-[12.5px]"
                    value={comment.suggestedFix}
                    onChange={(event) => update({ suggestedFix: event.target.value })}
                />
            </label>
            {errors.map((error) => (
                <p key={error} className="text-xs text-danger">
                    {error}
                </p>
            ))}
            <div className="flex justify-end">
                <Button variant="danger" size="sm" onClick={onRemove}>
                    Remover
                </Button>
            </div>
        </div>
    );
}
