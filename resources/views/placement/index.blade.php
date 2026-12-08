@extends('layouts.app')

@section('title', 'Nivelamento')

@section('content')
    <h1>Nivelamento</h1>
    <p>Como num curso de idioma: em vez de começar do nível mais baixo, o treino começa onde você está de verdade.</p>

    @if ($latest !== null && ! in_array($latest->status, [\App\Enums\PlacementStatus::Completed, \App\Enums\PlacementStatus::Skipped], true))
        <div class="alert">Há um nivelamento em andamento. <a href="{{ route('placement.show', $latest) }}">Continuar</a></div>
    @endif

    <div class="card">
        <h2>1. Enviar o currículo</h2>
        <p>PDF ou DOCX. O texto é lido <strong>só nesta máquina</strong>, pelo modelo local, e o arquivo é apagado logo depois.
            Saem dele apenas os dados técnicos (tecnologias, tempo de experiência, nível declarado e tipo de atuação), que você confere antes de seguir.
            Nome, contato, empresas, datas e qualquer outro dado pessoal são descartados.</p>
        <form method="post" action="{{ route('placement.resume') }}" enctype="multipart/form-data" data-loading>
            @csrf
            <input type="file" name="resume" accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
            <button class="button" type="submit">Enviar</button>
            <span class="loading muted">Enviando...</span>
        </form>
        @error('resume')
            <div class="alert error">{{ $message }}</div>
        @enderror
    </div>

    <div class="card">
        <h2>2. Ou informar as tecnologias na mão</h2>
        <form method="post" action="{{ route('placement.manual') }}">
            @csrf
            <button class="button secondary" type="submit">Preencher a lista técnica</button>
        </form>
    </div>

    <div class="card">
        <h2>3. Ou pular o nivelamento</h2>
        <p class="muted">Escolha onde começar. Quem não sabe por onde começar começa pela Leitura.</p>
        <form method="post" action="{{ route('placement.skip') }}">
            @csrf
            <select name="level">
                @foreach ($levels as $level)
                    <option value="{{ $level->value }}" @selected($level === \App\Enums\Level::Reading)>{{ $level->value }}</option>
                @endforeach
            </select>
            <button class="button secondary" type="submit">Começar neste nível</button>
        </form>
    </div>
@endsection
