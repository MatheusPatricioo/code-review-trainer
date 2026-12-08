@extends('layouts.app')

@section('title', 'Relatórios')

@section('content')
    <h1>Relatórios</h1>

    <div class="card">
        <p>Os relatórios semanais saem toda segunda e os mensais todo dia 1. Também dá para gerar agora:</p>
        @foreach ($periods as $period)
            <form method="post" action="{{ route('reports.store') }}" style="display: inline">
                @csrf
                <input type="hidden" name="period" value="{{ $period->value }}">
                <button class="button secondary" type="submit">Gerar relatório {{ mb_strtolower($period->label()) }}</button>
            </form>
        @endforeach
    </div>

    @forelse ($reports as $report)
        <div class="card">
            <a href="{{ route('reports.show', $report) }}"><strong>{{ $report->period->label() }}</strong></a>
            · {{ $report->period_start->format('d/m/Y') }} a {{ $report->period_end->format('d/m/Y') }}
            · {{ $report->numbers['reviews']['count'] }} PRs
            @if ($report->analysis === null)
                · <span class="muted">{{ $report->analysis_error === null ? 'texto sendo escrito' : 'texto não escrito' }}</span>
            @endif
        </div>
    @empty
        <div class="card"><p class="muted">Nenhum relatório ainda.</p></div>
    @endforelse
@endsection
