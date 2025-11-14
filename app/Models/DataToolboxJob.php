<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataToolboxJob extends Model
{
    protected $fillable = [
        'name',
        'description',
        'type',
        'query',
        'collection',
        'mongodb_filter',
        'cron_expression',
        'is_active',
        'last_run_at',
        'last_status',
        'last_error',
    ];

    protected $casts = [
        'mongodb_filter' => 'array',
        'is_active' => 'boolean',
        'last_run_at' => 'datetime',
    ];

    /**
     * Get all snapshots for this job.
     */
    public function snapshots(): HasMany
    {
        return $this->hasMany(DataToolboxSnapshot::class, 'job_id');
    }

    /**
     * Get the latest snapshot for this job.
     */
    public function latestSnapshot()
    {
        return $this->hasOne(DataToolboxSnapshot::class, 'job_id')->latestOfMany('executed_at');
    }

    /**
     * Scope to get only active jobs.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
