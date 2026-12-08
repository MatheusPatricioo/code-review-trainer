@extends('layouts.app')

@section('title', 'Exercício de leitura')

@php($attempt = $exercise->attempt)

@if ($attempt?->status === \App\Enums\ReadingAttemptStatus::Evaluating)
    @push('head')
        <meta http-equiv="refresh" content="5">
    @endpush
@endif

@section('content')
    <div class="card">
        <p class="muted">{{ $exercise->type->value }} · {{ config('reading.constructs.'.$exercise->construct, $exercise->construct) }} · estágio {{ $exercise->stage }}</p>

        <x-code-block :code="$exercise->code" :highlighted-lines="$highlightedLines" />

        @if ($exercise->call_expression !== null && $exercise->type->isAnsweredByExecution())
            <label>Chamada</label>
            <pre class="inline">{{ $exercise->call_expression }}</pre>
        @endif
    </div>

    @if ($attempt === null)
        @include('reading.partials.answer-form')
    @else
        @include('reading.partials.result')
    @endif
@endsection
