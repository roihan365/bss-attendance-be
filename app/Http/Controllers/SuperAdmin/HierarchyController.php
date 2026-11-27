<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HierarchyController extends Controller
{
    /**
     * Display the interactive organization hierarchy tree based on Employees (supervisor_id_1).
     */
    public function index(Request $request): View
    {
        $selectedDivisionId = $request->query('division_id');

        $allEmployees = Employee::with(['user.roles', 'division', 'position', 'supervisor2', 'workLocations'])
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get();

        $divisions = Division::orderBy('name')->get();

        $employees = $selectedDivisionId
            ? $allEmployees->where('division_id', (int) $selectedDivisionId)->values()
            : $allEmployees;

        $employeeIds = $employees->pluck('id')->all();

        $roots = $employees->filter(
            fn (Employee $e): bool => $e->supervisor_id_1 === null || ! in_array($e->supervisor_id_1, $employeeIds, true)
        )->values();

        $childrenBySupervisor = $employees->groupBy('supervisor_id_1');

        $tree = $this->buildNodes($roots, $childrenBySupervisor);

        return view('superadmin.hierarchy.index', [
            'tree' => $tree,
            'divisions' => $divisions,
            'selectedDivisionId' => $selectedDivisionId,
            'totalEmployees' => $employees->count(),
            'totalRoots' => $roots->count(),
        ]);
    }

    /**
     * Recursively build tree nodes while guarding against circular supervisor references.
     *
     * @param  Collection<int, Employee>  $nodes
     * @param  Collection<int|string, Collection<int, Employee>>  $childrenBySupervisor
     * @param  array<int, int>  $visited
     * @return array<int, array{employee: Employee, children: array<int, mixed>}>
     */
    protected function buildNodes(Collection $nodes, Collection $childrenBySupervisor, array $visited = []): array
    {
        $result = [];

        foreach ($nodes as $employee) {
            if (in_array($employee->id, $visited, true)) {
                continue;
            }

            $nextVisited = [...$visited, $employee->id];
            $children = $childrenBySupervisor->get($employee->id, collect());

            $result[] = [
                'employee' => $employee,
                'children' => $this->buildNodes($children, $childrenBySupervisor, $nextVisited),
            ];
        }

        return $result;
    }
}
