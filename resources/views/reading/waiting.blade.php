@extends('layouts.app')

@section('title', 'Gerando exercício')

@push('head')
    <meta http-equiv="refresh" content="5">
@endpush

@section('content')
    <div class="card">
        <h2>Gerando um exercício de leitura</h2>
        <p>Não havia exercício pronto para você. Um modelo está escrevendo o código; a resposta certa vem de rodar o código num container isolado (ou, nas explicações, de outro modelo conferindo a descrição com as saídas reais). Se algo não bater, um novo é gerado.</p>
        <p class="muted">Esta página se atualiza sozinha a cada 5 segundos e abre o exercício assim que ele ficar pronto.</p>
    </div>
@endsection
