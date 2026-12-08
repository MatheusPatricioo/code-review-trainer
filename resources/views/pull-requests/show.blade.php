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
        <p class="muted">{{ count($files) }} {{ count($files) === 1 ? 'arquivo' : 'arquivos' }} · {{ $pullRequest->domain }} / {{ $pullRequest->topic }} · tempo: <span id="timer">0:00</span></p>
    </div>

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
    <p class="muted">Clique no número de uma linha para comentar nela. Com Shift + clique, o último comentário passa a cobrir o trecho até essa linha.</p>

    <form method="post" action="{{ route('reviews.store', $pullRequest) }}" class="card" id="review-form" data-loading>
        @csrf
        <input type="hidden" name="time_spent_seconds" id="time-spent" value="{{ old('time_spent_seconds', 0) }}">
        <h3>Comentários</h3>

        @if ($errors->any())
            <div class="alert error">
                @foreach ($errors->all() as $message) <div>{{ $message }}</div> @endforeach
            </div>
        @endif

        <div id="comments">
            @foreach (old('comments', []) as $index => $comment)
                @include('pull-requests.partials.comment-row', ['index' => $index, 'comment' => $comment])
            @endforeach
        </div>

        <p><button type="button" class="button secondary" id="add-comment">Adicionar comentário</button></p>

        <h3>Comentário geral</h3>
        <textarea name="general_comment" rows="3" style="width: 100%;" placeholder="Resuma o que é mais importante corrigir (obrigatório para Request changes)">{{ old('general_comment') }}</textarea>

        <p>
            @foreach ($actions as $action)
                <button type="submit" name="action" value="{{ $action->value }}" @class(['button', 'danger' => $action === \App\Enums\ReviewAction::RequestChanges, 'secondary' => $action === \App\Enums\ReviewAction::Comment])>{{ $action->label() }}</button>
            @endforeach
            <span class="loading muted">Enviando...</span>
        </p>
    </form>

    <template id="comment-template">
        @include('pull-requests.partials.comment-row', ['index' => '__INDEX__', 'comment' => []])
    </template>

    <script>
        const commentsContainer = document.getElementById('comments');
        const commentTemplate = document.getElementById('comment-template').innerHTML;
        let nextIndex = {{ count(old('comments', [])) }};

        function addComment(file, line) {
            const wrapper = document.createElement('div');
            wrapper.innerHTML = commentTemplate.replaceAll('__INDEX__', nextIndex).trim();
            const row = wrapper.firstElementChild;
            if (file) {
                row.querySelector('[data-field="file"]').value = file;
            }
            row.querySelector('[data-field="line_start"]').value = line ?? '';
            row.querySelector('[data-field="line_end"]').value = line ?? '';
            commentsContainer.appendChild(row);
            nextIndex++;
            row.querySelector(line ? 'textarea' : 'input').focus();
        }

        function extendLastComment(file, line) {
            const rows = commentsContainer.querySelectorAll('.comment-row');
            const lastRow = rows[rows.length - 1];
            if (!lastRow || lastRow.querySelector('[data-field="file"]').value !== file) {
                addComment(file, line);
                return;
            }
            const start = lastRow.querySelector('[data-field="line_start"]');
            const end = lastRow.querySelector('[data-field="line_end"]');
            const lines = [Number(start.value), Number(end.value), Number(line)].filter((value) => value > 0);
            start.value = Math.min(...lines);
            end.value = Math.max(...lines);
        }

        commentsContainer.addEventListener('click', (event) => {
            if (event.target.matches('[data-remove-comment]')) {
                event.target.closest('.comment-row').remove();
            }
        });

        document.getElementById('add-comment').addEventListener('click', () => addComment(null, null));
        document.querySelectorAll('.pull-request-file .code td.line-number').forEach((cell) => {
            const fileBlock = cell.closest('.pull-request-file');
            if (fileBlock.querySelector('details')) {
                return;
            }
            cell.style.cursor = 'pointer';
            cell.addEventListener('click', (event) => {
                const line = cell.textContent.trim();
                event.shiftKey ? extendLastComment(fileBlock.dataset.file, line) : addComment(fileBlock.dataset.file, line);
            });
        });

        // Review timer (spec, section 6.1): time without any interaction for longer than the idle limit does not count.
        const idleLimitSeconds = {{ (int) config('review.idle_limit_seconds') }};
        const timeSpentField = document.getElementById('time-spent');
        const timerLabel = document.getElementById('timer');
        let activeSeconds = Number(timeSpentField.value) || 0;
        let lastInteraction = Date.now();

        ['mousemove', 'keydown', 'scroll', 'click'].forEach((eventName) => {
            document.addEventListener(eventName, () => { lastInteraction = Date.now(); }, { passive: true });
        });

        setInterval(() => {
            const idleSeconds = (Date.now() - lastInteraction) / 1000;
            if (document.visibilityState === 'visible' && idleSeconds < idleLimitSeconds) {
                activeSeconds++;
                timeSpentField.value = activeSeconds;
                timerLabel.textContent = `${Math.floor(activeSeconds / 60)}:${String(activeSeconds % 60).padStart(2, '0')}`;
            }
        }, 1000);
    </script>
@endsection
