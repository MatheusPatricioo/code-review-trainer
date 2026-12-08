@extends('layouts.app')

@section('title', 'Dashboard')

@push('head')
    <style>
        .numbers { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; }
        .number strong { display: block; font-size: 24px; }
        .filters { display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end; }
        .filters div { min-width: 140px; }
        table.data { border-collapse: collapse; width: 100%; }
        table.data th, table.data td { border-bottom: 1px solid #d0d7de; padding: 6px 8px; text-align: left; }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
@endpush

@section('content')
    <h1>Dashboard de evolução</h1>

    @if ($dashboard->needsPromptAdjustment())
        <div class="alert error">
            A auditoria concorda com a avaliação em só {{ round($dashboard->evaluationAgreement->overall->rate * 100) }}% dos casos
            (limite: {{ round($dashboard->minAgreement * 100) }}%): os prompts de avaliação precisam de ajuste.
            <a href="{{ route('audits.index') }}">Ver as divergências</a>
        </div>
    @endif

    <div class="card">
        <form method="post" action="{{ route('pull-requests.store') }}" data-loading style="display: inline">
            @csrf
            <button class="button" type="submit">Novo PR</button>
            <span class="loading muted">Preparando...</span>
        </form>
        <a class="button secondary" href="{{ route('mistakes.index') }}">Meus erros</a>
        <a class="button secondary" href="{{ route('profile.show') }}">Perfil de habilidades</a>
    </div>

    <div class="card">
        <h2 style="margin-top: 0">Experiência</h2>
        <p>@include('profile.partials.title', ['title' => $title])</p>
        @include('profile.partials.xp-bar', ['xpBar' => $xpBar, 'title' => $title])
        @if ($xpHistory !== [])
            <div style="position: relative; height: 200px; margin-top: 12px"><canvas id="xp-chart"></canvas></div>
            <script>
                (() => {
                    const xpHistory = @json($xpHistory);
                    new Chart(document.getElementById('xp-chart'), {
                        type: 'line',
                        data: { labels: xpHistory.map((point) => point.label), datasets: [{ label: 'XP no nível', data: xpHistory.map((point) => point.balance), borderColor: @json($title->colors['bar']), tension: 0.2 }] },
                        options: { maintainAspectRatio: false, scales: { y: { beginAtZero: true, suggestedMax: @json($xpBar->size) } } },
                    });
                })();
            </script>
        @else
            <p class="muted">O gráfico de XP aparece depois do primeiro review avaliado neste nível.</p>
        @endif
    </div>

    @include('dashboard.partials.level-progress', ['progress' => $levelProgress])

    <form method="get" action="{{ route('dashboard') }}" class="card filters">
        <div>
            <label for="track">Trilha</label>
            <select name="track" id="track">
                @foreach ($tracks as $track)
                    <option value="{{ $track->value }}" @selected($dashboard->filter->track === $track)>{{ $track->value }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="level">Nível</label>
            <select name="level" id="level">
                <option value="">Todos</option>
                @foreach ($levels as $level)
                    <option value="{{ $level->value }}" @selected($dashboard->filter->level === $level)>{{ $level->value }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="domain">Domínio</label>
            <select name="domain" id="domain">
                <option value="">Todos</option>
                @foreach ($domains as $domain)
                    <option value="{{ $domain }}" @selected($dashboard->filter->domain === $domain)>{{ $domain }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="period">Período</label>
            <select name="period" id="period">
                <option value="">Tudo</option>
                @foreach ($periods as $days)
                    <option value="{{ $days }}" @selected($dashboard->filter->periodInDays === $days)>Últimos {{ $days }} dias</option>
                @endforeach
            </select>
        </div>
        <div><button class="button" type="submit">Filtrar</button></div>
    </form>

    <div class="card numbers">
        <div class="number"><span class="muted">PRs revisados</span><strong>{{ $dashboard->totals->reviewCount }}</strong></div>
        <div class="number"><span class="muted">Sequência de dias</span><strong>{{ $dashboard->streakDays }}</strong></div>
        <div class="number">
            <span class="muted">Tempo médio por review</span>
            <strong>{{ $dashboard->totals->averageTimeSeconds === null ? '—' : intdiv($dashboard->totals->averageTimeSeconds, 60).' min '.($dashboard->totals->averageTimeSeconds % 60).' s' }}</strong>
        </div>
        <div class="number">
            <span class="muted">Acerto de veredito</span>
            <strong>{{ $dashboard->judgementAccuracy->verdictAccuracy === null ? '—' : round($dashboard->judgementAccuracy->verdictAccuracy * 100).'%' }}</strong>
        </div>
        <div class="number">
            <span class="muted">Confiabilidade da avaliação</span>
            <strong>{{ $dashboard->evaluationAgreement->overall->rate === null ? '—' : round($dashboard->evaluationAgreement->overall->rate * 100).'%' }}</strong>
        </div>
        <div class="number">
            <span class="muted">Acerto de gravidade</span>
            <strong>{{ $dashboard->judgementAccuracy->severityAccuracy === null ? '—' : round($dashboard->judgementAccuracy->severityAccuracy * 100).'%' }}</strong>
        </div>
    </div>

    @if ($dashboard->timeline === [])
        <div class="card"><p class="muted">Nenhum review avaliado com estes filtros.</p></div>
    @else
        <div class="card">
            <h2>Nota ao longo do tempo</h2>
            <canvas id="score-chart" height="100"></canvas>
        </div>

        <div class="card">
            <h2>Velocidade vs precisão</h2>
            <p class="muted">Abaixo de 1,0 no tempo: mais rápido que a referência.</p>
            <canvas id="speed-chart" height="100"></canvas>
        </div>

        <div class="card">
            <h2>Detecção vs falsos positivos</h2>
            <canvas id="detection-chart" height="100"></canvas>
        </div>

        <div class="card">
            <h2>Desempenho por domínio</h2>
            <canvas id="domain-chart" height="100"></canvas>
        </div>
    @endif

    <div class="card">
        <h2>Tópicos mais fracos</h2>
        @if ($dashboard->weakTopics === [])
            <p class="muted">Ainda não há tópicos com reviews suficientes.</p>
        @else
            <table class="data">
                <tr><th>Domínio</th><th>Tópico</th><th>Nota média</th><th>Acertos / erros</th><th></th></tr>
                @foreach ($dashboard->weakTopics as $weakTopic)
                    <tr>
                        <td>{{ $weakTopic->domain }}</td>
                        <td>{{ $weakTopic->topic }}</td>
                        <td>{{ number_format($weakTopic->averageScore, 1, ',', '') }}</td>
                        <td>{{ $weakTopic->correctCount }} / {{ $weakTopic->wrongCount }}</td>
                        <td>
                            <form method="post" action="{{ route('pull-requests.store') }}" data-loading>
                                @csrf
                                <input type="hidden" name="domain" value="{{ $weakTopic->domain }}">
                                <input type="hidden" name="topic" value="{{ $weakTopic->topic }}">
                                <button class="button secondary" type="submit">Treinar este tópico</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>

    @if ($dashboard->filter->includesReading() && $dashboard->readingStatistics->averageDurationSeconds !== null)
        <div class="card">
            <h2>Leitura</h2>
            <p>Tempo médio por exercício: {{ $dashboard->readingStatistics->averageDurationSeconds }} s</p>
            <table class="data">
                <tr><th>Tipo de exercício</th><th>Acerto</th></tr>
                @foreach ($dashboard->readingStatistics->accuracyByType as $type => $accuracy)
                    <tr><td>{{ $type }}</td><td>{{ round($accuracy * 100) }}%</td></tr>
                @endforeach
            </table>
            <table class="data">
                <tr><th>Construção</th><th>Acerto</th></tr>
                @foreach ($dashboard->readingStatistics->accuracyByConstruct as $construct => $accuracy)
                    <tr><td>{{ $construct }}</td><td>{{ round($accuracy * 100) }}%</td></tr>
                @endforeach
            </table>
        </div>
    @endif

    @if ($dashboard->timeline !== [])
        <script>
            const charts = @json($charts);
            const timeline = charts.timeline;
            const twoAxes = (leftTitle, rightTitle) => ({
                responsive: true,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    y: { type: 'linear', position: 'left', title: { display: true, text: leftTitle } },
                    y1: { type: 'linear', position: 'right', title: { display: true, text: rightTitle }, grid: { drawOnChartArea: false } },
                },
            });

            new Chart(document.getElementById('score-chart'), {
                type: 'line',
                data: {
                    labels: timeline.labels,
                    datasets: [
                        { label: 'Nota', data: timeline.scores },
                        { label: 'Média móvel', data: timeline.movingAverages, borderDash: [6, 4] },
                    ],
                },
                options: { responsive: true, scales: { y: { min: 0, max: 10 } } },
            });

            new Chart(document.getElementById('speed-chart'), {
                type: 'line',
                data: {
                    labels: timeline.labels,
                    datasets: [
                        { label: 'Nota', data: timeline.scores, yAxisID: 'y' },
                        { label: 'Tempo ÷ referência', data: timeline.speedRatios, yAxisID: 'y1' },
                    ],
                },
                options: twoAxes('Nota', 'Tempo ÷ referência'),
            });

            new Chart(document.getElementById('detection-chart'), {
                data: {
                    labels: timeline.labels,
                    datasets: [
                        { type: 'line', label: 'Detecção (%)', data: timeline.detectionRates, yAxisID: 'y', spanGaps: true },
                        { type: 'bar', label: 'Falsos positivos', data: timeline.falsePositives, yAxisID: 'y1' },
                    ],
                },
                options: twoAxes('Detecção (%)', 'Falsos positivos'),
            });

            new Chart(document.getElementById('domain-chart'), {
                type: 'bar',
                data: {
                    labels: charts.domains.labels,
                    datasets: [{ label: 'Nota média', data: charts.domains.averageScores }],
                },
                options: { responsive: true, scales: { y: { min: 0, max: 10 } } },
            });
        </script>
    @endif
@endsection
