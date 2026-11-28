<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'uuid',
        'user_id',
        'type',
        'timestamps',
        'latitude',
        'longitude',
        'location_name',
        'work_location_id',
        'distance_meters',
        'is_out_of_range',
        'sync_status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'timestamps' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'distance_meters' => 'integer',
            'is_out_of_range' => 'boolean',
            'sync_status' => 'boolean',
        ];
    }

    /**
     * Get the user that owns the attendance.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the matched work location for this attendance.
     */
    public function workLocation(): BelongsTo
    {
        return $this->belongsTo(WorkLocation::class);
    }

    /**
     * Access the 'timestamps' column safely without colliding with Eloquent's public $timestamps property.
     */
    public function getAttendedAtAttribute(): ?Carbon
    {
        return $this->getAttribute('timestamps');
    }
}
