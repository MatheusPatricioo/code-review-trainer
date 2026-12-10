import type { ReactNode } from 'react';

export type Tab<Value extends string> = { value: Value; label: string; count?: number };

type TabsProps<Value extends string> = {
    tabs: Tab<Value>[];
    value: Value;
    onChange: (value: Value) => void;
    /** Shown on the right of the tab row (e.g. the diff mode). */
    aside?: ReactNode;
};

/** A row of tabs with an underline on the open one. */
export default function Tabs<Value extends string>({ tabs, value, onChange, aside }: TabsProps<Value>) {
    return (
        <div className="flex flex-wrap items-end gap-1 border-b border-border rpg:border-b-2">
            <div role="tablist" className="flex gap-4">
                {tabs.map((tab) => (
                    <button
                        key={tab.value}
                        type="button"
                        role="tab"
                        aria-selected={value === tab.value}
                        onClick={() => onChange(tab.value)}
                        className={`-mb-px flex items-center gap-1.5 border-b-2 py-3 text-sm font-medium transition-colors rpg:font-display rpg:text-[11px] ${
                            value === tab.value ? 'border-accent text-fg' : 'border-transparent text-fg-muted hover:text-fg'
                        }`}
                    >
                        {tab.label}
                        {tab.count !== undefined && <span className="font-mono text-xs text-fg-subtle">{tab.count}</span>}
                    </button>
                ))}
            </div>
            {aside !== undefined && <div className="mb-1.5 ml-auto">{aside}</div>}
        </div>
    );
}
