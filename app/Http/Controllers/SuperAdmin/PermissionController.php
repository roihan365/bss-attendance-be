<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    public function index(): View
    {
        $permissions = Permission::where('guard_name', 'web')
            ->withCount('roles')
            ->orderBy('name')
            ->paginate(15);

        return view('superadmin.permissions.index', compact('permissions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|regex:/^[a-z0-9\-]+$/|unique:permissions,name,NULL,id,guard_name,web',
        ], [
            'name.regex' => 'Format permission harus menggunakan huruf kecil dan tanda hubung (-), contoh: export-reports',
            'name.unique' => 'Nama permission sudah ada di sistem.',
        ]);

        $name = strtolower($validated['name']);

        Permission::create(['name' => $name, 'guard_name' => 'web']);
        Permission::create(['name' => $name, 'guard_name' => 'sanctum']);

        return redirect()->route('superadmin.permissions.index')->with('success', "Permission '{$name}' berhasil ditambahkan.");
    }

    public function destroy(Permission $permission): RedirectResponse
    {
        $name = $permission->name;

        $permission->delete();
        Permission::where('name', $name)->where('guard_name', 'sanctum')->delete();

        return redirect()->route('superadmin.permissions.index')->with('success', "Permission '{$name}' berhasil dihapus.");
    }
}
