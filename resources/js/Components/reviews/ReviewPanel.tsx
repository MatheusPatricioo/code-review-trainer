import { useEffect, useRef, useState } from 'react';
import Alert from '../ui/Alert';
import Button from '../ui/Button';
import SegmentedControl from '../ui/SegmentedControl';
import TextArea from '../ui/TextArea';

export type ReviewAction = { value: string; label: string };

type ReviewPanelProps = {
    actions: ReviewAction[];
    confidences: ReviewAction[];
    confidence: string;
    onConfidenceChange: (confidence: string) => void;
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
    confidences,
    confidence,
    onConfidenceChange,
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
            <Button variant="primary" aria-expanded={open} onClick={() => setOpen((value) => !value)}>
                Finalizar review
                <span className="font-mono text-xs opacity-75" aria-label={`${commentCount} comentários`}>
                    {commentCount}
                </span>
            </Button>

            {open && (
                <div
                    role="dialog"
                    aria-label="Finalizar o review"
                    className="box-frame fixed inset-x-4 bottom-4 z-30 space-y-4 rounded-box bg-surface-subtle p-5 shadow-raised sm:absolute sm:inset-x-auto sm:right-0 sm:bottom-auto sm:mt-2 sm:w-[min(460px,calc(100vw-2.5rem))]"
                >
                    <div className="flex items-baseline justify-between gap-3">
                        <h2 className="font-display text-[17px] font-semibold rpg:font-normal rpg:text-accent">Finalizar o review</h2>
                        <span className="text-[13px] text-fg-muted">
                            {commentCount === 0 ? 'Nenhum comentário' : `${commentCount} ${commentCount === 1 ? 'comentário' : 'comentários'}`}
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
                    <label className="block">
                        <span className="mb-2 block text-sm font-semibold">O que esse código faz e por que você aprova ou reprova?</span>
                        <TextArea
                            rows={2}
                            maxLength={500}
                            placeholder="Em 1 ou 2 frases"
                            value={selfExplanation}
                            onChange={(event) => onSelfExplanationChange(event.target.value)}
                        />
                        <span className="mt-1 block text-xs text-fg-subtle">Vem antes do veredito e é avaliada separada dele.</span>
                    </label>
                    <label className="block">
                        <span className="mb-2 block text-sm font-semibold">Comentário geral</span>
                        <TextArea
                            rows={2}
                            placeholder="O que é mais importante corrigir (obrigatório para Request changes)"
                            value={generalComment}
                            onChange={(event) => onGeneralCommentChange(event.target.value)}
                        />
                    </label>
                    <fieldset className="space-y-1">
                        <legend className="mb-2 text-sm font-semibold">Ação</legend>
                        {actions.map((option) => (
                            <label
                                key={option.value}
                                className="flex cursor-pointer items-start gap-3 rounded-control border border-transparent px-3 py-2 transition-colors hover:bg-surface has-checked:border-accent has-checked:bg-accent-subtle"
                            >
                                <input
                                    type="radio"
                                    name="review-action"
                                    value={option.value}
                                    checked={action === option.value}
                                    onChange={() => setAction(option.value)}
                                    className="mt-1 accent-primary"
                                />
                                <span>
                                    <span className="block text-sm font-semibold">{option.label}</span>
                                    {actionHints[option.value] !== undefined && <span className="text-xs text-fg-muted">{actionHints[option.value]}</span>}
                                </span>
                            </label>
                        ))}
                    </fieldset>
                    {/* Declared confidence (feature 13): next to the verdict; a sure mistake gets a highlight and comes back sooner. */}
                    <div>
                        <p className="mb-2 text-sm font-semibold">Quanta certeza você tem?</p>
                        <SegmentedControl label="Confiança no veredito" options={confidences} value={confidence === '' ? null : confidence} onChange={onConfidenceChange} />
                    </div>
                    <div className="flex items-center justify-end gap-3">
                        {processing && (
                            <span role="status" className="text-[13px] text-fg-muted">
                                Enviando o review…
                            </span>
                        )}
                        <Button variant="primary" disabled={action === null || confidence === '' || selfExplanation.trim() === '' || processing} onClick={() => action !== null && onSubmit(action)}>
                            Enviar review
                        </Button>
                    </div>
                </div>
            )}
        </div>
    );
}
