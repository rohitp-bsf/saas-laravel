<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rule extends Model
{
    use HasFactory;
    protected $fillable = [
        'code',
        'name',
        'category',
        'default_severity',
        'description',
        'parameters',
        'is_active',
    ];

    protected $casts = [
        'parameters' => 'array',
        'is_active' => 'boolean',
    ];

    public function findings(): HasMany
    {
        return $this->hasMany(Finding::class, 'rule_code', 'code');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function getCategoryNameAttribute(): string
    {
        return match ($this->category) {
            'style' => 'Style & Formatting',
            'performance' => 'Performance',
            'security' => 'Security',
            'best_practices' => 'Best Practices',
            default => ucfirst($this->category),
        };
    }

    public function getSeverityColorAttribute(): string
    {
        return match ($this->default_severity) {
            'error' => 'red',
            'warning' => 'yellow',
            'info' => 'blue',
            default => 'gray',
        };
    }
}
