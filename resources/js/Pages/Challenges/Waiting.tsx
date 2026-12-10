import { usePoll } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';
import Box from '../../Components/ui/Box';

const POLL_INTERVAL_MILLISECONDS = 5000;

export default function Waiting({ type }: { type: string }) {
    // The server redirects to the challenge once it is ready, or back to the home page after the waiting limit.
    usePoll(POLL_INTERVAL_MILLISECONDS);

    return (
        <AppLayout title="Gerando desafio">
            <Box title={`Gerando um desafio (${type.toLowerCase()})`}>
                <p className="mb-2">
                    Não havia desafio pronto para você. Um modelo está escrevendo a pergunta e o gabarito, e outro, de outro provedor, confere tudo
                    às cegas; se ele for rejeitado, um novo é gerado.
                </p>
                <p className="flex items-center gap-2 text-fg-muted">
                    <span className="size-3 animate-spin rounded-full border-2 border-accent border-t-transparent" aria-hidden />O desafio abre
                    sozinho assim que ficar pronto.
                </p>
            </Box>
        </AppLayout>
    );
}
