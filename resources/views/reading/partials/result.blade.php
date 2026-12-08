@php($status = $attempt->status)

@if ($status === \App\Enums\ReadingAttemptStatus::Evaluating)
    <div class="alert">Corrigindo a sua explicação com o modelo local... a página se atualiza sozinha.</div>
@elseif ($status === \App\Enums\ReadingAttemptStatus::EvaluationFailed)
    <div class="alert error">
        A correção falhou: {{ $attempt->evaluation_error }}
        <form method="post" action="{{ route('reading.evaluate-again', $exercise) }}">
            @csrf
            <button class="button" type="submit">Corrigir de novo</button>
        </form>
    </div>
@else
    <div @class(['alert', 'success' => $attempt->is_correct, 'error' => ! $attempt->is_correct])>
        <strong>{{ $attempt->is_correct ? 'Acertou!' : 'Errou.' }}</strong>
        @if ($attempt->score !== null)
            Nota {{ number_format($attempt->score, 1, ',', '') }}.
        @endif
    </div>
@endif

@if ($warmUp !== null)
    <p class="muted">Aquecimento: {{ $warmUp['answered'] }} de {{ $warmUp['size'] }}</p>
@endif
@if (session('warm_up_finished'))
    <div class="alert success">Aquecimento concluído: {{ session('warm_up_finished') }} exercícios de leitura.</div>
@endif

<div class="card">
    <label>{{ $exercise->question }}</label>
    <label>Sua resposta</label>
    <pre class="inline">{{ $attempt->answer }}</pre>

    @if ($exercise->type->isExplanation())
        @if ($attempt->feedback !== null)
            <label>Correção</label>
            <p>{{ $attempt->feedback }}</p>
        @endif

        @if ($status !== \App\Enums\ReadingAttemptStatus::Evaluating)
            <label>O que o código faz de verdade</label>
            <p>{{ $exercise->reference_description }}</p>

            <label>Saídas reais</label>
            @foreach ($exercise->sample_runs ?? [] as $run)
                <pre class="inline">{{ $run['call'] }} → {{ $run['result'] }}</pre>
            @endforeach
        @endif
    @else
        <label>Resposta certa (da execução real)</label>
        <pre class="inline">{{ $exercise->expected_answer }}</pre>

        @if ($exercise->executionTrace() !== null && $status === \App\Enums\ReadingAttemptStatus::Evaluated)
            @if ($attempt->is_correct)
                <details>
                    <summary>Ver o passo a passo da execução</summary>
                    @include('reading.partials.execution-steps', ['trace' => $exercise->executionTrace()])
                </details>
            @else
                <h3>Passo a passo da execução</h3>
                @include('reading.partials.execution-steps', ['trace' => $exercise->executionTrace()])
            @endif
        @endif
    @endif

    <p class="muted">Gerado por {{ $exercise->generated_by }}@if ($exercise->validated_by), conferido por {{ $exercise->validated_by }}@endif.</p>

    <form method="post" action="{{ route('reading.store') }}">
        @csrf
        <button class="button" type="submit">Próximo exercício</button>
    </form>
</div>
