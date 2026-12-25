<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Approval extends Model
{
    public const SOURCE_HUMAN = 'human';

    public const SOURCE_SAMPLE = 'sample';

    protected $fillable = [
        'dispute_case_id',
        'complaint_id',
        'user_id',
        'decision',
        'source',
        'consent_checked',
        'consent_text',
        'notes',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'consent_checked' => 'boolean',
            'decided_at' => 'datetime',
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

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
