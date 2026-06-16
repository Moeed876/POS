<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(): View
    {
        $this->authorize('roles.manage');

        return view('roles.index', [
            'roles' => $this->queryVisibleRoles()->with(['permissions', 'users'])->orderByDesc('is_system')->orderBy('display_name')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('roles.manage');

        return view('roles.form', [
            'role' => null,
            'permissionGroups' => $this->permissionGroups(),
            'selectedPermissions' => collect(),
        ]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $this->authorize('roles.manage');

        $data = $this->validated($request);
        $businessId = auth()->user()->business_id;
        $displayName = Str::of($data['display_name'])->trim()->toString();

        $role = Role::create([
            'name' => 'business-'.$businessId.'-'.Str::slug($displayName).'-'.Str::lower(Str::random(6)),
            'guard_name' => 'web',
        ]);

        $role->forceFill([
            'business_id' => $businessId,
            'display_name' => $displayName,
            'is_system' => false,
        ])->save();

        $role->syncPermissions($data['permissions'] ?? []);
        $audit->log('role.created', $role, [], $role->load('permissions')->toArray(), $request);

        return redirect()->route('roles.index')->with('status', 'role-created');
    }

    public function edit(Role $role): View
    {
        $this->authorize('roles.manage');
        $this->ensureRoleIsManageable($role);

        return view('roles.form', [
            'role' => $role->load('permissions'),
            'permissionGroups' => $this->permissionGroups(),
            'selectedPermissions' => $role->permissions->pluck('name'),
        ]);
    }

    public function update(Request $request, Role $role, AuditService $audit): RedirectResponse
    {
        $this->authorize('roles.manage');
        $this->ensureRoleIsManageable($role);

        $data = $this->validated($request, $role);
        $old = $role->load('permissions')->toArray();

        if (! $role->is_system) {
            $role->forceFill(['display_name' => Str::of($data['display_name'])->trim()->toString()])->save();
        }

        $role->syncPermissions($data['permissions'] ?? []);
        $audit->log('role.updated', $role, $old, $role->fresh()->load('permissions')->toArray(), $request);

        return redirect()->route('roles.index')->with('status', 'role-updated');
    }

    public function destroy(Role $role, AuditService $audit): RedirectResponse
    {
        $this->authorize('roles.manage');
        $this->ensureRoleIsManageable($role);

        abort_if($role->is_system, 403, 'System roles cannot be deleted.');

        $old = $role->load('permissions')->toArray();
        $role->delete();
        $audit->log('role.deleted', null, $old, [], request());

        return redirect()->route('roles.index')->with('status', 'role-deleted');
    }

    private function queryVisibleRoles()
    {
        $user = auth()->user();

        return Role::query()
            ->where('guard_name', 'web')
            ->where(function ($query) use ($user) {
                $query->where('is_system', true)
                    ->orWhere('business_id', $user->business_id);
            });
    }

    private function ensureRoleIsManageable(Role $role): void
    {
        $user = auth()->user();

        if ($role->is_system && ! $user->is_super_admin) {
            abort(403, 'Only Super Admin can modify system roles.');
        }

        if (! $role->is_system && (int) $role->business_id !== (int) $user->business_id) {
            abort(403, 'This role does not belong to your business.');
        }
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'display_name' => [$role?->is_system ? 'nullable' : 'required', 'string', 'max:100'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ]);
    }

    private function permissionGroups(): Collection
    {
        return Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Permission $permission) => Str::before($permission->name, '.'));
    }
}
