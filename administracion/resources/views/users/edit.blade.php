@extends('layouts.admin')
@section('content')
    <p class="eyebrow">{{ $company->name }}</p>
    <h1>Editar usuario</h1>
    <p>{{ $user['email'] }}</p>

    <section class="panel" style="max-width:700px">
        <form method="post" action="{{ route('users.update', [$company, $user['id']]) }}">
            @csrf
            @method('PUT')
            <label for="user-name">Nombre</label>
            <input id="user-name" name="name" value="{{ old('name', $user['name']) }}" required>
            <label for="user-email">Correo</label>
            <input id="user-email" name="email" type="email" value="{{ old('email', $user['email']) }}" required>
            @error('email')<div class="error">{{ $message }}</div>@enderror
            <label for="user-status">Estado</label>
            <select id="user-status" name="is_active">
                <option value="1" @selected(old('is_active', $user['is_active']))>Activo</option>
                <option value="0" @selected(! old('is_active', $user['is_active']))>Inactivo</option>
            </select>
            <div style="margin-top:18px">
                <button class="button" type="submit">Guardar usuario</button>
            </div>
        </form>
    </section>

    <section class="panel" style="max-width:700px;margin-top:18px" aria-labelledby="user-password-title">
        <h2 id="user-password-title">Contraseña del POS</h2>
        <form method="post" action="{{ route('users.password.update', [$company, $user['id']]) }}">
            @csrf
            @method('PUT')
            <label for="user-password">Nueva contraseña</label>
            <input id="user-password" name="password" type="password" autocomplete="new-password" minlength="8" required>
            <label for="user-password-confirmation">Confirmar nueva contraseña</label>
            <input id="user-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
            @error('password')<div class="error" role="alert">{{ $message }}</div>@enderror
            <div style="margin-top:18px">
                <button class="button" type="submit">Actualizar contraseña</button>
            </div>
        </form>

        <form method="post" action="{{ route('users.password-reset', [$company, $user['id']]) }}" style="margin-top:18px">
            @csrf
            <p class="sub">Envía un enlace a {{ $user['email'] }} para que el usuario elija su contraseña.</p>
            <button class="button light" type="submit">Enviar cambio de contraseña</button>
        </form>
    </section>
@endsection
