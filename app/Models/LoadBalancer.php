<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LoadBalancer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'manufacturer',
        'hostname',
        'ip_address',
        'status',
        'location',
        'firmware_version',
        'license_expiration',
        'virtual_servers',
        'pools',
        'health_monitors',
        'config',
        'metadata',
    ];

    protected $casts = [
        'virtual_servers' => 'array',
        'pools' => 'array',
        'health_monitors' => 'array',
        'config' => 'array',
        'metadata' => 'array',
        'license_expiration' => 'date',
    ];

    /**
     * Scope to filter by type.
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope to get only active load balancers.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope to filter by location.
     */
    public function scopeByLocation($query, $location)
    {
        return $query->where('location', $location);
    }

    /**
     * Get virtual servers count.
     */
    public function getVirtualServersCountAttribute()
    {
        return is_array($this->virtual_servers) ? count($this->virtual_servers) : 0;
    }

    /**
     * Get pools count.
     */
    public function getPoolsCountAttribute()
    {
        return is_array($this->pools) ? count($this->pools) : 0;
    }
}
