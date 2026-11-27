<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\LeaveTypeApprovalStep;
use App\Services\LeaveApprovalService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Throwable;

class LeaveRequestController extends Controller
{
    public function __construct(protected LeaveApprovalService $approvalService) {}

    /**
     * Daftar jenis ketidakhadiran yang aktif.
     */
    public function types()
    {
        $types = LeaveType::with(['approvalSteps.position', 'approvalSteps.employee'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return ApiResponse::success($types, 'Daftar jenis izin berhasil diambil.');
    }

    /**
     * Riwayat pengajuan izin milik user yang sedang login.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $requests = LeaveRequest::with(['leaveType', 'approvals.approver.employee.position'])
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (LeaveRequest $item) => $this->formatLeaveRequest($item));

        return ApiResponse::success($requests, 'Riwayat pengajuan izin berhasil diambil.');
    }

    /**
     * Mengajukan izin / sakit / cuti baru beserta lampiran bukti (Spatie Media Library).
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:1000',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ], [
            'leave_type_id.required' => 'Jenis izin wajib dipilih.',
            'leave_type_id.exists' => 'Jenis izin tidak valid.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'end_date.required' => 'Tanggal selesai wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'reason.required' => 'Alasan ketidakhadiran wajib diisi.',
            'attachment.mimes' => 'Lampiran harus berupa file JPG, PNG, atau PDF.',
            'attachment.max' => 'Ukuran lampiran maksimal 5MB.',
        ]);

        if ($validator->fails()) {
            return ApiResponse::error('Validasi gagal', $validator->errors(), 422);
        }

        $user = $request->user();
        $leaveType = LeaveType::where('id', $request->leave_type_id)->where('is_active', true)->first();

        if (! $leaveType) {
            return ApiResponse::error('Jenis izin tidak ditemukan atau tidak aktif.', null, 404);
        }

        if ($leaveType->requires_attachment && ! $request->hasFile('attachment')) {
            return ApiResponse::error("Jenis izin {$leaveType->name} wajib menyertakan bukti lampiran.", null, 422);
        }

        $startDate = Carbon::parse($request->start_date)->startOfDay();
        $endDate = Carbon::parse($request->end_date)->startOfDay();

        // Cek apakah ada pengajuan izin yang bertumpuk pada rentang tanggal tersebut
        $hasOverlap = LeaveRequest::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->whereDate('end_date', '>=', $startDate->toDateString())
            ->exists();

        if ($hasOverlap) {
            return ApiResponse::error(
                'Anda sudah memiliki pengajuan izin yang masih diproses atau disetujui pada rentang tanggal tersebut.',
                null,
                409
            );
        }

        DB::beginTransaction();

        try {
            $totalDays = $startDate->diffInDays($endDate) + 1;

            $leaveRequest = LeaveRequest::create([
                'user_id' => $user->id,
                'leave_type_id' => $leaveType->id,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'total_days' => $totalDays,
                'reason' => $request->reason,
                'status' => 'pending',
                'current_step' => 1,
            ]);

            if ($request->hasFile('attachment')) {
                $leaveRequest->addMediaFromRequest('attachment')->toMediaCollection('attachment');
            }

            $this->approvalService->buildApprovalSteps($leaveRequest);

            DB::commit();

            $leaveRequest->load(['user.employee.division', 'user.employee.position', 'leaveType', 'approvals.approver.employee.position']);

            return ApiResponse::success(
                $this->formatLeaveRequest($leaveRequest),
                'Pengajuan izin berhasil dikirim dan menunggu persetujuan.',
                201
            );
        } catch (Throwable $th) {
            DB::rollBack();

            Log::error('Gagal mengajukan izin: '.$th->getMessage(), [
                'user_id' => $user->id,
                'trace' => $th->getTraceAsString(),
            ]);

            return ApiResponse::error('Gagal mengajukan izin: '.$th->getMessage(), null, 500);
        }
    }

    /**
     * Membatalkan pengajuan izin yang masih berstatus pending.
     */
    public function cancel(Request $request, LeaveRequest $leaveRequest)
    {
        $user = $request->user();

        if ($leaveRequest->user_id !== $user->id) {
            return ApiResponse::error('Anda tidak memiliki akses ke pengajuan ini.', null, 403);
        }

        if ($leaveRequest->status !== 'pending') {
            return ApiResponse::error('Hanya pengajuan berstatus pending yang dapat dibatalkan.', null, 422);
        }

        $leaveRequest->update(['status' => 'cancelled']);

        return ApiResponse::success(
            $this->formatLeaveRequest($leaveRequest->fresh(['user.employee.division', 'user.employee.position', 'leaveType', 'approvals.approver.employee.position'])),
            'Pengajuan izin berhasil dibatalkan.'
        );
    }

    /**
     * Daftar pengajuan izin bawahan yang menunggu persetujuan dari user ini (Atasan/Admin).
     */
    public function pendingApprovals(Request $request)
    {
        $user = $request->user();

        if (! $user->isApprover()) {
            return ApiResponse::error('Anda tidak memiliki wewenang persetujuan.', null, 403);
        }

        $isHr = $user->isHr();

        $requests = LeaveRequest::with(['user.employee.division', 'user.employee.position', 'leaveType', 'approvals.approver.employee.position'])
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
            ->get()
            ->map(fn (LeaveRequest $item) => $this->formatLeaveRequest($item));

        return ApiResponse::success($requests, 'Daftar persetujuan tertunda berhasil diambil.');
    }

    /**
     * Menyetujui atau menolak pengajuan izin bawahan via Mobile API.
     */
    public function processApproval(Request $request, LeaveRequest $leaveRequest)
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:approve,reject',
            'notes' => 'nullable|string|max:500',
        ], [
            'action.required' => 'Aksi persetujuan wajib diisi.',
            'action.in' => 'Aksi harus approve atau reject.',
        ]);

