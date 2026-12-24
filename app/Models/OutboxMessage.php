<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutboxMessage extends Model
{
    /** @var array<int, string> */
    public const CHANNELS = ['merchant', 'platform', 'bank', 'ojk', 'bpsk', 'laps'];

    /** @var array<string, string> */
    public const REPLY_LABELS = [
        'waiting' => 'Menunggu Balasan',
        'refunded' => 'Dana Kembali (Simulasi)',
        'rejected' => 'Ditolak (Simulasi)',
    ];

    protected $fillable = [
        'dispute_case_id',
        'complaint_id',
        'user_id',
        'channel',
        'recipient_name',
        'complaint_version',
        'subject',
        'body_summary',
        'sla_due_at',
        'sent_at',
        'reply_status',
        'replied_at',
        'reply_note',
        'is_simulated',
        'recovered_amount',
    ];

    protected function casts(): array
    {
        return [
            'complaint_version' => 'integer',
            'sla_due_at' => 'datetime',
            'sent_at' => 'datetime',
            'replied_at' => 'datetime',
            'is_simulated' => 'boolean',
            'recovered_amount' => 'integer',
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

    public static function replyLabel(string $status): string
    {
        return self::REPLY_LABELS[$status] ?? ucfirst($status);
    }
}
