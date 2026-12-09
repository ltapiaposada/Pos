@extends('layouts.admin')

@section('content')
<p class="eyebrow">Mi cuenta</p>
<h1>Actualizar contraseña</h1>
<p>Confirma tu contraseña actual y define una nueva para la cuenta de Administración.</p>

<section class="panel" style="max-width:620px">
    <form method="post" action="{{ route('account.password.update') }}">
        @csrf
        @method('PUT')

        <label for="current_password">Contraseña actual</label>
        <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
        @error('current_password')<div class="error">{{ $message }}</div>@enderror

        <label for="password">Nueva contraseña</label>
        <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
        @error('password')<div class="error">{{ $message }}</div>@enderror

        <label for="password_confirmation">Confirmar nueva contraseña</label>
        <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required>

        <button class="button" style="margin-top:18px">Guardar contraseña</button>
    </form>
</section>
@endsection
