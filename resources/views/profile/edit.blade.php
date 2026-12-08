@extends('layouts.app')

@section('title', 'Editar perfil')

@section('content')
    <h1>Editar perfil</h1>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="card">
        @csrf
        @method('put')

        <label for="display_name">Nome de exibição</label>
        <input type="text" name="display_name" id="display_name" value="{{ old('display_name', $profile->display_name) }}" maxlength="60">

        <label for="avatar">Avatar (PNG, JPG, WEBP ou GIF)</label>
        @if ($profile->avatar_path !== null)
            <p><img src="{{ route('profile.avatar') }}" alt="Avatar atual" width="72" height="72" style="border-radius: 50%; object-fit: cover"></p>
            <div><input type="checkbox" name="remove_avatar" id="remove_avatar" value="1"> Remover o avatar</div>
        @endif
        <input type="file" name="avatar" id="avatar" accept="image/png,image/jpeg,image/webp,image/gif">

        @if ($errors->any())
            <div class="alert error">{{ implode(' ', $errors->all()) }}</div>
        @endif

        <p><button class="button" type="submit">Salvar</button></p>
    </form>
@endsection
