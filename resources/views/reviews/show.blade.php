@extends('layouts.app')

@section('title', 'Review do PR #'.$pullRequest->id)

@if ($review->status === \App\Enums\ReviewStatus::Evaluating)
    @push('head')
        <meta http-equiv="refresh" content="5">
    @endpush
@endif

@section('content')
    <div class="card">
        <h2>#{{ $pullRequest->id }} {{ $pullRequest->title }}</h2>
        <p class="muted">Você escolheu: <strong>{{ $review->action->label() }}</strong></p>
    </div>

    <div class="card">
        <h3>O que aconteceu depois</h3>
        <p style="white-space: pre-wrap;">{{ $review->consequence }}</p>
    </div>

    @if ($review->status === \App\Enums\ReviewStatus::AwaitingConceptAnswer)
        <form method="post" action="{{ route('reviews.concept-answer', $review) }}" class="card" data-loading>
            @csrf
            <h3>Pergunta de porquê</h3>
            <p style="white-space: pre-wrap;">{{ $conceptQuestion->question }}</p>

            @if ($errors->any())
                <div class="alert error">
                    @foreach ($errors->all() as $message) <div>{{ $message }}</div> @endforeach
                </div>
            @endif

            <textarea name="answer" rows="5" style="width: 100%;" placeholder="Explique com as suas palavras">{{ old('answer') }}</textarea>
            <p>
                <button class="button" type="submit">Responder</button>
                <span class="loading muted">Enviando...</span>
            </p>
        </form>
    @elseif ($review->status === \App\Enums\ReviewStatus::Evaluating)
        <div class="card">
            <h3>Avaliando o review</h3>
            <p class="muted">O validador está conferindo as explicações e a resposta. Esta página se atualiza sozinha a cada 5 segundos.</p>
        </div>
    @endif
@endsection
