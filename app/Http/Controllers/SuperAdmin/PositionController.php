<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Position;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PositionController extends Controller
{
    public function index(): View
    {
        $positions = Position::withCount('employees')->orderByDesc('level')->orderBy('name')->get();

        return view('superadmin.positions.index', compact('positions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:30|unique:positions,code',
            'name' => 'required|string|max:100',
            'level' => 'required|integer|min:1|max:10',
            'is_hr' => 'nullable|boolean',
        ]);

        Position::create([
            'code' => strtoupper($validated['code']),
            'name' => $validated['name'],
            'level' => $validated['level'],
            'is_hr' => $request->boolean('is_hr'),
            'is_active' => true,
        ]);

        return redirect()->route('superadmin.positions.index')
            ->with('success', 'Jabatan baru berhasil ditambahkan.');
    }

    public function update(Request $request, Position $position): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'level' => 'required|integer|min:1|max:10',
            'is_hr' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $position->update([
            'name' => $validated['name'],
            'level' => $validated['level'],
            'is_hr' => $request->boolean('is_hr'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('superadmin.positions.index')
            ->with('success', "Jabatan {$position->name} berhasil diperbarui.");
    }

    public function destroy(Position $position): RedirectResponse
    {
        if ($position->employees()->exists()) {
            return back()->with('error', 'Tidak dapat menghapus jabatan yang masih digunakan oleh karyawan.');
        }

        $position->delete();

        return redirect()->route('superadmin.positions.index')
            ->with('success', 'Jabatan berhasil dihapus.');
    }
}
