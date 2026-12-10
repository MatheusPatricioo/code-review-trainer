import { usePage } from '@inertiajs/react';
import type { SharedProps } from '../../types';
import Alert from '../ui/Alert';

/** Says why "Novo PR" will open the Teaching Mode: the lesson is mandatory after a failed review. */
export default function PendingLessonNotice() {
    const { pendingLesson } = usePage<SharedProps>().props;

    if (pendingLesson === null) {
        return null;
    }

    return (
        <Alert>
            <div className="flex flex-wrap items-center justify-between gap-3">
                <span>
                    Você tem uma aula pendente sobre <strong>{pendingLesson.topic}</strong>. O próximo PR só vem depois dela.
                </span>
                <a href={pendingLesson.url} className="text-sm font-semibold text-accent hover:underline">
                    {pendingLesson.started ? 'Continuar a aula' : 'Ver o review e ir para a aula'} →
                </a>
            </div>
        </Alert>
    );
}
