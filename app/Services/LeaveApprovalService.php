<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\LeaveApproval;
use App\Models\LeaveRequest;
use App\Models\LeaveTypeApprovalStep;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LeaveApprovalService
{
    /**
     * Build dynamic multi-level approval steps based on configured LeaveTypeApprovalStep rules
     * using supervisor_id_1 (direct) and supervisor_id_2 (indirect).
     */
    public function buildApprovalSteps(LeaveRequest $leaveRequest): void
    {
        $user = $leaveRequest->user()->with('employee.supervisor1.user', 'employee.supervisor2.user', 'employee.supervisor1.supervisor1.user')->first();
        $employee = $user->employee;
        $leaveType = $leaveRequest->leaveType()->with(['approvalSteps.position', 'approvalSteps.employee'])->first();

        $stepsToCreate = [];
        $addedUserIds = [];

        if ($leaveType && $leaveType->approvalSteps->isNotEmpty()) {
            foreach ($leaveType->approvalSteps as $step) {
                $resolvedUserId = $this->resolveStepApproverUserId($step, $user, $employee);

                if ($resolvedUserId && $resolvedUserId !== $user->id && ! in_array($resolvedUserId, $addedUserIds, true)) {
                    $stepsToCreate[] = [
                        'approver_id' => $resolvedUserId,
                        'step_type' => $step->approver_type,
                    ];
                    $addedUserIds[] = $resolvedUserId;
                }
            }
        } else {
            // Fallback: supervisor_id_1 -> supervisor_id_2 -> hr
            $sup1UserId = $employee?->supervisor1?->user_id;
            if ($sup1UserId && $sup1UserId !== $user->id) {
                $stepsToCreate[] = [
                    'approver_id' => $sup1UserId,
                    'step_type' => LeaveTypeApprovalStep::TYPE_DIRECT_SUPERVISOR,
                ];
                $addedUserIds[] = $sup1UserId;
            }

            if (($leaveType?->approval_levels ?? 1) >= 2) {
                $sup2UserId = $employee?->supervisor2?->user_id ?? $employee?->supervisor1?->supervisor1?->user_id;
                if ($sup2UserId && $sup2UserId !== $user->id && ! in_array($sup2UserId, $addedUserIds, true)) {
                    $stepsToCreate[] = [
                        'approver_id' => $sup2UserId,
                        'step_type' => LeaveTypeApprovalStep::TYPE_INDIRECT_SUPERVISOR,
                    ];
                    $addedUserIds[] = $sup2UserId;
                }
            }

            if ($leaveType?->requires_hr_approval) {
                $hrApprover = $this->resolveHrUser($user->id);
                if ($hrApprover && ! in_array($hrApprover->id, $addedUserIds, true)) {
                    $stepsToCreate[] = [
                        'approver_id' => $hrApprover->id,
                        'step_type' => LeaveTypeApprovalStep::TYPE_HR,
                    ];
                    $addedUserIds[] = $hrApprover->id;
                }
            }
        }

        // Fallback if no approver was resolved at all
        if (empty($stepsToCreate)) {
            $fallbackLeader = Employee::where('division_id', $employee?->division_id)
                ->where('user_id', '!=', $user->id)
                ->whereHas('user', fn ($q) => $q->role(['leader', 'admin']))
                ->first();

            if ($fallbackLeader) {
                $stepsToCreate[] = [
                    'approver_id' => $fallbackLeader->user_id,
                    'step_type' => LeaveTypeApprovalStep::TYPE_DIRECT_SUPERVISOR,
                ];
            } else {
                $hrUser = $this->resolveHrUser($user->id);
                if ($hrUser) {
                    $stepsToCreate[] = [
                        'approver_id' => $hrUser->id,
                        'step_type' => LeaveTypeApprovalStep::TYPE_HR,
                    ];
                }
            }
        }

        foreach ($stepsToCreate as $index => $stepData) {
            LeaveApproval::create([
                'leave_request_id' => $leaveRequest->id,
                'approver_id' => $stepData['approver_id'],
                'step_level' => $index + 1,
                'step_type' => $stepData['step_type'],
                'status' => 'pending',
            ]);
        }

        // Edge case: if no approver exists in the entire system
        if (empty($stepsToCreate)) {
            $leaveRequest->update([
                'status' => 'approved',
                'final_approved_at' => now(),
            ]);
        }
    }

    /**
     * Resolve the approver user_id for a single configured LeaveTypeApprovalStep.
     */
    protected function resolveStepApproverUserId(LeaveTypeApprovalStep $step, User $requester, ?Employee $employee): ?int
    {
        return match ($step->approver_type) {
            LeaveTypeApprovalStep::TYPE_DIRECT_SUPERVISOR => $employee?->supervisor1?->user_id,

            LeaveTypeApprovalStep::TYPE_INDIRECT_SUPERVISOR => $employee?->supervisor2?->user_id ?? $employee?->supervisor1?->supervisor1?->user_id,

            LeaveTypeApprovalStep::TYPE_HR => $this->resolveHrUser($requester->id)?->id,

            LeaveTypeApprovalStep::TYPE_POSITION => $this->resolvePositionUserId($step->position_id, $employee?->division_id, $requester->id),

            LeaveTypeApprovalStep::TYPE_EMPLOYEE => $step->employee?->user_id,

            default => null,
        };
    }

    /**
     * Resolve an active employee holding a specific position (prefer same division first).
     */
    protected function resolvePositionUserId(?int $positionId, ?int $divisionId, int $excludeUserId): ?int
    {
        if (! $positionId) {
            return null;
        }

        if ($divisionId) {
            $sameDivision = Employee::where('is_active', true)
                ->where('position_id', $positionId)
                ->where('division_id', $divisionId)
                ->where('user_id', '!=', $excludeUserId)
                ->first();

            if ($sameDivision?->user_id) {
                return $sameDivision->user_id;
            }
        }

        $anyDivision = Employee::where('is_active', true)
            ->where('position_id', $positionId)
            ->where('user_id', '!=', $excludeUserId)
            ->first();

        return $anyDivision?->user_id;
    }

    /**
     * Resolve HR approver user from HR position first, then 'hr' role, then 'superadmin' fallback.
     */
    protected function resolveHrUser(int $excludeUserId): ?User
    {
        $hrEmployee = Employee::where('is_active', true)
            ->where('user_id', '!=', $excludeUserId)
            ->whereHas('position', fn ($q) => $q->where('is_hr', true))
            ->with('user')
            ->first();

        if ($hrEmployee?->user) {
            return $hrEmployee->user;
        }

        $hrRoleUser = User::role('hr')->where('id', '!=', $excludeUserId)->first();
        if ($hrRoleUser) {
            return $hrRoleUser;
        }

        return User::role('superadmin')->where('id', '!=', $excludeUserId)->first();
    }

    /**
     * Process an approval or rejection action.
     * - Superadmin can directly approve or reject ANY pending request bypassing all remaining steps.
     * - HR can process HR steps AND intercept indirect_supervisor (supervisor_id_2) steps.
     *
     * @throws InvalidArgumentException
     */
    public function processAction(LeaveRequest $leaveRequest, User $actor, string $action, ?string $notes = null): LeaveRequest
    {
        if ($leaveRequest->status !== 'pending') {
            throw new InvalidArgumentException('Pengajuan izin ini sudah diproses sebelumnya.');
        }

        if ($leaveRequest->user_id === $actor->id && ! $actor->isSuperAdmin()) {
            throw new InvalidArgumentException('Anda tidak dapat menyetujui atau menolak pengajuan Anda sendiri.');
        }

        if (! in_array($action, ['approve', 'reject'], true)) {
            throw new InvalidArgumentException('Aksi persetujuan tidak valid.');
        }

        return DB::transaction(function () use ($leaveRequest, $actor, $action, $notes): LeaveRequest {
            $lockedRequest = LeaveRequest::where('id', $leaveRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRequest->status !== 'pending') {
                throw new InvalidArgumentException('Pengajuan izin ini sudah diproses sebelumnya.');
            }

            // 1. SUPERADMIN DIRECT BYPASS: Dapat langsung approve/reject tanpa melalui alur bertingkat
            if ($actor->isSuperAdmin()) {
                $pendingSteps = LeaveApproval::where('leave_request_id', $lockedRequest->id)
                    ->where('status', 'pending')
                    ->lockForUpdate()
                    ->get();

                if ($action === 'reject') {
                    foreach ($pendingSteps as $step) {
                        $step->update([
                            'status' => $step->step_level === $lockedRequest->current_step ? 'rejected' : 'skipped',
                            'notes' => $step->step_level === $lockedRequest->current_step ? ($notes ?? 'Ditolak langsung oleh Superadmin') : 'Dilewati (ditolak Superadmin)',
                            'acted_at' => now(),
                        ]);
                    }

                    $lockedRequest->update([
                        'status' => 'rejected',
                        'rejected_reason' => $notes ?? 'Ditolak langsung oleh Superadmin',
                    ]);
                } else {
                    foreach ($pendingSteps as $step) {
                        $step->update([
                            'status' => 'approved',
                            'notes' => $notes ?? 'Disetujui langsung oleh Superadmin (bypass alur)',
                            'acted_at' => now(),
                        ]);
                    }

                    $lockedRequest->update([
                        'status' => 'approved',
                        'final_approved_at' => now(),
                    ]);
                }

                return $lockedRequest->fresh(['user.employee.division', 'user.employee.position', 'leaveType', 'approvals.approver.employee.position']);
            }

            // 2. NORMAL STEP / HR INTERCEPT
            $currentApproval = LeaveApproval::with('approver.employee.position')
                ->where('leave_request_id', $lockedRequest->id)
                ->where('step_level', $lockedRequest->current_step)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->first();

            if (! $currentApproval) {
                throw new InvalidArgumentException('Tahap persetujuan tidak ditemukan.');
            }

            $isHrStep = $currentApproval->step_type === LeaveTypeApprovalStep::TYPE_HR
                || ($currentApproval->approver?->isHr() ?? false);

            $isIndirectSupervisorStep = $currentApproval->step_type === LeaveTypeApprovalStep::TYPE_INDIRECT_SUPERVISOR;

            // HR berhak memproses tahap HR DAN mengintersep tahap supervisor_id_2 (indirect_supervisor)
            $canActAsHr = $actor->isHr() && ($isHrStep || $isIndirectSupervisorStep);

            if ($currentApproval->approver_id !== $actor->id && ! $canActAsHr) {
                throw new InvalidArgumentException('Anda tidak memiliki wewenang untuk memproses tahap persetujuan ini.');
            }

            $auditNote = $notes;
            if ($canActAsHr && $isIndirectSupervisorStep && $currentApproval->approver_id !== $actor->id) {
                $prefix = "[Diintersep oleh HR: {$actor->name}]";
                $auditNote = $notes ? "{$prefix} {$notes}" : $prefix;
            }

            if ($action === 'reject') {
                $currentApproval->update([
                    'status' => 'rejected',
                    'notes' => $auditNote,
                    'acted_at' => now(),
                ]);

                $lockedRequest->update([
                    'status' => 'rejected',
                    'rejected_reason' => $auditNote,
                ]);

                return $lockedRequest->fresh(['user.employee.division', 'user.employee.position', 'leaveType', 'approvals.approver.employee.position']);
            }

            // Approve current step
            $currentApproval->update([
                'status' => 'approved',
                'notes' => $auditNote,
                'acted_at' => now(),
            ]);

            $nextApproval = LeaveApproval::where('leave_request_id', $lockedRequest->id)
                ->where('step_level', $lockedRequest->current_step + 1)
                ->first();

            if ($nextApproval) {
                $lockedRequest->update([
                    'current_step' => $lockedRequest->current_step + 1,
                ]);
            } else {
                $lockedRequest->update([
                    'status' => 'approved',
                    'final_approved_at' => now(),
                ]);
            }

            return $lockedRequest->fresh(['user.employee.division', 'user.employee.position', 'leaveType', 'approvals.approver.employee.position']);
        });
    }
}
