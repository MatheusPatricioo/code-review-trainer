@extends('layouts.app')

@section('title', 'Exercício')

@php
    use App\Enums\ExerciseAnswerStatus;
    use App\Enums\ExerciseType;

    $isWriteTest = $exercise->type === ExerciseType::WriteTest;
    $evaluating = $exercise->answer_status === ExerciseAnswerStatus::Evaluating;
@endphp

@if ($evaluating)
    @push('head')
        <meta http-equiv="refresh" content="5">
    @endpush
@endif

@section('content')
    <p><a href="{{ route('lessons.show', $lesson) }}">← Voltar para a aula</a></p>
    <h1>Exercício {{ $exercise->position }} de {{ $exercisesPerRound }}</h1>
    <p class="muted">{{ $lesson->domain }} / {{ $lesson->topic }} · dificuldade {{ $exercise->difficulty }} · tentativas: {{ $exercise->attempts }} de {{ config('teaching.max_attempts') }}</p>

    <div class="card">
        <p style="white-space: pre-wrap;">{{ $exercise->statement }}</p>
        @if ($exercise->type === ExerciseType::Reading)
            <x-code-block :code="$exercise->readingExercise->code" />
            @if ($exercise->readingExercise->call_expression)
                <p class="muted">Chamada: <code>{{ $exercise->readingExercise->call_expression }}</code></p>
            @endif
        @endif
    </div>

    @if ($evaluating)
        <div class="card">
            <h2>Corrigindo a sua resposta</h2>
            <p class="muted">A checagem automática passou; agora outro modelo avalia se resolve, se não cria outro problema e se está limpo. Esta página se atualiza sozinha a cada 5 segundos.</p>
        </div>
    @elseif ($exercise->answer_status === ExerciseAnswerStatus::EvaluationFailed)
        <div class="alert error">
            Não foi possível corrigir a resposta: {{ $exercise->evaluation_error }}
            <form method="post" action="{{ route('exercises.evaluate-again', $exercise) }}">
                @csrf
                <button class="button" type="submit">Corrigir de novo</button>
            </form>
        </div>
    @elseif ($exercise->answer_status === ExerciseAnswerStatus::Evaluated)
        <div @class(['alert', 'success' => $exercise->is_correct, 'error' => ! $exercise->is_correct])>
            <strong>{{ $exercise->is_correct ? 'Acertou.' : 'Errou.' }}</strong>
            {{ $exercise->feedback }}
            @if (is_array($exercise->check_result) && $exercise->check_result['output'] !== '' && ! $exercise->is_correct)
                <pre class="inline">{{ $exercise->check_result['output'] }}</pre>
            @endif
        </div>
    @endif

    @if ($checkResult !== null && ! $exercise->isOver())
        @include('exercises.partials.check-result')
    @endif

    @if ($exercise->isOver())
        <div class="card">
            @if ($exercise->type === ExerciseType::Reading)
                <label>Resposta certa (da execução real)</label>
                <pre class="inline">{{ $exercise->readingExercise->expected_answer }}</pre>
            @else
                <label>Solução de referência</label>
                @if ($exercise->type === ExerciseType::Concept)
                    <p style="white-space: pre-wrap;">{{ $exercise->solution }}</p>
                @else
                    <x-code-block :code="$exercise->solution" />
                @endif
                @if ($isWriteTest)
                    <label>Código corrigido</label>
                    <x-code-block :code="$exercise->fixed_code" />
                @endif
            @endif
        </div>
        <p><a class="button" href="{{ route('lessons.show', $lesson) }}">Continuar a aula</a></p>
    @elseif (! $evaluating && $exercise->answer_status !== ExerciseAnswerStatus::EvaluationFailed)
        @if ($exercise->attempts > 0)
            <p class="muted">Tentativas restantes: {{ $exercise->attemptsLeft() }}</p>
        @endif

        @if ($exercise->type->isCode())
            <form method="post" action="{{ route('exercises.check', $exercise) }}" class="card" id="exercise-form">
                @csrf
                <label for="answer">{{ $isWriteTest ? 'Seu teste (o código com bug está abaixo)' : 'Seu código' }}</label>
                <textarea name="answer" id="answer" class="code-editor" rows="22" spellcheck="false">{{ old('answer', $exercise->answer ?? ($isWriteTest ? '' : $exercise->starting_code)) }}</textarea>
                <p>
                    <button class="button" type="submit">Rodar checagem</button>
                    <button class="button" type="submit" formaction="{{ route('exercises.answer', $exercise) }}">Enviar</button>
                    <span class="muted">"Rodar checagem" não conta como tentativa.</span>
                </p>
            </form>

            @if ($isWriteTest)
                <div class="card">
                    <label>Código com bug</label>
                    <x-code-block :code="$exercise->starting_code" />
                </div>
            @endif

            <script>
                // Tab indents with four spaces instead of leaving the editor.
                document.getElementById('answer').addEventListener('keydown', (event) => {
                    if (event.key !== 'Tab') {
                        return;
                    }
                    event.preventDefault();
                    const editor = event.target;
                    editor.setRangeText('    ', editor.selectionStart, editor.selectionEnd, 'end');
                });
            </script>
        @else
            <form method="post" action="{{ route('exercises.answer', $exercise) }}" class="card">
                @csrf
                <label for="answer">Sua resposta</label>
                <textarea name="answer" id="answer" rows="{{ $exercise->type === ExerciseType::Reading ? 2 : 8 }}">{{ old('answer') }}</textarea>
                <p><button class="button" type="submit">Enviar</button></p>
            </form>
        @endif
    @endif
@endsection
