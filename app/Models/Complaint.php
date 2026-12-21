<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Complaint extends Model
{
    protected $fillable = [
        'dispute_case_id',
        'user_id',
        'version',
        'recipient_stage',
        'recipient_name',
        'subject',
        'body',
        'status',
        'citations',
        'verification_result',
        'tool_log',
        'llm_provider',
        'llm_model',
        'latency_ms',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'citations' => 'array',
            'verification_result' => 'array',
            'tool_log' => 'array',
            'latency_ms' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    public function scopeOwnedBy(Builder $query, User|int $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('user_id', $userId);
    }

    public function disputeCase(): BelongsTo
    {
        return $this->belongsTo(DisputeCase::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class);
    }
}
