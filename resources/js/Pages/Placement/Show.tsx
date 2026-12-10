import { router, useForm } from '@inertiajs/react';
import { useState, type FormEvent, type ReactNode } from 'react';
import AppLayout from '../../Components/AppLayout';
import CodeView from '../../Components/code/CodeView';
import Alert from '../../Components/ui/Alert';
import Box from '../../Components/ui/Box';
import Button from '../../Components/ui/Button';
import Select from '../../Components/ui/Select';
import { usePollWhile } from '../../hooks/usePollWhile';
import type { Option } from '../../types';

type TechnologyRow = { name: string; years: number | null };

type ShowProps = {
    status: string;
    waiting: boolean;
    error: string | null;
    round: number | null;
    roundLevel: string | null;
    technologies: { rows: TechnologyRow[]; declaredLevel: string; roles: string; declaredLevels: Option[] } | null;
    questions: { id: number; position: number; statement: string; code: string | null }[];
    evaluated: {
        id: number;
        round: number;
        level: string;
        domain: string;
        isCorrect: boolean;
        statement: string;
        answer: string | null;
        feedback: string | null;
        answerKey: string | null;
    }[];
    result: {
        startingLevel: string | null;
        difficulty: number | null;
        readingUrl: string | null;
        reason: string | null;
        strengths: string[];
        weaknesses: string[];
        profileUrl: string;
    } | null;
    skippedLevel: string | null;
    urls: { technologies: string; answers: string; retry: string; manual: string; index: string; home: string };
};

const inputClass =
    'h-10 w-full rounded-control border border-border bg-surface px-3 text-sm text-fg focus:border-focus focus:ring-3 focus:ring-focus-ring focus:outline-none';

function Waiting({ children }: { children: ReactNode }) {
    return (
        <Box>
            <p className="flex items-center gap-2 text-fg-muted">
                <span className="size-3 shrink-0 animate-spin rounded-full border-2 border-accent border-t-transparent" aria-hidden />
                {children} A página atualiza sozinha.
            </p>
        </Box>
    );
}

function PostButton({ url, variant = 'primary', children }: { url: string; variant?: 'primary' | 'secondary'; children: ReactNode }) {
    const [sending, setSending] = useState(false);

    return (
        <Button variant={variant} disabled={sending} onClick={() => router.post(url, {}, { onStart: () => setSending(true), onFinish: () => setSending(false) })}>
            {children}
        </Button>
    );
}

function TechnologyList({ technologies, url }: { technologies: NonNullable<ShowProps['technologies']>; url: string }) {
    const form = useForm<{ technologies: TechnologyRow[]; declared_level: string; roles: string }>({
        technologies: technologies.rows,
        declared_level: technologies.declaredLevel,
        roles: technologies.roles,
    });
    const errors = Object.values(form.errors);
    const setRow = (index: number, row: Partial<TechnologyRow>) =>
        form.setData(
            'technologies',
            form.data.technologies.map((current, position) => (position === index ? { ...current, ...row } : current)),
        );

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(url, { preserveScroll: true });
    };

    return (
        <form onSubmit={submit}>
            <Box title="Confira a lista técnica">
                <p className="mb-4 text-sm text-fg-muted">
                    Só esta lista vai para a IA que escreve as perguntas. Corrija, apague (deixe o nome vazio) ou acrescente o que faltar. Não precisa preencher
                    todas as linhas.
                </p>
                <div className="mb-3 grid gap-2 lg:grid-cols-2 lg:gap-x-4">
                    {form.data.technologies.map((row, index) => (
                        <div key={index} className="grid grid-cols-[1fr_7rem] gap-2">
                            <input
                                type="text"
                                aria-label={`Tecnologia ${index + 1}`}
                                placeholder="Tecnologia"
                                value={row.name}
                                maxLength={60}
                                onChange={(event) => setRow(index, { name: event.target.value })}
                                className={inputClass}
                            />
                            <input
                                type="number"
                                aria-label={`Anos de experiência ${index + 1}`}
                                placeholder="Anos"
                                value={row.years ?? ''}
                                min={0}
                                max={60}
                                step={0.5}
                                onChange={(event) => setRow(index, { years: event.target.value === '' ? null : Number(event.target.value) })}
                                className={inputClass}
                            />
                        </div>
                    ))}
                </div>
                <Button onClick={() => form.setData('technologies', [...form.data.technologies, { name: '', years: null }])}>+ Mais uma linha</Button>

                <div className="mt-5 grid gap-4 sm:grid-cols-2">
                    <Select label="Nível declarado" id="declared_level" value={form.data.declared_level} onChange={(event) => form.setData('declared_level', event.target.value)}>
                        <option value="">Não sei / não informado</option>
                        {technologies.declaredLevels.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </Select>
                    <label className="text-[13px] font-semibold text-fg-muted">
                        Tipo de atuação (separado por vírgula)
                        <input
                            type="text"
                            value={form.data.roles}
                            maxLength={300}
                            onChange={(event) => form.setData('roles', event.target.value)}
                            className={`mt-1 font-normal ${inputClass}`}
                        />
                    </label>
                </div>

                {errors.length > 0 && (
                    <div className="mt-4">
                        <Alert tone="danger">
                            {[...new Set(errors)].map((message) => (
                                <p key={message}>{message}</p>
                            ))}
                        </Alert>
                    </div>
                )}

                <div className="mt-5">
                    <Button type="submit" variant="primary" disabled={form.processing}>
                        {form.processing ? 'Enviando...' : 'Confirmar e gerar as perguntas'}
                    </Button>
                </div>
            </Box>
        </form>
    );
}

