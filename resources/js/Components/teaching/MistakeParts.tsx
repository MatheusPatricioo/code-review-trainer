import type { ReactNode } from 'react';
import type { MistakeParts as Parts } from '../../types/teaching';

function Part({ title, tone, children }: { title: string; tone: string; children: ReactNode }) {
    return (
        <section className={`rounded-control border-l-4 bg-surface-subtle px-4 py-3 ${tone}`}>
            <h3 className="mb-1.5 text-sm font-semibold">{title}</h3>
            {children}
        </section>
    );
}

function Bullets({ items }: { items: string[] }) {
    return (
        <ul className="list-disc space-y-1 pl-5">
            {items.map((item) => (
                <li key={item}>{item}</li>
            ))}
        </ul>
    );
}

/** The four parts of a mistake summary (spec, section 7, item 2): what went wrong first, in red. */
export default function MistakeParts({ parts, patterns = false }: { parts: Parts; patterns?: boolean }) {
    return (
        <div className="grid gap-3 md:grid-cols-2">
            <Part title={patterns ? 'Padrões que se repetem' : 'O que você errou'} tone="border-danger">
                <Bullets items={parts.whatWentWrong} />
            </Part>
            <Part title="Por que isso importa" tone="border-highlight">
                <p className="leading-relaxed">{parts.whyItMatters}</p>
            </Part>
            <Part title="O que você precisa saber" tone="border-accent rpg:border-strong">
                <Bullets items={parts.whatToKnow} />
            </Part>
            <Part title="Como reconhecer da próxima vez" tone="border-success">
                <Bullets items={parts.howToRecognize} />
            </Part>
        </div>
    );
}
