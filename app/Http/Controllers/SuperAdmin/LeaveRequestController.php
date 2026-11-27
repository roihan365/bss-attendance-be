<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\LeaveRequest;
use App\Services\LeaveApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class LeaveRequestController extends Controller
{
    public function __construct(protected LeaveApprovalService $approvalService) {}

    public function index(Request $request): View
    {
        $query = LeaveRequest::with(['user.employee.division', 'user.employee.position', 'leaveType', 'approvals.approver.employee', 'media'])
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('division_id')) {
            $query->whereHas('user.employee', fn ($q) => $q->where('division_id', $request->division_id));
        }

        $leaveRequests = $query->paginate(12)->withQueryString();
        $divisions = Division::orderBy('name')->get();
        $pendingCount = LeaveRequest::where('status', 'pending')->count();

        return view('superadmin.leave-requests.index', compact('leaveRequests', 'divisions', 'pendingCount'));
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

            return back()->with('success', "Pengajuan izin berhasil {$label}.");
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
