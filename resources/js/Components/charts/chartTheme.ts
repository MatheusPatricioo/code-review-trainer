import type { CSSProperties } from 'react';

/** Chart colors follow the theme through the CSS variables of app.css. */
export const chartColors = {
    primary: 'var(--color-primary)',
    secondary: 'var(--color-chart-2)',
    muted: 'var(--color-fg-subtle)',
    danger: 'var(--color-danger)',
    bar: 'var(--theme-bar, var(--color-primary))',
    grid: 'var(--color-border-muted)',
    axis: 'var(--color-fg-muted)',
};

export const axisProps = {
    stroke: chartColors.axis,
    tick: { fill: chartColors.axis, fontSize: 12 },
    tickLine: false,
};

/** Ticks of a 0 to 10 score axis. */
export const scoreTicks = [0, 2, 4, 6, 8, 10];

export const tooltipStyle: CSSProperties = {
    background: 'var(--color-surface)',
    border: '1px solid var(--color-border)',
    borderRadius: 'var(--radius-box)',
    color: 'var(--color-fg)',
    fontSize: 13,
};

export const legendStyle: CSSProperties = { fontSize: 12, color: 'var(--color-fg-muted)' };
