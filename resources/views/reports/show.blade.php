@extends('layouts.app')

@section('title', 'Relatório')

@push('head')
    @if ($report->analysis === null && $report->analysis_error === null)
        <meta http-equiv="refresh" content="10">
    @endif
    <style>
        .report table { border-collapse: collapse; margin: 8px 0; }
        .report th, .report td { border: 1px solid var(--color-border); padding: 4px 10px; text-align: left; }
    </style>
@endpush

@section('content')
    <div class="card">
        <a class="button secondary" href="{{ route('reports.markdown', $report) }}">Exportar Markdown</a>
        <a class="button secondary" href="{{ route('reports.pdf', $report) }}">Exportar PDF</a>
        <a class="button secondary" href="{{ route('reports.index') }}">Todos os relatórios</a>
    </div>

    @if ($report->analysis === null && $report->analysis_error === null)
        <div class="alert">O texto de análise está sendo escrito. A página se atualiza sozinha.</div>
    @endif

    @if ($report->analysis === null && $report->analysis_error !== null)
        <div class="alert error">
            Não foi possível escrever o texto de análise: {{ $report->analysis_error }}
            <form method="post" action="{{ route('reports.write-again', $report) }}" data-loading>
                @csrf
                <button class="button" type="submit">Escrever de novo</button>
            </form>
        </div>
    @endif

    <div class="card report">
        {!! $html !!}
    </div>
@endsection
