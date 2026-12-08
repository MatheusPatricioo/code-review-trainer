@extends('layouts.app')

@section('title', 'Configurações')

@section('content')
    <h1>Configurações de treino</h1>

    <div class="card">
        <h2>Tema</h2>
        <p class="muted">O tema neutro é o padrão. O Modo RPG troca os títulos, as cores e mostra a barra de experiência completa.</p>
        @include('profile.partials.theme-toggle', ['theme' => $profile->theme])
    </div>

    <div class="card">
        <h2>Nivelamento</h2>
        <p class="muted">Do currículo só fica salva a lista técnica (tecnologias, tempo, nível declarado e tipo de atuação). O resultado do nivelamento continua.</p>
        <a class="button secondary" href="{{ route('placement.index') }}">Fazer o nivelamento</a>
        <form method="post" action="{{ route('placement.technical-lists.destroy') }}" style="display: inline">
            @csrf
            @method('delete')
            <button class="button danger" type="submit">Apagar a lista técnica</button>
        </form>
    </div>

    <form method="post" action="{{ route('settings.update') }}" class="card">
        @csrf
        @method('put')

        <p class="muted">Trilha: principal. A trilha Dev IA chega numa próxima versão.</p>

        <label>Modo</label>
        @foreach ($modes as $mode)
            <div>
                <input type="radio" name="mode" id="mode-{{ $mode->value }}" value="{{ $mode->value }}" @checked($settings->mode === $mode)>
                {{ $mode->value === 'recommended' ? 'Recomendado: a dificuldade e o nível se ajustam sozinhos' : 'Manual: nível e dificuldade ficam como eu escolher' }}
            </div>
        @endforeach

        <label for="level">Nível atual</label>
        <select name="level" id="level">
            @foreach ($levels as $level)
                <option value="{{ $level->value }}" @selected($settings->currentLevel() === $level)>{{ $level->value }}</option>
            @endforeach
        </select>
        <p class="muted">Dá para começar direto em qualquer nível, também no modo recomendado.</p>

        <label for="difficulty">Dificuldade dentro do nível ({{ $difficulty['min'] }} a {{ $difficulty['max'] }})</label>
        <input type="number" name="difficulty" id="difficulty" value="{{ $settings->difficulty }}" min="{{ $difficulty['min'] }}" max="{{ $difficulty['max'] }}" style="width: 120px">

        <label>Modo foco (vazio: todos os domínios)</label>
        @foreach ($domains as $domain)
            <div>
                <input type="checkbox" name="focus_domains[]" id="focus-{{ $domain }}" value="{{ $domain }}" @checked(in_array($domain, $settings->focus_domains, true))>
                {{ $domain }}
            </div>
        @endforeach

        @if ($errors->any())
            <div class="alert error">{{ implode(' ', $errors->all()) }}</div>
        @endif

        <p><button class="button" type="submit">Salvar</button></p>
    </form>
@endsection
