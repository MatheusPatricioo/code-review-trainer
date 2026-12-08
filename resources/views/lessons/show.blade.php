@extends('layouts.app')

@section('title', 'Modo Ensino')

@php
    use App\Enums\LessonRoundState;
    use App\Enums\LessonStatus;

    $preparing = $lesson->status === LessonStatus::InProgress
        && $lesson->preparation_error === null
        && ($summary === null || ! $lesson->isCurrentRoundExplained() || $readyExercises < $exercisesPerRound);
    $finalPullRequest = $lesson->currentFinalPullRequest();
@endphp

@if ($preparing)
    @push('head')
        <meta http-equiv="refresh" content="5">
    @endpush
@endif

@section('content')
    <h1>Modo Ensino</h1>
    <p class="muted">
        {{ $lesson->domain }} / {{ $lesson->topic }} · dificuldade {{ $lesson->difficulty }} · rodada {{ $lesson->round }}
    </p>

    @if ($lesson->status === LessonStatus::Mastered)
        <div class="alert success">
            <strong>Tópico dominado</strong> em {{ $lesson->mastered_at->format('d/m/Y') }}: você passou no PR final. Os resumos deste tópico ficaram como superados.
        </div>
        <form method="post" action="{{ route('pull-requests.store') }}">
            @csrf
            <button class="button" type="submit">Próximo PR</button>
        </form>
    @else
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

                @if ($roundState === LessonRoundState::Mastered)
                    <div class="card">
                        <h2>Você dominou os exercícios</h2>
                        @if ($finalPullRequest === null)
                            <p>Último passo: um PR novo de {{ $lesson->topic }} na mesma dificuldade do PR em que você errou. Passando nele, você volta ao fluxo normal.</p>
                            <form method="post" action="{{ route('lessons.final-pull-request', $lesson) }}" data-loading>
                                @csrf
                                <button class="button" type="submit">Ir para o PR final</button>
                            </form>
                        @else
                            <a class="button" href="{{ route('pull-requests.show', $finalPullRequest) }}">Revisar o PR final</a>
                        @endif
                    </div>
                @elseif ($roundState === LessonRoundState::NotMastered)
                    <div class="card">
                        <h2>Você ainda não dominou o tópico</h2>
                        <p>Vem um novo resumo do que você ainda está errando, um reforço da explicação e mais exercícios.</p>
                        <form method="post" action="{{ route('lessons.next-round', $lesson) }}">
                            @csrf
                            <button class="button" type="submit">Começar nova rodada</button>
                        </form>
                    </div>
                @endif
            @elseif ($lesson->preparation_error === null)
                <div class="card">
                    <h2>Preparando a explicação</h2>
                    <p class="muted">Um modelo está escrevendo a explicação do conceito. Esta página se atualiza sozinha a cada 5 segundos.</p>
                </div>
            @endif
        @elseif ($lesson->preparation_error === null)
            <div class="card">
                <h2>Preparando o resumo do erro</h2>
                <p class="muted">O modelo local está lendo o PR, o gabarito e o seu review. Esta página se atualiza sozinha a cada 5 segundos.</p>
            </div>
        @endif
    @endif
@endsection
