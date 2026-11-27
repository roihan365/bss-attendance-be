<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'employee_code',
        'full_name',
        'phone',
        'division_id',
        'position_id',
        'supervisor_id_1',
        'supervisor_id_2',
        'is_flexible_location',
        'join_date',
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
            'is_flexible_location' => 'boolean',
            'join_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Login account associated with this employee.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Division this employee belongs to.
     */
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    /**
     * Job position of this employee.
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    /**
     * Direct supervisor (Atasan Langsung / N+1).
     */
    public function supervisor1(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_id_1');
    }

    /**
     * Indirect supervisor (Atasan Tidak Langsung / N+2).
     */
    public function supervisor2(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_id_2');
    }

    /**
     * Direct subordinates reporting to this employee (via supervisor_id_1).
     */
    public function subordinates(): HasMany
    {
        return $this->hasMany(Employee::class, 'supervisor_id_1');
    }

    /**
     * Indirect subordinates reporting to this employee (via supervisor_id_2).
     */
    public function indirectSubordinates(): HasMany
    {
        return $this->hasMany(Employee::class, 'supervisor_id_2');
    }

    /**
     * Work locations assigned to this employee.
     */
    public function workLocations(): BelongsToMany
    {
        return $this->belongsToMany(WorkLocation::class, 'employee_work_location')->withTimestamps();
    }

    /**
     * Active work locations assigned to this employee.
     *
     * @return Collection<int, WorkLocation>
     */
    public function activeWorkLocations(): Collection
    {
        return $this->workLocations()->where('is_active', true)->get();
    }
}
