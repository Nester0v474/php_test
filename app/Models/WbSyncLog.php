<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WbSyncLog extends Model
{
    protected $table = 'wb_sync_logs';

    protected $fillable = [
        'entity', 'date_from', 'date_to', 'pages_synced', 'rows_synced', 'status', 'message', 'finished_at',
    ];

    protected $casts = [
        'date_from' => 'date',
        'date_to' => 'date',
        'finished_at' => 'datetime',
    ];
}
