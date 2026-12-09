<?php

namespace App\Http\Controllers;

use App\Http\Requests\RolePermissionRequest;
use App\Http\Requests\StoreRoleRequest;
use App\Support\CompanyContext;
use App\Support\OperationalAccess;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class RolePermissionController extends Controller
{
    public function index()
    {
        $roles = OperationalAccess::roles()
            ->with('permissions')
            ->orderBy('name')
            ->get();

        $permissions = OperationalAccess::permissions()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('security.roles.index', compact('roles', 'permissions'));
    }

    public function update(RolePermissionRequest $request, Role $role)
    {
        abort_unless((int) $role->company_id > 0
            && (int) $role->company_id === CompanyContext::authenticatedCompanyId(), 404);

        $payload = $request->validated();
        $retained = $role->permissions->pluck('name')->diff(OperationalAccess::permissions()->pluck('name'));
        $role->syncPermissions($retained->merge($payload['permissions'] ?? [])->all());

        return redirect()->route('security.roles.index')->with('status', "Permisos actualizados para el rol {$role->name}.");
    }

    public function store(StoreRoleRequest $request)
    {
        $payload = $request->validated();
        $companyId = CompanyContext::authenticatedCompanyId();
        abort_unless($companyId, 403);
        $role = DB::transaction(function () use ($payload, $companyId) {
            $role = new Role(['name' => $payload['name'], 'guard_name' => 'web']);
            $role->company_id = $companyId;
            $role->save();
            $role->syncPermissions($payload['permissions'] ?? []);

            return $role;
        });

        return redirect()->route('security.roles.index')
            ->with('status', "El rol {$role->name} fue creado correctamente.");
    }
}
