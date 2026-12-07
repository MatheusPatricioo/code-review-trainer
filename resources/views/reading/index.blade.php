@extends('layouts.app')

@section('title', 'Leitura')

@section('content')
    <div class="card">
        <h2>Leitura</h2>
        <p>Você verá uma função e uma chamada. Diga exatamente o que a chamada retorna.</p>
        <p class="muted">Acertos até agora: {{ $summary['correct'] }} de {{ $summary['answered'] }}.</p>

        <form method="post" action="{{ route('reading.store') }}" data-loading>
            @csrf
            <button class="button" type="submit">Gerar exercício</button>
            <span class="loading muted">Gerando e rodando o código, pode levar até um minuto...</span>
        </form>
    </div>
@endsection
