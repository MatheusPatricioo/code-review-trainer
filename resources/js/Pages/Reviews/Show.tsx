import { router } from '@inertiajs/react';
import { usePollWhile } from '../../hooks/usePollWhile';
import AppLayout from '../../Components/AppLayout';
import ReviewResultView from '../../Components/reviews/ReviewResultView';
import type { ReviewResult } from '../../Components/reviews/resultTypes';
import AnswerForm from '../../Components/reviews/steps/AnswerForm';
import FollowUpStep, { type FollowUpStepData } from '../../Components/reviews/steps/FollowUpStep';
import Alert from '../../Components/ui/Alert';
import Box from '../../Components/ui/Box';
import ConsequenceCard, { type ConsequenceTone } from '../../Components/reviews/ConsequenceCard';
import Button from '../../Components/ui/Button';
import Tag from '../../Components/ui/Tag';
import LoadingMark from '../../Components/ui/LoadingMark';
import useDomainLabel from '../../Components/useDomainLabel';

type ConceptQuestionStep = { question: string; answerUrl: string };
type DeepDiveStep = { followUpQuestionCount: number; submitUrl: string };
type EvaluationFailedStep = { error: string | null; evaluateAgainUrl: string };

type StepByStatus = {
    awaiting_concept_answer: ConceptQuestionStep;
    awaiting_deep_dive: DeepDiveStep;
    awaiting_follow_up: FollowUpStepData;
    evaluating: null;
    evaluated: null;
    evaluation_failed: EvaluationFailedStep;
};

type ReviewStatus = keyof StepByStatus;

type CommonProps = {
    review: { id: number; actionLabel: string; consequence: string; consequenceTone: ConsequenceTone };
    pullRequest: { id: number; title: string; language: string; domain: string; topic: string };
    result: ReviewResult | null;
};

/** One shape per status: the status tells which step comes with it. */
type ShowProps = { [Status in ReviewStatus]: CommonProps & { status: Status; step: StepByStatus[Status] } }[ReviewStatus];

export default function Show(props: ShowProps) {
    const domainLabel = useDomainLabel();

    const { review, pullRequest, result } = props;
    const waitingForServer =
        props.status === 'evaluating' || (props.status === 'awaiting_follow_up' && props.step.pending === null && props.step.error === null);

    usePollWhile(waitingForServer);

    return (
        <AppLayout title={`Review do PR #${pullRequest.id}`}>
            <div className="border-b border-border pb-5">
                <p className="text-[13px] text-fg-muted">Review do PR #{pullRequest.id}</p>
                <h1 className="mt-1 font-heading text-[28px] leading-tight font-semibold tracking-tight">{pullRequest.title}</h1>
                <p className="mt-3 flex flex-wrap items-center gap-2 text-fg-muted">
                    Você escolheu
                    <span className="rounded-full border border-border bg-surface px-3 py-0.5 text-[13px] font-semibold text-fg">{review.actionLabel}</span>
                </p>
                <p className="mt-2 flex flex-wrap items-center gap-2 text-fg-muted">
                    Assunto do PR
                    <Tag>{domainLabel(pullRequest.domain)}</Tag>
                    <Tag>{pullRequest.topic}</Tag>
                </p>
            </div>

            <ConsequenceCard tone={review.consequenceTone} story={review.consequence} />

            {props.status === 'awaiting_concept_answer' && (
                <Box title="Pergunta de porquê">
                    <p className="mb-3 whitespace-pre-wrap">{props.step.question}</p>
                    <AnswerForm url={props.step.answerUrl} field="answer" placeholder="Explique com as suas palavras" submitLabel="Responder" />
                </Box>
            )}

            {props.status === 'awaiting_deep_dive' && (
                <Box title="Aprofundamento">
                    <p className="mb-3">
                        No Dev 3, achar o problema não basta. Mostre que entende o assunto por trás dele: conceitos relacionados, trade-offs das soluções e
                        o que poderia dar errado em produção. Depois vêm até {props.step.followUpQuestionCount} perguntas de follow-up, uma de
                        cada vez.
                    </p>
                    <AnswerForm url={props.step.submitUrl} field="text" placeholder="Seu aprofundamento" submitLabel="Enviar o aprofundamento" rows={10} />
                </Box>
            )}

            {props.status === 'awaiting_follow_up' && <FollowUpStep step={props.step} />}

            {props.status === 'evaluating' && (
                <Box title="Avaliando o review">
                    <p className="flex items-center gap-2 text-fg-muted">
                        <LoadingMark />O validador está
                        conferindo as explicações e a resposta. A página atualiza sozinha.
                    </p>
                </Box>
            )}

            {props.status === 'evaluation_failed' && (
                <>
                    <Alert tone="danger">
                        <strong>A avaliação falhou.</strong> {props.step.error}
                    </Alert>
                    <Button variant="primary" onClick={() => router.post(props.step.evaluateAgainUrl)}>
                        Avaliar de novo
                    </Button>
                </>
            )}

            {result && <ReviewResultView result={result} language={pullRequest.language} />}
        </AppLayout>
    );
}
