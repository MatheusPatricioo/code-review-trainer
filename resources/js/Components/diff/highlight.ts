import refractor from 'refractor/core';
import php from 'refractor/lang/php';
import { tokenize, type HunkData, type HunkTokens } from 'react-diff-view';

refractor.register(php);

/** Syntax highlighting tokens for a diff, or nothing for a language without a registered grammar. */
export function highlightHunks(hunks: HunkData[], language: string): HunkTokens | null {
    if (!refractor.registered(language)) {
        return null;
    }

    try {
        return tokenize(hunks, { highlight: true, refractor, language });
    } catch {
        // A grammar that fails on odd code only costs the colors, never the diff.
        return null;
    }
}
