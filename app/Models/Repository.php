<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Repository extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'provider',
        'repository_url',
        'full_name',
        'default_branch',
        'webhook_secret',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function configuration(): HasOne
    {
        return $this->hasOne(Configuration::class);
    }

    public function getProviderNameAttribute(): string
    {
        return ucfirst($this->provider);
    }

    public function getRepositoryNameAttribute(): string
    {
        return basename($this->full_name);
    }

    public function getOwnerNameAttribute(): string
    {
        return dirname($this->full_name);
    }
}
