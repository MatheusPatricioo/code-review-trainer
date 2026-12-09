@extends('layouts.app')

@section('title', 'Perfil')

@push('head')
    <style>
        .profile-header { display: flex; gap: 16px; align-items: center; flex-wrap: wrap; }
        .avatar { width: 72px; height: 72px; border-radius: 50%; object-fit: cover; background: var(--color-surface-sunken); display: flex; align-items: center; justify-content: center; font-size: 28px; font-weight: 700; color: var(--color-fg-muted); }
        .profile-header h1 { margin: 0; font-size: 24px; }
        .radar-grid { display: grid; grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); gap: 16px; align-items: start; }
        @media (max-width: 760px) { .radar-grid { grid-template-columns: 1fr; } }
        .radar-box { position: relative; width: 100%; max-width: 520px; margin: 0 auto; aspect-ratio: 1 / 1; }
        .highlights div { margin-bottom: 8px; }
        .layers { display: flex; flex-wrap: wrap; gap: 8px; align-items: flex-end; }
        .layers input[type=date] { font: inherit; padding: 5px 8px; border: 1px solid var(--color-border); border-radius: 6px; }
        .area-buttons { display: flex; flex-wrap: wrap; gap: 6px; margin: 8px 0; }
        .area-buttons button { font: inherit; font-size: 13px; padding: 4px 10px; border-radius: 999px; border: 1px solid var(--color-border); background: transparent; color: inherit; cursor: pointer; }
        .area-buttons button.active { border-color: var(--color-primary); color: var(--color-primary); font-weight: 600; }
        .area-panel[hidden] { display: none; }
        .counters { width: 100%; border-collapse: collapse; font-size: 14px; }
        .counters th, .counters td { border-bottom: 1px solid var(--color-border); padding: 6px 8px; text-align: left; }
        .table-scroll { overflow-x: auto; }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
@endpush

