import { useEffect, useMemo, useState } from 'react';
import type { Codebase } from '../../types';
import CodeView from '../code/CodeView';
import Alert from '../ui/Alert';
import Tag from '../ui/Tag';

type Folder = { name: string; path: string; folders: Folder[]; files: string[] };

/** Builds the folder tree from the flat list of paths. */
function buildTree(paths: string[]): Folder {
    const root: Folder = { name: '', path: '', folders: [], files: [] };

    paths.forEach((path) => {
        const parts = path.split('/');
        let folder = root;

        parts.slice(0, -1).forEach((part) => {
            const folderPath = folder.path === '' ? part : `${folder.path}/${part}`;
            let child = folder.folders.find((candidate) => candidate.name === part);

            if (!child) {
                child = { name: part, path: folderPath, folders: [], files: [] };
                folder.folders.push(child);
            }

            folder = child;
        });

        folder.files.push(path);
    });

    return root;
}

function FolderView({ folder, selected, open, onSelect }: { folder: Folder; selected: string; open: (path: string) => boolean; onSelect: (path: string) => void }) {
    return (
        <ul className="space-y-0.5 pl-3">
            {folder.folders.map((child) => (
                <li key={child.path}>
                    <details open={open(child.path)}>
                        <summary className="cursor-pointer text-fg-muted select-none hover:text-fg">{child.name}/</summary>
                        <FolderView folder={child} selected={selected} open={open} onSelect={onSelect} />
                    </details>
                </li>
            ))}
            {folder.files.map((path) => (
                <li key={path}>
                    <button
                        type="button"
                        onClick={() => onSelect(path)}
                        className={`w-full truncate rounded px-1.5 text-left hover:bg-surface-subtle ${path === selected ? 'bg-surface-subtle font-semibold text-accent' : ''}`}
                    >
                        {path.split('/').pop()}
                    </button>
                </li>
            ))}
        </ul>
    );
}

/**
 * The training codebase as in the repository (spec 5.5): every file, opened one at a time, starting with the
 * conventions. The modules of the pull request start open.
 */
export default function CodebaseBrowser({ codebase }: { codebase: Codebase }) {
    const tree = useMemo(() => buildTree(codebase.paths), [codebase.paths]);
    const [selected, setSelected] = useState('ARCHITECTURE.md');
    const [content, setContent] = useState<string | null>(null);
    const [failed, setFailed] = useState(false);
    const moduleFolders = codebase.modules.map((module) => `app/Modules/${module}`);
    const startsOpen = (path: string) => ['app', 'app/Modules'].includes(path) || moduleFolders.some((folder) => folder === path || folder.startsWith(`${path}/`));

    useEffect(() => {
        const controller = new AbortController();
        setContent(null);
        setFailed(false);

        fetch(`${codebase.fileUrl}?${new URLSearchParams({ path: selected })}`, { headers: { Accept: 'application/json' }, signal: controller.signal })
            .then((response) => (response.ok ? response.json() : Promise.reject(new Error(String(response.status)))))
            .then((file: { content: string }) => setContent(file.content))
            .catch((error: Error) => error.name !== 'AbortError' && setFailed(true));

        return () => controller.abort();
    }, [codebase.fileUrl, selected]);

    return (
        <div className="space-y-4">
            <p className="text-fg-muted">
                Este PR muda o projeto de treino, nos módulos{' '}
                {codebase.modules.map((module) => (
                    <Tag key={module}>{module}</Tag>
                ))}
                . Abra qualquer arquivo, como faria no repositório. O que está aqui é o projeto <strong className="text-fg">antes</strong> do PR.
            </p>
            <div className="flex flex-wrap items-start gap-5">
                <nav aria-label="Arquivos do projeto" className="w-full rounded-box border border-border bg-surface p-3 font-mono text-[13px] leading-6 lg:w-72 lg:flex-none">
                    <FolderView folder={tree} selected={selected} open={startsOpen} onSelect={setSelected} />
                </nav>
                <div className="min-w-0 flex-[999_1_560px] space-y-2">
                    <p className="font-mono text-sm font-semibold">{selected}</p>
                    {failed && <Alert tone="danger">Não deu para abrir este arquivo.</Alert>}
                    {!failed && content === null && <p className="text-fg-muted">Abrindo...</p>}
                    {content !== null && <CodeView code={content} language={selected.endsWith('.php') ? 'php' : 'text'} />}
                </div>
            </div>
        </div>
    );
}
