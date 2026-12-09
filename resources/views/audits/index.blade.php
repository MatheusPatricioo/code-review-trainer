@extends('layouts.app')

@section('title', 'Auditoria')

@push('head')
    <style>
        table.data { border-collapse: collapse; width: 100%; margin: 8px 0; }
        table.data th, table.data td { border-bottom: 1px solid var(--color-border); padding: 6px 8px; text-align: left; vertical-align: top; }
    </style>
@endpush

@section('content')
    @php
        $divergenceLabels = [
            'decision' => 'Decisão',
            'score' => 'Nota',
            'issues_found' => 'Problemas achados',
            'false_positives' => 'Falsos positivos (índice do comentário)',
            'verdict' => 'Veredito correto?',
            'issue_not_confirmed' => 'Problema do gabarito não confirmado',
            'unlisted_problem' => 'Problema fora do gabarito',
        ];
        $show = fn ($value) => is_array($value) || is_bool($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) ($value ?? '—');
    @endphp

    <h1>Auditoria da avaliação</h1>

    @if ($overview->needsPromptAdjustment())
        <div class="alert error">A concordância está abaixo de {{ round($overview->minAgreement * 100) }}%: os prompts de avaliação precisam de ajuste.</div>
    @endif

    <div class="card">
        <h2>Avaliação dos reviews</h2>
        <p class="muted">Concorda quando a decisão (aprovado ou reprovado) é a mesma e a nota difere em até {{ config('audit.score_tolerance') }} ponto. Inclui as notas humanas.</p>
        @include('audits.partials.agreement', ['report' => $overview->reviewAgreement])
    </div>

    <div class="card">
        <h2>Gabaritos</h2>
        @include('audits.partials.agreement', ['report' => $overview->answerKeyAgreement])
    </div>

    <div class="card">
        <h2>Divergências</h2>
        @forelse ($overview->disagreements as $audit)
            <div style="margin-bottom: 12px">
                <strong>{{ $audit->kind->value === 'review' ? 'Review' : 'Gabarito' }}</strong>
                @if ($audit->review_id !== null)
                    <a href="{{ route('reviews.show', $audit->review_id) }}">review {{ $audit->review_id }}</a>
                @endif
                · PR {{ $audit->pull_request_id }}: {{ $audit->pullRequest->title }}
                · {{ $audit->pullRequest->level->value }} · {{ $audit->pullRequest->domain }}
                · auditor {{ $audit->auditor }} · {{ $audit->created_at->format('d/m/Y') }}
                @if ($audit->divergences !== [])
                    <table class="data">
                        <tr><th>O quê</th><th>Original</th><th>Auditoria</th></tr>
                        @foreach ($audit->divergences as $divergence)
                            <tr>
                                <td>{{ $divergenceLabels[$divergence['type']] ?? $divergence['type'] }}</td>
                                <td>{{ $show($divergence['original'] ?? null) }}</td>
                                <td>{{ $show($divergence['audit'] ?? null) }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif
                @if ($audit->notes !== null)
                    <p class="muted">{{ $audit->notes }}</p>
                @endif
            </div>
        @empty
            <p class="muted">Nenhuma divergência.</p>
        @endforelse
    </div>

    <div class="card">
        <h2>Calibração humana</h2>
        <p>Exporte uma amostra para um dev sênior dar as notas e cole o arquivo preenchido abaixo.</p>
        <form method="get" action="{{ route('audits.export') }}">
            <label for="sample">Tamanho da amostra</label>
            <input type="number" name="sample" id="sample" value="10" min="1" max="100" style="width: 120px">
            <button class="button secondary" type="submit">Exportar amostra (Markdown)</button>
        </form>
        <form method="post" action="{{ route('audits.import') }}">
            @csrf
            <label for="markdown">Amostra preenchida</label>
            <textarea name="markdown" id="markdown" rows="8"></textarea>
            <p><button class="button" type="submit">Importar notas</button></p>
        </form>
    </div>
@endsection
