<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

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
}
