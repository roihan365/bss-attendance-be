<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\LeaveTypeApprovalStep;
use App\Models\Position;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LeaveTypeController extends Controller
{
    public function index(): View
    {
        $leaveTypes = LeaveType::withCount('leaveRequests')
            ->with(['approvalSteps.position', 'approvalSteps.employee'])
            ->orderBy('name')
            ->get();

        $positions = Position::where('is_active', true)->orderByDesc('level')->orderBy('name')->get();
        $employees = Employee::with('position')->where('is_active', true)->orderBy('full_name')->get();
        $approverTypes = LeaveTypeApprovalStep::typeLabels();

        return view('superadmin.leave-types.index', compact('leaveTypes', 'positions', 'employees', 'approverTypes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'required|string|max:30|unique:leave_types,code',
            'requires_attachment' => 'nullable|boolean',
            'steps' => 'required|array|min:1',
            'steps.*.approver_type' => 'required|in:direct_supervisor,indirect_supervisor,hr,position,employee',
            'steps.*.position_id' => 'nullable|exists:positions,id',
            'steps.*.employee_id' => 'nullable|exists:employees,id',
        ]);

        DB::transaction(function () use ($request, $validated): void {
            $steps = array_values($validated['steps']);
            $hasHr = collect($steps)->contains('approver_type', LeaveTypeApprovalStep::TYPE_HR);

            $leaveType = LeaveType::create([
                'name' => $validated['name'],
                'code' => strtoupper($validated['code']),
                'approval_levels' => count($steps),
                'requires_attachment' => $request->boolean('requires_attachment'),
                'requires_hr_approval' => $hasHr,
                'is_active' => true,
            ]);

            $this->syncSteps($leaveType, $steps);
        });

        return redirect()->route('superadmin.leave-types.index')
            ->with('success', 'Jenis ketidakhadiran dan alur persetujuan berhasil ditambahkan.');
    }

    public function update(Request $request, LeaveType $leaveType): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'requires_attachment' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'steps' => 'required|array|min:1',
            'steps.*.approver_type' => 'required|in:direct_supervisor,indirect_supervisor,hr,position,employee',
            'steps.*.position_id' => 'nullable|exists:positions,id',
            'steps.*.employee_id' => 'nullable|exists:employees,id',
        ]);

        DB::transaction(function () use ($request, $leaveType, $validated): void {
            $steps = array_values($validated['steps']);
            $hasHr = collect($steps)->contains('approver_type', LeaveTypeApprovalStep::TYPE_HR);

            $leaveType->update([
                'name' => $validated['name'],
                'approval_levels' => count($steps),
                'requires_attachment' => $request->boolean('requires_attachment'),
                'requires_hr_approval' => $hasHr,
                'is_active' => $request->boolean('is_active', true),
            ]);

            $leaveType->approvalSteps()->delete();
            $this->syncSteps($leaveType, $steps);
        });

        return redirect()->route('superadmin.leave-types.index')
            ->with('success', "Konfigurasi jenis izin {$leaveType->name} berhasil diperbarui.");
    }

    public function destroy(LeaveType $leaveType): RedirectResponse
    {
        if ($leaveType->leaveRequests()->exists()) {
            return back()->with('error', 'Tidak dapat menghapus jenis izin yang sudah memiliki riwayat pengajuan.');
        }

        $leaveType->delete();

        return redirect()->route('superadmin.leave-types.index')
            ->with('success', 'Jenis ketidakhadiran berhasil dihapus.');
    }

    /**
     * Persist ordered approval steps for a leave type.
     *
     * @param  array<int, array<string, mixed>>  $steps
     */
    protected function syncSteps(LeaveType $leaveType, array $steps): void
    {
        foreach ($steps as $index => $step) {
            $type = $step['approver_type'];

            LeaveTypeApprovalStep::create([
                'leave_type_id' => $leaveType->id,
                'step_level' => $index + 1,
                'approver_type' => $type,
                'position_id' => $type === LeaveTypeApprovalStep::TYPE_POSITION ? ($step['position_id'] ?? null) : null,
                'employee_id' => $type === LeaveTypeApprovalStep::TYPE_EMPLOYEE ? ($step['employee_id'] ?? null) : null,
            ]);
        }
    }
}
