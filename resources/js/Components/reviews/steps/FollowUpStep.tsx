import { router } from '@inertiajs/react';
import Alert from '../../ui/Alert';
import Box from '../../ui/Box';
import Button from '../../ui/Button';
import AnswerForm from './AnswerForm';

export type FollowUpStepData = {
    followUpQuestionCount: number;
    answered: { position: number; question: string; answer: string }[];
    pending: { position: number; question: string; answerUrl: string } | null;
    error: string | null;
    askAgainUrl: string;
};

export default function FollowUpStep({ step }: { step: FollowUpStepData }) {
    return (
        <Box title="Perguntas de follow-up">
            <div className="space-y-4">
                {step.answered.map((answered) => (
                    <div key={answered.position}>
                        <p className="font-semibold">
                            {answered.position}. {answered.question}
                        </p>
                        <pre className="mt-1 whitespace-pre-wrap rounded-control border border-border bg-surface-subtle p-3 font-sans">{answered.answer}</pre>
                    </div>
                ))}

                {step.pending && (
                    <div className="space-y-2">
                        <p className="text-xs text-fg-muted">
                            Pergunta {step.pending.position} de {step.followUpQuestionCount}
                        </p>
                        <p className="whitespace-pre-wrap">{step.pending.question}</p>
                        <AnswerForm key={step.pending.position} url={step.pending.answerUrl} field="answer" placeholder="Sua resposta" submitLabel="Responder" />
                    </div>
                )}

                {!step.pending && step.error && (
                    <>
                        <Alert tone="danger">Não deu para escrever a próxima pergunta. {step.error}</Alert>
                        <Button variant="primary" onClick={() => router.post(step.askAgainUrl)}>
                            Pedir a pergunta de novo
                        </Button>
                    </>
                )}

                {!step.pending && !step.error && <p className="text-fg-muted">Preparando a próxima pergunta... a página atualiza sozinha.</p>}
            </div>
        </Box>
    );
}
