@extends('layouts.app')

@section('title', 'Exercício de leitura')

@section('content')
    <div class="card">
        <p class="muted">{{ $exercise->type->value }} · {{ config('reading.constructs.'.$exercise->construct, $exercise->construct) }} · estágio {{ $exercise->stage }}</p>

        <x-code-block :code="$exercise->code" />

        @if ($exercise->call_expression !== null && $exercise->type->isAnsweredByExecution())
            <label>Chamada</label>
            <pre class="inline">{{ $exercise->call_expression }}</pre>
        @endif
    </div>

    @if (! $exercise->isAnswered())
        <div class="card">
            <form method="post" action="{{ route('reading.answer', $exercise) }}">
                @csrf
                <label for="answer">{{ $exercise->question }}</label>
                <input id="answer" type="text" name="answer" value="{{ old('answer') }}" autofocus autocomplete="off"
                       placeholder="Ex.: 6, 'abc', [1, 2], ['a' => 1], true, null">
                @error('answer') <p class="alert error">{{ $message }}</p> @enderror
                <p><button class="button" type="submit">Responder</button></p>
            </form>
        </div>
    @else
        <div @class(['alert', 'success' => $exercise->attempt->is_correct, 'error' => ! $exercise->attempt->is_correct])>
            <strong>{{ $exercise->attempt->is_correct ? 'Acertou!' : 'Errou.' }}</strong>
        </div>

        <div class="card">
            <label>Sua resposta</label>
            <pre class="inline">{{ $exercise->attempt->answer }}</pre>

            <label>Saída real (var_export)</label>
            <pre class="inline">{{ $exercise->expected_answer }}</pre>

            <label>Saída real (JSON)</label>
            <pre class="inline">{{ $exercise->expected_json }}</pre>

            <p class="muted">Gerado por {{ $exercise->generated_by }}; resposta obtida rodando o código num container isolado.</p>

            <form method="post" action="{{ route('reading.store') }}" data-loading>
                @csrf
                <button class="button" type="submit">Próximo exercício</button>
                <span class="loading muted">Gerando...</span>
            </form>
        </div>
    @endif
@endsection
