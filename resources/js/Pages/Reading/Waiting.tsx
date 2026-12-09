import { usePoll } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';
import Box from '../../Components/ui/Box';

const POLL_INTERVAL_MILLISECONDS = 5000;

export default function Waiting() {
    // The server redirects to the exercise once it is ready, or back to the reading page after the waiting limit.
    usePoll(POLL_INTERVAL_MILLISECONDS);

    return (
        <AppLayout title="Gerando exercício">
            <Box title="Gerando um exercício de leitura">
                <p className="mb-2">
                    Não havia exercício pronto para você. Um modelo está escrevendo o código; a resposta certa vem de rodar o código num container
                    isolado (ou, nas explicações, de outro modelo conferindo a descrição com as saídas reais). Se algo não bater, um novo é gerado.
                </p>
                <p className="flex items-center gap-2 text-fg-muted">
                    <span className="size-3 animate-spin rounded-full border-2 border-accent border-t-transparent" aria-hidden />
                    O exercício abre sozinho assim que ficar pronto.
                </p>
            </Box>
        </AppLayout>
    );
}
