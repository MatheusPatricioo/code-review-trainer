@extends('layouts.app')

@section('title', 'Review')

@section('content')
    <div class="card">
        <h2>Review</h2>
        <p>Um PR pequeno, com um ou mais arquivos. Pode ter problema ou não: comente as linhas com problema (arquivo e linha) e decida.</p>

        <form method="post" action="{{ route('pull-requests.store') }}" data-loading>
            @csrf
            <button class="button" type="submit">Novo PR</button>
            <span class="loading muted">Buscando um PR pronto...</span>
        </form>
    </div>

    @if ($pullRequests->isNotEmpty())
        <div class="card">
            <h3>Últimos PRs</h3>
            <table style="width: 100%; border-collapse: collapse;">
                @foreach ($pullRequests as $pullRequest)
                    <tr style="border-top: 1px solid #d0d7de;">
                        <td style="padding: 6px 0;"><a href="{{ route('pull-requests.show', $pullRequest) }}">#{{ $pullRequest->id }} {{ $pullRequest->title }}</a></td>
                        <td class="muted" style="text-align: right;">
                            {{ $pullRequest->review ? ($pullRequest->review->final_score !== null ? 'Nota '.$pullRequest->review->final_score : 'Review enviado') : 'Aguardando review' }}
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif
@endsection
