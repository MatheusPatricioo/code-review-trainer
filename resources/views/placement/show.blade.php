@extends('layouts.app')

@section('title', 'Nivelamento')

@php
    use App\Enums\PlacementStatus;
    $waiting = in_array($test->status, [PlacementStatus::Extracting, PlacementStatus::GeneratingQuestions, PlacementStatus::Evaluating], true);
@endphp

@if ($waiting)
    @push('head')
        <meta http-equiv="refresh" content="3">
    @endpush
@endif

@section('content')
    <h1>Nivelamento</h1>

    @if ($test->status === PlacementStatus::Extracting)
        <div class="card">
            <p>O modelo local está lendo o currículo. Na primeira vez pode levar cerca de um minuto. Esta página se atualiza sozinha.</p>
        </div>
    @elseif ($test->status === PlacementStatus::ExtractionFailed)
        <div class="alert error">Não deu para ler o currículo: {{ $test->error }}</div>
        <p>O arquivo já foi apagado. Você pode informar a lista técnica na mão.</p>
        <form method="post" action="{{ route('placement.manual') }}">
            @csrf
            <button class="button" type="submit">Preencher a lista técnica</button>
        </form>
    @elseif ($test->status === PlacementStatus::ReviewingTechnologies)
        @php
            $profile = $test->technicalProfile();
            $rows = [...array_map(fn ($technology) => $technology->toArray(), $profile->technologies), ...array_fill(0, 5, ['name' => '', 'years' => null])];
        @endphp
        <form method="post" action="{{ route('placement.technologies', $test) }}" class="card" data-loading>
            @csrf
            @method('put')
            <h2>Confira a lista técnica</h2>
            <p class="muted">Só esta lista vai para a IA que escreve as perguntas. Corrija, apague (deixe o nome vazio) ou acrescente o que faltar.</p>

            <table class="steps">
                <tr><th>Tecnologia</th><th>Anos de experiência</th></tr>
                @foreach ($rows as $index => $row)
                    <tr>
                        <td><input type="text" name="technologies[{{ $index }}][name]" value="{{ $row['name'] }}" maxlength="60"></td>
                        <td><input type="number" name="technologies[{{ $index }}][years]" value="{{ $row['years'] }}" min="0" max="60" step="0.5"></td>
                    </tr>
                @endforeach
            </table>

            <label for="declared_level">Nível declarado</label>
            <select name="declared_level" id="declared_level">
                <option value="">Não sei / não informado</option>
                @foreach ($declaredLevels as $declaredLevel)
                    <option value="{{ $declaredLevel->value }}" @selected($profile->declaredLevel === $declaredLevel)>{{ $declaredLevel->label() }}</option>
                @endforeach
            </select>

            <label for="roles">Tipo de atuação (separado por vírgula)</label>
            <input type="text" name="roles" id="roles" value="{{ implode(', ', $profile->roles) }}" maxlength="300">

            @if ($errors->any())
                <div class="alert error">{{ implode(' ', $errors->all()) }}</div>
            @endif

            <p><button class="button" type="submit">Confirmar e gerar as perguntas</button> <span class="loading muted">Enviando...</span></p>
        </form>
    @elseif ($test->status === PlacementStatus::GeneratingQuestions)
        <div class="card"><p>Preparando as perguntas da rodada {{ $test->current_round }} ({{ $test->current_level?->value }}). Esta página se atualiza sozinha.</p></div>
    @elseif ($test->status === PlacementStatus::Answering)
        <form method="post" action="{{ route('placement.answers', $test) }}" data-loading>
            @csrf
            <p>Rodada {{ $test->current_round }} · nível {{ $test->current_level?->value }} · {{ count($currentQuestions) }} perguntas. Responda com suas palavras, como num review de verdade.</p>
            @foreach ($currentQuestions as $question)
                <div class="card">
                    <h3>Pergunta {{ $question->position }}</h3>
                    <p style="white-space: pre-wrap">{{ $question->statement }}</p>
                    @if ($question->code !== null)
                        <pre class="inline">{{ $question->code }}</pre>
                    @endif
                    <label for="answer-{{ $question->id }}">Sua resposta</label>
                    <textarea name="answers[{{ $question->id }}]" id="answer-{{ $question->id }}" rows="4">{{ old('answers.'.$question->id) }}</textarea>
                </div>
            @endforeach
            @if ($errors->any())
                <div class="alert error">Responda todas as perguntas (vale escrever "não sei").</div>
            @endif
            <p><button class="button" type="submit">Enviar as respostas</button> <span class="loading muted">Enviando...</span></p>
        </form>
    @elseif ($test->status === PlacementStatus::Evaluating)
        <div class="card"><p>Avaliando as respostas da rodada {{ $test->current_round }}. Esta página se atualiza sozinha.</p></div>
    @elseif ($test->status === PlacementStatus::Failed)
        <div class="alert error">Algo falhou nesta etapa: {{ $test->error }}</div>
        <form method="post" action="{{ route('placement.retry', $test) }}">
            @csrf
            <button class="button" type="submit">Tentar de novo</button>
        </form>
    @elseif ($test->status === PlacementStatus::Completed)
        <div class="alert success">
            <strong>Você começa no {{ $test->starting_level?->value }}, dificuldade {{ $test->starting_difficulty }}.</strong>
            @if ($test->starting_level === \App\Enums\Level::Reading)
                <br>Comece pelos exercícios de leitura: <a href="{{ route('reading.index') }}">ir para a Leitura</a>.
            @endif
        </div>
        <div class="card">
            <h2>Por quê</h2>
            <p style="white-space: pre-wrap">{{ $test->reason }}</p>
            <p><strong>Pontos fortes:</strong> {{ $test->strengths === [] ? '—' : implode(', ', $test->strengths ?? []) }}</p>
            <p><strong>Pontos fracos:</strong> {{ $test->weaknesses === [] ? '—' : implode(', ', $test->weaknesses ?? []) }}</p>
            <a class="button secondary" href="{{ route('profile.show', ['layer' => 'placement']) }}">Ver no perfil de habilidades</a>
        </div>
    @elseif ($test->status === PlacementStatus::Skipped)
        <div class="card"><p>Nivelamento pulado: o treino começou no {{ $test->starting_level?->value }}.</p></div>
    @endif

    @if ($evaluatedQuestions !== [] && $test->status !== PlacementStatus::Answering)
        <h2>Respostas avaliadas</h2>
        @foreach ($evaluatedQuestions as $question)
            <div class="card">
                <p class="muted">Rodada {{ $question->round }} · {{ $question->level->value }} · {{ $question->domain }}</p>
                <p style="white-space: pre-wrap"><strong>{{ $question->is_correct ? 'Certa' : 'Errada' }}:</strong> {{ $question->statement }}</p>
                <p style="white-space: pre-wrap" class="muted">Sua resposta: {{ $question->answer }}</p>
                <p>{{ $question->feedback }}</p>
                @if ($showsAnswerKeys)
                    <p style="white-space: pre-wrap" class="muted">Gabarito: {{ $question->answer_key }}</p>
                @endif
            </div>
        @endforeach
    @endif
@endsection
