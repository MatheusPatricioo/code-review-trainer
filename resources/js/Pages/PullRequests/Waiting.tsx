import { usePoll } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';
import Box from '../../Components/ui/Box';

const POLL_INTERVAL_MILLISECONDS = 5000;

export default function Waiting() {
    // The server redirects to the pull request once it is ready, or back to the list after the waiting limit.
    usePoll(POLL_INTERVAL_MILLISECONDS);

    return (
        <AppLayout title="Gerando PR">
            <Box title="Gerando um PR novo">
                <p className="mb-2">
                    Não havia PR pronto para você. Um modelo está escrevendo o PR e outro, de outro provedor, valida o gabarito às cegas; se
                    ele for rejeitado, um novo é gerado.
                </p>
                <p className="flex items-center gap-2 text-fg-muted">
                    <span className="size-3 animate-spin rounded-full border-2 border-accent border-t-transparent" aria-hidden />
                    O PR abre sozinho assim que ficar pronto.
                </p>
            </Box>
        </AppLayout>
    );
}
