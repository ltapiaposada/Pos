<?php

namespace App\Http\Controllers;

use App\Http\Requests\CashMovementRequest;
use App\Http\Requests\CashRegisterCloseRequest;
use App\Http\Requests\CashRegisterOpenRequest;
use App\Models\Branch;
use App\Models\CashRegisterSession;
use App\Models\User;
use App\Services\CashRegisterService;
use Illuminate\Http\Request;

class CashRegisterController extends Controller
{
    public function index(Request $request, CashRegisterService $service)
    {
        $user = $request->user();
        // Caja nunca puede mezclar sucursales de tenants distintos, por eso
        // el filtro se aplica explícitamente para todos los usuarios.
        $branches = Branch::withoutGlobalScopes()
            ->where('company_id', $user->company_id ?? 0)
            ->orderBy('name')
            ->get();
        $requestedBranchId = $request->integer('branch_id', $user->branch_id ?? $branches->first()?->id);
        $branchId = $branches->contains('id', $requestedBranchId)
            ? $requestedBranchId
            : $branches->first()?->id;

        $session = CashRegisterSession::query()
            ->with('branch')
            ->where('branch_id', $branchId)
            ->where('user_id', $user->id)
            ->where('status', 'open')
            ->first();

        $summary = $session ? $service->summary($session) : null;
        $closedSessions = CashRegisterSession::query()
            ->where('branch_id', $branchId)
            ->where('user_id', $user->id)
            ->where('status', 'closed')
            ->latest('closed_at')
            ->limit(10)
            ->get();

        return view('cash-register.index', compact('branches', 'branchId', 'session', 'summary', 'closedSessions'));
    }

    public function overview(Request $request, CashRegisterService $service)
    {
        $companyId = $request->user()->company_id;
        abort_unless($companyId, 403);

        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer', 'min:1'],
            'user_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'in:open,closed'],
        ]);

        $companySessions = CashRegisterSession::query()->where('company_id', $companyId);
        $branches = Branch::query()->where('company_id', $companyId)->orderBy('name')->get(['id', 'name']);
        $cashiers = User::query()->where('company_id', $companyId)
            ->whereIn('id', (clone $companySessions)->select('user_id'))
            ->orderBy('name')->get(['id', 'name']);

        $sessions = $companySessions
            ->with([
                'branch' => fn ($branch) => $branch->where('company_id', $companyId)->select('id', 'name'),
                'user' => fn ($user) => $user->where('company_id', $companyId)->select('id', 'name'),
            ])
            ->withSum(['cashMovements as cash_in' => fn ($movements) => $movements->where('company_id', $companyId)->where('type', 'IN')], 'amount')
            ->withSum(['cashMovements as cash_out' => fn ($movements) => $movements->where('company_id', $companyId)->where('type', 'OUT')], 'amount')
            ->when($filters['branch_id'] ?? null, fn ($query, $id) => $query->where('branch_id', $id))
            ->when($filters['user_id'] ?? null, fn ($query, $id) => $query->where('user_id', $id))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
            ->latest('opened_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        foreach ($sessions as $session) {
            $session->display_expected_amount = $session->status === 'open'
                ? $service->expectedAmount($session, (float) $session->cash_in, (float) $session->cash_out)
                : $session->expected_amount;
        }

        return view('cash-register.overview', compact('branches', 'cashiers', 'filters', 'sessions'));
    }

    public function open(CashRegisterOpenRequest $request, CashRegisterService $service)
    {
        $service->open(
            $request->integer('branch_id'),
            $request->user()->id,
            (float) $request->input('opening_amount')
        );

        $redirectTo = (string) $request->input('redirect_to', '');
        if ($redirectTo !== '' && str_starts_with($redirectTo, '/')) {
            return redirect($redirectTo)->with('status', 'Caja abierta.');
        }

        return redirect()->route('cash-register.index')->with('status', 'Caja abierta.');
    }

    public function close(CashRegisterCloseRequest $request, CashRegisterService $service)
    {
        $branchId = $request->integer('branch_id');
        $session = CashRegisterSession::query()
            ->where('branch_id', $branchId)
            ->where('user_id', $request->user()->id)
            ->where('status', 'open')
            ->first();

        if (! $session) {
            return redirect()
                ->route('cash-register.index', ['branch_id' => $branchId])
                ->withErrors(['cash_register' => 'No hay una caja abierta para cerrar en la sucursal seleccionada.']);
        }

        $service->close(
            $session,
            (float) $request->input('closing_amount'),
            $request->input('difference_reason')
        );

        return redirect()->route('cash-register.index', ['branch_id' => $branchId])->with('status', 'Caja cerrada.');
    }

    public function movement(CashMovementRequest $request, CashRegisterService $service)
    {
        $branchId = $request->integer('branch_id');
        $session = CashRegisterSession::query()
            ->where('branch_id', $branchId)
            ->where('user_id', $request->user()->id)
            ->where('status', 'open')
            ->first();

        if (! $session) {
            return redirect()
                ->route('cash-register.index', ['branch_id' => $branchId])
                ->withErrors(['cash_register' => 'No hay una caja abierta para registrar movimiento en la sucursal seleccionada.']);
        }

        $service->recordMovement($session, $request->user()->id, $request->validated());

        return redirect()->route('cash-register.index', ['branch_id' => $branchId])->with('status', 'Movimiento registrado.');
    }
}
