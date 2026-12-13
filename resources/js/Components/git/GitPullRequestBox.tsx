import { router, useForm, usePage } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import type { GitPullRequest, SharedProps } from '../../types';
import type { ReviewAction } from '../reviews/ReviewPanel';
import Alert from '../ui/Alert';
import Button from '../ui/Button';
import SegmentedControl from '../ui/SegmentedControl';
import TextArea from '../ui/TextArea';

export const providerNames: Record<string, string> = { github: 'GitHub', gitlab: 'GitLab' };

/** GitHub and GitLab have no place for the explanation and the confidence (feature 13), so they are asked here. */
function FetchReviewForm({ git, provider, confidences }: { git: GitPullRequest; provider: string; confidences: ReviewAction[] }) {
    const form = useForm({ git_self_explanation: '', git_confidence: '' });
    const errors = [form.errors.git_self_explanation, form.errors.git_confidence].filter((message) => message !== undefined);
    const send = (event: FormEvent) => {
        event.preventDefault();
        form.post(git.fetchReviewUrl, { preserveScroll: true, preserveState: true });
    };

    return (
        <form onSubmit={send} className="mt-4 space-y-4 border-t border-border pt-4">
            <p className="text-[13px] text-fg-muted">
                No {provider}, comece o comentário com a gravidade (<code className="font-mono">blocker:</code>, <code className="font-mono">major:</code>,{' '}
                <code className="font-mono">minor:</code> ou <code className="font-mono">nit:</code>). Sem ela, vale major.
            </p>
            <label className="block">
                <span className="mb-2 block text-sm font-semibold">O que esse código faz e por que você aprova ou reprova?</span>
                <TextArea rows={2} maxLength={500} placeholder="Em 1 ou 2 frases" value={form.data.git_self_explanation} onChange={(event) => form.setData('git_self_explanation', event.target.value)} />
            </label>
            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p className="mb-2 text-sm font-semibold">Quanta certeza você tem?</p>
                    <SegmentedControl
                        label="Confiança no veredito"
                        options={confidences}
                        value={form.data.git_confidence === '' ? null : form.data.git_confidence}
                        onChange={(confidence) => form.setData('git_confidence', confidence)}
                    />
                </div>
                <Button variant="primary" type="submit" disabled={form.processing || form.data.git_confidence === '' || form.data.git_self_explanation.trim() === ''}>
                    {form.processing ? 'Buscando...' : 'Já revisei, buscar review'}
                </Button>
            </div>
            {errors.length > 0 && <Alert tone="danger">{errors.join(' ')}</Alert>}
        </form>
    );
}

/** Spec 3.2: with the Git mode on, the review can happen on GitHub or GitLab instead of this page. */
export default function GitPullRequestBox({ git, confidences }: { git: GitPullRequest; confidences: ReviewAction[] }) {
    const { errors } = usePage<SharedProps>().props;
    const [processing, setProcessing] = useState(false);
    const provider = providerNames[git.provider] ?? git.provider;
    const publish = () => router.post(git.publishUrl, {}, { preserveScroll: true, onStart: () => setProcessing(true), onFinish: () => setProcessing(false) });

    return (
        <div className="mb-4 rounded-box border border-border bg-surface-subtle px-4 py-3">
            {git.url === null ? (
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <p className="text-sm text-fg-muted">Modo Git ligado: abra este PR no repositório de treino e revise no {provider}.</p>
                    <Button size="sm" onClick={publish} disabled={processing}>
                        {processing ? 'Abrindo...' : `Abrir no ${provider}`}
                    </Button>
                </div>
            ) : (
                <>
                    <p className="text-sm">
                        Este PR está aberto no {provider}:{' '}
                        <a href={git.url} target="_blank" rel="noreferrer" className="font-semibold break-all text-accent underline">
                            {git.url}
                        </a>
                        . Revise lá e busque o review, ou revise aqui.
                    </p>
                    <FetchReviewForm git={git} provider={provider} confidences={confidences} />
                </>
            )}
            {errors.git && (
                <div className="mt-3">
                    <Alert tone="danger">{errors.git}</Alert>
                </div>
            )}
        </div>
    );
}
