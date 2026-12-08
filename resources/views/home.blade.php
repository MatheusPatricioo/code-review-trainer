@extends('layouts.app')

@section('title', 'Início')

@section('content')
    @if ($readingPassage === null)
        <div class="card">
            <h2>Leitura</h2>
            <p>O primeiro degrau: ler e rastrear código, linha por linha, sem confiar no nome da função.</p>
            <a class="button" href="{{ route('reading.index') }}">Novo exercício de leitura</a>
        </div>

        <div class="card">
            <h2>Review</h2>
            <p>Ninguém é obrigado a passar pela Leitura: se já lê código com segurança, pode revisar PRs direto.</p>
            <a class="button" href="{{ route('pull-requests.index') }}">Treinar review</a>
        </div>
    @else
        <div class="card">
            <h2>Review</h2>
            <p>Revise um PR: comente as linhas com problema e escolha a ação, como no GitHub.</p>
            <a class="button" href="{{ route('pull-requests.index') }}">Novo PR</a>
        </div>

        <div class="card">
            <h2>Leitura</h2>
            <p>Você passou para o Dev 1 em {{ $readingPassage->created_at->format('d/m/Y') }}. Exercícios de leitura continuam disponíveis para aquecer.</p>
            <a class="button" href="{{ route('reading.index') }}">Aquecer</a>
        </div>
    @endif
@endsection
