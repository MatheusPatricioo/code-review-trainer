import { Bar, BarChart, CartesianGrid, ComposedChart, Legend, Line, LineChart, Tooltip, XAxis, YAxis } from 'recharts';
import type { DashboardProps } from '../../types/dashboard';
import ChartCard from '../charts/ChartCard';
import { axisProps, chartColors, legendStyle, scoreTicks, tooltipStyle } from '../charts/chartTheme';
import useDomainLabel from '../useDomainLabel';

type EvolutionChartsProps = Pick<DashboardProps, 'timeline' | 'domainScores'>;

const margin = { top: 8, right: 8, left: -12, bottom: 0 };

/** The four evolution charts of the dashboard (spec 8.1): score, speed, detection and domains. */
export default function EvolutionCharts({ timeline, domainScores }: EvolutionChartsProps) {
    const domainLabel = useDomainLabel();

    return (
        <div className="grid gap-5 lg:grid-cols-2">
            <ChartCard title="Nota ao longo do tempo">
                <LineChart data={timeline} margin={margin}>
                    <CartesianGrid stroke={chartColors.grid} vertical={false} />
                    <XAxis dataKey="label" {...axisProps} />
                    <YAxis domain={[0, 10]} ticks={scoreTicks} {...axisProps} />
                    <Tooltip contentStyle={tooltipStyle} />
                    <Legend wrapperStyle={legendStyle} />
                    <Line type="monotone" dataKey="score" name="Nota" stroke={chartColors.primary} strokeWidth={2.5} />
                    <Line type="monotone" dataKey="movingAverage" name="Média móvel" stroke={chartColors.secondary} strokeWidth={2} strokeDasharray="6 4" dot={false} />
                </LineChart>
            </ChartCard>

            <ChartCard title="Velocidade vs precisão" description="Abaixo de 1,0 no tempo: mais rápido que a referência.">
                <LineChart data={timeline} margin={{ ...margin, right: -12 }}>
                    <CartesianGrid stroke={chartColors.grid} vertical={false} />
                    <XAxis dataKey="label" {...axisProps} />
                    <YAxis yAxisId="score" domain={[0, 10]} ticks={scoreTicks} {...axisProps} />
                    <YAxis yAxisId="speed" orientation="right" {...axisProps} />
                    <Tooltip contentStyle={tooltipStyle} />
                    <Legend wrapperStyle={legendStyle} />
                    <Line yAxisId="score" type="monotone" dataKey="score" name="Nota" stroke={chartColors.primary} strokeWidth={2.5} />
                    <Line yAxisId="speed" type="monotone" dataKey="speedRatio" name="Tempo ÷ referência" stroke={chartColors.secondary} strokeWidth={2} />
                </LineChart>
            </ChartCard>

            <ChartCard title="Detecção vs falsos positivos">
                <ComposedChart data={timeline} margin={{ ...margin, right: -12 }}>
                    <CartesianGrid stroke={chartColors.grid} vertical={false} />
                    <XAxis dataKey="label" {...axisProps} />
                    <YAxis yAxisId="detection" domain={[0, 100]} unit="%" {...axisProps} />
                    <YAxis yAxisId="falsePositives" orientation="right" allowDecimals={false} {...axisProps} />
                    <Tooltip contentStyle={tooltipStyle} />
                    <Legend wrapperStyle={legendStyle} />
                    <Bar yAxisId="falsePositives" dataKey="falsePositives" name="Falsos positivos" fill={chartColors.danger} fillOpacity={0.5} radius={[4, 4, 0, 0]} maxBarSize={40} />
                    <Line yAxisId="detection" type="monotone" dataKey="detectionRate" name="Detecção (%)" stroke={chartColors.primary} strokeWidth={2.5} connectNulls />
                </ComposedChart>
            </ChartCard>

            <ChartCard title="Desempenho por domínio">
                <BarChart data={domainScores} margin={margin}>
                    <CartesianGrid stroke={chartColors.grid} vertical={false} />
                    <XAxis dataKey="domain" tickFormatter={domainLabel} {...axisProps} />
                    <YAxis domain={[0, 10]} ticks={scoreTicks} {...axisProps} />
                    <Tooltip contentStyle={tooltipStyle} cursor={{ fill: 'var(--color-surface-subtle)' }} labelFormatter={(label) => domainLabel(String(label))} />
                    <Bar dataKey="averageScore" name="Nota média" fill={chartColors.primary} radius={[6, 6, 0, 0]} maxBarSize={72} />
                </BarChart>
            </ChartCard>
        </div>
    );
}
