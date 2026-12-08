{{-- My title next to the name (spec 8.7). In the RPG mode: the icon, the theme colors and an animation when I move up. --}}
<style>
    .title-badge { display: inline-flex; align-items: center; gap: 6px; padding: 2px 10px; border-radius: 999px; border: 1px solid {{ $title->colors['border'] }}; color: {{ $title->colors['primary'] }}; font-weight: 600; font-size: 14px; }
    .title-badge.rpg { border-width: 2px; box-shadow: 0 0 0 2px {{ $title->colors['accent'] }}33; }
    .title-badge.moved-up { animation: title-up 1.6s ease-out 2; }
    @keyframes title-up { 0% { transform: scale(1); } 30% { transform: scale(1.25); box-shadow: 0 0 16px {{ $title->colors['accent'] }}; } 100% { transform: scale(1); } }
    @media (prefers-reduced-motion: reduce) { .title-badge.moved-up { animation: none; } }
</style>
<span class="title-badge @if ($title->isRpg()) rpg @endif @if ($title->justMovedUp) moved-up @endif" data-title-position="{{ $title->current->position->value }}">
    @if ($title->isRpg() && $title->current->icon !== null)<span aria-hidden="true">{{ $title->current->icon }}</span>@endif
    {{ $title->current->name }}
</span>
@if ($title->justMovedUp)
    <span class="muted">Novo título!</span>
@endif