function Questions({ props }: { props: ShowProps }) {
    const form = useForm<{ answers: Record<string, string> }>({
        answers: Object.fromEntries(props.questions.map((question) => [String(question.id), ''])),
    });
    const hasErrors = Object.keys(form.errors).length > 0;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(props.urls.answers, { preserveScroll: true });
    };

    return (
        <form onSubmit={submit} className="space-y-5">
            <p className="text-fg-muted">
                Rodada {props.round} · nível {props.roundLevel} · {props.questions.length} perguntas. Responda com suas palavras, como num review de verdade.
            </p>
            {props.questions.map((question) => (
                <Box key={question.id} title={`Pergunta ${question.position}`}>
                    <p className="mb-3 whitespace-pre-wrap">{question.statement}</p>
                    {question.code !== null && (
                        <div className="mb-3">
                            <CodeView code={question.code} />
                        </div>
                    )}
                    <label className="block text-[13px] font-semibold text-fg-muted">
                        Sua resposta
                        <textarea
                            rows={4}
                            value={form.data.answers[String(question.id)] ?? ''}
                            onChange={(event) => form.setData('answers', { ...form.data.answers, [String(question.id)]: event.target.value })}
                            className="mt-1 block w-full rounded-control border border-border bg-surface p-3 text-sm font-normal text-fg focus:border-focus focus:ring-3 focus:ring-focus-ring focus:outline-none"
                        />
                    </label>
                </Box>
            ))}
            {hasErrors && <Alert tone="danger">Responda todas as perguntas (vale escrever "não sei").</Alert>}
            <Button type="submit" variant="primary" disabled={form.processing}>
                {form.processing ? 'Enviando...' : 'Enviar as respostas'}
            </Button>
        </form>
    );
}

function Result({ result }: { result: NonNullable<ShowProps['result']> }) {
    return (
        <>
            <Alert tone="success">
                <p className="font-semibold">
                    Você começa no {result.startingLevel}, dificuldade {result.difficulty}.
                </p>
                {result.readingUrl !== null && (
                    <p>
                        Comece pelos exercícios de leitura:{' '}
                        <a href={result.readingUrl} className="font-semibold text-accent hover:underline">
                            ir para a Leitura
                        </a>
                        .
                    </p>
                )}
            </Alert>
            <Box title="Por quê">
                <p className="mb-4 whitespace-pre-wrap">{result.reason}</p>
                <dl className="mb-5 grid gap-3 sm:grid-cols-2">
                    <div>
                        <dt className="text-[13px] text-fg-muted">Pontos fortes</dt>
                        <dd className="font-semibold text-success">{result.strengths.length === 0 ? '—' : result.strengths.join(', ')}</dd>
                    </div>
                    <div>
                        <dt className="text-[13px] text-fg-muted">Pontos fracos</dt>
                        <dd className="font-semibold text-danger">{result.weaknesses.length === 0 ? '—' : result.weaknesses.join(', ')}</dd>
                    </div>
                </dl>
                <a href={result.profileUrl} className="inline-flex h-10 items-center rounded-control border border-border bg-surface px-4 text-sm font-semibold hover:bg-surface-subtle">
                    Ver no perfil de habilidades
                </a>
            </Box>
        </>
    );
}

