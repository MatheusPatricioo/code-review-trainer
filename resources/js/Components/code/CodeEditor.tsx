import type { KeyboardEvent } from 'react';

type CodeEditorProps = {
    id: string;
    value: string;
    onChange: (value: string) => void;
    rows?: number;
};

const INDENT = '    ';

/** A plain code editor: monospace, no spell check, and Tab indents with four spaces instead of leaving the field. */
export default function CodeEditor({ id, value, onChange, rows = 20 }: CodeEditorProps) {
    const indent = (event: KeyboardEvent<HTMLTextAreaElement>) => {
        if (event.key !== 'Tab') {
            return;
        }

        event.preventDefault();
        const editor = event.currentTarget;
        editor.setRangeText(INDENT, editor.selectionStart, editor.selectionEnd, 'end');
        onChange(editor.value);
    };

    return (
        <textarea
            id={id}
            value={value}
            rows={rows}
            spellCheck={false}
            onChange={(event) => onChange(event.target.value)}
            onKeyDown={indent}
            className="w-full rounded-xl border border-border bg-surface px-4 py-3 font-mono text-[13px] leading-6 text-fg [tab-size:4] focus:border-focus focus:ring-3 focus:ring-focus-ring focus:outline-none"
        />
    );
}
