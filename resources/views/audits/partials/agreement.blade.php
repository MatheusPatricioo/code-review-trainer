@php($percent = fn ($rate) => $rate === null ? '—' : round($rate * 100).'%')
<p><strong>Geral:</strong> {{ $percent($report->overall->rate) }} ({{ $report->overall->count }} auditoria(s))</p>
@if ($report->overall->count > 0)
    <table class="data">
        <tr><th>Nível</th><th>Concordância</th><th>Auditorias</th></tr>
        @foreach ($report->byLevel as $level => $rate)
            <tr><td>{{ $level }}</td><td>{{ $percent($rate->rate) }}</td><td>{{ $rate->count }}</td></tr>
        @endforeach
    </table>
    <table class="data">
        <tr><th>Domínio</th><th>Concordância</th><th>Auditorias</th></tr>
        @foreach ($report->byDomain as $domain => $rate)
            <tr><td>{{ $domain }}</td><td>{{ $percent($rate->rate) }}</td><td>{{ $rate->count }}</td></tr>
        @endforeach
    </table>
@endif
