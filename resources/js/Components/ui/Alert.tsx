import type { ReactNode } from 'react';

type AlertTone = 'info' | 'success' | 'danger';

const toneClasses: Record<AlertTone, string> = {
    info: 'border-accent/30 bg-accent-subtle',
    success: 'border-success/30 bg-success-subtle',
    danger: 'border-danger/30 bg-danger-subtle',
};

export default function Alert({ tone = 'info', children }: { tone?: AlertTone; children: ReactNode }) {
    return (
        <div role={tone === 'danger' ? 'alert' : 'status'} className={`rounded-box border px-4 py-3 rpg:border-2 ${toneClasses[tone]}`}>
            {children}
        </div>
    );
}
