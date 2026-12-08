@extends('layouts.app')

@section('title', 'Prova de nível')

@section('content')
    <h1>Prova de nível</h1>

    <div class="card">
        <p>Nível atual: <strong>{{ $settings->currentLevel()->value }}</strong>.</p>
        <p>A prova tem sempre {{ $size }} PRs: um núcleo fixo, que cobre domínios diferentes e mede a evolução entre tentativas, e uma parte nos tópicos em que você mais erra. Os PRs nunca se repetem entre tentativas.</p>

        @if ($inProgress)
            <a class="button" href="{{ route('level-exams.show', $inProgress) }}">Continuar a prova</a>
        @elseif ($status->availability->value === 'locked')
            <p>A prova está travada: faça o reforço obrigatório. Cada tópico que reprovou na última prova virou uma aula do Modo Ensino; quando todas forem dominadas, a prova libera de novo, com PRs diferentes.</p>
            <form method="post" action="{{ route('pull-requests.store') }}">
                @csrf
                <button class="button" type="submit">Ir para o reforço</button>
            </form>
        @else
            @if ($status->availability->value === 'unlocked')
                <p>A prova está liberada.</p>
            @elseif ($status->availability->value === 'unlocked_early')
                <p>Você começou o nível com notas altas: a prova liberou mais cedo.</p>
            @else
                <p class="muted">Faltam {{ $status->reviewsMissing }} reviews no nível para a prova liberar. Se quiser, faça a prova antecipada agora: passou, sobe na hora; reprovou, faz o reforço antes de tentar de novo.</p>
            @endif
            <form method="post" action="{{ route('level-exams.store') }}">
                @csrf
                <button class="button" type="submit">{{ $status->availability->isUnlocked() ? 'Fazer a prova' : 'Fazer a prova antecipada' }}</button>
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
