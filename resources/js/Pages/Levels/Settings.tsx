import { router, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import AppLayout from '../../Components/AppLayout';
import Emblem from '../../Components/player/Emblem';
import Alert from '../../Components/ui/Alert';
import Box from '../../Components/ui/Box';
import Button from '../../Components/ui/Button';
import Select from '../../Components/ui/Select';
import type { Option, SharedProps, Theme } from '../../types';

type SettingsProps = {
    settings: { track: string; mode: string; level: string; difficulty: number; focusDomains: string[] };
    options: {
        tracks: Option[];
        modes: (Option & { description: string })[];
        levels: Option[];
        domains: string[];
        difficulty: { min: number; max: number };
    };
    git: { enabled: boolean; provider: string; repository: string; hasToken: boolean };
    urls: { update: string; git: string; switchTrack: string; theme: string; placement: string; deleteTechnicalList: string };
};

function range(min: number, max: number): number[] {
    return Array.from({ length: max - min + 1 }, (_, index) => min + index);
}

function ChoiceCard({ selected, onSelect, title, text }: { selected: boolean; onSelect: () => void; title: string; text: string }) {
    return (
        <button
            type="button"
            aria-pressed={selected}
            onClick={onSelect}
            className={`flex-1 rounded-box border p-4 text-left transition-colors ${
                selected ? 'border-primary bg-accent-subtle ring-3 ring-focus-ring' : 'border-border bg-surface hover:bg-surface-subtle'
            }`}
        >
            <span className="block font-semibold">{title}</span>
            <span className="mt-1 block text-[13px] text-fg-muted">{text}</span>
        </button>
    );
}

function TrainingForm({ settings, options, urls }: SettingsProps) {
    const form = useForm({
        mode: settings.mode,
        level: settings.level,
        difficulty: settings.difficulty,
        focus_domains: settings.focusDomains,
    });
    const errors = Object.values(form.errors);

    const toggleDomain = (domain: string) =>
        form.setData(
            'focus_domains',
            form.data.focus_domains.includes(domain) ? form.data.focus_domains.filter((chosen) => chosen !== domain) : [...form.data.focus_domains, domain],
        );

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(urls.update, { preserveScroll: true });
    };

    return (
        <form onSubmit={submit}>
            <Box
                title="Treino"
                actions={<span className="text-[13px] text-fg-muted">Trilha {options.tracks.find((track) => track.value === settings.track)?.label}</span>}
            >
                <div className="space-y-6">
                    <fieldset>
                        <legend className="mb-2 text-sm font-semibold">Modo</legend>
                        <div className="flex flex-wrap gap-3">
                            {options.modes.map((mode) => (
                                <ChoiceCard
                                    key={mode.value}
                                    selected={form.data.mode === mode.value}
                                    onSelect={() => form.setData('mode', mode.value)}
                                    title={mode.label}
                                    text={mode.description}
                                />
                            ))}
                        </div>
                    </fieldset>

                    <div>
                        <Select label="Nível atual" id="level" value={form.data.level} onChange={(event) => form.setData('level', event.target.value)}>
                            {options.levels.map((level) => (
                                <option key={level.value} value={level.value}>
                                    {level.label}
                                </option>
                            ))}
                        </Select>
                        <p className="mt-1.5 text-[13px] text-fg-muted">Dá para começar direto em qualquer nível, também no modo recomendado.</p>
                    </div>

                    <fieldset>
                        <legend className="mb-2 text-sm font-semibold">Dificuldade dentro do nível</legend>
                        <div role="group" aria-label="Dificuldade" className="inline-flex rounded-control border border-border bg-surface-sunken p-0.5">
                            {range(options.difficulty.min, options.difficulty.max).map((difficulty) => (
                                <button
                                    key={difficulty}
                                    type="button"
                                    aria-pressed={form.data.difficulty === difficulty}
                                    onClick={() => form.setData('difficulty', difficulty)}
                                    className={`h-9 w-11 rounded-control font-mono text-sm font-semibold transition-colors ${
                                        form.data.difficulty === difficulty ? 'bg-primary text-on-primary' : 'text-fg-muted hover:text-fg'
                                    }`}
                                >
                                    {difficulty}
                                </button>
                            ))}
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend className="mb-1 text-sm font-semibold">Modo foco</legend>
                        <p className="mb-2 text-[13px] text-fg-muted">Escolha domínios para treinar só eles. Nenhum escolhido: todos os domínios.</p>
                        <div className="flex flex-wrap gap-2">
                            {options.domains.map((domain) => {
                                const chosen = form.data.focus_domains.includes(domain);

                                return (
                                    <button
                                        key={domain}
                                        type="button"
                                        aria-pressed={chosen}
                                        onClick={() => toggleDomain(domain)}
                                        className={`rounded-full border px-3 py-1 text-[13px] font-medium transition-colors ${
                                            chosen ? 'border-primary bg-primary text-on-primary' : 'border-border bg-surface text-fg hover:bg-surface-subtle'
                                        }`}
                                    >
                                        {domain}
                                    </button>
                                );
                            })}
                        </div>
                    </fieldset>

                    {errors.length > 0 && (
                        <Alert tone="danger">
                            {errors.map((message) => (
                                <p key={message}>{message}</p>
                            ))}
                        </Alert>
                    )}

                    <div className="flex items-center gap-3">
                        <Button type="submit" variant="primary" disabled={form.processing}>
                            Salvar
                        </Button>
                    </div>
                </div>
            </Box>
        </form>
    );
}

