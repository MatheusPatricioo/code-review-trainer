function initialsOf(name: string): string {
    const words = name.trim().split(/\s+/).filter(Boolean);
    const first = words[0]?.[0] ?? '?';
    const last = words.length > 1 ? (words.at(-1)?.[0] ?? '') : '';

    return `${first}${last}`.toUpperCase();
}

/** My photo, or my initials when there is none. */
export default function Avatar({ name, url, size = 36 }: { name: string; url: string | null; size?: number }) {
    const style = { width: size, height: size };

    if (url !== null) {
        return <img src={url} alt="" style={style} className="shrink-0 rounded-full object-cover ring-2 ring-header-track" />;
    }

    return (
        <span style={style} aria-hidden="true" className="grid shrink-0 place-items-center rounded-full bg-header-track font-display text-sm font-semibold text-header-fg">
            {initialsOf(name)}
        </span>
    );
}
