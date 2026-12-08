<div class="comment-row" style="border-top: 1px solid #d0d7de; padding: 8px 0;">
    <div style="display: flex; gap: 8px; margin-bottom: 6px; align-items: center;">
        <select name="comments[{{ $index }}][file]" data-field="file">
            @foreach ($commentableFiles as $file)
                <option value="{{ $file->path }}" @selected(($comment['file'] ?? '') === $file->path)>{{ $file->path }}</option>
            @endforeach
        </select>
        <input type="number" name="comments[{{ $index }}][line_start]" data-field="line_start" value="{{ $comment['line_start'] ?? '' }}" placeholder="De" style="width: 70px;">
        <input type="number" name="comments[{{ $index }}][line_end]" data-field="line_end" value="{{ $comment['line_end'] ?? '' }}" placeholder="Até" style="width: 70px;">
        <select name="comments[{{ $index }}][severity]" data-field="severity">
            @foreach ($severities as $severity)
                <option value="{{ $severity->value }}" @selected(($comment['severity'] ?? 'major') === $severity->value)>{{ $severity->value }}</option>
            @endforeach
        </select>
        <button type="button" class="button secondary" data-remove-comment>Remover</button>
    </div>
    <textarea name="comments[{{ $index }}][body]" data-field="body" rows="2" style="width: 100%;" placeholder="O que está errado e por quê">{{ $comment['body'] ?? '' }}</textarea>
    <textarea name="comments[{{ $index }}][suggested_fix]" data-field="suggested_fix" rows="2" style="width: 100%;" placeholder="Correção sugerida (opcional)">{{ $comment['suggested_fix'] ?? '' }}</textarea>
</div>
