<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\WorkLocation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkLocationController extends Controller
{
    public function index(): View
    {
        $locations = WorkLocation::withCount('employees')->orderBy('name')->paginate(10);

        return view('superadmin.work-locations.index', compact('locations'));
    }

    public function create(): View
    {
        return view('superadmin.work-locations.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:work_locations,code',
            'address' => 'nullable|string|max:500',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius_meters' => 'required|integer|min:10|max:10000',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        WorkLocation::create($validated);

        return redirect()->route('superadmin.work-locations.index')
            ->with('success', 'Lokasi tempat kerja berhasil ditambahkan.');
    }

    public function edit(WorkLocation $workLocation): View
    {
        return view('superadmin.work-locations.edit', compact('workLocation'));
    }

    public function update(Request $request, WorkLocation $workLocation): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => "required|string|max:50|unique:work_locations,code,{$workLocation->id}",
            'address' => 'nullable|string|max:500',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius_meters' => 'required|integer|min:10|max:10000',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', false);

        $workLocation->update($validated);

        return redirect()->route('superadmin.work-locations.index')
            ->with('success', 'Lokasi tempat kerja berhasil diperbarui.');
    }

    public function destroy(WorkLocation $workLocation): RedirectResponse
    {
        $workLocation->employees()->detach();
        $workLocation->delete();

        return redirect()->route('superadmin.work-locations.index')
            ->with('success', 'Lokasi tempat kerja berhasil dihapus.');
    }
}
