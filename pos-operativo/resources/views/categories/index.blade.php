@extends('layouts.admin')

@section('content')
    <div class="page-header">
        <div class="page-header-row">
            <div>
                <h1 class="page-title">Categorias</h1>
                <p class="page-subtitle">Organiza tus productos</p>
            </div>
            <div class="page-actions">
                <a href="{{ route('categories.create') }}" class="btn btn-primary btn-sm">Nueva</a>
            </div>
        </div>
    </div>

    <div class="mt-6 panel">
        <div class="panel-body">
            <div class="space-y-3 md:hidden">
                @forelse ($categories as $category)
                    <article class="surface-muted rounded-2xl p-4">
                        <p class="text-sm font-semibold">{{ $category->name }}</p>
                        <p class="mt-1 text-xs text-base-content/60">Padre: {{ $category->parent?->name ?? '-' }}</p>
                        <div class="mt-3 actions">
                            <a href="{{ route('categories.edit', $category) }}" class="edit-icon" aria-label="Editar" title="Editar"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                            <form action="{{ route('categories.destroy', $category) }}" method="POST" class="inline">
                                @csrf
                                @method('DELETE')
                                <button class="delete-icon" data-confirm="Eliminar categoria?" aria-label="Eliminar categoría" title="Eliminar categoría"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-base-300 bg-base-100 p-5 text-center text-sm text-base-content/60">Sin registros</div>
                @endforelse
            </div>

            <div class="overflow-x-auto hidden md:block">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Padre</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($categories as $category)
                            <tr>
                                <td>{{ $category->name }}</td>
                                <td>{{ $category->parent?->name ?? '-' }}</td>
                                <td class="text-right">
                                    <div class="actions">
                                        <a href="{{ route('categories.edit', $category) }}" class="edit-icon" aria-label="Editar" title="Editar"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                                        <form action="{{ route('categories.destroy', $category) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button class="delete-icon" data-confirm="Eliminar categoria?" aria-label="Eliminar categoría" title="Eliminar categoría"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-base-content/60">Sin registros</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-4">
        {{ $categories->links() }}
    </div>
@endsection
