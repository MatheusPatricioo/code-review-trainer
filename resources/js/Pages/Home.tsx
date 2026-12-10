import { usePage } from '@inertiajs/react';
import AppLayout from '../Components/AppLayout';
import TitleBadge from '../Components/player/TitleBadge';
import XpBar from '../Components/player/XpBar';
import PendingLessonNotice from '../Components/teaching/PendingLessonNotice';
import PlainPostForm from '../Components/ui/PlainPostForm';
import type { SharedProps } from '../types';

type HomeProps = {
    /** When I passed the Reading level (dd/mm/yyyy), or null if I never did. */
    readingPassedOn: string | null;
    readingUrl: string;
    reviewUrl: string;
    /** "Próximo": the next item of the active track. */
    nextUrl: string;
};

type PathCardProps = {
    eyebrow: string;
    title: string;
    text: string;
    url: string;
    action: string;
    main: boolean;
};

function PathCard({ eyebrow, title, text, url, action, main }: PathCardProps) {
    return (
        <a
            href={url}
            className={`group flex flex-col rounded-2xl border bg-surface p-6 shadow-card transition-colors hover:border-primary ${main ? 'border-frame' : 'border-border'}`}
        >
            <span className="text-xs font-semibold tracking-wider text-fg-muted uppercase rpg:font-display rpg:text-accent">{eyebrow}</span>
            <span className="mt-2 font-display text-2xl font-semibold">{title}</span>
            <span className="mt-2 flex-1 text-fg-muted">{text}</span>
            <span
                className={`mt-5 inline-flex h-10 w-fit items-center rounded-lg px-4 text-sm font-semibold ${
                    main ? 'bg-primary text-on-primary group-hover:bg-primary-hover' : 'border border-border text-fg group-hover:bg-surface-subtle'
                }`}
            >
                {action} →
            </span>
        </a>
    );
}

/** The AI track mixes concepts, scenarios and pull requests: "Próximo" draws one (spec, section 4.2). */
function AiTrackCard({ nextUrl }: { nextUrl: string }) {
    return (
        <section className="flex flex-col rounded-2xl border border-frame bg-surface p-6 shadow-card">
            <span className="text-xs font-semibold tracking-wider text-fg-muted uppercase rpg:font-display rpg:text-accent">Trilha Dev IA</span>
            <span className="mt-2 font-display text-2xl font-semibold">Próximo desafio</span>
            <span className="mt-2 flex-1 text-fg-muted">
                Um conceito, um cenário ou um PR com código que integra IA, conforme a sua etapa. Depois de cada um, a pergunta de porquê.
            </span>
            <div className="mt-5">
                <PlainPostForm action={nextUrl} label="Próximo →" loadingLabel="Buscando..." />
            </div>
        </section>
    );
}

export default function Home({ readingPassedOn, readingUrl, reviewUrl, nextUrl }: HomeProps) {
    const { player } = usePage<SharedProps>().props;
    const review = {
        eyebrow: 'Review',
        title: 'Revise um pull request',
        url: reviewUrl,
        main: true,
    };
    const reading = { eyebrow: 'Leitura', url: readingUrl };

    return (
        <AppLayout title="Início">
            <section className="flex flex-wrap items-center justify-between gap-6 rounded-2xl bg-header px-7 py-8 text-header-fg shadow-raised rpg:border rpg:border-frame">
                <div className="max-w-xl">
                    <h1 className="font-display text-3xl font-bold tracking-tight">Olá, {player.name}</h1>
                    <p className="mt-2 text-header-fg-muted">
                        Treine code review de verdade: PRs com e sem problema, avaliação rigorosa e aula quando você erra.
                    </p>
                </div>
                <div className="w-full max-w-xs rounded-xl bg-header-active p-4 [&_.text-fg]:text-header-fg [&_.text-fg-muted]:text-header-fg-muted">
                    <div className="mb-3">
                        <TitleBadge player={player} />
                    </div>
                    <XpBar player={player} />
                </div>
            </section>

            <PendingLessonNotice />

            {player.track === 'ai' ? (
                <div className="grid gap-5 md:grid-cols-[2fr_1fr]">
                    <AiTrackCard nextUrl={nextUrl} />
                    <PathCard {...review} main={false} text="Só PRs com código de integração de IA, sem sorteio de formato." action="Ver os PRs" />
                </div>
            ) : readingPassedOn === null ? (
                <div className="grid gap-5 md:grid-cols-2">
                    <PathCard
                        eyebrow={reading.eyebrow}
                        title="Comece pela leitura"
                        text="O primeiro degrau: ler e rastrear código, linha por linha, sem confiar no nome da função."
                        url={reading.url}
                        action="Novo exercício de leitura"
                        main
                    />
                    <PathCard
                        {...review}
                        main={false}
                        text="Ninguém é obrigado a passar pela Leitura: se já lê código com segurança, pode revisar PRs direto."
                        action="Treinar review"
                    />
                </div>
            ) : (
                <div className="grid gap-5 md:grid-cols-[2fr_1fr]">
                    <PathCard {...review} text="Comente as linhas com problema e escolha a ação, como no GitHub." action="Novo PR" />
                    <PathCard
                        eyebrow={reading.eyebrow}
                        title="Aquecer"
                        text={`Você passou para o Dev 1 em ${readingPassedOn}. Os exercícios de leitura continuam disponíveis para aquecer.`}
                        url={reading.url}
                        action="Aquecer"
                        main={false}
                    />
                </div>
            )}
        </AppLayout>
    );
}
