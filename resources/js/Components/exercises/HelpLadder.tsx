import { router } from '@inertiajs/react';
import { useState } from 'react';
import type { ExerciseHelp } from '../../types/teaching';
import Box from '../ui/Box';
import Button from '../ui/Button';

const stepNames = ['dica', 'blocos (tira os falsos e fixa o primeiro)', 'gabarito'];

/** The help in steps of the blocks: offered after wrong answers, never opened by itself, and it costs XP. */
export default function HelpLadder({ help, helpUrl }: { help: ExerciseHelp; helpUrl: string }) {
    const [opening, setOpening] = useState(false);
    const next = stepNames[help.step];

    if (help.step === 0 && !help.canOpenNext) {
        return null;
    }

    const open = () => {
        if (help.step === 2 && !window.confirm('Abrir o gabarito encerra o exercício, que conta como erro. Abrir mesmo assim?')) {
            return;
        }

        router.post(helpUrl, {}, { preserveScroll: true, onStart: () => setOpening(true), onFinish: () => setOpening(false) });
    };

    return (
        <Box title="Ajuda">
            <div className="space-y-3">
                {help.hint !== null && (
                    <p className="rounded-control border border-accent/30 bg-accent-subtle px-3 py-2">
                        <strong>Dica:</strong> {help.hint}
                    </p>
                )}
                {help.canOpenNext && next !== undefined && help.nextCost !== null ? (
                    <Button variant="secondary" size="sm" onClick={open} disabled={opening}>
                        Ver {next} (−{help.nextCost} XP)
                    </Button>
                ) : (
                    next !== undefined && <p className="text-[13px] text-fg-muted">O próximo degrau ({next}) fica disponível depois de mais {help.everyWrongAnswers} envios errados.</p>
                )}
                {help.spent > 0 && <p className="text-[13px] text-fg-muted">Ajuda usada: −{help.spent} XP, descontados quando o exercício terminar.</p>}
            </div>
        </Box>
    );
}
