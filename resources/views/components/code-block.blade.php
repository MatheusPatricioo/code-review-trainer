@props(['code', 'highlightedLines' => []])

<div class="code">
    <table>
        @foreach (explode("\n", $code) as $index => $line)
            <tr @class(['highlight' => in_array($index + 1, $highlightedLines, true)])>
                <td class="line-number">{{ $index + 1 }}</td>
                <td>{{ $line }}</td>
            </tr>
        @endforeach
    </table>
</div>
