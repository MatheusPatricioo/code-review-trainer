import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import AppLayout from '../Components/AppLayout';
import TitleBadge from '../Components/player/TitleBadge';
import XpBar from '../Components/player/XpBar';
import PendingLessonNotice from '../Components/teaching/PendingLessonNotice';
import { buttonClasses } from '../Components/ui/Button';
import PlainPostForm from '../Components/ui/PlainPostForm';
import type { Player, SharedProps } from '../types';

type HomeProps = {
    /** When I passed the Reading level (dd/mm/yyyy), or null if I never did. */
    readingPassedOn: string | null;
    readingUrl: string;
    reviewUrl: string;
    /** "Próximo": the next item of the active track. */
    nextUrl: string;
};

type Path = {
    eyebrow: string;
    title: string;
    text: string;
    url: string;
    action: string;
};

/** The one thing to do now: a big heading, one line of context and the main button. */
function MainPath({ path, children }: { path: Omit<Path, 'url' | 'action'>; children: ReactNode }) {
    return (
        <div>
            <p className="font-mono text-xs tracking-wide text-fg-subtle uppercase rpg:font-display rpg:text-[10px] rpg:text-accent">{path.eyebrow}</p>
            <h1 className="mt-3 font-heading text-[32px] leading-tight font-semibold tracking-tight rpg:font-display rpg:text-2xl rpg:leading-relaxed rpg:font-normal">
                {path.title}
            </h1>
            <p className="mt-3 max-w-xl text-fg-muted">{path.text}</p>
            <div className="mt-6">{children}</div>
        </div>
    );
}

/** The other way in, below and quieter: a line of text and a link. */
function OtherPath({ path }: { path: Path }) {
    return (
        <div className="mt-12 flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2 border-t border-border pt-6">
            <div className="max-w-xl">
                <p className="font-semibold">{path.title}</p>
                <p className="mt-1 text-sm text-fg-muted">{path.text}</p>
            </div>
            <a href={path.url} className={buttonClasses('secondary', 'sm')}>
                {path.action}
            </a>
        </div>
    );
}

type Paths = { main: Omit<Path, 'url' | 'action'>; mainAction: ReactNode; other: Path };

/** What the home page offers first: the AI track's next item, the Reading for a beginner, or a pull request. */
function choosePaths(
    player: Player,
    pendingLesson: SharedProps['pendingLesson'],
    greeting: string,
    { readingPassedOn, readingUrl, reviewUrl, nextUrl }: HomeProps,
): Paths {
    // The AI track mixes concepts, scenarios and pull requests: "Próximo" draws one (spec, section 4.2).
    if (player.track === 'ai') {
        return {
            main: {
                eyebrow: `${greeting} · Trilha Dev IA`,
                title: 'Próximo desafio',
                text: 'Um conceito, um cenário ou um PR com código que integra IA, conforme a sua etapa. Depois de cada um, a pergunta de porquê.',
            },
            mainAction: <PlainPostForm action={nextUrl} label="Próximo" loadingLabel="Buscando..." />,
            other: { eyebrow: 'Review', title: 'Só PRs', text: 'Só PRs com código de integração de IA, sem sorteio de formato.', url: reviewUrl, action: 'Ver os PRs' },
        };
    }

    // A pending lesson blocks the next pull request: it is the one thing to do now, and the Reading stays open.
    if (pendingLesson !== null) {
        return {
            main: { eyebrow: greeting, title: `Termine a aula sobre ${pendingLesson.topic}`, text: 'O próximo PR só vem depois dela.' },
            mainAction: (
                <a href={pendingLesson.url} className={buttonClasses('primary')}>
                    {pendingLesson.started ? 'Continuar a aula' : 'Ver o review e ir para a aula'}
                </a>
            ),
            other: {
                eyebrow: 'Leitura',
                title: 'Enquanto isso, leitura',
                text: 'Os exercícios de leitura não dependem da aula.',
                url: readingUrl,
                action: 'Ler código',
            },
        };
    }

    if (readingPassedOn === null) {
        return {
            main: {
                eyebrow: greeting,
                title: 'Comece pela leitura',
                text: 'O primeiro degrau: ler e rastrear código, linha por linha, sem confiar no nome da função.',
            },
            mainAction: (
                <a href={readingUrl} className={buttonClasses('primary')}>
                    Novo exercício de leitura
                </a>
            ),
            other: {
                eyebrow: 'Review',
                title: 'Já lê código com segurança?',
                text: 'Ninguém é obrigado a passar pela Leitura: pode revisar PRs direto.',
                url: reviewUrl,
                action: 'Treinar review',
            },
        };
    }

    return {
        main: { eyebrow: greeting, title: 'Revise um pull request', text: 'Comente as linhas com problema e escolha a ação, como no GitHub.' },
        mainAction: (
            <a href={reviewUrl} className={buttonClasses('primary')}>
                Novo PR
            </a>
        ),
        other: {
            eyebrow: 'Leitura',
            title: 'Aquecer com leitura',
            text: `Você passou para o Dev 1 em ${readingPassedOn}. Os exercícios de leitura continuam disponíveis.`,
            url: readingUrl,
            action: 'Aquecer',
        },
    };
}

export default function Home(props: HomeProps) {
    const { player, pendingLesson } = usePage<SharedProps>().props;
    const { main, mainAction, other } = choosePaths(player, pendingLesson, `Olá, ${player.name}`, props);

    return (
        <AppLayout title="Início">
            {/* On the main track the pending lesson is already the main path. */}
            {player.track === 'ai' && <PendingLessonNotice />}

            <div className="grid gap-10 pt-4 lg:grid-cols-[1fr_280px]">
                <section>
                    <MainPath path={main}>{mainAction}</MainPath>
                    <OtherPath path={other} />
                </section>
                <aside aria-label="Seu progresso" className="space-y-3 lg:border-l lg:border-border lg:pl-8">
                    <TitleBadge player={player} />
                    <XpBar player={player} />
                </aside>
            </div>
        </AppLayout>
    );
}