const trackTexts: Record<string, string> = {
    main: 'Code review de PRs em PHP/Laravel, do Dev 1 ao Dev 3.',
    ai: 'IA aplicada: conceitos, cenários e PRs com código que integra IA.',
};

/** Each track keeps its own level, difficulty, XP and history: switching never mixes them. */
function TrackCard({ tracks, active, switchUrl }: { tracks: Option[]; active: string; switchUrl: string }) {
    const choose = (track: string) => {
        if (track !== active) {
            router.put(switchUrl, { track }, { preserveScroll: true });
        }
    };

    return (
        <Box title="Trilha">
            <div className="flex flex-wrap gap-3">
                {tracks.map((track) => (
                    <ChoiceCard
                        key={track.value}
                        selected={track.value === active}
                        onSelect={() => choose(track.value)}
                        title={track.label}
                        text={trackTexts[track.value] ?? ''}
                    />
                ))}
            </div>
            <p className="mt-3 text-[13px] text-fg-muted">Cada trilha tem o próprio nível, dificuldade, XP e histórico.</p>
        </Box>
    );
}

function ThemeCard({ themeUrl }: { themeUrl: string }) {
    const { player } = usePage<SharedProps>().props;
    const choose = (theme: Theme) => router.put(themeUrl, { theme }, { preserveScroll: true });
    const themes: { value: Theme; title: string; text: string }[] = [
        { value: 'neutral', title: 'Neutro', text: 'Profissional, bom para mostrar em portfólio. Barra discreta com a porcentagem do nível.' },
        { value: 'rpg', title: 'Modo RPG', text: 'Títulos de RPG com emblema, cores próprias, barra de XP completa e animação ao subir de título.' },
    ];

    return (
        <Box title="Tema">
            <div className="flex flex-wrap gap-3">
                {themes.map((theme) => (
                    <button
                        key={theme.value}
                        type="button"
                        aria-pressed={player.theme === theme.value}
                        onClick={() => choose(theme.value)}
                        className={`flex flex-1 items-start gap-3 rounded-box border p-4 text-left transition-colors ${
                            player.theme === theme.value ? 'border-primary bg-accent-subtle ring-3 ring-focus-ring' : 'border-border bg-surface hover:bg-surface-subtle'
                        }`}
                    >
                        {theme.value === 'rpg' ? (
                            <Emblem position={player.title.position} label={player.title.name} size={36} />
                        ) : (
                            <span aria-hidden="true" className="grid size-9 shrink-0 place-items-center rounded-full bg-accent-subtle font-display font-bold text-accent">
                                Aa
                            </span>
                        )}
                        <span>
                            <span className="block font-semibold">{theme.title}</span>
                            <span className="mt-1 block text-[13px] text-fg-muted">{theme.text}</span>
                        </span>
                    </button>
                ))}
            </div>
        </Box>
    );
}

