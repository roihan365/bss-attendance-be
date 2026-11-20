<?php

namespace App\Models;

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
}
