<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DivisionController extends Controller
{
    public function index(): View
    {
        $divisions = Division::withCount('employees')->orderBy('name')->paginate(10);

        return view('superadmin.divisions.index', compact('divisions'));
    }

    public function create(): View
    {
        return view('superadmin.divisions.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:divisions,code',
            'description' => 'nullable|string|max:500',
        ]);

        Division::create($validated);

        return redirect()->route('superadmin.divisions.index')->with('success', 'Divisi baru berhasil ditambahkan.');
    }

    public function edit(Division $division): View
    {
        return view('superadmin.divisions.edit', compact('division'));
    }

    public function update(Request $request, Division $division): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => "required|string|max:50|unique:divisions,code,{$division->id}",
            'description' => 'nullable|string|max:500',
        ]);

        $division->update($validated);

        return redirect()->route('superadmin.divisions.index')->with('success', 'Data divisi berhasil diperbarui.');
    }

    public function destroy(Division $division): RedirectResponse
    {
        if ($division->employees()->count() > 0) {
            return back()->with('error', 'Tidak dapat menghapus divisi yang masih memiliki karyawan terkait.');
        }

        $division->delete();

        return redirect()->route('superadmin.divisions.index')->with('success', 'Divisi berhasil dihapus.');
    }
}
