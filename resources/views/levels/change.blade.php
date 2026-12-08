@extends('layouts.app')

@section('title', 'Mudança de nível')

@section('content')
    @if ($change->reason->value === 'promotion')
        <h1>Você subiu para {{ $change->to_level->value }}</h1>

        <div class="card">
            <h2>O que você dominou no {{ $change->from_level->value }}</h2>
            <p>{{ $change->summary['review_count'] ?? 0 }} reviews no nível.</p>

            @if (($change->summary['mastered_topics'] ?? []) === [])
                <p class="muted">Nenhum tópico marcado como dominado no Modo Ensino.</p>
            @else
                <ul>
                    @foreach ($change->summary['mastered_topics'] as $topic)
                        <li>{{ $topic['domain'] }} / {{ $topic['topic'] }}</li>
                    @endforeach
                </ul>
            @endif

            @if (($change->summary['domains'] ?? []) !== [])
                <table>
                    <thead><tr><th>Domínio</th><th>Reviews</th><th>Média</th></tr></thead>
                    <tbody>
                        @foreach ($change->summary['domains'] as $domain)
                            <tr><td>{{ $domain['domain'] }}</td><td>{{ $domain['review_count'] }}</td><td>{{ number_format($domain['average_score'], 1, ',', '.') }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @else
        <h1>Você desceu para {{ $change->to_level->value }}</h1>

        <div class="card">
            <h2>Motivo</h2>
            <p>{{ $change->demotion_reason?->label() }}. A dificuldade já tinha sido reduzida e não resolveu.</p>
            <p class="muted">O histórico continua. Descer é para reforçar a base antes de tentar de novo.</p>
        </div>

        <div class="card">
            <h2>Tópicos para reforçar</h2>
            @if (($change->summary['weak_topics'] ?? []) === [])
                <p class="muted">Ainda não há tópicos com reviews suficientes.</p>
            @else
                <ul>
                    @foreach ($change->summary['weak_topics'] as $topic)
                        <li>{{ $topic['domain'] }} / {{ $topic['topic'] }} (média {{ number_format($topic['average_score'], 1, ',', '.') }})</li>
                    @endforeach
                </ul>
            @endif
        </div>

        @if ($consolidatedSummary)
            <div class="card">
                <h2>Resumo dos seus erros</h2>
                <p>{{ $consolidatedSummary->why_it_matters }}</p>
                <ul>
                    @foreach ($consolidatedSummary->what_went_wrong as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card">
            <h2>O que falta para voltar ao {{ $change->from_level->value }}</h2>
            <ul>
                <li>média ≥ {{ $promotion['min_average'] }} nos últimos {{ $promotion['window'] }} PRs do nível;</li>
                <li>nenhum domínio abaixo de {{ $promotion['min_domain_average'] }};</li>
                <li>falsos positivos em até {{ $promotion['max_false_positive_rate'] * 100 }}% dos comentários;</li>
                <li>passar na prova de nível.</li>
            </ul>
        </div>
    @endif
@endsection
