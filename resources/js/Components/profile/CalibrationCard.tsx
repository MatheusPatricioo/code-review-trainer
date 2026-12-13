import { Bar, BarChart, CartesianGrid, Tooltip, XAxis, YAxis } from 'recharts';
import ChartCard from '../charts/ChartCard';
import { axisProps, chartColors, tooltipStyle } from '../charts/chartTheme';
import Box from '../ui/Box';

export type CalibrationRow = { confidence: string; reviewCount: number; correctRate: number | null };

const title = 'Calibração';
const description = 'Quanto você acerta em cada nível de confiança. Bem calibrado: "Tenho certeza" acerta bem mais que "Chutei".';

/** The calibration chart of the profile (feature 13): the share of passed reviews for each declared confidence. */
export default function CalibrationCard({ rows }: { rows: CalibrationRow[] }) {
    if (rows.every((row) => row.reviewCount === 0)) {
        return (
            <Box title={title}>
                <p className="text-fg-muted">Declare a sua confiança ao finalizar os próximos reviews para ver aqui o quanto ela bate com os acertos.</p>
            </Box>
        );
    }

    const data = rows.map((row) => ({ ...row, percent: row.correctRate === null ? null : Math.round(row.correctRate * 100) }));

    return (
        <ChartCard title={title} description={description}>
            <BarChart data={data} margin={{ top: 8, right: 8, left: -12, bottom: 0 }}>
                <CartesianGrid stroke={chartColors.grid} vertical={false} />
                <XAxis dataKey="confidence" {...axisProps} />
                <YAxis domain={[0, 100]} unit="%" {...axisProps} />
                <Tooltip
                    contentStyle={tooltipStyle}
                    cursor={{ fill: 'var(--color-surface-subtle)' }}
                    formatter={(value, _name, item) => [`${value}% em ${item.payload.reviewCount} ${item.payload.reviewCount === 1 ? 'review' : 'reviews'}`, 'Acerto']}
                />
                <Bar dataKey="percent" name="Acerto" fill={chartColors.primary} radius={[6, 6, 0, 0]} maxBarSize={72} />
            </BarChart>
        </ChartCard>
    );
}
