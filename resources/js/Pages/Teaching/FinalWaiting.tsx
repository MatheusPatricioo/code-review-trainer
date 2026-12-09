import { usePoll } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';
import Box from '../../Components/ui/Box';

const POLL_INTERVAL_MILLISECONDS = 5000;

type FinalWaitingProps = {
    lesson: { domain: string; topic: string; difficulty: number };
};

export default function FinalWaiting({ lesson }: FinalWaitingProps) {
    // The server redirects to the final pull request once it is ready, or back to the lesson after the waiting limit.
    usePoll(POLL_INTERVAL_MILLISECONDS);

    return (
        <AppLayout title="Gerando o PR final">
            <Box title="Gerando o PR final">
                <p className="mb-2">
                    Não havia um PR pronto de {lesson.domain} / {lesson.topic} na dificuldade {lesson.difficulty}. Um modelo está escrevendo e outro vai
                    validar.
                </p>
                <p className="flex items-center gap-2 text-fg-muted">
                    <span className="size-3 animate-spin rounded-full border-2 border-accent border-t-transparent" aria-hidden />O PR abre sozinho assim
                    que ficar pronto.
                </p>
            </Box>
        </AppLayout>
    );
}
