import { CartesianGrid, Line, LineChart, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';
import type { Player } from '../../types';
import { axisProps, chartColors, tooltipStyle } from '../charts/chartTheme';
import TitleBadge from '../player/TitleBadge';
import XpBar from '../player/XpBar';
import Box from '../ui/Box';

type XpCardProps = {
    player: Player;
    history: { label: string; balance: number }[];
};

/** My title, the XP bar of the level and the XP over time (spec 8.7 and 8.8). */
export default function XpCard({ player, history }: XpCardProps) {
    return (
        <Box title="Experiência">
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <TitleBadge player={player} />
                <span className="text-[13px] text-fg-muted">
                    {player.level} · dificuldade {player.difficulty}
                </span>
            </div>
            <XpBar player={player} />
            {history.length === 0 ? (
                <p className="mt-4 text-[13px] text-fg-muted">O gráfico de XP aparece depois do primeiro review avaliado neste nível.</p>
            ) : (
                <div className="mt-4 h-40">
                    <ResponsiveContainer width="100%" height="100%">
                        <LineChart data={history} margin={{ top: 8, right: 8, left: -16, bottom: 0 }}>
                            <CartesianGrid stroke={chartColors.grid} vertical={false} />
                            <XAxis dataKey="label" {...axisProps} />
                            <YAxis domain={[0, Math.max(player.xp.size, ...history.map((point) => point.balance))]} {...axisProps} />
                            <Tooltip contentStyle={tooltipStyle} />
                            <Line type="monotone" dataKey="balance" name="XP no nível" stroke={chartColors.bar} strokeWidth={2.5} dot={false} />
                        </LineChart>
                    </ResponsiveContainer>
                </div>
            )}
        </Box>
    );
}
