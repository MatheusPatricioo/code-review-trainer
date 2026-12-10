import type { GapLine } from '../../types/teaching';

type GapEditorProps = {
    template: GapLine[];
    written: string[];
    onChange: (written: string[]) => void;
};

/** The solution with the key lines blank: I write only those, in place, with the code around them to read. */
export default function GapEditor({ template, written, onChange }: GapEditorProps) {
    const write = (index: number, text: string) => onChange(written.map((line, position) => (position === index ? text : line)));

    return (
        <div className="overflow-x-auto rounded-control border border-border bg-surface-sunken py-2 font-mono text-[13px]">
            {template.map((line, position) => (
                <div key={position} className="flex min-h-6 items-center">
                    <span className="w-10 shrink-0 pr-3 text-right text-fg-muted select-none">{position + 1}</span>
                    {line.kind === 'code' ? (
                        <span className="whitespace-pre">{line.text}</span>
                    ) : (
                        <span className="flex flex-1 items-center pr-2">
                            <span className="whitespace-pre">{line.indent}</span>
                            <input
                                aria-label={`Linha ${position + 1} (em branco)`}
                                value={written[line.index] ?? ''}
                                onChange={(event) => write(line.index, event.target.value)}
                                spellCheck={false}
                                autoComplete="off"
                                className="h-7 flex-1 rounded border border-dashed border-primary bg-surface px-2 font-mono text-[13px] focus:border-focus focus:ring-3 focus:ring-focus-ring focus:outline-none"
                            />
                        </span>
                    )}
                </div>
            ))}
        </div>
    );
}
