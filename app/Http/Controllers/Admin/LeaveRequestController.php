<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\LeaveTypeApprovalStep;
use App\Services\LeaveApprovalService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

class LeaveRequestController extends Controller
{
    public function __construct(protected LeaveApprovalService $approvalService) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $isHr = $user->isHr();
        $canViewAll = $isHr || $user->can('view-all-leaves');

        // 1. Pengajuan yang sedang berada pada giliran persetujuan user ini (atau tim HR jika user adalah HR)
        $pendingApprovals = LeaveRequest::with(['user.employee.division', 'user.employee.position', 'leaveType', 'approvals.approver.employee', 'media'])
            ->where('status', 'pending')
            ->whereHas('approvals', function ($q) use ($user, $isHr): void {
                $q->where('status', 'pending')
                    ->whereColumn('step_level', 'leave_requests.current_step')
                    ->where(function ($sub) use ($user, $isHr): void {
                        $sub->where('approver_id', $user->id);

                        if ($isHr) {
                            $sub->orWhere('step_type', LeaveTypeApprovalStep::TYPE_INDIRECT_SUPERVISOR)
                                ->orWhereHas('approver', fn ($app) => $app->role('hr')
                                    ->orWhereHas('employee.position', fn ($pos) => $pos->where('is_hr', true)));
                        }
                    });
            })
            ->orderByDesc('created_at')
            ->get();

        // 2. Pengajuan yang melibatkan user/HR pada tahap selanjutnya (masih menunggu tahap sebelumnya)
        $upcomingApprovals = LeaveRequest::with(['user.employee.division', 'user.employee.position', 'leaveType', 'approvals.approver.employee', 'media'])
            ->where('status', 'pending')
            ->whereHas('approvals', function ($q) use ($user, $isHr): void {
                $q->where('status', 'pending')
                    ->whereColumn('step_level', '>', 'leave_requests.current_step')
                    ->where(function ($sub) use ($user, $isHr): void {
                        $sub->where('approver_id', $user->id);

                        if ($isHr) {
                            $sub->orWhere('step_type', LeaveTypeApprovalStep::TYPE_INDIRECT_SUPERVISOR)
                                ->orWhereHas('approver', fn ($app) => $app->role('hr')
                                    ->orWhereHas('employee.position', fn ($pos) => $pos->where('is_hr', true)));
                        }
                    });
            })
            ->orderByDesc('created_at')
            ->get();

        // 3. Riwayat pengajuan (jika HR / view-all-leaves -> seluruh divisi; jika Leader -> hanya divisinya)
        $divisionId = $user->employee?->division_id;
        $divisionRequests = LeaveRequest::with(['user.employee.division', 'user.employee.position', 'leaveType', 'approvals.approver.employee', 'media'])
            ->when(! $canViewAll && $divisionId, fn ($q) => $q->whereHas('user.employee', fn ($sub) => $sub->where('division_id', $divisionId)))
            ->where('user_id', '!=', $user->id)
            ->orderByDesc('created_at')
            ->paginate(10);

        // 4. Pengajuan milik Leader/HR itu sendiri
        $myRequests = LeaveRequest::with(['leaveType', 'approvals.approver.employee', 'media'])
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get();

        $leaveTypes = LeaveType::where('is_active', true)->orderBy('name')->get();

        return view('admin.leave-requests.index', compact(
            'pendingApprovals',
            'upcomingApprovals',
            'divisionRequests',
            'myRequests',
            'leaveTypes',
            'canViewAll'
        ));
    }

    /**
     * Leader / HR mengajukan izin untuk dirinya sendiri (disetujui oleh atasannya).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:1000',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $user = $request->user();
        $leaveType = LeaveType::findOrFail($validated['leave_type_id']);

        if ($leaveType->requires_attachment && ! $request->hasFile('attachment')) {
            return back()->with('error', "Jenis izin {$leaveType->name} wajib melampirkan bukti.");
        }

        $startDate = Carbon::parse($validated['start_date'])->startOfDay();
        $endDate = Carbon::parse($validated['end_date'])->startOfDay();

        $hasOverlap = LeaveRequest::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->whereDate('end_date', '>=', $startDate->toDateString())
            ->exists();

        if ($hasOverlap) {
            return back()->with('error', 'Anda sudah memiliki pengajuan izin aktif pada rentang tanggal tersebut.');
        }

        DB::transaction(function () use ($request, $user, $leaveType, $startDate, $endDate, $validated): void {
            $leaveRequest = LeaveRequest::create([
                'user_id' => $user->id,
                'leave_type_id' => $leaveType->id,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'total_days' => $startDate->diffInDays($endDate) + 1,
                'reason' => $validated['reason'],
                'status' => 'pending',
                'current_step' => 1,
            ]);

            if ($request->hasFile('attachment')) {
                $leaveRequest->addMediaFromRequest('attachment')->toMediaCollection('attachment');
            }

            $this->approvalService->buildApprovalSteps($leaveRequest);
        });

        return back()->with('success', 'Pengajuan izin Anda berhasil dikirim ke atasan.');
    }

    public function process(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $validated = $request->validate([
            'action' => 'required|in:approve,reject',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $this->approvalService->processAction(
                $leaveRequest,
                $request->user(),
                $validated['action'],
                $validated['notes'] ?? null
            );

            $label = $validated['action'] === 'approve' ? 'disetujui' : 'ditolak';

            return back()->with('success', "Pengajuan izin karyawan berhasil {$label}.");
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
