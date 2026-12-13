import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import type { SharedProps } from '../../types';
import type { AuthorSubmission, GitExercise } from '../../types/teaching';
import Alert from '../ui/Alert';
import Box from '../ui/Box';
import Button from '../ui/Button';
import LoadingMark from '../ui/LoadingMark';
import MetricTiles from '../ui/MetricTiles';
import { providerNames } from './GitPullRequestBox';

const score = (value: number): string => value.toLocaleString('pt-BR', { minimumFractionDigits: 1 });

function Problem({ children }: { children: string }) {
    return <p className="mt-0.5 text-[13px] text-danger">{children}</p>;
}

/** Branch, commits and pull request, apart from the correction of the code. */
function AuthorResult({ submission }: { submission: AuthorSubmission }) {
    return (
        <Box title="Lado do autor">
            <div className="flex flex-col gap-5">
                <a href={submission.url} target="_blank" rel="noreferrer" className="self-start font-semibold text-accent underline">
                    {submission.title}
                </a>

                {submission.scores !== null && (
                    <MetricTiles
                        metrics={[
                            { label: 'Branch', value: score(submission.scores.branch) },
                            { label: 'Commits', value: score(submission.scores.commits) },
                            { label: 'PR', value: score(submission.scores.pullRequest) },
                        ]}
                    />
                )}

                {submission.status === 'evaluating' && (
                    <p className="flex items-center gap-2 text-fg-muted">
                        <LoadingMark />
                        Avaliando as mensagens e a descrição do PR
                    </p>
                )}
                {submission.status === 'evaluation_failed' && <Alert tone="danger">Não foi possível avaliar as mensagens: {submission.error}. Envie a solução de novo.</Alert>}
                {submission.feedback !== null && <p className="leading-relaxed">{submission.feedback}</p>}

                <div>
                    <p className="text-sm font-semibold">Branch</p>
                    <code className="font-mono text-[13px] break-all">{submission.branch}</code>
                    {submission.branchProblem !== null && <Problem>{submission.branchProblem}</Problem>}
                </div>
                <div>
                    <p className="text-sm font-semibold">Commits</p>
                    <ul className="space-y-2">
                        {submission.commits.map((commit, index) => (
                            <li key={index}>
                                <code className="font-mono text-[13px] break-words">{commit.message}</code>
                                {commit.problem !== null && <Problem>{commit.problem}</Problem>}
                                {commit.describesChange === false && <Problem>A mensagem não descreve bem a mudança.</Problem>}
                            </li>
                        ))}
                    </ul>
                    {submission.sizeProblem !== null && <Problem>{submission.sizeProblem}</Problem>}
                </div>
            </div>
        </Box>
    );
}

/** Spec 3.2.1: the branch, the commits, the push and the pull request are mine; the app only prepares and evaluates. */
export default function GitExerciseBox({ git, over, evaluating }: { git: GitExercise; over: boolean; evaluating: boolean }) {
    const { errors } = usePage<SharedProps>().props;
    const [processing, setProcessing] = useState(false);
    const provider = providerNames[git.provider] ?? git.provider;
    const post = (url: string) => router.post(url, {}, { preserveScroll: true, onStart: () => setProcessing(true), onFinish: () => setProcessing(false) });

    return (
        <>
            {git.submission !== null && <AuthorResult submission={git.submission} />}

            {git.active && (
                <Box title={`Responda com um PR no ${provider}`}>
                    {git.branch === null ? (
                        <div className="space-y-4">
                            <p className="text-fg-muted">
                                O app cria uma branch com o código do exercício em <strong className="text-fg">{git.repository}</strong>. A correção, os commits e o PR são com você.
                            </p>
                            <Button variant="primary" disabled={processing} onClick={() => post(git.prepareUrl)}>
                                {processing ? 'Preparando...' : 'Preparar o exercício'}
                            </Button>
                        </div>
                    ) : (
                        <div className="space-y-4">
                            {over ? (
                                <p className="text-fg-muted">O código já foi avaliado. Para melhorar as notas de autor, ajuste os commits ou o PR e envie de novo.</p>
                            ) : (
                                <ol className="list-decimal space-y-3 pl-5">
                                    <li>
                                        No seu clone de <strong>{git.repository}</strong>, crie a sua branch a partir da branch base:
                                        <pre className="mt-2 overflow-x-auto rounded-control border border-border bg-surface-sunken p-3 font-mono text-xs">
                                            {`git fetch origin\ngit switch --no-track -c fix/sua-descricao origin/${git.branch}`}
                                        </pre>
                                    </li>
                                    <li>
                                        {git.codePath === null ? (
                                            <>
                                                Corrija <code className="font-mono">{git.answerPath}</code> e faça os commits.
                                            </>
                                        ) : (
                                            <>
                                                Escreva o teste em <code className="font-mono">{git.answerPath}</code> e faça os commits. O código testado está em{' '}
                                                <code className="font-mono">{git.codePath}</code>.
                                            </>
                                        )}
                                    </li>
                                    <li>
                                        Dê push e abra o PR contra <code className="font-mono">{git.branch}</code>, e não contra a branch principal.
                                    </li>
                                </ol>
                            )}
                            <Button variant={over ? 'secondary' : 'primary'} disabled={processing || evaluating} onClick={() => post(git.submitUrl)}>
                                {processing ? 'Buscando o PR...' : 'Enviar solução'}
                            </Button>
                        </div>
                    )}
                    {errors.git && (
                        <div className="mt-3">
                            <Alert tone="danger">{errors.git}</Alert>
                        </div>
                    )}
                </Box>
            )}
        </>
    );
}
