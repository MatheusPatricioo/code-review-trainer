@extends('layouts.app')

@section('title', 'Modo Ensino')

@section('content')
    <h1>Modo Ensino</h1>
    <p class="muted">
        {{ $lesson->domain }} / {{ $lesson->topic }} · dificuldade {{ $lesson->difficulty }} · rodada {{ $lesson->round }}
    </p>
@endsection
