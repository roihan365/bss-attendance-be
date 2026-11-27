<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveType extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'code',
        'requires_attachment',
        'approval_levels',
        'requires_hr_approval',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requires_attachment' => 'boolean',
            'approval_levels' => 'integer',
            'requires_hr_approval' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Leave requests of this type.
     */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /**
     * Configured approval flow steps for this leave type.
     */
    public function approvalSteps(): HasMany
    {
        return $this->hasMany(LeaveTypeApprovalStep::class)->orderBy('step_level');
    }
}
