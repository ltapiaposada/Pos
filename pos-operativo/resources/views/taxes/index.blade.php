@extends('layouts.admin')

@section('content')
    <div class="page-header">
        <div class="page-header-row">
            <div>
                <h1 class="page-title">Impuestos</h1>
                <p class="page-subtitle">Crea y administra los impuestos de esta compañía.</p>
            </div>
            <div class="page-actions">
                <a href="{{ route('taxes.create') }}" class="btn btn-primary btn-sm">Nuevo impuesto</a>
            </div>
        </div>
    </div>

    <div class="mt-6 panel">
        <div class="panel-body">
            <div class="space-y-3 md:hidden">
                @forelse ($taxes as $tax)
                    <article class="surface-muted rounded-2xl p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold">{{ $tax->name }}</p>
                                <p class="mt-1 text-sm text-base-content/60">{{ number_format((float) $tax->rate, 2) }}% · {{ $tax->products_count }} producto(s)</p>
                            </div>
                            <span class="badge {{ $tax->is_active ? 'badge-success' : 'badge-ghost' }}">{{ $tax->is_active ? 'Activo' : 'Inactivo' }}</span>
                        </div>
                        <div class="mt-3 actions">
                            <a href="{{ route('taxes.edit', $tax) }}" class="edit-icon" aria-label="Editar" title="Editar"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                            @if ($tax->products_count === 0)
                                <form action="{{ route('taxes.destroy', $tax) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button class="delete-icon" data-confirm="¿Eliminar este impuesto?" aria-label="Eliminar impuesto" title="Eliminar impuesto"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                                </form>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-base-300 bg-base-100 p-5 text-center text-sm text-base-content/60">Aún no hay impuestos.</div>
                @endforelse
            </div>

            <div class="hidden overflow-x-auto md:block">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Tasa</th>
                            <th>Productos</th>
                            <th>Estado</th>
                            <th class="text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($taxes as $tax)
                            <tr>
                                <td class="font-medium">{{ $tax->name }}</td>
                                <td>{{ number_format((float) $tax->rate, 2) }}%</td>
                                <td>{{ $tax->products_count }}</td>
                                <td><span class="badge {{ $tax->is_active ? 'badge-success' : 'badge-ghost' }}">{{ $tax->is_active ? 'Activo' : 'Inactivo' }}</span></td>
                                <td class="text-right">
                                    <div class="actions justify-end">
                                        <a href="{{ route('taxes.edit', $tax) }}" class="edit-icon" aria-label="Editar" title="Editar"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                                        @if ($tax->products_count === 0)
                                            <form action="{{ route('taxes.destroy', $tax) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button class="delete-icon" data-confirm="¿Eliminar este impuesto?" aria-label="Eliminar impuesto" title="Eliminar impuesto"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-base-content/60">Aún no hay impuestos.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-4">{{ $taxes->links() }}</div>
@endsection
