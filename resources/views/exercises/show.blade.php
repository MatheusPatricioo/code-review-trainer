@extends('layouts.app')

@section('title', 'Exercício')

@section('content')
    <p><a href="{{ route('lessons.show', $lesson) }}">← Voltar para a aula</a></p>
    <h1>Exercício {{ $exercise->position }} de {{ $exercisesPerRound }}</h1>
    <p class="muted">{{ $lesson->domain }} / {{ $lesson->topic }} · dificuldade {{ $exercise->difficulty }} · tentativas: {{ $exercise->attempts }} de {{ config('teaching.max_attempts') }}</p>

    <div class="card">
        <p style="white-space: pre-wrap;">{{ $exercise->statement }}</p>
    </div>

    @if ($checkResult !== null)
        @include('exercises.partials.check-result')
    @endif

    @if ($exercise->type->isCode())
        <form method="post" action="{{ route('exercises.check', $exercise) }}" class="card" id="exercise-form">
            @csrf
            <label for="answer">{{ $exercise->type === \App\Enums\ExerciseType::WriteTest ? 'Seu teste (o código com bug está abaixo)' : 'Seu código' }}</label>
            <textarea name="answer" id="answer" class="code-editor" rows="22" spellcheck="false">{{ old('answer', $exercise->type === \App\Enums\ExerciseType::WriteTest ? '' : $exercise->starting_code) }}</textarea>
            <p>
                <button class="button" type="submit">Rodar checagem</button>
                <button class="button" type="submit" formaction="{{ route('exercises.answer', $exercise) }}">Enviar</button>
                <span class="muted">"Rodar checagem" não conta como tentativa.</span>
            </p>
        </form>

        @if ($exercise->type === \App\Enums\ExerciseType::WriteTest)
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
                const start = editor.selectionStart;
                editor.setRangeText('    ', start, editor.selectionEnd, 'end');
            });
        </script>
    @else
        <form method="post" action="{{ route('exercises.answer', $exercise) }}" class="card">
            @csrf
            <label for="answer">Sua resposta</label>
            <textarea name="answer" id="answer" rows="8">{{ old('answer') }}</textarea>
            <p><button class="button" type="submit">Enviar</button></p>
        </form>
    @endif
@endsection
