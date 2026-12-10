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
        <nav aria-label="Arquivos alterados" className="sticky top-4 text-[13px]">
            <p className="mb-3 text-xs font-semibold tracking-wider text-fg-subtle uppercase rpg:font-display rpg:text-[10px] rpg:font-normal rpg:text-accent">Arquivos</p>
            {paths.map((path) => (
                <a
                    key={path}
                    href={`#${fileAnchor(path)}`}
                    title={path}
                    className="flex items-center justify-between gap-2 border-l-2 border-transparent px-3 py-2 text-fg-muted transition-colors hover:border-border hover:bg-surface hover:text-fg"
                >
                    <span className="truncate font-mono text-xs">{fileName(path)}</span>
                    {(commentCounts[path] ?? 0) > 0 && (
                        <span className="font-mono text-xs text-accent" aria-label={`${commentCounts[path]} comentários`}>
                            {commentCounts[path]}
                        </span>
                    )}
                </a>
            ))}
        </nav>
    );
}
