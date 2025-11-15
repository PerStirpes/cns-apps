<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'type',
        'category',
        'query',
        'parameters',
        'columns',
        'filters',
        'sort_by',
        'sort_direction',
        'is_public',
        'created_by',
        'metadata',
    ];

    protected $casts = [
        'parameters' => 'array',
        'columns' => 'array',
        'filters' => 'array',
        'metadata' => 'array',
        'is_public' => 'boolean',
    ];

    /**
     * Get the schedules for this report.
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(ReportSchedule::class);
    }

    /**
     * Scope to filter by type.
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope to filter by category.
     */
    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Scope to get only public reports.
     */
    public function scopePublic($query)
    {
        return $query->where('is_public', true);
    }
}
