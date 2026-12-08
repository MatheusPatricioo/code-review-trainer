@extends('layouts.app')

@section('title', 'Modo Ensino')

@if ($lesson->preparation_error === null && ($summary === null || ! $lesson->isCurrentRoundExplained()))
    @push('head')
        <meta http-equiv="refresh" content="5">
    @endpush
@endif

@section('content')
    <h1>Modo Ensino</h1>
    <p class="muted">
        {{ $lesson->domain }} / {{ $lesson->topic }} · dificuldade {{ $lesson->difficulty }} · rodada {{ $lesson->round }}
    </p>

    @if ($lesson->preparation_error !== null)
        <div class="alert error">
            Não foi possível preparar a aula: {{ $lesson->preparation_error }}
            <form method="post" action="{{ route('lessons.prepare-again', $lesson) }}">
                @csrf
                <button class="button" type="submit">Tentar de novo</button>
            </form>
        </div>
    @endif

    @if ($summary !== null)
        @include('lessons.partials.mistake-summary')

        @if ($lesson->isCurrentRoundExplained())
            @include('lessons.partials.explanation')
        @elseif ($lesson->preparation_error === null)
            <div class="card">
                <h2>Preparando a explicação</h2>
                <p class="muted">O modelo local está escrevendo a explicação do conceito. Esta página se atualiza sozinha a cada 5 segundos.</p>
            </div>
        @endif
    @elseif ($lesson->preparation_error === null)
        <div class="card">
            <h2>Preparando o resumo do erro</h2>
            <p class="muted">O modelo local está lendo o PR, o gabarito e o seu review. Esta página se atualiza sozinha a cada 5 segundos.</p>
        </div>
    @endif
@endsection
