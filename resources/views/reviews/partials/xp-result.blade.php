{{-- "+40 XP", "−20 XP" or "0 XP (neutro)" on the review result (spec 8.8), with a short animation and the reason. --}}
<style>
    .xp-result { display: inline-block; font-weight: 700; font-size: 18px; animation: xp-pop 0.9s ease-out; }
    .xp-result.gain { color: #1a7f37; }
    .xp-result.loss { color: #cf222e; }
    .xp-result.neutral { color: #656d76; }
    @keyframes xp-pop { 0% { transform: translateY(8px); opacity: 0; } 60% { transform: translateY(-4px); opacity: 1; } 100% { transform: translateY(0); } }
    @media (prefers-reduced-motion: reduce) { .xp-result { animation: none; } }
</style>
<div class="card">
    @if ($xpTransaction->amount > 0)
        <span class="xp-result gain">+{{ $xpTransaction->amount }} XP</span>
    @elseif ($xpTransaction->amount < 0)
        <span class="xp-result loss">−{{ abs($xpTransaction->amount) }} XP</span>
    @else
        <span class="xp-result neutral">0 XP (neutro)</span>
    @endif
    <span class="muted">
        {{ $xpTransaction->reason->label() }}@if ($xpTransaction->bonus > 0), com bônus de {{ $xpTransaction->bonus }} XP por aprovar um PR bom sem inventar problema @endif.
        Saldo no nível: {{ $xpTransaction->balance_after }} XP.
    </span>
</div>