        if ($validator->fails()) {
            return ApiResponse::error('Validasi gagal', $validator->errors(), 422);
        }

        try {
            $updated = $this->approvalService->processAction(
                $leaveRequest,
                $request->user(),
                $request->action,
                $request->notes
            );

            return ApiResponse::success(
                $this->formatLeaveRequest($updated),
                $request->action === 'approve' ? 'Pengajuan izin disetujui.' : 'Pengajuan izin ditolak.'
            );
        } catch (InvalidArgumentException $e) {
            return ApiResponse::error($e->getMessage(), null, 422);
        } catch (Throwable $th) {
            Log::error('Gagal memproses persetujuan izin: '.$th->getMessage(), [
                'leave_request_id' => $leaveRequest->id,
                'actor_id' => $request->user()?->id,
            ]);

            return ApiResponse::error('Gagal memproses persetujuan izin.', null, 500);
        }
    }

    /**
     * Format LeaveRequest output consistently including Spatie Media attachment URL.
     *
     * @return array<string, mixed>
     */
    protected function formatLeaveRequest(LeaveRequest $item): array
    {
        $media = $item->getFirstMedia('attachment');

        return [
            'id' => $item->id,
            'user' => $item->relationLoaded('user') && $item->user ? [
                'id' => $item->user->id,
                'name' => $item->user->employee?->full_name ?? $item->user->name,
                'email' => $item->user->email,
                'position_title' => $item->user->employee?->position?->name,
                'division' => $item->user->employee?->division?->name,
            ] : null,
            'leave_type' => $item->leaveType ? [
                'id' => $item->leaveType->id,
                'name' => $item->leaveType->name,
                'code' => $item->leaveType->code,
            ] : null,
            'start_date' => $item->start_date->toDateString(),
            'end_date' => $item->end_date->toDateString(),
            'total_days' => $item->total_days,
            'reason' => $item->reason,
            'status' => $item->status,
            'current_step' => $item->current_step,
            'rejected_reason' => $item->rejected_reason,
            'final_approved_at' => $item->final_approved_at?->toIso8601String(),
            'attachment_url' => $media ? $media->getUrl() : null,
            'attachment_name' => $media ? $media->file_name : null,
            'approvals' => $item->approvals->map(fn ($app) => [
                'step_level' => $app->step_level,
                'approver_name' => $app->approver?->employee?->full_name ?? $app->approver?->name,
                'approver_position' => $app->approver?->employee?->position?->name,
                'status' => $app->status,
                'notes' => $app->notes,
                'acted_at' => $app->acted_at?->toIso8601String(),
            ]),
            'created_at' => $item->created_at?->toIso8601String(),
        ];
    }
}
