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
    </div>
@endsection
