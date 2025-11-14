<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class NetworkDeviceMongo extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'network_devices';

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
        'purchase_date' => 'datetime',
        'warranty_expiration' => 'datetime',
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
