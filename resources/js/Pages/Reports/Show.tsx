import { router } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../Components/AppLayout';
import Alert from '../../Components/ui/Alert';
import Button from '../../Components/ui/Button';
import { usePollWhile } from '../../hooks/usePollWhile';

type ShowProps = {
    title: string;
    html: string;
    state: 'ready' | 'writing' | 'failed';
    error: string | null;
    urls: { markdown: string; pdf: string; index: string; writeAgain: string };
};

const linkClass = 'inline-flex h-10 items-center rounded-lg border border-border bg-surface px-4 text-sm font-semibold hover:bg-surface-subtle';

// Styles for the report HTML, which comes rendered from Markdown on the server.
const reportClass = [
    'rounded-xl border border-border bg-surface p-6 shadow-card leading-relaxed',
    '[&_h1]:mb-3 [&_h1]:font-display [&_h1]:text-2xl [&_h1]:font-semibold',
    '[&_h2]:mt-6 [&_h2]:mb-2 [&_h2]:font-display [&_h2]:text-xl [&_h2]:font-semibold',
    '[&_h3]:mt-4 [&_h3]:mb-1.5 [&_h3]:font-semibold',
    '[&_p]:my-2 [&_ul]:my-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:my-2 [&_ol]:list-decimal [&_ol]:pl-5 [&_li]:my-0.5',
    '[&_strong]:text-fg [&_a]:text-accent [&_a]:underline',
    '[&_table]:my-3 [&_table]:border-collapse [&_table]:text-sm',
    '[&_th]:border [&_th]:border-border [&_th]:bg-surface-subtle [&_th]:px-3 [&_th]:py-1.5 [&_th]:text-left [&_th]:font-semibold',
    '[&_td]:border [&_td]:border-border [&_td]:px-3 [&_td]:py-1.5',
    '[&_code]:rounded [&_code]:bg-surface-sunken [&_code]:px-1 [&_code]:font-mono [&_code]:text-[0.9em]',
].join(' ');

export default function Show({ title, html, state, error, urls }: ShowProps) {
    const [sending, setSending] = useState(false);
    usePollWhile(state === 'writing');

    return (
        <AppLayout title="Relatório">
            <div>
                <a href={urls.index} className="text-[13px] text-accent hover:underline">
                    ← Todos os relatórios
                </a>
                <div className="mt-2 flex flex-wrap items-center justify-between gap-3">
                    <h1 className="font-display text-[28px] leading-tight font-semibold tracking-tight">Relatório {title}</h1>
                    <div className="flex gap-2">
                        <a href={urls.markdown} className={linkClass}>
                            Exportar Markdown
                        </a>
                        <a href={urls.pdf} className={linkClass}>
                            Exportar PDF
                        </a>
                    </div>
                </div>
            </div>

            {state === 'writing' && <Alert>O texto de análise está sendo escrito. A página se atualiza sozinha.</Alert>}

            {state === 'failed' && (
                <Alert tone="danger">
                    <p className="mb-3">Não foi possível escrever o texto de análise: {error}</p>
                    <Button
                        variant="primary"
                        disabled={sending}
                        onClick={() => router.post(urls.writeAgain, {}, { onStart: () => setSending(true), onFinish: () => setSending(false) })}
                    >
                        Escrever de novo
                    </Button>
                </Alert>
            )}

            {/* Safe: the server renders the Markdown with any HTML written by the LLM escaped and unsafe links dropped. */}
            <article className={reportClass} dangerouslySetInnerHTML={{ __html: html }} />
        </AppLayout>
    );
}
