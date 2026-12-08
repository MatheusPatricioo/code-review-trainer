@extends('layouts.app')

@section('title', 'PR #'.$pullRequest->id)

@section('content')
    <div class="card">
        <h2>#{{ $pullRequest->id }} {{ $pullRequest->title }}</h2>
        <p style="white-space: pre-wrap;">{{ $pullRequest->description }}</p>
        <p class="muted">{{ $pullRequest->files()[0]->path }}</p>
    </div>

    @if (! $review)
        <x-code-block :code="$pullRequest->files()[0]->after" />
        <p class="muted">Clique no número de uma linha para comentar nela.</p>

        <form method="post" action="{{ route('reviews.store', $pullRequest) }}" class="card" data-loading>
            @csrf
            <h3>Comentários</h3>

            @if ($errors->any())
                <div class="alert error">
                    @foreach ($errors->all() as $message) <div>{{ $message }}</div> @endforeach
                </div>
            @endif

            <div id="comments">
                @foreach (old('comments', []) as $index => $comment)
                    <div class="comment-row" style="display: flex; gap: 8px; margin-bottom: 8px;">
                        <input type="number" name="comments[{{ $index }}][line]" value="{{ $comment['line'] ?? '' }}" placeholder="Linha" style="width: 90px;">
                        <textarea name="comments[{{ $index }}][body]" rows="2" placeholder="O que está errado e por quê">{{ $comment['body'] ?? '' }}</textarea>
                    </div>
                @endforeach
            </div>

            <p><button type="button" class="button secondary" id="add-comment">Adicionar comentário</button></p>

            <p>
                <button class="button" type="submit" name="verdict" value="approve">Aprovar</button>
                <button class="button danger" type="submit" name="verdict" value="request_changes">Pedir mudanças</button>
                <span class="loading muted">Avaliando o review...</span>
            </p>
        </form>

        <script>
            const commentsContainer = document.getElementById('comments');
            let nextIndex = {{ count(old('comments', [])) }};

            function addComment(line) {
                const row = document.createElement('div');
                row.className = 'comment-row';
                row.style.cssText = 'display: flex; gap: 8px; margin-bottom: 8px;';
                row.innerHTML = `<input type="number" name="comments[${nextIndex}][line]" placeholder="Linha" style="width: 90px;">`
                    + `<textarea name="comments[${nextIndex}][body]" rows="2" placeholder="O que está errado e por quê"></textarea>`;
                row.querySelector('input').value = line ?? '';
                commentsContainer.appendChild(row);
                nextIndex++;
                row.querySelector(line ? 'textarea' : 'input').focus();
            }

            document.getElementById('add-comment').addEventListener('click', () => addComment(null));
            document.querySelectorAll('.code td.line-number').forEach((cell) => {
                cell.style.cursor = 'pointer';
                cell.addEventListener('click', () => addComment(cell.textContent.trim()));
            });
        </script>
    @else
        @php
            $issueLines = collect($answerKey->issues)->flatMap(fn ($issue) => range($issue->lines->start, $issue->lines->end))->all();
        @endphp

        <div @class(['alert', 'success' => (float) $review->score >= 7, 'error' => (float) $review->score < 7])>
            <strong style="font-size: 20px;">Nota {{ $review->score }} / 10</strong><br>
            Problemas encontrados: {{ $review->issues_found }} de {{ $review->issues_total }} ·
            Falsos positivos: {{ $review->false_positives }} ·
            Veredito: {{ $review->verdict->label() }} ({{ $review->verdict_correct ? 'certo' : 'errado' }})
        </div>

        <x-code-block :code="$pullRequest->files()[0]->after" :highlighted-lines="$issueLines" />
        <p class="muted">Linhas em amarelo: problemas do gabarito.</p>

        <div class="card">
            <h3>Seus comentários</h3>
            @forelse ($review->comments as $comment)
                <div style="border-top: 1px solid #d0d7de; padding: 8px 0;">
                    <strong>Linha {{ $comment['line'] }}</strong> · {{ \App\Enums\CommentResult::from($comment['result'])->label() }}
                    <pre class="inline">{{ $comment['body'] }}</pre>
                    @if ($comment['feedback'] !== '')
                        <p class="muted">{{ $comment['feedback'] }}</p>
                    @endif
                </div>
            @empty
                <p class="muted">Nenhum comentário.</p>
            @endforelse
        </div>

        <div class="card">
            <h3>Gabarito</h3>
            @forelse ($answerKey->issues as $issue)
                <div style="border-top: 1px solid #d0d7de; padding: 8px 0;">
                    <strong>Linhas {{ $issue->lines->label() }} · {{ $issue->title }}</strong> ({{ $issue->severity->value }})
                    <p>{{ $issue->explanation }}</p>
                    @if ($issue->fix !== '')
                        <p><strong>Correção:</strong> {{ $issue->fix }}</p>
                    @endif
                </div>
            @empty
                <p>Este PR não tinha problema: o certo era aprovar sem apontar nada.</p>
            @endforelse

            @if ($answerKey->acceptableAlternatives !== [])
                <h4>Observações aceitáveis</h4>
                @foreach ($answerKey->acceptableAlternatives as $alternative)
                    <p><strong>Linhas {{ $alternative->lines->label() }}:</strong> {{ $alternative->explanation }}</p>
                @endforeach
            @endif

            <p class="muted">Gerado por {{ $pullRequest->generated_by }} · validado por {{ $pullRequest->validated_by }}</p>
        </div>

        <form method="post" action="{{ route('pull-requests.store') }}" data-loading>
            @csrf
            <button class="button" type="submit">Próximo PR</button>
            <span class="loading muted">Gerando e validando...</span>
        </form>
    @endif
@endsection
