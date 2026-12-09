import type { ReactNode } from 'react';
import { ResponsiveContainer } from 'recharts';
import Box from '../ui/Box';

type ChartCardProps = {
    title: string;
    description?: string;
    height?: number;
    /** One Recharts chart (LineChart, BarChart, ComposedChart...). */
    children: ReactNode;
};

/** A chart in a card, filling its width. */
export default function ChartCard({ title, description, height = 240, children }: ChartCardProps) {
    return (
        <Box title={title}>
            {description !== undefined && <p className="-mt-1 mb-3 text-[13px] text-fg-muted">{description}</p>}
            <div style={{ height }}>
                <ResponsiveContainer width="100%" height="100%">
                    {children}
                </ResponsiveContainer>
            </div>
        </Box>
    );
}
