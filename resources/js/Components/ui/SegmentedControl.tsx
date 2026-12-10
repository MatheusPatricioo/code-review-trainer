type Option<Value extends string> = { value: Value; label: string };

type SegmentedControlProps<Value extends string> = {
    label: string;
    options: Option<Value>[];
    value: Value | null;
    onChange: (value: Value) => void;
};

/** A choice between a few options (e.g. unified or split diff); null while none is chosen yet. */
export default function SegmentedControl<Value extends string>({ label, options, value, onChange }: SegmentedControlProps<Value>) {
    return (
        <div role="group" aria-label={label} className="inline-flex rounded-control border border-border bg-surface-sunken p-0.5">
            {options.map((option) => (
                <button
                    key={option.value}
                    type="button"
                    aria-pressed={value === option.value}
                    onClick={() => onChange(option.value)}
                    className={`rounded-control px-3 py-1 text-[13px] font-medium transition-colors ${
                        value === option.value ? 'bg-surface-subtle text-fg' : 'text-fg-muted hover:text-fg'
                    }`}
                >
                    {option.label}
                </button>
            ))}
        </div>
    );
}
