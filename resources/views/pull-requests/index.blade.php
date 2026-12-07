@extends('layouts.app')

@section('title', 'Review')

@section('content')
    <div class="card">
        <h2>Review</h2>
        <p>Um PR pequeno, de um arquivo. Pode ter problema ou não: comente as linhas com problema e decida.</p>

        <form method="post" action="{{ route('pull-requests.store') }}" data-loading>
            @csrf
            <button class="button" type="submit">Gerar PR</button>
            <span class="loading muted">Gerando e validando o PR com dois modelos, pode levar alguns minutos...</span>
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
                            {{ $pullRequest->review ? 'Nota '.$pullRequest->review->score : 'Aguardando review' }}
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif
@endsection
