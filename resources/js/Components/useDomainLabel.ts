import { usePage } from '@inertiajs/react';
import type { SharedProps } from '../types';

/** Turns a domain key ("database") into its screen name ("Banco de dados"); an unknown key shows as it is. */
export default function useDomainLabel(): (domain: string) => string {
    const { domainLabels } = usePage<SharedProps>().props;

    return (domain) => domainLabels[domain] ?? domain;
}
