<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DisputeCase extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'case_number',
        'title',
        'category',
        'rule_pack_slug',
        'status',
        'merchant_name',
        'claim_amount',
        'transaction_date',
        'complaint_date',
        'currency',
        'summary',
        'facts',
        'citations',
        'tool_log',
        'masked_notes',
        'current_stage',
        'deadline_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'claim_amount' => 'integer',
            'transaction_date' => 'date',
            'complaint_date' => 'date',
            'facts' => 'array',
            'citations' => 'array',
            'tool_log' => 'array',
            'deadline_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function scopeOwnedBy(Builder $query, User|int $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('user_id', $userId);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rulePack(): BelongsTo
    {
        return $this->belongsTo(RulePack::class, 'rule_pack_slug', 'slug');
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(Evidence::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class)->orderByDesc('version');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class);
    }

    public function escalations(): HasMany
    {
        return $this->hasMany(Escalation::class)->orderBy('level');
    }

    public function outboxMessages(): HasMany
    {
        return $this->hasMany(OutboxMessage::class)->orderByDesc('sent_at');
    }
}
