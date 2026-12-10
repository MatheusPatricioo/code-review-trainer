import { useEffect, useRef, useState } from 'react';
import Alert from '../ui/Alert';
import Button from '../ui/Button';
import TextArea from '../ui/TextArea';

export type ReviewAction = { value: string; label: string };

type ReviewPanelProps = {
    actions: ReviewAction[];
    commentCount: number;
    generalComment: string;
    onGeneralCommentChange: (text: string) => void;
    selfExplanation: string;
    onSelfExplanationChange: (text: string) => void;
    errors: string[];
    processing: boolean;
    onSubmit: (action: string) => void;
};

const actionHints: Record<string, string> = {
    comment: 'Só comentários, sem aprovar nem bloquear.',
    approve_and_merge: 'O PR pode entrar como está.',
    request_changes: 'Precisa de correção antes do merge.',
};

/** The "Finish review" button and its panel, like GitHub's "Review changes": a summary and one of the three actions. */
export default function ReviewPanel({
    actions,
    commentCount,
    generalComment,
    onGeneralCommentChange,
    selfExplanation,
    onSelfExplanationChange,
    errors,
    processing,
    onSubmit,
}: ReviewPanelProps) {
    const [open, setOpen] = useState(false);
    const [action, setAction] = useState<string | null>(null);
    const panelRef = useRef<HTMLDivElement>(null);

    // The server refused the review: open the panel again so the errors are seen.
    useEffect(() => {
        if (errors.length > 0) {
            setOpen(true);
        }
    }, [errors]);

    useEffect(() => {
        if (!open) {
            return;
        }
        const closeOnOutsideClick = (event: MouseEvent) => {
            if (panelRef.current !== null && !panelRef.current.contains(event.target as Node)) {
                setOpen(false);
            }
        };
        document.addEventListener('mousedown', closeOnOutsideClick);

        return () => document.removeEventListener('mousedown', closeOnOutsideClick);
    }, [open]);

    return (
        <div ref={panelRef} className="relative">
            <Button variant="primary" aria-expanded={open} onClick={() => setOpen((value) => !value)} className="rpg:shadow-[0_0_18px_rgb(233_196_106/0.35)]">
                Finalizar review
                <span className="rounded-full bg-black/15 px-2 text-xs">{commentCount}</span>
            </Button>

            {open && (
                <div className="absolute right-0 z-30 mt-2 w-[min(520px,calc(100vw-2.5rem))] space-y-3 rounded-2xl border border-frame bg-surface p-5 shadow-raised rpg:border-[var(--theme-accent)]">
                    <div className="flex items-center justify-between">
                        <h2 className="font-display text-[17px] font-semibold">Finalizar o review</h2>
                        <span className="text-[13px] text-fg-muted">
                            {commentCount} {commentCount === 1 ? 'comentário' : 'comentários'}
                        </span>
                    </div>
                    {errors.length > 0 && (
                        <Alert tone="danger">
                            {errors.map((message) => (
                                <p key={message}>{message}</p>
                            ))}
                        </Alert>
                    )}
                    {/* Self-explanation (feature 13): before the verdict, judged apart from it. */}
                    <label className="block space-y-1.5">
                        <span className="block font-semibold">O que esse código faz e por que você aprova ou reprova?</span>
                        <TextArea
                            rows={2}
                            maxLength={500}
                            placeholder="Em 1 ou 2 frases"
                            value={selfExplanation}
                            onChange={(event) => onSelfExplanationChange(event.target.value)}
                        />
                    </label>
                    <TextArea
                        rows={3}
                        aria-label="Comentário geral"
                        placeholder="Resuma o que é mais importante corrigir (obrigatório para Request changes)"
                        value={generalComment}
                        onChange={(event) => onGeneralCommentChange(event.target.value)}
                    />
                    <fieldset className="space-y-2">
                        <legend className="sr-only">Ação do review</legend>
                        {actions.map((option) => (
                            <label key={option.value} className="flex cursor-pointer items-start gap-2.5 rounded-lg p-1.5 hover:bg-surface-subtle">
                                <input
                                    type="radio"
                                    name="review-action"
                                    value={option.value}
                                    checked={action === option.value}
                                    onChange={() => setAction(option.value)}
                                    className="mt-1 accent-[var(--color-primary)]"
                                />
                                <span>
                                    <span className="block font-semibold">{option.label}</span>
                                    {actionHints[option.value] !== undefined && <span className="text-[13px] text-fg-muted">{actionHints[option.value]}</span>}
                                </span>
                            </label>
                        ))}
                    </fieldset>
                    <div className="flex items-center justify-end gap-3">
                        {processing && <span className="text-fg-muted">Enviando...</span>}
                        <Button variant="primary" disabled={action === null || selfExplanation.trim() === '' || processing} onClick={() => action !== null && onSubmit(action)}>
                            Enviar review
                        </Button>
                    </div>
                </div>
            )}
        </div>
    );
}
