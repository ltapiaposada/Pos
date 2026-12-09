@extends('layouts.admin')

@section('content')
    <div class="page-header">
        <div class="page-header-row">
            <div>
                <h1 class="page-title">Cajas de la empresa</h1>
                <p class="page-subtitle">Consulta las aperturas, los cierres y las diferencias de todos los cajeros.</p>
            </div>
            @can('open_cash_register')
                <a href="{{ route('cash-register.index') }}" class="btn btn-outline">Mi caja</a>
            @endcan
        </div>
    </div>

    <div class="panel mt-6">
        <div class="panel-body">
            <form action="{{ route('cash-register.overview') }}" method="GET" class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="cash-branch" class="field-label">Sucursal</label>
                    <select id="cash-branch" name="branch_id" class="select select-bordered w-full">
                        <option value="">Todas las sucursales</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected(($filters['branch_id'] ?? null) == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="cash-user" class="field-label">Usuario</label>
                    <select id="cash-user" name="user_id" class="select select-bordered w-full">
                        <option value="">Todos los usuarios</option>
                        @foreach ($cashiers as $cashier)
                            <option value="{{ $cashier->id }}" @selected(($filters['user_id'] ?? null) == $cashier->id)>{{ $cashier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="cash-status" class="field-label">Estado</label>
                    <select id="cash-status" name="status" class="select select-bordered w-full">
                        <option value="">Todos los estados</option>
                        <option value="open" @selected(($filters['status'] ?? null) === 'open')>Abiertas</option>
                        <option value="closed" @selected(($filters['status'] ?? null) === 'closed')>Cerradas</option>
                    </select>
                </div>
                <button class="btn btn-primary">Filtrar</button>
                @if (array_filter($filters))
                    <a href="{{ route('cash-register.overview') }}" class="btn btn-outline">Limpiar filtros</a>
                @endif
            </form>

            <div class="mt-4 overflow-x-auto">
                <table class="table table-stack w-full" aria-label="Sesiones de caja de la empresa">
                    <thead>
                        <tr>
                            <th scope="col">Usuario y sucursal</th>
                            <th scope="col">Estado</th>
                            <th scope="col">Apertura</th>
                            <th scope="col">Cierre</th>
                            <th scope="col" class="text-end">Fondo inicial</th>
                            <th scope="col" class="text-end">Efectivo esperado</th>
                            <th scope="col" class="text-end">Efectivo contado</th>
                            <th scope="col" class="text-end">Diferencia</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sessions as $session)
                            <tr>
                                <td>
                                    <div class="font-semibold">{{ $session->user?->name ?? 'Usuario no disponible' }}</div>
                                    <div class="text-xs text-base-content/60">{{ $session->branch?->name ?? 'Sucursal no disponible' }}</div>
                                </td>
                                <td>
                                    @if ($session->status === 'open')
                                        <span class="badge badge-success">Abierta</span>
                                    @else
                                        <span class="badge badge-outline">Cerrada</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">{{ $session->opened_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td class="whitespace-nowrap">{{ $session->closed_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td class="whitespace-nowrap text-end">${{ number_format($session->opening_amount, 2) }}</td>
                                <td class="whitespace-nowrap text-end">{{ $session->display_expected_amount === null ? '—' : '$'.number_format($session->display_expected_amount, 2) }}</td>
                                <td class="whitespace-nowrap text-end">{{ $session->closing_amount === null ? '—' : '$'.number_format($session->closing_amount, 2) }}</td>
                                <td class="text-end">
                                    <div @class(['whitespace-nowrap', 'text-error' => (float) $session->difference !== 0.0])>
                                        {{ $session->difference === null ? '—' : '$'.number_format($session->difference, 2) }}
                                    </div>
                                    @if ($session->difference_reason)
                                        <div class="text-xs text-base-content/60">{{ $session->difference_reason }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="py-6 text-center text-base-content/60">No hay sesiones de caja para los filtros seleccionados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($sessions->hasPages())
                <div class="mt-4">{{ $sessions->links() }}</div>
            @endif
        </div>
    </div>
@endsection
