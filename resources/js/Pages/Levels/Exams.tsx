import { router } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../Components/AppLayout';
import Box from '../../Components/ui/Box';
import Button from '../../Components/ui/Button';

type ExamsProps = {
    level: string;
    size: number;
    exam: {
        state: 'in_progress' | 'locked' | 'unlocked' | 'unlocked_early' | 'early';
        reviewsMissing: number;
        continueUrl: string | null;
        startUrl: string;
        reinforcementUrl: string;
    };
    attempts: { id: number; date: string; url: string; level: string; status: string; core: string; total: string }[];
};

const statusLabels: Record<string, { label: string; className: string }> = {
    passed: { label: 'Aprovado', className: 'bg-success-subtle text-success' },
    failed: { label: 'Reprovado', className: 'bg-danger-subtle text-danger' },
};

function NextExam({ exam }: { exam: ExamsProps['exam'] }) {
    const [sending, setSending] = useState(false);
    const post = (url: string) => router.post(url, {}, { onStart: () => setSending(true), onFinish: () => setSending(false) });

    if (exam.state === 'in_progress' && exam.continueUrl !== null) {
        return (
            <a href={exam.continueUrl} className="inline-flex h-10 items-center rounded-control bg-primary px-4 text-sm font-semibold text-on-primary hover:bg-primary-hover">
                Continuar a prova
            </a>
        );
    }

    if (exam.state === 'locked') {
        return (
            <div className="space-y-3">
                <p>
                    A prova está travada: faça o reforço obrigatório. Cada tópico que reprovou na última prova virou uma aula do Modo Ensino; quando todas
                    forem dominadas, a prova libera de novo, com PRs diferentes.
                </p>
                <Button variant="primary" disabled={sending} onClick={() => post(exam.reinforcementUrl)}>
                    Ir para o reforço
                </Button>
            </div>
        );
    }

    const texts: Record<'unlocked' | 'unlocked_early' | 'early', string> = {
        unlocked: 'A prova está liberada.',
        unlocked_early: 'Você começou o nível com notas altas: a prova liberou mais cedo.',
        early: `Faltam ${exam.reviewsMissing} reviews no nível para a prova liberar. Se quiser, faça a prova antecipada agora: passou, sobe na hora; reprovou, faz o reforço antes de tentar de novo.`,
    };
    const early = exam.state === 'early';

    return (
        <div className="space-y-3">
            <p className={early ? 'text-fg-muted' : undefined}>{texts[exam.state as keyof typeof texts]}</p>
            <Button variant={early ? 'secondary' : 'primary'} disabled={sending} onClick={() => post(exam.startUrl)}>
                {early ? 'Fazer a prova antecipada' : 'Fazer a prova'}
            </Button>
        </div>
    );
}

export default function Exams({ level, size, exam, attempts }: ExamsProps) {
    return (
        <AppLayout title="Prova de nível">
            <div>
                <h1 className="font-display text-[28px] leading-tight font-semibold tracking-tight">Prova de nível</h1>
                <p className="mt-1 text-fg-muted">
                    Nível atual: <strong className="text-fg">{level}</strong>
                </p>
            </div>

            <Box title="Próxima prova">
                <p className="mb-4 max-w-3xl text-fg-muted">
                    A prova tem sempre {size} PRs: um núcleo fixo, que cobre domínios diferentes e mede a evolução entre tentativas, e uma parte nos tópicos
                    em que você mais erra. Os PRs nunca se repetem entre tentativas.
                </p>
                <NextExam exam={exam} />
            </Box>

            {attempts.length > 0 && (
                <Box title="Tentativas" flush>
                    <table className="w-full text-left text-sm">
                        <thead className="border-b border-border text-xs text-fg-muted">
                            <tr>
                                <th className="px-5 py-2.5 font-semibold">Data</th>
                                <th className="px-5 py-2.5 font-semibold">Nível</th>
                                <th className="px-5 py-2.5 font-semibold">Resultado</th>
                                <th className="px-5 py-2.5 font-semibold">Núcleo</th>
                                <th className="px-5 py-2.5 font-semibold">Total</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border-muted">
                            {attempts.map((attempt) => {
                                const status = statusLabels[attempt.status] ?? { label: 'Em andamento', className: 'bg-accent-subtle text-accent' };

                                return (
                                    <tr key={attempt.id} className="hover:bg-surface-subtle">
                                        <td className="px-5 py-2.5">
                                            <a href={attempt.url} className="font-medium text-accent hover:underline">
                                                {attempt.date}
                                            </a>
                                        </td>
                                        <td className="px-5 py-2.5">{attempt.level}</td>
                                        <td className="px-5 py-2.5">
                                            <span className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${status.className}`}>{status.label}</span>
                                        </td>
                                        <td className="px-5 py-2.5 font-mono">{attempt.core}</td>
                                        <td className="px-5 py-2.5 font-mono">{attempt.total}</td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </Box>
            )}
        </AppLayout>
    );
}
