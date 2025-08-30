<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Finding extends Model
{
    use HasFactory;
    protected $fillable = [
        'review_id',
        'file_path',
        'line_number',
        'column_number',
        'rule_code',
        'severity',
        'message',
        'suggestion',
    ];

    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(Rule::class, 'rule_code', 'code');
    }

    public function getFileNameAttribute(): string
    {
        return basename($this->file_path);
    }

    public function getSeverityColorAttribute(): string
    {
        return match ($this->severity) {
            'error' => 'red',
            'warning' => 'yellow',
            'info' => 'blue',
            default => 'gray',
        };
    }
}
