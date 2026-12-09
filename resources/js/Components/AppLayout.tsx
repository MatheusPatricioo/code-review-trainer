import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import type { SharedProps } from '../types';
import Alert from './ui/Alert';

type AppLayoutProps = {
    title: string;
    children: ReactNode;
};

export default function AppLayout({ title, children }: AppLayoutProps) {
    const { appName, navigation, flash } = usePage<SharedProps>().props;

    return (
        <>
            <Head title={title} />
            <header className="bg-header text-white">
                <nav className="mx-auto flex max-w-7xl flex-wrap items-center gap-x-5 gap-y-2 px-6 py-3">
                    {/* Plain links: most screens are still Blade, and an Inertia visit can only open Inertia pages. */}
                    <a href="/" className="mr-2 text-base font-semibold">
                        {appName}
                    </a>
                    {navigation.map((link) => (
                        <a key={link.url} href={link.url} className="text-white/80 hover:text-white">
                            {link.label}
                        </a>
                    ))}
                </nav>
            </header>

            <main className="mx-auto max-w-7xl space-y-4 px-6 py-6">
                {flash.status && <Alert>{flash.status}</Alert>}
                {flash.error && <Alert tone="danger">{flash.error}</Alert>}
                {children}
            </main>
        </>
    );
}
