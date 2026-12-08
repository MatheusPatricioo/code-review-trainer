{{-- The step-by-step of the real run (from the code-runner trace): what made the answer what it is. --}}
@php($codeLines = explode("\n", $exercise->code))

<table class="steps">
    <tr><th>Passo</th><th>Linha</th><th>Código</th><th>Variáveis depois da linha</th></tr>
    @foreach ($trace->steps as $index => $step)
        <tr @class(['highlight' => in_array($step->line, $highlightedLines, true)])>
            <td>{{ $index + 1 }}</td>
            <td>{{ $step->line }}</td>
            <td><code>{{ str_repeat('· ', $step->depth - 1) }}{{ trim($codeLines[$step->line - 1] ?? '') }}</code></td>
            <td>
                @foreach ($step->variables as $name => $value)
                    <code>${{ $name }} = {{ $value }}</code>@if (! $loop->last), @endif
                @endforeach
            </td>
        </tr>
    @endforeach
</table>

@if ($trace->truncated)
    <p class="muted">O passo a passo foi cortado em {{ count($trace->steps) }} passos.</p>
@endif
<p class="muted">Em <code>if</code>, loops e <code>return</code>, os valores são os do momento em que a linha foi alcançada.</p>
