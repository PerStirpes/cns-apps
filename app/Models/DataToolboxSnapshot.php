<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataToolboxSnapshot extends Model
{
    protected $fillable = [
        'job_id',
        'data',
        'row_count',
        'executed_at',
        'execution_time_ms',
        'status',
        'error_message',
    ];

    protected $casts = [
        'data' => 'array',
        'executed_at' => 'datetime',
    ];

    /**
     * Get the job that owns this snapshot.
     */
    public function job(): BelongsTo
    {
        return $this->belongsTo(DataToolboxJob::class, 'job_id');
    }
}
