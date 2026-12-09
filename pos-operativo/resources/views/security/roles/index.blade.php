@extends('layouts.admin')

@section('content')
    @php
        $roleLabels = config('security_labels.roles', []);
        $permissionLabels = config('security_labels.permissions', []);
    @endphp

    <div class="page-header">
        <div class="page-header-row">
            <div>
                <h1 class="page-title">Roles y permisos</h1>
                <p class="page-subtitle">Crea roles para tu equipo y define qué puede hacer cada uno.</p>
            </div>
        </div>
    </div>

    <div class="panel mb-6">
        <div class="panel-body">
            <form method="POST" action="{{ route('security.roles.store') }}">
                @csrf
                <div class="flex flex-col gap-4 lg:flex-row lg:items-end">
                    <div class="w-full lg:max-w-md">
                        <label for="role-name" class="form-label">Nombre del nuevo rol</label>
                        <input id="role-name" name="name" value="{{ old('name') }}" class="input @error('name') input-error @enderror" placeholder="Ej.: Vendedor" maxlength="60" required>
                        @error('name')<p class="mt-1 text-sm text-error">{{ $message }}</p>@enderror
                    </div>
                    <button class="btn btn-primary" type="submit">Crear rol</button>
                </div>
                <p class="mt-2 text-sm text-base-content/60">Podrás asignar sus permisos ahora o guardarlo primero y configurarlos después.</p>
                <div class="mt-4 grid gap-2 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($permissions as $permission)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="permissions[]" value="{{ $permission->name }}" class="checkbox checkbox-primary" @checked(in_array($permission->name, old('permissions', []), true))>
                            <span>{{ $permissionLabels[$permission->name] ?? $permission->name }}</span>
                        </label>
                    @endforeach
                </div>
            </form>
        </div>
    </div>

    <div class="mt-6 space-y-4">
        @foreach ($roles as $role)
            <div class="panel">
                <div class="panel-body">
                    <form method="POST" action="{{ route('security.roles.update', $role) }}">
                        @csrf
                        @method('PUT')
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="text-base font-semibold">Rol: {{ $roleLabels[$role->name] ?? $role->name }}</h2>
                            @if ($role->company_id)
                                <button class="btn btn-primary btn-sm">Guardar permisos</button>
                            @else
                                <span class="text-sm text-base-content/60">Rol base</span>
                            @endif
                        </div>
                        <div class="grid gap-2 sm:grid-cols-3 lg:grid-cols-4">
                            @foreach ($permissions as $permission)
                                <label class="flex items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        name="permissions[]"
                                        value="{{ $permission->name }}"
                                        class="checkbox checkbox-primary"
                                        @disabled(! $role->company_id)
                                        @checked($role->permissions->pluck('name')->contains($permission->name))
                                    >
                                    <span>{{ $permissionLabels[$permission->name] ?? $permission->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@endsection
