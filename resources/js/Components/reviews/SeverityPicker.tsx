import type { Severity } from './types';

type SeverityPickerProps = {
    severities: Severity[];
    value: Severity;
    onChange: (severity: Severity) => void;
};

const labels: Record<Severity, string> = {
    blocker: 'Blocker',
    major: 'Major',
    minor: 'Minor',
    nit: 'Nit',
};

// The unselected chip hints how serious each one is; the selected one is filled.
const idleClasses: Record<Severity, string> = {
    blocker: 'border-danger/40 text-danger',
    major: 'border-border text-fg',
    minor: 'border-border text-fg',
    nit: 'border-border text-fg-muted',
};

/** The severity of a comment, as a row of chips. */
export default function SeverityPicker({ severities, value, onChange }: SeverityPickerProps) {
    return (
        <div role="group" aria-label="Gravidade" className="flex flex-wrap items-center gap-1.5">
            {severities.map((severity) => (
                <button
                    key={severity}
                    type="button"
                    aria-pressed={value === severity}
                    onClick={() => onChange(severity)}
                    className={`rounded-full border px-2.5 py-0.5 text-xs font-semibold transition-colors ${
                        value === severity
                            ? severity === 'blocker'
                                ? 'border-danger bg-danger text-white rpg:text-[#1a1405]'
                                : 'border-highlight bg-highlight text-on-highlight'
                            : `bg-surface hover:bg-surface-subtle ${idleClasses[severity]}`
                    }`}
                >
                    {labels[severity] ?? severity}
                </button>
            ))}
        </div>
    );
}
