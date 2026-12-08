{{-- The automatic check: syntax, then the hidden tests (or, for write_test, my test against the buggy and fixed code). --}}
<div @class(['alert', 'success' => $checkResult->passed(), 'error' => ! $checkResult->passed()])>
    <strong>{{ $checkResult->syntaxOk ? 'Sintaxe OK.' : 'Erro de sintaxe.' }}</strong>
    {{ $checkResult->message }}
    @if ($checkResult->output !== '')
        <pre class="inline">{{ $checkResult->output }}</pre>
    @endif
</div>
