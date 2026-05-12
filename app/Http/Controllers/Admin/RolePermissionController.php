<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RolePermissionController extends Controller
{
    public function index(): View
    {
        $roles = Role::query()
            ->where('role_name', '!=', 'Officer')
            ->with('permissions')
            ->orderBy('role_name')
            ->get();

        $availablePermissions = collect(config('permissions', []))
            ->flatten()
            ->unique()
            ->sort()
            ->values()
            ->all();

        return view('admin.security.role-permissions', [
            'roles' => $roles,
            'availablePermissions' => $availablePermissions,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['array'],
            'permissions.*.*' => ['string', 'max:120'],
        ]);

        $permissionsByRole = $validated['permissions'] ?? [];
        $allowedPermissions = collect(config('permissions', []))
            ->flatten()
            ->unique()
            ->values()
            ->all();

        DB::transaction(function () use ($permissionsByRole, $allowedPermissions): void {
            $roles = Role::query()->where('role_name', '!=', 'Officer')->with('permissions')->get();

            foreach ($roles as $role) {
                $selected = collect($permissionsByRole[(string) $role->id] ?? [])
                    ->map(fn (string $permission): string => trim($permission))
                    ->filter(fn (string $permission): bool => in_array($permission, $allowedPermissions, true))
                    ->unique()
                    ->values();

                $role->permissions()->whereNotIn('permission_name', $selected->all())->delete();

                foreach ($selected as $permission) {
                    $role->permissions()->updateOrCreate(
                        ['permission_name' => $permission],
                        [],
                    );
                }
            }
        });

        return back()->with('success', 'Role permissions updated successfully.');
    }
}

