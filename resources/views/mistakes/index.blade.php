@extends('layouts.app')

@section('title', 'Meus erros')

@section('content')
    <h1>Meus erros</h1>

    <form method="get" action="{{ route('mistakes.index') }}" class="card">
        <label for="domain">Domínio</label>
        <select name="domain" id="domain">
            <option value="">Todos</option>
            @foreach ($domains as $domain)
                <option value="{{ $domain }}" @selected($filter->domain === $domain)>{{ $domain }}</option>
            @endforeach
        </select>

        <label for="topic">Tópico</label>
        <select name="topic" id="topic">
            <option value="">Todos</option>
            @foreach ($topics as $topic)
                <option value="{{ $topic }}" @selected($filter->topic === $topic)>{{ $topic }}</option>
            @endforeach
        </select>

        <label for="overcome">Situação</label>
        <select name="overcome" id="overcome">
            <option value="">Todos</option>
            <option value="no" @selected($filter->overcome === false)>Ainda não superados</option>
            <option value="yes" @selected($filter->overcome === true)>Superados</option>
        </select>

        <p><button class="button" type="submit">Filtrar</button></p>
    </form>

    @forelse ($summaries as $summary)
        <div class="card">
            <h2>
                @if ($summary->consolidated)
                    Resumo consolidado
                @else
                    {{ $summary->domain }} / {{ $summary->topic }}
                @endif
            </h2>
            <p class="muted">
                {{ $summary->created_at->format('d/m/Y') }} ·
                <strong>{{ $summary->overcome ? 'Superado' : 'Ainda não superado' }}</strong>
                @if ($summary->consolidated && $summary->domain !== null)
                    · {{ $summary->domain }}{{ $summary->topic !== null ? ' / '.$summary->topic : '' }}
                @endif
                @if ($summary->lesson_id !== null)
                    · <a href="{{ route('lessons.show', $summary->lesson_id) }}">ver a aula (rodada {{ $summary->round }})</a>
                @endif
            </p>

            <h3>{{ $summary->consolidated ? 'Padrões que se repetem' : 'O que você errou' }}</h3>
            <ul>
                @foreach ($summary->what_went_wrong as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>

            <h3>Por que isso importa</h3>
            <p>{{ $summary->why_it_matters }}</p>

            <h3>O que você precisa saber</h3>
            <ul>
                @foreach ($summary->what_to_know as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>

            <h3>Como reconhecer da próxima vez</h3>
            <ul>
                @foreach ($summary->how_to_recognize as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>

            @if ($summary->exercise_plan !== null)
                <h3>Plano de exercícios</h3>
                <ol>
                    @foreach ($summary->exercise_plan as $step)
                        <li>{{ $step }}</li>
                    @endforeach
                </ol>
            @endif
        </div>
    @empty
        <p class="muted">Nenhum resumo de erro{{ $filter->domain || $filter->topic || $filter->overcome !== null ? ' com esses filtros' : ' ainda' }}.</p>
    @endforelse
@endsection
