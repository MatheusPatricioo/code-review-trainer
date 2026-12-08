@extends('layouts.app')

@section('title', 'Prova de nível')

@php
    $score = fn (?float $value): string => $value === null ? '—' : number_format($value, 1, ',', '.');
    $done = $attempt->items->filter(fn ($item) => $item->pullRequest?->review !== null)->count();
@endphp

@if (! $attempt->isFinished() && ($nextItem === null || $nextItem->pullRequest === null))
    @push('head')
        <meta http-equiv="refresh" content="5">
    @endpush
@endif

@section('content')
    <h1>Prova de nível · {{ $attempt->level->value }}</h1>

    @if (! $attempt->isFinished())
        <div class="card">
            <p>{{ $done }} de {{ $attempt->items->count() }} PRs revisados. Os reviews da prova seguem o fluxo normal, sem Modo Ensino no meio: o reforço vem no fim, se precisar.</p>

            @if ($nextItem === null)
                <p class="muted">Aguardando a avaliação dos últimos reviews...</p>
            @elseif ($nextItem->pullRequest === null)
                <p class="muted">Preparando os PRs da prova... a página atualiza sozinha.</p>
            @else
                <a class="button" href="{{ route('pull-requests.show', $nextItem->pullRequest) }}">Abrir o PR {{ $done + 1 }}</a>
            @endif
        </div>
    @else
        <div class="card">
            <h2>{{ $attempt->status->value === 'passed' ? 'Aprovado' : 'Reprovado' }}</h2>
            <table>
                <tbody>
                    <tr><td>Total</td><td>{{ $score($attempt->total_score) }} (mínimo {{ $score($minimums['min_total']) }})</td></tr>
                    <tr><td>Parte adaptativa</td><td>{{ $score($attempt->adaptive_score) }} (mínimo {{ $score($minimums['min_adaptive']) }})</td></tr>
                    <tr><td>Núcleo</td><td>{{ $score($attempt->core_score) }}</td></tr>
                </tbody>
            </table>

            @if ($evolution && $evolution->change !== null)
                <p>Evolução desde a prova anterior: {{ $evolution->change >= 0 ? '+' : '' }}{{ number_format($evolution->change, 1, ',', '.') }} no núcleo.</p>
            @elseif ($evolution)
                <p class="muted">Primeira prova deste nível: ela é a linha de base.</p>
            @endif
        </div>

        @if (($attempt->failed_topics ?? []) !== [])
            <div class="card">
                <h2>Tópicos que reprovaram</h2>
                <ul>
                    @foreach ($attempt->failed_topics as $topic)
                        <li>{{ $topic['domain'] }} / {{ $topic['topic'] }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($attempt->levelChange)
            <p><a class="button" href="{{ route('level-changes.show', $attempt->levelChange) }}">Ver o resumo da promoção</a></p>
        @elseif ($canPromote)
            <form method="post" action="{{ route('level-exams.promote', $attempt) }}">
                @csrf
                <p>No modo manual, o nível só muda quando você quiser.</p>
                <button class="button" type="submit">Subir para o próximo nível</button>
            </form>
        @endif
    @endif

    <h2>PRs da prova</h2>
    <table>
        <thead><tr><th>#</th><th>Parte</th><th>Domínio</th><th>Nota</th></tr></thead>
        <tbody>
            @foreach ($attempt->items as $item)
                <tr>
                    <td>{{ $item->position }}</td>
                    <td>{{ $item->part->value === 'core' ? 'Núcleo' : 'Adaptativa' }}</td>
                    <td>{{ $item->domain }}</td>
                    <td>{{ $score($item->pullRequest?->review?->final_score) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
