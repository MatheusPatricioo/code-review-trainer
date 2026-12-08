@extends('layouts.app')

@section('title', 'PR #'.$pullRequest->id)

@php
    $files = $pullRequest->files();
    $commentableFiles = array_values(array_filter($files, fn ($file) => $file->status !== 'deleted'));
    $statusLabels = ['added' => 'novo', 'modified' => 'modificado', 'deleted' => 'apagado'];
@endphp

@section('content')
    <div class="card">
        <h2>#{{ $pullRequest->id }} {{ $pullRequest->title }}</h2>
        <p style="white-space: pre-wrap;">{{ $pullRequest->description }}</p>
        <p class="muted">{{ count($files) }} {{ count($files) === 1 ? 'arquivo' : 'arquivos' }} · {{ $pullRequest->domain }} / {{ $pullRequest->topic }}</p>
    </div>

    @if (! $review)
        @foreach ($files as $file)
            <div class="pull-request-file" data-file="{{ $file->path }}">
                <h3><code>{{ $file->path }}</code> <span class="muted">({{ $statusLabels[$file->status] ?? $file->status }})</span></h3>
                @if ($file->status === 'deleted')
                    <details>
                        <summary class="muted">Conteúdo apagado</summary>
                        <x-code-block :code="$file->before" />
                    </details>
                @else
                    <x-code-block :code="$file->after" />
                @endif
            </div>
        @endforeach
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
                        <select name="comments[{{ $index }}][file]">
                            @foreach ($commentableFiles as $file)
                                <option value="{{ $file->path }}" @selected(($comment['file'] ?? '') === $file->path)>{{ $file->path }}</option>
                            @endforeach
                        </select>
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

        <template id="comment-template">
            <div class="comment-row" style="display: flex; gap: 8px; margin-bottom: 8px;">
                <select data-field="file">
                    @foreach ($commentableFiles as $file)
                        <option value="{{ $file->path }}">{{ $file->path }}</option>
                    @endforeach
                </select>
                <input type="number" data-field="line" placeholder="Linha" style="width: 90px;">
                <textarea data-field="body" rows="2" placeholder="O que está errado e por quê"></textarea>
            </div>
        </template>

        <script>
            const commentsContainer = document.getElementById('comments');
            const commentTemplate = document.getElementById('comment-template');
            let nextIndex = {{ count(old('comments', [])) }};

            function addComment(file, line) {
                const row = commentTemplate.content.firstElementChild.cloneNode(true);
                row.querySelectorAll('[data-field]').forEach((field) => {
                    field.name = `comments[${nextIndex}][${field.dataset.field}]`;
                });
                if (file) {
                    row.querySelector('[data-field="file"]').value = file;
                }
                row.querySelector('[data-field="line"]').value = line ?? '';
                commentsContainer.appendChild(row);
                nextIndex++;
                row.querySelector(line ? 'textarea' : 'input').focus();
            }

            document.getElementById('add-comment').addEventListener('click', () => addComment(null, null));
            document.querySelectorAll('.pull-request-file .code td.line-number').forEach((cell) => {
                const fileBlock = cell.closest('.pull-request-file');
                if (fileBlock.querySelector('details')) {
                    return;
                }
                cell.style.cursor = 'pointer';
                cell.addEventListener('click', () => addComment(fileBlock.dataset.file, cell.textContent.trim()));
            });
        </script>
    @else
        <div @class(['alert', 'success' => (float) $review->score >= 7, 'error' => (float) $review->score < 7])>
            <strong style="font-size: 20px;">Nota {{ $review->score }} / 10</strong><br>
            Problemas encontrados: {{ $review->issues_found }} de {{ $review->issues_total }} ·
            Falsos positivos: {{ $review->false_positives }} ·
            Veredito: {{ $review->verdict->label() }} ({{ $review->verdict_correct ? 'certo' : 'errado' }})
        </div>

        @foreach ($commentableFiles as $file)
            @php
                $issueLines = collect($answerKey->issues)
                    ->filter(fn ($issue) => $issue->file === $file->path)
                    ->flatMap(fn ($issue) => range($issue->lines->start, $issue->lines->end))
                    ->all();
            @endphp
            <h3><code>{{ $file->path }}</code> <span class="muted">({{ $statusLabels[$file->status] ?? $file->status }})</span></h3>
            <x-code-block :code="$file->after" :highlighted-lines="$issueLines" />
        @endforeach
        <p class="muted">Linhas em amarelo: problemas do gabarito.</p>

        <div class="card">
            <h3>Seus comentários</h3>
            @forelse ($review->comments as $comment)
                <div style="border-top: 1px solid #d0d7de; padding: 8px 0;">
                    <strong>{{ $comment['file'] ?? '' }}:{{ $comment['line'] }}</strong> · {{ \App\Enums\CommentResult::from($comment['result'])->label() }}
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
                    <strong>{{ $issue->file }}:{{ $issue->lines->label() }} · {{ $issue->title }}</strong> ({{ $issue->severity->value }})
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
                    <p><strong>{{ $alternative->file }}:{{ $alternative->lines->label() }}:</strong> {{ $alternative->explanation }}</p>
                @endforeach
            @endif

            <p class="muted">Gerado por {{ $pullRequest->generated_by }} · validado por {{ $pullRequest->validated_by }}</p>
        </div>

        <form method="post" action="{{ route('pull-requests.store') }}" data-loading>
            @csrf
            <button class="button" type="submit">Próximo PR</button>
            <span class="loading muted">Buscando um PR pronto...</span>
        </form>
    @endif
@endsection
