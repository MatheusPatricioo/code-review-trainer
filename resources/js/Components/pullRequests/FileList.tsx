import { fileAnchor } from '../diff/diffStats';

type FileListProps = {
    paths: string[];
    /** How many draft comments each file has. */
    commentCounts: Record<string, number>;
};

function fileName(path: string): string {
    return path.split('/').at(-1) ?? path;
}

/** The changed files beside the diff, each one a jump to its section. */
export default function FileList({ paths, commentCounts }: FileListProps) {
    return (
        <nav aria-label="Arquivos alterados" className="sticky top-4 rounded-xl border border-frame bg-surface p-2 text-[13px] shadow-card">
            <p className="px-2 py-1.5 text-[11px] font-semibold tracking-wider text-fg-muted uppercase rpg:font-display rpg:text-accent">Arquivos</p>
            {paths.map((path) => (
                <a
                    key={path}
                    href={`#${fileAnchor(path)}`}
                    title={path}
                    className="flex items-center justify-between gap-2 rounded-lg px-2 py-2 text-fg hover:bg-surface-subtle"
                >
                    <span className="truncate font-mono text-xs">{fileName(path)}</span>
                    {(commentCounts[path] ?? 0) > 0 && <span className="font-semibold text-accent">{commentCounts[path]}</span>}
                </a>
            ))}
        </nav>
    );
}
