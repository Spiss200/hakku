<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evidence extends Model
{
    protected $table = 'evidence';

    protected $fillable = [
        'dispute_case_id',
        'user_id',
        'kind',
        'title',
        'original_filename',
        'mime_type',
        'file_path',
        'raw_text',
        'masked_text',
        'facts',
        'is_verified',
    ];

    protected function casts(): array
    {
        return [
            'facts' => 'array',
            'is_verified' => 'boolean',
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
