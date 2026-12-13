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
        <div className="border-t border-border pt-3">
            <p className="text-xs text-fg-muted">{label}</p>
            <p className="mt-1 font-mono text-xl font-semibold tabular-nums">{shown}</p>
            {rate !== undefined && rate !== null && (
                <div className="mt-2 h-1 overflow-hidden rounded-full bg-border rpg:h-1.5 rpg:rounded-none matrix:rounded-none">
                    <div className="h-full rounded-full bg-primary rpg:rounded-none matrix:rounded-none" style={{ width: `${Math.round(rate * 100)}%` }} />
                </div>
            )}
        </div>
    );
}

export type { Metric };

export default function MetricTiles({ metrics }: { metrics: Metric[] }) {
    return (
        <div className="grid grid-cols-[repeat(auto-fit,minmax(150px,1fr))] gap-x-6 gap-y-4">
            {/* A metric not measured yet ("—") only takes space: it shows up once it has a value. */}
            {metrics.filter((metric) => metric.value !== undefined || (metric.rate !== null && metric.rate !== undefined)).map((metric) => (
                <MetricTile key={metric.label} {...metric} />
            ))}
        </div>
    );
}
