import type { DashboardProps, NamedRate } from '../../types/dashboard';
import Box from '../ui/Box';

function RateList({ title, rates }: { title: string; rates: NamedRate[] }) {
    return (
        <div>
            <h3 className="mb-2 text-sm font-semibold">{title}</h3>
            <ul className="space-y-2">
                {rates.map((rate) => (
                    <li key={rate.name} className="text-[13px]">
                        <div className="flex justify-between">
                            <span>{rate.name}</span>
                            <span className="font-mono text-fg-muted">{Math.round(rate.rate * 100)}%</span>
                        </div>
                        <div className="mt-1 h-1.5 overflow-hidden rounded-full bg-border">
                            <div className="h-full rounded-full bg-primary" style={{ width: `${Math.round(rate.rate * 100)}%` }} />
                        </div>
                    </li>
                ))}
            </ul>
        </div>
    );
}

/** Accuracy of the Reading Mode, by exercise type and by construct (warm-ups left out). */
export default function ReadingCard({ reading }: { reading: NonNullable<DashboardProps['reading']> }) {
    return (
        <Box title="Leitura" actions={<span className="text-[13px] text-fg-muted">{reading.averageDurationSeconds} s por exercício</span>}>
            <div className="grid gap-6 sm:grid-cols-2">
                <RateList title="Por tipo de exercício" rates={reading.byType} />
                <RateList title="Por construção" rates={reading.byConstruct} />
            </div>
        </Box>
    );
}
