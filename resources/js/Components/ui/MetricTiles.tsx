type Metric = {
    label: string;
    /** A rate from 0 to 1 draws a bar; null means "not measured". */
    rate?: number | null;
    /** Shown instead of the percentage, for metrics that are not rates. */
    value?: string;
};

function MetricTile({ label, rate, value }: Metric) {
    const shown = value ?? (rate === null || rate === undefined ? '—' : `${Math.round(rate * 100)}%`);

    return (
        <div className="rounded-box border border-border bg-surface-subtle p-3">
            <p className="text-xs text-fg-muted">{label}</p>
            <p className="mt-1 font-display text-xl font-semibold">{shown}</p>
            {rate !== undefined && rate !== null && (
                <div className="mt-2 h-1.5 overflow-hidden rounded-full bg-border">
                    <div className="h-full rounded-full bg-primary" style={{ width: `${Math.round(rate * 100)}%` }} />
                </div>
            )}
        </div>
    );
}

export type { Metric };

export default function MetricTiles({ metrics }: { metrics: Metric[] }) {
    return (
        <div className="grid grid-cols-[repeat(auto-fit,minmax(150px,1fr))] gap-3">
            {metrics.map((metric) => (
                <MetricTile key={metric.label} {...metric} />
            ))}
        </div>
    );
}
