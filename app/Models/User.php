<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Carbon\Carbon;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable (authentication & account only).
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Employee profile associated with this user account.
     */
    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    /**
     * Get the attendances for the user.
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Leave requests submitted by this user.
     */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /**
     * Leave approvals assigned to this user as an approver.
     */
    public function leaveApprovals(): HasMany
    {
        return $this->hasMany(LeaveApproval::class, 'approver_id');
    }

    /**
     * Active work locations resolved from employee profile.
     *
     * @return Collection<int, WorkLocation>
     */
    public function activeWorkLocations(): Collection
    {
        return $this->employee ? $this->employee->activeWorkLocations() : new Collection;
    }

    /**
     * Get approved leave request covering a specific date, if any.
     */
    public function approvedLeaveOn(Carbon|string $date): ?LeaveRequest
    {
        $dateString = $date instanceof Carbon ? $date->toDateString() : Carbon::parse($date)->toDateString();

        return $this->leaveRequests()
            ->with('leaveType')
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $dateString)
            ->whereDate('end_date', '>=', $dateString)
            ->first();
    }

    /**
     * Check if user is Superadmin.
     */
    public function isSuperAdmin(): bool
    {
        return $this->hasRole('superadmin');
    }

    /**
     * Check if user has division leadership / admin access.
     */
    public function isLeaderOrAdmin(): bool
    {
        return $this->hasAnyRole(['leader', 'admin', 'hr']);
    }

    /**
     * Check if user is HR.
     */
    public function isHr(): bool
    {
        return $this->hasRole('hr') || (bool) ($this->employee?->position?->is_hr);
    }

    /**
     * Check if user acts as an approver (has subordinates, approve-leave permission, or leader/hr/superadmin role).
     */
    public function isApprover(): bool
    {
        if ($this->isSuperAdmin() || $this->isLeaderOrAdmin() || $this->can('approve-leave')) {
            return true;
        }

        return (bool) $this->employee?->subordinates()->exists();
    }

    /**
     * Determine if user is permitted to access the web dashboard (permission-based for multi-role support).
     */
    public function canAccessWebDashboard(): bool
    {
        return $this->isSuperAdmin() || $this->can('view-dashboard');
    }
}
