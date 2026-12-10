import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import type { GitPullRequest, SharedProps } from '../../types';
import Alert from '../ui/Alert';
import Button from '../ui/Button';

const providerNames: Record<string, string> = { github: 'GitHub', gitlab: 'GitLab' };

/** Spec 3.2: with the Git mode on, the review can happen on GitHub or GitLab instead of this page. */
export default function GitPullRequestBox({ git }: { git: GitPullRequest }) {
    const { errors } = usePage<SharedProps>().props;
    const [processing, setProcessing] = useState(false);
    const provider = providerNames[git.provider] ?? git.provider;
    const post = (url: string) => router.post(url, {}, { preserveScroll: true, onStart: () => setProcessing(true), onFinish: () => setProcessing(false) });

    return (
        <div className="mb-4 rounded-box border border-border bg-surface-subtle px-4 py-3">
            {git.url === null ? (
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <p className="text-sm text-fg-muted">Modo Git ligado: abra este PR no repositório de treino e revise no {provider}.</p>
                    <Button size="sm" onClick={() => post(git.publishUrl)} disabled={processing}>
                        {processing ? 'Abrindo...' : `Abrir no ${provider}`}
                    </Button>
                </div>
            ) : (
                <p className="text-sm">
                    Este PR está aberto no {provider}:{' '}
                    <a href={git.url} target="_blank" rel="noreferrer" className="font-semibold text-accent underline">
                        {git.url}
                    </a>
                    . Revise lá ou aqui.
                </p>
            )}
            {errors.git && (
                <div className="mt-3">
                    <Alert tone="danger">{errors.git}</Alert>
                </div>
            )}
        </div>
    );
}
