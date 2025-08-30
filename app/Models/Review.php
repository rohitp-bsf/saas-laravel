<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Review extends Model
{
    use HasFactory;
    protected $fillable = [
        'repository_id',
        'pull_request_number',
        'commit_sha',
        'base_branch',
        'head_branch',
        'status',
        'overall_result',
        'started_at',
        'completed_at',
        'stored_duration',
        'summary',
    ];

    protected $casts = [
        'summary' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function repository(): BelongsTo
    {
        return $this->belongsTo(Repository::class);
    }

    public function findings(): HasMany
    {
        return $this->hasMany(Finding::class);
    }

    public function errorFindings(): HasMany
    {
        return $this->findings()->where('severity', 'error');
    }

    public function warningFindings(): HasMany
    {
        return $this->findings()->where('severity', 'warning');
    }

    public function infoFindings(): HasMany
    {
        return $this->findings()->where('severity', 'info');
    }

    public function getDurationAttribute(): ?int
    {
        // Return stored duration if available
        if ($this->stored_duration !== null) {
            return $this->stored_duration;
        }
        
        // Calculate duration from timestamps if not stored
        if ($this->started_at && $this->completed_at) {
            // Handle case where timestamps might be in wrong order
            if ($this->started_at->gt($this->completed_at)) {
                return $this->started_at->diffInSeconds($this->completed_at);
            }
            return $this->completed_at->diffInSeconds($this->started_at);
        }
        return null;
    }
}
