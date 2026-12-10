import { router } from '@inertiajs/react';
import type { DashboardFilter, DashboardProps } from '../../types/dashboard';
import Select from '../ui/Select';
import useDomainLabel from '../useDomainLabel';

type DashboardFiltersProps = {
    filter: DashboardFilter;
    options: DashboardProps['filterOptions'];
    url: string;
};

/** Track, level, domain and period. Each change reloads the dashboard with the new query. */
export default function DashboardFilters({ filter, options, url }: DashboardFiltersProps) {
    const domainLabel = useDomainLabel();

    const apply = (changes: Partial<Record<keyof DashboardFilter, string>>) => {
        const query = Object.fromEntries(
            Object.entries({
                track: filter.track,
                level: filter.level ?? '',
                domain: filter.domain ?? '',
                period: filter.period === null ? '' : String(filter.period),
                ...changes,
            }).filter(([, value]) => value !== ''),
        );
        router.get(url, query, { preserveScroll: true });
    };

    return (
        <div className="flex flex-wrap items-end gap-3 rounded-box box-frame bg-surface p-4">
            {/* A new track has other levels and domains: those filters start over. */}
            <Select label="Trilha" id="track" value={filter.track} onChange={(event) => apply({ track: event.target.value, level: '', domain: '' })}>
                {options.tracks.map((track) => (
                    <option key={track.value} value={track.value}>
                        {track.label}
                    </option>
                ))}
            </Select>
            <Select label="Nível" id="level" value={filter.level ?? ''} onChange={(event) => apply({ level: event.target.value })}>
                <option value="">Todos</option>
                {options.levels.map((level) => (
                    <option key={level.value} value={level.value}>
                        {level.label}
                    </option>
                ))}
            </Select>
            <Select label="Domínio" id="domain" value={filter.domain ?? ''} onChange={(event) => apply({ domain: event.target.value })}>
                <option value="">Todos</option>
                {options.domains.map((domain) => (
                    <option key={domain} value={domain}>
                        {domainLabel(domain)}
                    </option>
                ))}
            </Select>
            <Select label="Período" id="period" value={filter.period ?? ''} onChange={(event) => apply({ period: event.target.value })}>
                <option value="">Tudo</option>
                {options.periods.map((days) => (
                    <option key={days} value={days}>
                        Últimos {days} dias
                    </option>
                ))}
            </Select>
        </div>
    );
}
