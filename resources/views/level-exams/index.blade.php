@extends('layouts.app')

@section('title', 'Prova de nível')

@section('content')
    <h1>Prova de nível</h1>

    <div class="card">
        <p>Nível atual: <strong>{{ $settings->currentLevel()->value }}</strong>.</p>
        <p>A prova tem sempre {{ $size }} PRs: um núcleo fixo, que cobre domínios diferentes e mede a evolução entre tentativas, e uma parte nos tópicos em que você mais erra. Os PRs nunca se repetem entre tentativas.</p>

        @if ($inProgress)
            <a class="button" href="{{ route('level-exams.show', $inProgress) }}">Continuar a prova</a>
        @else
            <form method="post" action="{{ route('level-exams.store') }}">
                @csrf
                <button class="button" type="submit">Fazer a prova</button>
            </form>
        @endif
    </div>

    @if ($attempts !== [])
        <h2>Tentativas</h2>
        <table>
            <thead><tr><th>Data</th><th>Nível</th><th>Resultado</th><th>Núcleo</th><th>Total</th></tr></thead>
            <tbody>
                @foreach ($attempts as $attempt)
                    <tr>
                        <td><a href="{{ route('level-exams.show', $attempt) }}">{{ $attempt->created_at->format('d/m/Y') }}</a></td>
                        <td>{{ $attempt->level->value }}</td>
                        <td>{{ match ($attempt->status->value) { 'passed' => 'Aprovado', 'failed' => 'Reprovado', default => 'Em andamento' } }}</td>
                        <td>{{ $attempt->core_score === null ? '—' : number_format($attempt->core_score, 1, ',', '.') }}</td>
                        <td>{{ $attempt->total_score === null ? '—' : number_format($attempt->total_score, 1, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
