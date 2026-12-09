{{-- The XP bar of the current level (spec 8.8): discreet in the neutral theme, with the numbers and the next title in the RPG mode. --}}
<div class="xp-bar" data-xp-balance="{{ $xpBar->balance }}">
    @if ($title->isRpg())
        <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px; font-size: 14px">
            <strong>{{ $xpBar->balance }}/{{ $xpBar->size }} XP</strong>
            @if ($title->next !== null)
                <span class="muted">Próximo título: {{ $title->next->icon }} {{ $title->next->name }}</span>
            @endif
        </div>
        <div style="height: 14px; border-radius: 7px; background: {{ $title->colors['border'] }}33; border: 1px solid {{ $title->colors['border'] }}; overflow: hidden">
            <div style="height: 100%; width: {{ $xpBar->percent() }}%; background: {{ $title->colors['bar'] }}"></div>
        </div>
    @else
        <div class="muted" style="font-size: 13px">Progresso no nível: {{ $xpBar->percent() }}%</div>
        <div style="height: 6px; border-radius: 3px; background: var(--color-border); overflow: hidden">
            <div style="height: 100%; width: {{ $xpBar->percent() }}%; background: {{ $title->colors['bar'] }}"></div>
        </div>
    @endif
    @if ($xpBar->isFull())
        <div class="muted" style="font-size: 13px">Barra cheia: a prova de nível está liberada.</div>
    @endif
</div>
