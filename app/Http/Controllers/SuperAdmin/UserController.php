<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Models\WorkLocation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::with(['roles', 'employee.division', 'employee.position', 'employee.supervisor1', 'employee.supervisor2', 'employee.workLocations'])
            ->orderBy('name');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhereHas('employee', fn ($emp) => $emp->where('employee_code', 'like', "%{$search}%")->orWhere('full_name', 'like', "%{$search}%")));
        }

        if ($request->filled('division_id')) {
            $query->whereHas('employee', fn ($q) => $q->where('division_id', $request->division_id));
        }

        if ($request->filled('role')) {
            $query->role($request->role);
        }

        $users = $query->paginate(12)->withQueryString();
        $divisions = Division::orderBy('name')->get();
        $roles = Role::where('guard_name', 'web')->orderBy('name')->get();

        return view('superadmin.users.index', compact('users', 'divisions', 'roles'));
    }

    public function create(): View
    {
        $divisions = Division::orderBy('name')->get();
        $positions = Position::where('is_active', true)->orderByDesc('level')->orderBy('name')->get();
        $roles = Role::where('guard_name', 'web')->orderBy('name')->get();
        $supervisors = Employee::with('position')->where('is_active', true)->orderBy('full_name')->get();
        $workLocations = WorkLocation::where('is_active', true)->orderBy('name')->get();

        return view('superadmin.users.create', compact('divisions', 'positions', 'roles', 'supervisors', 'workLocations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'string', Password::defaults()],
            'roles' => 'required|array|min:1',
            'roles.*' => 'string|exists:roles,name',
            'employee_code' => 'nullable|string|max:50|unique:employees,employee_code',
            'phone' => 'nullable|string|max:30',
            'division_id' => 'nullable|exists:divisions,id',
            'position_id' => 'nullable|exists:positions,id',
            'supervisor_id_1' => 'nullable|exists:employees,id',
            'supervisor_id_2' => 'nullable|exists:employees,id',
            'is_flexible_location' => 'nullable|boolean',
            'work_location_ids' => 'nullable|array',
            'work_location_ids.*' => 'exists:work_locations,id',
        ]);

        $user = DB::transaction(function () use ($request, $validated): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            $user->syncRoles($validated['roles']);

            $employee = Employee::create([
                'user_id' => $user->id,
                'employee_code' => $validated['employee_code'] ?? null,
                'full_name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
                'division_id' => $validated['division_id'] ?? null,
                'position_id' => $validated['position_id'] ?? null,
                'supervisor_id_1' => $validated['supervisor_id_1'] ?? null,
                'supervisor_id_2' => $validated['supervisor_id_2'] ?? null,
                'is_flexible_location' => $request->boolean('is_flexible_location'),
                'is_active' => true,
            ]);

            $employee->workLocations()->sync($validated['work_location_ids'] ?? []);

            return $user;
        });

        return redirect()->route('superadmin.users.index')
            ->with('success', "Akun & data karyawan {$user->name} berhasil didaftarkan.");
    }

    public function edit(User $user): View
    {
        $user->load(['roles', 'employee.workLocations']);
        $employeeId = $user->employee?->id;

        $divisions = Division::orderBy('name')->get();
        $positions = Position::where('is_active', true)->orderByDesc('level')->orderBy('name')->get();
        $roles = Role::where('guard_name', 'web')->orderBy('name')->get();
        $supervisors = Employee::with('position')
            ->where('is_active', true)
            ->when($employeeId, fn ($q) => $q->where('id', '!=', $employeeId))
            ->orderBy('full_name')
            ->get();
        $workLocations = WorkLocation::where('is_active', true)->orderBy('name')->get();

        return view('superadmin.users.edit', compact('user', 'divisions', 'positions', 'roles', 'supervisors', 'workLocations'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $employeeId = $user->employee?->id;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => "required|string|email|max:255|unique:users,email,{$user->id}",
            'password' => ['nullable', 'string', Password::defaults()],
            'roles' => 'required|array|min:1',
            'roles.*' => 'string|exists:roles,name',
            'employee_code' => 'nullable|string|max:50|unique:employees,employee_code,'.($employeeId ?? 'NULL'),
            'phone' => 'nullable|string|max:30',
            'division_id' => 'nullable|exists:divisions,id',
            'position_id' => 'nullable|exists:positions,id',
            'supervisor_id_1' => 'nullable|exists:employees,id'.($employeeId ? "|not_in:{$employeeId}" : ''),
            'supervisor_id_2' => 'nullable|exists:employees,id'.($employeeId ? "|not_in:{$employeeId}" : ''),
            'is_flexible_location' => 'nullable|boolean',
            'work_location_ids' => 'nullable|array',
            'work_location_ids.*' => 'exists:work_locations,id',
        ]);

        DB::transaction(function () use ($request, $user, $validated): void {
            $userData = [
                'name' => $validated['name'],
                'email' => $validated['email'],
            ];

            if (! empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
            }

            $user->update($userData);
            $user->syncRoles($validated['roles']);

            $employee = Employee::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'employee_code' => $validated['employee_code'] ?? null,
                    'full_name' => $validated['name'],
                    'phone' => $validated['phone'] ?? null,
                    'division_id' => $validated['division_id'] ?? null,
                    'position_id' => $validated['position_id'] ?? null,
                    'supervisor_id_1' => $validated['supervisor_id_1'] ?? null,
                    'supervisor_id_2' => $validated['supervisor_id_2'] ?? null,
                    'is_flexible_location' => $request->boolean('is_flexible_location'),
                ]
            );

            $employee->workLocations()->sync($validated['work_location_ids'] ?? []);
        });

        return redirect()->route('superadmin.users.index')
            ->with('success', "Data pengguna & karyawan {$user->name} berhasil diperbarui.");
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('superadmin.users.index')
            ->with('success', "Akun pengguna {$name} berhasil dihapus.");
    }
}
