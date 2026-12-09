import refractor from 'refractor/core';
import php from 'refractor/lang/php';
import type { RefractorNode } from 'refractor/core';

refractor.register(php);

/** A piece of a highlighted line: its text and the token classes around it. */
export type CodeToken = { text: string; className: string };

function flatten(nodes: RefractorNode[], classNames: string[], tokens: CodeToken[]): void {
    nodes.forEach((node) => {
        if (node.type === 'text') {
            tokens.push({ text: node.value, className: classNames.join(' ') });

            return;
        }

        flatten(node.children, [...classNames, ...(node.properties.className ?? [])], tokens);
    });
}

/**
 * Highlights the whole code at once (so a string or a comment over several lines keeps its color) and splits the tokens
 * per line. A language without a grammar, or a grammar that fails, gives plain lines.
 */
export function highlightLines(code: string, language: string): CodeToken[][] {
    const plain = (): CodeToken[][] => code.split('\n').map((line) => [{ text: line, className: '' }]);

    if (!refractor.registered(language)) {
        return plain();
    }

    try {
        const tokens: CodeToken[] = [];
        flatten(refractor.highlight(code, language), [], tokens);
        const lines: CodeToken[][] = [[]];
        tokens.forEach((token) => {
            token.text.split('\n').forEach((piece, index) => {
                if (index > 0) {
                    lines.push([]);
                }
                if (piece !== '') {
                    lines[lines.length - 1].push({ text: piece, className: token.className });
                }
            });
        });

        return lines;
    } catch {
        return plain();
    }
}
