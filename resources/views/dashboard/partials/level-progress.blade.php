@php
    $settings = $progress->settings;
    $decimal = fn (?float $value): string => $value === null ? '—' : number_format($value, 1, ',', '.');
    $percent = fn (?float $value): string => $value === null ? '—' : number_format($value * 100, 0).'%';
@endphp

<div class="card">
    <h2>Nível</h2>
    <p>
        Nível atual: {{ $settings->currentLevel()->value }} ·
        modo {{ $settings->isRecommended() ? 'recomendado' : 'manual' }} ·
        dificuldade {{ $settings->difficulty }} de {{ config('training.difficulty.max') }}
        @if ($settings->focus_domains !== []) · foco em {{ implode(', ', $settings->focus_domains) }} @endif
        · <a href="{{ route('settings.edit') }}">mudar</a>
    </p>

    @if ($settings->demotion_watch_reason)
        <p class="alert error">Atenção: {{ $settings->demotion_watch_reason->label() }}. A dificuldade foi reduzida; se continuar assim, o nível desce.</p>
    @endif

    <h3>Critérios de promoção ({{ min($progress->promotion->reviewCount, $progress->promotion->window) }} de {{ $progress->promotion->window }} PRs do nível)</h3>
    @foreach ($progress->promotion->criteria as $criterion)
        @php
            $isRate = $criterion->criterion->value === 'false_positives';
        @endphp
        <div>
            {{ $criterion->met ? '✓' : '✗' }} {{ $criterion->criterion->label() }}: {{ $isRate ? $percent($criterion->value) : $decimal($criterion->value) }} ({{ $isRate ? 'máximo '.$percent($criterion->target) : 'meta '.$decimal($criterion->target) }})
            <br>
            <progress max="1" value="{{ $criterion->value === null ? 0 : ($isRate ? ($criterion->value <= $criterion->target ? 1 : $criterion->target / max($criterion->value, 0.0001)) : min(1, $criterion->value / $criterion->target)) }}" style="width: 260px"></progress>
        </div>
    @endforeach
    <div>{{ '✗' }} Passar na prova de nível (total ≥ {{ $decimal(config('training.exam.min_total')) }} e parte adaptativa ≥ {{ $decimal(config('training.exam.min_adaptive')) }})</div>

    <p>
        @if ($progress->exam->availability->value === 'locked')
            A prova está travada até o reforço. <a href="{{ route('level-exams.index') }}">Ver</a>
        @else
            <form method="post" action="{{ route('level-exams.store') }}" style="display: inline">
                @csrf
                <button class="button" type="submit">{{ $progress->exam->availability->isUnlocked() ? 'Fazer a prova' : 'Fazer a prova antecipada' }}</button>
            </form>
            @unless ($progress->exam->availability->isUnlocked())
                <span class="muted">faltam {{ $progress->exam->reviewsMissing }} reviews para a prova liberar</span>
            @endunless
        @endif
    </p>

    @if ($progress->changes !== [])
        <h3>Mudanças de nível</h3>
        <ul>
            @foreach ($progress->changes as $change)
                <li>
                    {{ $change->created_at->format('d/m/Y') }}:
                    <a href="{{ route('level-changes.show', $change) }}">{{ $change->from_level->value }} → {{ $change->to_level->value }}</a>
                    ({{ $change->reason->value === 'promotion' ? 'promoção' : ($change->reason->value === 'demotion' ? 'rebaixamento' : 'nivelamento') }})
                </li>
            @endforeach
        </ul>
    @endif
</div>
