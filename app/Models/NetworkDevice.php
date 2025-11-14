<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class NetworkDevice extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_type',
        'manufacturer',
        'model',
        'hostname',
        'ip_address',
        'serial_number',
        'firmware_version',
        'location',
        'status',
        'purchase_date',
        'warranty_expiration',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'purchase_date' => 'date',
        'warranty_expiration' => 'date',
    ];

    /**
     * Scope to filter by manufacturer.
     */
    public function scopeByManufacturer($query, $manufacturer)
    {
        return $query->where('manufacturer', $manufacturer);
    }

    /**
     * Scope to filter by device type.
     */
    public function scopeByType($query, $type)
    {
        return $query->where('device_type', $type);
    }

    /**
     * Scope to get only active devices.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
