@extends('layouts.app')

@section('title', 'Modo Ensino')

@if ($lesson->preparation_error === null && ($summary === null || ! $lesson->isCurrentRoundExplained() || $readyExercises < $exercisesPerRound))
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

            @if ($currentExercise !== null)
                <div class="card">
                    <h2>Exercícios</h2>
                    <p>Um de cada vez, do mais leve até a dificuldade do PR em que você errou.</p>
                    <a class="button" href="{{ route('exercises.show', $currentExercise) }}">Exercício {{ $currentExercise->position }} de {{ $exercisesPerRound }}</a>
                </div>
            @endif

            @if ($readyExercises < $exercisesPerRound && $lesson->preparation_error === null)
                <div class="card">
                    <h2>Preparando os exercícios: {{ $readyExercises }} de {{ $exercisesPerRound }} prontos</h2>
                    <p class="muted">Cada exercício de código só aparece depois de rodar no container isolado (os testes ocultos falham com o código inicial e passam com a solução) e de passar por outro modelo. Esta página se atualiza sozinha a cada 5 segundos.</p>
                </div>
            @endif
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
