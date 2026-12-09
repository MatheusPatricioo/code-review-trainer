import type { ViewType } from 'react-diff-view';

type ViewTypeToggleProps = {
    value: ViewType;
    onChange: (viewType: ViewType) => void;
};

const options: { value: ViewType; label: string }[] = [
    { value: 'unified', label: 'Unified' },
    { value: 'split', label: 'Split' },
];

export default function ViewTypeToggle({ value, onChange }: ViewTypeToggleProps) {
    return (
        <div role="group" aria-label="Modo do diff" className="inline-flex overflow-hidden rounded-md border border-border">
            {options.map((option) => (
                <button
                    key={option.value}
                    type="button"
                    aria-pressed={value === option.value}
                    onClick={() => onChange(option.value)}
                    className={`px-3 py-1 text-xs font-medium ${value === option.value ? 'bg-accent text-white' : 'bg-surface-subtle hover:bg-border-muted/50'}`}
                >
                    {option.label}
                </button>
            ))}
        </div>
    );
}
