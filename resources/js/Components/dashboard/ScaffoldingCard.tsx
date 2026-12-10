import { CartesianGrid, Line, LineChart, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';
import type { DashboardProps } from '../../types/dashboard';
import { axisProps, chartColors, tooltipStyle } from '../charts/chartTheme';
import Box from '../ui/Box';

const levels = ['', 'Blocos', 'Lacunas', 'Esqueleto', 'Livre'];

type Point = NonNullable<DashboardProps['exerciseFormats']>['timeline'][number];

function ResultDot({ cx, cy, payload }: { cx?: number; cy?: number; payload?: Point }) {
    if (cx === undefined || cy === undefined || payload === undefined) {
        return null;
    }

    return <circle cx={cx} cy={cy} r={4.5} fill={payload.right ? chartColors.primary : chartColors.danger} stroke="var(--color-surface)" strokeWidth={1.5} />;
}

/** Feature 12: the scaffolding of the code exercises fading over time (higher is less help), and the right answers by format. */
export default function ScaffoldingCard({ formats }: { formats: NonNullable<DashboardProps['exerciseFormats']> }) {
    return (
        <Box title="Andaime dos exercícios">
            <p className="-mt-1 mb-3 text-[13px] text-fg-muted">Quanto mais alto, menos ajuda. Ponto verde: acertou sem ajuda; vermelho: errou ou usou ajuda.</p>
            <div style={{ height: 200 }}>
                <ResponsiveContainer width="100%" height="100%">
                    <LineChart data={formats.timeline} margin={{ top: 8, right: 8, left: 8, bottom: 0 }}>
                        <CartesianGrid stroke={chartColors.grid} vertical={false} />
                        <XAxis dataKey="index" {...axisProps} />
                        <YAxis domain={[1, 4]} ticks={[1, 2, 3, 4]} tickFormatter={(level: number) => levels[level] ?? ''} width={72} {...axisProps} />
                        <Tooltip contentStyle={tooltipStyle} formatter={(_value, _name, item) => [(item.payload as Point).right ? 'acertou' : 'errou ou usou ajuda', (item.payload as Point).label]} labelFormatter={(index) => `Exercício ${index}`} />
                        <Line type="stepAfter" dataKey="level" stroke={chartColors.secondary} strokeWidth={2} dot={<ResultDot />} isAnimationActive={false} />
                    </LineChart>
                </ResponsiveContainer>
            </div>
            <ul className="mt-4 grid gap-2 sm:grid-cols-2">
                {formats.byFormat.map((row) => (
                    <li key={row.format} className="text-[13px]">
                        <div className="flex justify-between">
                            <span>
                                {row.label} <span className="text-fg-muted">({row.count})</span>
                            </span>
                            <span className="font-mono text-fg-muted">{Math.round(row.rightRate * 100)}% sem ajuda</span>
                        </div>
                        <div className="mt-1 h-1.5 overflow-hidden rounded-full bg-border">
                            <div className="h-full rounded-full bg-primary" style={{ width: `${Math.round(row.rightRate * 100)}%` }} />
                        </div>
                    </li>
                ))}
            </ul>
        </Box>
    );
}