@section('content')
    @php
        $profile = $page->profile;
        $percent = fn (?float $rate): string => $rate === null ? '—' : round($rate * 100).'%';
    @endphp

    <div class="card profile-header" style="border-left: 4px solid {{ $title->colors['primary'] }}">
        @if ($profile->avatar_path !== null)
            <img class="avatar" src="{{ route('profile.avatar') }}" alt="Avatar de {{ $profile->display_name }}">
        @else
            <div class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($profile->display_name, 0, 1)) }}</div>
        @endif
        <div>
            <h1>{{ $profile->display_name }}</h1>
            @include('profile.partials.title', ['title' => $title])
            <div style="margin-top: 8px; min-width: 240px">@include('profile.partials.xp-bar', ['xpBar' => $xpBar, 'title' => $title])</div>
        </div>
        <div style="margin-left: auto; display: flex; gap: 8px; flex-wrap: wrap">
            @include('profile.partials.theme-toggle', ['theme' => $profile->theme])
            <a class="button secondary" href="{{ route('profile.edit') }}">Editar perfil</a>
        </div>
    </div>

    <div class="radar-grid">
        <div class="card">
            <h2>Perfil de habilidades</h2>
            <form method="get" action="{{ route('profile.show') }}" class="layers">
                <div>
                    <label for="layer">Comparar com</label>
                    <select name="layer" id="layer">
                        <option value="">Nada</option>
                        <option value="placement" @selected($layer === 'placement') @disabled(! $page->hasPlacement)>Nivelamento</option>
                        <option value="month" @selected($layer === 'month')>Um mês atrás</option>
                        <option value="date" @selected($layer === 'date')>Uma data</option>
                    </select>
                </div>
                <div>
                    <label for="date">Data</label>
                    <input type="date" name="date" id="date" value="{{ $date }}">
                </div>
                <button class="button secondary" type="submit">Mostrar</button>
            </form>
            @if ($layer !== null && $page->overlay === null)
                <p class="muted">Ainda não há um retrato do perfil para essa camada.</p>
            @endif

            <div class="radar-box"><canvas id="skill-radar" aria-label="Gráfico de radar das 8 áreas de habilidade"></canvas></div>
            <p class="muted">Clique numa ponta (ou num botão abaixo) para ver os tópicos e os erros da área.</p>
        </div>

        <div class="card highlights">
            <h2>Destaques</h2>
            @if ($page->current->hasAnyValue())
                <div><strong>Mais forte:</strong> {{ $page->current->strongest()?->label() }} ({{ $page->current->valueOf($page->current->strongest()) }})</div>
                <div><strong>Mais fraca:</strong> {{ $page->current->weakest()?->label() }} ({{ $page->current->valueOf($page->current->weakest()) }})</div>
                <div>
                    <strong>Mais melhorou:</strong>
                    @if ($page->mostImproved !== null)
                        {{ $page->mostImproved['area']->label() }} (+{{ $page->mostImproved['gain'] }})
                    @else
                        <span class="muted">ainda sem comparação</span>
                    @endif
                </div>
            @else
                <p class="muted">Faça reviews ou exercícios de leitura para o radar ganhar forma.</p>
            @endif
        </div>
    </div>

    <div class="card" id="areas">
        <h2>Áreas</h2>
        <div class="area-buttons" role="tablist">
            @foreach ($page->areas as $details)
                <button type="button" data-area="{{ $details->area->value }}" role="tab">{{ $details->area->label() }} · {{ $details->value ?? '—' }}</button>
            @endforeach
        </div>

        @foreach ($page->areas as $details)
            <div class="area-panel" id="area-{{ $details->area->value }}" hidden>
                <h3>{{ $details->area->label() }}: {{ $details->value ?? 'sem dados' }}</h3>

                @if ($details->trainedTopics !== [])
                    <p><strong>Tópicos que já revisei</strong> (do mais fraco ao mais forte)</p>
                    <ul>
                        @foreach ($details->trainedTopics as $standing)
                            <li>{{ $standing->topic }}: nota média {{ number_format($standing->averageScore, 1, ',', '') }} ({{ $standing->correctCount }} certos, {{ $standing->wrongCount }} errados)</li>
                        @endforeach
                    </ul>
                @endif
                @if ($details->untrainedTopics !== [])
                    <p><strong>Tópicos ainda não revisados</strong></p>
                    <p class="muted">{{ implode(', ', $details->untrainedTopics) }}</p>
                @endif

                <p><strong>Erros mais comuns</strong></p>
                @if ($details->commonMistakes === [])
                    <p class="muted">Nenhum erro registrado nesta área.</p>
                @else
                    <ul>
                        @foreach ($details->commonMistakes as $mistake)
                            <li>@if ($mistake['topic'] !== null)<strong>{{ $mistake['topic'] }}:</strong> @endif{{ $mistake['mistake'] }}</li>
                        @endforeach
                    </ul>
                @endif

                @if ($details->canTrain())
                    <form method="post" action="{{ route('profile.areas.train', $details->area) }}">
                        @csrf
                        <button class="button" type="submit">Treinar só esta área (modo foco)</button>
                    </form>
                @else
                    <p class="muted">Esta área chega com a trilha Dev IA.</p>
                @endif
            </div>
        @endforeach
    </div>

    <div class="card">
        <h2>O que já fiz</h2>
        <div class="table-scroll">
            <table class="counters">
                <thead>
                    <tr>
                        <th>Nível</th>
                        <th>Reviews</th>
                        <th>Aprovados</th>
                        <th>Taxa de aprovação</th>
                        <th>Provas (aprovadas)</th>
                        <th>Exercícios resolvidos</th>
                        <th>Tópicos dominados</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($page->activities as $activity)
                        <tr>
                            <td>{{ $activity->level->value }}</td>
                            <td>{{ $activity->reviews }}</td>
                            <td>{{ $activity->passedReviews }}</td>
                            <td>{{ $percent($activity->approvalRate()) }}</td>
                            <td>{{ $activity->levelExams }} ({{ $activity->passedLevelExams }})</td>
                            <td>{{ $activity->solvedExercises }}</td>
                            <td>{{ $activity->masteredTopics }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="muted">Trilha principal. Os contadores são só estatística: nenhum deles é pré-requisito para nada.</p>
    </div>

    <script>
        (() => {
            const areas = @json(array_map(fn ($details) => $details->area->value, $page->areas));
            const labels = @json(array_map(fn ($details) => $details->area->label(), $page->areas));
            const current = @json(array_values(array_map(fn ($value) => $value ?? 0, $page->current->values)));
            const overlay = @json($page->overlay === null ? null : array_values(array_map(fn ($value) => $value ?? 0, $page->overlay->values)));
            const overlayLabel = @json($page->overlayLabel);
            const themeColor = @json($title->colors['primary']);
            // The canvas does not read CSS variables: take the theme colors from <html>.
            const themeToken = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
            const textColor = themeToken('--color-fg');
            const gridColor = themeToken('--color-border');
            const overlayColor = themeToken('--color-chart-2');

            const datasets = [{
                label: 'Agora', data: current, fill: true,
                backgroundColor: themeColor + '40', borderColor: themeColor, pointBackgroundColor: themeColor, pointRadius: 5,
            }];
            if (overlay !== null) {
                datasets.push({
                    label: overlayLabel, data: overlay, fill: true,
                    backgroundColor: overlayColor + '20', borderColor: overlayColor, borderDash: [6, 4], pointBackgroundColor: overlayColor,
                });
            }

            const showArea = (area) => {
                document.querySelectorAll('.area-panel').forEach((panel) => panel.hidden = panel.id !== 'area-' + area);
                document.querySelectorAll('.area-buttons button').forEach((button) => button.classList.toggle('active', button.dataset.area === area));
            };
            document.querySelectorAll('.area-buttons button').forEach((button) => button.addEventListener('click', () => showArea(button.dataset.area)));

            new Chart(document.getElementById('skill-radar'), {
                type: 'radar',
                data: { labels, datasets },
                options: {
                    maintainAspectRatio: false,
                    scales: { r: { min: 0, max: 100, ticks: { stepSize: 25, backdropColor: 'transparent', color: textColor }, grid: { color: gridColor }, angleLines: { color: gridColor }, pointLabels: { color: textColor, font: { size: 12 } } } },
                    plugins: { legend: { labels: { color: textColor } } },
                    onClick: (event, elements) => {
                        if (elements.length > 0) {
                            showArea(areas[elements[0].index]);
                            document.getElementById('areas').scrollIntoView({ behavior: 'smooth' });
                        }
                    },
                },
            });
        })();
    </script>
@endsection
