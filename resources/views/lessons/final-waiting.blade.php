@extends('layouts.app')

@section('title', 'Gerando o PR final')

@push('head')
    <meta http-equiv="refresh" content="5">
@endpush

@section('content')
    <div class="card">
        <h2>Gerando o PR final</h2>
        <p>Não havia um PR pronto de {{ $lesson->domain }} / {{ $lesson->topic }} na dificuldade {{ $lesson->difficulty }}. Um modelo está escrevendo e outro vai validar.</p>
        <p class="muted">Esta página se atualiza sozinha a cada 5 segundos e abre o PR assim que ele ficar pronto.</p>
    </div>
@endsection
