<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Division;
use App\Models\Employee;
use App\Models\LeaveRequest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the role/permission-based dashboard.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $today = Carbon::today();

        if ($user->isSuperAdmin() || $user->can('view-all-attendance')) {
            return $this->superAdminDashboard($request, $today);
        }

        return $this->adminDashboard($user, $today);
    }

    /**
     * Global Dashboard data for Superadmin & HR.
     */
    protected function superAdminDashboard(Request $request, Carbon $today): View
    {
        $selectedDivisionId = $request->query('division_id');

        $employeesQuery = Employee::where('is_active', true);
        $attendanceQuery = Attendance::with(['user.employee.division', 'workLocation'])->whereDate('timestamps', $today);
        $leaveQuery = LeaveRequest::where('status', 'approved')
            ->whereDate('start_date', '<=', $today->toDateString())
            ->whereDate('end_date', '>=', $today->toDateString());

        if ($selectedDivisionId) {
            $employeesQuery->where('division_id', $selectedDivisionId);
            $attendanceQuery->whereHas('user.employee', fn ($q) => $q->where('division_id', $selectedDivisionId));
            $leaveQuery->whereHas('user.employee', fn ($q) => $q->where('division_id', $selectedDivisionId));
        }

        $totalKaryawan = $employeesQuery->count();
        $totalDivisi = Division::count();

        $todayAttendances = (clone $attendanceQuery)->get();
        $totalCheckin = $todayAttendances->where('type', 'checkin')->unique('user_id')->count();
        $totalCheckout = $todayAttendances->where('type', 'checkout')->unique('user_id')->count();
        $totalIzin = $leaveQuery->distinct('user_id')->count('user_id');
        $belumHadir = max(0, $totalKaryawan - $totalCheckin - $totalIzin);

        $persenHadir = $totalKaryawan > 0 ? round(($totalCheckin / $totalKaryawan) * 100) : 0;

        $recentAttendances = $attendanceQuery->orderByDesc('timestamps')->take(10)->get();
        $divisions = Division::orderBy('name')->get();
        $pendingLeaveCount = LeaveRequest::where('status', 'pending')->count();

        $divisionStats = $this->buildDivisionStats($divisions, $today);

        return view('superadmin.dashboard.index', compact(
            'totalKaryawan',
            'totalDivisi',
            'totalCheckin',
            'totalCheckout',
            'totalIzin',
            'belumHadir',
            'persenHadir',
            'recentAttendances',
            'divisions',
            'selectedDivisionId',
            'divisionStats',
            'pendingLeaveCount'
        ));
    }

    /**
     * Division Dashboard data for Leader / Admin Divisi.
     */
    protected function adminDashboard($user, Carbon $today): View
    {
        $employee = $user->employee;
        $division = $employee?->division;
        $divisionId = $employee?->division_id;

        $employeesInDivision = Employee::with(['user', 'position'])
            ->where('is_active', true)
            ->when($divisionId, fn ($q) => $q->where('division_id', $divisionId))
            ->orderBy('full_name')
            ->get();

        $totalKaryawan = $employeesInDivision->count();

        $todayAttendances = Attendance::with(['user.employee', 'workLocation'])
            ->whereDate('timestamps', $today)
            ->when($divisionId, fn ($q) => $q->whereHas('user.employee', fn ($sub) => $sub->where('division_id', $divisionId)))
            ->get();

        $approvedLeavesToday = LeaveRequest::with('leaveType')
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $today->toDateString())
            ->whereDate('end_date', '>=', $today->toDateString())
            ->when($divisionId, fn ($q) => $q->whereHas('user.employee', fn ($sub) => $sub->where('division_id', $divisionId)))
            ->get()
            ->keyBy('user_id');

        $totalCheckin = $todayAttendances->where('type', 'checkin')->unique('user_id')->count();
        $totalCheckout = $todayAttendances->where('type', 'checkout')->unique('user_id')->count();
        $totalIzin = $approvedLeavesToday->count();
        $belumHadir = max(0, $totalKaryawan - $totalCheckin - $totalIzin);
        $persenHadir = $totalKaryawan > 0 ? round(($totalCheckin / $totalKaryawan) * 100) : 0;

        $recentAttendances = Attendance::with(['user.employee', 'workLocation'])
            ->whereDate('timestamps', $today)
            ->when($divisionId, fn ($q) => $q->whereHas('user.employee', fn ($sub) => $sub->where('division_id', $divisionId)))
            ->orderByDesc('timestamps')
            ->take(10)
            ->get();

        $pendingLeaveCount = LeaveRequest::where('status', 'pending')
            ->whereHas('approvals', function ($q) use ($user): void {
                $q->where('approver_id', $user->id)
                    ->where('status', 'pending')
                    ->whereColumn('step_level', 'leave_requests.current_step');
            })
            ->count();

        $employeeStatuses = $employeesInDivision->map(function (Employee $emp) use ($todayAttendances, $approvedLeavesToday) {
            $checkin = $todayAttendances->where('user_id', $emp->user_id)->where('type', 'checkin')->first();
            $checkout = $todayAttendances->where('user_id', $emp->user_id)->where('type', 'checkout')->first();
            $leave = $approvedLeavesToday->get($emp->user_id);

            return [
                'name' => $emp->full_name,
                'email' => $emp->user?->email ?? '-',
                'position' => $emp->position?->name ?? '-',
                'has_checkin' => $checkin !== null,
                'has_checkout' => $checkout !== null,
                'on_leave' => $leave !== null,
                'leave_type' => $leave?->leaveType?->name,
                'checkin_time' => $checkin?->attended_at?->format('H:i'),
                'checkout_time' => $checkout?->attended_at?->format('H:i'),
            ];
        });

        return view('admin.dashboard.index', compact(
            'division',
            'totalKaryawan',
            'totalCheckin',
            'totalCheckout',
            'totalIzin',
            'belumHadir',
            'persenHadir',
            'recentAttendances',
            'employeeStatuses',
            'pendingLeaveCount'
        ));
    }

    /**
     * Build per-division attendance stats.
     *
     * @return array<int, array{name: string, code: string, total: int, hadir: int, belum: int, percent: int}>
     */
    protected function buildDivisionStats($divisions, Carbon $today): array
    {
        $stats = [];

        foreach ($divisions as $div) {
            $total = Employee::where('division_id', $div->id)->where('is_active', true)->count();
            $hadir = Attendance::whereDate('timestamps', $today)
                ->where('type', 'checkin')
                ->whereHas('user.employee', fn ($q) => $q->where('division_id', $div->id))
                ->distinct('user_id')
                ->count('user_id');
            $izin = LeaveRequest::where('status', 'approved')
                ->whereDate('start_date', '<=', $today->toDateString())
                ->whereDate('end_date', '>=', $today->toDateString())
                ->whereHas('user.employee', fn ($q) => $q->where('division_id', $div->id))
                ->distinct('user_id')
                ->count('user_id');
            $belum = max(0, $total - $hadir - $izin);
            $percent = $total > 0 ? round(($hadir / $total) * 100) : 0;

            $stats[] = [
                'name' => $div->name,
                'code' => $div->code,
                'total' => $total,
                'hadir' => $hadir,
                'belum' => $belum,
                'percent' => $percent,
            ];
        }

        return $stats;
    }
}
