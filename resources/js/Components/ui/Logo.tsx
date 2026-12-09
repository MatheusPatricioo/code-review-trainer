/** The brand mark: a code bracket around a review check. Its colors follow the theme. */
export default function Logo({ size = 30 }: { size?: number }) {
    return (
        <svg width={size} height={size} viewBox="0 0 32 32" aria-hidden="true">
            <rect x="1" y="1" width="30" height="30" rx="8" className="fill-brand" />
            <g className="stroke-brand-ink" strokeWidth="2.6" fill="none" strokeLinecap="round" strokeLinejoin="round">
                <path d="M11 10l-5 6 5 6M21 10l5 6-5 6" />
                <path d="M13 16.5l2.2 2.2 4-4.6" />
            </g>
        </svg>
    );
}
