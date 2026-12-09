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
        <div className="flex flex-wrap items-end gap-1 border-b border-border">
            <div role="tablist" className="flex gap-1">
                {tabs.map((tab) => (
                    <button
                        key={tab.value}
                        type="button"
                        role="tab"
                        aria-selected={value === tab.value}
                        onClick={() => onChange(tab.value)}
                        className={`flex items-center gap-2 px-3.5 py-2.5 text-sm transition-colors ${
                            value === tab.value ? 'font-semibold text-fg shadow-[inset_0_-2px_0_var(--color-highlight)]' : 'text-fg-muted hover:text-fg'
                        }`}
                    >
                        {tab.label}
                        {tab.count !== undefined && <span className="rounded-full bg-surface-sunken px-2 text-xs font-medium">{tab.count}</span>}
                    </button>
                ))}
            </div>
            {aside !== undefined && <div className="mb-1.5 ml-auto">{aside}</div>}
        </div>
    );
}
