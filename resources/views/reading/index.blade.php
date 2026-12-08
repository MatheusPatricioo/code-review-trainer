@extends('layouts.app')

@section('title', 'Leitura')

@section('content')
    <div class="card">
        <h2>Leitura</h2>
        <p>Leia o código e responda exatamente: o que retorna, o valor de uma variável, quantas vezes uma linha roda, qual caminho é seguido ou o que a função faz de verdade.</p>
        <p class="muted">Estágio atual: {{ $stage }}. Acertos até agora: {{ $summary['correct'] }} de {{ $summary['answered'] }}.</p>

        <form method="post" action="{{ route('reading.store') }}">
            @csrf
            <label for="type">Tipo</label>
            <select id="type" name="type">
                <option value="">Qualquer um</option>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}">{{ $type->value }}</option>
                @endforeach
            </select>
            @error('type') <p class="alert error">{{ $message }}</p> @enderror
            <p><button class="button" type="submit">Novo exercício de leitura</button></p>
        </form>

        <form method="post" action="{{ route('reading.warm-up') }}">
            @csrf
            <button class="button" type="submit">Aquecer: {{ config('reading.warm_up_size') }} exercícios de leitura</button>
            <span class="muted">Não contam para o estágio nem para a passagem.</span>
        </form>
    </div>

    <div class="card">
        <h2>Passagem para o Dev 1</h2>

        @if ($passage !== null)
            <p class="alert success">Você passou para o Dev 1 em {{ $passage->created_at->format('d/m/Y') }}.</p>
        @else
            <ul>
                <li @class(['muted' => ! $promotion->recentAccuracyMet])>
                    {{ $promotion->recentAccuracyMet ? '✓' : '✗' }}
                    Acerto nos últimos {{ $criteria['recent_window'] }}: {{ number_format($promotion->recentAccuracy * 100, 0) }}%
                    ({{ $promotion->recentCount }} de {{ $criteria['recent_window'] }} feitos; mínimo {{ number_format($criteria['min_recent_accuracy'] * 100, 0) }}%)
                </li>
                <li @class(['muted' => ! $promotion->constructsMet])>
                    {{ $promotion->constructsMet ? '✓' : '✗' }}
                    Nenhuma construção abaixo de {{ number_format($criteria['min_construct_accuracy'] * 100, 0) }}%
                    @if ($promotion->weakConstructs !== []) (reforçar: {{ implode(', ', $promotion->weakConstructs) }}) @endif
                </li>
                <li @class(['muted' => ! $promotion->explanationsMet])>
                    {{ $promotion->explanationsMet ? '✓' : '✗' }}
                    Média nas últimas {{ $criteria['explanation_window'] }} explicações:
                    {{ $promotion->explanationAverage === null ? '—' : number_format($promotion->explanationAverage, 1, ',', '') }}
                    ({{ $promotion->explanationCount }} de {{ $criteria['explanation_window'] }} feitas; mínimo {{ number_format($criteria['min_explanation_score'], 1, ',', '') }})
                </li>
            </ul>
            <p class="muted">A prova de nível vem depois (feature 7).</p>
        @endif

        <form method="post" action="{{ route('reading.pass') }}">
            @csrf
            <button class="button" type="submit" @disabled($passage === null && ! $promotion->allMet())>Ir para o Dev 1</button>
        </form>
    </div>
@endsection
