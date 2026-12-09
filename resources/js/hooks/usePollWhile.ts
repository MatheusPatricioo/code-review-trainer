import { usePoll } from '@inertiajs/react';
import { useEffect } from 'react';

const POLL_INTERVAL_MILLISECONDS = 5000;

/** Reloads the page props every 5 seconds while a model is still writing something the page waits for. */
export function usePollWhile(waiting: boolean): void {
    const { start, stop } = usePoll(POLL_INTERVAL_MILLISECONDS, {}, { autoStart: false });

    useEffect(() => {
        if (waiting) {
            start();
        } else {
            stop();
        }
    }, [waiting, start, stop]);
}
