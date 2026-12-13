import { usePoll } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';
import Box from '../../Components/ui/Box';
import LoadingMark from '../../Components/ui/LoadingMark';

const POLL_INTERVAL_MILLISECONDS = 5000;

export default function Waiting() {
    // The server redirects to the pull request once it is ready, or back to the list after the waiting limit.
    usePoll(POLL_INTERVAL_MILLISECONDS);

    return (
        <AppLayout title="Gerando PR">
            <Box title="Gerando um PR novo">
                <p className="mb-2">
                    Não havia PR pronto. Um modelo escreve e outro, de outro provedor, confere o gabarito às cegas. Se ele reprovar, sai um
                    novo. Costuma levar um ou dois minutos.
                </p>
                <p className="flex items-center gap-2 text-fg-muted">
                    <LoadingMark />
                    O PR abre sozinho assim que ficar pronto.
                </p>
            </Box>
        </AppLayout>
    );
}
