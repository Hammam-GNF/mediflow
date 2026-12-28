<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SatusehatSyncLog extends Model
{
    protected $fillable = [
        'resource_type',
        'resource_id',
        'status',
        'payload',
        'response',
        'error_message',
    ];
}
