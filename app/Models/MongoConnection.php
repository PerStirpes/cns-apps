<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Crypt;

class MongoConnection extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'host',
        'port',
        'database',
        'username',
        'password',
        'auth_database',
        'options',
        'is_active',
        'last_connected_at',
        'metadata',
    ];

    protected $casts = [
        'options' => 'array',
        'metadata' => 'array',
        'is_active' => 'boolean',
        'last_connected_at' => 'datetime',
    ];

    protected $hidden = [
        'password',
    ];

    /**
     * Encrypt password before saving.
     */
    public function setPasswordAttribute($value)
    {
        if ($value) {
            $this->attributes['password'] = Crypt::encryptString($value);
        }
    }

    /**
     * Decrypt password when accessing.
     */
    public function getPasswordAttribute($value)
    {
        if ($value) {
            try {
                return Crypt::decryptString($value);
            } catch (\Exception $e) {
                return null;
            }
        }
        return null;
    }

    /**
     * Get the connection string (without password for display).
     */
    public function getConnectionStringAttribute()
    {
        $auth = $this->username ? "{$this->username}:****@" : '';
        $port = $this->port ?: 27017;
        return "mongodb://{$auth}{$this->host}:{$port}/{$this->database}";
    }

    /**
     * Scope to get only active connections.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Test the MongoDB connection.
     */
    public function testConnection(): bool
    {
        try {
            // TODO: Implement actual MongoDB connection test
            // For now, just return true
            $this->update(['last_connected_at' => now()]);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}
