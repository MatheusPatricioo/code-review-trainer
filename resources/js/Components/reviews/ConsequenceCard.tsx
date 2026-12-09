import { usePage } from '@inertiajs/react';
import type { SharedProps } from '../../types';

export type ConsequenceTone = 'success' | 'danger';

const styles: Record<ConsequenceTone, { box: string; badge: string; icon: string }> = {
    success: { box: 'border-success/50 bg-success-subtle', badge: 'bg-success text-on-primary rpg:text-[#0c1a12]', icon: '✓' },
    danger: { box: 'border-danger/50 bg-danger-subtle', badge: 'bg-danger text-white rpg:text-[#2a0d12]', icon: '!' },
};

const headlines: Record<ConsequenceTone, { neutral: string; rpg: string }> = {
    success: { neutral: 'Deu certo', rpg: 'Golpe certeiro' },
    danger: { neutral: 'Deu problema', rpg: 'Você sofreu dano' },
};

/** "What happened next": the story of the action, green when the action was right and red when it was wrong. */
export default function ConsequenceCard({ tone, story }: { tone: ConsequenceTone; story: string }) {
    const { player } = usePage<SharedProps>().props;
    const style = styles[tone];

    return (
        <section aria-label="O que aconteceu depois" className={`flex gap-4 rounded-xl border border-l-4 p-5 shadow-card ${style.box}`}>
            <span aria-hidden="true" className={`grid size-9 shrink-0 place-items-center rounded-full text-lg font-bold ${style.badge}`}>
                {style.icon}
            </span>
            <div className="min-w-0">
                <p className="text-[13px] font-semibold tracking-wide text-fg-muted uppercase">O que aconteceu depois</p>
                <p className={`font-display text-lg font-semibold ${tone === 'success' ? 'text-success' : 'text-danger'}`}>
                    {player.theme === 'rpg' ? headlines[tone].rpg : headlines[tone].neutral}
                </p>
                <p className="mt-1.5 leading-relaxed whitespace-pre-wrap">{story}</p>
            </div>
        </section>
    );
}
