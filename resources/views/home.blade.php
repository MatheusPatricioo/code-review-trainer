@extends('layouts.app')

@section('title', 'Início')

@section('content')
    <div class="card">
        <h2>Leitura</h2>
        <p>Leia uma função curta e diga o que ela retorna. A resposta certa vem de rodar o código.</p>
        <a class="button" href="{{ route('reading.index') }}">Treinar leitura</a>
    </div>

    <div class="card">
        <h2>Review</h2>
        <p>Revise um PR pequeno: comente as linhas com problema e decida entre aprovar ou pedir mudanças.</p>
        <a class="button" href="{{ route('pull-requests.index') }}">Treinar review</a>
    </div>
@endsection
