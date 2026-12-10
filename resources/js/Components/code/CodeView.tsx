import { useMemo } from 'react';
import { highlightLines } from './highlightLines';

type CodeViewProps = {
    code: string;
    language?: string;
    /** Lines (from 1) the question points at. */
    highlightedLines?: number[];
};

/** Read-only code with line numbers and syntax colors, like a file on GitHub. */
export default function CodeView({ code, language = 'php', highlightedLines = [] }: CodeViewProps) {
    const lines = useMemo(() => highlightLines(code, language), [code, language]);

    return (
        <div className="overflow-x-auto rounded-box border border-border bg-surface font-mono text-[13px] leading-6">
            <table className="w-full border-collapse">
                <tbody>
                    {lines.map((tokens, index) => {
                        const lineNumber = index + 1;
                        const highlighted = highlightedLines.includes(lineNumber);

                        return (
                            <tr key={lineNumber} className={highlighted ? 'bg-attention-subtle' : undefined}>
                                <td
                                    className={`w-px border-r border-border px-3 text-right text-fg-subtle select-none ${highlighted ? 'shadow-[inset_3px_0_0_var(--color-highlight)]' : ''}`}
                                >
                                    {lineNumber}
                                </td>
                                <td className="px-4 whitespace-pre">
                                    {tokens.length === 0
                                        ? ' '
                                        : tokens.map((token, tokenIndex) => (
                                              <span key={tokenIndex} className={token.className === '' ? undefined : token.className}>
                                                  {token.text}
                                              </span>
                                          ))}
                                </td>
                            </tr>
                        );
                    })}
                </tbody>
            </table>
        </div>
    );
}
