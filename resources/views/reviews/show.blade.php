@extends('layouts.app')

@section('title', 'Review do PR #'.$pullRequest->id)

@section('content')
    <div class="card">
        <h2>#{{ $pullRequest->id }} {{ $pullRequest->title }}</h2>
        <p class="muted">Você escolheu: <strong>{{ $review->action->label() }}</strong></p>
    </div>

    <div class="card">
        <h3>O que aconteceu depois</h3>
        <p style="white-space: pre-wrap;">{{ $review->consequence }}</p>
    </div>

    @if ($conceptQuestion)
        <div class="card">
            <h3>Pergunta de porquê</h3>
            <p style="white-space: pre-wrap;">{{ $conceptQuestion->question }}</p>
        </div>
    @endif
@endsection
