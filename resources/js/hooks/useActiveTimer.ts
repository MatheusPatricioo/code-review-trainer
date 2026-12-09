import { useEffect, useRef, useState } from 'react';

const ACTIVITY_EVENTS = ['mousemove', 'keydown', 'scroll', 'click'] as const;

/**
 * Timer of the spec, section 6.1: time without any interaction for longer than the idle limit does not count,
 * and neither does time with the tab hidden.
 */
export function useActiveTimer(idleLimitSeconds: number): number {
    const [activeSeconds, setActiveSeconds] = useState(0);
    const lastInteraction = useRef(Date.now());

    useEffect(() => {
        const markInteraction = () => {
            lastInteraction.current = Date.now();
        };
        ACTIVITY_EVENTS.forEach((eventName) => document.addEventListener(eventName, markInteraction, { passive: true }));

        const interval = window.setInterval(() => {
            const idleSeconds = (Date.now() - lastInteraction.current) / 1000;
            if (document.visibilityState === 'visible' && idleSeconds < idleLimitSeconds) {
                setActiveSeconds((seconds) => seconds + 1);
            }
        }, 1000);

        return () => {
            window.clearInterval(interval);
            ACTIVITY_EVENTS.forEach((eventName) => document.removeEventListener(eventName, markInteraction));
        };
    }, [idleLimitSeconds]);

    return activeSeconds;
}

export function formatTimer(seconds: number): string {
    return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
}
