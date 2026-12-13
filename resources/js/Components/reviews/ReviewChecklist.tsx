import { useState } from 'react';
import Box from '../ui/Box';

export type ChecklistItem = { label: string; hint: string | null };

/**
 * The review checklist next to the pull request (feature 13): Dev 1 sees what to look for in each item, Dev 2 only
 * the names. The ticks stay on this page only; they are a reminder, not part of the review.
 */
export default function ReviewChecklist({ items }: { items: ChecklistItem[] }) {
    const [checked, setChecked] = useState<string[]>([]);
    const toggle = (label: string) => setChecked(checked.includes(label) ? checked.filter((item) => item !== label) : [...checked, label]);

    return (
        <Box title="Checklist do review">
            <ul className={items.some((item) => item.hint !== null) ? 'grid gap-x-6 gap-y-3 sm:grid-cols-2 lg:grid-cols-3' : 'flex flex-wrap gap-x-6 gap-y-2'}>
                {items.map((item) => (
                    <li key={item.label}>
                        <label className="flex cursor-pointer items-start gap-2.5">
                            <input type="checkbox" checked={checked.includes(item.label)} onChange={() => toggle(item.label)} className="mt-1 accent-primary" />
                            <span>
                                <span className={`text-sm font-semibold ${checked.includes(item.label) ? 'text-fg-muted line-through' : ''}`}>{item.label}</span>
                                {item.hint !== null && <span className="block text-[13px] text-fg-muted">{item.hint}</span>}
                            </span>
                        </label>
                    </li>
                ))}
            </ul>
        </Box>
    );
}