function Evaluated({ questions }: { questions: ShowProps['evaluated'] }) {
    return (
        <div className="space-y-3">
            <h2 className="font-display text-xl font-semibold">Respostas avaliadas</h2>
            {questions.map((question) => (
                <section
                    key={question.id}
                    className={`rounded-box border border-l-4 bg-surface p-4 ${question.isCorrect ? 'border-success/50' : 'border-danger/50'}`}
                >
                    <p className="mb-1 text-[13px] text-fg-muted">
                        Rodada {question.round} · {question.level} · {question.domain}
                    </p>
                    <p className="mb-2 whitespace-pre-wrap">
                        <strong className={question.isCorrect ? 'text-success' : 'text-danger'}>{question.isCorrect ? 'Certa' : 'Errada'}:</strong> {question.statement}
                    </p>
                    <p className="mb-2 whitespace-pre-wrap text-fg-muted">Sua resposta: {question.answer}</p>
                    {question.feedback !== null && <p>{question.feedback}</p>}
                    {question.answerKey !== null && <p className="mt-2 whitespace-pre-wrap text-fg-muted">Gabarito: {question.answerKey}</p>}
                </section>
            ))}
        </div>
    );
}

export default function Show(props: ShowProps) {
    usePollWhile(props.waiting);

    return (
        <AppLayout title="Nivelamento">
            <div>
                <a href={props.urls.index} className="text-[13px] text-accent hover:underline">
                    ← Nivelamento
                </a>
                <h1 className="mt-2 font-display text-[28px] leading-tight font-semibold tracking-tight">Nivelamento</h1>
            </div>

            {props.status === 'extracting' && <Waiting>O modelo local está lendo o currículo. Na primeira vez pode levar cerca de um minuto.</Waiting>}

            {props.status === 'extraction_failed' && (
                <Box>
                    <div className="space-y-3">
                        <Alert tone="danger">Não deu para ler o currículo: {props.error}</Alert>
                        <p>O arquivo já foi apagado. Você pode informar a lista técnica na mão.</p>
                        <PostButton url={props.urls.manual}>Preencher a lista técnica</PostButton>
                    </div>
                </Box>
            )}

            {props.technologies !== null && <TechnologyList technologies={props.technologies} url={props.urls.technologies} />}

            {props.status === 'generating_questions' && (
                <Waiting>
                    Preparando as perguntas da rodada {props.round} ({props.roundLevel}).
                </Waiting>
            )}

            {props.status === 'answering' && <Questions props={props} />}

            {props.status === 'evaluating' && <Waiting>Avaliando as respostas da rodada {props.round}.</Waiting>}

            {props.status === 'failed' && (
                <Box>
                    <div className="space-y-3">
                        <Alert tone="danger">Algo falhou nesta etapa: {props.error}</Alert>
                        <PostButton url={props.urls.retry}>Tentar de novo</PostButton>
                    </div>
                </Box>
            )}

            {props.result !== null && <Result result={props.result} />}

            {props.skippedLevel !== null && (
                <Box>
                    <p>Nivelamento pulado: o treino começou no {props.skippedLevel}.</p>
                </Box>
            )}

            {/* The placement is over: the next step is to train, not to stay on this page. */}
            {(props.result !== null || props.skippedLevel !== null) && (
                <div>
                    <a href={props.urls.home} className="inline-flex h-10 items-center rounded-control bg-primary px-4 text-sm font-semibold text-on-primary hover:bg-primary-hover">
                        Começar a treinar →
                    </a>
                </div>
            )}

            {props.evaluated.length > 0 && <Evaluated questions={props.evaluated} />}
        </AppLayout>
    );
}