/** Spec 3.2: the review happens on GitHub or GitLab. The token only lives in .env. */
function GitCard({ git, gitUrl }: { git: SettingsProps['git']; gitUrl: string }) {
    const form = useForm({ enabled: git.enabled, provider: git.provider, repository: git.repository });
    const errors = Object.values(form.errors);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(gitUrl, { preserveScroll: true });
    };

    return (
        <form onSubmit={submit}>
            <Box title="Modo Git">
                <p className="text-fg-muted">
                    Os PRs são abertos num repositório de treino e você revisa no GitHub ou no GitLab. Nos exercícios de código do Modo Ensino, você vira o autor: branch,
                    commits e PR. O gabarito nunca vai para o repositório.
                </p>
                {!git.hasToken && <Alert tone="info">Defina GIT_TOKEN no .env (token de uma segunda conta, a do "colega" que abre os PRs).</Alert>}
                <div className="mt-4 space-y-4">
                    <label className="flex items-center gap-2 text-sm font-semibold">
                        <input type="checkbox" checked={form.data.enabled} onChange={(event) => form.setData('enabled', event.target.checked)} className="size-4 accent-primary" />
                        Ligar o modo Git
                    </label>
                    <div className="flex flex-wrap gap-3">
                        <Select label="Provedor" id="git-provider" value={form.data.provider} onChange={(event) => form.setData('provider', event.target.value)}>
                            <option value="github">GitHub</option>
                            <option value="gitlab">GitLab</option>
                        </Select>
                        <label htmlFor="git-repository" className="flex flex-1 flex-col gap-1 text-xs font-semibold text-fg-muted">
                            Repositório
                            <input
                                id="git-repository"
                                value={form.data.repository}
                                onChange={(event) => form.setData('repository', event.target.value)}
                                placeholder="dono/repositorio"
                                className="h-9 rounded-control border border-border bg-surface px-2.5 text-sm font-normal text-fg focus:border-focus focus:ring-3 focus:ring-focus-ring focus:outline-none"
                            />
                        </label>
                    </div>
                    {errors.length > 0 && (
                        <Alert tone="danger">
                            {errors.map((message) => (
                                <p key={message}>{message}</p>
                            ))}
                        </Alert>
                    )}
                    <Button type="submit" disabled={form.processing}>
                        Salvar o modo Git
                    </Button>
                </div>
            </Box>
        </form>
    );
}

function PlacementCard({ placementUrl, deleteUrl }: { placementUrl: string; deleteUrl: string }) {
    const deleteTechnicalList = () => {
        if (window.confirm('Apagar a lista técnica do currículo? O resultado do nivelamento continua.')) {
            router.delete(deleteUrl, { preserveScroll: true });
        }
    };

    return (
        <Box title="Nivelamento">
            <p className="text-fg-muted">
                Do currículo só fica salva a lista técnica (tecnologias, tempo, nível declarado e tipo de atuação). O resultado do nivelamento continua.
            </p>
            <div className="mt-4 flex flex-wrap gap-2">
                {/* The placement screens are still Blade: a plain link. */}
                <a href={placementUrl} className="inline-flex h-10 items-center rounded-control border border-border bg-surface px-4 text-sm font-semibold hover:bg-surface-subtle">
                    Fazer o nivelamento
                </a>
                <Button variant="danger" onClick={deleteTechnicalList}>
                    Apagar a lista técnica
                </Button>
            </div>
        </Box>
    );
}

export default function Settings(props: SettingsProps) {
    return (
        <AppLayout title="Configurações">
            <h1 className="font-display text-[28px] leading-tight font-semibold tracking-tight">Configurações de treino</h1>
            <div className="grid items-start gap-5 lg:grid-cols-[3fr_2fr]">
                {/* A new track has other levels and domains: the form starts over. */}
                <TrainingForm key={props.settings.track} {...props} />
                <div className="space-y-5">
                    <TrackCard tracks={props.options.tracks} active={props.settings.track} switchUrl={props.urls.switchTrack} />
                    <ThemeCard themeUrl={props.urls.theme} />
                    <GitCard git={props.git} gitUrl={props.urls.git} />
                    <PlacementCard placementUrl={props.urls.placement} deleteUrl={props.urls.deleteTechnicalList} />
                </div>
            </div>
        </AppLayout>
    );
}
