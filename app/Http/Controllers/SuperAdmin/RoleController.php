<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::where('guard_name', 'web')
            ->with(['permissions'])
            ->withCount('users')
            ->orderBy('id')
            ->paginate(10);

        return view('superadmin.roles.index', compact('roles'));
    }

    public function create(): View
    {
        $permissions = Permission::where('guard_name', 'web')->orderBy('name')->get();

        return view('superadmin.roles.create', compact('permissions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:roles,name,NULL,id,guard_name,web',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        $roleWeb = Role::create(['name' => strtolower($validated['name']), 'guard_name' => 'web']);
        $roleSanctum = Role::firstOrCreate(['name' => strtolower($validated['name']), 'guard_name' => 'sanctum']);

        if (! empty($validated['permissions'])) {
            $roleWeb->syncPermissions($validated['permissions']);
            $roleSanctum->syncPermissions($validated['permissions']);
        }

        return redirect()->route('superadmin.roles.index')->with('success', "Role '{$roleWeb->name}' berhasil dibuat dengan hak akses yang ditentukan.");
    }

    public function edit(Role $role): View
    {
        $permissions = Permission::where('guard_name', 'web')->orderBy('name')->get();
        $rolePermissions = $role->permissions->pluck('name')->toArray();

        return view('superadmin.roles.edit', compact('role', 'permissions', 'rolePermissions'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $validated = $request->validate([
            'name' => "required|string|max:100|unique:roles,name,{$role->id},id,guard_name,web",
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|exists:permissions,name',
        ]);

        // Mencegah perubahan nama superadmin agar sistem tidak break
        if ($role->name === 'superadmin' && $validated['name'] !== 'superadmin') {
            return back()->with('error', "Nama role 'superadmin' tidak boleh diubah.");
        }

        $role->update(['name' => strtolower($validated['name'])]);

        $permissions = $validated['permissions'] ?? [];
        $role->syncPermissions($permissions);

        // Sync ke guard sanctum juga
        $sanctumRole = Role::where('name', $role->name)->where('guard_name', 'sanctum')->first();
        if ($sanctumRole) {
            $sanctumRole->syncPermissions($permissions);
        }

        return redirect()->route('superadmin.roles.index')->with('success', "Hak akses role '{$role->name}' berhasil diperbarui.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        if (in_array($role->name, ['superadmin', 'admin', 'karyawan'])) {
            return back()->with('error', "Role sistem bawaan '{$role->name}' tidak boleh dihapus.");
        }

        if ($role->users()->count() > 0) {
            return back()->with('error', 'Tidak dapat menghapus role yang masih digunakan oleh user.');
        }

        $roleName = $role->name;
        $role->delete();

        Role::where('name', $roleName)->where('guard_name', 'sanctum')->delete();

        return redirect()->route('superadmin.roles.index')->with('success', "Role '{$roleName}' berhasil dihapus.");
    }
}
