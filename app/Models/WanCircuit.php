<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class WanCircuit extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'circuit_id',
        'type',
        'provider',
        'bandwidth_mbps',
        'location_a',
        'location_z',
        'monthly_cost',
        'currency',
        'contract_start_date',
        'contract_end_date',
        'status',
        'ipv4_network',
        'ipv6_network',
        'vlan_id',
        'sla_percentage',
        'contact_info',
        'metadata',
    ];

    protected $casts = [
        'bandwidth_mbps' => 'integer',
        'monthly_cost' => 'decimal:2',
        'contract_start_date' => 'date',
        'contract_end_date' => 'date',
        'sla_percentage' => 'decimal:2',
        'contact_info' => 'array',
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
     * Scope to get only active circuits.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope to filter by provider.
     */
    public function scopeByProvider($query, $provider)
    {
        return $query->where('provider', $provider);
    }

    /**
     * Get circuits expiring soon.
     */
    public function scopeExpiringSoon($query, $days = 90)
    {
        return $query->where('contract_end_date', '<=', now()->addDays($days))
            ->where('contract_end_date', '>=', now());
    }

    /**
     * Check if contract is expiring soon.
     */
    public function isExpiringSoon($days = 90): bool
    {
        if (!$this->contract_end_date) {
            return false;
        }

        return $this->contract_end_date->lte(now()->addDays($days))
            && $this->contract_end_date->gte(now());
    }

    /**
     * Get days until contract expiration.
     */
    public function getDaysUntilExpirationAttribute(): ?int
    {
        if (!$this->contract_end_date) {
            return null;
        }

        return now()->diffInDays($this->contract_end_date, false);
    }
}
