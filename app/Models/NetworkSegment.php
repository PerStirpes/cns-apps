<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class NetworkSegment extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'type',
        'vlan_id',
        'subnet',
        'subnet_mask',
        'gateway',
        'dns_servers',
        'dhcp_enabled',
        'dhcp_range_start',
        'dhcp_range_end',
        'location',
        'status',
        'metadata',
    ];

    protected $casts = [
        'dns_servers' => 'array',
        'dhcp_enabled' => 'boolean',
        'metadata' => 'array',
    ];

    /**
     * Scope to filter by type.
     */
    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope to get only active segments.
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
     * Get the CIDR notation.
     */
    public function getCidrAttribute()
    {
        if ($this->subnet && $this->subnet_mask) {
            // Convert subnet mask to CIDR notation
            $cidr = $this->subnetMaskToCidr($this->subnet_mask);
            return "{$this->subnet}/{$cidr}";
        }
        return $this->subnet;
    }

    /**
     * Convert subnet mask to CIDR notation.
     */
    protected function subnetMaskToCidr($mask): int
    {
        $long = ip2long($mask);
        $base = ip2long('255.255.255.255');
        return 32 - log(($long ^ $base) + 1, 2);
    }
}
