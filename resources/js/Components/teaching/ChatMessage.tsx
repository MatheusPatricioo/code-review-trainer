import type { ReactNode } from 'react';
import CodeView from '../code/CodeView';

const CODE_FENCE = /```(\w*)\n([\s\S]*?)```/g;

/** `inline code` inside a sentence. */
function withInlineCode(text: string): ReactNode[] {
    return text.split(/(`[^`\n]+`)/g).map((piece, index) =>
        piece.startsWith('`') && piece.endsWith('`') && piece.length > 2 ? (
            <code key={index} className="rounded bg-surface-sunken px-1 py-0.5 font-mono text-[0.92em]">
                {piece.slice(1, -1)}
            </code>
        ) : (
            piece
        ),
    );
}

/**
 * One message of the lesson chat. The model writes code in markdown fences; they become real code blocks, and the rest
 * stays plain text (no HTML from the model is ever rendered).
 */
export default function ChatMessage({ text }: { text: string }) {
    const parts: ReactNode[] = [];
    let lastIndex = 0;

    for (const match of text.matchAll(CODE_FENCE)) {
        const before = text.slice(lastIndex, match.index).trim();
        if (before !== '') {
            parts.push(<p key={`text-${lastIndex}`}>{withInlineCode(before)}</p>);
        }
        parts.push(<CodeView key={`code-${match.index}`} code={match[2].replace(/\n$/, '')} language={match[1] || 'php'} />);
        lastIndex = (match.index ?? 0) + match[0].length;
    }

    const after = text.slice(lastIndex).trim();
    if (after !== '') {
        parts.push(<p key={`text-${lastIndex}`}>{withInlineCode(after)}</p>);
    }

    return (
        <div className="max-w-3xl space-y-2.5 rounded-box rounded-tl-control border border-border bg-surface-subtle px-4 py-3 leading-relaxed whitespace-pre-wrap">{parts}</div>
    );
}
