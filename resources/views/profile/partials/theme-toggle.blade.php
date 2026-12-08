{{-- The "RPG mode" button (spec 8.7): switches between the neutral theme and the RPG theme. --}}
<form method="post" action="{{ route('profile.theme') }}" style="display: inline">
    @csrf
    @method('put')
    @if ($theme === \App\Enums\Theme::Rpg)
        <input type="hidden" name="theme" value="neutral">
        <button class="button secondary" type="submit">Desligar o Modo RPG</button>
    @else
        <input type="hidden" name="theme" value="rpg">
        <button class="button secondary" type="submit">Modo RPG</button>
    @endif
</form>
