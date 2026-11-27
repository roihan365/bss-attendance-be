<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveTypeApprovalStep extends Model
{
    use HasFactory;

    public const TYPE_DIRECT_SUPERVISOR = 'direct_supervisor';

    public const TYPE_INDIRECT_SUPERVISOR = 'indirect_supervisor';

    public const TYPE_HR = 'hr';

    public const TYPE_POSITION = 'position';

    public const TYPE_EMPLOYEE = 'employee';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'leave_type_id',
        'step_level',
        'approver_type',
        'position_id',
        'employee_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'step_level' => 'integer',
        ];
    }

    /**
     * Human-readable label for approver_type.
     *
     * @return array<string, string>
     */
    public static function typeLabels(): array
    {
        return [
            self::TYPE_DIRECT_SUPERVISOR => 'Atasan Langsung (N+1)',
            self::TYPE_INDIRECT_SUPERVISOR => 'Atasan Tidak Langsung (N+2)',
            self::TYPE_HR => 'Tim HR / HRD',
            self::TYPE_POSITION => 'Jabatan Tertentu',
            self::TYPE_EMPLOYEE => 'Karyawan Tertentu',
        ];
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
