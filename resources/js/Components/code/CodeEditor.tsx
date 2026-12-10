import { usePage } from '@inertiajs/react';
import Editor from '@monaco-editor/react';
import type { SharedProps } from '../../types';
import './monaco';

type CodeEditorProps = {
    id: string;
    value: string;
    onChange: (value: string) => void;
    rows?: number;
    label?: string;
};

const LINE_HEIGHT = 24;

/** The exercise code editor: Monaco (the VS Code editor) with PHP colors, Tab with four spaces and the app's code font. */
export default function CodeEditor({ id, value, onChange, rows = 20, label = 'Seu código' }: CodeEditorProps) {
    const { player } = usePage<SharedProps>().props;

    return (
        <div id={id} className="overflow-hidden rounded-box border border-border focus-within:border-focus focus-within:ring-3 focus-within:ring-focus-ring">
            <Editor
                height={rows * LINE_HEIGHT}
                language="php"
                // The default theme is light; RPG and Matrix are dark.
                theme={player.theme === 'neutral' ? 'vs' : 'vs-dark'}
                value={value}
                onChange={(changed) => onChange(changed ?? '')}
                loading={<p className="p-4 text-[13px] text-fg-muted">Carregando o editor...</p>}
                options={{
                    ariaLabel: label,
                    fontFamily: "'JetBrains Mono', ui-monospace, Consolas, monospace",
                    // In a review you need to see what was typed: no "->" turned into an arrow.
                    fontLigatures: false,
                    fontSize: 13,
                    lineHeight: LINE_HEIGHT,
                    tabSize: 4,
                    insertSpaces: true,
                    minimap: { enabled: false },
                    scrollBeyondLastLine: false,
                    automaticLayout: true,
                    padding: { top: 12, bottom: 12 },
                }}
            />
        </div>
    );
}
