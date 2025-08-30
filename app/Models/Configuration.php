<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Configuration extends Model
{
    use HasFactory;
    protected $fillable = [
        'repository_id',
        'rules_config',
        'thresholds',
        'is_active',
    ];

    protected $casts = [
        'rules_config' => 'array',
        'thresholds' => 'array',
        'is_active' => 'boolean',
    ];

    public function repository(): BelongsTo
    {
        return $this->belongsTo(Repository::class);
    }

    public function getRuleConfig(string $ruleCode): array
    {
        return $this->rules_config[$ruleCode] ?? [];
    }

    public function isRuleEnabled(string $ruleCode): bool
    {
        return $this->getRuleConfig($ruleCode)['enabled'] ?? false;
    }

    public function getRuleSeverity(string $ruleCode): ?string
    {
        return $this->getRuleConfig($ruleCode)['severity'] ?? null;
    }

    public function getThreshold(string $type): ?int
    {
        return $this->thresholds[$type] ?? null;
    }
}
