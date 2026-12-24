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
        'is_verified',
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
            'is_verified' => 'boolean',
            'citations' => 'array',
            'verification_result' => 'array',
            'tool_log' => 'array',
            'latency_ms' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Bila isi draf (subject/body/citations/version) berubah tanpa verdict baru, batalkan verdict lama.
        static::updating(function (Complaint $complaint): void {
            $contentDirty = $complaint->isDirty(['subject', 'body', 'citations', 'version']);
            $verdictExplicit = $complaint->isDirty(['verification_result']);

            if ($contentDirty && ! $verdictExplicit) {
                $complaint->is_verified = false;
                $complaint->verification_result = null;
            }
        });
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
