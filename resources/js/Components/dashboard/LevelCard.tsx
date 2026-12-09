import type { LevelProgress } from '../../types/dashboard';
import Alert from '../ui/Alert';
import Box from '../ui/Box';
import PlainPostForm from '../ui/PlainPostForm';

function Check({ met }: { met: boolean }) {
    return (
        <span
            aria-label={met ? 'atendido' : 'não atendido'}
            className={`grid size-5 shrink-0 place-items-center rounded-full text-[11px] font-bold ${met ? 'bg-success text-white rpg:text-[#0c0a16]' : 'border border-border text-fg-subtle'}`}
        >
            {met ? '✓' : ''}
        </span>
    );
}

function ExamAction({ exam }: { exam: LevelProgress['exam'] }) {
    if (exam.state === 'locked') {
        return (
            <p className="text-[13px] text-fg-muted">
                A prova está travada até o reforço.{' '}
                <a href={exam.examsUrl} className="font-semibold text-accent hover:underline">
                    Ver
                </a>
            </p>
        );
    }

    return (
        <div className="flex flex-wrap items-center gap-3">
            {/* The exam screens are still Blade: a full page POST. */}
            <PlainPostForm
                action={exam.startUrl}
                label={exam.state === 'unlocked' ? 'Fazer a prova' : 'Fazer a prova antecipada'}
                variant={exam.state === 'unlocked' ? 'primary' : 'secondary'}
                size="sm"
            />
            {exam.state === 'early' && <span className="text-[13px] text-fg-muted">faltam {exam.reviewsMissing} reviews para a prova liberar</span>}
        </div>
    );
}

/** Where I am in the track: level, difficulty, promotion criteria, the level exam and the level changes (spec 8.3). */
export default function LevelCard({ progress }: { progress: LevelProgress }) {
    const { promotion } = progress;

    return (
        <Box
            title="Nível"
            actions={
                <a href={progress.settingsUrl} className="text-[13px] font-semibold text-accent hover:underline">
                    Mudar
                </a>
            }
        >
            <p className="flex flex-wrap items-baseline gap-x-2 text-fg-muted">
                <span className="font-display text-2xl font-semibold text-fg">{progress.level}</span>
                <span>
                    modo {progress.mode} · dificuldade {progress.difficulty} de {progress.maxDifficulty}
                    {progress.focusDomains.length > 0 && ` · foco em ${progress.focusDomains.join(', ')}`}
                </span>
            </p>

            {progress.demotionWarning !== null && (
                <div className="mt-3">
                    <Alert tone="danger">
                        Atenção: {progress.demotionWarning}. A dificuldade foi reduzida; se continuar assim, o nível desce.
                    </Alert>
                </div>
            )}

            <h3 className="mt-5 mb-2 text-sm font-semibold">
                Critérios de promoção <span className="font-normal text-fg-muted">· {promotion.reviewCount} de {promotion.window} PRs do nível</span>
            </h3>
            <ul className="space-y-3">
                {promotion.criteria.map((criterion) => (
                    <li key={criterion.label} className="flex items-start gap-2.5">
                        <Check met={criterion.met} />
                        <div className="min-w-0 flex-1">
                            <div className="flex flex-wrap justify-between gap-x-3 text-[13px]">
                                <span>{criterion.label}</span>
                                <span className="font-mono text-fg-muted">
                                    {criterion.value} <span className="text-fg-subtle">({criterion.target})</span>
                                </span>
                            </div>
                            <div className="mt-1.5 h-1.5 overflow-hidden rounded-full bg-border">
                                <div
                                    className={`h-full rounded-full ${criterion.met ? 'bg-success' : 'bg-highlight'}`}
                                    style={{ width: `${Math.round(criterion.progress * 100)}%` }}
                                />
                            </div>
                        </div>
                    </li>
                ))}
                <li className="flex items-start gap-2.5 text-[13px]">
                    <Check met={false} />
                    {progress.examRequirement}
                </li>
            </ul>

            <div className="mt-4">
                <ExamAction exam={progress.exam} />
            </div>

            {progress.changes.length > 0 && (
                <>
                    <h3 className="mt-5 mb-2 text-sm font-semibold">Mudanças de nível</h3>
                    <ul className="space-y-1 text-[13px]">
                        {progress.changes.map((change) => (
                            <li key={change.url}>
                                <span className="text-fg-muted">{change.date}</span>{' '}
                                <a href={change.url} className="font-semibold text-accent hover:underline">
                                    {change.from} → {change.to}
                                </a>{' '}
                                <span className="text-fg-muted">({change.reason})</span>
                            </li>
                        ))}
                    </ul>
                </>
            )}
        </Box>
    );
}
