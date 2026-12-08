@extends('layouts.app')

@section('title', 'Gerando PR')

@push('head')
    <meta http-equiv="refresh" content="5">
@endpush

@section('content')
    <div class="card">
        <h2>Gerando um PR novo</h2>
        <p>Não havia PR pronto para você. Um modelo está escrevendo o PR e outro, de outro provedor, valida o gabarito às cegas; se ele for rejeitado, um novo é gerado.</p>
        <p class="muted">Esta página se atualiza sozinha a cada 5 segundos e abre o PR assim que ele ficar pronto.</p>
    </div>
@endsection
