import { router } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../Components/AppLayout';
import ChallengeResultView from '../../Components/challenges/ChallengeResultView';
import TextAnswerForm from '../../Components/challenges/TextAnswerForm';
import Alert from '../../Components/ui/Alert';
import Box from '../../Components/ui/Box';
import Button from '../../Components/ui/Button';
import Tag from '../../Components/ui/Tag';
import { usePollWhile } from '../../hooks/usePollWhile';
import type { ChallengeShowProps } from '../../types/challenges';
import LoadingMark from '../../Components/ui/LoadingMark';
import useDomainLabel from '../../Components/useDomainLabel';

function AnsweredText({ label, text }: { label: string; text: string }) {
    return (
        <div>
            <p className="text-[13px] font-semibold text-fg-muted">{label}</p>
            <p className="whitespace-pre-wrap">{text}</p>
        </div>
    );
}

export default function Show({ challenge, step, answer, error, result, urls }: ChallengeShowProps) {
    const domainLabel = useDomainLabel();

    const [sending, setSending] = useState(false);

    usePollWhile(step === 'evaluating');

    const post = (url: string) => router.post(url, {}, { onStart: () => setSending(true), onFinish: () => setSending(false) });

    return (
        <AppLayout title={`Desafio: ${challenge.type}`}>
            <div>
                <p className="text-[13px] text-fg-muted">
                    Trilha Dev IA · {challenge.level} · dificuldade {challenge.difficulty}
                </p>
                <h1 className="mt-1 page-title">{challenge.type}</h1>
                <div className="mt-2 flex flex-wrap gap-2">
                    <Tag>{domainLabel(challenge.domain)}</Tag>
                    <Tag>{challenge.topic}</Tag>
                </div>
            </div>

            <Box title="Enunciado">
                <p className="text-[15px] whitespace-pre-wrap">{challenge.statement}</p>
            </Box>

            {step === 'answer' && (
                <TextAnswerForm
                    title="Sua resposta"
                    question="Responda com as suas palavras, explicando o porquê."
                    field="answer"
                    url={urls.answer}
                    placeholder="Explique o conceito ou a escolha, e quando ela não serve"
                />
            )}

            {answer !== null && (
                <Box title="O que você respondeu">
                    <div className="space-y-3">
                        <AnsweredText label="Resposta" text={answer.answer} />
                        {answer.whyAnswer !== null && <AnsweredText label={answer.whyQuestion} text={answer.whyAnswer} />}
                    </div>
                </Box>
            )}

            {step === 'why' && answer !== null && urls.why !== null && (
                <TextAnswerForm title="Pergunta de porquê" question={answer.whyQuestion} field="why_answer" url={urls.why} placeholder="Explique o porquê" />
            )}

            {step === 'evaluating' && (
                <section className="flex items-center gap-3 rounded-box border border-border bg-surface p-5">
                    <LoadingMark />
                    <p>Um modelo de outro provedor está avaliando as suas respostas... a página se atualiza sozinha.</p>
                </section>
            )}

            {step === 'failed' && urls.evaluateAgain !== null && (
                <Alert tone="danger">
                    <p className="font-semibold">A avaliação falhou.</p>
                    {error !== null && <p className="mt-1 text-[13px]">{error}</p>}
                    <div className="mt-3">
                        <Button disabled={sending} onClick={() => post(urls.evaluateAgain!)}>
                            {sending ? 'Enviando...' : 'Avaliar de novo'}
                        </Button>
                    </div>
                </Alert>
            )}

            {result !== null && (
                <>
                    <ChallengeResultView result={result} />
                    <div>
                        <Button variant="primary" disabled={sending} onClick={() => post(urls.next)}>
                            {sending ? 'Buscando...' : 'Próximo'}
                        </Button>
                    </div>
                </>
            )}
        </AppLayout>
    );
}
