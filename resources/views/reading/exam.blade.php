@extends('layouts.app')

@section('title', 'Prova de leitura')

@php
    $percent = fn (?float $value): string => $value === null ? '—' : number_format($value * 100, 0).'%';
    $done = $attempt->items->filter(fn ($item) => $item->exercise?->attempt !== null)->count();
@endphp

@if (! $attempt->isFinished() && ($nextItem === null || $nextItem->exercise === null))
    @push('head')
        <meta http-equiv="refresh" content="5">
    @endpush
@endif

@section('content')
    <h1>Prova de nível do reading</h1>

    @if (! $attempt->isFinished())
        <div class="card">
            <p>{{ $done }} de {{ $attempt->items->count() }} exercícios respondidos. A resposta certa sempre vem de rodar o código.</p>
            @if ($nextItem?->exercise)
                <a class="button" href="{{ route('reading.show', $nextItem->exercise) }}">Abrir o exercício {{ $done + 1 }}</a>
            @else
                <p class="muted">Preparando os exercícios da prova... a página atualiza sozinha.</p>
            @endif
        </div>
    @else
        <div class="card">
            <h2>{{ $attempt->status->value === 'passed' ? 'Aprovado: você passou para o Dev 1' : 'Reprovado' }}</h2>
            <p>Acerto total: {{ $percent($attempt->total_accuracy) }} (mínimo {{ $percent($minimums['min_total_accuracy']) }}).</p>
            <p>Acerto na parte adaptativa: {{ $percent($attempt->adaptive_accuracy) }} (mínimo {{ $percent($minimums['min_adaptive_accuracy']) }}).</p>

            @if (($attempt->failed_constructs ?? []) !== [])
                <p>Construções que reprovaram: {{ implode(', ', array_map(fn ($construct) => config('reading.constructs.'.$construct, $construct), $attempt->failed_constructs)) }}.</p>
            @endif

            @if ($attempt->status->value === 'passed')
                <form method="post" action="{{ route('pull-requests.store') }}">
                    @csrf
                    <button class="button" type="submit">Ir para os PRs</button>
                </form>
            @else
                <a class="button" href="{{ route('reading.index') }}">Fazer o reforço</a>
            @endif
        </div>
    @endif
@endsection
