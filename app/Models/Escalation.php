<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Escalation extends Model
{
    protected $fillable = [
        'dispute_case_id',
        'user_id',
        'stage',
        'level',
        'recipient_name',
        'status',
        'sla_due_at',
        'sent_at',
        'replied_at',
        'reply_summary',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'sla_due_at' => 'datetime',
            'sent_at' => 'datetime',
            'replied_at' => 'datetime',
            'metadata' => 'array',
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
}
